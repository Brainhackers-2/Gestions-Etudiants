<?php
$page_title = 'Ajouter un étudiant';
require_once '../../includes/header.php';
requireRole('admin','enseignant');
$db = getDB();

$classes = $db->query("SELECT c.*, f.libelle AS filiere FROM classes c JOIN filieres f ON f.id=c.filiere_id ORDER BY f.libelle, c.niveau")->fetchAll();
$errors = []; $data = ['sexe'=>'M','statut'=>'Actif','nationalite'=>'Sénégalaise'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $data = [
        'matricule'      => trim($_POST['matricule'] ?? ''),
        'nom'            => trim($_POST['nom'] ?? ''),
        'prenom'         => trim($_POST['prenom'] ?? ''),
        'date_naissance' => $_POST['date_naissance'] ?? '',
        'lieu_naissance' => trim($_POST['lieu_naissance'] ?? ''),
        'sexe'           => $_POST['sexe'] ?? 'M',
        'nationalite'    => trim($_POST['nationalite'] ?? 'Sénégalaise'),
        'email'          => trim($_POST['email'] ?? ''),
        'telephone'      => trim($_POST['telephone'] ?? ''),
        'adresse'        => trim($_POST['adresse'] ?? ''),
        'classe_id'      => (int)($_POST['classe_id'] ?? 0),
        'statut'         => $_POST['statut'] ?? 'Actif',
    ];

    if (!$data['matricule'])  $errors['matricule'] = 'Matricule requis';
    if (!$data['nom'])        $errors['nom'] = 'Nom requis';
    if (!$data['prenom'])     $errors['prenom'] = 'Prénom requis';
    if (!$data['classe_id'])  $errors['classe_id'] = 'Classe requise';
    if ($data['email'] && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Email invalide';

    if (!isset($errors['matricule'])) {
        $chk = $db->prepare("SELECT id FROM etudiants WHERE matricule=?");
        $chk->execute([$data['matricule']]);
        if ($chk->fetch()) $errors['matricule'] = 'Matricule déjà utilisé';
    }

    if (empty($errors)) {
        $photo = null;
        if (!empty($_FILES['photo']['name'])) {
            $photo = handlePhotoUpload($_FILES['photo']);
            if (!$photo) $errors['photo'] = 'Format invalide (JPG/PNG/WEBP, max 2 Mo)';
        }

        if (empty($errors)) {
            $ins = $db->prepare("INSERT INTO etudiants (matricule,nom,prenom,date_naissance,lieu_naissance,sexe,nationalite,email,telephone,adresse,classe_id,statut,photo) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $ins->execute([$data['matricule'],$data['nom'],$data['prenom'],$data['date_naissance']?:null,$data['lieu_naissance'],$data['sexe'],$data['nationalite'],$data['email']?:null,$data['telephone']?:null,$data['adresse']?:null,$data['classe_id'],$data['statut'],$photo]);
            logAction('CREATE','etudiants',"Ajout étudiant {$data['matricule']} - {$data['prenom']} {$data['nom']}");
            setFlash('success',"{$data['prenom']} {$data['nom']} inscrit avec succès !");
            redirect('liste.php');
        }
    }
}
?>
<p class="page-desc">Remplissez les informations pour inscrire un nouvel étudiant.</p>

<div class="card">
    <div class="card-header">
        <span class="card-title">📝 Formulaire d'inscription</span>
        <a href="liste.php" class="btn btn-outline btn-sm no-print">← Retour</a>
    </div>
    <form method="POST" enctype="multipart/form-data">
        <?= csrfField() ?>
        <div class="form-grid">
            <div class="form-group">
                <label>Matricule *</label>
                <input type="text" name="matricule" value="<?= sanitize($data['matricule']??'') ?>" placeholder="2024-INFO-007" required>
                <?php if (isset($errors['matricule'])): ?><span class="field-error"><?= $errors['matricule'] ?></span><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Classe *</label>
                <select name="classe_id" required>
                    <option value="">-- Sélectionner --</option>
                    <?php foreach ($classes as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= ($data['classe_id']??0)==$c['id']?'selected':'' ?>><?= sanitize($c['libelle']) ?> (<?= sanitize($c['filiere']) ?>)</option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['classe_id'])): ?><span class="field-error"><?= $errors['classe_id'] ?></span><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Nom *</label>
                <input type="text" name="nom" value="<?= sanitize($data['nom']??'') ?>" placeholder="Nom de famille" required>
                <?php if (isset($errors['nom'])): ?><span class="field-error"><?= $errors['nom'] ?></span><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Prénom *</label>
                <input type="text" name="prenom" value="<?= sanitize($data['prenom']??'') ?>" placeholder="Prénom(s)" required>
            </div>
            <div class="form-group">
                <label>Date de naissance</label>
                <input type="date" name="date_naissance" value="<?= $data['date_naissance']??'' ?>">
            </div>
            <div class="form-group">
                <label>Lieu de naissance</label>
                <input type="text" name="lieu_naissance" value="<?= sanitize($data['lieu_naissance']??'') ?>" placeholder="Ville, région">
            </div>
            <div class="form-group">
                <label>Sexe</label>
                <select name="sexe">
                    <option value="M" <?= ($data['sexe']??'M')==='M'?'selected':'' ?>>♂ Masculin</option>
                    <option value="F" <?= ($data['sexe']??'')==='F'?'selected':'' ?>>♀ Féminin</option>
                </select>
            </div>
            <div class="form-group">
                <label>Nationalité</label>
                <input type="text" name="nationalite" value="<?= sanitize($data['nationalite']??'Sénégalaise') ?>">
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="<?= sanitize($data['email']??'') ?>" placeholder="etudiant@edu.sn">
                <?php if (isset($errors['email'])): ?><span class="field-error"><?= $errors['email'] ?></span><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Téléphone</label>
                <input type="text" name="telephone" value="<?= sanitize($data['telephone']??'') ?>" placeholder="77 000 00 00">
            </div>
            <div class="form-group">
                <label>Statut</label>
                <select name="statut">
                    <?php foreach (['Actif','Suspendu','Diplômé','Abandonné'] as $s): ?>
                    <option value="<?= $s ?>" <?= ($data['statut']??'Actif')===$s?'selected':'' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Photo (JPG/PNG, max 2 Mo)</label>
                <div class="photo-upload-zone" onclick="document.getElementById('photo-input').click()">
                    <img id="photo-preview" class="photo-preview-img" src="#" alt="Aperçu">
                    <div>📷 Cliquer pour choisir une photo</div>
                    <small class="text-muted">JPG, PNG ou WEBP · 2 Mo max</small>
                </div>
                <input type="file" id="photo-input" name="photo" accept="image/jpeg,image/png,image/webp" style="display:none">
                <?php if (isset($errors['photo'])): ?><span class="field-error"><?= $errors['photo'] ?></span><?php endif; ?>
            </div>
            <div class="form-group full">
                <label>Adresse</label>
                <textarea name="adresse" placeholder="Adresse complète…"><?= sanitize($data['adresse']??'') ?></textarea>
            </div>
        </div>
        <hr class="divider">
        <div class="btn-group">
            <button type="submit" class="btn btn-primary">💾 Enregistrer l'étudiant</button>
            <a href="liste.php" class="btn btn-outline">Annuler</a>
        </div>
    </form>
</div>
<?php require_once '../../includes/footer.php'; ?>
