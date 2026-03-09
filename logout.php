<?php
require_once 'includes/config.php';
if (isLoggedIn()) {
    logAction('LOGOUT', 'auth', 'Déconnexion');
}
session_destroy();
header('Location: login.php');
exit;
