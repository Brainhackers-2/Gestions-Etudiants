<?php
$page_title = 'Modifier un étudiant';
require_once '../../includes/header.php';
requireRole('admin','enseignant');
$db = getDB();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { setFlash('error','ID invalide'); redirect('liste.php'); }

$stmt = $db->prepare("SELECT * FROM etudiants WHERE id=?");
$stmt->execute([$id]);
$etudiant = $stmt->fetch();
if (!$etudiant) { setFlash('error','Étudiant introuvable'); redirect('liste.php'); }

$classes = $db->query("SELECT c.*, f.libelle AS filiere FROM classes c JOIN filieres f ON f.id=c.filiere_id ORDER BY f.libelle, c.niveau")->fetchAll();
$errors = [];
$data   = $etudiant;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $data = [
        'matricule'      => trim($_POST['matricule'] ?? ''),
        'nom'            => trim($_POST['nom'] ?? ''),
        'prenom'         => trim($_POST['prenom'] ?? ''),
        'date_naissance' => $_POST['date_naissance'] ?? '',
        'lieu_naissance' => trim($_POST['lieu_naissance'] ?? ''),
        'sexe'           => $_POST['sexe'] ?? 'M',
        'nationalite'    => trim($_POST['nationalite'] ?? ''),
        'email'          => trim($_POST['email'] ?? ''),
        'telephone'      => trim($_POST['telephone'] ?? ''),
        'adresse'        => trim($_POST['adresse'] ?? ''),
        'classe_id'      => (int)($_POST['classe_id'] ?? 0),
        'statut'         => $_POST['statut'] ?? 'Actif',
        'photo'          => $etudiant['photo'],
    ];

    if (!$data['nom'])    $errors['nom'] = 'Nom requis';
    if (!$data['prenom']) $errors['prenom'] = 'Prénom requis';
    if ($data['email'] && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Email invalide';

    if (empty($errors)) {
        if (!empty($_FILES['photo']['name'])) {
            $newPhoto = handlePhotoUpload($_FILES['photo'], $etudiant['photo']);
            if ($newPhoto) $data['photo'] = $newPhoto;
            else $errors['photo'] = 'Format invalide ou taille > 2 Mo';
        }

        if (empty($errors)) {
            $upd = $db->prepare("UPDATE etudiants SET matricule=?,nom=?,prenom=?,date_naissance=?,lieu_naissance=?,sexe=?,nationalite=?,email=?,telephone=?,adresse=?,classe_id=?,statut=?,photo=? WHERE id=?");
            $upd->execute([$data['matricule'],$data['nom'],$data['prenom'],$data['date_naissance']?:null,$data['lieu_naissance'],$data['sexe'],$data['nationalite'],$data['email']?:null,$data['telephone']?:null,$data['adresse']?:null,$data['classe_id'],$data['statut'],$data['photo'],$id]);
            logAction('UPDATE','etudiants',"Modification étudiant ID:$id - {$data['prenom']} {$data['nom']}");
            setFlash('success','Étudiant mis à jour avec succès !');
            redirect('voir.php?id='.$id);
        }
    }
}

$photoUrl = ($etudiant['photo'] && file_exists(UPLOAD_DIR.$etudiant['photo'])) ? rootPath().'assets/uploads/'.sanitize($etudiant['photo']) : null;
?>
<div class="card">
    <div class="card-header">
        <span class="card-title">✏️ Modifier : <?= sanitize($etudiant['prenom'].' '.$etudiant['nom']) ?></span>
        <div class="btn-group">
            <a href="voir.php?id=<?= $id ?>" class="btn btn-outline btn-sm">← Retour à la fiche</a>
        </div>
    </div>
    <form method="POST" enctype="multipart/form-data">
        <?= csrfField() ?>
        <div class="form-grid">
            <div class="form-group">
                <label>Matricule</label>
                <input type="text" name="matricule" value="<?= sanitize($data['matricule']) ?>" required>
            </div>
            <div class="form-group">
                <label>Classe *</label>
                <select name="classe_id" required>
                    <?php foreach ($classes as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $data['classe_id']==$c['id']?'selected':'' ?>><?= sanitize($c['libelle']) ?> (<?= sanitize($c['filiere']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Nom *</label>
                <input type="text" name="nom" value="<?= sanitize($data['nom']) ?>" required>
                <?php if (isset($errors['nom'])): ?><span class="field-error"><?= $errors['nom'] ?></span><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Prénom *</label>
                <input type="text" name="prenom" value="<?= sanitize($data['prenom']) ?>" required>
            </div>
            <div class="form-group">
                <label>Date de naissance</label>
                <input type="date" name="date_naissance" value="<?= $data['date_naissance']??'' ?>">
            </div>
            <div class="form-group">
                <label>Lieu de naissance</label>
                <input type="text" name="lieu_naissance" value="<?= sanitize($data['lieu_naissance']??'') ?>">
            </div>
            <div class="form-group">
                <label>Sexe</label>
                <select name="sexe">
                    <option value="M" <?= $data['sexe']==='M'?'selected':'' ?>>♂ Masculin</option>
                    <option value="F" <?= $data['sexe']==='F'?'selected':'' ?>>♀ Féminin</option>
                </select>
            </div>
            <div class="form-group">
                <label>Nationalité</label>
                <input type="text" name="nationalite" value="<?= sanitize($data['nationalite']??'') ?>">
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="<?= sanitize($data['email']??'') ?>">
                <?php if (isset($errors['email'])): ?><span class="field-error"><?= $errors['email'] ?></span><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Téléphone</label>
                <input type="text" name="telephone" value="<?= sanitize($data['telephone']??'') ?>">
            </div>
            <div class="form-group">
                <label>Statut</label>
                <select name="statut">
                    <?php foreach (['Actif','Suspendu','Diplômé','Abandonné'] as $s): ?>
                    <option value="<?= $s ?>" <?= $data['statut']===$s?'selected':'' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Changer la photo</label>
                <div class="photo-upload-zone" onclick="document.getElementById('photo-input').click()">
                    <?php if ($photoUrl): ?>
                    <img id="photo-preview" class="photo-preview-img" src="<?= $photoUrl ?>" alt="Photo" style="display:block">
                    <?php else: ?>
                    <img id="photo-preview" class="photo-preview-img" src="#" alt="Aperçu">
                    <?php endif; ?>
                    <small class="text-muted">Cliquer pour changer · JPG/PNG/WEBP · 2 Mo max</small>
                </div>
                <input type="file" id="photo-input" name="photo" accept="image/jpeg,image/png,image/webp" style="display:none">
            </div>
            <div class="form-group full">
                <label>Adresse</label>
                <textarea name="adresse"><?= sanitize($data['adresse']??'') ?></textarea>
            </div>
        </div>
        <hr class="divider">
        <div class="btn-group">
            <button type="submit" class="btn btn-primary">💾 Enregistrer</button>
            <a href="voir.php?id=<?= $id ?>" class="btn btn-outline">Annuler</a>
        </div>
    </form>
</div>
<?php require_once '../../includes/footer.php'; ?>
