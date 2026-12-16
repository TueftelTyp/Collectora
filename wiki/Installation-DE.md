[Wiki](https://github.com/TueftelTyp/Collectora/wiki) · [English](https://github.com/TueftelTyp/Collectora/wiki/Installation-EN) · [Releases](https://github.com/TueftelTyp/Collectora/releases)

# Collectora installieren

**Collectora 1.0.0 Stable** · `collectora-1.0.0-stable-mit-webspace.zip`

## Voraussetzungen

- PHP 8.3 mit PDO MySQL, mbstring, DOM, cURL und Sodium. Für ZIP-Backups zusätzlich ZipArchive aktivieren.
- Eine leere MySQL-Datenbank mit Rechten zum Erstellen und Ändern von Tabellen.
- HTTPS und eine Domain mit frei wählbarem Stammverzeichnis.

Shared Hosting genügt. Docker, Node.js, Composer und regelmäßige Cronjobs sind nicht erforderlich.

## 1. Dateien hochladen

Entpacke das Webspace-Archiv lokal und übertrage alle Dateien einschließlich der versteckten `.htaccess`-Dateien im Binärmodus. Die wichtigsten Ordner liegen nebeneinander.

```text
collectora/
├── app/
│   ├── config/
│   └── storage/
├── public/
│   └── index.php
├── SHA256SUMS.txt
└── SHA256SUMS.sig
```

Richte die Domain **nur auf `collectora/public/`**. PHP benötigt Schreibzugriff auf `app/config/` und `app/storage/`. Beide Ordner müssen privat bleiben.

## 2. Setup-Schlüssel setzen

Öffne `app/config/setup-key.php`. Füge in der Zeile `return '';` zwischen den einfachen Anführungszeichen einen zufälligen Schlüssel mit 32–128 Zeichen ein. Verwende Buchstaben, Ziffern, Bindestriche und Unterstriche. Speichere die Datei privat und lade sie niemals auf GitHub hoch.

## 3. Einrichtung abschließen

1. Öffne deine Domain über HTTPS.
2. Gib den Setup-Schlüssel und die Datenbankzugangsdaten ein. Lege das erste Administratorkonto an.
3. Prüfe, dass die Setup-Schlüsseldatei entfernt wurde, und melde dich an.
4. Öffne **Einstellungen & System → System**. Prüfe die Datenbanktests und die SHA-256-Integrität. Für 1.0.0 erwartest du 29 bestandene Tests und 56 Dateien ohne Abweichung.
5. Richte bei Bedarf TOTP ein und bewahre die Wiederherstellungscodes getrennt auf.

**Bei Problemen:** Prüfe zuerst das Domainziel, die PHP-Erweiterungen und die Schreibrechte. Verwende keine produktive Datenbank für einen zweiten Installationsversuch.
