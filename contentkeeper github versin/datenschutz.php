<?php
session_start();

// Sicherheits-Header
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: strict-origin-when-cross-origin");
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Datenschutzerklärung - Easy Vault</title>
    <meta name="theme-color" content="#dc143c">
    <link rel="manifest" href="manifest.json">
    <link rel="icon" href="icons/icon.png">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            background: linear-gradient(135deg, #1a1a1a 0%, #2d0a0a 100%);
            min-height: 100vh;
            padding: 20px;
            color: #fff;
            line-height: 1.6;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .back-btn {
            display: inline-block;
            background: #dc143c;
            color: white;
            padding: 12px 24px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            margin-bottom: 30px;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }
        
        .back-btn:hover {
            background: #b01030;
            transform: translateY(-2px);
        }
        
        h1 {
            color: #dc143c;
            font-size: 2.5em;
            margin-bottom: 20px;
        }
        
        h2 {
            color: #dc143c;
            margin: 30px 0 15px 0;
            font-size: 1.5em;
        }
        
        h3 {
            color: #fff;
            margin: 20px 0 10px 0;
            font-size: 1.2em;
        }
        
        .card {
            background: rgba(0, 0, 0, 0.7);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
            border: 1px solid #333;
            margin-bottom: 30px;
        }
        
        p {
            margin-bottom: 15px;
            color: #ccc;
        }
        
        ul, ol {
            margin: 15px 0;
            padding-left: 20px;
            color: #ccc;
        }
        
        li {
            margin-bottom: 8px;
        }
        
        strong {
            color: #fff;
        }
        
        .highlight {
            background: rgba(220, 20, 60, 0.1);
            padding: 20px;
            border-radius: 12px;
            border-left: 4px solid #dc143c;
            margin: 20px 0;
        }
        
        .contact-info {
            background: rgba(220, 20, 60, 0.1);
            padding: 25px;
            border-radius: 12px;
            border: 1px solid #dc143c;
            margin-top: 30px;
        }
        
        .section {
            margin-bottom: 30px;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 20px 15px;
            }
            
            .card {
                padding: 25px;
            }
            
            h1 {
                font-size: 2em;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-btn">← Zurück zur App</a>
        
        <div class="header">
            <h1>📄 Datenschutzerklärung</h1>
            <p>Easy Vault - Deine sichere Notiz-App</p>
        </div>
        
        <div class="card">
            <div class="section">
                <h2>1. Verantwortlicher</h2>
                <p>
                    Verantwortlich für die Datenverarbeitung ist:<br>
                    <strong>Easy Vault</strong><br>
                    Ein privates Hobby-Projekt<br>
                    Kontakt: <a href="mailto:stellarfrog0@gmail.com" style="color: #dc143c;">stellarfrog0@gmail.com</a>
                </p>
            </div>
            
            <div class="section">
                <h2>2. Grundsatz</h2>
                <p>
                    <strong>Datensparsamkeit und Privatsphäre stehen an erster Stelle.</strong><br>
                    Diese App sammelt nur die technisch notwendigsten Daten und gibt keine Daten an Dritte weiter.
                </p>
            </div>
            
            <div class="section">
                <h2>3. Erhobene Daten</h2>
                
                <h3>a) Notizdaten</h3>
                <p>
                    <strong>Was gespeichert wird:</strong>
                </p>
                <ul>
                    <li>Deine Notiz-Texte</li>
                    <li>Hochgeladene Dateien (sicher gespeichert)</li>
                    <li>Von dir vergebene Tags</li>
                    <li>Erstellungszeitpunkt</li>
                    <li>Lesezeichen-Status</li>
                </ul>
                
                <h3>b) Benutzerdaten</h3>
                <p>
                    <strong>Was gespeichert wird:</strong>
                </p>
                <ul>
                    <li>Benutzername</li>
                    <li>E-Mail-Adresse (nur für Login)</li>
                    <li>Verschlüsseltes Passwort (Hash)</li>
                </ul>
                
                <h3>c) Technische Daten</h3>
                <p>
                    <strong>Was gespeichert wird:</strong>
                </p>
                <ul>
                    <li>Login-Sessions</li>
                    <li>Remember-Me-Tokens (optional)</li>
                    <li>Cookie-Zustimmung</li>
                </ul>
            </div>
            
            <div class="section">
                <h2>4. Cookies</h2>
                <p>
                    <strong>Diese App verwendet ausschließlich technisch notwendige Cookies:</strong>
                </p>
                <ul>
                    <li>
                        <strong>Session-Cookie:</strong> Für den Login-Betrieb<br>
                        <em>Name: PHPSESSID • Dauer: Bis zum Schließen des Browsers</em>
                    </li>
                    <li>
                        <strong>Remember-Me-Cookie:</strong> Für automatischen Login (optional)<br>
                        <em>Name: remember_token • Dauer: 30 Tage</em>
                    </li>
                    <li>
                        <strong>Zustimmungs-Cookie:</strong> Damit du nicht immer fragen musst<br>
                        <em>Name: cookies_accepted • Dauer: 1 Jahr</em>
                    </li>
                </ul>
                
                <div class="highlight">
                    <p><strong>⚠️ Wichtig:</strong> Ohne die technisch notwendigen Cookies kann die App nicht funktionieren, da sie für den Login-Betrieb erforderlich sind.</p>
                </div>
            </div>
            
            <div class="section">
                <h2>5. Datenverarbeitung</h2>
                
                <h3>Zweck der Verarbeitung</h3>
                <ul>
                    <li>Bereitstellung der Notiz-Funktionalität</li>
                    <li>Sicherer Login und Authentifizierung</li>
                    <li>Speicherung deiner persönlichen Notizen</li>
                    <li>Organisation durch Tags und Lesezeichen</li>
                </ul>
                
                <h3>Rechtsgrundlage</h3>
                <p>
                    Die Verarbeitung erfolgt auf Grundlage deiner Einwilligung (Art. 6 Abs. 1 lit. a DSGVO) und zur Erfüllung des Vertrags (Art. 6 Abs. 1 lit. b DSGVO).
                </p>
            </div>
            
            <div class="section">
                <h2>6. Datensicherheit</h2>
                <p>
                    <strong>Deine Daten sind sicher:</strong>
                </p>
                <ul>
                    <li>Passwörter werden verschlüsselt (bcrypt)</li>
                    <li>Sichere HTTPS-Verbindung (wenn verfügbar)</li>
                    <li>Regelmäßige Sicherheitsupdates</li>
                    <li>Begrenzter Datenbankzugriff</li>
                    <li>Session-Schutzmechanismen</li>
                    <li>Sichere Dateispeicherung (nicht ausführbar)</li>
                </ul>
            </div>
            
            <div class="section">
                <h2>7. Datenweitergabe</h2>
                <p>
                    <strong>❌ Keine Weitergabe an Dritte!</strong><br>
                    Deine Daten werden nicht verkauft, vermietet oder an Werbenetzwerke weitergegeben.
                </p>
                <p>
                    <strong>Ausnahmen:</strong> Nur bei gesetzlicher Verpflichtung oder zur Abwehr von Missbrauch.
                </p>
            </div>
            
            <div class="section">
                <h2>8. Deine Rechte</h2>
                <p>
                    Du hast folgende Rechte bezüglich deiner personenbezogenen Daten:
                </p>
                <ul>
                    <li><strong>Auskunftsrecht:</strong> Welche Daten wir gespeichert haben</li>
                    <li><strong>Berichtigungsrecht:</strong> Fehlerhafte Daten korrigieren</li>
                    <li><strong>Löschungsrecht:</strong> Daten vollständig löschen</li>
                    <li><strong>Einschränkung:</strong> Verarbeitung einschränken</li>
                    <li><strong>Widerspruchsrecht:</strong> Verarbeitung widersprechen</li>
                    <li><strong>Datenübertragbarkeit:</strong> Daten in maschinenlesbarer Form</li>
                </ul>
                
                <p>
                    <strong>Kontakt für Rechteausübung:</strong><br>
                    <a href="mailto:stellarfrog0@gmail.com" style="color: #dc143c;">stellarfrog0@gmail.com</a>
                </p>
            </div>
            <div class="section">
    <h2>9. Profilverwaltung</h2>
    <p>
        Du hast die Möglichkeit, deine persönlichen Daten jederzeit zu ändern:
    </p>
    <ul>
        <li><strong>Benutzername ändern:</strong> Mit Passwort-Bestätigung</li>
        <li><strong>E-Mail-Adresse ändern:</strong> Mit Passwort-Bestätigung</li>
        <li><strong>Passwort ändern:</strong> Mit aktueller Passwort-Bestätigung</li>
    </ul>
    
    <div class="highlight">
        <p><strong>🔐 Sicherheitshinweis:</strong> Für alle Änderungen an deinem Profil ist die Eingabe deines aktuellen Passworts erforderlich, um die Authentizität der Anfrage zu gewährleisten.</p>
    </div>
    
    <p>
        <strong>Zugriff auf Profil-Einstellungen:</strong><br>
        Über das Dropdown-Menü in der Navigation (X-Symbol) → "Profil bearbeiten"
    </p>
</div>
            <div class="section">
                <h2>10. Kontolöschung</h2>
                <p>
                    <strong>Selbstständige Kontolöschung:</strong><br>
                    Du kannst dein Konto jederzeit selbstständig über die App löschen:
                </p>
                <ol>
                    <li>Melde dich in der App an</li>
                    <li>Klicke auf das "X"-Symbol in der Navigation</li>
                    <li>Wähle "Konto löschen" aus dem Dropdown-Menü</li>
                    <li>Bestätige die Löschung in den beiden Sicherheitsabfragen</li>
                </ol>

                <div class="highlight">
                    <p><strong>⚠️ Wichtig:</strong> Die Kontolöschung ist <strong>endgültig und unwiderruflich</strong>. 
                    Alle deine Notizen, hochgeladenen Dateien und persönlichen Daten werden sofort und vollständig gelöscht.</p>
                </div>

                <p>
                    <strong>Alternativer Weg:</strong><br>
                    Du kannst dein Konto auch per E-Mail an 
                    <a href="mailto:stellarfrog0@gmail.com" style="color: #dc143c;">stellarfrog0@gmail.com</a> 
                    zur Löschung beantragen.
                </p>
            </div>
            
            <div class="section">
                <h2>11. Hosting</h2>
                <p>
                    <strong>InfinityFree Hosting:</strong><br>
                    Die App wird auf Servern von InfinityFree gehostet. Die Daten werden in Deutschland/Europa gespeichert.
                </p>
                
                <p>
                    <strong>InfinityFree Datenschutz:</strong><br>
                    <a href="https://infinityfree.net/terms/" target="_blank" style="color: #dc143c;">InfinityFree Terms of Service</a>
                </p>
            </div>
            
            <div class="section">
                <h2>12. Änderungen dieser Erklärung</h2>
                <p>
                    Wir behalten uns vor, diese Datenschutzerklärung anzupassen, um sie an geänderte rechtliche Anforderungen oder bei Änderungen des Dienstes anzupassen.
                </p>
                <p>
                    <strong>Aktuelle Version:</strong> 1.0<br>
                    <strong>Stand:</strong> <?php echo date('d.m.Y'); ?>
                </p>
            </div>
            
            <div class="contact-info">
                <h2>📧 Kontakt & Fragen</h2>
                <p>
                    Bei Fragen zum Datenschutz oder zur Datenverarbeitung:<br>
                    <strong>E-Mail:</strong> <a href="mailto:stellarfrog0@gmail.com" style="color: #dc143c;">stellarfrog0@gmail.com</a>
                </p>
                <p>
                    <strong>Antwortzeit:</strong> Innerhalb von 2-3 Werktagen
                </p>
            </div>
        </div>
        
        <div style="text-align: center; margin-top: 30px; color: #666;">
            <p>Easy Vault - Ein sicheres Hobby-Projekt • Made with ❤️</p>
        </div>
    </div>
</body>
</html>