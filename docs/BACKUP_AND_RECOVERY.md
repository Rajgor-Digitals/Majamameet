# MajamaMeet – Database Backup & Recovery Guide

This guide covers safe, practical backups and recovery for both **local XAMPP development** and **InfinityFree shared hosting**.

> **Never commit `.sql` backups, `db_config.php`, `mail_config.php`, or `app_config.php` to GitHub.**

---

## 1. What Must Be Backed Up

| Asset | Why It Matters | Included in Git? |
|---|---|---|
| `users` table | User accounts, emails, verification, password hashes, soft-delete flags | No |
| `events` table | Hosted events, codes, dates, venues, capacities, cover paths | No |
| `event_participants` table | Registrations, approvals, group guests, ticket IDs, check-in timestamps | No |
| `rate_limits` table | **Structure only** (ephemeral throttle counters can start empty on restore) | No |
| `uploads/` images | Event cover banners (`.jpg`, `.jpeg`, `.png`, `.webp`) | No (except `uploads/.htaccess`) |
| `DataBaseConn/db_config.php`, `mail_config.php`, `app_config.php` | Private runtime configuration | No (**store in a password manager**, not in SQL dumps) |

---

## 2. Local XAMPP Backup Procedure

Run the CLI-only helper (saves outside the project webroot, never exposes DB passwords):

```powershell
C:\xampp\php\php.exe c:\Majamameet\DataBaseConn\backup_local.php
```

By default, backups are saved to `C:\MajamaMeet_Backups\majamameet_local_YYYY-MM-DD_HHMMSS.sql`.

To choose a different folder outside `c:\Majamameet\`:

```powershell
C:\xampp\php\php.exe c:\Majamameet\DataBaseConn\backup_local.php --dir="D:\Backups\MajamaMeet"
```

- Existing backups are **never overwritten or deleted automatically**.
- Opening `backup_local.php` in a browser is blocked with **HTTP 403 Forbidden**.

---

## 3. InfinityFree Production Database Backup (phpMyAdmin)

InfinityFree's free plan does not include SSH, cron jobs, or remote MySQL access. Take manual backups via phpMyAdmin:

1. Log in to InfinityFree **Control Panel (vPanel)** → **phpMyAdmin**.
2. Select your production database.
3. Click **Export** → choose **Custom**.
4. Format: **SQL**.
5. Under **Tables**, keep **Structure + Data** checked for `users`, `events`, and `event_participants`. For `rate_limits`, export **Structure only**.
6. Under **Object creation options**, check **Add `DROP TABLE` statement**.
7. Click **Export** to download the `.sql` file directly to your computer (never upload it into `htdocs/`).

---

## 4. Backing Up `uploads/` via FTP

1. Connect to your InfinityFree account with **FileZilla** (or your FTP client).
2. Download `htdocs/uploads/` (or your site's `uploads/` folder) to a dated local folder, e.g. `MajamaMeet_Backups/uploads_YYYY-MM-DD/`.
3. Keep `uploads/.htaccess` backed up with your code repository.

---

## 5. Secure Storage, Encryption & Retention

- **Encrypt cloud copies:** Before uploading a `.sql` dump or `uploads/` archive to Google Drive / OneDrive, compress it into a password-protected **7-Zip (`.7z`) AES-256** archive (store the password in your password manager).
- **Recommended schedule:**
  - **Weekly:** Full DB export + changed `uploads/` images.
  - **Always before:** Running any migration SQL, deploying major changes, or hosting a major event.
- **Recommended retention:**
  - Last **7** pre-change/daily snapshots
  - Last **4** weekly backups (1 month)
  - Last **3** monthly backups (3 months)

---

## 6. Pre-Migration & Pre-Major-Event Checklist

- [ ] Export a fresh production DB backup via phpMyAdmin and verify the file size is > 0 bytes.
- [ ] Download a copy of `uploads/` if new event covers were added.
- [ ] Confirm your backup is saved **outside** `htdocs/` and `c:\Majamameet\`.
- [ ] Verify the migration SQL (if any) on local XAMPP first.
- [ ] Keep `db_config.php`, `mail_config.php`, and `app_config.php` backed up in your password manager.

---

## 7. Local Restoration & Safe Restoration Testing

**Always test restores on a separate temporary database first — never overwrite production or your active local database during a test.**

1. In local phpMyAdmin (or MySQL CLI), create a temporary database named `majamameet_restore_test`.
2. Import your `.sql` backup into `majamameet_restore_test`.
3. Verify:
   - All 4 tables exist (`users`, `events`, `event_participants`, `rate_limits`).
   - Indexes exist (`idx_events_host_deleted_date`, `idx_ep_event_status_deleted`, `unique_ticket_id`).
   - Row counts match expectations.
4. Once verified, drop `majamameet_restore_test` cleanly.

---

## 8. Recovery After Accidental Deletion or Hosting Failure

- **Single deleted event / user / registration:** Because MajamaMeet uses soft deletes (`is_deleted = 1`), records are still in the database and can be inspected/restored safely via phpMyAdmin (`UPDATE ... SET is_deleted = 0, deleted_at = NULL`).
- **Corrupted or dropped database (InfinityFree):**
  1. Create a fresh database in vPanel if needed.
  2. Export a snapshot of the broken DB first (for investigation).
  3. Open **phpMyAdmin → Import** and upload your latest verified `.sql` (or `.sql.gz`) backup.
  4. Re-upload `uploads/` via FTP if missing.
  5. Update `DataBaseConn/db_config.php` if DB host/name/user changed.
  6. Smoke-test login, event listing, participant list, ticket view, and QR scanner.
