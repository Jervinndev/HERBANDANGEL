# Hostinger Deployment Guide

This guide covers deploying Herb & Angel Motorshop (HAM) to Hostinger shared hosting. The repository is configured with local XAMPP defaults, so complete the production setup below before using it with real shop data.

## 1. Prepare the Hostinger website

1. Sign in to Hostinger hPanel and add/connect your domain under **Websites**. Wait for the domain and DNS to become active.
2. Open the website's PHP settings and select PHP 8.1 or newer. Confirm that PDO MySQL (`pdo_mysql`) is enabled.
3. Enable SSL for the domain in hPanel. Use the HTTPS URL when configuring the app.

## 2. Create a production database

1. In hPanel, open **Databases** and create a MySQL database and database user. The exact menu labels can vary by hPanel version.
2. Grant the user access to the database.
3. Copy the database host, database name, username, and password shown by hPanel. Hostinger commonly adds an account prefix to the name and username; use the exact values shown, not the local defaults in this project.
4. Keep these values private. Do not send them in chat, add them to this guide, or commit them to GitHub.

The database credentials are separate from the HAM app login accounts in section 7.

## 3. Upload the project

1. In hPanel File Manager (or using SFTP), open the document root assigned to your domain, usually `public_html`.
2. Upload the project files and folders so that `index.php` and `config/` are directly inside the document root. Avoid leaving them one folder deeper, such as `public_html/HERBANDANGEL/index.php`, unless you intend to use that subfolder as the app URL.
3. Include hidden files and folders, especially the root `.htaccess` and the `.htaccess` files inside protected folders. Do not upload the `.git` folder.
4. Confirm that `uploads/parts` exists and is writable by PHP if you will upload part images. Use the hosting provider's recommended permissions; do not set permissions to `777`.

For a subfolder installation, the public URL will include that folder, for example `https://example.com/motorshop`. For a root installation, it will be `https://example.com`.

## 4. Import the schema into the new database

> **Warning:** `database/schema.sql` drops and recreates the HAM tables. Import only into a newly created, empty database. Re-importing it into a database with shop data will delete those tables and their data.

1. Open the database's phpMyAdmin from hPanel.
2. Select the new, empty Hostinger database.
3. Make a temporary copy of `database/schema.sql` on your computer. In that copy, remove the first two SQL statements:

   ```sql
   CREATE DATABASE IF NOT EXISTS ham_motorshop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   USE ham_motorshop;
   ```

   Keep the rest of the schema intact. This lets phpMyAdmin import into the already-selected Hostinger database, whose name may have a required account prefix.
4. Use phpMyAdmin's **Import** tab to import the edited copy.
5. After import, check that the HAM tables were created successfully. Do not re-import the schema to fix a problem if the database already contains real data.

## 5. Configure the production URL and database

`config/config.php` currently falls back to local XAMPP settings (`localhost`, database `ham_motorshop`, MySQL user `root`, and an empty password). Those defaults are not suitable for Hostinger.

Preferred: if your hosting plan provides a supported way to set PHP environment variables, configure these on the server:

- `HAM_BASE_URL` — the public HTTPS URL, with no trailing slash (include the subfolder if applicable)
- `HAM_DB_HOST` — exact database host from hPanel
- `HAM_DB_PORT` — database port from hPanel, usually `3306`
- `HAM_DB_NAME` — exact prefixed database name from hPanel
- `HAM_DB_USER` — exact prefixed database username from hPanel
- `HAM_DB_PASS` — database password from hPanel

If environment variables are not available, edit the fallback values in `config/config.php` on the Hostinger server only. Change `base_url` and the `db` values to the exact values from your domain and hPanel. Do not commit that server-only file with real credentials to GitHub. Never leave the production database configured as `root` with a blank password.

For example, the URL value should be shaped like `https://your-domain.example` or `https://your-domain.example/motorshop`; replace it with your actual URL. Do not put database credentials in the URL or in this guide.

## 6. Check the first deployment

1. Visit `https://your-domain.example/login.php` (or the matching subfolder URL).
2. Sign in using a demo account from section 7, then immediately change or disable demo credentials before real operations.
3. Check that the dashboard, inventory, POS, jobs, and reports load without PHP or database errors.
4. In a test setup, verify image upload, checkout, and receipt printing. Do not create test sales or import/reset schema in a live database.
5. Verify the app URL uses HTTPS and that password-reset email works before relying on account recovery. The app's reset flow requires working server mail configuration.
6. Configure regular, protected database backups in hPanel and test restoring a backup to a separate test database.

## 7. HAM app login accounts

The schema seeds demo accounts; their login names are email addresses. The demo password for all of them is `password`, as documented in [README.md](./README.md).

| Role | Demo email |
|---|---|
| Super Admin | `owner@ham.local` |
| Admin | `admin@ham.local` |
| Cashier | `cashier@ham.local` |
| Mechanic | `mechanic@ham.local` |
| Admin | `eastadmin@ham.local` |
| Cashier | `eastcashier@ham.local` |
| Mechanic | `eastmechanic@ham.local` |

These are development/demo credentials, not Hostinger credentials. Do not keep the shared demo password on a public production website. Change or disable the demo accounts before entering real customer or business data. Password recovery depends on the server's email configuration.

## Is the project ready?

The project has local configuration and PHP syntax checks, but it has not been deployed or tested against your Hostinger account, domain, or database. It is not production-ready until you complete the Hostinger configuration, import the schema into a fresh database, replace/disable demo credentials, and verify the site using the checklist above.
