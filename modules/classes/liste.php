<?php
$page_title = 'Classes';
require_once '../../includes/header.php';
$db = getDB();

if (isset($_GET['del'])) {
    requireRole('admin');
    $did = (int)$_GET['del'];
    $nb = $db->prepare("SELECT COUNT(*) FROM etudiants WHERE classe_id=?"); $nb->execute([$did]);
    if ($nb->fetchColumn() > 0) setFlash('error','Impossible : des étudiants sont dans cette classe.');
    else { $db->prepare("DELETE FROM classes WHERE id=?")->execute([$did]); logAction('DELETE','classes',"Classe ID:$did supprimée"); setFlash('success','Classe supprimée.'); }
    redirect('liste.php');
}

$errors = []; $edit = null;
if (isset($_GET['edit'])) { $s=$db->prepare("SELECT * FROM classes WHERE id=?"); $s->execute([(int)$_GET['edit']]); $edit=$s->fetch(); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireRole('admin','enseignant');
    csrfVerify();
    $cid           = (int)($_POST['id'] ?? 0);
    $filiere_id    = (int)($_POST['filiere_id'] ?? 0);
    $niveau        = trim($_POST['niveau'] ?? '');
    $libelle       = trim($_POST['libelle'] ?? '');
    $annee         = trim($_POST['annee_scolaire'] ?? '2024-2025');
    $capacite      = (int)($_POST['capacite'] ?? 40);

    if (!$libelle)    $errors['libelle'] = 'Libellé requis';
    if (!$filiere_id) $errors['filiere_id'] = 'Filière requise';

    if (empty($errors)) {
        if ($cid) { $db->prepare("UPDATE classes SET filiere_id=?,niveau=?,libelle=?,annee_scolaire=?,capacite=? WHERE id=?")->execute([$filiere_id,$niveau,$libelle,$annee,$capacite,$cid]); setFlash('success','Classe mise à jour.'); }
        else { $db->prepare("INSERT INTO classes (filiere_id,niveau,libelle,annee_scolaire,capacite) VALUES (?,?,?,?,?)")->execute([$filiere_id,$niveau,$libelle,$annee,$capacite]); logAction('CREATE','classes',"Classe $libelle créée"); setFlash('success',"Classe $libelle créée !"); }
        redirect('liste.php');
    }
}

$classes  = $db->query("SELECT c.*, f.libelle AS filiere, COUNT(e.id) AS nb, c.capacite FROM classes c JOIN filieres f ON f.id=c.filiere_id LEFT JOIN etudiants e ON e.classe_id=c.id GROUP BY c.id ORDER BY f.libelle, c.niveau")->fetchAll();
$filieres = $db->query("SELECT * FROM filieres ORDER BY libelle")->fetchAll();
$fd = $edit ?? [];
?>

<p class="page-desc">Gérez les classes par filière, niveau et année scolaire.</p>

<div style="display:grid;grid-template-columns:1fr 320px;gap:20px;align-items:start">
<div class="card">
    <div class="card-header"><span class="card-title">Classes (<?= count($classes) ?>)</span></div>
    <div class="table-wrapper">
        <table>
            <thead><tr><th>Libellé</th><th>Filière</th><th>Niveau</th><th>Année</th><th>Effectif / Cap.</th><th class="no-print">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($classes as $c): ?>
            <?php $pct = $c['capacite'] > 0 ? round($c['nb']/$c['capacite']*100) : 0; ?>
            <tr>
                <td><strong><?= sanitize($c['libelle']) ?></strong></td>
                <td><span class="badge badge-gold"><?= sanitize($c['filiere']) ?></span></td>
                <td><span class="badge badge-info"><?= sanitize($c['niveau']) ?></span></td>
                <td><small class="text-muted"><?= sanitize($c['annee_scolaire']) ?></small></td>
                <td>
                    <strong class="text-gold"><?= $c['nb'] ?></strong><span class="text-muted"> / <?= $c['capacite'] ?></span>
                    <div class="progress" style="margin-top:4px;width:80px">
                        <div class="progress-bar" style="width:<?= $pct ?>%;background:<?= $pct > 90 ? 'var(--danger)' : ($pct > 70 ? 'var(--warning)' : 'var(--success)') ?>"></div>
                    </div>
                </td>
                <td class="no-print">
                    <div class="btn-group">
                        <a href="liste.php?edit=<?= $c['id'] ?>" class="btn btn-info btn-sm btn-icon">✏️</a>
                        <?php if (hasRole('admin')): ?>
                        <a href="liste.php?del=<?= $c['id'] ?>" class="btn btn-danger btn-sm btn-icon"
                           data-confirm="Supprimer la classe <?= sanitize($c['libelle']) ?> ?"
                           data-confirm-title="Supprimer la classe">🗑</a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header"><span class="card-title"><?= $edit ? '✏️ Modifier' : '➕ Nouvelle classe' ?></span><?php if ($edit): ?><a href="liste.php" class="btn btn-outline btn-sm">+ Nouveau</a><?php endif; ?></div>
    <form method="POST">
        <?= csrfField() ?>
        <?php if ($edit): ?><input type="hidden" name="id" value="<?= $edit['id'] ?>"><?php endif; ?>
        <div class="form-group" style="margin-bottom:14px">
            <label>Filière *</label>
            <select name="filiere_id" required>
                <option value="">-- Choisir --</option>
                <?php foreach ($filieres as $f): ?>
                <option value="<?= $f['id'] ?>" <?= ($fd['filiere_id']??0)==$f['id']?'selected':'' ?>><?= sanitize($f['libelle']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="margin-bottom:14px">
            <label>Niveau</label>
            <select name="niveau">
                <?php foreach (['L1','L2','L3','M1','M2','DUT1','DUT2'] as $n): ?>
                <option value="<?= $n ?>" <?= ($fd['niveau']??'L1')===$n?'selected':'' ?>><?= $n ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="margin-bottom:14px">
            <label>Libellé *</label>
            <input type="text" name="libelle" value="<?= sanitize($fd['libelle']??'') ?>" placeholder="L2 Informatique – IAGE" required>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:16px">
            <div class="form-group"><label>Année scolaire</label><input type="text" name="annee_scolaire" value="<?= sanitize($fd['annee_scolaire']??'2024-2025') ?>"></div>
            <div class="form-group"><label>Capacité</label><input type="number" name="capacite" value="<?= $fd['capacite']??40 ?>" min="1" max="200"></div>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%">💾 <?= $edit ? 'Mettre à jour' : 'Créer la classe' ?></button>
    </form>
</div>
</div>

<?php require_once '../../includes/footer.php'; ?>
