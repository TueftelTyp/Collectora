[Wiki](https://github.com/TueftelTyp/Collectora/wiki) · [English](https://github.com/TueftelTyp/Collectora/wiki/Updates-EN) · [Releases](https://github.com/TueftelTyp/Collectora/releases)

# Collectora aktualisieren

**Collectora 1.0.0 Stable** · `collectora-1.0.0-stable-mit-update.zip`

Für den Wechsel von Beta 1.0.11 auf 1.0.0 Stable ist keine Datenbankmigration erforderlich. Prüfe bei anderen Versionen zuerst die jeweiligen Release-Hinweise.

## 1. Vor dem Update

- Sichere Programmdateien und Datenbank zusammen. Lade zusätzlich eine verschlüsselte Systemsicherung herunter und verwahre das Passwort separat.
- Bitte alle Benutzer, Änderungen zu speichern. Aktiviere als Superadmin unter **Einstellungen & System → System → Wartung starten** den Wartungsmodus.
- Warte laufende Anfragen ab. Pausiere gegebenenfalls externe Cronjobs. Der Wartungsmodus stoppt diese nicht.

## 2. Dateien ersetzen

Prüfe die Archivprüfsumme. Entpacke ausschließlich das Update-Archiv und übertrage seinen Inhalt im Binärmodus in das bestehende Installationsverzeichnis. Überschreibe die enthaltenen Programmdateien einschließlich `SHA256SUMS.txt` und `SHA256SUMS.sig`.

> Das Update spart `app/config/` und `app/storage/` aus. Deaktiviere im Übertragungsprogramm das Löschen von Dateien, die im Archiv fehlen.

## 3. Freigabe prüfen

1. Lade die Seite ohne Browsercache neu und melde dich als Superadmin an.
2. Kontrolliere den Versionsstand im System-Tab. Für 1.0.0 müssen 29 Diagnosetests bestehen und 56 Dateien ohne Abweichung geprüft werden.
3. Öffne eine vorhandene Sammlung und prüfe Cover und Metadaten.
4. Beende die Wartung und aktiviere gegebenenfalls pausierte Cronjobs wieder.

## Wenn etwas schiefgeht

Bei abweichenden Prüfsummen übertrage die betroffenen Dateien und das signierte Manifest erneut im Binärmodus. Bei anhaltenden Fehlern stelle **Dateien und Datenbank aus demselben Sicherungszeitpunkt** wieder her.

Falls die Oberfläche unerreichbar bleibt und die Wartung beendet werden soll, entferne ausschließlich `app/storage/maintenance.flag` über die Dateiverwaltung des Hosters.
