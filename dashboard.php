<?php
declare(strict_types=1);
require_once __DIR__ . '/../conexao.php';
require_once __DIR__ . '/../verifica_login.php';
require_once __DIR__ . '/layout.php';
requireAuth();

$pdo = getDB();
$totalTutores = (int) $pdo->query('SELECT COUNT(*) FROM tutores')->fetchColumn();
$totalPets = (int) $pdo->query('SELECT COUNT(*) FROM pets')->fetchColumn();
$totalVets = (int) $pdo->query("SELECT COUNT(*) FROM veterinarios WHERE situacao = 'Ativo'")->fetchColumn();
$totalConsultas = (int) $pdo->query("SELECT COUNT(*) FROM consultas WHERE status IN ('Agendada', 'Confirmada', 'Em atendimento')")->fetchColumn();
$totalMensagens = (int) $pdo->query('SELECT COUNT(*) FROM mensagens_contato WHERE lida = 0')->fetchColumn();
$estoqueBaixo = (int) $pdo->query('SELECT COUNT(*) FROM estoque_medicamentos WHERE quantidade_atual <= estoque_minimo')->fetchColumn();
$receitaRecebida = (float) $pdo->query("SELECT COALESCE(SUM(valor), 0) FROM financeiro_lancamentos WHERE tipo = 'Receita' AND status = 'Pago'")->fetchColumn();
$receitaPendente = (float) $pdo->query("SELECT COALESCE(SUM(valor), 0) FROM financeiro_lancamentos WHERE tipo = 'Receita' AND status = 'Pendente'")->fetchColumn();

$proximas = $pdo->query("
    SELECT c.*, t.nome AS tutor_nome, p.nome AS pet_nome, p.foto AS pet_foto, v.nome AS vet_nome
    FROM consultas c
    JOIN tutores t ON t.id = c.tutor_id
    JOIN pets p ON p.id = c.pet_id
    JOIN veterinarios v ON v.id = c.veterinario_id
    ORDER BY c.data_consulta DESC, c.horario ASC
    LIMIT 6
")->fetchAll();

renderAdminHeader('Painel Geral', 'dashboard');
?>
<div class="kpi-grid">
    <div class="kpi-card">
        <small>Tutores Cadastrados</small>
        <strong><?= $totalTutores ?></strong>
    </div>
    <div class="kpi-card">
        <small>Pets Atendidos</small>
        <strong><?= $totalPets ?></strong>
    </div>
    <div class="kpi-card">
        <small>Veterinários Ativos</small>
        <strong><?= $totalVets ?></strong>
    </div>
    <div class="kpi-card">
        <small>Consultas Ativas</small>
        <strong><?= $totalConsultas ?></strong>
    </div>
</div>

<div class="kpi-grid">
    <div class="kpi-card kpi-success">
        <small>Faturamento Recebido</small>
        <strong>R$ <?= number_format($receitaRecebida, 2, ',', '.') ?></strong>
    </div>
    <div class="kpi-card kpi-highlight">
        <small>Pagamentos Pendentes</small>
        <strong>R$ <?= number_format($receitaPendente, 2, ',', '.') ?></strong>
    </div>
    <div class="kpi-card <?= $estoqueBaixo > 0 ? 'kpi-danger' : '' ?>">
        <small>Alertas de Estoque Baixo</small>
        <strong><?= $estoqueBaixo ?></strong>
    </div>
    <div class="kpi-card">
        <small>Mensagens Não Lidas</small>
        <strong><?= $totalMensagens ?></strong>
    </div>
</div>

<?php if ($estoqueBaixo > 0): ?>
<div class="alert alert-warning">
    Atenção: há <strong><?= $estoqueBaixo ?></strong> medicamento(s) com estoque igual ou abaixo do mínimo.
    <a href="estoque.php" style="text-decoration:underline; margin-left:8px;">Verificar estoque</a>
</div>
<?php endif; ?>

<?php if ($totalMensagens > 0): ?>
<div class="alert alert-success">
    Você tem <strong><?= $totalMensagens ?></strong> nova(s) mensagem(ns) recebida(s) pela Landing Page.
    <a href="mensagens.php" style="text-decoration:underline; margin-left:8px;">Visualizar mensagens</a>
</div>
<?php endif; ?>

<section class="panel">
    <div class="panel-header">
        <h2>Últimas Consultas</h2>
        <a href="consultas.php" class="btn btn-secondary btn-small">Ver todas</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Data / Hora</th><th>Pet</th><th>Tutor</th><th>Veterinário</th><th>Descrição</th><th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$proximas): ?>
                <tr><td colspan="6">Nenhuma consulta cadastrada ainda.</td></tr>
            <?php else: foreach ($proximas as $c):
                $slug = strtolower(str_replace([' ', 'í'], ['-', 'i'], $c['status']));
            ?>
                <tr>
                    <td><?= e(date('d/m/Y', strtotime($c['data_consulta']))) ?> às <?= e($c['horario']) ?></td>
                    <td><strong><?= e($c['pet_nome']) ?></strong></td>
                    <td><?= e($c['tutor_nome']) ?></td>
                    <td><?= e($c['vet_nome']) ?></td>
                    <td><?= e($c['descricao']) ?></td>
                    <td><span class="badge badge-<?= e($slug) ?>"><?= e($c['status']) ?></span></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php renderAdminFooter(); ?>
