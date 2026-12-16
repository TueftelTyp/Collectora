[Wiki](https://github.com/TueftelTyp/Collectora/wiki) · [Deutsch](https://github.com/TueftelTyp/Collectora/wiki/Updates-DE) · [Releases](https://github.com/TueftelTyp/Collectora/releases)

# Update Collectora

**Collectora 1.0.0 Stable** · `collectora-1.0.0-stable-mit-update.zip`

Upgrading from Beta 1.0.11 to 1.0.0 Stable requires no database migration. For other versions, check the relevant release notes first.

## 1. Before updating

- Back up the application files and database together. Download an encrypted system backup and keep its passphrase separately.
- Ask users to save their work. As a superadmin, open **Settings & system → System → Start maintenance**.
- Wait for active requests to finish. Pause external cron jobs if necessary. Maintenance mode does not stop them.

## 2. Replace the files

Verify the archive checksum. Extract only the update archive and upload its contents in binary mode to the existing installation directory. Replace the included application files, including `SHA256SUMS.txt` and `SHA256SUMS.sig`.

> The update omits `app/config/` and `app/storage/`. Disable any transfer option that deletes remote files missing from the archive.

## 3. Verify the update

1. Reload without the browser cache and sign in as a superadmin.
2. Check the version in the System tab. For 1.0.0, expect 29 successful diagnostics and 56 files without integrity errors.
3. Open an existing collection and verify its covers and metadata.
4. End maintenance and resume any paused cron jobs.

## If something goes wrong

If checksums differ, upload the affected files and signed manifest again in binary mode. If problems persist, restore **the application files and database from the same backup point**.

If the interface remains inaccessible and you need to end maintenance, remove only `app/storage/maintenance.flag` using your hosting provider’s file manager.
