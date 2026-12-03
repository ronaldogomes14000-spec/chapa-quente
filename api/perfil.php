<?php
// =====================================
// PERFIL — POST { telemovel }
// Guarda o número de telemóvel (passo 2 do registo).
// =====================================

require __DIR__ . '/config.php';

exigirMetodo('POST');

$id        = exigirLogin();
$dados     = dadosPedido();
$telemovel = trim($dados['telemovel'] ?? '');

// Indicativo + número, ex.: "+351 912 345 678"
if (!preg_match('/^\+\d{1,4}( ?\d){9,11}$/', $telemovel)) {
    responder(['erro' => 'Indique o número com 9 dígitos, ex.: 912 345 678.'], 422);
}

db()->prepare('UPDATE utilizadores SET telemovel = ? WHERE id = ?')->execute([$telemovel, $id]);

responder(['mensagem' => 'Telemóvel guardado.']);
