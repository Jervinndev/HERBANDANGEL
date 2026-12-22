## 1. PROJECT OVERVIEW
- System: Herb & Angel Motorshop (HAM), branch-aware inventory and service management.
- Stack: PHP 8+ / PDO, MySQL or MariaDB, Bootstrap 5 via CDN, vanilla JavaScript; Chart.js is used for dashboard charts.
- Theme: green; primary `#16A34A`, dark green `#14532D`.
- Roles/keys: Super Admin (`super_admin`), Admin (`admin`), Cashier (`cashier`), Mechanic (`mechanic`).

## 2. FOLDER MAP
- `./` — PHP web entry points, README, and Apache root rules.
- `.github/` — Copilot project instructions.
- `actions/` — POST action handlers included by `actions.php`; direct requests are denied.
- `assets/` — Static assets; also contains a legacy `.jpg.bak` file.
- `assets/css/` — Base theme/components, app layout, print rules, and module styles.
- `assets/css/modules/` — Page-specific stylesheets for modules with custom presentation.
- `assets/img/` — Shop logo.
- `assets/js/` — shared UI behavior and page-specific module scripts.
- `assets/js/modules/` — Dashboard, inventory, transfer, POS, and job interactions.
- `config/` — Runtime URL/database configuration; direct requests denied.
- `database/` — Main SQL schema and seed data; direct requests denied.
- `includes/` — Bootstrap, auth, helpers, menu, components, layouts; direct requests denied.
- `includes/functions/` — shared helpers grouped by responsibility; loaded through `includes/functions.php`.
- `includes/components/` — Shared sidebar, topbar, and flash output.
- `includes/layouts/` — Full role-specific HTML shells.
- `pages/` — Content-only routed page templates; direct requests denied.
- `reports/` — Report generation code.
- `reports/export/` — CSV exports; direct requests denied.
- `reports/lib/` — Shared printable-report helpers; direct requests denied.
- `reports/pdf/` — Printable report and receipt HTML; direct requests denied as direct URLs.
- `schema/` — Legacy `.php.bak` snapshots, not the active schema.
- `uploads/` — User-uploaded files.
- `uploads/parts/` — Part images uploaded by inventory actions.

## 3. WHERE IS WHAT
| If I need to... | Go to this file | Function/line |
|---|---|---|
| Route pages (`?page=...`) | `index.php`, `includes/menu.php` | `index.php:32-76`; `$page_routes` in `includes/menu.php:54`; default route is `dashboard`. |
| Route form actions (`module` + `action`) | `actions.php`, `actions/<module>.php` | `$actionRoutes` in `actions.php:19-45`; handlers validate `$modulePermissions` and switch on `$action`. |
| Change POS catalog, cart, discounts, or payment UI | `pages/pos.php`, `assets/js/modules/pos.js`, `assets/css/modules/pos.css`, `actions/pos.php` | Product/category queries are scoped to the user's branch; `pos.js` handles live filtering/cart; `sale_create` recalculates totals and validates branch stock server-side. |
| Change page whitelist and role access | `includes/menu.php`, `index.php` | `$menus` line 8; `$page_access` is derived at lines 49-52; router checks it at `index.php:56-59`. |
| Change role/module access | `includes/functions/access.php`, `database/schema.sql` | `can_use()` owns module fallback access; role defaults/permissions are seeded in schema at line 365. |
| Find shared PHP helpers | `includes/functions.php`, `includes/functions/` | `functions.php` is the aggregator loaded by `bootstrap.php`; helper implementations are split into `common.php`, `access.php`, `branch.php`, `activity.php`, `format.php`, `inventory.php`, and `assets.php` by responsibility. |
| Check branch scope | `includes/functions/branch.php`, action handlers | `branch_scope()` and `branch_filter()` are used by dashboard, inventory, POS history, reports, and activity views; `require_branch_match()` is used by inventory, POS, jobs, schedule, and user actions. Always retain resource-specific branch checks in handlers. |
| Login/session/logout | `login.php`, `includes/bootstrap.php`, `includes/auth.php`, `includes/functions/access.php`, `logout.php` | Login at `login.php:3-64`; session start/bootstrap at `bootstrap.php:4-49`; timeout/status at `auth.php:3-29`; shared signed-in user and role checks are in `functions/access.php`; logout is `logout.php`. |
| CSRF | `includes/functions/common.php`, form/action entry points | `csrf_token()`, `csrf_field()`, and `verify_csrf()` are shared request helpers; `actions.php` verifies CSRF before dispatching actions. |
| Connect to database/configure helpers | `config/config.php`, `includes/bootstrap.php`, `includes/functions.php`, `includes/functions/` | Config defines `BASE_PATH`/`BASE_URL`; PDO setup is in `bootstrap.php`; bootstrap loads `functions.php`, which requires the focused helper files. |
| Flash, pagination, validation | `includes/functions/common.php`, `includes/components/flash.php`, `assets/js/modules/inventory.js`, `assets/js/modules/pos.js` | `flash()`/`take_flash()` and `post_string()`/`post_int()`/`post_amount()` are in `common.php`; client-side table page size is 25 in the inventory/POS module scripts. No reusable server-side pagination helper: NOT YET IMPLEMENTED. |
| Change sidebar menu per role | `includes/menu.php`, `includes/components/sidebar.php` | `$menus` line 8; sidebar filters items against `$page_access` and `can_use()` at `sidebar.php:7-20`. |
| Change role layout shell or page asset loading | `includes/layouts/superadmin.php`, `includes/layouts/admin.php`, `includes/layouts/cashier.php`, `includes/layouts/mechanic.php`, `includes/functions/assets.php` | Role map is `index.php:32-37`; `render_page_assets()` loads shared and existing module assets with `filemtime()` versions. |
| Change receipt, PDF-style report, or Excel-compatible export | `reports/pdf/receipt.php`, `reports/pdf/sales.php`, `reports/pdf/stock.php`, `reports/pdf/jobs.php`, `reports/export/sales.php`, `reports/export/stock.php`, `reports/export/jobs.php` | Router dispatch is `index.php:8-29`; shared print helpers are `reports/lib/pdf-base.php`. Reports are printable HTML/browser “Save as PDF”; server-generated PDF files: NOT YET IMPLEMENTED. |
| Change database schema/migration | `database/schema.sql`, `includes/bootstrap.php` | Schema/seed starts at `schema.sql:1`; only automatic compatibility migration is `parts.image_path` at `bootstrap.php:34-46`. Migration framework: NOT YET IMPLEMENTED. |

Action map (`actions.php`): inventory=`part_create`, `part_update`, `stock_move`; transfers=`transfer_request`, `transfer_approve`, `transfer_reject`; pos=`sale_create`, `sale_void`; customers=`customer_create`; credits=`credit_payment`; jobs=`job_create`, `job_status`, `service_create`, `service_toggle`, `service_update`; schedule=`appointment_create`, `appointment_status`; users=`user_create`, `user_update`, `user_toggle`, `branch_create`, `branch_toggle`, `branch_update`, `permissions_save`.

Shared helper map:
- `includes/functions/common.php` — HTML escaping, redirects, flash messages, CSRF, and POST value validation used across pages and actions.
- `includes/functions/access.php` — current user, role checks, module permissions, and `require_module()` used by the router, layouts, pages, reports, and actions.
- `includes/functions/branch.php` — branch filters and branch ownership checks shared by dashboard, inventory, sales, jobs, schedule, reports, users, and their actions.
- `includes/functions/activity.php` — activity logging used by login/logout and mutation handlers.
- `includes/functions/format.php` — money, status badge, and page-heading helpers used by routed page templates and receipts.
- `includes/functions/inventory.php` — inventory-row setup and FIFO costing shared by inventory, POS, jobs, and transfer action handlers.
- `includes/functions/assets.php` — versioned CSS/JS loading called by role layouts and the legacy header/footer.

## 4. REQUEST FLOW
- Opening a routed page: `index.php` -> `includes/bootstrap.php` -> `config/config.php` -> session/PDO setup -> `includes/functions.php` aggregator -> `includes/functions/*.php` helper groups -> `includes/auth.php` -> login check -> `includes/menu.php` route and `$page_access` checks plus `can_use()` -> role layout -> sidebar/topbar/flash -> `pages/<mapped-file>.php`.
- `index.php` handles `?report=receipt|export|pdf` before normal page routing. Export/PDF types are limited to `sales`, `stock`, `jobs`; report access uses `require_module('reports')`.
- Unknown page slugs render 404 in the layout; known but unauthorized pages render 403 in the layout.
- Submitting a form: page form -> `actions.php` -> `includes/bootstrap.php` -> signed-in and POST checks -> `verify_csrf()` -> `$allowedModules`/`$actionRoutes` validation -> `require_module()` -> `actions/<module>.php` -> handler-level validation/role/branch checks and database writes -> flash -> redirect to a whitelisted `return_page`.
- Successful POS checkout is an exception to the usual return redirect: `actions/pos.php` redirects to `index.php?report=receipt&id=...`.
- Password recovery is outside the role layout: `forgot-password.php` -> `reset-password.php`; logout is `logout.php`.

## 5. DESIGN MAP
- CSS files:
  - `assets/css/base.css`: light/dark theme variables and shared buttons, cards, tables, forms, and badges.
  - `assets/css/layout.css`: shared app shell, topbar, page content, footer, and responsive layout.
  - `assets/css/components/sidebar.css`: all sidebar appearance, navigation, and responsive/offcanvas rules.
  - `assets/css/print.css`: receipt and print-only rules.
  - `assets/css/pages/auth.css`: login and password recovery page styles.
  - `assets/css/modules/`: page-specific styles, including `dashboard.css`, `inventory.css`, `transfers.css`, `pos.css`, `pos-history.css`, `jobs.css`, `customers.css`, `credits.css`, `schedule.css`, `reports.css`, `users.css`, `permissions.css`, `branches.css`, `help.css`, `error.css`, and `receipt-customizer.css`. Keep reusable styles in shared files.
- JavaScript files:
  - `assets/js/app.js`: shared theme selection/transitions, sidebar toggle, flash helper, delete confirmation, and `appFetch()` with the CSRF header.
  - `assets/js/theme-init.js`: applies the saved or system theme before page styles render.
  - `assets/js/modules/dashboard.js`: dashboard charts.
  - `assets/js/modules/inventory.js`: stock movement field behavior and inventory search/pagination.
  - `assets/js/modules/transfers.js`: transfer item rows.
  - `assets/js/modules/pos.js`: POS catalog/cart/payment and sales-history search.
  - `assets/js/modules/jobs.js`: job part rows.
  - Role layouts call `render_page_assets()` from `includes/functions/assets.php` through the `includes/functions.php` aggregator; it loads base/layout/component/print CSS and shared JS, then loads a module file only when it exists. The `sales` view uses `pos-history.css`, and the `customers` view also loads `credits.css`. Local assets use `filemtime()` cache versions. Bootstrap bundle, Bootstrap Icons, and Chart.js remain CDN dependencies.
- Logo: `assets/img/logo.png`.
- Theme variables in `base.css`: Light, Dark, and System preferences use `ham-theme-preference` in localStorage; shared tokens include `--green`, `--dark-green`, `--surface`, and text/border colors.
- Sidebar: edit `assets/css/components/sidebar.css`; navigation and the icon-only sidebar toggle markup are in `includes/components/sidebar.php`.
- Topbar: edit `assets/css/layout.css` for the app shell and responsive layout, `assets/css/components/topbar.css` for profile-menu controls, and `includes/components/topbar.php` for the profile, theme, and management menu.
- Buttons, tables, cards, forms: edit shared component rules in `base.css`.
- Dashboard chart sizing: `assets/css/modules/dashboard.css`; chart setup/data handoff: `assets/js/modules/dashboard.js` and `pages/dashboard.php`.
- Inventory images: `assets/css/modules/inventory.css`; stock form/search behavior: `assets/js/modules/inventory.js`.
- Transfer and job item rows: `assets/css/modules/transfers.css` and `assets/css/modules/jobs.css`; interactions are in the matching module JS files.
- POS cards, category chips, order panel, quantity controls, and mobile cart bar: `.pos-*` rules in `assets/css/modules/pos.css`; behavior in `assets/js/modules/pos.js`.
- Print/receipt: edit `assets/css/print.css`; report HTML helpers are in `reports/lib/pdf-base.php`.
- Login/recovery pages: `.login-page`, `.login-card` in `assets/css/pages/auth.css`; markup in `login.php`, `forgot-password.php`, `reset-password.php`.

## 6. HOW TO ADD A NEW MODULE
1. Add a content-only page at `pages/<module>.php`; keep the `BASE_PATH` direct-access guard and do not add a document shell.
2. Add the route metadata to `$page_routes` in `includes/menu.php`; the mapped `file` must exist under `pages/`.
3. Add the role menu item(s) to `$menus` in `includes/menu.php`; `$page_access` is derived from these menus.
4. Add/adjust the module's fallback role list in `can_use()` in `includes/functions/access.php`; update `role_permissions` seed/configuration where required.
5. Add form `module`/`action` mapping to `$allowedModules` and `$actionRoutes` in `actions.php`; implement or extend `actions/<module>.php` and enforce `require_module()` plus action-specific checks.
6. Put module styles in `assets/css/modules/<module>.css` and interactions in `assets/js/modules/<module>.js`; `render_page_assets()` conditionally loads existing module assets. Keep shared behavior in `assets/js/app.js`.
7. Add tables/keys/foreign keys/seeds in `database/schema.sql`; add a guarded one-time compatibility migration in `includes/bootstrap.php` if existing installations need it. There is no migration runner.
8. For exports, update `index.php` `$reportTypes`, add `reports/export/<type>.php`, and expose a link in `pages/reports.php`; for printable output add `reports/pdf/<type>.php` using `reports/lib/pdf-base.php`.

## 7. HOW TO ADD A NEW ROLE OR CHANGE PERMISSIONS
- Add role row and default `role_permissions` rows in `database/schema.sql`.
- Add its page menu in `includes/menu.php`; `$page_access` is generated from `$menus`.
- Add role key to the `$roleLayouts` map in `index.php` and create `includes/layouts/<role>.php`.
- Update `can_use()`, `is_owner()`/`can_manage()` only if the intended policy requires it (`includes/functions/access.php`).
- Review role-specific user creation/list/edit restrictions in `actions/users.php` and `pages/users.php`.
- If the Super Admin permission UI should configure a module, update `$configurableModules` in `actions/users.php`; the current `permissions` page case in `pages/users.php` is not present in `$page_routes`/menus: NOT YET IMPLEMENTED as a routed page.
- `includes/auth.php` checks session timeout and active user/branch; it is not the role authorization table.

## 8. DATABASE
Main schema: `database/schema.sql` (25 tables). Branch-bearing records use `branch_id`, `from_branch_id`, or `to_branch_id`; detail tables inherit scope through their parent foreign keys. Customers, motorcycles, suppliers, parts, roles, and permissions are global in the current schema.

| Table | Key columns / relationships |
|---|---|
| `branches` | `id`, unique `code`, active flag; parent for branch-scoped records. |
| `roles` | `id`, unique `role_key`; referenced by `users` and `role_permissions`. |
| `role_permissions` | Composite PK `role_id,module_key`; `can_access`; FK to `roles`. |
| `users` | `id`, nullable `branch_id`, `role_id`, `email`, `password_hash`; branch/role FKs. NULL branch is used for Super Admin. |
| `customers` | `id`, name/contact fields; global, no `branch_id`. |
| `motorcycles` | `id`, `customer_id`, plate/make/model; FK to customers. |
| `suppliers` | `id`, contact fields, active flag; referenced by parts. |
| `parts` | `id`, unique `sku`/nullable `barcode`, `supplier_id`, prices, reorder level, image path; catalog is global. |
| `branch_inventory` | Composite PK `branch_id,part_id`, `quantity`; branch/part FKs. |
| `inventory_batches` | `id`, `branch_id`, `part_id`, remaining quantity, cost, received time; FIFO index. |
| `stock_movements` | `id`, `branch_id`, `part_id`, `user_id`, movement type/quantity/cost/reference. |
| `stock_transfers` | `id`, `from_branch_id`, `to_branch_id`, requester/reviewer, status. |
| `stock_transfer_items` | Composite PK `transfer_id,part_id`, quantity. |
| `stock_transfer_history` | `transfer_id`, `user_id`, status, notes, timestamp. |
| `services` | `id`, nullable `branch_id` (NULL means shared), price/duration/warranty. |
| `job_orders` | `id`, `branch_id`, customer/motorcycle/creator/mechanic IDs, status/totals/schedule. |
| `job_order_services` | `job_order_id`, nullable `service_id`, description/price/warranty snapshot. |
| `job_order_parts` | `job_order_id`, `part_id`, quantity/price. |
| `appointments` | `branch_id`, customer/motorcycle/mechanic/job IDs, scheduled time/status. |
| `transactions` | `branch_id`, cashier/customer IDs, receipt number, totals/payment/status. |
| `transaction_details` | `transaction_id`, `part_id`, quantity, unit price/cost, line total. |
| `credits` | Unique `transaction_id`, `customer_id`, balance/due date/status. |
| `credit_payments` | `credit_id`, `received_by`, amount/notes. |
| `activity_logs` | Nullable `user_id`/`branch_id`, action/entity/details/IP. |
| `password_resets` | `user_id`, unique `token_hash`, expiry/used timestamp. |

`database/schema.sql` drops/recreates these tables when re-imported; do not re-import into a database whose data must be retained.

## 9. SECURITY RULES
- Use PDO prepared statements for variable SQL values; keep SQL identifiers and `ORDER BY` choices fixed or explicitly allowlisted.
- Validate the module/action/page/type before including files. Build includes only from `$page_routes`, `$actionRoutes`, or the report type allowlist, never raw request strings.
- Keep CSRF fields on state-changing forms and call `verify_csrf()` on POST handlers.
- Enforce `can_use()`/`require_module()`, action-specific role checks, object ownership, and branch scope on the server; hidden menu items are not authorization.
- Use `branch_scope()` from `includes/functions/branch.php` for branch-filtered queries and `require_branch_match()` for submitted branch IDs; verify the specific record’s branch for updates/payments.
- Escape HTML with `e()`; keep CSV formula-injection protection used by report exports.
- Preserve password hashing/verification, expiring hashed reset tokens, session regeneration, and inactive account/branch checks.
- Keep upload validation in `actions/inventory.php` (MIME, 3 MB limit, generated filename); do not trust browser-provided paths or MIME types.
- Keep sensitive folders and `.bak` files inaccessible as configured by `.htaccess`.

## 10. CODING CONVENTIONS
- Use lowercase file and directory names.
- Use `BASE_URL` for application links/assets and `BASE_PATH` for application includes; entry scripts use `__DIR__` to load bootstrap.
- Add a brief file-header comment to new PHP modules; keep new code focused and reuse helpers from the matching `includes/functions/` group (`common`, `access`, `branch`, `format`, or `inventory`). Add shared helpers to the focused file and register any new helper file in `includes/functions.php`.
- Pages are content-only templates; layouts own `<html>`, `<head>`, shared navigation, and scripts.
- Follow existing PHP 8 typing, PDO, HTML escaping, and Bootstrap/component patterns. Existing `pages/jobs.php` and `pages/users.php` are large; do not copy their monolithic style into new modules.

## 11. MODULE STATUS
| Module | Status | Current implementation |
|---|---|---|
| Dashboard | DONE | Branch-aware KPIs and Chart.js sales/parts charts in `pages/dashboard.php`. |
| Inventory | DONE | Catalog, branch stock, part view/edit details, movement log, part creation, FIFO batches, and uploads. |
| Transfers | DONE | Branch requests, owner approve/reject, history, atomic stock updates. |
| POS | DONE | Cashier and Admin POS; branch-filtered catalog, live name/SKU/barcode search and category chips, stock-limited responsive cart, amount/percent discounts, cash/credit validation, server-recomputed checkout, and receipt. |
| Customers | DONE | Customer profiles, motorcycles, purchase/service links subject to page access. |
| Credits | DONE | Credit list/payment UI is a `credits` route rendered by `pages/customers.php`; handler is `actions/credits.php`. |
| Jobs | DONE | Create/assign jobs, branch/mechanic queue, parts usage, status transitions, warranty. Service-catalog view code exists under `case 'services'` but has no active route: NOT YET IMPLEMENTED through the current router. |
| Schedule | DONE | Appointment list/create/status with branch and mechanic checks. |
| Reports | DONE | Branch-scoped sales/stock/jobs CSV and printable HTML reports. Native server PDF generation: NOT YET IMPLEMENTED. |
| Users | PARTIAL | User and branch CRUD are routed; activity/permissions page cases exist in `pages/users.php` but those slugs are absent from `$page_routes` and menus. |
| Help | DONE | FAQ content in `pages/help.php`. |

## 12. CHANGELOG
- Restyled cashier/Admin POS with branch-filtered catalog, live search/categories, stock-limited cart, discount/payment controls, and a responsive mobile orders panel.
- Split shared, layout, print, and module CSS/JS assets; role layouts now load versioned assets through `render_page_assets()`.
- Split PHP helpers into responsibility-based files under `includes/functions/`; `includes/functions.php` remains the bootstrap aggregator.
