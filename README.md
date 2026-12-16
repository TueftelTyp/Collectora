# Collectora

**Self-hosted collection management · Selbst gehostete Sammlungsverwaltung**

[English](#english) · [Deutsch](#deutsch) · [Contents / Inhaltsverzeichnis](#contents)

`1.0.0 Stable` · `PHP 8.3` · `MySQL` · `DE / EN` · [MIT](LICENSE)

Collectora helps you keep track of what you own, what you want and who borrowed what. Run it on your own web space, including shared hosting.

Mit Collectora behältst du im Blick, was du besitzt, was dir noch fehlt und wem du etwas geliehen hast. Die Anwendung läuft auf deinem eigenen Webspace, auch auf Shared Hosting.

<a id="contents"></a>
## Contents / Inhaltsverzeichnis

| English | Deutsch |
| --- | --- |
| [What you can do](#en-features) | [Funktionsumfang](#de-funktionen) |
| [Metadata and imports](#en-import) | [Metadaten und Import](#de-import) |
| [Security and privacy](#en-security) | [Sicherheit und Datenschutz](#de-sicherheit) |
| [Hosting and installation](#en-install) | [Hosting und Installation](#de-installation) |
| [Updates and maintenance](#en-update) | [Updates und Wartung](#de-wartung) |
| [Backups and recovery](#en-backup) | [Sicherung und Wiederherstellung](#de-sicherung) |
| [Third-party components and services](#en-third-party) | [Drittanbieter und Integrationen](#de-drittanbieter) |
| [Limitations and licensing](#en-license) | [Grenzen und Lizenz](#de-lizenz) |

---

## English

<a id="en-features"></a>
### What you can do

Imagine you own two editions of the same film. They share a director and a running time, but the covers, condition and purchase prices differ. Collectora lets you keep those details separate and record which copy you lent to a friend.

| Area | Features |
| --- | --- |
| Collections | Create nested collections for films, books, music, games or any other subject. Define your own types, icons, images and metadata fields. |
| Items | Add, edit, move and delete entries. Manage editions and copies. Choose a cover format for a whole collection or override it for one item. |
| Discovery | Search and filter your catalog, switch between gallery and list views, mark favorites and keep a wish list. |
| Lending | Track loans, due dates, extensions and returns. Review the lending history. |
| Dashboard | Rediscover a random item from your own collection. View recent additions, activity, item counts and the value of your collection. |
| Personalization | Choose German or English, select one of six themes and decide which dashboard sections to display. The interface adapts to phones and desktops. |

<a id="en-import"></a>
### Metadata and imports

**Example — adding a book**

1. Choose a collection and open **Add item**.
2. Scan the ISBN with your phone camera or enter it manually.
3. Search a compatible provider such as Open Library. Check the edition and cover.
4. Select the metadata you want, add details about your copy and save.

A barcode identifies a product. Whether a matching record exists depends on the provider.

- **Providers:** Open Library and Google Books for books, TMDb for films, Discogs for music and RAWG for games. Some integrations require a personal API key or token.
- **Custom scrapers:** Import compatible Koillection JSON definitions with XPath selectors. The supplied TMDb Film example can find a film page by title. Other definitions may require a full URL.
- **Bulk updates:** Load titles from a collection, optionally include subcollections, preview matches and select the fields and items to update. Protected items are skipped during collection updates.
- **Migration:** Map CSV or Koillection export columns to Collectora fields and review the preview before importing.

<a id="en-security"></a>
### Security and privacy

| Layer | How it works |
| --- | --- |
| Accounts | Administrators create accounts. Each user has a separate workspace. The server checks role permissions for operations such as editing, lending and administration. |
| Sign-in | Passwords are stored as hashes. With TOTP enabled, the server checks the password first and then requests an authenticator code or an unused recovery code. The second step expires after five minutes. |
| Sessions | Session IDs rotate during sign-in. HTTPS session cookies use `Secure`, `HttpOnly` and `SameSite=Strict`. Administrators can configure inactivity limits, maximum session length and temporary login lockouts. |
| Web protection | CSRF tokens, prepared database queries and server-side validation protect requests. The Content Security Policy restricts scripts and styles to the same origin and blocks inline execution. |
| External requests | The scraper validates destinations, restricts network access and limits request frequency. Provider credentials stay on the server. |
| Integrity | SHA-256 checksums and a signed manifest help detect changes to release files. Keep the release checksums separately. Local checks depend on the verification code remaining trustworthy. |

**Privacy on a self-hosted installation:** The public welcome page uses an illustration and does not display private collection data. Online searches send titles, identifiers or URLs to the selected service. Remote covers may cause the browser to contact external image hosts. The barcode fallback uses a bundled copy of [ZXing](https://github.com/zxing-js/library).

<a id="en-install"></a>
### Hosting and installation

- PHP 8.3 with PDO MySQL, mbstring, DOM, cURL and Sodium. Enable ZipArchive for ZIP operations.
- An empty MySQL database, HTTPS and a domain whose document root you can configure.
- No Docker, Node.js, Composer or scheduled job is required on the host.

| Release archive | Purpose |
| --- | --- |
| `collectora-1.0.0-stable-mit-webspace.zip` | Fresh installation |
| `collectora-1.0.0-stable-mit-update.zip` | Existing installation. Omits `app/config/` and `app/storage/`. |
| `collectora-1.0.0-stable-mit-pruefungen.zip` | Documentation, examples and test evidence. Keep this archive off the web server. |

1. Extract the **webspace** archive. Keep `app/` and `public/` side by side.
2. Point the domain **only** at `public/`. Keep configuration files, keys and backups outside the document root.
3. Allow PHP to write to `app/config/` and `app/storage/`. In the supplied `app/config/setup-key.php`, set a unique random setup key of 32–128 characters using letters, digits, underscores or hyphens.
4. Open the domain over HTTPS. Enter the setup key, database credentials and first administrator account.
5. Confirm that the setup key has been removed. Run diagnostics and the file integrity check.

> Never commit production configuration, setup or recovery keys, database dumps or private backups to GitHub.

<a id="en-update"></a>
### Updates and maintenance

Back up the files and database before updating. Ask users to save their work, then enable maintenance mode under **Settings & system → System**. Upload the **update** archive contents in binary mode, including hidden files, `SHA256SUMS.txt` and `SHA256SUMS.sig`. Refresh the browser cache, check diagnostics and integrity, then end maintenance.

The system panel shows PHP and database versions, required extensions, upload limits and storage permissions. Superadmins can toggle maintenance after confirming their password. Ordinary users cannot sign in or make API requests during maintenance. Superadmins retain access. Existing requests, static files and external cron jobs are outside this control.

<a id="en-backup"></a>
### Backups and recovery

**Collection exports and system backups serve different purposes.** Use an export to move collection data. Use an encrypted system backup to restore an installation, including accounts and security settings.

- System backups in JSON or ZIP format use Argon2id for key derivation and XChaCha20-Poly1305 for authenticated encryption. Keep the separate backup passphrase in a password manager. It cannot be recovered from the backup.
- The application validates a restore, requires confirmation and creates an encrypted safety copy before replacing the system state. Test restores in a separate installation with its own database.
- Personal exports and the live database are **not encrypted by this backup feature**. Protect them separately.
- Optional CLI backups use `php cron.php backup` and require the protected environment variable `COLLECTORA_BACKUP_PASSWORD`.
- Account recovery is separate from restoring data. Store TOTP recovery codes securely. Emergency administrator recovery requires HTTPS and a temporary server-side recovery key.

<a id="en-third-party"></a>
### Third-party components and services

| Component or service | Purpose | License or access |
| --- | --- | --- |
| [ZXing JS 0.21.3](https://github.com/zxing-js/library) | Bundled barcode decoder for browsers without compatible native scanning | [Apache-2.0](https://www.apache.org/licenses/LICENSE-2.0) |
| [TMDb](https://developer.themoviedb.org/docs/authentication-application) | Film metadata and artwork | REST API with your own token. Separate XPath scraper for film pages. |
| [Open Library](https://openlibrary.org/developers/api) | Books, ISBN lookup and covers | No key required |
| [Google Books](https://developers.google.com/books/docs/v1/using) | Book and ISBN search | Optional API key, quotas apply |
| [Discogs](https://www.discogs.com/developers) | Music releases | Personal access token |
| [RAWG](https://api.rawg.io/docs/) | Video games | Your own API key |

ZXing ships locally. Its license is included in the installation and update archives at `public/assets/vendor/ZXING-LICENSE.txt`. The other services are contacted on demand. Their terms and the rights of the respective owners apply to metadata and artwork. Some sample images reference Wikimedia Commons and the Steam CDN. Check individual image rights before redistribution.

This product uses the TMDB API but is not endorsed or certified by TMDB.

<a id="en-license"></a>
### Limitations and licensing

Version 1.0.0 supports individual barcode scans. Batch camera scanning, camera switching, torch control and photo import are planned for 1.1. External services can impose quotas or change their page structure. HTTP 429 indicates a request limit.

> **A personal request from TueftelTyp** — Please use Collectora for non-commercial purposes only. This request is voluntary. The MIT License permits commercial use, and all rights it grants remain unchanged.

**License** · Copyright © 2026 TueftelTyp. Collectora’s own code and documentation are available under the [MIT License](LICENSE). You may use, modify, distribute and sell them. Include the copyright and permission notices in all copies or substantial portions. The software is provided without warranty. See [third-party notices](THIRD_PARTY.md) for separate terms.

[Back to contents](#contents)

---

## Deutsch

<a id="de-funktionen"></a>
### Funktionsumfang

Du besitzt zwei Ausgaben desselben Films? Regie und Laufzeit stimmen überein, aber Cover, Zustand und Kaufpreis unterscheiden sich. In Collectora kannst du diese Angaben getrennt pflegen und festhalten, welches Exemplar du verliehen hast.

| Bereich | Funktionen |
| --- | --- |
| Sammlungen | Lege Sammlungen und Unterordner für Filme, Bücher, Musik, Spiele oder eigene Themen an. Definiere Sammlungstypen, Symbole, Bilder und Metadatenfelder. |
| Objekte | Erfasse, bearbeite, verschiebe und lösche Einträge. Verwalte Editionen und Exemplare. Lege ein Coverformat für die Sammlung fest oder passe es für einzelne Objekte an. |
| Suche und Übersicht | Durchsuche und filtere deinen Bestand, wechsle zwischen Galerie und Liste, markiere Favoriten und führe eine Wunschliste. |
| Ausleihen | Behalte Leihfristen im Blick, verlängere Ausleihen, erfasse Rückgaben und prüfe den Verlauf. |
| Dashboard | Entdecke unter „Im Fokus“ ein zufälliges Stück aus deinem Bestand. Sieh dir Neuzugänge, Aktivitäten, Stückzahlen und den Sammlungswert an. |
| Persönliche Ansicht | Wähle Deutsch oder Englisch, eines von sechs Themes und die gewünschten Dashboard-Bereiche. Die Oberfläche passt sich an Smartphone und Desktop an. |

<a id="de-import"></a>
### Metadaten und Import

**Beispiel – ein Buch aufnehmen**

1. Wähle eine Sammlung und öffne **Objekt hinzufügen**.
2. Scanne die ISBN mit der Smartphone-Kamera oder gib sie von Hand ein.
3. Suche bei einem passenden Anbieter wie Open Library. Prüfe Ausgabe und Cover.
4. Übernimm die gewünschten Metadaten, ergänze die Angaben zu deinem Exemplar und speichere den Eintrag.

Ein erkannter Barcode identifiziert das Produkt. Ob sich dazu ein Datensatz findet, hängt vom jeweiligen Anbieter ab.

- **Datenquellen:** Open Library und Google Books für Bücher, TMDb für Filme, Discogs für Musik und RAWG für Spiele. Einige Anbindungen erfordern einen eigenen API-Schlüssel oder ein Zugriffstoken.
- **Eigene Scraper:** Importiere kompatible Koillection-Definitionen als JSON mit XPath-Ausdrücken. Das mitgelieferte Beispiel „TMDb Film“ findet Filmseiten anhand des Titels. Andere Definitionen benötigen gegebenenfalls die vollständige URL.
- **Massenaktualisierung:** Übernimm die Titel einer Sammlung auf Wunsch samt Unterordnern. Prüfe die Treffer und wähle aus, welche Objekte und Felder aktualisiert werden. Geschützte Objekte werden dabei übersprungen.
- **Umzug:** Ordne die Spalten aus CSV- oder Koillection-Exporten den Feldern in Collectora zu und kontrolliere vor dem Import die Vorschau.

<a id="de-sicherheit"></a>
### Sicherheit und Datenschutz

| Bereich | Schutzmaßnahmen |
| --- | --- |
| Benutzerkonten | Administratoren legen Konten an. Jeder Benutzer hat einen eigenen Arbeitsbereich. Der Server prüft die Rollenrechte unter anderem beim Bearbeiten, Verleihen und Verwalten. |
| Anmeldung | Passwörter werden als Hashwerte gespeichert. Bei aktivierter TOTP prüft der Server zuerst das Passwort. Danach fragt ein separates Fenster den Authenticator-Code oder einen unbenutzten Wiederherstellungscode ab. Der zweite Schritt läuft nach fünf Minuten ab. |
| Sitzungen | Bei der Anmeldung wird die Sitzungs-ID erneuert. HTTPS-Sitzungscookies verwenden `Secure`, `HttpOnly` und `SameSite=Strict`. Inaktivitätsgrenzen, maximale Sitzungsdauer und temporäre Anmeldesperren sind einstellbar. |
| Webanwendung | CSRF-Token, vorbereitete Datenbankabfragen und serverseitige Eingabeprüfungen schützen Anfragen. Die Content Security Policy beschränkt Skripte und Stylesheets auf den eigenen Ursprung und blockiert die Ausführung von Inline-Code. |
| Externe Anfragen | Der Scraper prüft Zieladressen und begrenzt Netzwerkzugriffe und Anfragehäufigkeit. Die Zugangsdaten der Anbieter bleiben auf dem Server. |
| Dateiintegrität | SHA-256-Prüfsummen und ein signiertes Manifest helfen, Änderungen an den Programmdateien zu erkennen. Bewahre die Archivprüfsummen getrennt auf. Die lokale Prüfung setzt unveränderten Prüfcode voraus. |

**Welche Daten verlassen den Server?** Die öffentliche Startseite zeigt eine Illustration und keine privaten Sammlungsdaten. Bei Online-Suchen erhält der gewählte Dienst Titel, Kennungen oder URLs. Bei externen Covern kann der Browser Kontakt zum jeweiligen Bildanbieter aufnehmen. Für die Barcode-Erkennung steht eine lokal mitgelieferte Version von [ZXing](https://github.com/zxing-js/library) bereit.

<a id="de-installation"></a>
### Hosting und Installation

- PHP 8.3 mit PDO MySQL, mbstring, DOM, cURL und Sodium. Für ZIP-Funktionen wird ZipArchive benötigt.
- Eine leere MySQL-Datenbank, HTTPS und eine Domain mit einstellbarem Stammverzeichnis.
- Auf dem Webspace sind weder Docker, Node.js, Composer noch ein regelmäßiger Cronjob erforderlich.

| Release-Archiv | Verwendung |
| --- | --- |
| `collectora-1.0.0-stable-mit-webspace.zip` | Neuinstallation |
| `collectora-1.0.0-stable-mit-update.zip` | Bestehende Installation. Spart `app/config/` und `app/storage/` aus. |
| `collectora-1.0.0-stable-mit-pruefungen.zip` | Anleitungen, Beispiele und Prüfnachweise. Dieses Archiv bleibt lokal. |

1. Entpacke das **Webspace-Archiv**. Die Ordner `app/` und `public/` müssen nebeneinander liegen.
2. Richte die Domain **ausschließlich auf `public/`**. Konfiguration, Schlüssel und Sicherungen gehören außerhalb des öffentlich erreichbaren Verzeichnisses.
3. Erlaube PHP Schreibzugriff auf `app/config/` und `app/storage/`. Trage in der vorbereiteten Datei `app/config/setup-key.php` einen individuellen Zufallsschlüssel mit 32–128 Zeichen aus Buchstaben, Ziffern, Unterstrichen oder Bindestrichen ein.
4. Rufe die Domain per HTTPS auf. Gib den Setup-Schlüssel und die Datenbankzugangsdaten ein und lege das erste Administratorkonto an.
5. Kontrolliere, dass der Setup-Schlüssel entfernt wurde. Führe die Systemdiagnose und die Integritätsprüfung aus.

> Produktionskonfiguration, Setup- und Wiederherstellungsschlüssel, Datenbankexporte und private Backups dürfen nicht auf GitHub landen.

<a id="de-wartung"></a>
### Updates und Wartung

Sichere vor dem Update Dateien und Datenbank. Bitte alle Benutzer, Änderungen zu speichern. Aktiviere unter **Einstellungen & System → System** den Wartungsmodus. Übertrage den Inhalt des **Update-Archivs** im Binärmodus einschließlich versteckter Dateien, `SHA256SUMS.txt` und `SHA256SUMS.sig`. Aktualisiere den Browsercache, prüfe Diagnose und Dateiintegrität und beende die Wartung.

Die Systemübersicht zeigt PHP- und Datenbankversion, Erweiterungen, Upload-Grenzen und Schreibrechte an. Superadmins schalten den Wartungsmodus nach Bestätigung ihres Passworts um. Während der Wartung bleiben Superadmins zugangsberechtigt. Für andere Benutzer sind Anmeldungen und API-Zugriffe gesperrt. Bereits laufende Anfragen, statische Dateien und externe Cronjobs sind davon ausgenommen.

<a id="de-sicherung"></a>
### Sicherung und Wiederherstellung

**Sammlungsexport oder Systemsicherung?** Für den Umzug einzelner Sammlungsdaten eignet sich ein Export. Um eine Installation einschließlich Konten und Sicherheitseinstellungen wiederherzustellen, verwende eine verschlüsselte Systemsicherung.

- Systemsicherungen im JSON- oder ZIP-Format verwenden Argon2id zur Schlüsselableitung und XChaCha20-Poly1305 zur authentifizierten Verschlüsselung. Bewahre das separate Backup-Passwort in einem Passwortmanager auf. Es lässt sich aus der Sicherung nicht wiederherstellen.
- Collectora prüft die Sicherung, verlangt eine Bestätigung und erstellt vor dem Ersetzen des Systemzustands eine verschlüsselte Sicherheitskopie. Teste die Wiederherstellung in einer separaten Installation mit eigener Datenbank.
- Persönliche Exporte und die laufende Datenbank werden **durch die Backup-Funktion nicht verschlüsselt**. Sie benötigen eigenen Schutz.
- Für optionale automatische Sicherungen per `php cron.php backup` muss die geschützte Umgebungsvariable `COLLECTORA_BACKUP_PASSWORD` gesetzt sein.
- Bei verlorenem Kontozugang helfen separat verwahrte TOTP-Wiederherstellungscodes. Die Notfallwiederherstellung für Administratoren erfordert HTTPS und einen temporären Schlüssel auf dem Server.

<a id="de-drittanbieter"></a>
### Drittanbieter und Integrationen

| Komponente oder Dienst | Verwendung | Lizenz oder Zugang |
| --- | --- | --- |
| [ZXing JS 0.21.3](https://github.com/zxing-js/library) | Lokale Barcode-Erkennung, wenn der Browser keinen geeigneten Scanner bietet | [Apache-2.0](https://www.apache.org/licenses/LICENSE-2.0) |
| [TMDb](https://developer.themoviedb.org/docs/authentication-application) | Filmdaten und Cover | REST-API mit eigenem Token. Separater XPath-Scraper für Filmseiten. |
| [Open Library](https://openlibrary.org/developers/api) | Buchsuche, ISBN und Cover | Kein Schlüssel erforderlich |
| [Google Books](https://developers.google.com/books/docs/v1/using) | Buchsuche und ISBN | Optionaler API-Schlüssel, Kontingente gelten |
| [Discogs](https://www.discogs.com/developers) | Musikveröffentlichungen | Persönliches Zugriffstoken |
| [RAWG](https://api.rawg.io/docs/) | Videospiele | Eigener API-Schlüssel |

ZXing wird lokal mitgeliefert. Der Lizenztext liegt im Webspace- und Update-Archiv unter `public/assets/vendor/ZXING-LICENSE.txt`. Die übrigen Dienste werden bei Bedarf extern aufgerufen. Für ihre Daten und Bilder gelten die jeweiligen Nutzungsbedingungen und Rechte. Einzelne Beispielbilder verweisen auf Wikimedia Commons und das Steam-CDN. Prüfe vor einer Weiterveröffentlichung die Rechte am jeweiligen Bild.

This product uses the TMDB API but is not endorsed or certified by TMDB.

<a id="de-lizenz"></a>
### Grenzen und Lizenz

Version 1.0.0 unterstützt das Scannen einzelner Barcodes. Serienaufnahme, Kamerawechsel, Taschenlampe und Fotoimport sind für 1.1 geplant. Externe Dienste können Anfragen begrenzen oder ihre Seitenstruktur ändern. HTTP 429 weist auf ein erreichtes Anfragelimit hin.

> **Eine persönliche Bitte von TueftelTyp** — Ich wünsche mir, dass Collectora ausschließlich nichtkommerziell genutzt wird. Diese Bitte ist freiwillig. Die MIT-Lizenz erlaubt die kommerzielle Nutzung und gilt uneingeschränkt.

**Lizenz** · Copyright © 2026 TueftelTyp. Der eigene Code und die Dokumentation von Collectora stehen unter der [MIT-Lizenz](LICENSE). Du darfst sie nutzen, ändern, verbreiten und verkaufen. Behalte den Urheberrechts- und Erlaubnisvermerk in allen Kopien oder wesentlichen Teilen bei. Die Software wird ohne Gewähr bereitgestellt. Für fremde Inhalte gelten die [Hinweise zu Drittanbietern](THIRD_PARTY.md).

[Zurück zum Inhaltsverzeichnis](#contents)
