/*
 jQuery
*/
<?php

require_once 'config.php';


ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1); 
ini_set('session.cookie_samesite', 'Strict');

if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

session_start();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$current_csrf_token = $_SESSION['csrf_token'];

header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://code.jquery.com; style-src 'self' 'unsafe-inline'; img-src 'self' data:;");


define('DB_HOST', 'localhost');                    //ersetzen durch echte datein
define('DB_NAME', 'notes_app');                    //ersetzen durch echte datein
define('DB_USER', 'dein_benutzername');            //ersetzen durch echte datein
define('DB_PASS', 'dein_passwort');                //ersetzen durch echte datein


$upload_dir = 'uploads/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}


$htaccess_file = $upload_dir . '.htaccess';
if (!file_exists($htaccess_file)) {
    $htaccess_content = "# 🔒 SICHERE UPLOADS - KEINE AUSFÜHRUNG\n";
    $htaccess_content .= "Order Deny,Allow\n";
    $htaccess_content .= "Deny from all\n\n";
    
    $htaccess_content .= "# Nur direkten Zugriff auf Dateien erlauben\n";
    $htaccess_content .= "<FilesMatch \"\\.(.*)$\">\n";
    $htaccess_content .= "  Allow from all\n";
    $htaccess_content .= "  SetHandler none\n";
    $htaccess_content .= "  RemoveHandler .php .phtml .php3 .php4 .php5 .phar\n";
    $htaccess_content .= "  RemoveType .php .phtml .php3 .php4 .php5 .phar\n";
    $htaccess_content .= "  php_flag engine off\n";
    $htaccess_content .= "</FilesMatch>\n\n";
    
    $htaccess_content .= "# PHP Dateien komplett blockieren\n";
    $htaccess_content .= "<Files \"*.php\">\n";
    $htaccess_content .= "  Deny from all\n";
    $htaccess_content .= "</Files>\n";
    $htaccess_content .= "<Files \"*.phtml\">\n";
    $htaccess_content .= "  Deny from all\n";
    $htaccess_content .= "</Files>\n";
    $htaccess_content .= "<Files \"*.phar\">\n";
    $htaccess_content .= "  Deny from all\n";
    $htaccess_content .= "</Files>\n";
    
    file_put_contents($htaccess_file, $htaccess_content);
    chmod($htaccess_file, 0644);
}


define('MAX_FILE_SIZE', 50 * 1024 * 1024);
define('ALLOWED_EXTENSIONS', [
    'jpg', 'jpeg', 'png', 'gif', 'pdf', 'txt', 'doc', 'docx', 
    'xls', 'xlsx', 'ppt', 'pptx', 'zip', 'rar', 'mp3', 'mp4',
    'avi', 'mov', 'wmv', 'flv', 'webm', 'mkv'
]);

// Datenbankverbindung
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_TIMEOUT, 5);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    

    $pdo->query("SELECT 1")->fetch();
    
} catch(PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());

    $pdo = null;
    if (!isset($_SESSION['user_id']) && !in_array($page, ['login', 'register', 'cookie_info'])) {
        $_SESSION['error'] = 'System temporär nicht verfügbar. Bitte später erneut versuchen.';
        header('Location: index.php?page=login');
        exit;
    }
}


function isFileSafe($tmp_path, $original_name) {
    
    if ($_FILES['note_file']['size'] > MAX_FILE_SIZE) {
        return "Datei zu groß. Maximale Größe: " . (MAX_FILE_SIZE / 1024 / 1024) . "MB";
    }
    
    $extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
    $dangerous_extensions = ['php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'phar', 'htaccess'];
    
    if (in_array($extension, $dangerous_extensions)) {
        return "Dateityp nicht erlaubt";
    }
    
    return true;
}


function generateSafeFilename($original_name) {
    $extension = pathinfo($original_name, PATHINFO_EXTENSION);
    $name = pathinfo($original_name, PATHINFO_FILENAME);
    

    $safe_name = preg_replace('/[^a-zA-Z0-9_-]/', '', $name);
    $safe_extension = preg_replace('/[^a-zA-Z0-9]/', '', $extension);
    

    $safe_name = str_replace(['../', './', '/', '\\'], '', $safe_name);
    
    return time() . '_' . $safe_name . '.' . $safe_extension;
}

//  Cookie-Prüfung
$cookiesAccepted = isset($_COOKIE['cookies_accepted']) && $_COOKIE['cookies_accepted'] === 'true';


if (isset($_POST['action']) && $_POST['action'] === 'accept_cookies') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $current_csrf_token) {
        die("CSRF Validation Failed!");
    }
    setcookie('cookies_accepted', 'true', time() + (365 * 24 * 60 * 60), '/');
    $_SESSION['message'] = 'Cookies akzeptiert! Du kannst die App jetzt nutzen.';
    header('Location: index.php');
    exit;
}

$page = isset($_GET['page']) ? $_GET['page'] : 'home';


if ($cookiesAccepted && !isset($_SESSION['user_id']) && isset($_COOKIE['remember_token'])) {
    $token = $_COOKIE['remember_token'];
    $stmt = $pdo->prepare("SELECT user_id FROM user_sessions WHERE token = ? AND expires_at > NOW()");
    $stmt->execute([$token]);
    $session = $stmt->fetch();
    
    if ($session) {
        $_SESSION['user_id'] = $session['user_id'];
        

        $new_expires = date('Y-m-d H:i:s', strtotime('+30 days'));
        $stmt = $pdo->prepare("UPDATE user_sessions SET expires_at = ? WHERE token = ?");
        $stmt->execute([$new_expires, $token]);
        setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/');
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $current_csrf_token) {
        die("CSRF Validation Failed!");
    }
    
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);
    

    $ip = $_SERVER['REMOTE_ADDR'];
    $stmt = $pdo->prepare("SELECT COUNT(*) as attempts FROM login_attempts WHERE ip = ? AND attempt_time > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
    $stmt->execute([$ip]);
    $attempts_data = $stmt->fetch();
    $attempts = $attempts_data['attempts'] ?? 0;
    
    if ($attempts > 5) {
        $_SESSION['error'] = 'Zu viele Fehlversuche. Bitte warte 15 Minuten.';
        header('Location: index.php?page=login');
        exit;
    }
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {

        session_regenerate_id(true); 
        $_SESSION['user_id'] = $user['id'];
        

        $stmt = $pdo->prepare("DELETE FROM login_attempts WHERE ip = ?");
        $stmt->execute([$ip]);
        
        if ($remember && $cookiesAccepted) {
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+30 days'));
            
            $stmt = $pdo->prepare("INSERT INTO user_sessions (user_id, token, expires_at) VALUES (?, ?, ?)");
            $stmt->execute([$user['id'], $token, $expires]);
            
            setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/');
        }
        
        $_SESSION['message'] = 'Erfolgreich angemeldet!';
        header('Location: index.php');
        exit;
    } else {

        $stmt = $pdo->prepare("INSERT INTO login_attempts (ip, username, attempt_time) VALUES (?, ?, NOW())");
        $stmt->execute([$ip, $username]);
        
        $_SESSION['error'] = 'Ungültiger Benutzername oder Passwort!';
        header('Location: index.php?page=login');
        exit;
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $current_csrf_token) {
        die("CSRF Validation Failed!");
    }
    
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    if ($password !== $confirm_password) {
        $_SESSION['error'] = 'Passwörter stimmen nicht überein!';
        header('Location: index.php?page=register');
        exit;
    }
    

    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $email]);
    if ($stmt->fetch()) {
        $_SESSION['error'] = 'Benutzername oder E-Mail bereits vergeben!';
        header('Location: index.php?page=register');
        exit;
    }
    
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
    
    if ($stmt->execute([$username, $email, $hashed_password])) {
        $_SESSION['message'] = 'Registrierung erfolgreich! Bitte melde dich an.';
        header('Location: index.php?page=login');
        exit;
    } else {
        $_SESSION['error'] = 'Registrierung fehlgeschlagen!';
        header('Location: index.php?page=register');
        exit;
    }
}


if (isset($_GET['logout'])) {
    if (isset($_COOKIE['remember_token'])) {
        $token = $_COOKIE['remember_token'];
        $stmt = $pdo->prepare("DELETE FROM user_sessions WHERE token = ?");
        $stmt->execute([$token]);
        setcookie('remember_token', '', time() - 3600, '/');
    }
    
    session_destroy();
    header('Location: index.php');
    exit;
}


if (isset($_GET['delete_account']) && isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    
    try {
        $pdo->beginTransaction();
        

        $stmt = $pdo->prepare("SELECT file_path FROM notes WHERE user_id = ? AND file_path IS NOT NULL");
        $stmt->execute([$user_id]);
        $files = $stmt->fetchAll();
        
        foreach ($files as $file) {
            if (!empty($file['file_path']) && file_exists($file['file_path'])) {
                unlink($file['file_path']);
            }
        }
        

        $stmt = $pdo->prepare("DELETE FROM notes WHERE user_id = ?");
        $stmt->execute([$user_id]);
        

        $stmt = $pdo->prepare("DELETE FROM user_sessions WHERE user_id = ?");
        $stmt->execute([$user_id]);
        

        $stmt = $pdo->prepare("DELETE FROM login_attempts WHERE username = (SELECT username FROM users WHERE id = ?)");
        $stmt->execute([$user_id]);
        

        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        
        $pdo->commit();
        

        if (isset($_COOKIE['remember_token'])) {
            setcookie('remember_token', '', time() - 3600, '/');
        }
        session_destroy();
        
        $_SESSION['message'] = 'Dein Konto wurde erfolgreich gelöscht. Alle Daten wurden entfernt.';
        header('Location: index.php');
        exit;
        
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Account deletion failed: " . $e->getMessage());
        $_SESSION['error'] = 'Fehler beim Löschen des Kontos. Bitte versuche es später erneut.';
        header('Location: index.php');
        exit;
    }
}


if (!isset($_SESSION['user_id']) && !in_array($page, ['login', 'register', 'cookie_info'])) {
    header('Location: index.php?page=login');
    exit;
}


if (isset($_SESSION['user_id']) && isset($_GET['toggle_bookmark']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $user_id = $_SESSION['user_id'];
    

    $stmt = $pdo->prepare("SELECT is_bookmarked FROM notes WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);
    $current_status = $stmt->fetchColumn();
    

    $new_status = $current_status ? 0 : 1;
    
    $stmt = $pdo->prepare("UPDATE notes SET is_bookmarked = ? WHERE id = ? AND user_id = ?");
    $stmt->execute([$new_status, $id, $user_id]);
    
    $_SESSION['message'] = $new_status ? 'Notiz als Lesezeichen gesetzt!' : 'Lesezeichen entfernt!';
    

    $referer = $_SERVER['HTTP_REFERER'] ?? 'index.php';
    header('Location: ' . $referer);
    exit;
}


$edit_note = null;
if (isset($_SESSION['user_id']) && $page === 'edit' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $user_id = $_SESSION['user_id'];
    $stmt = $pdo->prepare("SELECT * FROM notes WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);
    $edit_note = $stmt->fetch();
    
    if (!$edit_note) {
        header('Location: index.php?page=archive');
        exit;
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_SESSION['user_id'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $current_csrf_token) {
        die("CSRF Validation Failed!");
    }
    
    $user_id = $_SESSION['user_id'];
    
    if ($_POST['action'] === 'add_note') {
        $text = trim($_POST['note_text']);
        $tags_str = trim($_POST['tags_hidden']);
        
        $file_path = null;
        $file_name = null;
        $file_type = null;
        

        if (isset($_FILES['note_file']) && $_FILES['note_file']['error'] === UPLOAD_ERR_OK) {
            $tmp_name = $_FILES['note_file']['tmp_name'];
            $original_name = $_FILES['note_file']['name'];
            

            $safety_check = isFileSafe($tmp_name, $original_name);
            if ($safety_check !== true) {
                $_SESSION['error'] = $safety_check;
                header('Location: index.php');
                exit;
            }
            

            $file_name = generateSafeFilename($original_name);
            $file_path = $upload_dir . $file_name;
            

            if (!move_uploaded_file($tmp_name, $file_path)) {
                $_SESSION['error'] = 'Fehler beim Hochladen der Datei!';
                header('Location: index.php');
                exit;
            }
            
            $file_type = $_FILES['note_file']['type'];
        }
        
        if (!empty($text)) {
            $stmt = $pdo->prepare("INSERT INTO notes (user_id, text, tags, file_path, file_name, file_type, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$user_id, $text, $tags_str, $file_path, $file_name, $file_type]);
            
            $_SESSION['message'] = 'Notiz erfolgreich gespeichert!';
            header('Location: index.php');
            exit;
        }
    } elseif ($_POST['action'] === 'update_note') {
        $id = (int)$_POST['note_id'];
        $text = trim($_POST['note_text']);
        $tags_str = trim($_POST['tags_hidden']);
        
        if (!empty($text)) {
            $stmt = $pdo->prepare("UPDATE notes SET text = ?, tags = ? WHERE id = ? AND user_id = ?");
            $stmt->execute([$text, $tags_str, $id, $user_id]);
            
            $_SESSION['message'] = 'Notiz erfolgreich aktualisiert!';
            header('Location: index.php?page=archive');
            exit;
        }
    } elseif ($_POST['action'] === 'delete_note') {
        $id = (int)$_POST['note_id'];
        

        $stmt = $pdo->prepare("SELECT file_path FROM notes WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $user_id]);
        $note = $stmt->fetch();
        
        if ($note && !empty($note['file_path']) && file_exists($note['file_path'])) {
            unlink($note['file_path']);
        }
        
        $stmt = $pdo->prepare("DELETE FROM notes WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $user_id]);
        
        $_SESSION['message'] = 'Notiz gelöscht!';
        header('Location: index.php?page=archive');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_SESSION['user_id'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $current_csrf_token) {
        die("CSRF Validation Failed!");
    }
    
    $user_id = $_SESSION['user_id'];
    

    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $current_user = $stmt->fetch();
    
    if ($_POST['action'] === 'change_username') {
        $new_username = trim($_POST['new_username']);
        $password = $_POST['password'];
        

        if (!password_verify($password, $current_user['password'])) {
            $_SESSION['error'] = 'Falsches Passwort!';
            header('Location: index.php?page=profile');
            exit;
        }
        

        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $stmt->execute([$new_username, $user_id]);
        if ($stmt->fetch()) {
            $_SESSION['error'] = 'Benutzername bereits vergeben!';
            header('Location: index.php?page=profile');
            exit;
        }
        

        $stmt = $pdo->prepare("UPDATE users SET username = ? WHERE id = ?");
        if ($stmt->execute([$new_username, $user_id])) {
            $_SESSION['message'] = 'Benutzername erfolgreich geändert!';
            header('Location: index.php?page=profile');
            exit;
        } else {
            $_SESSION['error'] = 'Fehler beim Ändern des Benutzernamens!';
            header('Location: index.php?page=profile');
            exit;
        }
        
    } elseif ($_POST['action'] === 'change_email') {
        $new_email = trim($_POST['new_email']);
        $password = $_POST['password'];
        

        if (!password_verify($password, $current_user['password'])) {
            $_SESSION['error'] = 'Falsches Passwort!';
            header('Location: index.php?page=profile');
            exit;
        }
        

        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$new_email, $user_id]);
        if ($stmt->fetch()) {
            $_SESSION['error'] = 'E-Mail bereits vergeben!';
            header('Location: index.php?page=profile');
            exit;
        }
        

        $stmt = $pdo->prepare("UPDATE users SET email = ?, email_verified = 0 WHERE id = ?");
        if ($stmt->execute([$new_email, $user_id])) {
            $_SESSION['message'] = 'E-Mail-Adresse erfolgreich geändert! Bitte verifiziere deine neue E-Mail.';
            header('Location: index.php?page=profile');
            exit;
        } else {
            $_SESSION['error'] = 'Fehler beim Ändern der E-Mail!';
            header('Location: index.php?page=profile');
            exit;
        }
        
    } elseif ($_POST['action'] === 'change_password') {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_new_password = $_POST['confirm_new_password'];
        

        if (!password_verify($current_password, $current_user['password'])) {
            $_SESSION['error'] = 'Aktuelles Passwort ist falsch!';
            header('Location: index.php?page=profile');
            exit;
        }
        

        if ($new_password !== $confirm_new_password) {
            $_SESSION['error'] = 'Neue Passwörter stimmen nicht überein!';
            header('Location: index.php?page=profile');
            exit;
        }
        

        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        if ($stmt->execute([$hashed_password, $user_id])) {
            $_SESSION['message'] = 'Passwort erfolgreich geändert!';
            header('Location: index.php?page=profile');
            exit;
        } else {
            $_SESSION['error'] = 'Fehler beim Ändern des Passworts!';
            header('Location: index.php?page=profile');
            exit;
        }
    }
}

$predefined_tags = ['html', 'css', 'js', 'php', 'notitz', 'info', 'andere', 'Freizeit', 'elektro', 'webseite', 'UI', 'Design', 'spiel', 'Tick Tok', 'Bild', 'Datei',];


$notes = [];
$bookmarked_notes = [];
$search = '';

if (isset($_SESSION['user_id']) && $page === 'archive') {
    $user_id = $_SESSION['user_id'];
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    

    if (!empty($search)) {
        $searchTerm = "%" . str_replace(['%', '_'], ['\\%', '\\_'], $search) . "%";
        $stmt = $pdo->prepare("SELECT * FROM notes WHERE user_id = ? AND (text LIKE ? OR tags LIKE ?) ORDER BY created_at DESC");
        $stmt->execute([$user_id, $searchTerm, $searchTerm]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM notes WHERE user_id = ? ORDER BY is_bookmarked DESC, created_at DESC");
        $stmt->execute([$user_id]);
    }
    
    $notes = $stmt->fetchAll();
    

    $stmt = $pdo->prepare("SELECT * FROM notes WHERE user_id = ? AND is_bookmarked = 1 ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
    $bookmarked_notes = $stmt->fetchAll();
}


$current_user = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $current_user = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contet Keeper</title>
    <meta name="theme-color" content="#dc143c">


    
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Easy Vault">
    <link rel="apple-touch-icon" href="icons/icon.png">
    <link rel="manifest" href="manifest.json">
    <link rel="icon" href="icons/icon.png">


    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<?php if (isset($_SESSION['user_id'])): ?>
    <nav class="nav">
        <div class="nav-left">
            <?php if ($page === 'home'): ?>
                <a href="index.php?page=archive" class="nav-toggle">Zum Archiv</a>
            <?php else: ?>
                <a href="index.php" class="nav-toggle">Zurück zur Hauptseite</a>
            <?php endif; ?>
        </div>
        
        <div class="user-menu">
            <button class="logout-btn" onclick="toggleDropdown()">👤</button>
            <div class="dropdown-menu" id="dropdownMenu">
                <div class="user-info">
                    Angemeldet als: <?php echo htmlspecialchars($current_user['username'] ?? ''); ?>
                </div>
                <a href="index.php?page=profile" class="dropdown-item">👤 Profil bearbeiten</a>
                <a href="index.php?logout" class="dropdown-item">🚪 Abmelden</a>
                <a href="https://contentkeeperchangelog.gt.tc" class="dropdown-item" target="_blank">ℹ️ Changelog</a>
                <button type="button" onclick="confirmAccountDeletion()" class="dropdown-item" style="color: #ff4444;">
                    🗑️ Konto löschen
                </button>
            </div>
        </div>
    </nav>
    <?php endif; ?>

    <div class="container <?php echo $page === 'archive' ? 'archive' : ($page === 'login' || $page === 'register' ? 'auth' : ''); ?>">
        <?php if (isset($_SESSION['message'])): ?>
            <div class="message" id="autoHideMessage"><?php echo htmlspecialchars($_SESSION['message']); ?></div>
            <?php unset($_SESSION['message']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="error" id="autoHideError"><?php echo htmlspecialchars($_SESSION['error']); ?></div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <?php if ($page === 'home' && isset($_SESSION['user_id'])): ?>
            <div class="card">
                <h1>Content Keeper</h1>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="add_note">
                    <input type="hidden" name="csrf_token" value="<?php echo $current_csrf_token; ?>">
                    
                    <div class="form-group">
                        <div class="textarea-file-row">
                            <div class="textarea-wrapper">
                                <label for="note_text">Notiz eingeben:</label>
                                <textarea id="note_text" name="note_text" placeholder="Tippe hier deine Notiz ein..." required></textarea>
                            </div>
                        </div>

                        <div class="file-upload-section">
                            <label>Datei anhängen (50MB):</label>
                            <div class="file-upload-wrapper">
                                <div class="file-upload-area" id="fileUploadArea">
                                    <div class="file-upload-btn" id="fileUploadBtn">Datei auswählen</div>
                                    <div class="drag-drop-text">oder Datei hierher ziehen</div>
                                </div>
                                <input type="file" id="note_file" name="note_file">
                                <div class="file-info" id="fileInfo"></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="tags_input">Tags:</label>
                        <div class="tags-input-container">
                            <div class="tags-display" id="tagsDisplay">
                                <input type="text" id="tags_input" class="tag-input" placeholder="Tags eingeben...">
                            </div>
                            <input type="hidden" name="tags_hidden" id="tags_hidden">
                            <div class="suggestions" id="suggestions"></div>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn">Notiz speichern</button>
                </form>
            </div>
        
        <?php elseif ($page === 'archive' && isset($_SESSION['user_id'])): ?>
    <div class="archive-header">
        <h1>Archiv</h1>
        <div class="search-box">
            <form method="GET" id="searchForm">
                <input type="hidden" name="page" value="archive">
                <input type="text" id="searchInput" name="search" 
                       placeholder="Notizen durchsuchen..." 
                       value="<?php echo htmlspecialchars($search); ?>"
                       autocomplete="off">
            </form>
        </div>
    </div>
    
    <?php if (!empty($bookmarked_notes)): ?>
    <div class="bookmark-section">
        <h2>⭐ Lesezeichen</h2>
        <div class="notes-grid">
            <?php foreach ($bookmarked_notes as $note): ?>
                <div class="note-card" onclick="location.href='index.php?page=edit&id=<?php echo $note['id']; ?>'">

                <div class="note-card-buttons">
                        <button class="note-card-btn copy-btn" onclick="event.stopPropagation(); copyNoteText(<?php echo $note['id']; ?>, this)">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M16 1H4c-1.1 0-2 .9-2 2v14h2V3h12V1zm3 4H8c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h11c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2zm0 16H8V7h11v14z"/>
                            </svg>
                        </button>
                        <button class="note-card-btn bookmark-btn bookmarked" 
                                onclick="event.stopPropagation(); toggleBookmark(<?php echo $note['id']; ?>)">
                            ★
                        </button>
                    </div>
                    

                    <div class="note-text-content">
                        <div class="note-text" id="note-text-<?php echo $note['id']; ?>">
                            <?php echo htmlspecialchars($note['text']); ?>
                        </div>
                        
                        <?php if (!empty($note['tags'])): ?>
                            <div class="note-tags">
                                <?php foreach (explode(',', $note['tags']) as $tag): ?>
                                    <span class="tag"><?php echo htmlspecialchars(trim($tag)); ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($note['file_name']) && !empty($note['file_path']) && file_exists($note['file_path'])): ?>
                            <div class="note-file">
                                <a href="download.php?id=<?php echo $note['id']; ?>" 
                                   download="<?php echo htmlspecialchars($note['file_name']); ?>"
                                   onclick="event.stopPropagation();">
                                    <?php
                                    $extension = strtolower(pathinfo($note['file_name'], PATHINFO_EXTENSION));
                                    $file_emoji = '📎';
                                    if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp', 'svg'])) {
                                        $file_emoji = '🖼️';
                                    } elseif ($extension === 'pdf') {
                                        $file_emoji = '📄';
                                    } elseif (in_array($extension, ['txt', 'doc', 'docx', 'rtf', 'odt'])) {
                                        $file_emoji = '📝';
                                    } elseif (in_array($extension, ['xls', 'xlsx', 'csv', 'ods'])) {
                                        $file_emoji = '📊';
                                    } elseif (in_array($extension, ['ppt', 'pptx', 'odp'])) {
                                        $file_emoji = '📑';
                                    } elseif (in_array($extension, ['mp3', 'wav', 'ogg', 'flac', 'aac', 'm4a'])) {
                                        $file_emoji = '🎵';
                                    } elseif (in_array($extension, ['mp4', 'avi', 'mov', 'wmv', 'flv', 'webm', 'mkv'])) {
                                        $file_emoji = '🎬';
                                    } elseif (in_array($extension, ['zip', 'rar', '7z', 'tar', 'gz'])) {
                                        $file_emoji = '📦';
                                    } elseif (in_array($extension, ['html', 'css', 'js', 'php', 'py', 'java', 'cpp', 'c', 'json', 'xml'])) {
                                        $file_emoji = '💻';
                                    }
                                    ?>
                                    <?php echo $file_emoji; ?> <?php echo htmlspecialchars($note['file_name']); ?>
                                </a>
                            </div>
                        <?php endif; ?>
                        
                        <div class="note-date">
                            <?php echo date('d.m.Y H:i', strtotime($note['created_at'])); ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>
    
    <div class="notes-section">
        <h2>Alle Notizen</h2>
        <?php if (empty($notes)): ?>
            <div class="no-notes">Keine Notizen gefunden.</div>
        <?php else: ?>
            <div class="notes-grid">
                <?php foreach ($notes as $note): ?>
    <?php if (!$note['is_bookmarked']): ?>
        <div class="note-card" onclick="location.href='index.php?page=edit&id=<?php echo $note['id']; ?>'">

        <div class="note-card-buttons">
                <button class="note-card-btn copy-btn" onclick="event.stopPropagation(); copyNoteText(<?php echo $note['id']; ?>, this)">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M16 1H4c-1.1 0-2 .9-2 2v14h2V3h12V1zm3 4H8c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h11c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2zm0 16H8V7h11v14z"/>
                    </svg>
                </button>
                <button class="note-card-btn bookmark-btn <?php echo $note['is_bookmarked'] ? 'bookmarked' : ''; ?>" 
                        onclick="event.stopPropagation(); toggleBookmark(<?php echo $note['id']; ?>)">
                    ★
                </button>
            </div>
            

            <div class="note-text-content">
                <div class="note-text" id="note-text-<?php echo $note['id']; ?>">
                    <?php echo htmlspecialchars($note['text']); ?>
                </div>
                
                <?php if (!empty($note['tags'])): ?>
                    <div class="note-tags">
                        <?php foreach (explode(',', $note['tags']) as $tag): ?>
                            <span class="tag"><?php echo htmlspecialchars(trim($tag)); ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($note['file_name'])): ?>
                    <div class="note-file">
                        <a href="download.php?id=<?php echo $note['id']; ?>" 
                           download="<?php echo htmlspecialchars($note['file_name']); ?>"
                           onclick="event.stopPropagation();">
                            <?php
                            $extension = strtolower(pathinfo($note['file_name'], PATHINFO_EXTENSION));
                            $file_emoji = '📎';
                            if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp', 'svg'])) {
                                $file_emoji = '🖼️';
                            } elseif ($extension === 'pdf') {
                                $file_emoji = '📄';
                            } elseif (in_array($extension, ['txt', 'doc', 'docx', 'rtf', 'odt'])) {
                                $file_emoji = '📝';
                            } elseif (in_array($extension, ['xls', 'xlsx', 'csv', 'ods'])) {
                                $file_emoji = '📊';
                            } elseif (in_array($extension, ['ppt', 'pptx', 'odp'])) {
                                $file_emoji = '📑';
                            } elseif (in_array($extension, ['mp3', 'wav', 'ogg', 'flac', 'aac', 'm4a'])) {
                                $file_emoji = '🎵';
                            } elseif (in_array($extension, ['mp4', 'avi', 'mov', 'wmv', 'flv', 'webm', 'mkv'])) {
                                $file_emoji = '🎬';
                            } elseif (in_array($extension, ['zip', 'rar', '7z', 'tar', 'gz'])) {
                                $file_emoji = '📦';
                            } elseif (in_array($extension, ['html', 'css', 'js', 'php', 'py', 'java', 'cpp', 'c', 'json', 'xml'])) {
                                $file_emoji = '💻';
                            }
                            ?>
                            <?php echo $file_emoji; ?> <?php echo htmlspecialchars($note['file_name']); ?>
                        </a>
                    </div>
                <?php endif; ?>
                
                <div class="note-date">
                    <?php echo date('d.m.Y H:i', strtotime($note['created_at'])); ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
<?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div style="text-align: center; padding: 20px; margin-top: 40px; color: #666; font-size: 14px; border-top: 1px solid #333;">
                    <p>
                        🛡️ <strong>Hinweis:</strong> Dies ist ein privates Hobby-Projekt. 
                        Ich verdiene kein Geld damit und gebe keine Daten weiter.
                    </p>
                    <p>
                        📧 Bei Fragen: 
                        <a href="mailto:stellarfrog0@gmail.com" style="color: #dc143c;">
                            stellarfrog0@gmail.com
                        </a>
                        • 
                        <a href="datenschutz.php" style="color: #dc143c;">
                            📄 Datenschutzerklärung
                        </a>
                    </p>
                </div>
    </div>
        
        <?php elseif ($page === 'profile' && isset($_SESSION['user_id'])): ?>
            <div class="card">
                <h1>👤 Profil bearbeiten</h1>

                <?php

                $stmt = $pdo->prepare("SELECT username, email, email_verified FROM users WHERE id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $user_data = $stmt->fetch();
                ?>

                <div class="profile-simple">

                <div class="profile-field">
                        <div class="field-header">
                            <h3>👤 Benutzername</h3>
                            <button type="button" class="edit-toggle" onclick="toggleEdit('username')">✏️ Bearbeiten</button>
                        </div>

                        <div class="field-display" id="usernameDisplay">
                            <span class="current-value"><?php echo htmlspecialchars($user_data['username']); ?></span>
                        </div>

                        <form method="POST" class="field-edit" id="usernameEdit" style="display: none;">
                            <input type="hidden" name="action" value="change_username">
                            <input type="hidden" name="csrf_token" value="<?php echo $current_csrf_token; ?>">

                            <div class="form-row">
                                <input type="text" name="new_username" value="<?php echo htmlspecialchars($user_data['username']); ?>" 
                                       required minlength="3" maxlength="50" placeholder="Neuer Benutzername">
                            </div>

                            <div class="form-row">
                                <input type="password" name="password" required placeholder="Passwort bestätigen">
                            </div>

                            <div class="form-actions">
                                <button type="button" class="btn-cancel" onclick="toggleEdit('username')">❌ Abbrechen</button>
                                <button type="submit" class="btn-save">💾 Speichern</button>
                            </div>
                        </form>
                    </div>


                    <div class="profile-field">
                        <div class="field-header">
                            <h3>📧 E-Mail-Adresse</h3>
                            <button type="button" class="edit-toggle" onclick="toggleEdit('email')">✏️ Bearbeiten</button>
                        </div>

                        <div class="field-display" id="emailDisplay">
                            <span class="current-value"><?php echo htmlspecialchars($user_data['email']); ?></span>
                            <?php if ($user_data['email_verified']): ?>
                                <span class="verified-badge">✓ Verifiziert</span>
                            <?php else: ?>
                                <span class="unverified-badge">✗ Nicht verifiziert</span>
                            <?php endif; ?>
                        </div>

                        <form method="POST" class="field-edit" id="emailEdit" style="display: none;">
                            <input type="hidden" name="action" value="change_email">
                            <input type="hidden" name="csrf_token" value="<?php echo $current_csrf_token; ?>">

                            <div class="form-row">
                                <input type="email" name="new_email" value="<?php echo htmlspecialchars($user_data['email']); ?>" 
                                       required placeholder="Neue E-Mail-Adresse">
                            </div>

                            <div class="form-row">
                                <input type="password" name="password" required placeholder="Passwort bestätigen">
                            </div>

                            <div class="form-actions">
                                <button type="button" class="btn-cancel" onclick="toggleEdit('email')">❌ Abbrechen</button>
                                <button type="submit" class="btn-save">💾 Speichern</button>
                            </div>
                        </form>
                    </div>


                    <div class="profile-field">
                        <div class="field-header">
                            <h3>🔒 Passwort</h3>
                            <button type="button" class="edit-toggle" onclick="toggleEdit('password')">✏️ Ändern</button>
                        </div>

                        <div class="field-display" id="passwordDisplay">
                            <span class="current-value">••••••••</span>
                        </div>

                        <form method="POST" class="field-edit" id="passwordEdit" style="display: none;">
                            <input type="hidden" name="action" value="change_password">
                            <input type="hidden" name="csrf_token" value="<?php echo $current_csrf_token; ?>">

                            <div class="form-row">
                                <input type="password" name="current_password" required placeholder="Aktuelles Passwort">
                            </div>

                            <div class="form-row">
                                <input type="password" name="new_password" required minlength="6" placeholder="Neues Passwort">
                            </div>

                            <div class="form-row">
                                <input type="password" name="confirm_new_password" required placeholder="Neues Passwort bestätigen">
                            </div>

                            <div class="form-actions">
                                <button type="button" class="btn-cancel" onclick="toggleEdit('password')">❌ Abbrechen</button>
                                <button type="submit" class="btn-save">💾 Speichern</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
                    <?php elseif ($page === 'edit' && isset($_SESSION['user_id']) && $edit_note): ?>
            <div class="card">
                <h1>Notiz bearbeiten</h1>
                <div class="edit-container">
                    <div class="edit-main">
                        <form method="POST" id="editForm">
                            <input type="hidden" name="action" value="update_note">
                            <input type="hidden" name="csrf_token" value="<?php echo $current_csrf_token; ?>">
                            <input type="hidden" name="note_id" value="<?php echo $edit_note['id']; ?>">
                            
                            <div class="form-group">
                                <label for="note_text">Notiz:</label>
                                <textarea id="note_text" name="note_text" required><?php echo htmlspecialchars($edit_note['text']); ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="tags_input">Tags:</label>
                                <div class="tags-input-container">
                                    <div class="tags-display" id="tagsDisplay">
                                        <?php if (!empty($edit_note['tags'])): ?>
                                            <?php foreach (explode(',', $edit_note['tags']) as $tag): ?>
                                                <span class="tag-item">
                                                    <?php echo htmlspecialchars(trim($tag)); ?>
                                                    <span class="remove" onclick="removeTag(this)">×</span>
                                                </span>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                        <input type="text" id="tags_input" class="tag-input" placeholder="Tags eingeben...">
                                    </div>
                                    <input type="hidden" name="tags_hidden" id="tags_hidden" value="<?php echo htmlspecialchars($edit_note['tags']); ?>">
                                    <div class="suggestions" id="suggestions"></div>
                                </div>
                            </div>
                        </form>
                    </div>
                    
                    <div class="edit-actions">
                        <button type="submit" form="editForm" class="action-btn save">✓</button>
                        <button type="button" onclick="confirmDelete()" class="action-btn delete">✕</button>
                        <a href="index.php?page=archive" class="action-btn cancel">➡</a>
                    </div>
                </div>
                
                <form method="POST" id="deleteForm" style="display: none;">
                    <input type="hidden" name="action" value="delete_note">
                    <input type="hidden" name="csrf_token" value="<?php echo $current_csrf_token; ?>">
                    <input type="hidden" name="note_id" value="<?php echo $edit_note['id']; ?>">
                </form>
            </div>
        
        <?php elseif ($page === 'login'): ?>
            <div class="card">
                <h1>Anmelden</h1>
                <form method="POST">
                    <input type="hidden" name="action" value="login">
                    <input type="hidden" name="csrf_token" value="<?php echo $current_csrf_token; ?>">
                    
                    <div class="form-group">
                        <label for="username">Benutzername:</label>
                        <input type="text" id="username" name="username" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Passwort:</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    
                    <div class="checkbox-group">
                        <input type="checkbox" id="remember" name="remember">
                        <label for="remember">Angemeldet bleiben</label>
                    </div>
                    
                    <button type="submit" class="btn">Anmelden</button>
                </form>
                
                <div class="auth-links">
                    <p class="LoginText">Noch kein Konto? <a href="index.php?page=register">Registrieren</a></p>
                </div>
            </div>
        
        <?php elseif ($page === 'register'): ?>
            <div class="card">
                <h1>Registrieren</h1>
                <form method="POST">
                    <input type="hidden" name="action" value="register">
                    <input type="hidden" name="csrf_token" value="<?php echo $current_csrf_token; ?>">
                    
                    <div class="form-group">
                        <label for="username">Benutzername:</label>
                        <input type="text" id="username" name="username" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">E-Mail:</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Passwort:</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Passwort bestätigen:</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>
                    
                    <button type="submit" class="btn">Registrieren</button>
                </form>
                
                <div class="auth-links">
                    <p class="LoginText">Bereits ein Konto? <a href="index.php?page=login">Anmelden</a></p>
                </div>
            </div>
        
        <?php endif; ?>
    </div>

    <script>


jQuery(document).ready(function($) {
    // Tags Management
    const predefinedTags = <?php echo json_encode($predefined_tags); ?>;
    let currentTags = [];

    function initializeTags() {
        const tagsHidden = $('#tags_hidden');
        if (tagsHidden.length && tagsHidden.val()) {
            currentTags = tagsHidden.val().split(',').map(tag => tag.trim()).filter(tag => tag);
            updateTagsDisplay();
        }
    }

    function updateTagsDisplay() {
        const tagsDisplay = $('#tagsDisplay');
        const tagsInput = $('#tags_input');
        const tagsHidden = $('#tags_hidden');
        
        if (!tagsDisplay.length) return;
        

        tagsDisplay.find('.tag-item').remove();
        

        currentTags.forEach(tag => {
            const tagElement = $('<span class="tag-item"></span>');
            tagElement.text(tag);
            
            const removeSpan = $('<span class="remove">×</span>');
            removeSpan.on('click', function() { 
                removeTag($(this)); 
            });
            
            tagElement.append(removeSpan);
            tagsDisplay.prepend(tagElement);
        });
        

        if (tagsHidden.length) {
            tagsHidden.val(currentTags.join(','));
        }
    }

    function removeTag(element) {
        const tagText = element.parent().contents().first().text().trim();
        currentTags = currentTags.filter(tag => tag !== tagText);
        updateTagsDisplay();
    }

    function addTag(tagText) {
        tagText = tagText.trim().replace(/[<>"'&]/g, '');
        
        if (tagText && !currentTags.includes(tagText)) {
            currentTags.push(tagText);
            updateTagsDisplay();
        }
    }

    function showSuggestions() {
        const suggestions = $('#suggestions');
        const input = $('#tags_input');
        const inputValue = input.val().toLowerCase();
        
        if (!suggestions.length) return;
        
        suggestions.empty();
        
        if (inputValue) {
            const filteredTags = predefinedTags.filter(tag => 
                tag.toLowerCase().includes(inputValue) && !currentTags.includes(tag)
            );
            
            filteredTags.forEach(tag => {
                const suggestion = $('<div class="suggestion-item"></div>');
                suggestion.text(tag);
                suggestion.on('click', () => {
                    addTag(tag);
                    input.val('');
                    hideSuggestions();
                });
                suggestions.append(suggestion);
            });
            
            if (filteredTags.length > 0) {
                suggestions.addClass('show');
            } else {
                suggestions.removeClass('show');
            }
        } else {
            suggestions.removeClass('show');
        }
    }

    function hideSuggestions() {
        $('#suggestions').removeClass('show');
    }


    $('#tags_input').on('input focus', function() {
        showSuggestions();
    }).on('blur', function() {
        setTimeout(hideSuggestions, 200);
    }).on('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const tagText = $(this).val().trim();
            if (tagText) {
                addTag(tagText);
                $(this).val('');
            }
        } else if (e.key === 'Backspace' && $(this).val() === '' && currentTags.length > 0) {
            currentTags.pop();
            updateTagsDisplay();
        }
    });


    $('#fileUploadBtn').on('click', function() {
        $('#note_file').click();
    });

    $('#note_file').on('change', function() {
        if (this.files.length > 0) {
            const file = this.files[0];
            $('#fileUploadBtn').addClass('has-file');
            $('#fileInfo').html(
                `<span>Ausgewählte Datei: ${file.name} </span>` +
                `<span class="remove-file">×</span>`
            ).addClass('show');
            

            $('#fileInfo .remove-file').on('click', function(e) {
                e.stopPropagation();
                $('#note_file').val('');
                $('#fileUploadBtn').removeClass('has-file');
                $('#fileInfo').removeClass('show');
            });
        }
    });


    const fileUploadArea = $('#fileUploadArea');
    if (fileUploadArea.length) {
        fileUploadArea.on('dragover', function(e) {
            e.preventDefault();
            $(this).addClass('drag-over');
        });
        
        fileUploadArea.on('dragleave', function(e) {
            e.preventDefault();
            if (!fileUploadArea.has(e.relatedTarget).length) {
                $(this).removeClass('drag-over');
            }
        });
        
        fileUploadArea.on('drop', function(e) {
            e.preventDefault();
            $(this).removeClass('drag-over');
            
            const files = e.originalEvent.dataTransfer.files;
            if (files.length > 0) {
                const file = files[0];
                const dataTransfer = new DataTransfer();
                dataTransfer.items.add(file);
                $('#note_file')[0].files = dataTransfer.files;
                

                $('#note_file').trigger('change');
            }
        });
    }


    $('#searchInput').on('input', function() {
        clearTimeout(window.searchTimeout);
        window.searchTimeout = setTimeout(() => {
            $('#searchForm').submit();
        }, 300);
    });


    initializeTags();
    

    setTimeout(() => {
        $('#autoHideMessage, #autoHideError').fadeOut(500, function() {
            $(this).remove();
        });
    }, 3000);


    initializeBulletPoints();
});

function toggleBookmark(noteId) {
    window.location.href = `index.php?toggle_bookmark=1&id=${noteId}`;
}

function confirmDelete() {
    if (confirm('Möchtest du diese Notiz wirklich löschen?')) {
        document.getElementById('deleteForm').submit();
    }
}

function toggleDropdown() {
    const dropdown = document.getElementById('dropdownMenu');
    dropdown.classList.toggle('show');
}


document.addEventListener('click', function(event) {
    const dropdown = document.getElementById('dropdownMenu');
    const logoutBtn = document.querySelector('.logout-btn');
    
    if (dropdown && !dropdown.contains(event.target) && !logoutBtn.contains(event.target)) {
        dropdown.classList.remove('show');
    }
});

function confirmAccountDeletion() {
    const confirmation = confirm(
        '🚨 ACHTUNG: Möchtest du dein Konto wirklich LÖSCHEN?\n\n' +
        'Diese Aktion ist ENDGÜLTIG und kann nicht rückgängig gemacht werden!\n\n' +
        '✅ Gelöscht werden:\n' +
        '• Alle deine Notizen\n' +
        '• Hochgeladene Dateien\n' +
        '• Dein Benutzerkonto\n' +
        '• Alle persönlichen Daten\n\n' +
        'Klicke OK um fortzufahren oder Abbrechen um dies zu verhindern.'
    );

    if (confirmation) {
        const finalConfirmation = confirm(
            'LETZTE BESTÄTIGUNG:\n\n' +
            'Bist du ABSOLUT SICHER, dass du dein Konto löschen möchtest?\n\n' +
            'Diese Aktion ist UNWIEDERBRINGLICH!'
        );

        if (finalConfirmation) {
            window.location.href = 'index.php?delete_account=1';
        }
    }


    document.getElementById('dropdownMenu').classList.remove('show');
}


if ('serviceWorker' in navigator) {
    window.addEventListener('load', function() {
        navigator.serviceWorker.register('/service-worker.js')
            .then(function(registration) {
                console.log('ServiceWorker registration successful');
            })
            .catch(function(error) {
                console.log('ServiceWorker registration failed: ', error);
            });
    });
}


let touchStartX = 0;
let touchEndX = 0;

function handleTouchStart(event) {
    touchStartX = event.changedTouches[0].screenX;
}

function handleTouchEnd(event) {
    touchEndX = event.changedTouches[0].screenX;
    handleSwipe();
}

function handleSwipe() {
    const diff = touchStartX - touchEndX;
    const SWIPE_THRESHOLD = 50;
    
    if (diff < -SWIPE_THRESHOLD) {
        navigateToArchive();
    } else if (diff > SWIPE_THRESHOLD) {
        navigateToHome();
    }
}

function navigateToArchive() {

    if (window.location.href.indexOf('page=archive') === -1 && 
        window.location.href.indexOf('page=login') === -1 &&
        window.location.href.indexOf('page=register') === -1 &&
        window.location.href.indexOf('page=profile') === -1 &&
        window.location.href.indexOf('page=edit') === -1) {
        window.location.href = 'index.php?page=archive';
    }
}

function navigateToHome() {

    if (window.location.href.indexOf('page=archive') !== -1) {
        window.location.href = 'index.php';
    }
}


document.addEventListener('touchstart', handleTouchStart, false);
document.addEventListener('touchend', handleTouchEnd, false);


document.addEventListener('keydown', function(event) {
    if (event.altKey) {
        if (event.key === 'ArrowRight') {
            event.preventDefault();
            navigateToArchive();
        } else if (event.key === 'ArrowLeft') {
            event.preventDefault();
            navigateToHome();
        }
    }
});


function toggleEdit(field) {
    const display = document.getElementById(field + 'Display');
    const edit = document.getElementById(field + 'Edit');
    
    if (display.style.display === 'none') {
        display.style.display = 'flex';
        edit.style.display = 'none';
    } else {
        display.style.display = 'none';
        edit.style.display = 'block';
        

        const firstInput = edit.querySelector('input[type="text"], input[type="email"], input[type="password"]');
        if (firstInput) firstInput.focus();
    }
}


function copyNoteText(noteId, button) {
    const noteTextElement = document.getElementById('note-text-' + noteId);
    if (!noteTextElement) return;
    

    const tempDiv = document.createElement('div');
    tempDiv.innerHTML = noteTextElement.innerHTML;
    const plainText = tempDiv.textContent || tempDiv.innerText || '';
    

    navigator.clipboard.writeText(plainText.trim()).then(() => {

        const originalText = button.innerHTML;
        button.classList.add('copied');
        button.innerHTML = '✓';
        

        setTimeout(() => {
            button.classList.remove('copied');
            button.innerHTML = originalText;
        }, 2000);
        
    }).catch(err => {

        const textArea = document.createElement('textarea');
        textArea.value = plainText.trim();
        document.body.appendChild(textArea);
        textArea.select();
        document.execCommand('copy');
        document.body.removeChild(textArea);
        

        const originalText = button.innerHTML;
        button.classList.add('copied');
        button.innerHTML = '✓';
        
        setTimeout(() => {
            button.classList.remove('copied');
            button.innerHTML = originalText;
        }, 2000);
    });
}

function initializeBulletPoints() {
    const noteTextareas = document.querySelectorAll('#note_text');
    
    noteTextareas.forEach(textarea => {

        textarea.addEventListener('keydown', function(e) {
            handleBulletPoints(e, this);
        });
        

        textarea.addEventListener('input', function() {
            formatBulletPoints(this);
        });
    });
}

function handleBulletPoints(e, textarea) {

    if (e.key === 'Enter') {
        e.preventDefault();
        
        const start = textarea.selectionStart;
        const end = textarea.selectionEnd;
        const value = textarea.value;
        

        const lineStart = value.lastIndexOf('\n', start - 1) + 1;
        const currentLine = value.substring(lineStart, start);
        

        const bulletMatch = currentLine.match(/^(\s*[-*])\s+/);
        const numberMatch = currentLine.match(/^(\s*)(\d+)\.\s+/);
        
        if (bulletMatch && currentLine.trim().length > 2) {

            const bullet = bulletMatch[1] + ' ';
            insertAtCursor(textarea, `\n${bullet}`);
        } else if (numberMatch && currentLine.trim().length > 3) {
            const spaces = numberMatch[1];
            const currentNumber = parseInt(numberMatch[2]);
            insertAtCursor(textarea, `\n${spaces}${currentNumber + 1}. `);
        } else {

            insertAtCursor(textarea, '\n');
            

            if ((bulletMatch && currentLine.trim().length <= 2) || 
                (numberMatch && currentLine.trim().length <= 3)) {

                    setTimeout(() => {
                    const newStart = start;
                    const newEnd = start + 1;
                    const newValue = value.substring(0, start) + value.substring(newEnd);
                    textarea.value = newValue;
                    textarea.selectionStart = textarea.selectionEnd = start;
                }, 0);
            }
        }
    }

    else if (e.key === 'Backspace') {
        const start = textarea.selectionStart;
        const end = textarea.selectionEnd;
        

        if (start === end && start > 0) {
            const value = textarea.value;
            

            if (start === 0) return;
            
            const lineStart = value.lastIndexOf('\n', start - 1) + 1;
            const currentLine = value.substring(lineStart, start);
            

            const bulletMatch = currentLine.match(/^(\s*[-*]\s*)$/);
            const numberMatch = currentLine.match(/^(\s*\d+\.\s*)$/);
            
            if ((bulletMatch || numberMatch) && currentLine.trim() === currentLine.replace(/\s/g, '')) {
                e.preventDefault();

                const newValue = value.substring(0, lineStart) + value.substring(end);
                textarea.value = newValue;
                textarea.selectionStart = textarea.selectionEnd = lineStart;
            }
        }
    }

    else if (e.key === '-' && isAtLineStart(textarea)) {
        setTimeout(() => {
            const start = textarea.selectionStart;
            const value = textarea.value;
            const lineStart = value.lastIndexOf('\n', start - 1) + 1;
            const currentLine = value.substring(lineStart, start);
            
            if (currentLine === '-') {
                const newValue = value.substring(0, start) + ' ' + value.substring(start);
                textarea.value = newValue;
                textarea.selectionStart = textarea.selectionEnd = start + 1;
            }
        }, 0);
    }

    else if (e.key === '.' && isNumberAtLineStart(textarea)) {
        setTimeout(() => {
            const start = textarea.selectionStart;
            const value = textarea.value;
            const lineStart = value.lastIndexOf('\n', start - 2) + 1;
            const currentLine = value.substring(lineStart, start);
            
            const numberMatch = currentLine.match(/^(\d+)\.$/);
            if (numberMatch) {
                const newValue = value.substring(0, start) + ' ' + value.substring(start);
                textarea.value = newValue;
                textarea.selectionStart = textarea.selectionEnd = start + 1;
            }
        }, 0);
    }
}
function isAtLineStart(textarea) {
    const start = textarea.selectionStart;
    const value = textarea.value;
    return start === 0 || value.substring(start - 1, start) === '\n';
}

function isNumberAtLineStart(textarea) {
    const start = textarea.selectionStart;
    const value = textarea.value;
    
    if (start < 2) return false;
    
    const lineStart = value.lastIndexOf('\n', start - 2) + 1;
    const beforeCursor = value.substring(lineStart, start - 1);
    
    return /^\d+$/.test(beforeCursor);
}

function insertAtCursor(textarea, text) {
    const start = textarea.selectionStart;
    const end = textarea.selectionEnd;
    const value = textarea.value;
    
    textarea.value = value.substring(0, start) + text + value.substring(end);
    textarea.selectionStart = textarea.selectionEnd = start + text.length;
}

function formatBulletPoints(textarea) {

    
}


function formatNoteTextForDisplay(element) {
    const text = element.textContent || element.innerText;
    const lines = text.split('\n');
    let inList = false;
    let listType = ''; 
    
    let formattedHTML = '';
    
    lines.forEach(line => {
        const trimmedLine = line.trim();
        

        if (trimmedLine.match(/^[-•*]\s+/)) {
            const content = trimmedLine.substring(trimmedLine.indexOf(' ') + 1);
            
            if (!inList || listType !== 'ul') {
                if (inList) formattedHTML += `</${listType}>`;
                formattedHTML += '<ul>';
                inList = true;
                listType = 'ul';
            }
            
            formattedHTML += `<li>${escapeHTML(content)}</li>`;
        }

        else if (trimmedLine.match(/^\d+\.\s+/)) {
            const content = trimmedLine.substring(trimmedLine.indexOf(' ') + 1);
            
            if (!inList || listType !== 'ol') {
                if (inList) formattedHTML += `</${listType}>`;
                formattedHTML += '<ol>';
                inList = true;
                listType = 'ol';
            }
            
            formattedHTML += `<li>${escapeHTML(content)}</li>`;
        }

        else {
            if (inList) {
                formattedHTML += `</${listType}>`;
                inList = false;
                listType = '';
            }
            
            if (trimmedLine) {
                formattedHTML += `<div>${escapeHTML(trimmedLine)}</div>`;
            } else {
                formattedHTML += '<br>';
            }
        }
    });
    

    if (inList) {
        formattedHTML += `</${listType}>`;
    }
    
    element.innerHTML = formattedHTML;
}

function escapeHTML(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}


document.addEventListener('DOMContentLoaded', function() {
    initializeBulletPoints();
    

    document.querySelectorAll('.note-text').forEach(element => {
        formatNoteTextForDisplay(element);
    });
});


function initializeDynamicNotes() {
    const observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            mutation.addedNodes.forEach(function(node) {
                if (node.nodeType === 1) { 
                    const noteTexts = node.querySelectorAll ? node.querySelectorAll('.note-text') : [];
                    noteTexts.forEach(element => {
                        formatNoteTextForDisplay(element);
                    });
                }
            });
        });
    });
    
    observer.observe(document.body, {
        childList: true,
        subtree: true
    });
}


initializeDynamicNotes();
</script>
</body>
</html>
<?php

function debugUpload($file_data) {
    error_log("Upload Debug:");
    error_log("File name: " . $file_data['name']);
    error_log("File size: " . $file_data['size']);
    error_log("File error: " . $file_data['error']);
    error_log("File tmp: " . $file_data['tmp_name']);
}
?>