<?php
declare(strict_types=1);
require_once __DIR__ . '/../conexao.php';
require_once __DIR__ . '/../verifica_login.php';
require_once __DIR__ . '/layout.php';
requireAuth();

$pdo = getDB();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['marcar_lida'])) {
    $stmt = $pdo->prepare('UPDATE mensagens_contato SET lida = 1 WHERE id = ?');
    $stmt->execute([(int) $_POST['marcar_lida']]);
}

$mensagens = $pdo->query('SELECT * FROM mensagens_contato ORDER BY id DESC')->fetchAll();
renderAdminHeader('Mensagens da Landing Page', 'mensagens');
?>
<section class="panel">
    <div class="panel-header">
        <h2>Solicitações Recebidas pelo Site (<?= count($mensagens) ?>)</h2>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Data</th><th>Nome</th><th>Contato</th><th>Assunto</th><th>Mensagem</th><th>Status</th></tr>
            </thead>
            <tbody>
            <?php if (!$mensagens): ?>
                <tr><td colspan="6">Nenhuma mensagem recebida ainda pela Landing Page.</td></tr>
            <?php else: foreach ($mensagens as $m): ?>
                <tr>
                    <td><?= e(date('d/m/Y H:i', strtotime($m['criado_em']))) ?></td>
                    <td><strong><?= e($m['nome']) ?></strong></td>
                    <td><?= e($m['telefone']) ?><br /><small style="color:var(--muted)"><?= e($m['email']) ?></small></td>
                    <td><?= e($m['assunto']) ?></td>
                    <td><?= e($m['mensagem']) ?></td>
                    <td>
                        <?php if ((int) $m['lida'] === 1): ?>
                            <span class="badge badge-concluida">Lida</span>
                        <?php else: ?>
                            <form method="post">
                                <input type="hidden" name="marcar_lida" value="<?= (int) $m['id'] ?>" />
                                <button type="submit" class="btn btn-secondary btn-small">Marcar lida</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php renderAdminFooter(); ?>
