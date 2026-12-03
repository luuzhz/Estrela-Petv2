<?php
declare(strict_types=1);

function renderAdminHeader(string $title, string $activePage): void {
    $user = currentUser();
    ?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= e($title) ?> — Sistema Estrela Pet</title>
    <link rel="stylesheet" href="../css/admin.css" />
</head>
<body>
<div class="admin-layout">
    <aside class="sidebar">
        <a href="dashboard.php" class="logo">
            <span class="logo-mark">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 2.5 14.9 8.6l6.6.9-4.8 4.6 1.2 6.5L12 17.5 6.1 20.6l1.2-6.5-4.8-4.6 6.6-.9L12 2.5Z" />
                </svg>
            </span>
            <span>
                <strong>Estrela Pet</strong>
                <small>Gestão Veterinária</small>
            </span>
        </a>

        <nav class="sidebar-nav">
            <a href="dashboard.php" class="<?= $activePage === 'dashboard' ? 'active' : '' ?>">Painel Geral</a>
            <a href="tutores.php" class="<?= $activePage === 'tutores' ? 'active' : '' ?>">Tutores</a>
            <a href="pets.php" class="<?= $activePage === 'pets' ? 'active' : '' ?>">Pets</a>
            <a href="veterinarios.php" class="<?= $activePage === 'veterinarios' ? 'active' : '' ?>">Veterinários</a>
            <a href="consultas.php" class="<?= $activePage === 'consultas' ? 'active' : '' ?>">Consultas</a>
            <a href="prontuario.php" class="<?= $activePage === 'prontuario' ? 'active' : '' ?>">Prontuário Eletrônico</a>
            <a href="estoque.php" class="<?= $activePage === 'estoque' ? 'active' : '' ?>">Controle de Estoque</a>
            <a href="financeiro.php" class="<?= $activePage === 'financeiro' ? 'active' : '' ?>">Financeiro</a>
            <a href="mensagens.php" class="<?= $activePage === 'mensagens' ? 'active' : '' ?>">Mensagens do Site</a>
        </nav>

        <div class="sidebar-footer">
            <div class="user-chip">
                <strong><?= e($user['nome']) ?></strong>
                <small><?= e($user['email']) ?></small>
            </div>
            <div class="sidebar-links">
                <a href="../index.php" target="_blank">Ver Landing Page</a>
                <a href="logout.php" class="logout-link">Sair</a>
            </div>
        </div>
    </aside>

    <main class="admin-main">
        <header class="admin-topbar">
            <h1><?= e($title) ?></h1>
            <a href="consultas.php?novo=1" class="btn btn-primary btn-small">+ Nova Consulta</a>
        </header>
        <div class="admin-content">
    <?php
}

function renderAdminFooter(): void {
    ?>
        </div>
    </main>
</div>
</body>
</html>
    <?php
}
