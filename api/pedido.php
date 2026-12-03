<?php
// =====================================
// UM PEDIDO — GET ?id=4801
// A app chama isto de poucos em poucos segundos para acompanhar o estado.
// Só o dono do pedido o pode ver.
// =====================================

require __DIR__ . '/config.php';

exigirMetodo('GET');

$id       = exigirLogin();
$pedidoId = (int) ($_GET['id'] ?? 0);

$consulta = db()->prepare('SELECT * FROM pedidos WHERE id = ? AND utilizador_id = ?');
$consulta->execute([$pedidoId, $id]);
$pedido = $consulta->fetch();

if (!$pedido) {
    responder(['erro' => 'Pedido não encontrado.'], 404);
}

responder(['pedido' => pedidoParaApp($pedido, itensDosPedidos([$pedidoId])[$pedidoId] ?? [])]);
