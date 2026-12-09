COLLECTORA ALPHA 0.2.1 — 08.12.2026

Start: README.md
Update von 0.1.3: UPDATE.md
Funktionsumfang und offene Punkte: FUNKTIONSMATRIX.md
Tatsächlich ausgeführte Tests: PRUEFBERICHT.md und reports/

Installierbare Alpha-Testversion, keine vollständige Freigabe sämtlicher Demo-Funktionen.
Originaloberfläche aus der freigegebenen Demo 8.8.
Domain-Zielverzeichnis ausschließlich auf public/ einstellen.
app/config/config.php, app/storage und bestehende Datenbank niemals überschreiben.
Auf dem Webspace sind weder Node noch Composer noch Docker erforderlich.

## Scraper-Update 0.2.1

JSON-Import und Bedienung: [SCRAPER.md](SCRAPER.md). `public/assets/js/scraper-workflow.js` implementiert den Live-Metadatenvergleich, den Import und das Aktionsmenü. Die SQL-Schemaversion bleibt 0.2.0.
