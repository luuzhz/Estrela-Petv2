<?php
declare(strict_types=1);
require_once __DIR__ . '/../conexao.php';
require_once __DIR__ . '/../verifica_login.php';

if (!empty($_SESSION['usuario_id'])) {
    header('Location: dashboard.php');
    exit;
}

$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if ($email === '' || $senha === '') {
        $erro = 'Preencha e-mail e senha para acessar o sistema.';
    } else {
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT id, nome, email, senha_hash FROM usuarios WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $usuario = $stmt->fetch();

        if ($usuario && password_verify($senha, $usuario['senha_hash'])) {
            session_regenerate_id(true);
            $_SESSION['usuario_id'] = (int) $usuario['id'];
            $_SESSION['usuario_nome'] = $usuario['nome'];
            $_SESSION['usuario_email'] = $usuario['email'];
            header('Location: dashboard.php');
            exit;
        }
        $erro = 'E-mail ou senha inválidos.';
    }
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Login — Sistema Estrela Pet</title>
    <link rel="stylesheet" href="../css/admin.css" />
</head>
<body class="login-page">
    <div class="login-card">
        <a href="../index.php" class="logo">
            <span class="logo-mark">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 2.5 14.9 8.6l6.6.9-4.8 4.6 1.2 6.5L12 17.5 6.1 20.6l1.2-6.5-4.8-4.6 6.6-.9L12 2.5Z" />
                </svg>
            </span>
            <span>
                <strong>Estrela Pet</strong>
                <small>Sistema Veterinário</small>
            </span>
        </a>

        <h1>Acesso Restrito</h1>
        <p>Entre com suas credenciais para gerenciar tutores, pets, veterinários e consultas.</p>

        <?php if ($erro !== ''): ?>
            <div class="alert alert-error" style="margin-bottom:16px;"><?= e($erro) ?></div>
        <?php endif; ?>

        <form method="post">
            <div class="field" style="margin-bottom:14px;">
                <label for="email">E-mail</label>
                <input id="email" type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>" placeholder="admin@estrelapet.com.br" />
            </div>
            <div class="field" style="margin-bottom:18px;">
                <label for="senha">Senha</label>
                <input id="senha" type="password" name="senha" required placeholder="Digite sua senha" />
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Entrar no Sistema</button>
        </form>

        <div class="demo-hint">
            <strong>Acesso padrão (demonstração):</strong><br />
            E-mail: <code>admin@estrelapet.com.br</code><br />
            Senha: <code>admin123</code>
        </div>

        <a href="../index.php" class="back-site">← Voltar para a Landing Page</a>
    </div>
</body>
</html>
