<?php
$page_title = 'Saisie des Notes';
require_once '../../includes/header.php';
$db = getDB();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireRole('admin','enseignant');
    csrfVerify();
    $etudiant_id = (int)$_POST['etudiant_id'];
    $matiere_id  = (int)$_POST['matiere_id'];
    $note        = (float)str_replace(',','.',$_POST['note']??'');
    $session     = $_POST['session'] ?? 'Normale';
    $semestre    = (int)($_POST['semestre']??1);
    $annee       = trim($_POST['annee_scolaire']??'2024-2025');

    if (!$etudiant_id) $errors['etudiant_id'] = 'Étudiant requis';
    if (!$matiere_id)  $errors['matiere_id']  = 'Matière requise';
    if ($note < 0 || $note > 20) $errors['note'] = 'Note invalide (0–20)';

    if (empty($errors)) {
        try {
            $db->prepare("INSERT INTO notes (etudiant_id,matiere_id,session,semestre,note,annee_scolaire,saisie_par) VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE note=VALUES(note), saisie_par=VALUES(saisie_par)")->execute([$etudiant_id,$matiere_id,$session,$semestre,$note,$annee,currentUser()['id']]);
            logAction('CREATE','notes',"Note saisie : étudiant $etudiant_id, matière $matiere_id, note $note");
            setFlash('success','Note enregistrée !');
            redirect('liste.php');
        } catch (PDOException $ex) {
            $errors['db'] = 'Erreur : '.$ex->getMessage();
        }
    }
}

$classe_id = $_GET['classe'] ?? '';
$where = $classe_id ? 'WHERE e.classe_id = ?' : '';
$params = $classe_id ? [$classe_id] : [];

$notes_list = $db->prepare("SELECT n.*, e.nom, e.prenom, e.matricule, m.libelle AS matiere, m.code, c.libelle AS classe, u.username AS saisi_par FROM notes n JOIN etudiants e ON e.id=n.etudiant_id JOIN matieres m ON m.id=n.matiere_id JOIN classes c ON c.id=e.classe_id LEFT JOIN utilisateurs u ON u.id=n.saisie_par $where ORDER BY e.nom, n.semestre, m.libelle LIMIT 300");
$notes_list->execute($params);
$notes_list = $notes_list->fetchAll();

$etudiants = $db->query("SELECT id, matricule, nom, prenom FROM etudiants ORDER BY nom")->fetchAll();
$matieres  = $db->query("SELECT * FROM matieres ORDER BY libelle")->fetchAll();
$classes   = $db->query("SELECT * FROM classes ORDER BY libelle")->fetchAll();
?>

<p class="page-desc">Saisissez les notes par étudiant et par matière. Une note existante sera mise à jour automatiquement.</p>

<div style="display:grid;grid-template-columns:1fr 340px;gap:20px;align-items:start">
<div>
    <div style="display:flex;gap:10px;align-items:center;margin-bottom:14px;flex-wrap:wrap" class="no-print">
        <div class="search-box">🔍 <input type="text" id="table-search" placeholder="Recherche…"></div>
        <form method="GET" style="display:flex;gap:6px">
            <select name="classe" onchange="this.form.submit()">
                <option value="">Toutes les classes</option>
                <?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>" <?= $classe_id==$c['id']?'selected':'' ?>><?= sanitize($c['libelle']) ?></option><?php endforeach; ?>
            </select>
        </form>
    </div>
    <div class="card">
        <div class="card-header"><span class="card-title">Notes (<?= count($notes_list) ?>)</span></div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Étudiant</th><th>Matière</th><th>S.</th><th>Session</th><th>Note</th><th>Mention</th><th>Saisi par</th></tr></thead>
                <tbody>
                <?php if (empty($notes_list)): ?>
                <tr><td colspan="7" class="text-center text-muted" style="padding:28px">Aucune note.</td></tr>
                <?php else: ?>
                <?php foreach ($notes_list as $n): ?>
                <?php [$men,$nc,$bc] = getMention((float)$n['note']); ?>
                <tr>
                    <td><strong><?= sanitize($n['nom'].' '.$n['prenom']) ?></strong><br><small class="text-muted"><?= sanitize($n['classe']) ?></small></td>
                    <td><code style="font-size:0.73rem"><?= sanitize($n['code']) ?></code><br><small><?= sanitize($n['matiere']) ?></small></td>
                    <td>S<?= $n['semestre'] ?></td>
                    <td><span class="badge <?= $n['session']==='Normale'?'badge-info':'badge-warning' ?>"><?= $n['session'] ?></span></td>
                    <td><span class="note-value note-<?= $nc ?>"><?= number_format($n['note'],2) ?></span></td>
                    <td><span class="badge badge-<?= $bc ?>"><?= $men ?></span></td>
                    <td><small class="text-muted"><?= sanitize($n['saisi_par']??'—') ?></small></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Formulaire -->
<?php if (hasRole('admin','enseignant')): ?>
<div class="card">
    <div class="card-header"><span class="card-title">➕ Saisir une note</span></div>
    <?php if (isset($errors['db'])): ?><div class="alert alert-error"><?= $errors['db'] ?></div><?php endif; ?>
    <form method="POST">
        <?= csrfField() ?>
        <div class="form-group" style="margin-bottom:14px">
            <label>Étudiant *</label>
            <select name="etudiant_id" required>
                <option value="">-- Choisir --</option>
                <?php foreach ($etudiants as $et): ?><option value="<?= $et['id'] ?>"><?= sanitize($et['nom'].' '.$et['prenom']) ?> – <?= sanitize($et['matricule']) ?></option><?php endforeach; ?>
            </select>
            <?php if (isset($errors['etudiant_id'])): ?><span class="field-error"><?= $errors['etudiant_id'] ?></span><?php endif; ?>
        </div>
        <div class="form-group" style="margin-bottom:14px">
            <label>Matière *</label>
            <select name="matiere_id" required>
                <option value="">-- Choisir --</option>
                <?php foreach ($matieres as $m): ?><option value="<?= $m['id'] ?>"><?= sanitize($m['libelle']) ?> (<?= $m['credits'] ?> crédits)</option><?php endforeach; ?>
            </select>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px">
            <div class="form-group"><label>Semestre</label><select name="semestre"><option value="1">S1</option><option value="2">S2</option></select></div>
            <div class="form-group"><label>Session</label><select name="session"><option value="Normale">Normale</option><option value="Rattrapage">Rattrapage</option></select></div>
        </div>
        <div class="form-group" style="margin-bottom:14px">
            <label>Note (0–20) *</label>
            <input type="number" name="note" min="0" max="20" step="0.25" placeholder="ex: 14.50" required>
            <?php if (isset($errors['note'])): ?><span class="field-error"><?= $errors['note'] ?></span><?php endif; ?>
        </div>
        <div class="form-group" style="margin-bottom:16px">
            <label>Année scolaire</label>
            <input type="text" name="annee_scolaire" value="2024-2025">
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%">💾 Enregistrer</button>
    </form>
</div>
<?php endif; ?>
</div>

<?php require_once '../../includes/footer.php'; ?>
