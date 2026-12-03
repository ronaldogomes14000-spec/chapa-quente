<?php
// =====================================
// ENTRAR — POST { email, password }
// =====================================

require __DIR__ . '/config.php';

exigirMetodo('POST');

$dados    = dadosPedido();
$email    = strtolower(trim($dados['email'] ?? ''));
$password = (string) ($dados['password'] ?? '');
$ip       = $_SERVER['REMOTE_ADDR'] ?? '';

// ---------- limite de tentativas ----------
// No máximo 5 tentativas erradas por conta e 20 por computador em 15 minutos.
// Assim ninguém consegue experimentar milhares de palavras-passe.
db()->exec('DELETE FROM tentativas_login WHERE criado_em < NOW() - INTERVAL 1 DAY');

$falhas = db()->prepare(
    'SELECT
        (SELECT COUNT(*) FROM tentativas_login WHERE email = ? AND criado_em > NOW() - INTERVAL 15 MINUTE),
        (SELECT COUNT(*) FROM tentativas_login WHERE ip    = ? AND criado_em > NOW() - INTERVAL 15 MINUTE)'
);
$falhas->execute([$email, $ip]);
[$porConta, $porIp] = $falhas->fetch(PDO::FETCH_NUM);

if ($porConta >= 5 || $porIp >= 20) {
    responder(['erro' => 'Demasiadas tentativas erradas. Espere 15 minutos e tente outra vez.'], 429);
}

$consulta = db()->prepare('SELECT id, nome, email, telemovel, password_hash, admin FROM utilizadores WHERE email = ?');
$consulta->execute([$email]);
$utilizador = $consulta->fetch();

// A mesma mensagem para email errado e palavra-passe errada:
// assim não se fica a saber que emails têm conta
if (!$utilizador || !password_verify($password, $utilizador['password_hash'])) {
    db()->prepare('INSERT INTO tentativas_login (ip, email) VALUES (?, ?)')->execute([$ip, mb_substr($email, 0, 120)]);
    $restam = 4 - $porConta;
    $aviso  = $restam === 1 ? ' Resta 1 tentativa.' : ($restam === 2 ? ' Restam 2 tentativas.' : '');
    responder(['erro' => 'Email ou palavra-passe incorretos.' . $aviso], 401);
}

// Entrou: as tentativas erradas desta conta deixam de contar
db()->prepare('DELETE FROM tentativas_login WHERE email = ?')->execute([$email]);

session_regenerate_id(true);
$_SESSION['utilizador_id'] = (int) $utilizador['id'];

responder(['utilizador' => [
    'nome'      => $utilizador['nome'],
    'email'     => $utilizador['email'],
    'telemovel' => $utilizador['telemovel'],
    'admin'     => (bool) $utilizador['admin'],
]]);
