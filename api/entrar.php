<?php
// =====================================
// ENTRAR — POST { email, password }
// =====================================

require __DIR__ . '/config.php';

exigirMetodo('POST');

$dados    = dadosPedido();
$email    = strtolower(trim($dados['email'] ?? ''));
$password = (string) ($dados['password'] ?? '');

$consulta = db()->prepare('SELECT id, nome, email, telemovel, password_hash, admin FROM utilizadores WHERE email = ?');
$consulta->execute([$email]);
$utilizador = $consulta->fetch();

// A mesma mensagem para email errado e palavra-passe errada:
// assim não se fica a saber que emails têm conta
if (!$utilizador || !password_verify($password, $utilizador['password_hash'])) {
    responder(['erro' => 'Email ou palavra-passe incorretos.'], 401);
}

session_regenerate_id(true);
$_SESSION['utilizador_id'] = (int) $utilizador['id'];

responder(['utilizador' => [
    'nome'      => $utilizador['nome'],
    'email'     => $utilizador['email'],
    'telemovel' => $utilizador['telemovel'],
    'admin'     => (bool) $utilizador['admin'],
]]);
