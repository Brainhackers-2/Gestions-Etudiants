<?php
$page_title = 'Étudiants';
require_once '../../includes/header.php';
$db = getDB();

// ── Paramètres ────────────────────────────────────────────────
$filiere_id = $_GET['filiere']  ?? '';
$classe_id  = $_GET['classe']   ?? '';
$statut     = $_GET['statut']   ?? '';
$search     = trim($_GET['q']   ?? '');
$page       = max(1, (int)($_GET['page'] ?? 1));
$per_page   = 10;

// ── Export CSV ────────────────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="etudiants_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM UTF-8
    fputcsv($out, ['Matricule','Nom','Prénom','Sexe','Classe','Filière','Email','Téléphone','Statut','Inscrit le'], ';');
    $all = $db->query("SELECT e.*, c.libelle AS classe, f.libelle AS filiere FROM etudiants e JOIN classes c ON c.id=e.classe_id JOIN filieres f ON f.id=c.filiere_id ORDER BY e.nom")->fetchAll();
    foreach ($all as $r) {
        fputcsv($out, [$r['matricule'],$r['nom'],$r['prenom'],$r['sexe'],$r['classe'],$r['filiere'],$r['email'],$r['telephone'],$r['statut'],date('d/m/Y',strtotime($r['created_at']))], ';');
    }
    fclose($out);
    exit;
}

// ── Requête filtrée ───────────────────────────────────────────
$where  = ['1=1'];
$params = [];

if ($filiere_id) { $where[] = 'f.id = ?'; $params[] = $filiere_id; }
if ($classe_id)  { $where[] = 'c.id = ?'; $params[] = $classe_id; }
if ($statut)     { $where[] = 'e.statut = ?'; $params[] = $statut; }
if ($search)     {
    $where[] = '(e.nom LIKE ? OR e.prenom LIKE ? OR e.matricule LIKE ? OR e.email LIKE ?)';
    $like = "%$search%";
    $params = array_merge($params, [$like, $like, $like, $like]);
}

$where_sql = implode(' AND ', $where);

// Total pour pagination
$count_stmt = $db->prepare("SELECT COUNT(*) FROM etudiants e JOIN classes c ON c.id=e.classe_id JOIN filieres f ON f.id=c.filiere_id WHERE $where_sql");
$count_stmt->execute($params);
$total      = (int)$count_stmt->fetchColumn();
$pages      = max(1, ceil($total / $per_page));
$page       = min($page, $pages);
$offset     = ($page - 1) * $per_page;

// Requête principale
$sql = "
    SELECT e.*, c.libelle AS classe, f.libelle AS filiere,
           ROUND((SELECT AVG(note) FROM notes WHERE etudiant_id = e.id), 2) AS moyenne
    FROM etudiants e
    JOIN classes c ON c.id = e.classe_id
    JOIN filieres f ON f.id = c.filiere_id
    WHERE $where_sql
    ORDER BY e.nom, e.prenom
    LIMIT $per_page OFFSET $offset
";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$etudiants = $stmt->fetchAll();

$filieres = $db->query("SELECT * FROM filieres ORDER BY libelle")->fetchAll();
$classes  = $db->query("SELECT c.*, f.libelle AS filiere FROM classes c JOIN filieres f ON f.id=c.filiere_id ORDER BY f.libelle, c.niveau")->fetchAll();

// URL de base pour pagination
function buildUrl(array $extra = []): string {
    global $filiere_id, $classe_id, $statut, $search;
    $p = array_filter(array_merge(['filiere'=>$filiere_id,'classe'=>$classe_id,'statut'=>$statut,'q'=>$search], $extra));
    return 'liste.php?' . http_build_query($p);
}
?>

<p class="page-desc">Gérez l'ensemble des étudiants — filtrage, recherche, export CSV et accès aux fiches individuelles.</p>

<!-- Filtres -->
<div class="card">
    <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
        <div class="form-group" style="flex:1;min-width:150px">
            <label>Filière</label>
            <select name="filiere">
                <option value="">Toutes</option>
                <?php foreach ($filieres as $f): ?>
                <option value="<?= $f['id'] ?>" <?= $filiere_id==$f['id']?'selected':'' ?>><?= sanitize($f['libelle']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="flex:1;min-width:150px">
            <label>Classe</label>
            <select name="classe">
                <option value="">Toutes</option>
                <?php foreach ($classes as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $classe_id==$c['id']?'selected':'' ?>><?= sanitize($c['libelle']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="flex:1;min-width:130px">
            <label>Statut</label>
            <select name="statut">
                <option value="">Tous</option>
                <?php foreach (['Actif','Suspendu','Diplômé','Abandonné'] as $s): ?>
                <option value="<?= $s ?>" <?= $statut===$s?'selected':'' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="flex:2;min-width:180px">
            <label>Recherche</label>
            <input type="text" name="q" value="<?= sanitize($search) ?>" placeholder="Nom, prénom, matricule…">
        </div>
        <div>
            <button type="submit" class="btn btn-primary">🔍 Filtrer</button>
            <a href="liste.php" class="btn btn-outline">Réinitialiser</a>
        </div>
    </form>
</div>

<!-- Toolbar -->
<div class="toolbar no-print">
    <div class="page-info">
        <strong class="text-gold"><?= $total ?></strong> étudiant(s) trouvé(s)
        <?php if ($pages > 1): ?> — Page <strong><?= $page ?></strong> / <?= $pages ?><?php endif; ?>
    </div>
    <div class="btn-group">
        <?php if (hasRole('admin','enseignant')): ?>
        <a href="ajouter.php" class="btn btn-primary">➕ Ajouter</a>
        <?php endif; ?>
        <a href="<?= buildUrl(['export'=>'csv']) ?>" class="btn btn-success">⬇️ Export CSV</a>
    </div>
</div>

<!-- Table -->
<div class="card">
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Matricule</th>
                    <th>Nom & Prénom</th>
                    <th>Classe / Filière</th>
                    <th>Contact</th>
                    <th>Moy.</th>
                    <th>Statut</th>
                    <th class="no-print">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($etudiants)): ?>
            <tr><td colspan="7" class="text-center text-muted" style="padding:32px">Aucun étudiant trouvé.</td></tr>
            <?php else: ?>
            <?php foreach ($etudiants as $e): ?>
            <?php $badge = match($e['statut']) { 'Actif'=>'success','Suspendu'=>'warning','Diplômé'=>'info', default=>'danger' }; ?>
            <?php [$men, $nc] = $e['moyenne'] ? getMention((float)$e['moyenne']) : ['—','—']; ?>
            <tr>
                <td><span style="font-family:'JetBrains Mono',monospace;font-size:0.78rem;color:var(--gold)"><?= sanitize($e['matricule']) ?></span></td>
                <td>
                    <?php if ($e['photo'] && file_exists(UPLOAD_DIR . $e['photo'])): ?>
                    <img src="<?= rootPath() ?>assets/uploads/<?= sanitize($e['photo']) ?>" style="width:30px;height:30px;border-radius:50%;object-fit:cover;margin-right:8px;vertical-align:middle">
                    <?php endif; ?>
                    <strong><?= sanitize($e['nom'].' '.$e['prenom']) ?></strong><br>
                    <small class="text-muted"><?= $e['sexe']==='M'?'♂':'♀' ?> <?= $e['date_naissance'] ? date('d/m/Y',strtotime($e['date_naissance'])) : '' ?></small>
                </td>
                <td><?= sanitize($e['classe']) ?><br><small class="text-muted"><?= sanitize($e['filiere']) ?></small></td>
                <td><small><?= sanitize($e['email'] ?? '—') ?><br><?= sanitize($e['telephone'] ?? '') ?></small></td>
                <td><?= $e['moyenne'] ? '<span class="note-value note-'.$nc.'">'.$e['moyenne'].'</span>' : '<span class="text-muted">—</span>' ?></td>
                <td><span class="badge badge-<?= $badge ?>"><?= $e['statut'] ?></span></td>
                <td class="no-print">
                    <div class="btn-group">
                        <a href="voir.php?id=<?= $e['id'] ?>" class="btn btn-outline btn-sm btn-icon" title="Voir">👁</a>
                        <?php if (hasRole('admin','enseignant')): ?>
                        <a href="modifier.php?id=<?= $e['id'] ?>" class="btn btn-info btn-sm btn-icon" title="Modifier">✏️</a>
                        <?php endif; ?>
                        <?php if (hasRole('admin')): ?>
                        <a href="supprimer.php?id=<?= $e['id'] ?>"
                           class="btn btn-danger btn-sm btn-icon"
                           data-confirm="Supprimer définitivement <?= sanitize($e['prenom'].' '.$e['nom']) ?> ? Toutes ses notes et absences seront supprimées."
                           data-confirm-title="Supprimer l'étudiant"
                           title="Supprimer">🗑</a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($pages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
        <a href="<?= buildUrl(['page' => $page-1]) ?>" class="page-link">‹</a>
        <?php endif; ?>
        <?php
        $from = max(1, $page - 2);
        $to   = min($pages, $page + 2);
        if ($from > 1) { echo '<a href="'.buildUrl(['page'=>1]).'" class="page-link">1</a>'; if ($from > 2) echo '<span class="text-muted" style="padding:0 4px">…</span>'; }
        for ($i = $from; $i <= $to; $i++): ?>
        <a href="<?= buildUrl(['page' => $i]) ?>" class="page-link <?= $i===$page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor;
        if ($to < $pages) { if ($to < $pages - 1) echo '<span class="text-muted" style="padding:0 4px">…</span>'; echo '<a href="'.buildUrl(['page'=>$pages]).'" class="page-link">'.$pages.'</a>'; }
        ?>
        <?php if ($page < $pages): ?>
        <a href="<?= buildUrl(['page' => $page+1]) ?>" class="page-link">›</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once '../../includes/footer.php'; ?>
