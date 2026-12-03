<?php
// =====================================
// AVALIAR PEDIDO — POST { id, estrelas }
// Só o dono e só depois de entregue.
// =====================================

require __DIR__ . '/config.php';

exigirMetodo('POST');

$id       = exigirLogin();
$dados    = dadosPedido();
$pedidoId = (int) ($dados['id'] ?? 0);
$estrelas = (int) ($dados['estrelas'] ?? 0);

if ($estrelas < 1 || $estrelas > 5) {
    responder(['erro' => 'A avaliação vai de 1 a 5 estrelas.'], 422);
}

$consulta = db()->prepare('SELECT estado FROM pedidos WHERE id = ? AND utilizador_id = ?');
$consulta->execute([$pedidoId, $id]);
$estado = $consulta->fetchColumn();

if ($estado === false) {
    responder(['erro' => 'Pedido não encontrado.'], 404);
}
if ($estado !== 'entregue') {
    responder(['erro' => 'Só pode avaliar depois de o pedido ser entregue.'], 409);
}

db()->prepare('UPDATE pedidos SET avaliacao = ? WHERE id = ?')->execute([$estrelas, $pedidoId]);

responder(['mensagem' => 'Avaliação enviada.']);
