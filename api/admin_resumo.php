<?php
// =====================================
// RESUMO DO DIA — GET
// Números de hoje para o painel: pedidos, faturação, média e mais vendidos.
// Só contas do restaurante (admin = 1).
// =====================================

require __DIR__ . '/config.php';

exigirMetodo('GET');
exigirAdmin();

// Pedidos de hoje que não foram cancelados
$totais = db()->query(
    "SELECT COUNT(*)                     AS pedidos,
            COALESCE(SUM(total), 0)      AS faturacao,
            COALESCE(AVG(total), 0)      AS media,
            AVG(avaliacao)               AS avaliacao,
            SUM(estado = 'entregue')     AS entregues,
            SUM(estado <> 'entregue')    AS em_curso
     FROM pedidos
     WHERE DATE(criado_em) = CURDATE() AND estado <> 'cancelado'"
)->fetch();

$cancelados = (int) db()->query(
    "SELECT COUNT(*) FROM pedidos WHERE DATE(criado_em) = CURDATE() AND estado = 'cancelado'"
)->fetchColumn();

// Os 5 produtos mais vendidos hoje
$maisVendidos = db()->query(
    "SELECT i.nome, SUM(i.quantidade) AS quantidade, SUM(i.quantidade * i.preco_unitario) AS valor
     FROM pedido_itens i JOIN pedidos p ON p.id = i.pedido_id
     WHERE DATE(p.criado_em) = CURDATE() AND p.estado <> 'cancelado'
     GROUP BY i.produto_id, i.nome
     ORDER BY quantidade DESC, valor DESC
     LIMIT 5"
)->fetchAll();

responder([
    'pedidos'      => (int) $totais['pedidos'],
    'faturacao'    => round((float) $totais['faturacao'], 2),
    'media'        => round((float) $totais['media'], 2),
    'avaliacao'    => $totais['avaliacao'] === null ? null : round((float) $totais['avaliacao'], 1),
    'entregues'    => (int) $totais['entregues'],
    'em_curso'     => (int) $totais['em_curso'],
    'cancelados'   => $cancelados,
    'mais_vendidos' => array_map(fn($p) => [
        'nome'       => $p['nome'],
        'quantidade' => (int) $p['quantidade'],
        'valor'      => round((float) $p['valor'], 2),
    ], $maisVendidos),
]);
