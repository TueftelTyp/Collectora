# Update von Alpha 0.1.3 / 0.2.0 auf 0.2.1

## Vorbereiten

1. Zunächst auf einer Kopie der Installation und Datenbank testen.
2. Vollständige Datenbank mit phpMyAdmin/Hostingwerkzeug exportieren. Alle alten Dateien einschließlich `app/config/config.php` privat sichern.
3. Schreibzugriffe während des Updates durch Hosting-Zugriffsschutz verhindern. Diese Alpha enthält keinen globalen Wartungsmodus.
4. Das neue ZIP lokal entpacken. Es enthält keine produktive `app/config/config.php` und keine Datenbankzugangsdaten.

## Dateien übertragen

Am sichersten ein neues Nachbarverzeichnis anlegen:

1. Komplettes neues Paket dorthin hochladen.
2. Bestehende `app/config/config.php` aus der alten Installation in das neue `app/config/` kopieren. Keine Zugangsdaten ersetzen. Bestehende eigene Speicherdateien zusätzlich übernehmen.
3. Domain-Zielverzeichnis auf das neue `public/` umstellen. Beide Verzeichnisse müssen aus demselben Paket stammen.
4. Die vorhandene Konfiguration überspringt den Installer. Kein erneutes Setup und keine leere Datenbank verwenden. Der leere Setup-Key im Paket wird bei bestehender Konfiguration nicht benötigt und kann entfernt werden.

Alternativ Programmdateien über die alte Installation hochladen, dabei `app/config/config.php`, benutzerdefinierte Konfigurationsdateien und bestehende Dateien in `app/storage/` ausdrücklich erhalten. Keine FTP-Option verwenden, die im Ziel nicht enthaltene Dateien löscht.

## Migration

Beim ersten Aufruf mit bestehender Konfiguration wird `ct_schema_versions` geprüft. Fehlt 0.2.0, startet eine mit MySQL `GET_LOCK` serialisierte, additive Migration:

- Neue Tabellen: `ct_accounts`, `ct_workspaces`, `ct_options`, `ct_events`.
- Bestehende E-Mails und Passwort-Hashes bleiben in `ct_users` erhalten. Kleinste ursprüngliche Benutzer-ID wird Superadmin, weitere alte Konten werden Sammler.
- Sammlungs-IDs, Elternbeziehungen, Namen, Objekt-IDs, Titel, Cover, Backdrops und Beschreibungen werden in den jeweiligen Workspace kopiert.
- 0.1.3 besitzt keine Sammlungstypen. Bestehende Sammlungen erhalten zunächst Typ 1. Danach richtige Typen im Sammlungsmenü zuweisen. Alte Werte bleiben bei Typwechseln erhalten; vorherige Typwerte werden zusätzlich in `metadataArchive` gesichert.
- Originaltabellen `ct_collections` und `ct_items` werden nicht gelöscht oder geändert. Vorhandene Workspaces werden bei Wiederholung nicht überschrieben.
- 0.2.0 wird erst nach erfolgreicher Übernahme eingetragen. MySQL-DDL ist nicht transaktional; ein abgebrochener Lauf kann leere neue Tabellen hinterlassen. Die Wiederholung nutzt `IF NOT EXISTS` und übernimmt fehlende Workspaces.

Nach Anmeldung alle alten Sammlungen und Objekte prüfen, dann Datenbankdiagnose und Integrität ausführen. Typzuordnung ändern, Objekt bearbeiten, JSON-Backup exportieren, Restore ausschließlich in der Testkopie ausprobieren. Mobilansicht, Kamera und externe Metadatendienste auf den tatsächlichen Geräten testen.

## Rollback

Solange in 0.2.0 keine neuen Daten gespeichert wurden, kann nach Prüfung das alte Verzeichnis mit der unveränderten 0.1.3-Datenbank wieder genutzt werden. Nach neuen Änderungen ist ein bloßer Dateirücktausch kein verlustfreier Rückweg: 0.1.3 liest `ct_workspaces` nicht. Dann den vorherigen Datenbankexport wiederherstellen und neue Daten separat sichern/übertragen. Kein automatischer Down-Migrator enthalten.

## Administratorzugang per FTP wiederherstellen

1. Nur HTTPS mit korrekt gesetztem DocumentRoot verwenden.
2. Per FTP `app/config/recovery-key.php` mit einem neuen zufälligen Schlüssel aus 32–128 Buchstaben/Zahlen/`_`/`-` anlegen:

   ```php
   <?php
   return 'HIER_EINEN_NEUEN_ZUFAELLIGEN_SCHLUESSEL_EINTRAGEN';
   ```

3. Innerhalb von 30 Minuten `/recover.php` aufrufen. Schlüssel, bestehende E-Mail-Adresse und neues Passwort eingeben.
4. Erfolgreicher Lauf setzt Passwort, Fehlversuche, Kontosperre und TOTP zurück. Alte Sitzungen verlieren durch den neuen Passwort-Hash ihre Gültigkeit. Schlüssel wird verbraucht und gelöscht.
5. Bei Abbruch Schlüsseldatei per FTP löschen. Bei Ablauf neue Datei mit neuem Schlüssel hochladen.

Benötigt eine funktionierende Datenbank und das migrierte 0.2.0-Schema. Beschädigte Datenbankkonfiguration oder defekte Datenbank werden nicht automatisch repariert; dafür gesicherte Konfiguration und Datenbankexport verwenden.

## Update einer vorhandenen 0.2.0

Vorher Dateien und Datenbank sichern. `collectora-alpha-0.2.1-update.zip` im Installationsverzeichnis entpacken/übertragen; `app` und `public` bleiben nebeneinander. Das Update-ZIP enthält weder `app/config/` noch `app/storage/` und überschreibt damit weder Zugangsdaten noch Setup-/Recovery-Key oder private Sicherungen. Neue Datei `public/assets/js/scraper-workflow.js` mit übertragen. Browser anschließend vollständig neu laden. Die Asset-URLs enthalten eine neue Versionskennung.

Keine neuen SQL-Tabellen oder Spalten; die Schemaversion bleibt absichtlich 0.2.0. Neue Scraperdefinitionen liegen in der bereits vorhandenen Option `providers`. Vorhandene XPath-Suchscraper bleiben gültig. Diagnose und Integrität nach dem Upload ausführen. Für 0.1.3 gelten zusätzlich die oben beschriebenen additiven Migrationsschritte.
