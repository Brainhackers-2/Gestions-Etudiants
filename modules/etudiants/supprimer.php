<?php
require_once '../../includes/header.php';
requireRole('admin');
$db = getDB();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { setFlash('error','ID invalide'); redirect('liste.php'); }

$stmt = $db->prepare("SELECT nom, prenom, photo FROM etudiants WHERE id=?");
$stmt->execute([$id]);
$e = $stmt->fetch();
if (!$e) { setFlash('error','Étudiant introuvable'); redirect('liste.php'); }

// Supprimer la photo
if ($e['photo'] && file_exists(UPLOAD_DIR . $e['photo'])) @unlink(UPLOAD_DIR . $e['photo']);

$db->prepare("DELETE FROM etudiants WHERE id=?")->execute([$id]);
logAction('DELETE','etudiants',"Suppression étudiant ID:$id - {$e['prenom']} {$e['nom']}");
setFlash('success',"{$e['prenom']} {$e['nom']} supprimé avec succès.");
redirect('liste.php');
