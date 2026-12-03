<?php
// =====================================
// CRIAR CONTA — POST { nome, email, password }
// =====================================

require __DIR__ . '/config.php';

exigirMetodo('POST');

$dados    = dadosPedido();
$nome     = trim($dados['nome'] ?? '');
$email    = strtolower(trim($dados['email'] ?? ''));
$password = (string) ($dados['password'] ?? '');

if ($nome === '') {
    responder(['erro' => 'Indique o seu nome.'], 422);
}
validarTamanho($nome, 80, 'Nome');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    responder(['erro' => 'Este email parece incompleto. Confirme o @ e o domínio.'], 422);
}
validarTamanho($email, 120, 'Email');

if (mb_strlen($password) < 6) {
    responder(['erro' => 'A palavra-passe tem de ter pelo menos 6 caracteres.'], 422);
}
validarTamanho($password, 200, 'Palavra-passe');

$existe = db()->prepare('SELECT 1 FROM utilizadores WHERE email = ?');
$existe->execute([$email]);
if ($existe->fetch()) {
    responder(['erro' => 'Já existe uma conta com este email. Entre com a sua palavra-passe.'], 409);
}

db()->prepare('INSERT INTO utilizadores (nome, email, password_hash) VALUES (?, ?, ?)')
    ->execute([$nome, $email, password_hash($password, PASSWORD_DEFAULT)]);

session_regenerate_id(true);
$_SESSION['utilizador_id'] = (int) db()->lastInsertId();

responder(['utilizador' => ['nome' => $nome, 'email' => $email, 'telemovel' => null], 'pedidos' => []], 201);
