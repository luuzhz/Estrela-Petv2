<?php
declare(strict_types=1);
require_once __DIR__ . '/../conexao.php';
require_once __DIR__ . '/../verifica_login.php';
require_once __DIR__ . '/layout.php';
requireAuth();

$pdo = getDB();
$sucesso = '';
$erro = '';

function handlePetPhotoUpload(string $fotoAtual = ''): array {
    if (empty($_FILES['foto']['name'])) {
        return ['ok' => true, 'path' => $fotoAtual];
    }
    if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Falha no envio da fotografia.'];
    }
    if ($_FILES['foto']['size'] > 5 * 1024 * 1024) {
        return ['ok' => false, 'error' => 'A imagem deve ter no máximo 5 MB.'];
    }

    $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
    $permitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (!in_array($ext, $permitidas, true)) {
        return ['ok' => false, 'error' => 'Formato inválido. Envie JPG, PNG, WEBP ou GIF.'];
    }

    $uploadDir = __DIR__ . '/../uploads/pets';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }

    $nomeArquivo = 'pet_' . uniqid('', true) . '.' . $ext;
    $destino = $uploadDir . '/' . $nomeArquivo;
    if (!move_uploaded_file($_FILES['foto']['tmp_name'], $destino)) {
        return ['ok' => false, 'error' => 'Não foi possível salvar a fotografia no servidor.'];
    }

    return ['ok' => true, 'path' => 'uploads/pets/' . $nomeArquivo];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? 'salvar';

    if ($acao === 'excluir') {
        $id = (int) ($_POST['id'] ?? 0);
        try {
            $stmt = $pdo->prepare('DELETE FROM pets WHERE id = ?');
            $stmt->execute([$id]);
            $sucesso = 'Pet excluído com sucesso.';
        } catch (PDOException $e) {
            $erro = 'Não é possível excluir este pet pois ele possui histórico de consultas associado.';
        }
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $tutorId = (int) ($_POST['tutor_id'] ?? 0);
        $nome = trim($_POST['nome'] ?? '');
        $especie = trim($_POST['especie'] ?? '');
        $raca = trim($_POST['raca'] ?? '');
        $sexo = $_POST['sexo'] ?? '';
        $nascimento = trim($_POST['nascimento'] ?? '') ?: null;
        $peso = $_POST['peso'] !== '' ? (float) $_POST['peso'] : null;
        $cor = trim($_POST['cor'] ?? '');
        $observacoes = trim($_POST['observacoes'] ?? '');
        $fotoAtual = trim($_POST['foto_atual'] ?? '');

        if ($tutorId <= 0 || $nome === '' || $especie === '' || $raca === '' || !in_array($sexo, ['Macho', 'Fêmea'], true)) {
            $erro = 'Preencha todos os campos obrigatórios (incluindo o tutor responsável).';
        } else {
            $upload = handlePetPhotoUpload($fotoAtual);
            if (!$upload['ok']) {
                $erro = $upload['error'];
            } else {
                $fotoPath = $upload['path'];
                if ($id > 0) {
                    $stmt = $pdo->prepare('UPDATE pets SET tutor_id=?, nome=?, especie=?, raca=?, sexo=?, nascimento=?, peso=?, cor=?, observacoes=?, foto=? WHERE id=?');
                    $stmt->execute([$tutorId, $nome, $especie, $raca, $sexo, $nascimento, $peso, $cor, $observacoes, $fotoPath, $id]);
                    $sucesso = 'Cadastro do pet atualizado com sucesso.';
                } else {
                    $stmt = $pdo->prepare('INSERT INTO pets (tutor_id, nome, especie, raca, sexo, nascimento, peso, cor, observacoes, foto) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                    $stmt->execute([$tutorId, $nome, $especie, $raca, $sexo, $nascimento, $peso, $cor, $observacoes, $fotoPath]);
                    $sucesso = 'Pet cadastrado com sucesso.';
                }
            }
        }
    }
}

$tutores = $pdo->query('SELECT id, nome FROM tutores ORDER BY nome ASC')->fetchAll();

$editando = null;
if (isset($_GET['editar'])) {
    $stmt = $pdo->prepare('SELECT * FROM pets WHERE id = ?');
    $stmt->execute([(int) $_GET['editar']]);
    $editando = $stmt->fetch();
}

$historicoPet = null;
$historicoConsultas = [];
if (isset($_GET['historico'])) {
    $stmt = $pdo->prepare('SELECT p.*, t.nome AS tutor_nome FROM pets p JOIN tutores t ON t.id = p.tutor_id WHERE p.id = ?');
    $stmt->execute([(int) $_GET['historico']]);
    $historicoPet = $stmt->fetch();
    if ($historicoPet) {
        $stmtH = $pdo->prepare('
            SELECT c.*, v.nome AS vet_nome
            FROM consultas c
            JOIN veterinarios v ON v.id = c.veterinario_id
            WHERE c.pet_id = ?
            ORDER BY c.data_consulta DESC, c.horario DESC
        ');
        $stmtH->execute([$historicoPet['id']]);
        $historicoConsultas = $stmtH->fetchAll();
    }
}

$busca = trim($_GET['busca'] ?? '');
if ($busca !== '') {
    $stmt = $pdo->prepare('
        SELECT p.*, t.nome AS tutor_nome
        FROM pets p
        JOIN tutores t ON t.id = p.tutor_id
        WHERE p.nome LIKE ? OR p.raca LIKE ? OR t.nome LIKE ?
        ORDER BY p.id DESC
    ');
    $like = "%$busca%";
    $stmt->execute([$like, $like, $like]);
    $pets = $stmt->fetchAll();
} else {
    $pets = $pdo->query('
        SELECT p.*, t.nome AS tutor_nome
        FROM pets p
        JOIN tutores t ON t.id = p.tutor_id
        ORDER BY p.id DESC
    ')->fetchAll();
}

renderAdminHeader('Gestão de Pets', 'pets');
?>
<?php if ($sucesso): ?><div class="alert alert-success"><?= e($sucesso) ?></div><?php endif; ?>
<?php if ($erro): ?><div class="alert alert-error"><?= e($erro) ?></div><?php endif; ?>

<?php if ($historicoPet): ?>
<section class="panel">
    <div class="panel-header">
        <h2>Histórico de Consultas — <?= e($historicoPet['nome']) ?> (Tutor: <?= e($historicoPet['tutor_nome']) ?>)</h2>
        <a href="pets.php" class="btn btn-secondary btn-small">Fechar Histórico</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Data / Hora</th><th>Veterinário</th><th>Descrição</th><th>Observações</th><th>Status</th></tr>
            </thead>
            <tbody>
            <?php if (!$historicoConsultas): ?>
                <tr><td colspan="5">Nenhuma consulta registrada para este pet.</td></tr>
            <?php else: foreach ($historicoConsultas as $hc):
                $slug = strtolower(str_replace([' ', 'í'], ['-', 'i'], $hc['status']));
            ?>
                <tr>
                    <td><?= e(date('d/m/Y', strtotime($hc['data_consulta']))) ?> às <?= e($hc['horario']) ?></td>
                    <td><?= e($hc['vet_nome']) ?></td>
                    <td><?= e($hc['descricao']) ?></td>
                    <td><?= e($hc['observacoes']) ?></td>
                    <td><span class="badge badge-<?= e($slug) ?>"><?= e($hc['status']) ?></span></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>

<section class="panel">
    <div class="panel-header">
        <h2><?= $editando ? 'Editar Pet' : 'Novo Pet' ?></h2>
        <?php if ($editando): ?>
            <a href="pets.php" class="btn btn-secondary btn-small">Cancelar Edição</a>
        <?php endif; ?>
    </div>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?= (int) ($editando['id'] ?? 0) ?>" />
        <input type="hidden" name="foto_atual" value="<?= e($editando['foto'] ?? '') ?>" />
        <div class="form-grid-3">
            <div class="field">
                <label>Tutor responsável *</label>
                <select name="tutor_id" required>
                    <option value="">Selecione um tutor</option>
                    <?php foreach ($tutores as $t): ?>
                        <option value="<?= (int) $t['id'] ?>" <?= ((int) ($editando['tutor_id'] ?? 0) === (int) $t['id']) ? 'selected' : '' ?>>
                            <?= e($t['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Nome do pet *</label>
                <input name="nome" required value="<?= e($editando['nome'] ?? '') ?>" placeholder="Ex.: Bento" />
            </div>
            <div class="field">
                <label>Espécie *</label>
                <input name="especie" required value="<?= e($editando['especie'] ?? '') ?>" placeholder="Ex.: Cachorro, Gato" />
            </div>
            <div class="field">
                <label>Raça *</label>
                <input name="raca" required value="<?= e($editando['raca'] ?? '') ?>" placeholder="Ex.: Golden Retriever" />
            </div>
            <div class="field">
                <label>Sexo *</label>
                <select name="sexo" required>
                    <option value="">Selecione</option>
                    <option value="Macho" <?= (($editando['sexo'] ?? '') === 'Macho') ? 'selected' : '' ?>>Macho</option>
                    <option value="Fêmea" <?= (($editando['sexo'] ?? '') === 'Fêmea') ? 'selected' : '' ?>>Fêmea</option>
                </select>
            </div>
            <div class="field">
                <label>Data de nascimento</label>
                <input type="date" name="nascimento" value="<?= e($editando['nascimento'] ?? '') ?>" />
            </div>
            <div class="field">
                <label>Peso (kg)</label>
                <input type="number" step="0.1" min="0" name="peso" value="<?= e((string) ($editando['peso'] ?? '')) ?>" placeholder="Ex.: 12.5" />
            </div>
            <div class="field">
                <label>Cor / Pelagem</label>
                <input name="cor" value="<?= e($editando['cor'] ?? '') ?>" placeholder="Ex.: Caramelo" />
            </div>
            <div class="field">
                <label>Fotografia do pet (JPG, PNG, WEBP)</label>
                <input type="file" name="foto" accept="image/*" />
                <?php if (!empty($editando['foto'])): ?>
                    <img src="../<?= e($editando['foto']) ?>" alt="Foto atual" class="pet-preview" />
                <?php endif; ?>
            </div>
            <div class="field full">
                <label>Observações clínicas / comportamento</label>
                <textarea name="observacoes" rows="2" placeholder="Alergias, vacinas, temperamento..."><?= e($editando['observacoes'] ?? '') ?></textarea>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $editando ? 'Salvar Alterações' : 'Cadastrar Pet' ?></button>
        </div>
    </form>
</section>

<section class="panel">
    <div class="panel-header">
        <h2>Pets Cadastrados (<?= count($pets) ?>)</h2>
        <form method="get" class="search-bar">
            <input type="search" name="busca" value="<?= e($busca) ?>" placeholder="Buscar por pet, raça ou tutor..." />
            <button type="submit" class="btn btn-secondary btn-small">Buscar</button>
        </form>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>Pet</th>
                    <th>Espécie / Raça</th>
                    <th>Tutor</th>
                    <th>Detalhes</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$pets): ?>
                <tr><td colspan="6">Nenhum pet encontrado.</td></tr>
            <?php else: foreach ($pets as $p): ?>
                <tr>
                    <td>
                        <?php if (!empty($p['foto']) && file_exists(__DIR__ . '/../' . $p['foto'])): ?>
                            <img src="../<?= e($p['foto']) ?>" alt="Foto de <?= e($p['nome']) ?>" class="pet-thumb" />
                        <?php else: ?>
                            <div class="pet-placeholder"><?= e(mb_strtoupper(mb_substr($p['nome'], 0, 1))) ?></div>
                        <?php endif; ?>
                    </td>
                    <td><strong><?= e($p['nome']) ?></strong><br /><small style="color:var(--muted)"><?= e($p['sexo']) ?></small></td>
                    <td><?= e($p['especie']) ?> — <?= e($p['raca']) ?><br /><small style="color:var(--muted)">Cor: <?= e($p['cor'] ?: 'Não informada') ?></small></td>
                    <td><?= e($p['tutor_nome']) ?></td>
                    <td>
                        Peso: <?= $p['peso'] !== null ? e((string) $p['peso']) . ' kg' : '—' ?><br />
                        <small style="color:var(--muted)"><?= e($p['observacoes'] ?: 'Sem observações') ?></small>
                    </td>
                    <td class="actions-cell">
                        <a href="pets.php?historico=<?= (int) $p['id'] ?>" class="btn btn-secondary btn-small">Histórico</a>
                        <a href="pets.php?editar=<?= (int) $p['id'] ?>" class="btn btn-secondary btn-small">Editar</a>
                        <form method="post" onsubmit="return confirm('Deseja excluir este pet?');">
                            <input type="hidden" name="acao" value="excluir" />
                            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>" />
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
