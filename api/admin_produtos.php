<?php
// =====================================
// EMENTA DO RESTAURANTE
//   GET                              → todos os produtos (também os esgotados)
//   POST { id, preco?, disponivel? } → muda o preço e/ou marca como esgotado
// Só contas do restaurante (admin = 1).
// =====================================

require __DIR__ . '/config.php';

exigirAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados = dadosPedido();
    $id    = (string) ($dados['id'] ?? '');

    $existe = db()->prepare('SELECT 1 FROM produtos WHERE id = ?');
    $existe->execute([$id]);
    if (!$existe->fetch()) {
        responder(['erro' => 'Produto não encontrado.'], 404);
    }

    if (array_key_exists('preco', $dados)) {
        $preco = round((float) str_replace(',', '.', (string) $dados['preco']), 2);
        if ($preco < 0.5 || $preco > 100) {
            responder(['erro' => 'O preço tem de estar entre 0,50 € e 100 €.'], 422);
        }
        db()->prepare('UPDATE produtos SET preco = ? WHERE id = ?')->execute([$preco, $id]);
    }

    if (array_key_exists('disponivel', $dados)) {
        db()->prepare('UPDATE produtos SET disponivel = ? WHERE id = ?')->execute([$dados['disponivel'] ? 1 : 0, $id]);
    }

    responder(['mensagem' => 'Produto atualizado.']);
}

exigirMetodo('GET');

$produtos = db()->query(
    'SELECT p.id, p.nome, p.preco, p.disponivel, p.popular, c.nome AS categoria
     FROM produtos p JOIN categorias c ON c.id = p.categoria_id
     ORDER BY c.ordem, p.ordem'
)->fetchAll();

responder(['produtos' => array_map(fn($p) => [
    'id'         => $p['id'],
    'nome'       => $p['nome'],
    'categoria'  => $p['categoria'],
    'preco'      => (float) $p['preco'],
    'disponivel' => (bool) $p['disponivel'],
    'popular'    => (bool) $p['popular'],
], $produtos)]);
