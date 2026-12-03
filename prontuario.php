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
        $stmt = $pdo->prepare('DELETE FROM prontuarios WHERE id = ?');
        $stmt->execute([$id]);
        $sucesso = 'Registro de prontuário excluído com sucesso.';
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $petId = (int) ($_POST['pet_id'] ?? 0);
        $vetId = (int) ($_POST['veterinario_id'] ?? 0);
        $consultaId = ($_POST['consulta_id'] ?? '') !== '' ? (int) $_POST['consulta_id'] : null;
        $dataAtendimento = trim($_POST['data_atendimento'] ?? date('Y-m-d'));
        $diagnostico = trim($_POST['diagnostico'] ?? '');
        $medicamentos = trim($_POST['medicamentos_prescritos'] ?? '');
        $observacoes = trim($_POST['observacoes_veterinarias'] ?? '');

        if ($petId <= 0 || $vetId <= 0 || $dataAtendimento === '' || $diagnostico === '') {
            $erro = 'Preencha todos os campos obrigatórios (pet, veterinário, data e diagnóstico).';
        } else {
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE prontuarios SET pet_id=?, veterinario_id=?, consulta_id=?, data_atendimento=?, diagnostico=?, medicamentos_prescritos=?, observacoes_veterinarias=? WHERE id=?');
                $stmt->execute([$petId, $vetId, $consultaId, $dataAtendimento, $diagnostico, $medicamentos, $observacoes, $id]);
                $sucesso = 'Prontuário atualizado com sucesso.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO prontuarios (pet_id, veterinario_id, consulta_id, data_atendimento, diagnostico, medicamentos_prescritos, observacoes_veterinarias) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$petId, $vetId, $consultaId, $dataAtendimento, $diagnostico, $medicamentos, $observacoes]);
                $sucesso = 'Atendimento registrado no prontuário eletrônico.';
            }
        }
    }
}

$pets = $pdo->query('SELECT p.id, p.nome, p.especie, t.nome AS tutor_nome FROM pets p JOIN tutores t ON t.id = p.tutor_id ORDER BY p.nome ASC')->fetchAll();
$vets = $pdo->query('SELECT id, nome, especialidade FROM veterinarios ORDER BY nome ASC')->fetchAll();
$consultas = $pdo->query('SELECT c.id, c.data_consulta, c.horario, c.descricao, p.nome AS pet_nome FROM consultas c JOIN pets p ON p.id = c.pet_id ORDER BY c.data_consulta DESC')->fetchAll();

$editando = null;
if (isset($_GET['editar'])) {
    $stmt = $pdo->prepare('SELECT * FROM prontuarios WHERE id = ?');
    $stmt->execute([(int) $_GET['editar']]);
    $editando = $stmt->fetch();
}

$filtroPet = (int) ($_GET['pet_id'] ?? 0);
if ($filtroPet > 0) {
    $stmt = $pdo->prepare('
        SELECT pr.*, p.nome AS pet_nome, p.especie, t.nome AS tutor_nome, v.nome AS vet_nome
        FROM prontuarios pr
        JOIN pets p ON p.id = pr.pet_id
        JOIN tutores t ON t.id = p.tutor_id
        JOIN veterinarios v ON v.id = pr.veterinario_id
        WHERE pr.pet_id = ?
        ORDER BY pr.data_atendimento DESC, pr.id DESC
    ');
    $stmt->execute([$filtroPet]);
    $registros = $stmt->fetchAll();
} else {
    $registros = $pdo->query('
        SELECT pr.*, p.nome AS pet_nome, p.especie, t.nome AS tutor_nome, v.nome AS vet_nome
        FROM prontuarios pr
        JOIN pets p ON p.id = pr.pet_id
        JOIN tutores t ON t.id = p.tutor_id
        JOIN veterinarios v ON v.id = pr.veterinario_id
        ORDER BY pr.data_atendimento DESC, pr.id DESC
    ')->fetchAll();
}

renderAdminHeader('Prontuário Eletrônico do Pet', 'prontuario');
?>
<?php if ($sucesso): ?><div class="alert alert-success"><?= e($sucesso) ?></div><?php endif; ?>
<?php if ($erro): ?><div class="alert alert-error"><?= e($erro) ?></div><?php endif; ?>

<section class="panel">
    <div class="panel-header">
        <h2><?= $editando ? 'Editar Registro Clínico' : 'Novo Registro no Prontuário' ?></h2>
        <?php if ($editando): ?><a href="prontuario.php" class="btn btn-secondary btn-small">Cancelar Edição</a><?php endif; ?>
    </div>
    <form method="post">
        <input type="hidden" name="id" value="<?= (int) ($editando['id'] ?? 0) ?>" />
        <div class="form-grid-3">
            <div class="field">
                <label>Pet *</label>
                <select name="pet_id" required>
                    <option value="">Selecione o pet</option>
                    <?php foreach ($pets as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= ((int) ($editando['pet_id'] ?? $filtroPet) === (int) $p['id']) ? 'selected' : '' ?>>
                            <?= e($p['nome']) ?> (<?= e($p['especie']) ?> — Tutor: <?= e($p['tutor_nome']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Veterinário responsável *</label>
                <select name="veterinario_id" required>
                    <option value="">Selecione o veterinário</option>
                    <?php foreach ($vets as $v): ?>
                        <option value="<?= (int) $v['id'] ?>" <?= ((int) ($editando['veterinario_id'] ?? 0) === (int) $v['id']) ? 'selected' : '' ?>>
                            <?= e($v['nome']) ?> — <?= e($v['especialidade']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Data do atendimento *</label>
                <input type="date" name="data_atendimento" required value="<?= e($editando['data_atendimento'] ?? date('Y-m-d')) ?>" />
            </div>
            <div class="field full">
                <label>Consulta vinculada (opcional)</label>
                <select name="consulta_id">
                    <option value="">Sem vínculo direto</option>
                    <?php foreach ($consultas as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= ((int) ($editando['consulta_id'] ?? 0) === (int) $c['id']) ? 'selected' : '' ?>>
                            #<?= (int) $c['id'] ?> — <?= e(date('d/m/Y', strtotime($c['data_consulta']))) ?> <?= e($c['horario']) ?> | <?= e($c['pet_nome']) ?>: <?= e($c['descricao']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field full">
                <label>Diagnóstico *</label>
                <textarea name="diagnostico" rows="2" required placeholder="Descreva o diagnóstico clínico do atendimento..."><?= e($editando['diagnostico'] ?? '') ?></textarea>
            </div>
            <div class="field full">
                <label>Medicamentos prescritos</label>
                <textarea name="medicamentos_prescritos" rows="2" placeholder="Ex.: Amoxicilina 250mg — 1 comprimido a cada 12h por 7 dias..."><?= e($editando['medicamentos_prescritos'] ?? '') ?></textarea>
            </div>
            <div class="field full">
                <label>Observações veterinárias</label>
                <textarea name="observacoes_veterinarias" rows="2" placeholder="Recomendações de retorno, dieta, exames complementares..."><?= e($editando['observacoes_veterinarias'] ?? '') ?></textarea>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $editando ? 'Salvar Alterações' : 'Registrar Prontuário' ?></button>
        </div>
    </form>
</section>

<section class="panel">
    <div class="panel-header">
        <h2>Histórico de Atendimentos (<?= count($registros) ?>)</h2>
        <form method="get" class="search-bar">
            <select name="pet_id">
                <option value="0">Todos os pets</option>
                <?php foreach ($pets as $p): ?>
                    <option value="<?= (int) $p['id'] ?>" <?= $filtroPet === (int) $p['id'] ? 'selected' : '' ?>>
                        <?= e($p['nome']) ?> (<?= e($p['tutor_nome']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-secondary btn-small">Filtrar</button>
        </form>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Data</th><th>Pet / Tutor</th><th>Veterinário</th><th>Diagnóstico</th><th>Medicamentos Prescritos</th><th>Observações</th><th>Ações</th></tr>
            </thead>
            <tbody>
            <?php if (!$registros): ?>
                <tr><td colspan="7">Nenhum registro de prontuário encontrado.</td></tr>
            <?php else: foreach ($registros as $r): ?>
                <tr>
                    <td><?= e(date('d/m/Y', strtotime($r['data_atendimento']))) ?></td>
                    <td><strong><?= e($r['pet_nome']) ?></strong><br /><small style="color:var(--muted)"><?= e($r['tutor_nome']) ?></small></td>
                    <td><?= e($r['vet_nome']) ?></td>
                    <td><?= e($r['diagnostico']) ?></td>
                    <td><?= e($r['medicamentos_prescritos'] ?: '—') ?></td>
                    <td><small style="color:var(--muted)"><?= e($r['observacoes_veterinarias'] ?: '—') ?></small></td>
                    <td class="actions-cell">
                        <a href="prontuario.php?editar=<?= (int) $r['id'] ?>" class="btn btn-secondary btn-small">Editar</a>
                        <form method="post" onsubmit="return confirm('Deseja excluir este registro do prontuário?');">
                            <input type="hidden" name="acao" value="excluir" />
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>" />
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
