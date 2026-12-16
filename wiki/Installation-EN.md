[Wiki](https://github.com/TueftelTyp/Collectora/wiki) · [Deutsch](https://github.com/TueftelTyp/Collectora/wiki/Installation-DE) · [Releases](https://github.com/TueftelTyp/Collectora/releases)

# Install Collectora

**Collectora 1.0.0 Stable** · `collectora-1.0.0-stable-mit-webspace.zip`

## Requirements

- PHP 8.3 with PDO MySQL, mbstring, DOM, cURL and Sodium. Enable ZipArchive for ZIP backups.
- An empty MySQL database with permission to create and alter tables.
- HTTPS and a domain with a configurable document root.

Shared hosting is sufficient. Docker, Node.js, Composer and scheduled jobs are optional.

## 1. Upload the files

Extract the webspace archive locally. Use binary transfer mode and include hidden `.htaccess` files. Keep the main folders side by side.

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

Point the domain **only at `collectora/public/`**. Grant PHP write access to `app/config/` and `app/storage/`. Keep both folders private.

## 2. Set the setup key

Open `app/config/setup-key.php`. In the line `return '';`, insert a random 32–128 character key between the single quotes. Use letters, digits, hyphens and underscores. Keep the file private and never commit it to GitHub.

## 3. Complete setup

1. Open your domain over HTTPS.
2. Enter the setup key and database credentials. Create the first administrator account.
3. Confirm that the setup key file has been removed and sign in.
4. Open **Settings & system → System**. Run the database tests and SHA-256 integrity check. Version 1.0.0 should report 29 passed tests and 56 files without errors.
5. If you enable TOTP, store your recovery codes separately.

**Troubleshooting:** Check the document root, PHP extensions and write permissions first. Never retry a fresh installation against a production database.
