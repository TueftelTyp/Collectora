# Update 0.1.2 auf 0.1.3 (Testinstallation)

1. Datenbank und gesamtes Projekt sichern, Zugriff während des Uploads sperren.
2. Paket entpacken und Programmdateien ersetzen. app/config/config.php und eigene Daten in app/storage unverändert lassen. Keine alten Dateien blind löschen.
3. Domain weiterhin auf public zeigen lassen; anmelden (alte Sitzungen werden ungültig).
4. Systemdiagnose: Schema-Migration ausführen, dann Integrität und Diagnose prüfen. Die Migration ergänzt lediglich die Versions-Tabelle; kein automatischer Download oder destruktiver Schemawechsel.
5. Bei Fehlern Zugriff gesperrt lassen und Sicherung wiederherstellen.

Die Migration wurde nicht gegen einen echten MySQL-Server getestet. Nur Testdaten verwenden.
