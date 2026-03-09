<?php
$page_title = 'Filières';
require_once '../../includes/header.php';
$db = getDB();

// Suppression
if (isset($_GET['del'])) {
    requireRole('admin');
    $del_id = (int)$_GET['del'];
    $nb = $db->prepare("SELECT COUNT(*) FROM classes WHERE filiere_id=?"); $nb->execute([$del_id]);
    if ($nb->fetchColumn() > 0) { setFlash('error','Impossible : des classes appartiennent à cette filière.'); }
    else { $db->prepare("DELETE FROM filieres WHERE id=?")->execute([$del_id]); logAction('DELETE','filieres',"Filière ID:$del_id supprimée"); setFlash('success','Filière supprimée.'); }
    redirect('liste.php');
}

$errors = [];
$edit = null;

// Modification
if (isset($_GET['edit'])) {
    $e = $db->prepare("SELECT * FROM filieres WHERE id=?"); $e->execute([(int)$_GET['edit']]); $edit = $e->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireRole('admin','enseignant');
    csrfVerify();
    $fid         = (int)($_POST['id'] ?? 0);
    $code        = strtoupper(trim($_POST['code'] ?? ''));
    $libelle     = trim($_POST['libelle'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $responsable = trim($_POST['responsable'] ?? '');

    if (!$code)    $errors['code'] = 'Code requis';
    if (!$libelle) $errors['libelle'] = 'Libellé requis';

    if (empty($errors)) {
        if ($fid) {
            $db->prepare("UPDATE filieres SET code=?,libelle=?,description=?,responsable=? WHERE id=?")->execute([$code,$libelle,$description,$responsable,$fid]);
            logAction('UPDATE','filieres',"Filière ID:$fid modifiée");
            setFlash('success','Filière mise à jour.');
        } else {
            $db->prepare("INSERT INTO filieres (code,libelle,description,responsable) VALUES (?,?,?,?)")->execute([$code,$libelle,$description,$responsable]);
            logAction('CREATE','filieres',"Filière $code créée");
            setFlash('success',"Filière $libelle créée !");
        }
        redirect('liste.php');
    }
}

$filieres = $db->query("SELECT f.*, COUNT(DISTINCT c.id) AS nb_classes, COUNT(DISTINCT e.id) AS nb_etudiants FROM filieres f LEFT JOIN classes c ON c.filiere_id=f.id LEFT JOIN etudiants e ON e.classe_id=c.id GROUP BY f.id ORDER BY f.libelle")->fetchAll();
?>

<p class="page-desc">Créez et gérez les filières de formation de l'université.</p>

<div class="two-col" style="align-items:start">
<div class="card">
    <div class="card-header"><span class="card-title">Filières (<?= count($filieres) ?>)</span></div>
    <div class="table-wrapper">
        <table>
            <thead><tr><th>Code</th><th>Libellé</th><th>Responsable</th><th>Classes</th><th>Étudiants</th><th class="no-print">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($filieres as $f): ?>
            <tr>
                <td><span class="badge badge-gold"><?= sanitize($f['code']) ?></span></td>
                <td><strong><?= sanitize($f['libelle']) ?></strong><?php if ($f['description']): ?><br><small class="text-muted"><?= sanitize(substr($f['description'],0,50)) ?>…</small><?php endif; ?></td>
                <td><small><?= sanitize($f['responsable']??'—') ?></small></td>
                <td><?= $f['nb_classes'] ?></td>
                <td><?= $f['nb_etudiants'] ?></td>
                <td class="no-print">
                    <div class="btn-group">
                        <a href="liste.php?edit=<?= $f['id'] ?>" class="btn btn-info btn-sm btn-icon" title="Modifier">✏️</a>
                        <?php if (hasRole('admin')): ?>
                        <a href="liste.php?del=<?= $f['id'] ?>" class="btn btn-danger btn-sm btn-icon"
                           data-confirm="Supprimer la filière <?= sanitize($f['libelle']) ?> ?"
                           data-confirm-title="Supprimer la filière" title="Supprimer">🗑</a>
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
    <div class="card-header"><span class="card-title"><?= $edit ? '✏️ Modifier' : '➕ Nouvelle filière' ?></span><?php if ($edit): ?><a href="liste.php" class="btn btn-outline btn-sm">+ Nouveau</a><?php endif; ?></div>
    <form method="POST">
        <?= csrfField() ?>
        <?php if ($edit): ?><input type="hidden" name="id" value="<?= $edit['id'] ?>"><?php endif; ?>
        <div class="form-group" style="margin-bottom:14px">
            <label>Code * (ex: INFO)</label>
            <input type="text" name="code" value="<?= sanitize($edit['code'] ?? '') ?>" placeholder="INFO" maxlength="10" style="text-transform:uppercase" required>
            <?php if (isset($errors['code'])): ?><span class="field-error"><?= $errors['code'] ?></span><?php endif; ?>
        </div>
        <div class="form-group" style="margin-bottom:14px">
            <label>Libellé *</label>
            <input type="text" name="libelle" value="<?= sanitize($edit['libelle'] ?? '') ?>" placeholder="Informatique" required>
            <?php if (isset($errors['libelle'])): ?><span class="field-error"><?= $errors['libelle'] ?></span><?php endif; ?>
        </div>
        <div class="form-group" style="margin-bottom:14px">
            <label>Responsable</label>
            <input type="text" name="responsable" value="<?= sanitize($edit['responsable'] ?? '') ?>" placeholder="Dr. Nom Prénom">
        </div>
        <div class="form-group" style="margin-bottom:16px">
            <label>Description</label>
            <textarea name="description" placeholder="Description de la filière…"><?= sanitize($edit['description'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%">💾 <?= $edit ? 'Mettre à jour' : 'Créer la filière' ?></button>
    </form>
</div>
</div>

<?php require_once '../../includes/footer.php'; ?>
