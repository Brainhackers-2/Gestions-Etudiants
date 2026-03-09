<?php
$page_title = 'Gestion des utilisateurs';
require_once '../../includes/header.php';
requireRole('admin');
$db = getDB();

// Toggle actif
if (isset($_GET['toggle'])) {
    $tid = (int)$_GET['toggle'];
    $db->prepare("UPDATE utilisateurs SET actif = NOT actif WHERE id=? AND id != 1")->execute([$tid]);
    setFlash('success','Statut mis à jour.'); redirect('liste.php');
}

$errors = []; $edit = null;
if (isset($_GET['edit'])) { $s=$db->prepare("SELECT * FROM utilisateurs WHERE id=?"); $s->execute([(int)$_GET['edit']]); $edit=$s->fetch(); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $uid      = (int)($_POST['id'] ?? 0);
    $username = trim($_POST['username'] ?? '');
    $role     = $_POST['role'] ?? 'enseignant';
    $nom      = trim($_POST['nom'] ?? '');
    $prenom   = trim($_POST['prenom'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$username) $errors['username'] = 'Identifiant requis';
    if (!$uid && !$password) $errors['password'] = 'Mot de passe requis pour un nouvel utilisateur';
    if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Email invalide';

    if (empty($errors)) {
        if ($uid) {
            $upd = "UPDATE utilisateurs SET username=?,role=?,nom=?,prenom=?,email=?";
            $params = [$username,$role,$nom,$prenom,$email?:null];
            if ($password) { $upd .= ",password_hash=?"; $params[] = password_hash($password, PASSWORD_DEFAULT); }
            $upd .= " WHERE id=?"; $params[] = $uid;
            $db->prepare($upd)->execute($params);
            setFlash('success','Utilisateur mis à jour.');
        } else {
            $db->prepare("INSERT INTO utilisateurs (username,password_hash,role,nom,prenom,email) VALUES (?,?,?,?,?,?)")->execute([$username,password_hash($password,PASSWORD_DEFAULT),$role,$nom,$prenom,$email?:null]);
            logAction('CREATE','utilisateurs',"Création utilisateur $username");
            setFlash('success',"Utilisateur $username créé !");
        }
        redirect('liste.php');
    }
}

$users = $db->query("SELECT * FROM utilisateurs ORDER BY role, username")->fetchAll();
$fd = $edit ?? [];
?>

<p class="page-desc">Gérez les comptes d'accès à l'application (administrateurs, enseignants).</p>

<div style="display:grid;grid-template-columns:1fr 320px;gap:20px;align-items:start">
<div class="card">
    <div class="card-header"><span class="card-title">Utilisateurs (<?= count($users) ?>)</span></div>
    <div class="table-wrapper">
        <table>
            <thead><tr><th>Identifiant</th><th>Nom</th><th>Rôle</th><th>Email</th><th>Dernière connexion</th><th>Statut</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td><strong><?= sanitize($u['username']) ?></strong></td>
                <td><?= sanitize($u['prenom'].' '.$u['nom']) ?></td>
                <td><span class="role-badge role-<?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span></td>
                <td><small><?= sanitize($u['email']??'—') ?></small></td>
                <td><small class="text-muted"><?= $u['derniere_connexion'] ? date('d/m/Y H:i',strtotime($u['derniere_connexion'])) : 'Jamais' ?></small></td>
                <td><?= $u['actif'] ? '<span class="badge badge-success">Actif</span>' : '<span class="badge badge-danger">Inactif</span>' ?></td>
                <td>
                    <div class="btn-group">
                        <a href="liste.php?edit=<?= $u['id'] ?>" class="btn btn-info btn-sm btn-icon">✏️</a>
                        <?php if ($u['id'] != 1): ?>
                        <a href="liste.php?toggle=<?= $u['id'] ?>" class="btn btn-outline btn-sm btn-icon" title="<?= $u['actif']?'Désactiver':'Activer' ?>"><?= $u['actif']?'🚫':'✅' ?></a>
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
    <div class="card-header"><span class="card-title"><?= $edit ? '✏️ Modifier' : '➕ Nouvel utilisateur' ?></span><?php if ($edit): ?><a href="liste.php" class="btn btn-outline btn-sm">+ Nouveau</a><?php endif; ?></div>
    <form method="POST">
        <?= csrfField() ?>
        <?php if ($edit): ?><input type="hidden" name="id" value="<?= $edit['id'] ?>"><?php endif; ?>
        <div class="form-group" style="margin-bottom:14px">
            <label>Identifiant *</label>
            <input type="text" name="username" value="<?= sanitize($fd['username']??'') ?>" placeholder="prof_nom" required>
            <?php if (isset($errors['username'])): ?><span class="field-error"><?= $errors['username'] ?></span><?php endif; ?>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px">
            <div class="form-group"><label>Prénom</label><input type="text" name="prenom" value="<?= sanitize($fd['prenom']??'') ?>"></div>
            <div class="form-group"><label>Nom</label><input type="text" name="nom" value="<?= sanitize($fd['nom']??'') ?>"></div>
        </div>
        <div class="form-group" style="margin-bottom:14px">
            <label>Email</label>
            <input type="email" name="email" value="<?= sanitize($fd['email']??'') ?>">
        </div>
        <div class="form-group" style="margin-bottom:14px">
            <label>Rôle</label>
            <select name="role">
                <option value="enseignant" <?= ($fd['role']??'enseignant')==='enseignant'?'selected':'' ?>>Enseignant</option>
                <option value="admin"      <?= ($fd['role']??'')==='admin'?'selected':'' ?>>Administrateur</option>
                <option value="etudiant"   <?= ($fd['role']??'')==='etudiant'?'selected':'' ?>>Étudiant</option>
            </select>
        </div>
        <div class="form-group" style="margin-bottom:16px">
            <label>Mot de passe <?= $edit ? '(laisser vide = inchangé)' : '*' ?></label>
            <input type="password" name="password" placeholder="••••••••" <?= !$edit?'required':'' ?>>
            <?php if (isset($errors['password'])): ?><span class="field-error"><?= $errors['password'] ?></span><?php endif; ?>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%">💾 <?= $edit ? 'Mettre à jour' : 'Créer le compte' ?></button>
    </form>
</div>
</div>

<?php require_once '../../includes/footer.php'; ?>
