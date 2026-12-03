<?php
// =====================================
// QUEM SOU EU — GET
// Devolve o utilizador com sessão iniciada e os seus pedidos (401 se não houver sessão).
// =====================================

require __DIR__ . '/config.php';

exigirMetodo('GET');

$id = exigirLogin();

$consulta = db()->prepare('SELECT nome, email, telemovel, admin FROM utilizadores WHERE id = ?');
$consulta->execute([$id]);
$utilizador = $consulta->fetch();

// A conta pode ter sido apagada entretanto
if (!$utilizador) {
    $_SESSION = [];
    responder(['erro' => 'Precisa de iniciar sessão.'], 401);
}

// Últimos 30 pedidos, do mais recente para o mais antigo
$consulta = db()->prepare('SELECT * FROM pedidos WHERE utilizador_id = ? ORDER BY criado_em DESC, id DESC LIMIT 30');
$consulta->execute([$id]);
$pedidos = $consulta->fetchAll();
$itens   = itensDosPedidos(array_column($pedidos, 'id'));

responder([
    'utilizador' => [
        'nome'      => $utilizador['nome'],
        'email'     => $utilizador['email'],
        'telemovel' => $utilizador['telemovel'],
        'admin'     => (bool) $utilizador['admin'],
    ],
    'pedidos' => array_map(fn($p) => pedidoParaApp($p, $itens[$p['id']] ?? []), $pedidos),
]);
