<?php
$page_title = 'Fiche Étudiant';
require_once '../../includes/header.php';
$db = getDB();
$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect('liste.php');

$stmt = $db->prepare("SELECT e.*, c.libelle AS classe, c.niveau, f.libelle AS filiere FROM etudiants e JOIN classes c ON c.id=e.classe_id JOIN filieres f ON f.id=c.filiere_id WHERE e.id=?");
$stmt->execute([$id]);
$e = $stmt->fetch();
if (!$e) { setFlash('error','Étudiant introuvable'); redirect('liste.php'); }

$notes = $db->prepare("SELECT n.*, m.libelle AS matiere, m.code, m.credits FROM notes n JOIN matieres m ON m.id=n.matiere_id WHERE n.etudiant_id=? ORDER BY n.semestre, m.libelle");
$notes->execute([$id]);
$notes = $notes->fetchAll();

$absences = $db->prepare("SELECT a.*, m.libelle AS matiere FROM absences a JOIN matieres m ON m.id=a.matiere_id WHERE a.etudiant_id=? ORDER BY a.date_absence DESC");
$absences->execute([$id]);
$absences = $absences->fetchAll();

$by_sem = [];
foreach ($notes as $n) { $s = $n['semestre']; if (!isset($by_sem[$s])) $by_sem[$s]=['notes'=>[],'total'=>0,'credits'=>0]; $by_sem[$s]['notes'][]=$n; $by_sem[$s]['total']+=$n['note']*$n['credits']; $by_sem[$s]['credits']+=$n['credits']; }

$nb_abs_inj = count(array_filter($absences, fn($a) => !$a['justifiee']));
$nb_abs_jus = count(array_filter($absences, fn($a) => $a['justifiee']));
$badge = match($e['statut']) {'Actif'=>'success','Suspendu'=>'warning','Diplômé'=>'info',default=>'danger'};
$photoUrl = ($e['photo'] && file_exists(UPLOAD_DIR.$e['photo'])) ? rootPath().'assets/uploads/'.sanitize($e['photo']) : null;
?>

<div class="btn-group no-print" style="margin-bottom:16px">
    <a href="liste.php" class="btn btn-outline btn-sm">← Liste</a>
    <?php if (hasRole('admin','enseignant')): ?>
    <a href="modifier.php?id=<?= $id ?>" class="btn btn-info btn-sm">✏️ Modifier</a>
    <?php endif; ?>
    <a href="../notes/bulletin.php?etudiant_id=<?= $id ?>" class="btn btn-outline btn-sm">📋 Bulletin</a>
    <a href="#" onclick="window.print();return false" class="btn btn-outline btn-sm">🖨️ Imprimer</a>
</div>

<!-- En-tête fiche -->
<div class="card">
    <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap">
        <?php if ($photoUrl): ?>
        <img src="<?= $photoUrl ?>" class="student-photo">
        <?php else: ?>
        <div class="photo-placeholder"><?= $e['sexe']==='M'?'👨‍🎓':'👩‍🎓' ?></div>
        <?php endif; ?>
        <div style="flex:1">
            <h2 style="font-family:'Playfair Display',serif;font-size:1.5rem;color:var(--gold-light)"><?= sanitize($e['prenom'].' '.$e['nom']) ?></h2>
            <div style="font-family:'JetBrains Mono',monospace;font-size:0.8rem;color:var(--gold-dim);margin-top:4px"><?= sanitize($e['matricule']) ?></div>
            <div style="margin-top:8px;display:flex;gap:6px;flex-wrap:wrap">
                <span class="badge badge-<?= $badge ?>"><?= $e['statut'] ?></span>
                <span class="badge badge-gold"><?= sanitize($e['classe']) ?></span>
                <span class="badge badge-info"><?= sanitize($e['filiere']) ?></span>
                <?php if ($nb_abs_inj > 0): ?><span class="badge badge-danger">⚠️ <?= $nb_abs_inj ?> abs. injustifiée(s)</span><?php endif; ?>
            </div>
        </div>
    </div>
    <hr class="divider">
    <div class="info-grid">
        <div class="info-item"><label>📅 Naissance</label><span><?= $e['date_naissance'] ? date('d/m/Y',strtotime($e['date_naissance'])) : '—' ?> <?= $e['lieu_naissance'] ? '· '.sanitize($e['lieu_naissance']) : '' ?></span></div>
        <div class="info-item"><label>⚧ Sexe</label><span><?= $e['sexe']==='M'?'Masculin':'Féminin' ?></span></div>
        <div class="info-item"><label>🌍 Nationalité</label><span><?= sanitize($e['nationalite']??'—') ?></span></div>
        <div class="info-item"><label>📧 Email</label><span><?= sanitize($e['email']??'—') ?></span></div>
        <div class="info-item"><label>📱 Téléphone</label><span><?= sanitize($e['telephone']??'—') ?></span></div>
        <div class="info-item"><label>📍 Adresse</label><span><?= sanitize($e['adresse']??'—') ?></span></div>
        <div class="info-item"><label>📅 Inscrit le</label><span><?= date('d/m/Y',strtotime($e['created_at'])) ?></span></div>
    </div>
</div>

<!-- Notes par semestre -->
<?php if (empty($notes)): ?>
<div class="card"><p class="text-center text-muted" style="padding:28px">Aucune note enregistrée.</p></div>
<?php else: ?>
<?php foreach ($by_sem as $sem => $data): ?>
<?php $moy = $data['credits'] > 0 ? round($data['total']/$data['credits'],2) : null; ?>
<?php [$men,$nc] = $moy ? getMention($moy) : ['—','—']; ?>
<div class="card">
    <div class="card-header">
        <span class="card-title">Semestre <?= $sem ?></span>
        <?php if ($moy): ?>
        <span>Moy. pondérée : <strong class="note-value note-<?= $nc ?>"><?= $moy ?> / 20</strong>
        &nbsp;<?= $moy>=10 ? '<span class="badge badge-success">✅ Validé</span>' : '<span class="badge badge-danger">❌ Non validé</span>' ?></span>
        <?php endif; ?>
    </div>
    <div class="table-wrapper">
        <table>
            <thead><tr><th>Code</th><th>Matière</th><th>Crédits</th><th>Session</th><th>Note / 20</th><th>Mention</th></tr></thead>
            <tbody>
            <?php foreach ($data['notes'] as $n): ?>
            <?php [$men_n,$nc_n,$bc_n] = getMention((float)$n['note']); ?>
            <tr>
                <td><code style="font-size:0.75rem"><?= sanitize($n['code']) ?></code></td>
                <td><?= sanitize($n['matiere']) ?></td>
                <td><?= $n['credits'] ?></td>
                <td><span class="badge <?= $n['session']==='Normale'?'badge-info':'badge-warning' ?>"><?= $n['session'] ?></span></td>
                <td><span class="note-value note-<?= $nc_n ?>"><?= number_format($n['note'],2) ?></span></td>
                <td><span class="badge badge-<?= $bc_n ?>"><?= $men_n ?></span></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endforeach; ?>
<?php endif; ?>

<!-- Absences -->
<?php if (!empty($absences)): ?>
<div class="card">
    <div class="card-header">
        <span class="card-title">📅 Absences (<?= count($absences) ?>)</span>
        <span><span class="badge badge-danger"><?= $nb_abs_inj ?> injustifiée(s)</span> <span class="badge badge-success"><?= $nb_abs_jus ?> justifiée(s)</span></span>
    </div>
    <div class="table-wrapper">
        <table>
            <thead><tr><th>Date</th><th>Matière</th><th>Heures</th><th>Statut</th><th>Motif</th></tr></thead>
            <tbody>
            <?php foreach ($absences as $a): ?>
            <tr>
                <td><?= date('d/m/Y',strtotime($a['date_absence'])) ?></td>
                <td><?= sanitize($a['matiere']) ?></td>
                <td><?= $a['nb_heures'] ?>h</td>
                <td><?= $a['justifiee'] ? '<span class="badge badge-success">Justifiée</span>' : '<span class="badge badge-danger">Non justifiée</span>' ?></td>
                <td><small class="text-muted"><?= sanitize($a['motif'] ?? '—') ?></small></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php require_once '../../includes/footer.php'; ?>
