<?php
$page_title = 'Classement des étudiants';
require_once '../../includes/header.php';
$db = getDB();

$classe_id = (int)($_GET['classe'] ?? 0);
$annee     = $_GET['annee'] ?? '2024-2025';

$classes = $db->query("SELECT c.*, f.libelle AS filiere FROM classes c JOIN filieres f ON f.id=c.filiere_id ORDER BY f.libelle, c.niveau")->fetchAll();

$classement = [];
if ($classe_id) {
    $classement = $db->prepare("
        SELECT e.id, e.nom, e.prenom, e.matricule, e.photo,
               ROUND(AVG(n.note), 2) AS moyenne,
               COUNT(n.id) AS nb_notes,
               SUM(CASE WHEN n.note >= 10 THEN 1 ELSE 0 END) AS nb_valides,
               (SELECT COUNT(*) FROM absences a WHERE a.etudiant_id=e.id AND a.justifiee=0) AS nb_abs_inj
        FROM etudiants e
        LEFT JOIN notes n ON n.etudiant_id = e.id AND n.annee_scolaire = ?
        WHERE e.classe_id = ?
        GROUP BY e.id
        HAVING nb_notes > 0
        ORDER BY moyenne DESC
    ")->execute([$annee, $classe_id]) ? null : null;

    $stmt = $db->prepare("
        SELECT e.id, e.nom, e.prenom, e.matricule, e.photo,
               ROUND(AVG(n.note), 2) AS moyenne,
               COUNT(n.id) AS nb_notes,
               SUM(CASE WHEN n.note >= 10 THEN 1 ELSE 0 END) AS nb_valides,
               (SELECT COUNT(*) FROM absences a WHERE a.etudiant_id=e.id AND a.justifiee=0) AS nb_abs_inj
        FROM etudiants e
        LEFT JOIN notes n ON n.etudiant_id = e.id AND n.annee_scolaire = ?
        WHERE e.classe_id = ?
        GROUP BY e.id
        ORDER BY moyenne DESC
    ");
    $stmt->execute([$annee, $classe_id]);
    $classement = $stmt->fetchAll();

    // Rang
    foreach ($classement as $i => &$row) { $row['rang'] = $i + 1; }
    unset($row);
}
?>

<p class="page-desc">Consultez le classement des étudiants par classe, calculé à partir des moyennes pondérées.</p>

<div class="card">
    <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
        <div class="form-group" style="flex:2;min-width:200px">
            <label>Classe *</label>
            <select name="classe" required>
                <option value="">-- Sélectionner une classe --</option>
                <?php foreach ($classes as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $classe_id==$c['id']?'selected':'' ?>><?= sanitize($c['libelle']) ?> (<?= sanitize($c['filiere']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="flex:1;min-width:140px">
            <label>Année scolaire</label>
            <select name="annee">
                <?php foreach (['2024-2025','2023-2024','2022-2023'] as $a): ?>
                <option value="<?= $a ?>" <?= $annee===$a?'selected':'' ?>><?= $a ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <button type="submit" class="btn btn-primary">🏆 Afficher</button>
            <?php if ($classe_id): ?>
            <a href="#" onclick="window.print();return false" class="btn btn-outline no-print">🖨️ Imprimer</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<?php if ($classe_id && !empty($classement)): ?>

<!-- Podium top 3 -->
<?php $top3 = array_slice($classement, 0, 3); ?>
<div class="card" style="text-align:center">
    <div class="card-header"><span class="card-title">🏆 Podium</span></div>
    <div style="display:flex;justify-content:center;align-items:flex-end;gap:20px;padding:10px 0 20px;flex-wrap:wrap">
        <?php $order = [1,0,2]; ?>
        <?php foreach ($order as $pos): ?>
        <?php if (!isset($top3[$pos])) continue; $t = $top3[$pos]; [$men,$nc] = getMention((float)$t['moyenne']); ?>
        <div style="text-align:center;<?= $pos===0?'order:-1':'order:'.$pos ?>">
            <div style="font-size:<?= $pos===0?'2.5':'1.8' ?>rem;margin-bottom:6px"><?= $pos===0?'🥇':($pos===1?'🥈':'🥉') ?></div>
            <div style="background:rgba(201,168,76,<?= $pos===0?'0.15':'0.07' ?>);border:1px solid rgba(201,168,76,<?= $pos===0?'0.3':'0.15' ?>);border-radius:10px;padding:14px 20px;min-width:130px">
                <div style="font-weight:700;color:var(--cream)"><?= sanitize($t['prenom'].' '.$t['nom']) ?></div>
                <div style="font-family:'JetBrains Mono',monospace;font-size:1.2rem;margin-top:6px" class="note-<?= $nc ?>"><?= $t['moyenne'] ?></div>
                <div style="font-size:0.7rem;color:var(--gray-500);margin-top:3px">Rang <?= $t['rang'] ?></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Classement complet -->
<div class="card">
    <div class="card-header">
        <span class="card-title">Classement complet — <?= count($classement) ?> étudiant(s)</span>
    </div>
    <div class="table-wrapper">
        <table>
            <thead><tr><th>Rang</th><th>Étudiant</th><th>Matricule</th><th>Moyenne</th><th>Mention</th><th>Notes saisies</th><th>Abs. injust.</th><th>Décision</th></tr></thead>
            <tbody>
            <?php foreach ($classement as $row): ?>
            <?php [$men,$nc,$bc] = getMention((float)$row['moyenne']); ?>
            <tr>
                <td>
                    <?php if ($row['rang'] <= 3): ?>
                    <span class="rank-<?= $row['rang'] ?>"><?= $row['rang']==='1'?'🥇':($row['rang']===2?'🥈':($row['rang']===3?'🥉':'')) ?> <?= $row['rang'] ?></span>
                    <?php else: ?>
                    <strong class="text-muted"><?= $row['rang'] ?></strong>
                    <?php endif; ?>
                </td>
                <td>
                    <a href="../../modules/etudiants/voir.php?id=<?= $row['id'] ?>" style="color:var(--cream);text-decoration:none">
                        <strong><?= sanitize($row['nom'].' '.$row['prenom']) ?></strong>
                    </a>
                </td>
                <td><span style="font-family:'JetBrains Mono',monospace;font-size:0.78rem;color:var(--gold)"><?= sanitize($row['matricule']) ?></span></td>
                <td><span class="note-value note-<?= $nc ?>"><?= $row['moyenne'] ?? '—' ?></span></td>
                <td><span class="badge badge-<?= $bc ?>"><?= $men ?></span></td>
                <td><small><?= $row['nb_notes'] ?> note(s)</small></td>
                <td><?= $row['nb_abs_inj'] > 0 ? '<span class="badge badge-danger">'.$row['nb_abs_inj'].'</span>' : '<span class="text-muted">0</span>' ?></td>
                <td>
                    <?php if ($row['moyenne'] === null): ?>
                    <span class="badge badge-warning">En cours</span>
                    <?php elseif ($row['moyenne'] >= 10): ?>
                    <span class="badge badge-success">✅ Admis</span>
                    <?php else: ?>
                    <span class="badge badge-danger">❌ Ajourné</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php elseif ($classe_id): ?>
<div class="card"><p class="text-center text-muted" style="padding:28px">Aucune note enregistrée pour cette classe cette année.</p></div>
<?php endif; ?>

<?php require_once '../../includes/footer.php'; ?>
