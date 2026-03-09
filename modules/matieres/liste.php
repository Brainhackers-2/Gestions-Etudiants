<?php
$page_title = 'Matières';
require_once '../../includes/header.php';
$db = getDB();

// Suppression
if (isset($_GET['del'])) {
    requireRole('admin');
    $did = (int)$_GET['del'];
    $nb = $db->prepare("SELECT COUNT(*) FROM notes WHERE matiere_id=?"); $nb->execute([$did]);
    if ($nb->fetchColumn() > 0) setFlash('error','Impossible : des notes sont liées à cette matière.');
    else { $db->prepare("DELETE FROM matieres WHERE id=?")->execute([$did]); logAction('DELETE','matieres',"Matière ID:$did supprimée"); setFlash('success','Matière supprimée.'); }
    redirect('liste.php');
}

$errors = []; $edit = null;
if (isset($_GET['edit'])) { $s=$db->prepare("SELECT * FROM matieres WHERE id=?"); $s->execute([(int)$_GET['edit']]); $edit=$s->fetch(); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireRole('admin','enseignant');
    csrfVerify();
    $mid        = (int)($_POST['id'] ?? 0);
    $code       = strtoupper(trim($_POST['code'] ?? ''));
    $libelle    = trim($_POST['libelle'] ?? '');
    $credits    = (int)($_POST['credits'] ?? 3);
    $coef       = (float)str_replace(',','.',$_POST['coefficient'] ?? 1);
    $filiere_id = (int)($_POST['filiere_id'] ?? 0);
    $niveau     = trim($_POST['niveau'] ?? '');
    $semestre   = (int)($_POST['semestre'] ?? 1);
    $enseignant = trim($_POST['enseignant'] ?? '');

    if (!$code)    $errors['code'] = 'Code requis';
    if (!$libelle) $errors['libelle'] = 'Libellé requis';
    if (!$filiere_id) $errors['filiere_id'] = 'Filière requise';

    if (empty($errors)) {
        if ($mid) { $db->prepare("UPDATE matieres SET code=?,libelle=?,credits=?,coefficient=?,filiere_id=?,niveau=?,semestre=?,enseignant=? WHERE id=?")->execute([$code,$libelle,$credits,$coef,$filiere_id,$niveau,$semestre,$enseignant,$mid]); setFlash('success','Matière mise à jour.'); }
        else { $db->prepare("INSERT INTO matieres (code,libelle,credits,coefficient,filiere_id,niveau,semestre,enseignant) VALUES (?,?,?,?,?,?,?,?)")->execute([$code,$libelle,$credits,$coef,$filiere_id,$niveau,$semestre,$enseignant]); logAction('CREATE','matieres',"Matière $code créée"); setFlash('success',"Matière $libelle créée !"); }
        redirect('liste.php');
    }
}

$matieres = $db->query("SELECT m.*, f.libelle AS filiere FROM matieres m JOIN filieres f ON f.id=m.filiere_id ORDER BY f.libelle, m.niveau, m.libelle")->fetchAll();
$filieres = $db->query("SELECT * FROM filieres ORDER BY libelle")->fetchAll();
?>

<p class="page-desc">Gérez toutes les matières par filière, niveau et semestre.</p>

<div style="display:grid;grid-template-columns:1fr 360px;gap:20px;align-items:start">
<div class="card">
    <div class="card-header">
        <span class="card-title">Matières (<?= count($matieres) ?>)</span>
        <div class="search-box no-print">🔍 <input type="text" id="table-search" placeholder="Recherche…"></div>
    </div>
    <div class="table-wrapper">
        <table>
            <thead><tr><th>Code</th><th>Matière</th><th>Filière</th><th>Niveau / Sem.</th><th>Crédits</th><th>Enseignant</th><th class="no-print">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($matieres as $m): ?>
            <tr>
                <td><code style="font-size:0.75rem"><?= sanitize($m['code']) ?></code></td>
                <td><strong><?= sanitize($m['libelle']) ?></strong></td>
                <td><span class="badge badge-gold"><?= sanitize($m['filiere']) ?></span></td>
                <td><span class="badge badge-info"><?= sanitize($m['niveau']) ?></span> S<?= $m['semestre'] ?></td>
                <td><strong class="text-gold"><?= $m['credits'] ?></strong> <small class="text-muted">× <?= $m['coefficient'] ?></small></td>
                <td><small><?= sanitize($m['enseignant']??'—') ?></small></td>
                <td class="no-print">
                    <div class="btn-group">
                        <a href="liste.php?edit=<?= $m['id'] ?>" class="btn btn-info btn-sm btn-icon">✏️</a>
                        <?php if (hasRole('admin')): ?>
                        <a href="liste.php?del=<?= $m['id'] ?>" class="btn btn-danger btn-sm btn-icon"
                           data-confirm="Supprimer la matière <?= sanitize($m['libelle']) ?> ?"
                           data-confirm-title="Supprimer la matière">🗑</a>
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
    <div class="card-header"><span class="card-title"><?= $edit ? '✏️ Modifier' : '➕ Nouvelle matière' ?></span><?php if ($edit): ?><a href="liste.php" class="btn btn-outline btn-sm">+ Nouveau</a><?php endif; ?></div>
    <form method="POST">
        <?= csrfField() ?>
        <?php if ($edit): ?><input type="hidden" name="id" value="<?= $edit['id'] ?>"><?php endif; ?>
        <?php
        $fd = $edit ?? [];
        $fields = [
            ['code','Code * (ex: INFO-L2-BD)','text','',10],
            ['libelle','Libellé *','text','Bases de Données…',14],
            ['enseignant','Enseignant','text','Dr. Nom Prénom',14],
        ];
        foreach ($fields as [$name,$lab,$type,$placeholder,$mb]):
        ?>
        <div class="form-group" style="margin-bottom:<?= $mb ?>px">
            <label><?= $lab ?></label>
            <input type="<?= $type ?>" name="<?= $name ?>" value="<?= sanitize($fd[$name]??'') ?>" placeholder="<?= $placeholder ?>" <?= in_array($name,['code','libelle'])?'required':'' ?>>
            <?php if (isset($errors[$name])): ?><span class="field-error"><?= $errors[$name] ?></span><?php endif; ?>
        </div>
        <?php endforeach; ?>
        <div class="form-group" style="margin-bottom:14px">
            <label>Filière *</label>
            <select name="filiere_id" required>
                <option value="">-- Choisir --</option>
                <?php foreach ($filieres as $f): ?>
                <option value="<?= $f['id'] ?>" <?= ($fd['filiere_id']??0)==$f['id']?'selected':'' ?>><?= sanitize($f['libelle']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['filiere_id'])): ?><span class="field-error"><?= $errors['filiere_id'] ?></span><?php endif; ?>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px">
            <div class="form-group">
                <label>Niveau</label>
                <select name="niveau">
                    <?php foreach (['L1','L2','L3','M1','M2'] as $n): ?>
                    <option value="<?= $n ?>" <?= ($fd['niveau']??'L1')===$n?'selected':'' ?>><?= $n ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Semestre</label>
                <select name="semestre">
                    <option value="1" <?= ($fd['semestre']??1)==1?'selected':'' ?>>Semestre 1</option>
                    <option value="2" <?= ($fd['semestre']??0)==2?'selected':'' ?>>Semestre 2</option>
                </select>
            </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:16px">
            <div class="form-group"><label>Crédits</label><input type="number" name="credits" value="<?= $fd['credits']??3 ?>" min="1" max="10"></div>
            <div class="form-group"><label>Coefficient</label><input type="number" name="coefficient" value="<?= $fd['coefficient']??1 ?>" step="0.5" min="0.5" max="5"></div>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%">💾 <?= $edit ? 'Mettre à jour' : 'Créer la matière' ?></button>
    </form>
</div>
</div>

<?php require_once '../../includes/footer.php'; ?>
