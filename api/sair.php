<?php
// =====================================
// TERMINAR SESSÃO — POST
// =====================================

require __DIR__ . '/config.php';

exigirMetodo('POST');

$_SESSION = [];
session_destroy();

responder(['mensagem' => 'Sessão terminada.']);
