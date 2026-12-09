COLLECTORA Alpha 0.1.3 - Installationsanleitung

Voraussetzungen: PHP 8.2+, PDO MySQL, MySQL/MariaDB, HTTPS,
Apache mit wirksamer .htaccess. Keine weiteren Serverdienste nötig.

1. ZIP lokal entpacken, alle Dateien inklusive .htaccess per FTP/SFTP
   in ein eigenes Projektverzeichnis laden. Die Domain muss auf dessen
   Unterordner public zeigen, nicht auf das Projektverzeichnis. PHP muss
   dort ausgeführt werden. app liegt ausserhalb des Webroots.
2. Eine eigene, leere Datenbank im Hosting-Panel anlegen. Host, Port,
   Datenbankname, Benutzer und Passwort notieren.
3. Datenbankrechte: SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER,
   INDEX, DROP, REFERENCES auf diese Datenbank. Keine globalen Rechte.
   DROP ist auch für das Aufräumen nach fehlgeschlagenem Setup vorgesehen.
4. Über FTP in app/config eine Datei setup-key.php erstellen:
   <?php return 'HIER_EIGENEN_ZUFAELLIGEN_SCHLUESSEL_EINTRAGEN';
   Den Text durch einen privaten zufälligen Schlüssel (mind. 24 Zeichen,
   möglichst 32 alphanumerische Zeichen) ersetzen. Nicht veröffentlichen.
   Der Installer verlangt diesen Schlüssel und entfernt die Datei nach Erfolg.
5. Vor der Installation im Browser über HTTPS /schema.php, /diagnostics.php und
   /setup-key.php aufrufen. Alle müssen HTTP 403 oder 404 liefern.
   Andernfalls NICHT installieren: Zugriffsschutz des Hostings prüfen.
6. Zusätzlich /app/config/setup-key.php und /app/bootstrap.php aufrufen;
   beide müssen 403 oder 404 liefern. app/config muss für PHP beschreibbar sein. Keine
   pauschalen 777-Rechte vergeben. HTTPS-URL/index.php öffnen und das
   Formular ausfüllen. Administrator-Passwort: 12 bis 72 Bytes.
7. Nach Erfolg anmelden. /config.php muss ebenfalls 403 oder 404 liefern.
   Die Konfiguration enthält Datenbankzugangsdaten; niemals weitergeben.
8. Vor Updates immer Datenbank und Dateien sichern.

Umfang: Installer, ein Administratorkonto, Login/Logout, einfache
Sammlungen/Untersammlungen, Objekte anlegen und löschen, HTTPS-Bildlinks,
zufälliges Titelbild aus Datenbank, automatische Coverproportionen.
Die Oberfläche orientiert sich an der Demo, ist aber noch keine 1:1-Portierung.
Nicht enthalten: Bearbeiten/Löschen von Sammlungen, Benutzerverwaltung,
TOTP, Scraper, Import/Export, Ausleihen, Themes, dynamische Metadaten.
Nur Testinstallation mit Beispieldaten, keine produktiven Daten.

Tests: PHP-Syntaxprüfung bestanden; HTTP-Installer und CSRF-Ablehnung
lokal geprüft. Keine MySQL-Integrationstests: PDO-MySQL fehlt lokal.
Apache-Zugriffsschutz und HTTPS müssen auf dem Webspace geprüft werden.
Der Installer verweigert den Betrieb, falls DOCUMENT_ROOT nicht public ist.
Bei Hosting-Alias oder abweichender Serverkonfiguration nicht umgehen,
sondern die Domain-Zuordnung korrigieren.
Frische Testinstallation empfohlen. Fuer bestehende 0.1.2 siehe UPDATE.md.

SYSTEMDIAGNOSE (0.1.3)
Nach Installation und Anmeldung im Menue Systemdiagnose waehlen.
Nur auf der separaten Testdatenbank ausfuehren. Auf Tests starten klicken.
Der Browser laedt collectora-diagnose.json herunter. Bericht hier im Chat
hochladen. Er enthaelt PHP-Version, Teststatus und SQLSTATE-Codes, keine
Passwoerter, Hostnamen, Datenbanknamen oder Sammlungsinhalte.
Die Diagnose prueft das vorhandene Schema und fuehrt CRUD, Fremdschluessel,
UTF-8, Parameterbindung, Transaktionen und DDL in zufaellig benannten
ct_diag_*-Testtabellen aus. Diese werden im finally-Block entfernt. Bei
Verbindungsabbruch oder fehlenden DROP-Rechten koennen Testtabellen
zurueckbleiben; nur eindeutig zugehoerige ct_diag_*-Tabellen entfernen.
Optionale Erweiterungen ZIP, mbstring und curl werden nur gemeldet.
Dies ist kein vollstaendiger Anwendungs- oder Sicherheitstest.

NEU 0.1.3
VERSION und SHA256SUMS.txt im Projektstamm belassen. Integritaetspruefung
in Systemdiagnose prueft ausgelieferte Dateien, nicht fremde Zusatzdateien.
Pruefsummen sind nicht signiert. Vor Installation kann lokal im Projektstamm
sha256sum -c SHA256SUMS.txt ausgefuehrt werden.
Cron optional: php /absoluter/pfad/cron.php (CLI). Entfernt nur regulaere
ct-tmp-* Dateien in app/storage, aelter als 24 Stunden. Alternativ manuell
in Systemdiagnose. Keine automatische Metadatenpflege oder Backups.
Notfall: per FTP app/config/recovery-key.php anlegen, PHP-Datei mit return
und einem zufaelligen geheimen String von mindestens 32 Zeichen, analog
setup-key.php. HTTPS /recover.php aufrufen, Schluessel, Konto-E-Mail und
neues Passwort eingeben. Bei Erfolg wird Schluesseldatei entfernt und alte
Sitzungen werden beim naechsten Zugriff ungueltig. Nach jedem Versuch die
Schluesseldatei per FTP entfernen, falls sie noch existiert. Kein TOTP-Reset
oder Backup-Restore in dieser Version. /recover.php muss ohne Freischaltung
404 liefern. LICENSE dokumentiert den noch offenen Lizenzstatus.
