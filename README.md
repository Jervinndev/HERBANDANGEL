# Herb & Angel Motorshop (HAM)

Branch-aware inventory and service management built with PHP 8+, PDO, MySQL, Bootstrap 5, and vanilla JavaScript. All browser data operations pass through PHP; database credentials stay server-side.

## Requirements

- XAMPP for Windows with Apache, PHP 8.1+ and MySQL/MariaDB
- A modern browser with internet access for the Bootstrap, Chart.js, and Google Fonts CDN assets (the application itself runs locally)

## Install on XAMPP

For Hostinger deployment, follow [HOSTINGER-DEPLOYMENT.md](./HOSTINGER-DEPLOYMENT.md).

1. Copy the project folder to `C:\xampp\htdocs\HERBANDANGE MOTORSHOP`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`, select **Import**, choose `database/schema.sql`, and run it. The script creates the `ham_motorshop` database with the required branches, roles, permissions, and demo users; inventory and other business records start empty. **Importing it again drops/recreates the application tables.**
4. If your local MySQL settings differ from the defaults, update `config/config.php` or set `HAM_DB_HOST`, `HAM_DB_PORT`, `HAM_DB_NAME`, `HAM_DB_USER`, and `HAM_DB_PASS` in the PHP/Apache environment.
5. Open `http://localhost/HERBANDANGE%20MOTORSHOP/login.php`.

The included demo password for all demo users is `password`. Change these passwords immediately after setup. Demo accounts:

| Role | Email | Branch |
|---|---|---|
| Super Admin | `owner@ham.local` | All branches |
| Admin | `admin@ham.local` | Dalig Main |
| Cashier | `cashier@ham.local` | Dalig Main |
| Mechanic | `mechanic@ham.local` | Dalig Main |
| Admin | `eastadmin@ham.local` | Binangonan East |
| Cashier | `eastcashier@ham.local` | Binangonan East |
| Mechanic | `eastmechanic@ham.local` | Binangonan East |

## Modules

- Role-aware dashboard with branch selector and sales/parts charts
- Per-branch catalog and stock levels, stock-in/out logs, low-stock indicators, and FIFO inventory batches
- Transfer request/approval history; approval moves stock between branches atomically
- POS with product search/barcode search, server-side price/stock validation, discount, cash/change, customer credit, and printable receipts
- Customer profiles, motorcycles, credit balances, partial payments, and due-date status
- Service catalog, job queue/status workflow, mechanic assignment, warranty dates, and appointment schedule
- Branch-scoped sales, inventory, and job exports as Excel-compatible CSV and browser print-to-PDF
- Branch/user management, configurable module permissions, account activation, audit history, password reset flow, and FAQ

## Security and operations

- Use HTTPS for any deployment beyond localhost. Set a strong MySQL password and avoid exposing phpMyAdmin publicly.
- Sessions use HTTP-only, SameSite cookies, strict session IDs, CSRF tokens on state-changing forms, and a 30-minute inactivity timeout.
- Prepared PDO statements, HTML output escaping, server-side authorization, and transaction boundaries protect data changes.
- Password reset messages use PHP `mail()`. Configure and verify the PHP mail transport in XAMPP (`php.ini` SMTP/sendmail settings) before relying on password recovery. Set `HAM_BASE_URL` to the exact public application URL for production reset links. Reset links expire in one hour.
- CSV downloads open in Excel. The print-friendly reports can be printed or saved as PDF from the browser’s print dialog.
- A Bluetooth barcode scanner that works as a keyboard can scan into the focused POS or inventory search field. POS scans add an exact barcode/SKU match to the order; inventory scans filter the branch stock list but do not change stock. Stock changes still require a stock movement.
- Pair a Bluetooth receipt printer with the cashier device and select it in the browser's print dialog. The app uses standard browser printing and does not connect directly to Bluetooth devices.
- Configure regular encrypted database backups. Treat the provided sample data and credentials as development-only.

## Project map

```text
assets/
  css/app.css
  img/logo.png
  js/app.js
config/config.php
database/schema.sql
includes/
  auth.php
  bootstrap.php
  footer.php
  functions.php
  header.php
actions.php
actions/
  auth.php
  inventory.php
  transfers.php
  pos.php
  customers.php
  credits.php
  jobs.php
  schedule.php
  users.php
pages/
  dashboard.php
  inventory.php
  transfers.php
  pos.php
  customers.php
  jobs.php
  schedule.php
  reports.php
  users.php
  help.php
reports/
  export/
    sales.php
    stock.php
    jobs.php
  lib/
    pdf-base.php
  pdf/
    sales.php
    stock.php
    jobs.php
    receipt.php
export.php
forgot-password.php
index.php
login.php
logout.php
print-report.php
receipt.php
reset-password.php
```
