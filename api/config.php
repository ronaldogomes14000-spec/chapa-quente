<?php
// =====================================
// CHAPA QUENTE — CONFIGURAÇÃO DA API
// =====================================

// Dados de ligação ao MySQL (Laragon: utilizador root sem palavra-passe)
const DB_HOST = '127.0.0.1';
const DB_NAME = 'chapa_quente';
const DB_USER = 'root';
const DB_PASS = '';

// Regras de entrega (iguais às da app)
const TAXA_ENTREGA   = 1.99;
const ENTREGA_GRATIS = 25.00;   // a partir deste subtotal a entrega é gratuita
const MAX_EXTRAS     = 3;
const MAX_QUANTIDADE = 20;

// Estados de um pedido, pela ordem em que acontecem
const ESTADOS = ['confirmado', 'preparacao', 'a_caminho', 'entregue'];

// Horas dos pedidos em hora de Portugal
date_default_timezone_set('Europe/Lisbon');

// Sessão: o cookie só é enviado pelo próprio site (protege contra pedidos de outros sites)
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict']);
session_start();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

// Se acontecer um erro inesperado, responde em JSON
// (em vez de mostrar o erro do PHP com os caminhos dos ficheiros)
set_exception_handler(function (Throwable $erro) {
    error_log($erro->getMessage());
    responder(['erro' => 'Ocorreu um erro no servidor.'], 500);
});

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        } catch (PDOException $e) {
            responder(['erro' => 'Não foi possível ligar à base de dados.'], 500);
        }
    }

    return $pdo;
}

// Envia uma resposta JSON e termina
function responder(array $dados, int $codigo = 200): void
{
    http_response_code($codigo);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

// Lê o corpo JSON do pedido.
// Só aceitamos JSON: um formulário de outro site não consegue enviar JSON
// com a sessão do utilizador, o que protege contra pedidos forjados (CSRF).
function dadosPedido(): array
{
    if (!str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
        responder(['erro' => 'Os dados têm de ser enviados em JSON.'], 415);
    }
    $json = json_decode(file_get_contents('php://input'), true);
    return is_array($json) ? $json : [];
}

function exigirMetodo(string $metodo): void
{
    if ($_SERVER['REQUEST_METHOD'] !== $metodo) {
        responder(['erro' => 'Método não permitido.'], 405);
    }
}

// Garante que existe sessão iniciada e devolve o id do utilizador
function exigirLogin(): int
{
    if (empty($_SESSION['utilizador_id'])) {
        responder(['erro' => 'Precisa de iniciar sessão.'], 401);
    }
    return (int) $_SESSION['utilizador_id'];
}

// Garante que quem tem a sessão iniciada é do restaurante
function exigirAdmin(): int
{
    $id = exigirLogin();

    $consulta = db()->prepare('SELECT admin FROM utilizadores WHERE id = ?');
    $consulta->execute([$id]);

    if (!$consulta->fetchColumn()) {
        responder(['erro' => 'Só o restaurante pode fazer isto.'], 403);
    }

    return $id;
}

// Termina com erro se o texto tiver mais caracteres do que o permitido
function validarTamanho(string $texto, int $maximo, string $campo): void
{
    if (mb_strlen($texto) > $maximo) {
        responder(['erro' => "O campo \"$campo\" pode ter no máximo $maximo caracteres."], 422);
    }
}

// Opções de cada produto: tamanhos e extras, com o preço a somar.
// Mesmo formato que a app usa: size.items = [[nome, preço]], extras = [[id, nome, preço]]
function opcoesProduto(string $categoria, string $produto): ?array
{
    switch ($categoria) {
        case 'burgers':
            return ['size' => ['label' => 'Tamanho', 'items' => [['Simples', 0], ['Duplo', 2.5], ['Triplo', 4.5]]],
                    'extras' => [['bacon', 'Bacon estaladiço', 1.5], ['cheddar', 'Cheddar extra', 1], ['ovo', 'Ovo estrelado', 1], ['cebola', 'Cebola caramelizada', 1]]];
        case 'combos':
            return ['size' => ['label' => 'Tamanho das batatas', 'items' => [['Médias', 0], ['Grandes', 1.5]]],
                    'extras' => [['shake', 'Trocar refrigerante por batido', 3]]];
        case 'bebidas':
            if ($produto === 'refri') {
                return null;
            }
            return ['size' => ['label' => 'Tamanho', 'items' => [['300ml', 0], ['500ml', 1.5]]], 'extras' => []];
        case 'acomp':
            return ['size' => ['label' => 'Dose', 'items' => [['Média', 0], ['Grande', 1.5]]],
                    'extras' => [['cheddar-bacon', 'Cheddar e bacon', 2]]];
        case 'bowls':
            return ['size' => ['label' => 'Tamanho', 'items' => [['Normal', 0], ['Grande', 2]]],
                    'extras' => [['ovo', 'Ovo cozido', 1]]];
    }
    return null;
}

// Converte um pedido da base de dados no formato que a app usa
function pedidoParaApp(array $pedido, array $itens): array
{
    $pagamentos = ['mbway' => 'MB WAY', 'card' => 'Cartão', 'cash' => 'Dinheiro'];
    $pagamento  = $pagamentos[$pedido['pagamento']];

    if ($pedido['troco'] !== null) {
        $pagamento .= ' · troco para ' . number_format((float) $pedido['troco'], 2, ',', ' ') . ' €';
    }

    return [
        'id'       => (int) $pedido['id'],
        'at'       => strtotime($pedido['criado_em']) * 1000,
        'estado'   => $pedido['estado'],
        'step'     => $pedido['estado'] === 'cancelado' ? -1 : array_search($pedido['estado'], ESTADOS, true),
        'total'    => (float) $pedido['total'],
        'pay'      => $pagamento,
        'morada'   => $pedido['morada'],
        'rating'   => (int) $pedido['avaliacao'],
        'items'    => array_map(fn($i) => [
            'id'     => $i['produto_id'],
            'name'   => $i['nome'],
            'size'   => (int) $i['tamanho'],
            'extras' => $i['extras'] === '' ? [] : explode(',', $i['extras']),
            'qty'    => (int) $i['quantidade'],
            'note'   => $i['nota'],
            'desc'   => $i['descricao'],
        ], $itens),
    ];
}

// Lê os itens de vários pedidos de uma vez (evita uma consulta por pedido)
function itensDosPedidos(array $ids): array
{
    if (!$ids) {
        return [];
    }

    $marcas   = implode(',', array_fill(0, count($ids), '?'));
    $consulta = db()->prepare("SELECT * FROM pedido_itens WHERE pedido_id IN ($marcas) ORDER BY id");
    $consulta->execute($ids);

    $porPedido = [];
    foreach ($consulta->fetchAll() as $item) {
        $porPedido[$item['pedido_id']][] = $item;
    }
    return $porPedido;
}
