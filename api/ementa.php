<?php
// =====================================
// EMENTA — GET
// Categorias e produtos disponíveis, já com as opções (tamanhos e extras).
// =====================================

require __DIR__ . '/config.php';

exigirMetodo('GET');

$categorias = db()->query('SELECT id, nome, descricao, arte FROM categorias ORDER BY ordem')->fetchAll();
$produtos   = db()->query('SELECT * FROM produtos WHERE disponivel = 1 ORDER BY ordem')->fetchAll();

responder([
    // Mesmos nomes de campos que a app já usa
    'categorias' => array_map(fn($c) => [
        'id'   => $c['id'],
        'name' => $c['nome'],
        'sub'  => $c['descricao'],
        'art'  => ['art' => $c['arte']],
    ], $categorias),

    'produtos' => array_map(fn($p) => [
        'id'     => $p['id'],
        'cat'    => $p['categoria_id'],
        'name'   => $p['nome'],
        'price'  => (float) $p['preco'],
        'kcal'   => (int) $p['kcal'],
        'min'    => $p['minutos'],
        'rate'   => (float) $p['avaliacao'],
        'n'      => (int) $p['n_avaliacoes'],
        'art'    => $p['arte'],
        'vars'   => $p['cores'],
        'short'  => $p['resumo'],
        'desc'   => $p['descricao'],
        'pop'    => (int) $p['popular'],
        'opcoes' => opcoesProduto($p['categoria_id'], $p['id']),
    ], $produtos),

    'entrega' => ['taxa' => TAXA_ENTREGA, 'gratis_a_partir' => ENTREGA_GRATIS],
]);
