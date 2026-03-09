<?php
// includes/header.php
require_once __DIR__ . '/config.php';
requireAuth();

$user         = currentUser();
$current_page = basename($_SERVER['PHP_SELF'], '.php');
$current_path = $_SERVER['PHP_SELF'];
$root         = rootPath();
$flash        = getFlash();

function navActive(string $path): string {
    global $current_path;
    return strpos($current_path, $path) !== false ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? sanitize($page_title).' – ' : '' ?><?= APP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <link rel="stylesheet" href="<?= $root ?>assets/css/style.css">
</head>
<body>

<!-- Overlay mobile -->
<div class="sidebar-overlay" id="sidebar-overlay"></div>

<!-- ═══ SIDEBAR ════════════════════════════════════════════════ -->
<nav class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon">🎓</div>
        <div>
            <div class="brand-name"><?= APP_NAME ?></div>
            <div class="brand-sub">Univ. de Ziguinchor</div>
        </div>
        <button class="sidebar-close" id="sidebar-close" title="Fermer">✕</button>
    </div>

    <ul class="nav-menu">
        <li class="nav-section-label">Principal</li>
        <li>
            <a href="<?= $root ?>index.php" class="nav-link <?= $current_page==='index' ? 'active' : '' ?>">
                <span class="nav-icon">📊</span> Tableau de bord
            </a>
        </li>

        <li class="nav-section-label">Académique</li>
        <li>
            <a href="<?= $root ?>modules/etudiants/liste.php" class="nav-link <?= navActive('etudiants') ?>">
                <span class="nav-icon">👤</span> Étudiants
            </a>
        </li>
        <li>
            <a href="<?= $root ?>modules/classes/liste.php" class="nav-link <?= navActive('classes') ?>">
                <span class="nav-icon">🏫</span> Classes
            </a>
        </li>
        <li>
            <a href="<?= $root ?>modules/filieres/liste.php" class="nav-link <?= navActive('filieres') ?>">
                <span class="nav-icon">📂</span> Filières
            </a>
        </li>
        <li>
            <a href="<?= $root ?>modules/matieres/liste.php" class="nav-link <?= navActive('matieres') ?>">
                <span class="nav-icon">📖</span> Matières
            </a>
        </li>

        <li class="nav-section-label">Évaluations</li>
        <li>
            <a href="<?= $root ?>modules/notes/liste.php" class="nav-link <?= strpos($current_path,'notes/liste') !== false ? 'active' : '' ?>">
                <span class="nav-icon">✏️</span> Saisie des notes
            </a>
        </li>
        <li>
            <a href="<?= $root ?>modules/notes/bulletin.php" class="nav-link <?= strpos($current_path,'bulletin') !== false ? 'active' : '' ?>">
                <span class="nav-icon">📋</span> Bulletins
            </a>
        </li>
        <li>
            <a href="<?= $root ?>modules/notes/classement.php" class="nav-link <?= strpos($current_path,'classement') !== false ? 'active' : '' ?>">
                <span class="nav-icon">🏆</span> Classement
            </a>
        </li>
        <li>
            <a href="<?= $root ?>modules/absences/liste.php" class="nav-link <?= navActive('absences') ?>">
                <span class="nav-icon">📅</span> Absences
            </a>
        </li>

        <?php if (hasRole('admin')): ?>
        <li class="nav-section-label">Administration</li>
        <li>
            <a href="<?= $root ?>modules/utilisateurs/liste.php" class="nav-link <?= navActive('utilisateurs') ?>">
                <span class="nav-icon">👥</span> Utilisateurs
            </a>
        </li>
        <li>
            <a href="<?= $root ?>modules/logs/liste.php" class="nav-link <?= navActive('logs') ?>">
                <span class="nav-icon">📜</span> Journal d'activité
            </a>
        </li>
        <?php endif; ?>
    </ul>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="sidebar-avatar"><?= strtoupper(substr($user['prenom'] ?? 'U', 0, 1)) ?></div>
            <div>
                <div style="font-size:0.8rem;color:var(--cream)"><?= sanitize(($user['prenom'] ?? '').' '.($user['nom'] ?? '')) ?></div>
                <div style="font-size:0.68rem;color:var(--gray-500);text-transform:capitalize"><?= $user['role'] ?? '' ?></div>
            </div>
        </div>
        <a href="<?= $root ?>logout.php" class="btn-logout" title="Déconnexion">⏏</a>
    </div>
</nav>

<!-- ═══ MAIN ════════════════════════════════════════════════════ -->
<main class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button class="hamburger" id="hamburger" title="Menu">☰</button>
            <h1 class="topbar-title"><?= isset($page_title) ? sanitize($page_title) : 'Tableau de bord' ?></h1>
        </div>
        <div class="topbar-right">
            <span class="topbar-date"><?= date('d M Y') ?></span>
            <span class="role-badge role-<?= $user['role'] ?? 'enseignant' ?>"><?= ucfirst($user['role'] ?? '') ?></span>
            <a href="<?= $root ?>logout.php" class="btn-topbar-logout" title="Déconnexion">⏏ Déconnexion</a>
        </div>
    </div>

    <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] ?>" id="flash-msg">
        <?= $flash['type'] === 'success' ? '✅' : '⚠️' ?> <?= sanitize($flash['msg']) ?>
    </div>
    <?php endif; ?>

    <div class="page-body">
