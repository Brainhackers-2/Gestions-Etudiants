<?php
$page_title = 'Tableau de bord';
require_once 'includes/header.php';
$db = getDB();

// Stats globales
$stats = [
    'total'   => (int)$db->query("SELECT COUNT(*) FROM etudiants")->fetchColumn(),
    'actifs'  => (int)$db->query("SELECT COUNT(*) FROM etudiants WHERE statut='Actif'")->fetchColumn(),
    'classes' => (int)$db->query("SELECT COUNT(*) FROM classes")->fetchColumn(),
    'notes'   => (int)$db->query("SELECT COUNT(*) FROM notes")->fetchColumn(),
    'absences'=> (int)$db->query("SELECT COUNT(*) FROM absences WHERE justifiee=0")->fetchColumn(),
    'matieres'=> (int)$db->query("SELECT COUNT(*) FROM matieres")->fetchColumn(),
];
$moy = $db->query("SELECT ROUND(AVG(note),2) FROM notes")->fetchColumn();

// Répartition statuts étudiants pour graphique
$statuts = $db->query("SELECT statut, COUNT(*) AS n FROM etudiants GROUP BY statut")->fetchAll();

// Répartition par filière
$filieres_data = $db->query("
    SELECT f.libelle, COUNT(e.id) AS n
    FROM filieres f
    LEFT JOIN classes c ON c.filiere_id = f.id
    LEFT JOIN etudiants e ON e.classe_id = c.id
    GROUP BY f.id ORDER BY n DESC
")->fetchAll();

// Distribution des notes
$dist = $db->query("
    SELECT
        SUM(CASE WHEN note >= 16 THEN 1 ELSE 0 END) AS tb,
        SUM(CASE WHEN note >= 14 AND note < 16 THEN 1 ELSE 0 END) AS b,
        SUM(CASE WHEN note >= 12 AND note < 14 THEN 1 ELSE 0 END) AS ab,
        SUM(CASE WHEN note >= 10 AND note < 12 THEN 1 ELSE 0 END) AS p,
        SUM(CASE WHEN note < 10 THEN 1 ELSE 0 END) AS ins
    FROM notes
")->fetch();

// Derniers inscrits
$recents = $db->query("
    SELECT e.nom, e.prenom, e.matricule, e.statut, c.libelle AS classe, e.created_at, e.photo
    FROM etudiants e JOIN classes c ON c.id = e.classe_id
    ORDER BY e.created_at DESC LIMIT 5
")->fetchAll();

// Top 5 étudiants
$top = $db->query("
    SELECT e.nom, e.prenom, ROUND(AVG(n.note),2) AS moy, c.libelle AS classe, e.id
    FROM notes n JOIN etudiants e ON e.id = n.etudiant_id JOIN classes c ON c.id = e.classe_id
    GROUP BY e.id ORDER BY moy DESC LIMIT 5
")->fetchAll();

// Données JSON pour charts
$statuts_labels = json_encode(array_column($statuts, 'statut'));
$statuts_data   = json_encode(array_column($statuts, 'n'));
$fil_labels     = json_encode(array_column($filieres_data, 'libelle'));
$fil_data       = json_encode(array_column($filieres_data, 'n'));
?>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon gold">👤</div>
        <div><div class="stat-value"><?= $stats['total'] ?></div><div class="stat-label">Total Étudiants</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green">✅</div>
        <div><div class="stat-value"><?= $stats['actifs'] ?></div><div class="stat-label">Actifs</div><div class="stat-sub"><?= $stats['total'] > 0 ? round($stats['actifs']/$stats['total']*100) : 0 ?>% du total</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue">🏫</div>
        <div><div class="stat-value"><?= $stats['classes'] ?></div><div class="stat-label">Classes</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon gold">📊</div>
        <div><div class="stat-value"><?= $moy ?? '—' ?></div><div class="stat-label">Moyenne générale</div><div class="stat-sub">sur 20</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red">📅</div>
        <div><div class="stat-value"><?= $stats['absences'] ?></div><div class="stat-label">Absences injustifiées</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple">📖</div>
        <div><div class="stat-value"><?= $stats['matieres'] ?></div><div class="stat-label">Matières</div></div>
    </div>
</div>

<!-- Charts -->
<div class="charts-grid">
    <div class="card">
        <div class="card-header"><span class="card-title">Statuts des étudiants</span></div>
        <div class="chart-container"><canvas id="chartStatuts"></canvas></div>
    </div>
    <div class="card">
        <div class="card-header"><span class="card-title">Étudiants par filière</span></div>
        <div class="chart-container"><canvas id="chartFilieres"></canvas></div>
    </div>
    <div class="card">
        <div class="card-header"><span class="card-title">Distribution des notes</span></div>
        <div class="chart-container"><canvas id="chartNotes"></canvas></div>
    </div>
</div>

<!-- Tables -->
<div class="two-col">
    <div class="card mb-0">
        <div class="card-header">
            <span class="card-title">Derniers inscrits</span>
            <a href="modules/etudiants/liste.php" class="btn btn-outline btn-sm no-print">Voir tout →</a>
        </div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Étudiant</th><th>Classe</th><th>Statut</th></tr></thead>
                <tbody>
                <?php foreach ($recents as $r): ?>
                <?php $badge = match($r['statut']) { 'Actif' => 'success', 'Suspendu' => 'warning', 'Diplômé' => 'info', default => 'danger' }; ?>
                <tr>
                    <td><strong><?= sanitize($r['nom'].' '.$r['prenom']) ?></strong><br><small class="text-muted"><?= sanitize($r['matricule']) ?></small></td>
                    <td><small><?= sanitize($r['classe']) ?></small></td>
                    <td><span class="badge badge-<?= $badge ?>"><?= $r['statut'] ?></span></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card mb-0">
        <div class="card-header"><span class="card-title">🏆 Top 5 étudiants</span></div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>#</th><th>Étudiant</th><th>Moy.</th></tr></thead>
                <tbody>
                <?php foreach ($top as $i => $t): ?>
                <?php [$men, $nc] = getMention((float)$t['moy']); ?>
                <tr>
                    <td class="rank-<?= $i+1 ?>"><?= $i===0?'🥇':($i===1?'🥈':($i===2?'🥉':($i+1))) ?></td>
                    <td><a href="modules/etudiants/voir.php?id=<?= $t['id'] ?>" style="color:var(--cream);text-decoration:none"><?= sanitize($t['nom'].' '.$t['prenom']) ?></a><br><small class="text-muted"><?= sanitize($t['classe']) ?></small></td>
                    <td><span class="note-value note-<?= $nc ?>"><?= $t['moy'] ?></span></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
const chartDefaults = {
    plugins: { legend: { labels: { color: '#b8b4aa', font: { family: 'DM Sans', size: 12 } } } },
    scales: { x: { ticks: { color: '#7a7570' }, grid: { color: 'rgba(255,255,255,0.04)' } }, y: { ticks: { color: '#7a7570' }, grid: { color: 'rgba(255,255,255,0.04)' } } }
};

// Statuts Doughnut
new Chart(document.getElementById('chartStatuts'), {
    type: 'doughnut',
    data: {
        labels: <?= $statuts_labels ?>,
        datasets: [{ data: <?= $statuts_data ?>, backgroundColor: ['#2ecc71','#e74c3c','#3498db','#e67e22'], borderColor: '#1a2d42', borderWidth: 3 }]
    },
    options: { plugins: { legend: { labels: { color: '#b8b4aa' } } }, cutout: '65%' }
});

// Filières Bar
new Chart(document.getElementById('chartFilieres'), {
    type: 'bar',
    data: {
        labels: <?= $fil_labels ?>,
        datasets: [{ label: 'Étudiants', data: <?= $fil_data ?>, backgroundColor: 'rgba(201,168,76,0.6)', borderColor: 'rgba(201,168,76,0.9)', borderWidth: 1, borderRadius: 6 }]
    },
    options: { ...chartDefaults, plugins: { legend: { display: false } } }
});

// Notes Distribution
new Chart(document.getElementById('chartNotes'), {
    type: 'bar',
    data: {
        labels: ['Très Bien (≥16)', 'Bien (14-16)', 'Assez Bien (12-14)', 'Passable (10-12)', 'Insuffisant (<10)'],
        datasets: [{ data: [<?= $dist['tb'] ?>, <?= $dist['b'] ?>, <?= $dist['ab'] ?>, <?= $dist['p'] ?>, <?= $dist['ins'] ?>],
            backgroundColor: ['#2ecc71','#3498db','#f39c12','#e67e22','#e74c3c'],
            borderRadius: 6 }]
    },
    options: { ...chartDefaults, plugins: { legend: { display: false } } }
});
</script>

<?php require_once 'includes/footer.php'; ?>
