# Prüfbericht — Collectora Alpha 0.2.0

Datum: 08.12.2026. Umgebung: Windows, PHP 8.3.37, PDO MySQL, MariaDB 11.4.5, Chromium über Microsoft Edge/Playwright. Verwendet wurden ausschließlich neu angelegte lokale Testdatenbanken. Produktive Datenbanken und Zugangsdaten wurden nicht angefasst.

## Geprüfte Ausgangsdateien

- `demo-v8.8.html`: 484643 Bytes. SHA256: `2c3bceaeb862803f20ce10633e0ebacc25a93a3c901cdae1dcd0d98b3d87ed52`.
- `collectora-alpha-0.1.3.zip`: 34920 Bytes. SHA256: `054aa8470f3dca19d4118dff05405ca030eb826d8151ed0941af782c8d768180`.
- Das lokale `Collectora/code/` meldete ebenfalls Version 0.1.3. Eine separate begonnene 0.2.0 wurde in den geprüften lokalen Projekt-/Download-Verzeichnissen nicht gefunden. Es wurde deshalb auf dem tatsächlichen 0.1.3-Paket und der tatsächlichen Demo 8.8 aufgebaut.
- Der referenzierte Chat wurde gelesen. Die früher dort erwähnten Tests werden nicht als neue Ergebnisse gezählt.

## Reale lokale Prüfungen

| Prüfgruppe | Ergebnis | Belege |
|---|---:|---|
| PHP-Syntax | Alle ausgelieferten PHP-Dateien bestanden | reports/php-lint.txt |
| JavaScript-Syntax | server.js bestanden; integrierte Demo im Browser ausgeführt | Browserberichte |
| Browser-/API-Grundregression | 49 bestanden | reports/browser-results.json |
| Erweiterte Browserabläufe | 18 bestanden | reports/deep-results.json |
| Typvorlagen, Standardfelder, Typmigration, Hero | 7 bestanden | reports/extra-results.json |
| Neuinstallation und Zugriffsschutz | 10 bestanden | reports/install-results.json |
| Systembackup, Provider-Schlüssel und Sitzungsinvalidierung | 19 bestanden | reports/system-results.json |
| Lokaler Barcode-Decoder und Massenimport | 7 bestanden | reports/camera-bulk-results.json |
| Verpflichtendes TOTP und Benutzerlöschung | 9 bestanden | reports/policy-results.json |
| Provider-/XPath-/SSRF-Fixtures | 13 bestanden | tests/providers.php; reports/providers.txt |
| Migration/Schlüssel/TOTP-Referenztests | 8 bestanden | reports/unit-results.json |
| Ausgelieferte CLI-Validierungstests | 16 bestanden | tests/unit.php; reports/validation.txt |
| Datenbank-/Systemdiagnose | 29 bestanden | reports/diagnostics.json |
| Dateiintegrität | Keine Abweichungen nach Neugenerierung des Manifests | reports/integrity.json |
| FTP-Recovery-Codepfad | Passwort gesetzt, TOTP gelöscht, Schlüssel verbraucht | Simulierter HTTPS-Serverkontext in PHP; kein echter TLS-Servertest |
| Optionale Cron-Skripte | Bereinigung ohne Löschfehler und vollständiges Systembackup ausgeführt | reports/cron.json; reports/cron-backup.json |
| ZIP | Einträge und SHA256-Inhalte nach Erstellung überprüft | collectora-alpha-0.2.0-package-verification.txt neben dem Download |

Die Zähler sind getrennte Prüfgruppen; sie sind keine Aussage vollständiger Testabdeckung. Einige Gruppen prüfen verwandte Sachverhalte auf unterschiedlichen Ebenen.

## Ausgeführte Abläufe

Eine originale 0.1.3-Struktur wurde mit einem Benutzer, Eltern-/Untersammlung und einem Objekt einschließlich Umlauten/Emoji befüllt. Der erste Aufruf der neuen Anwendung migrierte diese Daten. Konfigurations-Hash und Originaltabellen wurden danach verglichen. Eine erneute Migration änderte den Workspace nicht.

Die Browserprüfung erfasste Navigation, Objektanlage und erneutes Laden aus MySQL, alle sechs Themes, DE/EN-Persistenz, Favoriten, Ausleihe/Rückgabe, serverseitig abgewiesene Hierarchiekreise, fehlende Referenzen, doppelte IDs, Script-Bildadressen, veraltete Revisionen, CSRF sowie einen echten Nur-Lesen-Benutzer mit isoliertem Bestand.

CSV wurde mit Feldzuordnung und Vorschau übernommen. JSON und ZIP wurden tatsächlich exportiert, geprüft und zurückgespielt. Ein archiviertes Checkbox-Feld blieb nach realer Formularbearbeitung erhalten. Coververerbung, Typvorlagenimport, Ausblendung von Standardfeldern und ein Typwechsel mit Archivierung vorheriger Werte wurden geprüft.

TOTP wurde aktiviert, ein unmittelbar wiederverwendeter Code beim Login abgewiesen, ein Recovery-Code einmal erfolgreich verwendet, seine Wiederverwendung abgewiesen und TOTP anschließend authentifiziert deaktiviert. Zusätzlich wurde der RFC-6238-SHA1-Testvektor bei Sekunde 59 geprüft.

Die Neuinstallation verwendete eine separate leere Datenbank. Falscher Setup-Key wurde abgewiesen, der richtige Schlüssel nicht im HTML ausgegeben und nach Erfolg gelöscht. Die Anwendung startete mit Standardtypen und leerem Bestand. Anonyme API-Zugriffe und der private `/app/`-Pfad wurden abgewiesen.

## Gefundene und behobene Probleme

- Archivierte Checkboxen wurden vom Demo-Stash auf false gesetzt: behoben und erneut getestet.
- Mobile Sidebar konnte durch spätere Demo-CSS-Regeln dauerhaft überlagern: korrigiert, Öffnen/Schließen sowie Screenshots geprüft.
- Wiederholter lokaler Build ergänzte TOTP-Felder mehrfach: Build liest jetzt immer die Originalvorlage; erneuter vollständiger Lauf bestanden.
- Der erste Integritätslauf nutzte noch das alte 0.1.3-Manifest und meldete erwartete Abweichungen. Das finale Manifest wurde neu erzeugt und erneut geprüft.
- Demo-Beispielimporte und simulierte Kontofunktionen wurden aus den erreichbaren Serverabläufen entfernt/ersetzt. „Zuletzt hinzugefügt“ orientiert sich am gespeicherten Bestand statt bevorzugt an Beispielnamen.

## Nicht erfolgreich oder nicht geprüft

- Öffentliche Testsuche bei Open Library und Google Books: beide Aufrufe meldeten „Provider nicht erreichbar“, auch beim erneut erlaubten Netzwerkversuch. Ein direkter Verbindungsversuch lieferte cURL-Fehler 7. Ursache nicht abschließend geklärt; keine erfolgreiche Live-Scraper-Integration behauptet. Auf dem Zielhosting prüfen.
- Keine physische Kamera; der lokal gebündelte ZXing-Decoder wurde mit einem erzeugten QR-Code tatsächlich ausgeführt. Kein echter mobiler Browser, kein lima-city-Upload, keine Apache-`.htaccess`-Auswertung durch den lokalen PHP-Testserver.
- Kein eigener MySQL-8-Server; MySQL-kompatible SQL-Abläufe wurden auf MariaDB geprüft.
- Kein vollständiger Penetrationstest, keine Last-/Langzeitprüfung, keine Abdeckung aller Feldarten, Importvarianten, hierarchischen Massenaktionen und fehlerhaften Archive.
- Nicht implementierte Funktionen sind vollständig nach bestem Wissen in FUNKTIONSMATRIX.md ausgewiesen. E-Mail-/Registrierungsabläufe und vollständige Entfernung historischer Frontend-Funktionsüberlagerungen bleiben offen. Die inzwischen implementierten TMDB-/Discogs-/RAWG-/XPath-Anbindungen wurden mit Fixtures geprüft; gültige externe API-Schlüssel standen für Live-Tests nicht zur Verfügung.

## Freigabe

**Alpha für eine gesicherte Testinstallation. Keine Behauptung vollständiger Demo-Parität oder uneingeschränkter Produktionsreife.** Die fehlenden Hosting-/Kameratests verhindern die Ausgabe dieses tatsächlichen Quellpakets nicht.
