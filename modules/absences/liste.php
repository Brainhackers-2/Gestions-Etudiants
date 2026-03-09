<?php
$page_title = 'Gestion des Absences';
require_once '../../includes/header.php';
$db = getDB();

// Suppression
if (isset($_GET['del'])) {
    requireRole('admin','enseignant');
    $db->prepare("DELETE FROM absences WHERE id=?")->execute([(int)$_GET['del']]);
    setFlash('success','Absence supprimée.'); redirect('liste.php');
}

// Justifier
if (isset($_GET['justifier'])) {
    requireRole('admin','enseignant');
    $db->prepare("UPDATE absences SET justifiee=1 WHERE id=?")->execute([(int)$_GET['justifier']]);
    setFlash('success','Absence marquée comme justifiée.'); redirect('liste.php');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireRole('admin','enseignant');
    csrfVerify();
    $etudiant_id  = (int)($_POST['etudiant_id'] ?? 0);
    $matiere_id   = (int)($_POST['matiere_id'] ?? 0);
    $date_absence = $_POST['date_absence'] ?? '';
    $nb_heures    = (float)($_POST['nb_heures'] ?? 1.5);
    $justifiee    = isset($_POST['justifiee']) ? 1 : 0;
    $motif        = trim($_POST['motif'] ?? '');

    if (!$etudiant_id)  $errors['etudiant_id'] = 'Étudiant requis';
    if (!$matiere_id)   $errors['matiere_id']  = 'Matière requise';
    if (!$date_absence) $errors['date_absence'] = 'Date requise';

    if (empty($errors)) {
        $db->prepare("INSERT INTO absences (etudiant_id,matiere_id,date_absence,nb_heures,justifiee,motif) VALUES (?,?,?,?,?,?)")->execute([$etudiant_id,$matiere_id,$date_absence,$nb_heures,$justifiee,$motif?:null]);
        logAction('CREATE','absences',"Absence enregistrée étudiant ID:$etudiant_id");
        setFlash('success','Absence enregistrée.'); redirect('liste.php');
    }
}

// Filtres
$classe_id = $_GET['classe'] ?? '';
$statut    = $_GET['statut'] ?? '';
$where = '1=1';
$params = [];
if ($classe_id) { $where .= ' AND c.id = ?'; $params[] = $classe_id; }
if ($statut === 'injustifiee') { $where .= ' AND a.justifiee = 0'; }
if ($statut === 'justifiee')   { $where .= ' AND a.justifiee = 1'; }

$absences = $db->prepare("
    SELECT a.*, e.nom, e.prenom, e.matricule, m.libelle AS matiere, c.libelle AS classe
    FROM absences a
    JOIN etudiants e ON e.id=a.etudiant_id
    JOIN matieres m  ON m.id=a.matiere_id
    JOIN classes c   ON c.id=e.classe_id
    WHERE $where
    ORDER BY a.date_absence DESC
    LIMIT 200
");
$absences->execute($params);
$absences = $absences->fetchAll();

// Stats
$stats = $db->query("SELECT SUM(CASE WHEN justifiee=0 THEN 1 ELSE 0 END) AS inj, SUM(CASE WHEN justifiee=1 THEN 1 ELSE 0 END) AS jus, COUNT(*) AS total, SUM(nb_heures) AS heures FROM absences")->fetch();

$etudiants = $db->query("SELECT id, matricule, nom, prenom FROM etudiants WHERE statut='Actif' ORDER BY nom")->fetchAll();
$matieres  = $db->query("SELECT * FROM matieres ORDER BY libelle")->fetchAll();
$classes   = $db->query("SELECT * FROM classes ORDER BY libelle")->fetchAll();
?>

<p class="page-desc">Suivez et gérez les absences des étudiants par matière.</p>

<!-- Stats absences -->
<div class="stats-grid" style="grid-template-columns:repeat(4,1fr)">
    <div class="stat-card"><div class="stat-icon gold">📅</div><div><div class="stat-value"><?= $stats['total'] ?></div><div class="stat-label">Total absences</div></div></div>
    <div class="stat-card"><div class="stat-icon red">❌</div><div><div class="stat-value"><?= $stats['inj'] ?></div><div class="stat-label">Injustifiées</div></div></div>
    <div class="stat-card"><div class="stat-icon green">✅</div><div><div class="stat-value"><?= $stats['jus'] ?></div><div class="stat-label">Justifiées</div></div></div>
    <div class="stat-card"><div class="stat-icon blue">⏱️</div><div><div class="stat-value"><?= $stats['heures'] ?? 0 ?></div><div class="stat-label">Heures perdues</div></div></div>
</div>

<div style="display:grid;grid-template-columns:1fr 340px;gap:20px;align-items:start">

<div>
    <!-- Filtres -->
    <div class="card">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
            <div class="form-group" style="flex:1;min-width:140px">
                <label>Classe</label>
                <select name="classe">
                    <option value="">Toutes</option>
                    <?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>" <?= $classe_id==$c['id']?'selected':'' ?>><?= sanitize($c['libelle']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="flex:1;min-width:140px">
                <label>Filtre</label>
                <select name="statut">
                    <option value="">Toutes</option>
                    <option value="injustifiee" <?= $statut==='injustifiee'?'selected':'' ?>>Injustifiées</option>
                    <option value="justifiee"   <?= $statut==='justifiee'?'selected':'' ?>>Justifiées</option>
                </select>
            </div>
            <div><button type="submit" class="btn btn-primary">🔍 Filtrer</button> <a href="liste.php" class="btn btn-outline">Reset</a></div>
        </form>
    </div>

    <!-- Table -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">Absences (<?= count($absences) ?>)</span>
            <div class="search-box no-print">🔍 <input type="text" id="table-search" placeholder="Recherche…"></div>
        </div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Date</th><th>Étudiant</th><th>Matière</th><th>Heures</th><th>Statut</th><th>Motif</th><th class="no-print">Actions</th></tr></thead>
                <tbody>
                <?php if (empty($absences)): ?>
                <tr><td colspan="7" class="text-center text-muted" style="padding:28px">Aucune absence enregistrée.</td></tr>
                <?php else: ?>
                <?php foreach ($absences as $a): ?>
                <tr>
                    <td><span style="font-family:'JetBrains Mono',monospace;font-size:0.8rem"><?= date('d/m/Y',strtotime($a['date_absence'])) ?></span></td>
                    <td><strong><?= sanitize($a['nom'].' '.$a['prenom']) ?></strong><br><small class="text-muted"><?= sanitize($a['classe']) ?></small></td>
                    <td><small><?= sanitize($a['matiere']) ?></small></td>
                    <td><?= $a['nb_heures'] ?>h</td>
                    <td><?= $a['justifiee'] ? '<span class="badge badge-success">Justifiée</span>' : '<span class="badge badge-danger">Injustifiée</span>' ?></td>
                    <td><small class="text-muted"><?= sanitize($a['motif'] ?? '—') ?></small></td>
                    <td class="no-print">
                        <div class="btn-group">
                            <?php if (!$a['justifiee']): ?>
                            <a href="liste.php?justifier=<?= $a['id'] ?>" class="btn btn-success btn-sm btn-icon" title="Justifier">✅</a>
                            <?php endif; ?>
                            <?php if (hasRole('admin','enseignant')): ?>
                            <a href="liste.php?del=<?= $a['id'] ?>" class="btn btn-danger btn-sm btn-icon"
                               data-confirm="Supprimer cette absence ?"
                               data-confirm-title="Supprimer l'absence">🗑</a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Formulaire saisie -->
<div class="card">
    <div class="card-header"><span class="card-title">➕ Enregistrer une absence</span></div>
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
                <?php foreach ($matieres as $m): ?><option value="<?= $m['id'] ?>"><?= sanitize($m['libelle']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="margin-bottom:14px">
            <label>Date *</label>
            <input type="date" name="date_absence" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="form-group" style="margin-bottom:14px">
            <label>Nombre d'heures</label>
            <input type="number" name="nb_heures" value="1.5" step="0.5" min="0.5" max="8">
        </div>
        <div class="form-group" style="margin-bottom:14px">
            <label style="display:flex;align-items:center;gap:8px;text-transform:none;font-size:0.87rem">
                <input type="checkbox" name="justifiee" style="width:auto"> Absence justifiée
            </label>
        </div>
        <div class="form-group" style="margin-bottom:16px">
            <label>Motif</label>
            <textarea name="motif" placeholder="Maladie, raison familiale…" style="min-height:60px"></textarea>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%">💾 Enregistrer</button>
    </form>
</div>
</div>

<?php require_once '../../includes/footer.php'; ?>
