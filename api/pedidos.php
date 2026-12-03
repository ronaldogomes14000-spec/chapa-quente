<?php
// =====================================
// FAZER PEDIDO — POST
// { itens: [{ id, size, extras, qty, note }], morada, pagamento, troco, cupao }
//
// O browser só diz O QUE quer. Os preços, o desconto, a entrega e o total
// são sempre calculados aqui, com os preços da base de dados.
// =====================================

require __DIR__ . '/config.php';

exigirMetodo('POST');

$id    = exigirLogin();
$dados = dadosPedido();

// ---------- morada e pagamento ----------
$morada = trim($dados['morada'] ?? '');
if ($morada === '') {
    responder(['erro' => 'Escolha a morada de entrega.'], 422);
}
validarTamanho($morada, 200, 'Morada');

$pagamento = $dados['pagamento'] ?? '';
if (!in_array($pagamento, ['mbway', 'card', 'cash'], true)) {
    responder(['erro' => 'Escolha o método de pagamento.'], 422);
}

// ---------- produtos ----------
$itens = $dados['itens'] ?? [];
if (!is_array($itens) || count($itens) === 0) {
    responder(['erro' => 'O carrinho está vazio.'], 422);
}
if (count($itens) > 30) {
    responder(['erro' => 'O pedido tem produtos a mais.'], 422);
}

// Lê de uma vez todos os produtos do pedido
$ids      = array_values(array_unique(array_map(fn($i) => (string) ($i['id'] ?? ''), $itens)));
$marcas   = implode(',', array_fill(0, count($ids), '?'));
$consulta = db()->prepare("SELECT id, categoria_id, nome, preco FROM produtos WHERE disponivel = 1 AND id IN ($marcas)");
$consulta->execute($ids);
$produtos = array_column($consulta->fetchAll(), null, 'id');

$linhas   = [];
$subtotal = 0;

foreach ($itens as $item) {
    $produto = $produtos[(string) ($item['id'] ?? '')] ?? null;
    if (!$produto) {
        responder(['erro' => 'Um dos produtos já não está disponível. Atualize o carrinho.'], 422);
    }

    $quantidade = (int) ($item['qty'] ?? 0);
    if ($quantidade < 1 || $quantidade > MAX_QUANTIDADE) {
        responder(['erro' => 'Quantidade inválida em "' . $produto['nome'] . '".'], 422);
    }

    $nota = trim((string) ($item['note'] ?? ''));
    validarTamanho($nota, 120, 'Observações');

    $opcoes = opcoesProduto($produto['categoria_id'], $produto['id']);
    $preco  = (float) $produto['preco'];
    $partes = [];

    // Tamanho
    $tamanho = (int) ($item['size'] ?? 0);
    if ($opcoes && $opcoes['size']) {
        if (!isset($opcoes['size']['items'][$tamanho])) {
            responder(['erro' => 'Tamanho inválido em "' . $produto['nome'] . '".'], 422);
        }
        [$nomeTamanho, $precoTamanho] = $opcoes['size']['items'][$tamanho];
        $preco   += $precoTamanho;
        $partes[] = $nomeTamanho;
    } else {
        $tamanho = 0;
    }

    // Extras (sem repetidos, no máximo 3, e só os que existem para este produto)
    $extras = array_values(array_unique(array_map('strval', (array) ($item['extras'] ?? []))));
    if (count($extras) > MAX_EXTRAS) {
        responder(['erro' => 'No máximo ' . MAX_EXTRAS . ' extras por produto.'], 422);
    }
    $extrasValidos = array_column($opcoes['extras'] ?? [], null, 0);
    foreach ($extras as $extra) {
        if (!isset($extrasValidos[$extra])) {
            responder(['erro' => 'Extra inválido em "' . $produto['nome'] . '".'], 422);
        }
        $preco   += $extrasValidos[$extra][2];
        $partes[] = '+ ' . mb_strtolower($extrasValidos[$extra][1]);
    }

    $preco     = round($preco, 2);
    $subtotal += $preco * $quantidade;
    $linhas[]  = [$produto['id'], $produto['nome'], $tamanho, implode(',', $extras), implode(' · ', $partes), $nota, $quantidade, $preco];
}
$subtotal = round($subtotal, 2);

// ---------- cupão ----------
$cupao    = strtoupper(trim($dados['cupao'] ?? ''));
$desconto = 0;
$gratis   = false;

if ($cupao !== '') {
    $consulta = db()->prepare('SELECT * FROM cupoes WHERE codigo = ? AND ativo = 1');
    $consulta->execute([$cupao]);
    $regra = $consulta->fetch();

    if (!$regra) {
        responder(['erro' => 'O cupão "' . $cupao . '" não existe ou expirou.'], 422);
    }

    if ($regra['so_primeiro_pedido']) {
        $anteriores = db()->prepare("SELECT COUNT(*) FROM pedidos WHERE utilizador_id = ? AND estado <> 'cancelado'");
        $anteriores->execute([$id]);
        if ($anteriores->fetchColumn() > 0) {
            responder(['erro' => 'O cupão ' . $cupao . ' só é válido no primeiro pedido.'], 422);
        }
    }

    $desconto = $regra['percentagem'] ? round($subtotal * (float) $regra['percentagem'], 2) : 0;
    $gratis   = (bool) $regra['entrega_gratis'];
} else {
    $cupao = null;
}

$entrega = ($subtotal >= ENTREGA_GRATIS || $gratis) ? 0 : TAXA_ENTREGA;
$total   = round($subtotal - $desconto + $entrega, 2);

// ---------- troco (só em dinheiro) ----------
$troco = null;
if ($pagamento === 'cash' && isset($dados['troco']) && $dados['troco'] !== '' && $dados['troco'] !== null) {
    $troco = round((float) str_replace(',', '.', (string) $dados['troco']), 2);
    if ($troco < $total || $troco > 500) {
        responder(['erro' => 'O troco tem de ser para um valor acima de ' . number_format($total, 2, ',', ' ') . ' €.'], 422);
    }
}

// ---------- guardar (tudo ou nada) ----------
$pdo = db();
$pdo->beginTransaction();

$pdo->prepare(
    'INSERT INTO pedidos (utilizador_id, morada, pagamento, troco, cupao, subtotal, desconto, entrega, total)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
)->execute([$id, $morada, $pagamento, $troco, $cupao, $subtotal, $desconto, $entrega, $total]);
$pedidoId = (int) $pdo->lastInsertId();

$inserir = $pdo->prepare(
    'INSERT INTO pedido_itens (pedido_id, produto_id, nome, tamanho, extras, descricao, nota, quantidade, preco_unitario)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
foreach ($linhas as $linha) {
    $inserir->execute([$pedidoId, ...$linha]);
}

$pdo->commit();

// Devolve o pedido tal como ficou guardado
$consulta = db()->prepare('SELECT * FROM pedidos WHERE id = ?');
$consulta->execute([$pedidoId]);
$pedido = $consulta->fetch();

responder(['pedido' => pedidoParaApp($pedido, itensDosPedidos([$pedidoId])[$pedidoId] ?? [])], 201);
