<?php
require_once 'includes/config.php';

// Déjà connecté → dashboard
if (isLoggedIn()) redirect('index.php');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM utilisateurs WHERE username = ? AND actif = 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            // Connexion réussie
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user']    = [
                'id'       => $user['id'],
                'username' => $user['username'],
                'role'     => $user['role'],
                'nom'      => $user['nom'],
                'prenom'   => $user['prenom'],
            ];

            // Mettre à jour dernière connexion
            $db->prepare("UPDATE utilisateurs SET derniere_connexion = NOW() WHERE id = ?")->execute([$user['id']]);
            logAction('LOGIN', 'auth', "Connexion de {$user['username']}");

            redirect('index.php');
        } else {
            $error = 'Identifiants incorrects. Veuillez réessayer.';
        }
    } else {
        $error = 'Veuillez remplir tous les champs.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion – EduManager</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&family=JetBrains+Mono:wght@400&display=swap" rel="stylesheet">
    <style>
        :root {
            --navy:      #0d1b2a;
            --navy-mid:  #1a2d42;
            --gold:      #c9a84c;
            --gold-light:#e8c97a;
            --cream:     #f5f0e8;
            --gray-500:  #7a7570;
            --danger:    #e74c3c;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--navy);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        /* Fond décoratif */
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background: radial-gradient(ellipse 800px 600px at 70% 30%, rgba(201,168,76,0.07) 0%, transparent 70%),
                        radial-gradient(ellipse 500px 500px at 10% 80%, rgba(52,152,219,0.05) 0%, transparent 60%);
            pointer-events: none;
        }
        .login-card {
            background: var(--navy-mid);
            border: 1px solid rgba(201,168,76,0.2);
            border-radius: 16px;
            padding: 48px 40px;
            width: 420px;
            max-width: 95vw;
            box-shadow: 0 24px 60px rgba(0,0,0,0.4);
            position: relative;
            z-index: 1;
        }
        .logo {
            text-align: center;
            margin-bottom: 32px;
        }
        .logo-icon {
            width: 64px; height: 64px;
            background: linear-gradient(135deg, var(--gold), #8a6e2f);
            border-radius: 16px;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 2rem;
            margin-bottom: 12px;
        }
        .logo-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            color: var(--gold-light);
        }
        .logo-sub {
            font-size: 0.78rem;
            color: var(--gray-500);
            margin-top: 4px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }
        .form-group { margin-bottom: 18px; }
        label {
            display: block;
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--gold);
            letter-spacing: 0.08em;
            text-transform: uppercase;
            margin-bottom: 8px;
        }
        input {
            width: 100%;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 8px;
            color: var(--cream);
            padding: 12px 16px;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.95rem;
            transition: all 0.2s;
        }
        input:focus { outline: none; border-color: var(--gold); box-shadow: 0 0 0 3px rgba(201,168,76,0.1); }
        input::placeholder { color: var(--gray-500); }
        .btn-login {
            width: 100%;
            background: linear-gradient(135deg, var(--gold), #8a6e2f);
            color: var(--navy);
            border: none;
            border-radius: 8px;
            padding: 14px;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            margin-top: 8px;
            transition: all 0.2s;
            letter-spacing: 0.04em;
        }
        .btn-login:hover { filter: brightness(1.1); transform: translateY(-1px); }
        .alert-error {
            background: rgba(231,76,60,0.1);
            border-left: 4px solid var(--danger);
            color: #e74c3c;
            padding: 12px 16px;
            border-radius: 6px;
            font-size: 0.88rem;
            margin-bottom: 20px;
        }
        .hint {
            margin-top: 24px;
            padding-top: 20px;
            border-top: 1px solid rgba(255,255,255,0.06);
            font-size: 0.75rem;
            color: var(--gray-500);
        }
        .hint strong { color: rgba(201,168,76,0.7); }
        .hint-row { display: flex; justify-content: space-between; margin-bottom: 4px; }
    </style>
</head>
<body>
<div class="login-card">
    <div class="logo">
        <div class="logo-icon">🎓</div>
        <div class="logo-title">EduManager</div>
        <div class="logo-sub">Université de Ziguinchor</div>
    </div>

    <?php if ($error): ?>
    <div class="alert-error">⚠️ <?= sanitize($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <?= csrfField() ?>
        <div class="form-group">
            <label>Identifiant</label>
            <input type="text" name="username" placeholder="votre identifiant"
                   value="<?= sanitize($_POST['username'] ?? '') ?>" autocomplete="username" required>
        </div>
        <div class="form-group">
            <label>Mot de passe</label>
            <input type="password" name="password" placeholder="••••••••" autocomplete="current-password" required>
        </div>
        <button type="submit" class="btn-login">🔑 Se connecter</button>
    </form>

</div>
</body>
</html>
