<?php
$page_title = 'Bulletins de Notes';
require_once '../../includes/header.php';
$db = getDB();
$etudiant_id = (int)($_GET['etudiant_id'] ?? 0);
$annee       = $_GET['annee'] ?? '2024-2025';

$etudiants = $db->query("SELECT e.id, e.nom, e.prenom, e.matricule, c.libelle AS classe FROM etudiants e JOIN classes c ON c.id=e.classe_id ORDER BY e.nom")->fetchAll();

$bulletin = []; $etudiant = null; $moy_annuelle = null;

if ($etudiant_id) {
    $stmt = $db->prepare("SELECT e.*, c.libelle AS classe, c.niveau, c.annee_scolaire, f.libelle AS filiere FROM etudiants e JOIN classes c ON c.id=e.classe_id JOIN filieres f ON f.id=c.filiere_id WHERE e.id=?");
    $stmt->execute([$etudiant_id]);
    $etudiant = $stmt->fetch();

    $notes_stmt = $db->prepare("SELECT n.*, m.libelle AS matiere, m.code, m.credits, m.coefficient FROM notes n JOIN matieres m ON m.id=n.matiere_id WHERE n.etudiant_id=? AND n.annee_scolaire=? ORDER BY n.semestre, m.libelle");
    $notes_stmt->execute([$etudiant_id, $annee]);
    foreach ($notes_stmt->fetchAll() as $n) {
        $s = $n['semestre'];
        if (!isset($bulletin[$s])) $bulletin[$s] = ['notes'=>[],'total'=>0,'credits'=>0];
        $bulletin[$s]['notes'][] = $n;
        $bulletin[$s]['total']  += $n['note'] * $n['credits'];
        $bulletin[$s]['credits'] += $n['credits'];
    }

    // Calc moy annuelle
    $total_all = 0; $credits_all = 0;
    foreach ($bulletin as $d) { $total_all += $d['total']; $credits_all += $d['credits']; }
    $moy_annuelle = $credits_all > 0 ? round($total_all/$credits_all,2) : null;

    // Rang dans la classe
    $rang_stmt = $db->prepare("SELECT COUNT(*)+1 AS rang FROM (SELECT etudiant_id, AVG(note) AS m FROM notes WHERE annee_scolaire=? GROUP BY etudiant_id HAVING m > (SELECT AVG(note) FROM notes WHERE etudiant_id=? AND annee_scolaire=?)) AS t JOIN etudiants e ON e.id=t.etudiant_id WHERE e.classe_id=(SELECT classe_id FROM etudiants WHERE id=?)");
    $rang_stmt->execute([$annee,$etudiant_id,$annee,$etudiant_id]);
    $rang = $rang_stmt->fetchColumn();

    $nb_classe_stmt = $db->prepare("SELECT COUNT(DISTINCT n.etudiant_id) FROM notes n JOIN etudiants e ON e.id=n.etudiant_id WHERE e.classe_id=(SELECT classe_id FROM etudiants WHERE id=?) AND n.annee_scolaire=?");
    $nb_classe_stmt->execute([$etudiant_id,$annee]);
    $nb_classe = $nb_classe_stmt->fetchColumn();
}
?>

<p class="page-desc">Génération du bulletin de notes officiel avec moyennes pondérées et résultats.</p>

<!-- Sélecteur -->
<div class="card no-print">
    <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
        <div class="form-group" style="flex:2;min-width:220px">
            <label>Étudiant</label>
            <select name="etudiant_id" required>
                <option value="">-- Sélectionner --</option>
                <?php foreach ($etudiants as $e): ?><option value="<?= $e['id'] ?>" <?= $etudiant_id==$e['id']?'selected':'' ?>><?= sanitize($e['nom'].' '.$e['prenom']) ?> – <?= sanitize($e['matricule']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="flex:1;min-width:130px">
            <label>Année scolaire</label>
            <select name="annee"><?php foreach (['2024-2025','2023-2024','2022-2023'] as $a): ?><option value="<?= $a ?>" <?= $annee===$a?'selected':'' ?>><?= $a ?></option><?php endforeach; ?></select>
        </div>
        <div style="display:flex;gap:8px">
            <button type="submit" class="btn btn-primary">📋 Générer</button>
            <?php if ($etudiant): ?>
            <a href="#" onclick="window.print();return false" class="btn btn-outline">🖨️ Imprimer / PDF</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<?php if ($etudiant): ?>

<!-- EN-TÊTE BULLETIN (visible aussi à l'impression) -->
<div class="card bulletin-header" style="background:linear-gradient(135deg,var(--navy-mid),var(--navy-light));border-color:rgba(201,168,76,0.25)">
    <!-- En-tête institution -->
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:16px">
        <div>
            <div style="font-size:0.62rem;letter-spacing:0.18em;text-transform:uppercase;color:var(--gold-dim)">République du Sénégal</div>
            <div style="font-size:0.62rem;letter-spacing:0.12em;text-transform:uppercase;color:var(--gold-dim)">Université Assane Seck de Ziguinchor</div>
            <div style="font-family:'Playfair Display',serif;font-size:1.3rem;color:var(--gold-light);margin-top:6px">Bulletin de Notes Officiel</div>
            <div style="font-size:0.78rem;color:var(--gray-300);margin-top:2px">Année académique <?= sanitize($annee) ?></div>
        </div>
        <div style="text-align:right">
            <?php if ($moy_annuelle !== null): ?>
            <?php [$men,$nc] = getMention($moy_annuelle); ?>
            <div style="font-size:0.68rem;text-transform:uppercase;color:var(--gold-dim);letter-spacing:0.08em">Moyenne annuelle</div>
            <div style="font-family:'JetBrains Mono',monospace;font-size:2.2rem;color:var(--gold-light)" class="note-<?= $nc ?>"><?= $moy_annuelle ?><span style="font-size:0.8rem;color:var(--gray-300)">/20</span></div>
            <span class="badge badge-<?= $moy_annuelle>=10?'success':'danger' ?>" style="font-size:0.78rem"><?= $moy_annuelle>=10?'✅ Admis(e)':'❌ Ajourné(e)' ?></span>
            <?php endif; ?>
        </div>
    </div>
    <hr class="divider">
    <div class="info-grid">
        <div class="info-item"><label>Nom & Prénom</label><span><strong><?= sanitize($etudiant['prenom'].' '.$etudiant['nom']) ?></strong></span></div>
        <div class="info-item"><label>Matricule</label><span style="font-family:'JetBrains Mono',monospace"><?= sanitize($etudiant['matricule']) ?></span></div>
        <div class="info-item"><label>Classe</label><span><?= sanitize($etudiant['classe']) ?></span></div>
        <div class="info-item"><label>Filière</label><span><?= sanitize($etudiant['filiere']) ?></span></div>
        <?php if ($rang && $nb_classe): ?>
        <div class="info-item"><label>Rang</label><span><strong class="text-gold"><?= $rang ?></strong> / <?= $nb_classe ?> étudiant(s)</span></div>
        <?php endif; ?>
        <div class="info-item"><label>Statut</label><span><?= sanitize($etudiant['statut']) ?></span></div>
    </div>
</div>

<!-- Notes par semestre -->
<?php if (empty($bulletin)): ?>
<div class="card"><p class="text-center text-muted" style="padding:28px">Aucune note pour cette année scolaire.</p></div>
<?php else: ?>
<?php foreach ($bulletin as $sem => $data): ?>
<?php $moy = $data['credits']>0 ? round($data['total']/$data['credits'],2) : null; ?>
<?php [$men_s,$nc_s,$bc_s] = $moy ? getMention($moy) : ['—','—','—']; ?>
<div class="card">
    <div class="card-header">
        <span class="card-title">Semestre <?= $sem ?></span>
        <?php if ($moy): ?><span>Moy. : <strong class="note-value note-<?= $nc_s ?>"><?= $moy ?> / 20</strong> &nbsp; <?= $moy>=10?'<span class="badge badge-success">✅ Validé</span>':'<span class="badge badge-danger">❌ Non validé</span>' ?></span><?php endif; ?>
    </div>
    <div class="table-wrapper">
        <table>
            <thead><tr><th>Code</th><th>Matière</th><th>Crédits</th><th>Coef.</th><th>Session</th><th>Note /20</th><th>Mention</th><th>Résultat</th></tr></thead>
            <tbody>
            <?php foreach ($data['notes'] as $n): ?>
            <?php [$men_n,$nc_n,$bc_n] = getMention((float)$n['note']); ?>
            <tr>
                <td><code style="font-size:0.73rem"><?= sanitize($n['code']) ?></code></td>
                <td><?= sanitize($n['matiere']) ?></td>
                <td><?= $n['credits'] ?></td>
                <td><?= $n['coefficient'] ?></td>
                <td><span class="badge <?= $n['session']==='Normale'?'badge-info':'badge-warning' ?>"><?= $n['session'] ?></span></td>
                <td><span class="note-value note-<?= $nc_n ?>"><?= number_format($n['note'],2) ?></span></td>
                <td><?= $men_n ?></td>
                <td><?= (float)$n['note']>=10?'<span class="badge badge-success">Admis</span>':'<span class="badge badge-danger">Ajourné</span>' ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endforeach; ?>

<!-- Récap annuel -->
<?php if ($moy_annuelle !== null): ?>
<?php [$men_a,$nc_a] = getMention($moy_annuelle); ?>
<div class="card" style="border-color:var(--gold-dim);background:rgba(201,168,76,0.05)">
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:20px;text-align:center;padding:8px 0">
        <div><div style="font-size:0.65rem;text-transform:uppercase;letter-spacing:0.1em;color:var(--gold-dim);margin-bottom:6px">Moyenne annuelle</div><div style="font-family:'Playfair Display',serif;font-size:2rem" class="note-<?= $nc_a ?>"><?= $moy_annuelle ?> /20</div></div>
        <div><div style="font-size:0.65rem;text-transform:uppercase;letter-spacing:0.1em;color:var(--gold-dim);margin-bottom:6px">Mention</div><div style="font-size:1.2rem;color:var(--gold-light);font-weight:600"><?= $men_a ?></div></div>
        <div><div style="font-size:0.65rem;text-transform:uppercase;letter-spacing:0.1em;color:var(--gold-dim);margin-bottom:6px">Décision du jury</div>
        <?= $moy_annuelle>=10?'<span class="badge badge-success" style="font-size:0.85rem;padding:6px 14px">✅ ADMIS(E)</span>':'<span class="badge badge-danger" style="font-size:0.85rem;padding:6px 14px">❌ AJOURNÉ(E)</span>' ?></div>
    </div>
</div>
<?php endif; ?>
<?php endif; ?>

<!-- Pied de page impression -->
<div class="print-only" style="margin-top:40px;text-align:center;font-size:0.75rem;color:#666;border-top:1px solid #ccc;padding-top:12px">
    Document généré le <?= date('d/m/Y à H:i') ?> · Université Assane Seck de Ziguinchor · EduManager v2
</div>

<?php endif; ?>

<?php require_once '../../includes/footer.php'; ?>
