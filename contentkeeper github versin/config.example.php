<?php
// 📁 CONFIG EXAMPLE - Easy Vault / Content Keeper
// 📋 Kopiere diese Datei zu config.php und passe die Werte an

// 🔒 DATENBANK-KONFIGURATION
define('DB_HOST', 'localhost');              // Datenbank-Host
define('DB_NAME', 'notes_app');              // Datenbank-Name  
define('DB_USER', 'dein_benutzername');      // Datenbank-Benutzer
define('DB_PASS', 'dein_passwort');          // Datenbank-Passwort

// ⚙️ APP-KONFIGURATION
define('APP_NAME', 'Content Keeper');        // Name der App
define('APP_VERSION', '1.0.0');              // Version der App
define('UPLOAD_DIR', 'uploads/');            // Upload-Verzeichnis
define('MAX_FILE_SIZE', 50 * 1024 * 1024);   // Maximale Dateigröße (50MB)

// 🔐 SICHERHEITS-KONFIGURATION  
define('CSRF_TOKEN_LIFETIME', 3600);         // CSRF-Token Gültigkeit (1 Stunde)
define('LOGIN_ATTEMPTS_LIMIT', 5);           // Maximale Login-Versuche
define('LOGIN_TIMEOUT', 900);                // Timeout nach Fehlversuchen (15 Minuten)

// 🌐 HOSTING-KONFIGURATION
define('BASE_URL', 'https://deinedomain.com'); // Basis-URL der App
define('FORCE_HTTPS', true);                  // HTTPS erzwingen

// 📧 E-MAIL-KONFIGURATION (Optional - für zukünftige Features)
define('SMTP_HOST', 'smtp.example.com');     // SMTP Server
define('SMTP_USER', 'email@example.com');    // SMTP Benutzer
define('SMTP_PASS', 'email_passwort');       // SMTP Passwort
define('SMTP_PORT', 587);                    // SMTP Port
define('SMTP_SECURE', 'tls');                // SMTP Sicherheit (tls/ssl)

// 🎨 DESIGN-KONFIGURATION (Optional)
define('THEME_COLOR', '#dc143c');            // Hauptfarbe der App
define('APP_LOGO', 'icons/icon.png');        // App-Logo

// 🚨 FEHLERBERICHTERSTATTUNG
define('DISPLAY_ERRORS', false);             // Fehler anzeigen (false für Produktion)
define('LOG_ERRORS', true);                  // Fehler loggen
define('ERROR_LOG_FILE', 'error.log');       // Error Log Datei

/*
📝 ANLEITUNG:
1. Kopiere diese Datei zu config.php
2. Passe alle Werte mit 'dein_' an deine Umgebung an
3. Stelle sicher, dass config.php in .gitignore ist
4. Die echte config.php wird nicht auf GitHub hochgeladen!

🔒 SICHERHEITSHINWEIS:
- Bewahre die echte config.php sicher auf
- Verwende starke Passwörter
- Ändere die Standard-Ports falls möglich
- Aktualisiere die Konfiguration regelmäßig
*/
?>