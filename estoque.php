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
    $acao = $_POST['acao'] ?? 'salvar_medicamento';

    if ($acao === 'excluir_medicamento') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM estoque_medicamentos WHERE id = ?');
        $stmt->execute([$id]);
        $sucesso = 'Medicamento removido do estoque.';
    } elseif ($acao === 'movimentar') {
        $medId = (int) ($_POST['medicamento_id'] ?? 0);
        $tipo = $_POST['tipo'] ?? '';
        $qtd = (int) ($_POST['quantidade'] ?? 0);
        $motivo = trim($_POST['motivo'] ?? '');

        if ($medId <= 0 || !in_array($tipo, ['Entrada', 'Saída'], true) || $qtd <= 0 || $motivo === '') {
            $erro = 'Preencha corretamente medicamento, tipo, quantidade e motivo.';
        } else {
            $stmtAtual = $pdo->prepare('SELECT nome, quantidade_atual FROM estoque_medicamentos WHERE id = ?');
            $stmtAtual->execute([$medId]);
            $med = $stmtAtual->fetch();

            if (!$med) {
                $erro = 'Medicamento não encontrado.';
            } elseif ($tipo === 'Saída' && $qtd > (int) $med['quantidade_atual']) {
                $erro = 'Saldo insuficiente para saída. Disponível: ' . (int) $med['quantidade_atual'] . '.';
            } else {
                $novaQtd = $tipo === 'Entrada'
                    ? (int) $med['quantidade_atual'] + $qtd
                    : (int) $med['quantidade_atual'] - $qtd;

                $pdo->beginTransaction();
                try {
                    $stmtUp = $pdo->prepare('UPDATE estoque_medicamentos SET quantidade_atual = ?, atualizado_em = CURRENT_TIMESTAMP WHERE id = ?');
                    $stmtUp->execute([$novaQtd, $medId]);

                    $stmtMv = $pdo->prepare('INSERT INTO estoque_movimentacoes (medicamento_id, tipo, quantidade, motivo) VALUES (?, ?, ?, ?)');
                    $stmtMv->execute([$medId, $tipo, $qtd, $motivo]);

                    $pdo->commit();
                    $sucesso = "$tipo de $qtd unidade(s) registrada para " . $med['nome'] . '.';
                } catch (Throwable $e) {
                    $pdo->rollBack();
                    $erro = 'Erro ao registrar movimentação de estoque.';
                }
            }
        }
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $nome = trim($_POST['nome'] ?? '');
        $categoria = trim($_POST['categoria'] ?? '');
        $unidade = trim($_POST['unidade'] ?? 'Unidade');
        $lote = trim($_POST['lote'] ?? '');
        $validade = trim($_POST['validade'] ?? '') ?: null;
        $qtdAtual = max(0, (int) ($_POST['quantidade_atual'] ?? 0));
        $estMinimo = max(0, (int) ($_POST['estoque_minimo'] ?? 5));

        if ($nome === '' || $categoria === '') {
            $erro = 'Informe o nome e a categoria do medicamento.';
        } else {
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE estoque_medicamentos SET nome=?, categoria=?, unidade=?, lote=?, validade=?, quantidade_atual=?, estoque_minimo=?, atualizado_em=CURRENT_TIMESTAMP WHERE id=?');
                $stmt->execute([$nome, $categoria, $unidade, $lote, $validade, $qtdAtual, $estMinimo, $id]);
                $sucesso = 'Medicamento atualizado com sucesso.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO estoque_medicamentos (nome, categoria, unidade, lote, validade, quantidade_atual, estoque_minimo) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$nome, $categoria, $unidade, $lote, $validade, $qtdAtual, $estMinimo]);
                $sucesso = 'Medicamento cadastrado no estoque.';
            }
        }
    }
}

$editando = null;
if (isset($_GET['editar'])) {
    $stmt = $pdo->prepare('SELECT * FROM estoque_medicamentos WHERE id = ?');
    $stmt->execute([(int) $_GET['editar']]);
    $editando = $stmt->fetch();
}

$medicamentos = $pdo->query('SELECT * FROM estoque_medicamentos ORDER BY (quantidade_atual <= estoque_minimo) DESC, nome ASC')->fetchAll();
$alertasBaixo = array_filter($medicamentos, fn($m) => (int) $m['quantidade_atual'] <= (int) $m['estoque_minimo']);
$movimentacoes = $pdo->query('
    SELECT mv.*, em.nome AS med_nome, em.unidade
    FROM estoque_movimentacoes mv
    JOIN estoque_medicamentos em ON em.id = mv.medicamento_id
    ORDER BY mv.id DESC
    LIMIT 15
')->fetchAll();

renderAdminHeader('Controle de Estoque', 'estoque');
?>
<?php if ($sucesso): ?><div class="alert alert-success"><?= e($sucesso) ?></div><?php endif; ?>
<?php if ($erro): ?><div class="alert alert-error"><?= e($erro) ?></div><?php endif; ?>

<?php if (count($alertasBaixo) > 0): ?>
<div class="alert alert-warning">
    <strong>Alerta de Estoque Baixo (<?= count($alertasBaixo) ?>):</strong>
    <?= e(implode(', ', array_map(fn($m) => $m['nome'] . ' (' . $m['quantidade_atual'] . ' ' . $m['unidade'] . ')', $alertasBaixo))) ?>.
</div>
<?php endif; ?>

<div class="split-grid">
    <section class="panel">
        <div class="panel-header">
            <h2><?= $editando ? 'Editar Medicamento' : 'Cadastrar Medicamento' ?></h2>
            <?php if ($editando): ?><a href="estoque.php" class="btn btn-secondary btn-small">Cancelar</a><?php endif; ?>
        </div>
        <form method="post">
            <input type="hidden" name="acao" value="salvar_medicamento" />
            <input type="hidden" name="id" value="<?= (int) ($editando['id'] ?? 0) ?>" />
            <div class="form-grid">
                <div class="field full">
                    <label>Nome do medicamento / insumo *</label>
                    <input name="nome" required value="<?= e($editando['nome'] ?? '') ?>" placeholder="Ex.: Vacina V10 Polivalente" />
                </div>
                <div class="field">
                    <label>Categoria *</label>
                    <input name="categoria" required value="<?= e($editando['categoria'] ?? '') ?>" placeholder="Ex.: Vacinas, Antibióticos" />
                </div>
                <div class="field">
                    <label>Unidade *</label>
                    <input name="unidade" required value="<?= e($editando['unidade'] ?? 'Unidade') ?>" placeholder="Ex.: Dose, Caixa, Frasco" />
                </div>
                <div class="field">
                    <label>Lote</label>
                    <input name="lote" value="<?= e($editando['lote'] ?? '') ?>" placeholder="Ex.: LOTE-26A" />
                </div>
                <div class="field">
                    <label>Validade</label>
                    <input type="date" name="validade" value="<?= e($editando['validade'] ?? '') ?>" />
                </div>
                <div class="field">
                    <label>Quantidade disponível *</label>
                    <input type="number" min="0" name="quantidade_atual" required value="<?= (int) ($editando['quantidade_atual'] ?? 0) ?>" />
                </div>
                <div class="field">
                    <label>Estoque mínimo (alerta) *</label>
                    <input type="number" min="0" name="estoque_minimo" required value="<?= (int) ($editando['estoque_minimo'] ?? 5) ?>" />
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><?= $editando ? 'Salvar Alterações' : 'Cadastrar Medicamento' ?></button>
            </div>
        </form>
    </section>

    <section class="panel">
        <div class="panel-header"><h2>Registrar Entrada / Saída</h2></div>
        <form method="post">
            <input type="hidden" name="acao" value="movimentar" />
            <div class="form-grid">
                <div class="field full">
                    <label>Medicamento *</label>
                    <select name="medicamento_id" required>
                        <option value="">Selecione o medicamento</option>
                        <?php foreach ($medicamentos as $m): ?>
                            <option value="<?= (int) $m['id'] ?>">
                                <?= e($m['nome']) ?> (Disponível: <?= (int) $m['quantidade_atual'] ?> <?= e($m['unidade']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Tipo de movimentação *</label>
                    <select name="tipo" required>
                        <option value="Entrada">Entrada (Reposição)</option>
                        <option value="Saída">Saída (Uso / Dispensa)</option>
                    </select>
                </div>
                <div class="field">
                    <label>Quantidade *</label>
                    <input type="number" min="1" name="quantidade" required value="1" />
                </div>
                <div class="field full">
                    <label>Motivo / Observação *</label>
                    <input name="motivo" required placeholder="Ex.: Compra fornecedor, aplicação em consulta..." />
                </div>
            </div>
            <div class="form-actions"><button type="submit" class="btn btn-primary">Confirmar Movimentação</button></div>
        </form>
    </section>
</div>

<section class="panel">
    <div class="panel-header"><h2>Medicamentos em Estoque (<?= count($medicamentos) ?>)</h2></div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Medicamento</th><th>Categoria</th><th>Lote / Validade</th><th>Disponível</th><th>Mínimo</th><th>Situação</th><th>Ações</th></tr>
            </thead>
            <tbody>
            <?php foreach ($medicamentos as $m):
                $baixo = (int) $m['quantidade_atual'] <= (int) $m['estoque_minimo'];
            ?>
                <tr>
                    <td><strong><?= e($m['nome']) ?></strong></td>
                    <td><?= e($m['categoria']) ?></td>
                    <td><?= e($m['lote'] ?: '—') ?><br /><small style="color:var(--muted)"><?= $m['validade'] ? e(date('d/m/Y', strtotime($m['validade']))) : 'Sem validade' ?></small></td>
                    <td><strong><?= (int) $m['quantidade_atual'] ?></strong> <?= e($m['unidade']) ?></td>
                    <td><?= (int) $m['estoque_minimo'] ?></td>
                    <td><span class="badge <?= $baixo ? 'badge-alerta' : 'badge-ativo' ?>"><?= $baixo ? 'Estoque Baixo' : 'Normal' ?></span></td>
                    <td class="actions-cell">
                        <a href="estoque.php?editar=<?= (int) $m['id'] ?>" class="btn btn-secondary btn-small">Editar</a>
                        <form method="post" onsubmit="return confirm('Deseja excluir este medicamento e seu histórico?');">
                            <input type="hidden" name="acao" value="excluir_medicamento" />
                            <input type="hidden" name="id" value="<?= (int) $m['id'] ?>" />
                            <button type="submit" class="btn btn-danger btn-small">Excluir</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <div class="panel-header"><h2>Histórico Recente de Entradas e Saídas</h2></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Data / Hora</th><th>Medicamento</th><th>Tipo</th><th>Quantidade</th><th>Motivo</th></tr></thead>
            <tbody>
            <?php if (!$movimentacoes): ?>
                <tr><td colspan="5">Nenhuma movimentação registrada ainda.</td></tr>
            <?php else: foreach ($movimentacoes as $mv): ?>
                <tr>
                    <td><?= e(date('d/m/Y H:i', strtotime($mv['data_movimentacao']))) ?></td>
                    <td><strong><?= e($mv['med_nome']) ?></strong></td>
                    <td><span class="badge badge-<?= $mv['tipo'] === 'Entrada' ? 'entrada' : 'saida' ?>"><?= e($mv['tipo']) ?></span></td>
                    <td><?= (int) $mv['quantidade'] ?> <?= e($mv['unidade']) ?></td>
                    <td><?= e($mv['motivo']) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php renderAdminFooter(); ?>
