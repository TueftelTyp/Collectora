# Collectora Alpha 0.2.1

Eine selbst gehostete PHP/MySQL-Anwendung mit der übernommenen Collectora-Oberfläche aus Demo 8.8. Diese Ausgabe ist eine **Alpha-Testversion mit dokumentierten Einschränkungen**, keine Behauptung vollständiger Demo-Parität. Der tatsächliche Stand steht in [FUNKTIONSMATRIX.md](FUNKTIONSMATRIX.md).

## Voraussetzungen

- PHP 8.3, PDO MySQL, JSON, mbstring und Sessions; MySQL/MariaDB mit InnoDB und utf8mb4.
- HTTPS; Domain/Unterdomain zeigt ausschließlich auf `public/`.
- cURL für Live-Scraper, DOM/XML für eigene XPath-Scraper; ZIP-Erweiterung für ZIP-Backup/Restore. JSON funktioniert ohne ZIP.
- Schreibrechte für `app/config/` und `app/storage/`, jedoch kein öffentlicher Zugriff auf diese Ordner.
- Keine Laufzeitabhängigkeit von Docker, Node, Composer oder Cron. Node/Playwright werden nur für lokale Browserprüfungen verwendet.

Lokal geprüft: PHP 8.3.37 und MariaDB 11.4.5 unter Windows. Apache-Zugriffsschutz und lima-city selbst müssen nach Upload nochmals geprüft werden. Die erfolgreichen 24/24 und 23/23 Tests der alten 0.1.3 sind getrennte, vom Nutzer berichtete Ergebnisse und keine Prüfung dieser Version.

## Neuinstallation auf lima-city

1. ZIP lokal entpacken. Eine eigene Test-Subdomain und eine leere Testdatenbank verwenden.
2. Den Inhalt von `Collectora-alpha-0.2.1/` vollständig hochladen, einschließlich `.htaccess`. `app/` und `public/` müssen nebeneinander liegen.
3. Domain-Zielverzeichnis auf `Collectora-alpha-0.2.1/public/` einstellen. HTTPS aktivieren, PHP 8.3 auswählen.
4. In der bereits enthaltenen Datei `app/config/setup-key.php` zwischen den leeren Anführungszeichen einen neuen zufälligen Schlüssel eintragen: 24–128 Zeichen aus Buchstaben, Zahlen, `_` und `-`. Ein Passwortmanager kann ihn erzeugen. Keine früher offengelegten Schlüssel wiederverwenden. Der übrige Dateiinhalt bleibt erhalten:

   ```php
   <?php
   declare(strict_types=1);
   return '';
   ```

5. Domain über HTTPS öffnen. Schlüssel, Datenbankserver, Port (normalerweise 3306), Datenbankname, Datenbankbenutzer, Datenbankpasswort und Administratorzugang eingeben. Administratorpasswort: 12–72 Bytes.
6. Nach erfolgreicher Installation erscheint die Anmeldung. Konfiguration wird atomar geschrieben, Setup-Key entfernt. Der Schlüssel wird ausschließlich als Literal gelesen, nie als PHP ausgeführt oder im HTML ausgegeben.
7. Anmelden. Fünf Standard-Sammlungstypen stehen bereit; es werden keine Beispielobjekte oder falschen Benutzer angelegt.
8. Unter Administration → Einstellungen & System Datenbankdiagnose und SHA256-Prüfung herunterladen. `/app/config/config.php` und `/app/bootstrap.php` müssen 403 oder 404 liefern.

Benötigte Rechte ausschließlich für die betreffende Datenbank: SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES und DROP. DROP wird für temporäre Diagnosetabellen und die Bereinigung einer fehlgeschlagenen Erstinstallation verwendet. Keine globalen Administratorrechte erforderlich.

## Bedienung

- Sammlungen hierarchisch anlegen; Drei-Punkte-Menüs für Bearbeiten, Unterordner, Typwechsel, Coverdarstellung und Löschen.
- Unter Administration → Sammlungstypen eigene Typen, Bilder, Icons und Metadatenfelder erstellen. Benutzte Felder archivieren. Der Server verhindert destruktive Feldtypänderungen. Standardfelder können ausgeblendet werden. Vorlagen lassen sich als JSON exportieren/importieren.
- Objekte manuell oder mit Metadatensuche erfassen. Open Library, Google Books, TMDB, Discogs und RAWG sind angebunden. TMDB/Discogs/RAWG benötigen eigene API-Schlüssel unter Scraper Studio. Eigene HTTPS-/XPath-Scraper lassen sich dort konfigurieren. Ein Massenimport bietet bis zu 100 eindeutige Suchvorgänge mit Trefferprüfung an; erst ausgewählte Treffer werden gespeichert. Die Barcode-Bibliothek ist lokal enthalten.
- Der Hero wird beim Seitenaufruf serverseitig zufällig aus den eigenen gespeicherten Objekten gewählt. Favoriten, Wunschlisten, Ausleihen, Suche und Statistik verwenden den gespeicherten Bestand.
- Themes und Sprache werden je Benutzer in MySQL gespeichert. Alle sechs Demo-Themes stehen zur Verfügung.
- Benutzer erhalten getrennte Bestände. Superadmin verwaltet Rollen. Rechte werden bei API-Zugriffen serverseitig geprüft. Konten können gesperrt oder nach Passwort- und E-Mail-Bestätigung samt ihren Daten gelöscht werden. Superadmin und das eigene Konto sind vor dieser Löschung geschützt.
- Unter Konto & Sicherheit TOTP aktivieren. Den Schlüssel im Authenticator als zeitbasiert, SHA1, sechs Stellen, 30 Sekunden eintragen oder den `otpauth`-Link nutzen. Acht einmalige Recovery-Codes sofort separat sichern. Kein QR-Bildgenerator für den TOTP-Schlüssel enthalten. Superadmin kann TOTP für Administratoren oder alle Konten verpflichtend machen. Bis zur Einrichtung werden deren private Daten nicht ausgeliefert.

## Import und Sicherung

CSV/TSV bietet Feldzuordnung, Zeichencodierung, Dublettenoptionen, Vorschau, Hierarchien und eigene Metadaten. Koillection wird über dessen CSV-Export unterstützt; kein direkter Import beliebiger SQL-Dumps. Erst die bestätigte Vorschau wird an PHP übergeben und erneut validiert.

JSON-/ZIP-Backups sichern den Sammlungsbestand des aktuellen Kontos einschließlich Typen und eingebetteter Rasterbilder. Externe Bilder werden als URLs gesichert, nicht heruntergeladen. Passwörter, Konten, TOTP-Geheimnisse, Serverkonfiguration und Bestände anderer Benutzer sind nicht enthalten. Zusätzlich steht für Superadmin ein vollständiges JSON-/ZIP-Systembackup zur Verfügung: alle Benutzer, Passwort-Hashes, TOTP-Geheimnisse, API-Schlüssel, Workspaces, Rollen, Ereignisse und alte Migrationstabellen. Dafür ist das aktuelle Passwort erneut einzugeben. Die vertrauliche Sicherung privat aufbewahren. `app/config/config.php` zusätzlich separat sichern; Verbindungsdaten werden absichtlich nicht exportiert oder beim Restore überschrieben.

Restore prüft Struktur, Referenzen, Rechte und bei ZIP die SHA256-Prüfsumme, zeigt Mengen an und benötigt Bestätigung. Er ersetzt den eigenen Bestand atomar; Konten bleiben unverändert. Der vorherige Workspace wird in derselben Transaktion als `before_restore`-Ereignis erhalten. Eine UI zum Zurückholen dieses internen Snapshots fehlt; ein Administrator kann ihn aus der Datenbank exportieren. Das ersetzt keine externen Backups.

Der vollständige System-Restore prüft alle Tabellen und Beziehungen, zeigt die enthaltenen Administratoren an und verlangt zusätzlich die Eingabe RESTORE. Er legt vorher eine private JSON-Sicherheitskopie unter `app/storage/system-before-restore-*.json` ab, ersetzt die Daten in einer Transaktion und macht sämtliche vorhandenen Sitzungen ungültig. Danach gelten die Passwörter und TOTP-Codes des Backups. Systembackups sind auf 24 MiB begrenzt; für größere Datenbanken den Hosting-Datenbankexport verwenden. Für größere Uploads müssen PHP `post_max_size` und `memory_limit` ausreichend eingestellt sein, beispielsweise 36M und 256M.

Alpha-Grenzen: höchstens 8 MiB serialisierte Sammlungsdaten pro Benutzer, 20.000 Einträge pro Entitätenliste, Backup-Upload höchstens 10 MB. Die komplette Sammlung wird pro Änderung als validierter JSON-Datensatz in einer MySQL-Transaktion gespeichert. Konkurrierende Änderungen werden abgewiesen; die Oberfläche bietet dann einen Download der ungespeicherten Fassung. Keine Freigabe für sehr große Bestände oder viele gleichzeitige Bearbeiter.

## Wiederherstellung und Wartung

FTP-Recovery ist in [UPDATE.md](UPDATE.md) beschrieben. Ohne manuell angelegte Schlüsseldatei ist `recover.php` nicht erreichbar. Es gibt keinen öffentlichen Passwort-Reset ohne Freischaltung.

Optional: `php /absoluter/pfad/collectora/cron.php` bereinigt alte `ct-tmp-*`-Dateien. Derselbe Vorgang ist in der Administration verfügbar. Mit `php /absoluter/pfad/collectora/cron.php backup` wird eine vollständige private Systemsicherung unter `app/storage/ct-auto-backup-*.json` erzeugt. Diesen Befehl kann ein optionaler Hosting-Cronjob aufrufen. Backups werden nicht automatisch gelöscht; Retention und Speicherplatz werden durch den Betreiber verwaltet. Automatische E-Mail-Erinnerungen sind nicht enthalten. Kein Pflicht-Cron.

Prüfsummen vergleichen ausgelieferte Programmdateien. Veränderliche Konfiguration, Setup-Key, Datenbank und Speicherverzeichnis sind ausgenommen. Das Manifest ist nicht digital signiert; es erkennt Übertragungsfehler und Abweichungen, ist aber keine Herausgeber-Signatur.

## Aufbau

`app/domain/`: Migration, TOTP, API, Validierung, Scraper und vollständiges Systembackup. `app/Views/application.html`: kompakte HTML-Hülle. `public/assets/css/application.css` und 13 Funktionsdateien unter `public/assets/js/ui/` enthalten das ausgelagerte Demo-Frontend. `public/assets/js/server.js` enthält die Backend-Anbindung. Die Ausführungsreihenfolge bleibt erhalten; historische Funktionsüberlagerungen sind noch nicht vollständig entfernt.

Die 0.1.3-Tabellen bleiben als Migrationsquelle unverändert. Danach ist `ct_workspaces` die maßgebliche Datenquelle. Neue Änderungen werden nicht zurück in die alten Tabellen gespiegelt. Ein Rückweg auf 0.1.3 allein durch Austausch der PHP-Dateien ist deshalb nicht verlustfrei.

## Scraper-Update 0.2.1

JSON-Import und Bedienung: [SCRAPER.md](SCRAPER.md). `public/assets/js/scraper-workflow.js` implementiert den Live-Metadatenvergleich, den Import und das Aktionsmenü. Die SQL-Schemaversion bleibt 0.2.0.
