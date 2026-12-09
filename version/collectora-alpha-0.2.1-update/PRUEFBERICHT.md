# Prüfbericht — Alpha 0.2.1

Datum: 09.12.2026. Lokal: PHP 8.3.37, MariaDB 11.4.5, Microsoft Edge mit Playwright. Isolierte lokale Testdatenbank; keine produktive Konfiguration oder Datenbank verändert.

## Tatsächlich erneut ausgeführt

- 96 erfolgreiche Browser-/API-Prüfungen: 49 allgemeine Prüfungen, 18 Regressionen, 20 neue Workflow-Prüfungen und 9 zusätzliche Import-/Sicherheits-/Abbruchprüfungen. Rohprotokolle unter reports/.
- 16 PHP-Validierungs-/TOTP-Prüfungen, 13 Provider-Fixtures und 11 neue JSON-/XPath-Importprüfungen.
- PHP-Syntaxprüfung sämtlicher PHP-Dateien sowie JavaScript-Syntaxprüfung der ausgelieferten Skripte.
- Echte Migration einer lokalen 0.1.3-Testdatenbank, Speichern und Neuladen über PHP/MySQL, Rollen/CSRF, Themes, CSV, archivierte Felder, JSON-/ZIP-Restore und TOTP erneut geprüft.
- Neue Scraperdefinition aus einer Datei über die Oberfläche importiert und in MySQL gespeichert. Metadatenvergleich, selektive Übernahme und Massenimport über die Oberfläche geprüft; die externen Providerantworten dabei simuliert. XPath-Auswertung gegen lokale HTML-Fixtures ausgeführt.
- Desktop- und Mobilansicht als Screenshots geprüft. Ein zunächst nicht bedienbarer Fehlerbanner über einem Dialog wurde repariert und erneut getestet. Testselektoren an zusätzliche Quellen-Schaltflächen angepasst; endgültige Läufe erfolgreich.

## Nicht als Live-Erfolg behauptet

Keine erfolgreiche Live-Abfrage gegen TMDb oder andere externe Provider in dieser Prüfrunde; keine Garantie für aktuelle HTML-Selektoren, Anti-Bot-Schutz, Kontingente oder Bildverfügbarkeit. Kamera-Hardware und lima-city selbst in dieser Runde nicht geprüft. Nicht sämtliche 0.2.0-Systembackup-/Recovery-/Neuinstallationsprüfungen wiederholt; der historische Bericht liegt separat unter reports/PRUEFBERICHT-0.2.0-historisch.md. Dessen Ergebnisse sind keine neuen 0.2.1-Testresultate.

Aktuelle Diagnose/Integrität: siehe reports/diagnostics.json und reports/integrity.json. ZIP-Einträge und SHA256-Manifest werden beim Packen vollständig gegengeprüft; das externe Paketprüfprotokoll gehört zum Download.

## Verbleibende Grenzen

Siehe SCRAPER.md und FUNKTIONSMATRIX.md: keine beliebigen Koillection-Regex-Muster oder frei zuordenbaren unbekannten Scraperfelder, keine automatische Massenaktualisierung bestehender Objekte, keine Ausführung von Webseiten-JavaScript. Dies bleibt eine Alpha-Testversion.
