# Tatsächlicher Funktionsumfang und Grenzen

Stand: 09.12.2026. **Die Forderung nach vollständiger Umsetzung aller Demo-Funktionen ist mit dieser Alpha noch nicht vollständig erfüllt.** Das Paket enthält ausführbaren Code, keine bloße Designvorschau.

| Bereich | Implementierter Stand | Prüfung / Grenze |
|---|---|---|
| Demo-8.8-Design | Original-HTML/CSS, Logo, Icons und Bildmaterial | Desktop/Mobil visuell kontrolliert; keine pixelgenaue Prüfung aller Dialoge |
| PHP/MySQL | Authentifizierte API; privater Workspace pro Benutzer in MySQL | Reale MariaDB-Tests; Workspace als JSON, keine vollständig normalisierten neuen Objekttabellen |
| Typen/Bilder/Icons | Original-Builder, eigene Typen, Rasterbild/URL, Symbole, JSON-Vorlagenimport/-export | Servervalidierung; einzelne Bild-Upload-Wege nicht vollständig getestet |
| Metadaten | 15 Feldarten, Optionen, Pflichtfelder, Gruppenbeschriftung, Reihenfolge, Archivierung, Standardfelder ausblenden | Nicht jede Feldart in jeder Importkombination geprüft |
| Archivierte Felder | Werte bleiben erhalten, insbesondere Checkboxen bei Bearbeitung | Browser-Regression bestanden |
| Typmigration | Referenzen geprüft, bisherige Feldwerte erhalten, Archiv vorheriger Typwerte | Keine interaktive Konfliktzuordnung bei inkompatiblen gleichnamigen Feldern |
| Hierarchien/CRUD/Menüs | Anlegen, bearbeiten, verschieben, löschen; Kreis-/Referenzprüfung; Demo-Kontextmenüs | Nicht alle verschachtelten Massenlöschungen geprüft |
| Coverformate | Individuell, Sammlung/Eltern, Medienformat, Typ; auto/fest, contain/cover | Vererbung/Persistenz getestet; nicht alle Verhältnisse einzeln |
| Hero | Zufällige serverseitige Auswahl aus gespeicherten eigenen Objekten | Keine erfundenen Datenbankobjekte |
| Themes/Sprachen | Sechs Themes dauerhaft in MySQL; DE/EN | Alle Themes/Sprachpersistenz getestet; einige neue Fehlermeldungen nur DE |
| Mobil | Originale untere Navigation; korrigierte Sidebar | 390/768/1440 Pixel geprüft; kein echter Gerätetest |
| Benutzer | Echte Passwörter, anlegen/bearbeiten/sperren/löschen; getrennte Bestände | Bestätigte Löschung getestet; Einladungs-E-Mails, Selbstregistrierung und E-Mail-Verifizierung fehlen |
| Rollen/Rechte | Serverprüfung für read/create/edit/delete/loan/scrape/users/settings; Superadmin geschützt | `moderate` ohne eigenen Freigabeworkflow; keine ACL pro einzelner Sammlung |
| TOTP | RFC-kompatibel, ±1 Zeitfenster, Replay-Schutz, acht Einmalcodes, Deaktivierung | Login-/Recovery-Code-Tests; verpflichtende Admin-/Alle-Konten-Richtlinie getestet; kein TOTP-QR-Bild |
| Scraper | Open Library, Google Books, TMDB, Discogs, RAWG; eigene HTTPS-/XPath-Scraper; geschützte Schlüsselverwaltung | Request-/Mapping-Fixtures und SSRF-Grenzen geprüft; keine erfolgreichen Live-Anfragen mit gültigen Drittanbieter-Schlüsseln |
| Barcode-Kamera | Kamera, nativer BarcodeDetector und lokal gebündeltes ZXing; Scan-Warteschlange und Massenimport | Echter Decoder erkannte erzeugten QR-Testcode; keine physische Kamera getestet |
| Favoriten/Wünsche/Ausleihen | Persistenz; aktive Ausleihe schützt vor Löschung; Datum-/Doppelprüfung | Kernabläufe getestet; keine automatischen Erinnerungs-E-Mails |
| Statistik/Suche | Berechnung/Filter über eigenen geladenen DB-Bestand | Keine serverseitige Volltextindexierung/Paginierung |
| CSV/Koillection | CSV/TSV, Feldzuordnung, Preview, eigene Felder, Dubletten, Hierarchie, Export | Echter CSV-Rundlauf; kein nativer Koillection-SQL-/Dateibackup-Importer |
| JSON-/ZIP-Backup | Eigener Workspace sowie vollständiges Systembackup mit allen Konten, Geheimnissen und Beständen | Beide JSON-/ZIP-System-Restores real geprüft; Verbindungsdatei separat sichern; externe Bilddateien bleiben URLs |
| Restore | Workspace- und System-Restore: Validierung, Bestätigung, Transaktion, Sicherheitskopie, Sitzungsinvalidierung | JSON/ZIP real zurückgespielt, wiederhergestellte TOTP-Codes geprüft; keine beliebigen fremden ZIPs/SQL-Dumps |
| Diagnose/Integrität | DB-/Serverprüfungen, SHA256 | Apache/.htaccess/lima-city nach Upload prüfen; Manifest nicht signiert |
| Cron | Optionale temporäre Dateibereinigung und vollständige Systemsicherung per CLI/Cron | Beide Befehle ausgeführt; keine E-Mail-Erinnerungen oder periodischen Scraper |
| Recovery | Standardmäßig aus, zeitlich begrenzter FTP-Schlüssel, Passwort-/TOTP-/Sperr-Reset | Unter simuliertem HTTPS-Kontext ausgeführt; echtes HTTPS-Hosting nicht geprüft |
| Update | Additive Übernahme der bekannten 0.1.3-Struktur; Originaltabellen/Konfiguration erhalten | Reale Migration/Wiederholung; keine Online-Updateverteilung oder Down-Migration |
| Konsolidierung | Backend-Verantwortlichkeiten getrennt; CSS und 13 Frontend-Funktionsdateien extrahiert; alte ungenutzte PHP-Ansicht entfernt | Historische Funktionsüberlagerungen aus der Demo bleiben teilweise bestehen |

## Technische Grenzen

- Synchrone API-Anfragen erhalten die alten Speicherrückgaben der Demo. Bei langsamer Verbindung kann die Oberfläche kurz blockieren. Offline-Schreiben wird nicht als erfolgreich ausgegeben.
- Jede Änderung überträgt den gesamten Workspace: maximal 8 MiB je Benutzer. Keine Last-/Langzeittests für große Sammlungen.
- TOTP-Geheimnisse liegen in der geschützten Datenbank, Recovery-Codes gehasht. Keine zusätzliche Verschlüsselung der TOTP-Spalte mit getrenntem Master-Key.
- Keine öffentlichen Sammlungen, kollaborative Bearbeitung, Medienbibliothek mit serverseitiger Bildablage, Papierkorb oder vollständiger Mandanten-/Freigabeworkflow.
- Passwortwiederherstellung per FTP, nicht per E-Mail. Keine SMTP-/Zustelltests.
- Öffentliches PHP erzwingt `public`-Webroot und HTTPS; lokaler PHP-Entwicklungsserver ist für Tests ausgenommen und darf kein Produktivserver sein.

Die Aussage „alle Funktionen vollständig implementiert und auf lima-city geprüft“ wäre für dieses Paket falsch.

## Ergänzungen 0.2.1

JSON-Scraperimport, Listen-XPath, echter Metadatenvergleich, Objekt-Scraping, 100er-Massenimport mit Kandidatenauswahl und korrigierte Detailansicht sind implementiert und lokal geprüft. Einzelheiten und Grenzen in SCRAPER.md; aktuelle Tests in PRUEFBERICHT.md. Frühere Prüfaussagen in dieser Matrix stammen aus 0.2.0, sofern der aktuelle Prüfbericht keine Wiederholung nennt.
