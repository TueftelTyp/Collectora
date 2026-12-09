# Alpha 0.2.1 — 09.12.2026

- Koillection-/Collectora-Scraper aus JSON mit serverseitiger Prüfung, Vorschau und explizitem Speichern. URL-Scraper benötigen keine erfundene Such-URL.
- Alle XPath-Textknoten, Listen dedupliziert; Felder Laufzeit, Bewertung, Schauspieler, Originaltitel und Tagline ergänzt.
- Metadaten direkt am Objekt abrufen und feldweise mit bestehenden Daten vergleichen. Persönliche Angaben bleiben erhalten; geschützte Objekte ohne vorausgewählte Änderungen.
- Massenimport: 100 eindeutige Suchangaben, alle angebotenen Treffer auswählbar, kein automatisches Bestätigen mehrdeutiger Treffer, Fortschritt, aktiver Abbruch, Auswahl bleibt bei Neuzeichnen erhalten.
- Fünf Verwaltungsaktionen im Drei-Punkt-Menü; Verleihen/Rückgabe ausschließlich im Ausleih-Reiter.
- Fehler oben neben der Navigation, auch über Dialogen bedienbar; Quellen und Bildlinks als kurze Schaltflächen.
- Zustand übersetzt; gespeichertes Hintergrundbild in der Detailansicht; Hintergrundbild zusammen mit Cover bearbeitbar.
- Archivierte Felder auch in der Detailansicht ausgeblendet. Versionskennungen für Browsercache.

# Änderungen

## Alpha 0.2.0 — 08.12.2026

Zusätzliche Fertigstellung nach dem ersten lokalen Paket:

- Vollständige JSON-/ZIP-Systembackups und System-Restore einschließlich Konten, TOTP, API-Schlüsseln und aller Workspaces; Sicherheitskopie und globale Sitzungsinvalidierung.
- TMDB, Discogs, RAWG und konfigurierbare HTTPS-/XPath-Scraper; API-Schlüsselverwaltung ohne Rückgabe gespeicherter Schlüssel.
- Lokal ausgelieferter ZXing-Decoder; kontrollierter Massenimport und Scan-Warteschlange.
- Verpflichtende TOTP-Richtlinien und bestätigte Benutzerlöschung.
- Optionaler Cron-Befehl für vollständige Systemsicherungen.
- CSS und 13 UI-Funktionsdateien ausgelagert, alte ungenutzte PHP-Dashboard-Ansicht entfernt; Regression erneut geprüft.

- Originaldesign/Bildmaterial aus Demo 8.8 übernommen; mobile Seitenleistenüberlagerung behoben.
- PHP-API mit transaktionaler MySQL-Speicherung, Revisionen gegen Überschreiben und getrennten Beständen je Konto.
- Dynamische Typen/Felder, Archivierung, Standardfeld-Ausblendung, Vorlagenimport, Hierarchien, Coververerbung, Favoriten, Wunschlisten, Ausleihen, Statistik und Suche an persistente Speicherung angeschlossen.
- Servervalidierung: IDs, Referenzen, Hierarchiekreise, Ausleihen, Felddefinitionen/-werte, Bildadressen und Rechte.
- Archivierte Checkboxen bleiben erhalten. Benutzte Feldtypen dürfen nicht destruktiv geändert werden. Vor Typwechseln bleiben alte Werte im Metadatenarchiv erhalten.
- Sechs persistente Themes, DE/EN, serverseitig zufälliger Hero aus eigenem Bestand.
- Reale Benutzer, Rollen, Sperrung, Passwortänderung, TOTP mit Replay-Schutz und einmaligen Recovery-Codes.
- Open Library/Google Books mit festen Hosts, DNS-Pinning, HTTPS, Zeit-/Größenlimits, ohne Redirects.
- CSV/Koillection-CSV mit Feldzuordnung/Vorschau und Servervalidierung. Simulierter Massenimport entfernt.
- JSON-/ZIP-Sammlungsbackup und transaktionaler Restore ohne ZIP-Extraktion ins Dateisystem.
- Leerer Setup-Key vorbereitet; Literalparser statt PHP-Ausführung; Schlüssel nach Installation entfernt.
- Additive wiederholbare 0.1.3-Migration ohne Überschreiben der produktiven Konfiguration/Originaltabellen.
- Diagnose erweitert, optionale Wartung übernommen, FTP-Recovery mit TOTP-Reset und 30-Minuten-Schlüsselfrist.
- Lokale PHP-, Datenbank-, Browser-, Sicherheits- und Regressionstests; Ergebnisse in PRUEFBERICHT.md.

Offene Funktionen: FUNKTIONSMATRIX.md. Diese Version ersetzt noch nicht sämtliche simulierten Verwaltungs- und Integrationsfunktionen der HTML-Demo.

## Alpha 0.1.3

Ausgangsversion mit Public-/App-Trennung, Installer, Anmeldung, einfachen Sammlungen/Objekten, Diagnose, Prüfsummen, Recovery und Wartungsgrundlage. Originalpaket vor Beginn geprüft.
