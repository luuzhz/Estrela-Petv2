<?php
declare(strict_types=1);
require_once __DIR__ . '/../conexao.php';
require_once __DIR__ . '/../verifica_login.php';
require_once __DIR__ . '/layout.php';
requireAuth();

$pdo = getDB();
$sucesso = '';
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? 'salvar';

    if ($acao === 'excluir') {
        $id = (int) ($_POST['id'] ?? 0);
        try {
            $stmt = $pdo->prepare('DELETE FROM tutores WHERE id = ?');
            $stmt->execute([$id]);
            $sucesso = 'Tutor excluído com sucesso.';
        } catch (PDOException $e) {
            $erro = 'Não é possível excluir este tutor pois existem pets ou consultas vinculados a ele.';
        }
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $nome = trim($_POST['nome'] ?? '');
        $cpf = trim($_POST['cpf'] ?? '');
        $telefone = trim($_POST['telefone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $endereco = trim($_POST['endereco'] ?? '');
        $dataCadastro = trim($_POST['data_cadastro'] ?? date('Y-m-d'));

        if ($nome === '' || $cpf === '' || $telefone === '' || $email === '' || $endereco === '') {
            $erro = 'Preencha todos os campos obrigatórios.';
        } else {
            try {
                if ($id > 0) {
                    $stmt = $pdo->prepare('UPDATE tutores SET nome=?, cpf=?, telefone=?, email=?, endereco=?, data_cadastro=? WHERE id=?');
                    $stmt->execute([$nome, $cpf, $telefone, $email, $endereco, $dataCadastro, $id]);
                    $sucesso = 'Dados do tutor atualizados com sucesso.';
                } else {
                    $stmt = $pdo->prepare('INSERT INTO tutores (nome, cpf, telefone, email, endereco, data_cadastro) VALUES (?, ?, ?, ?, ?, ?)');
                    $stmt->execute([$nome, $cpf, $telefone, $email, $endereco, $dataCadastro]);
                    $sucesso = 'Tutor cadastrado com sucesso.';
                }
            } catch (PDOException $e) {
                $erro = 'Erro ao salvar tutor. Verifique se o CPF fictício já está cadastrado.';
            }
        }
    }
}

$editando = null;
if (isset($_GET['editar'])) {
    $stmt = $pdo->prepare('SELECT * FROM tutores WHERE id = ?');
    $stmt->execute([(int) $_GET['editar']]);
    $editando = $stmt->fetch();
}

$busca = trim($_GET['busca'] ?? '');
if ($busca !== '') {
    $stmt = $pdo->prepare("
        SELECT t.*, (SELECT COUNT(*) FROM pets p WHERE p.tutor_id = t.id) AS total_pets
        FROM tutores t
        WHERE t.nome LIKE ? OR t.cpf LIKE ? OR t.email LIKE ?
        ORDER BY t.id DESC
    ");
    $like = "%$busca%";
    $stmt->execute([$like, $like, $like]);
    $tutores = $stmt->fetchAll();
} else {
    $tutores = $pdo->query("
        SELECT t.*, (SELECT COUNT(*) FROM pets p WHERE p.tutor_id = t.id) AS total_pets
        FROM tutores t
        ORDER BY t.id DESC
    ")->fetchAll();
}

renderAdminHeader('Gestão de Tutores', 'tutores');
?>
<?php if ($sucesso): ?><div class="alert alert-success"><?= e($sucesso) ?></div><?php endif; ?>
<?php if ($erro): ?><div class="alert alert-error"><?= e($erro) ?></div><?php endif; ?>

<section class="panel">
    <div class="panel-header">
        <h2><?= $editando ? 'Editar Tutor' : 'Novo Tutor' ?></h2>
        <?php if ($editando): ?>
            <a href="tutores.php" class="btn btn-secondary btn-small">Cancelar Edição</a>
        <?php endif; ?>
    </div>
    <form method="post">
        <input type="hidden" name="id" value="<?= (int) ($editando['id'] ?? 0) ?>" />
        <div class="form-grid">
            <div class="field">
                <label>Nome completo *</label>
                <input name="nome" required value="<?= e($editando['nome'] ?? '') ?>" placeholder="Ex.: Mariana Alves" />
            </div>
            <div class="field">
                <label>CPF fictício *</label>
                <input name="cpf" required value="<?= e($editando['cpf'] ?? '') ?>" placeholder="000.000.000-00" />
            </div>
            <div class="field">
                <label>Telefone *</label>
                <input name="telefone" required value="<?= e($editando['telefone'] ?? '') ?>" placeholder="(11) 99999-9999" />
            </div>
            <div class="field">
                <label>E-mail *</label>
                <input type="email" name="email" required value="<?= e($editando['email'] ?? '') ?>" placeholder="tutor@email.com" />
            </div>
            <div class="field">
                <label>Endereço *</label>
                <input name="endereco" required value="<?= e($editando['endereco'] ?? '') ?>" placeholder="Rua, número, bairro - Cajamar/SP" />
            </div>
            <div class="field">
                <label>Data de cadastro *</label>
                <input type="date" name="data_cadastro" required value="<?= e($editando['data_cadastro'] ?? date('Y-m-d')) ?>" />
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $editando ? 'Salvar Alterações' : 'Cadastrar Tutor' ?></button>
        </div>
    </form>
</section>

<section class="panel">
    <div class="panel-header">
        <h2>Tutores Cadastrados (<?= count($tutores) ?>)</h2>
        <form method="get" class="search-bar">
            <input type="search" name="busca" value="<?= e($busca) ?>" placeholder="Buscar por nome, CPF ou e-mail..." />
            <button type="submit" class="btn btn-secondary btn-small">Buscar</button>
        </form>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Nome</th>
                    <th>CPF</th>
                    <th>Telefone</th>
                    <th>E-mail</th>
                    <th>Pets</th>
                    <th>Cadastro</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$tutores): ?>
                <tr><td colspan="7">Nenhum tutor encontrado.</td></tr>
            <?php else: foreach ($tutores as $t): ?>
                <tr>
                    <td><strong><?= e($t['nome']) ?></strong><br /><small style="color:var(--muted)"><?= e($t['endereco']) ?></small></td>
                    <td><?= e($t['cpf']) ?></td>
                    <td><?= e($t['telefone']) ?></td>
                    <td><?= e($t['email']) ?></td>
                    <td><?= (int) $t['total_pets'] ?></td>
                    <td><?= e(date('d/m/Y', strtotime($t['data_cadastro']))) ?></td>
                    <td class="actions-cell">
                        <a href="tutores.php?editar=<?= (int) $t['id'] ?>" class="btn btn-secondary btn-small">Editar</a>
                        <form method="post" onsubmit="return confirm('Deseja excluir este tutor?');">
                            <input type="hidden" name="acao" value="excluir" />
                            <input type="hidden" name="id" value="<?= (int) $t['id'] ?>" />
                            <button type="submit" class="btn btn-danger btn-small">Excluir</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php renderAdminFooter(); ?>
