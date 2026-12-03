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

    if ($acao === 'marcar_pago') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE financeiro_lancamentos SET status = 'Pago' WHERE id = ?");
        $stmt->execute([$id]);
        $sucesso = 'Lançamento marcado como Pago.';
    } elseif ($acao === 'excluir') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM financeiro_lancamentos WHERE id = ?');
        $stmt->execute([$id]);
        $sucesso = 'Lançamento financeiro excluído.';
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $tipo = $_POST['tipo'] ?? 'Receita';
        $consultaId = ($_POST['consulta_id'] ?? '') !== '' ? (int) $_POST['consulta_id'] : null;
        $categoria = trim($_POST['categoria'] ?? '');
        $descricao = trim($_POST['descricao'] ?? '');
        $valor = (float) str_replace(',', '.', trim($_POST['valor'] ?? '0'));
        $dataLanc = trim($_POST['data_lancamento'] ?? date('Y-m-d'));
        $formaPag = trim($_POST['forma_pagamento'] ?? 'PIX');
        $status = $_POST['status'] ?? 'Pendente';

        if (!in_array($tipo, ['Receita', 'Despesa'], true) || !in_array($status, ['Pago', 'Pendente'], true) || $categoria === '' || $descricao === '' || $valor <= 0) {
            $erro = 'Preencha todos os campos obrigatórios com um valor maior que zero.';
        } else {
            if ($tipo === 'Despesa') {
                $consultaId = null;
            }
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE financeiro_lancamentos SET tipo=?, consulta_id=?, categoria=?, descricao=?, valor=?, data_lancamento=?, forma_pagamento=?, status=? WHERE id=?');
                $stmt->execute([$tipo, $consultaId, $categoria, $descricao, $valor, $dataLanc, $formaPag, $status, $id]);
                $sucesso = 'Lançamento financeiro atualizado.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO financeiro_lancamentos (tipo, consulta_id, categoria, descricao, valor, data_lancamento, forma_pagamento, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$tipo, $consultaId, $categoria, $descricao, $valor, $dataLanc, $formaPag, $status]);
                $sucesso = 'Lançamento financeiro registrado com sucesso.';
            }
        }
    }
}

$consultas = $pdo->query('
    SELECT c.id, c.data_consulta, c.descricao, p.nome AS pet_nome, t.nome AS tutor_nome
    FROM consultas c
    JOIN pets p ON p.id = c.pet_id
    JOIN tutores t ON t.id = c.tutor_id
    ORDER BY c.data_consulta DESC
')->fetchAll();

$editando = null;
if (isset($_GET['editar'])) {
    $stmt = $pdo->prepare('SELECT * FROM financeiro_lancamentos WHERE id = ?');
    $stmt->execute([(int) $_GET['editar']]);
    $editando = $stmt->fetch();
}

$filtroTipo = $_GET['tipo'] ?? '';
$filtroStatus = $_GET['status'] ?? '';
$where = [];
$params = [];
if (in_array($filtroTipo, ['Receita', 'Despesa'], true)) { $where[] = 'f.tipo = ?'; $params[] = $filtroTipo; }
if (in_array($filtroStatus, ['Pago', 'Pendente'], true)) { $where[] = 'f.status = ?'; $params[] = $filtroStatus; }

$sql = 'SELECT f.* FROM financeiro_lancamentos f';
if ($where) { $sql .= ' WHERE ' . implode(' AND ', $where); }
$sql .= ' ORDER BY f.data_lancamento DESC, f.id DESC';
$stmtList = $pdo->prepare($sql);
$stmtList->execute($params);
$lancamentos = $stmtList->fetchAll();

$receitasPagas = (float) $pdo->query("SELECT COALESCE(SUM(valor), 0) FROM financeiro_lancamentos WHERE tipo = 'Receita' AND status = 'Pago'")->fetchColumn();
$receitasPendentes = (float) $pdo->query("SELECT COALESCE(SUM(valor), 0) FROM financeiro_lancamentos WHERE tipo = 'Receita' AND status = 'Pendente'")->fetchColumn();
$despesasTotais = (float) $pdo->query("SELECT COALESCE(SUM(valor), 0) FROM financeiro_lancamentos WHERE tipo = 'Despesa'")->fetchColumn();
$saldoLiquido = $receitasPagas - $despesasTotais;

$resumoMensal = $pdo->query("
    SELECT
        strftime('%Y-%m', data_lancamento) AS mes,
        COALESCE(SUM(CASE WHEN tipo = 'Receita' AND status = 'Pago' THEN valor ELSE 0 END), 0) AS receitas_pagas,
        COALESCE(SUM(CASE WHEN tipo = 'Receita' AND status = 'Pendente' THEN valor ELSE 0 END), 0) AS receitas_pendentes,
        COALESCE(SUM(CASE WHEN tipo = 'Despesa' THEN valor ELSE 0 END), 0) AS despesas
    FROM financeiro_lancamentos
    GROUP BY mes
    ORDER BY mes DESC
")->fetchAll();

renderAdminHeader('Financeiro da Clínica', 'financeiro');
?>
<?php if ($sucesso): ?><div class="alert alert-success"><?= e($sucesso) ?></div><?php endif; ?>
<?php if ($erro): ?><div class="alert alert-error"><?= e($erro) ?></div><?php endif; ?>

<div class="kpi-grid">
    <div class="kpi-card kpi-success"><small>Receitas Pagas</small><strong>R$ <?= number_format($receitasPagas, 2, ',', '.') ?></strong></div>
    <div class="kpi-card kpi-highlight"><small>Consultas Pendentes</small><strong>R$ <?= number_format($receitasPendentes, 2, ',', '.') ?></strong></div>
    <div class="kpi-card kpi-danger"><small>Despesas Registradas</small><strong>R$ <?= number_format($despesasTotais, 2, ',', '.') ?></strong></div>
    <div class="kpi-card <?= $saldoLiquido < 0 ? 'kpi-danger' : 'kpi-success' ?>"><small>Saldo Realizado</small><strong>R$ <?= number_format($saldoLiquido, 2, ',', '.') ?></strong></div>
</div>

<section class="panel">
    <div class="panel-header">
        <h2><?= $editando ? 'Editar Lançamento' : 'Novo Lançamento (Pagamento / Despesa)' ?></h2>
        <?php if ($editando): ?><a href="financeiro.php" class="btn btn-secondary btn-small">Cancelar</a><?php endif; ?>
    </div>
    <form method="post">
        <input type="hidden" name="id" value="<?= (int) ($editando['id'] ?? 0) ?>" />
        <div class="form-grid-3">
            <div class="field">
                <label>Tipo *</label>
                <select name="tipo" required>
                    <option value="Receita" <?= (($editando['tipo'] ?? 'Receita') === 'Receita') ? 'selected' : '' ?>>Receita (Pagamento)</option>
                    <option value="Despesa" <?= (($editando['tipo'] ?? '') === 'Despesa') ? 'selected' : '' ?>>Despesa da Clínica</option>
                </select>
            </div>
            <div class="field"><label>Categoria *</label><input name="categoria" required value="<?= e($editando['categoria'] ?? '') ?>" placeholder="Ex.: Consulta, Vacina, Insumos" /></div>
            <div class="field"><label>Valor (R$) *</label><input type="number" step="0.01" min="0.01" name="valor" required value="<?= e((string) ($editando['valor'] ?? '')) ?>" placeholder="180.00" /></div>
            <div class="field"><label>Data *</label><input type="date" name="data_lancamento" required value="<?= e($editando['data_lancamento'] ?? date('Y-m-d')) ?>" /></div>
            <div class="field">
                <label>Forma de pagamento *</label>
                <select name="forma_pagamento" required>
                    <?php foreach (['PIX', 'Cartão de Crédito', 'Cartão de Débito', 'Dinheiro', 'Boleto', 'Débito Automático'] as $fp): ?>
                        <option value="<?= e($fp) ?>" <?= (($editando['forma_pagamento'] ?? 'PIX') === $fp) ? 'selected' : '' ?>><?= e($fp) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Status *</label>
                <select name="status" required>
                    <option value="Pago" <?= (($editando['status'] ?? '') === 'Pago') ? 'selected' : '' ?>>Pago</option>
                    <option value="Pendente" <?= (($editando['status'] ?? 'Pendente') === 'Pendente') ? 'selected' : '' ?>>Pendente</option>
                </select>
            </div>
            <div class="field full">
                <label>Vincular a uma consulta (opcional)</label>
                <select name="consulta_id">
                    <option value="">Sem consulta vinculada</option>
                    <?php foreach ($consultas as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= ((int) ($editando['consulta_id'] ?? 0) === (int) $c['id']) ? 'selected' : '' ?>>
                            #<?= (int) $c['id'] ?> — <?= e(date('d/m/Y', strtotime($c['data_consulta']))) ?> | <?= e($c['pet_nome']) ?> (<?= e($c['tutor_nome']) ?>): <?= e($c['descricao']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field full"><label>Descrição *</label><input name="descricao" required value="<?= e($editando['descricao'] ?? '') ?>" placeholder="Ex.: Pagamento consulta — Bento" /></div>
        </div>
        <div class="form-actions"><button type="submit" class="btn btn-primary"><?= $editando ? 'Salvar Alterações' : 'Registrar Lançamento' ?></button></div>
    </form>
</section>

<section class="panel">
    <div class="panel-header">
        <h2>Movimentações Financeiras (<?= count($lancamentos) ?>)</h2>
        <form method="get" class="search-bar">
            <select name="tipo">
                <option value="">Todos os tipos</option>
                <option value="Receita" <?= $filtroTipo === 'Receita' ? 'selected' : '' ?>>Receitas</option>
                <option value="Despesa" <?= $filtroTipo === 'Despesa' ? 'selected' : '' ?>>Despesas</option>
            </select>
            <select name="status">
                <option value="">Todos os status</option>
                <option value="Pago" <?= $filtroStatus === 'Pago' ? 'selected' : '' ?>>Pagos</option>
                <option value="Pendente" <?= $filtroStatus === 'Pendente' ? 'selected' : '' ?>>Pendentes</option>
            </select>
            <button type="submit" class="btn btn-secondary btn-small">Filtrar</button>
        </form>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Data</th><th>Tipo</th><th>Categoria / Descrição</th><th>Forma</th><th>Valor</th><th>Status</th><th>Ações</th></tr></thead>
            <tbody>
            <?php if (!$lancamentos): ?>
                <tr><td colspan="7">Nenhum lançamento encontrado.</td></tr>
            <?php else: foreach ($lancamentos as $l): ?>
                <tr>
                    <td><?= e(date('d/m/Y', strtotime($l['data_lancamento']))) ?></td>
                    <td><span class="badge badge-<?= strtolower($l['tipo']) ?>"><?= e($l['tipo']) ?></span></td>
                    <td><strong><?= e($l['categoria']) ?></strong><br /><small style="color:var(--muted)"><?= e($l['descricao']) ?></small></td>
                    <td><?= e($l['forma_pagamento']) ?></td>
                    <td><strong>R$ <?= number_format((float) $l['valor'], 2, ',', '.') ?></strong></td>
                    <td><span class="badge badge-<?= strtolower($l['status']) ?>"><?= e($l['status']) ?></span></td>
                    <td class="actions-cell">
                        <?php if ($l['status'] === 'Pendente'): ?>
                        <form method="post">
                            <input type="hidden" name="acao" value="marcar_pago" />
                            <input type="hidden" name="id" value="<?= (int) $l['id'] ?>" />
                            <button type="submit" class="btn btn-primary btn-small">Marcar Pago</button>
                        </form>
                        <?php endif; ?>
                        <a href="financeiro.php?editar=<?= (int) $l['id'] ?>" class="btn btn-secondary btn-small">Editar</a>
                        <form method="post" onsubmit="return confirm('Deseja excluir este lançamento?');">
                            <input type="hidden" name="acao" value="excluir" />
                            <input type="hidden" name="id" value="<?= (int) $l['id'] ?>" />
                            <button type="submit" class="btn btn-danger btn-small">Excluir</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <div class="panel-header"><h2>Relatório de Faturamento por Mês</h2></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Mês</th><th>Receitas Pagas</th><th>Receitas Pendentes</th><th>Despesas</th><th>Resultado Realizado</th></tr></thead>
            <tbody>
            <?php foreach ($resumoMensal as $rm):
                $resultado = (float) $rm['receitas_pagas'] - (float) $rm['despesas'];
            ?>
                <tr>
                    <td><strong><?= e($rm['mes']) ?></strong></td>
                    <td>R$ <?= number_format((float) $rm['receitas_pagas'], 2, ',', '.') ?></td>
                    <td>R$ <?= number_format((float) $rm['receitas_pendentes'], 2, ',', '.') ?></td>
                    <td>R$ <?= number_format((float) $rm['despesas'], 2, ',', '.') ?></td>
                    <td><strong>R$ <?= number_format($resultado, 2, ',', '.') ?></strong></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php renderAdminFooter(); ?>
