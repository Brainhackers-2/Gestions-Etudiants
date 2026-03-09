<?php
// ============================================================
//  EduManager v2 — Configuration & Helpers centralisés
// ============================================================

// Tampon de sortie — empêche "headers already sent"
if (ob_get_level() === 0) ob_start();

if (session_status() === PHP_SESSION_NONE) session_start();

// ── Connexion BD ─────────────────────────────────────────────
define('DB_HOST',     'localhost');
define('DB_USER',     'root');
define('DB_PASSWORD', '');
define('DB_NAME',     'edumanager');
define('DB_CHARSET',  'utf8mb4');

define('APP_NAME',    'EduManager');
define('APP_VERSION', '2.0');
define('UPLOAD_DIR',  __DIR__ . '/../assets/uploads/');
define('UPLOAD_URL',  'assets/uploads/');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=".DB_CHARSET;
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASSWORD, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            die('<div style="font-family:monospace;padding:40px;background:#0d1b2a;color:#e74c3c">
                 ❌ <strong>Erreur de connexion MySQL</strong><br><br>
                 ' . htmlspecialchars($e->getMessage()) . '<br><br>
                 <small>Vérifiez includes/config.php et assurez-vous que MySQL est démarré.</small></div>');
        }
    }
    return $pdo;
}

// ── Sécurité ─────────────────────────────────────────────────

function sanitize(string $val): string {
    return htmlspecialchars(trim($val), ENT_QUOTES, 'UTF-8');
}

/** Génère un token CSRF et le stocke en session */
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Vérifie le token CSRF — tue la requête si invalide */
function csrfVerify(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die('<div style="font-family:monospace;padding:40px;background:#0d1b2a;color:#e74c3c">
             ❌ <strong>Token CSRF invalide</strong> — Requête bloquée.</div>');
    }
}

/** Champ CSRF caché à insérer dans chaque formulaire */
function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
}

// ── Authentification ─────────────────────────────────────────

function isLoggedIn(): bool {
    return !empty($_SESSION['user_id']);
}

function currentUser(): ?array {
    return $_SESSION['user'] ?? null;
}

function hasRole(string ...$roles): bool {
    $role = $_SESSION['user']['role'] ?? '';
    return in_array($role, $roles, true);
}

/** Redirige vers login si non connecté */
function requireAuth(): void {
    if (!isLoggedIn()) {
        $root = str_repeat('../', max(0, substr_count($_SERVER['PHP_SELF'], '/') - 2));
        header("Location: {$root}login.php");
        exit;
    }
}

/** Redirige vers login si rôle insuffisant */
function requireRole(string ...$roles): void {
    requireAuth();
    if (!hasRole(...$roles)) {
        setFlash('error', 'Accès refusé : droits insuffisants.');
        $root = str_repeat('../', max(0, substr_count($_SERVER['PHP_SELF'], '/') - 2));
        header("Location: {$root}index.php");
        exit;
    }
}

// ── Flash messages ────────────────────────────────────────────

function setFlash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

// ── Navigation ────────────────────────────────────────────────

function redirect(string $url): void {
    // Vider le tampon avant d'envoyer l'en-tête HTTP
    while (ob_get_level() > 0) ob_end_clean();
    header("Location: $url");
    exit;
}

/** Préfixe de chemin relatif vers la racine du projet */
function rootPath(): string {
    $depth = max(0, substr_count($_SERVER['PHP_SELF'], '/') - 2);
    return str_repeat('../', $depth);
}

// ── Logs d'activité ───────────────────────────────────────────

function logAction(string $action, string $module, string $details = ''): void {
    try {
        $db  = getDB();
        $uid = $_SESSION['user_id'] ?? null;
        $uname = $_SESSION['user']['username'] ?? 'inconnu';
        $ip  = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $stmt = $db->prepare("INSERT INTO logs (user_id, username, action, module, details, ip_address) VALUES (?,?,?,?,?,?)");
        $stmt->execute([$uid, $uname, $action, $module, $details, $ip]);
    } catch (Exception) { /* non bloquant */ }
}

// ── Upload photo ──────────────────────────────────────────────

function handlePhotoUpload(array $file, ?string $old = null): ?string {
    if ($file['error'] !== UPLOAD_ERR_OK) return $old;

    $allowed = ['image/jpeg', 'image/png', 'image/webp'];
    if (!in_array($file['type'], $allowed)) return $old;
    if ($file['size'] > 2 * 1024 * 1024) return $old; // 2 Mo max

    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);

    $ext  = pathinfo($file['name'], PATHINFO_EXTENSION);
    $name = 'photo_' . uniqid() . '.' . strtolower($ext);
    $dest = UPLOAD_DIR . $name;

    if (move_uploaded_file($file['tmp_name'], $dest)) {
        // Supprimer l'ancienne photo
        if ($old && file_exists(UPLOAD_DIR . $old)) @unlink(UPLOAD_DIR . $old);
        return $name;
    }
    return $old;
}

// ── Mention académique ────────────────────────────────────────

function getMention(float $note): array {
    if ($note >= 16) return ['Très Bien',  'A', 'success', '#2ecc71'];
    if ($note >= 14) return ['Bien',        'B', 'success', '#3498db'];
    if ($note >= 12) return ['Assez Bien',  'C', 'warning', '#f39c12'];
    if ($note >= 10) return ['Passable',    'D', 'warning', '#e67e22'];
    return             ['Insuffisant', 'F', 'danger',  '#e74c3c'];
}
