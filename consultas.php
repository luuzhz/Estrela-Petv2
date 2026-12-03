<?php
declare(strict_types=1);
require_once __DIR__ . '/../conexao.php';
require_once __DIR__ . '/../verifica_login.php';
require_once __DIR__ . '/layout.php';
requireAuth();

$pdo = getDB();
$sucesso = '';
$erro = '';
$statusValidos = ['Agendada', 'Confirmada', 'Em atendimento', 'Concluída', 'Cancelada'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? 'salvar';

    if ($acao === 'cancelar') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE consultas SET status = 'Cancelada' WHERE id = ?");
        $stmt->execute([$id]);
        $sucesso = 'Consulta cancelada (mantida no histórico do pet).';
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $tutorId = (int) ($_POST['tutor_id'] ?? 0);
        $petId = (int) ($_POST['pet_id'] ?? 0);
        $vetId = (int) ($_POST['veterinario_id'] ?? 0);
        $dataConsulta = trim($_POST['data_consulta'] ?? '');
        $horario = trim($_POST['horario'] ?? '');
        $descricao = trim($_POST['descricao'] ?? '');
        $observacoes = trim($_POST['observacoes'] ?? '');
        $status = $_POST['status'] ?? 'Agendada';

        if ($petId <= 0) {
            $erro = 'Regra de negócio: não é permitido agendar uma consulta sem selecionar um pet cadastrado.';
        } elseif ($tutorId <= 0 || $vetId <= 0 || $dataConsulta === '' || $horario === '' || $descricao === '') {
            $erro = 'Preencha todos os campos obrigatórios.';
        } elseif (!in_array($status, $statusValidos, true)) {
            $erro = 'Status de consulta inválido.';
        } else {
            // Valida se o pet pertence ao tutor selecionado
            $stmtCheck = $pdo->prepare('SELECT tutor_id FROM pets WHERE id = ?');
            $stmtCheck->execute([$petId]);
            $petTutorId = (int) $stmtCheck->fetchColumn();

            if ($petTutorId !== $tutorId) {
                $erro = 'O pet selecionado não pertence ao tutor informado.';
            } else {
                if ($id > 0) {
                    $stmt = $pdo->prepare('UPDATE consultas SET tutor_id=?, pet_id=?, veterinario_id=?, data_consulta=?, horario=?, descricao=?, observacoes=?, status=? WHERE id=?');
                    $stmt->execute([$tutorId, $petId, $vetId, $dataConsulta, $horario, $descricao, $observacoes, $status, $id]);
                    $sucesso = 'Consulta atualizada com sucesso.';
                } else {
                    $stmt = $pdo->prepare('INSERT INTO consultas (tutor_id, pet_id, veterinario_id, data_consulta, horario, descricao, observacoes, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                    $stmt->execute([$tutorId, $petId, $vetId, $dataConsulta, $horario, $descricao, $observacoes, $status]);
                    $sucesso = 'Consulta agendada com sucesso.';
                }
            }
        }
    }
}

$tutores = $pdo->query('SELECT id, nome FROM tutores ORDER BY nome ASC')->fetchAll();
$pets = $pdo->query('SELECT id, nome, tutor_id, especie FROM pets ORDER BY nome ASC')->fetchAll();
$vets = $pdo->query("SELECT id, nome, especialidade FROM veterinarios WHERE situacao = 'Ativo' ORDER BY nome ASC")->fetchAll();

$editando = null;
if (isset($_GET['editar'])) {
    $stmt = $pdo->prepare('SELECT * FROM consultas WHERE id = ?');
    $stmt->execute([(int) $_GET['editar']]);
    $editando = $stmt->fetch();
}

$filtroStatus = $_GET['status'] ?? '';
if ($filtroStatus !== '' && in_array($filtroStatus, $statusValidos, true)) {
    $stmt = $pdo->prepare('
        SELECT c.*, t.nome AS tutor_nome, p.nome AS pet_nome, v.nome AS vet_nome
        FROM consultas c
        JOIN tutores t ON t.id = c.tutor_id
        JOIN pets p ON p.id = c.pet_id
        JOIN veterinarios v ON v.id = c.veterinario_id
        WHERE c.status = ?
        ORDER BY c.data_consulta DESC, c.horario ASC
    ');
    $stmt->execute([$filtroStatus]);
    $consultas = $stmt->fetchAll();
} else {
    $consultas = $pdo->query('
        SELECT c.*, t.nome AS tutor_nome, p.nome AS pet_nome, v.nome AS vet_nome
        FROM consultas c
        JOIN tutores t ON t.id = c.tutor_id
        JOIN pets p ON p.id = c.pet_id
        JOIN veterinarios v ON v.id = c.veterinario_id
        ORDER BY c.data_consulta DESC, c.horario ASC
    ')->fetchAll();
}

renderAdminHeader('Agendamento e Consultas', 'consultas');
?>
<?php if ($sucesso): ?><div class="alert alert-success"><?= e($sucesso) ?></div><?php endif; ?>
<?php if ($erro): ?><div class="alert alert-error"><?= e($erro) ?></div><?php endif; ?>

<section class="panel">
    <div class="panel-header">
        <h2><?= $editando ? 'Editar Consulta' : 'Agendar Nova Consulta' ?></h2>
        <?php if ($editando): ?>
            <a href="consultas.php" class="btn btn-secondary btn-small">Cancelar Edição</a>
        <?php endif; ?>
    </div>
    <form method="post">
        <input type="hidden" name="id" value="<?= (int) ($editando['id'] ?? 0) ?>" />
        <div class="form-grid-3">
            <div class="field">
                <label>Tutor *</label>
                <select name="tutor_id" id="tutor_select" required>
                    <option value="">Selecione o tutor</option>
                    <?php foreach ($tutores as $t): ?>
                        <option value="<?= (int) $t['id'] ?>" <?= ((int) ($editando['tutor_id'] ?? 0) === (int) $t['id']) ? 'selected' : '' ?>>
                            <?= e($t['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Pet cadastrado *</label>
                <select name="pet_id" id="pet_select" required>
                    <option value="">Selecione o pet</option>
                    <?php foreach ($pets as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" data-tutor="<?= (int) $p['tutor_id'] ?>" <?= ((int) ($editando['pet_id'] ?? 0) === (int) $p['id']) ? 'selected' : '' ?>>
                            <?= e($p['nome']) ?> (<?= e($p['especie']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Veterinário *</label>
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
                <label>Data *</label>
                <input type="date" name="data_consulta" required value="<?= e($editando['data_consulta'] ?? date('Y-m-d')) ?>" />
            </div>
            <div class="field">
                <label>Horário *</label>
                <input type="time" name="horario" required value="<?= e($editando['horario'] ?? '09:00') ?>" />
            </div>
            <div class="field">
                <label>Status *</label>
                <select name="status" required>
                    <?php foreach ($statusValidos as $st): ?>
                        <option value="<?= e($st) ?>" <?= (($editando['status'] ?? 'Agendada') === $st) ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field full">
                <label>Descrição / Motivo da consulta *</label>
                <input name="descricao" required value="<?= e($editando['descricao'] ?? '') ?>" placeholder="Ex.: Vacinação anual, avaliação clínica..." />
            </div>
            <div class="field full">
                <label>Observações</label>
                <textarea name="observacoes" rows="2" placeholder="Recomendações, exames solicitados..."><?= e($editando['observacoes'] ?? '') ?></textarea>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $editando ? 'Salvar Alterações' : 'Confirmar Agendamento' ?></button>
        </div>
    </form>
</section>

<section class="panel">
    <div class="panel-header">
        <h2>Agenda de Consultas (<?= count($consultas) ?>)</h2>
        <form method="get" class="search-bar">
            <select name="status">
                <option value="">Todos os status</option>
                <?php foreach ($statusValidos as $st): ?>
                    <option value="<?= e($st) ?>" <?= $filtroStatus === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-secondary btn-small">Filtrar</button>
        </form>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Data / Hora</th>
                    <th>Pet</th>
                    <th>Tutor</th>
                    <th>Veterinário</th>
                    <th>Descrição</th>
                    <th>Status</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$consultas): ?>
                <tr><td colspan="7">Nenhuma consulta encontrada.</td></tr>
            <?php else: foreach ($consultas as $c):
                $slug = strtolower(str_replace([' ', 'í'], ['-', 'i'], $c['status']));
            ?>
                <tr>
                    <td><?= e(date('d/m/Y', strtotime($c['data_consulta']))) ?><br /><small><?= e($c['horario']) ?></small></td>
                    <td><strong><?= e($c['pet_nome']) ?></strong></td>
                    <td><?= e($c['tutor_nome']) ?></td>
                    <td><?= e($c['vet_nome']) ?></td>
                    <td><?= e($c['descricao']) ?><br /><small style="color:var(--muted)"><?= e($c['observacoes']) ?></small></td>
                    <td><span class="badge badge-<?= e($slug) ?>"><?= e($c['status']) ?></span></td>
                    <td class="actions-cell">
                        <a href="consultas.php?editar=<?= (int) $c['id'] ?>" class="btn btn-secondary btn-small">Editar</a>
                        <?php if ($c['status'] !== 'Cancelada'): ?>
                        <form method="post" onsubmit="return confirm('Deseja cancelar esta consulta?');">
                            <input type="hidden" name="acao" value="cancelar" />
                            <input type="hidden" name="id" value="<?= (int) $c['id'] ?>" />
                            <button type="submit" class="btn btn-danger btn-small">Cancelar</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>

<script>
// Filtra os pets disponíveis de acordo com o tutor selecionado
const tutorSelect = document.getElementById('tutor_select');
const petSelect = document.getElementById('pet_select');
const allPetOptions = Array.from(petSelect.options).slice(1);

function filtrarPets() {
    const tutorId = tutorSelect.value;
    const selecionado = petSelect.value;
    petSelect.innerHTML = '<option value="">Selecione o pet</option>';
    allPetOptions.forEach(opt => {
        if (!tutorId || opt.dataset.tutor === tutorId) {
            petSelect.appendChild(opt);
        }
    });
    if (Array.from(petSelect.options).some(o => o.value === selecionado)) {
        petSelect.value = selecionado;
    }
}
tutorSelect.addEventListener('change', filtrarPets);
filtrarPets();
</script>
<?php renderAdminFooter(); ?>
