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
            $stmt = $pdo->prepare('DELETE FROM veterinarios WHERE id = ?');
            $stmt->execute([$id]);
            $sucesso = 'Veterinário excluído com sucesso.';
        } catch (PDOException $e) {
            $erro = 'Não é possível excluir este veterinário pois há consultas vinculadas a ele. Altere a situação para Inativo.';
        }
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $nome = trim($_POST['nome'] ?? '');
        $crmv = trim($_POST['crmv'] ?? '');
        $especialidade = trim($_POST['especialidade'] ?? '');
        $telefone = trim($_POST['telefone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $situacao = $_POST['situacao'] ?? 'Ativo';

        if ($nome === '' || $crmv === '' || $especialidade === '' || $telefone === '' || $email === '') {
            $erro = 'Preencha todos os campos obrigatórios.';
        } else {
            try {
                if ($id > 0) {
                    $stmt = $pdo->prepare('UPDATE veterinarios SET nome=?, crmv=?, especialidade=?, telefone=?, email=?, situacao=? WHERE id=?');
                    $stmt->execute([$nome, $crmv, $especialidade, $telefone, $email, $situacao, $id]);
                    $sucesso = 'Veterinário atualizado com sucesso.';
                } else {
                    $stmt = $pdo->prepare('INSERT INTO veterinarios (nome, crmv, especialidade, telefone, email, situacao) VALUES (?, ?, ?, ?, ?, ?)');
                    $stmt->execute([$nome, $crmv, $especialidade, $telefone, $email, $situacao]);
                    $sucesso = 'Veterinário cadastrado com sucesso.';
                }
            } catch (PDOException $e) {
                $erro = 'Erro ao salvar veterinário. Verifique se o CRMV já está cadastrado.';
            }
        }
    }
}

$editando = null;
if (isset($_GET['editar'])) {
    $stmt = $pdo->prepare('SELECT * FROM veterinarios WHERE id = ?');
    $stmt->execute([(int) $_GET['editar']]);
    $editando = $stmt->fetch();
}

$vets = $pdo->query('SELECT * FROM veterinarios ORDER BY id DESC')->fetchAll();

renderAdminHeader('Gestão de Veterinários', 'veterinarios');
?>
<?php if ($sucesso): ?><div class="alert alert-success"><?= e($sucesso) ?></div><?php endif; ?>
<?php if ($erro): ?><div class="alert alert-error"><?= e($erro) ?></div><?php endif; ?>

<section class="panel">
    <div class="panel-header">
        <h2><?= $editando ? 'Editar Veterinário' : 'Novo Veterinário' ?></h2>
        <?php if ($editando): ?>
            <a href="veterinarios.php" class="btn btn-secondary btn-small">Cancelar Edição</a>
        <?php endif; ?>
    </div>
    <form method="post">
        <input type="hidden" name="id" value="<?= (int) ($editando['id'] ?? 0) ?>" />
        <div class="form-grid-3">
            <div class="field">
                <label>Nome completo *</label>
                <input name="nome" required value="<?= e($editando['nome'] ?? '') ?>" placeholder="Ex.: Dra. Fernanda Costa" />
            </div>
            <div class="field">
                <label>CRMV fictício *</label>
                <input name="crmv" required value="<?= e($editando['crmv'] ?? '') ?>" placeholder="Ex.: CRMV-SP 90123" />
            </div>
            <div class="field">
                <label>Especialidade *</label>
                <input name="especialidade" required value="<?= e($editando['especialidade'] ?? '') ?>" placeholder="Ex.: Clínica Geral" />
            </div>
            <div class="field">
                <label>Telefone *</label>
                <input name="telefone" required value="<?= e($editando['telefone'] ?? '') ?>" placeholder="(11) 99999-9999" />
            </div>
            <div class="field">
                <label>E-mail *</label>
                <input type="email" name="email" required value="<?= e($editando['email'] ?? '') ?>" placeholder="vet@estrelapet.com.br" />
            </div>
            <div class="field">
                <label>Situação *</label>
                <select name="situacao" required>
                    <option value="Ativo" <?= (($editando['situacao'] ?? 'Ativo') === 'Ativo') ? 'selected' : '' ?>>Ativo</option>
                    <option value="Inativo" <?= (($editando['situacao'] ?? '') === 'Inativo') ? 'selected' : '' ?>>Inativo</option>
                </select>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $editando ? 'Salvar Alterações' : 'Cadastrar Veterinário' ?></button>
        </div>
    </form>
</section>

<section class="panel">
    <div class="panel-header">
        <h2>Equipe Veterinária (<?= count($vets) ?>)</h2>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Nome</th>
                    <th>CRMV</th>
                    <th>Especialidade</th>
                    <th>Contato</th>
                    <th>Situação</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($vets as $v): ?>
                <tr>
                    <td><strong><?= e($v['nome']) ?></strong></td>
                    <td><?= e($v['crmv']) ?></td>
                    <td><?= e($v['especialidade']) ?></td>
                    <td><?= e($v['telefone']) ?><br /><small style="color:var(--muted)"><?= e($v['email']) ?></small></td>
                    <td><span class="badge badge-<?= strtolower($v['situacao']) ?>"><?= e($v['situacao']) ?></span></td>
                    <td class="actions-cell">
                        <a href="veterinarios.php?editar=<?= (int) $v['id'] ?>" class="btn btn-secondary btn-small">Editar</a>
                        <form method="post" onsubmit="return confirm('Deseja excluir este veterinário?');">
                            <input type="hidden" name="acao" value="excluir" />
                            <input type="hidden" name="id" value="<?= (int) $v['id'] ?>" />
                            <button type="submit" class="btn btn-danger btn-small">Excluir</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php renderAdminFooter(); ?>
