<?php
$page_title = 'Journal d\'activité';
require_once '../../includes/header.php';
requireRole('admin');
$db = getDB();

$module  = $_GET['module'] ?? '';
$action  = $_GET['action'] ?? '';
$page    = max(1,(int)($_GET['page']??1));
$per     = 25;

$where = ['1=1']; $params = [];
if ($module) { $where[] = 'module=?'; $params[] = $module; }
if ($action) { $where[] = 'action=?'; $params[] = $action; }
$ws = implode(' AND ', $where);

$total  = $db->prepare("SELECT COUNT(*) FROM logs WHERE $ws"); $total->execute($params); $total = (int)$total->fetchColumn();
$pages  = max(1,ceil($total/$per));
$offset = ($page-1)*$per;

$logs = $db->prepare("SELECT * FROM logs WHERE $ws ORDER BY created_at DESC LIMIT $per OFFSET $offset");
$logs->execute($params);
$logs = $logs->fetchAll();

$modules = $db->query("SELECT DISTINCT module FROM logs WHERE module IS NOT NULL ORDER BY module")->fetchAll(PDO::FETCH_COLUMN);
$actions = $db->query("SELECT DISTINCT action FROM logs ORDER BY action")->fetchAll(PDO::FETCH_COLUMN);
?>

<p class="page-desc">Journal complet de toutes les actions effectuées dans l'application (admin seulement).</p>

<div class="card">
    <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
        <div class="form-group" style="flex:1;min-width:140px">
            <label>Module</label>
            <select name="module"><option value="">Tous</option><?php foreach ($modules as $m): ?><option value="<?= sanitize($m) ?>" <?= $module===$m?'selected':'' ?>><?= sanitize($m) ?></option><?php endforeach; ?></select>
        </div>
        <div class="form-group" style="flex:1;min-width:140px">
            <label>Action</label>
            <select name="action"><option value="">Toutes</option><?php foreach ($actions as $a): ?><option value="<?= sanitize($a) ?>" <?= $action===$a?'selected':'' ?>><?= sanitize($a) ?></option><?php endforeach; ?></select>
        </div>
        <div><button type="submit" class="btn btn-primary">🔍 Filtrer</button> <a href="liste.php" class="btn btn-outline">Reset</a></div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title">Journal (<?= $total ?> entrées)</span>
        <span class="text-muted" style="font-size:0.78rem">Page <?= $page ?>/<?= $pages ?></span>
    </div>
    <div class="table-wrapper">
        <table>
            <thead><tr><th>Date & heure</th><th>Utilisateur</th><th>Action</th><th>Module</th><th>Détails</th><th>IP</th></tr></thead>
            <tbody>
            <?php if (empty($logs)): ?>
            <tr><td colspan="6" class="text-center text-muted" style="padding:28px">Aucun log trouvé.</td></tr>
            <?php else: ?>
            <?php foreach ($logs as $l): ?>
            <?php
            $action_badge = match($l['action']) {
                'CREATE' => 'success', 'LOGIN' => 'info',
                'DELETE' => 'danger',  'LOGOUT' => 'warning',
                'UPDATE' => 'gold',    'IMPORT' => 'purple',
                default  => 'info'
            };
            ?>
            <tr>
                <td><span style="font-family:'JetBrains Mono',monospace;font-size:0.75rem"><?= date('d/m/Y H:i:s',strtotime($l['created_at'])) ?></span></td>
                <td><strong><?= sanitize($l['username'] ?? 'système') ?></strong></td>
                <td><span class="badge badge-<?= $action_badge ?>"><?= sanitize($l['action']) ?></span></td>
                <td><span class="badge badge-gold" style="font-size:0.68rem"><?= sanitize($l['module'] ?? '—') ?></span></td>
                <td><small class="text-muted"><?= sanitize(substr($l['details']??'',0,80)) ?><?= strlen($l['details']??'')>80?'…':'' ?></small></td>
                <td><code style="font-size:0.7rem;color:var(--gray-500)"><?= sanitize($l['ip_address']??'—') ?></code></td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pages > 1): ?>
    <div class="pagination">
        <?php if ($page>1): ?><a href="?page=<?= $page-1 ?>&module=<?= urlencode($module) ?>&action=<?= urlencode($action) ?>" class="page-link">‹</a><?php endif; ?>
        <?php for ($i=max(1,$page-2); $i<=min($pages,$page+2); $i++): ?><a href="?page=<?= $i ?>&module=<?= urlencode($module) ?>&action=<?= urlencode($action) ?>" class="page-link <?= $i===$page?'active':'' ?>"><?= $i ?></a><?php endfor; ?>
        <?php if ($page<$pages): ?><a href="?page=<?= $page+1 ?>&module=<?= urlencode($module) ?>&action=<?= urlencode($action) ?>" class="page-link">›</a><?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once '../../includes/footer.php'; ?>
