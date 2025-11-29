<?php

session_start();

// Sicherheits-Header
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");


define('DB_HOST', 'localhost');                    // ✅ PLATZHALTER
define('DB_NAME', 'notes_app');                    // ✅ PLATZHALTER
define('DB_USER', 'dein_benutzername');            // ✅ PLATZHALTER  
define('DB_PASS', 'dein_passwort');                // ✅ PLATZHALTER

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    http_response_code(500);
    die("Systemfehler");
}

// Prüfe ob User eingeloggt ist
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    die("Zugriff verweigert");
}

// Datei-ID validieren
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    die("Ungültige Datei-ID");
}

$file_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

// 🔒 Prüfe ob User Berechtigung für diese Datei hat
$stmt = $pdo->prepare("SELECT file_path, file_name, file_type FROM notes WHERE id = ? AND user_id = ?");
$stmt->execute([$file_id, $user_id]);
$file = $stmt->fetch();

if (!$file || !file_exists($file['file_path'])) {
    http_response_code(404);
    die("Datei nicht gefunden");
}

// 🔒 SICHERER DOWNLOAD - Keine Ausführung möglich
$safe_filename = basename($file['file_name']);

// Force Download - Erzwinge Download-Dialog im Browser
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $safe_filename . '"');
header('Content-Length: ' . filesize($file['file_path']));
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');
header('X-Content-Type-Options: nosniff');

// Datei ausgeben
readfile($file['file_path']);
exit;
?>