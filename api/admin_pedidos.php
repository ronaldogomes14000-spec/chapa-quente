<?php
// =====================================
// PAINEL DO RESTAURANTE
//   GET            → pedidos em curso + entregues/cancelados nas últimas 24 horas
//   POST { id, estado } → muda o estado de um pedido
// Só contas do restaurante (admin = 1).
// =====================================

require __DIR__ . '/config.php';

exigirAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados    = dadosPedido();
    $pedidoId = (int) ($dados['id'] ?? 0);
    $estado   = $dados['estado'] ?? '';

    if (!in_array($estado, [...ESTADOS, 'cancelado'], true)) {
        responder(['erro' => 'Estado inválido.'], 422);
    }

    $alterar = db()->prepare('UPDATE pedidos SET estado = ? WHERE id = ?');
    $alterar->execute([$estado, $pedidoId]);

    if ($alterar->rowCount() === 0) {
        // Ou o pedido não existe, ou já tinha este estado
        $existe = db()->prepare('SELECT 1 FROM pedidos WHERE id = ?');
        $existe->execute([$pedidoId]);
        if (!$existe->fetch()) {
            responder(['erro' => 'Pedido não encontrado.'], 404);
        }
    }

    responder(['mensagem' => 'Estado atualizado.']);
}

exigirMetodo('GET');

$pedidos = db()->query(
    "SELECT p.*, u.nome AS cliente, u.telemovel
     FROM pedidos p JOIN utilizadores u ON u.id = p.utilizador_id
     WHERE p.estado NOT IN ('entregue', 'cancelado')
        OR p.atualizado_em >= NOW() - INTERVAL 1 DAY
     ORDER BY FIELD(p.estado, 'confirmado', 'preparacao', 'a_caminho', 'entregue', 'cancelado'), p.criado_em
     LIMIT 100"
)->fetchAll();

$itens = itensDosPedidos(array_column($pedidos, 'id'));

responder(['pedidos' => array_map(fn($p) => pedidoParaApp($p, $itens[$p['id']] ?? []) + [
    'cliente'   => $p['cliente'],
    'telemovel' => $p['telemovel'],
    'subtotal'  => (float) $p['subtotal'],
    'desconto'  => (float) $p['desconto'],
    'entrega'   => (float) $p['entrega'],
    'cupao'     => $p['cupao'],
], $pedidos)]);
