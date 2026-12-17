# MIMI JOKI

Landing page React/Vite with a live MySQL service catalog, PHP 8 customer accounts, order submission, protected uploads, payment verification, revisions, and order discussions.

## Requirements

- Node.js 20+
- PHP 8.1+
- MySQL/MariaDB
- PHP extensions `pdo_mysql` and `fileinfo`
- PHP OpenSSL extension for encrypted SMTP credentials
- Composer for PHPMailer
- Apache 2.4 with `mod_authz_core` and `mod_rewrite` enabled for deployment; the `.htaccess` rules protect private storage

The PHP executable used by the local web server must have the `pdo_mysql` and `fileinfo` extensions enabled. Check with `php -m`; if the `PDO drivers` list does not include `mysql`, use a PHP installation that includes `pdo_mysql` (for example, `C:\xampp\php\php.exe`).

## Database setup

1. Start MySQL/MariaDB and import `database.sql` using phpMyAdmin or the MySQL client.
   When updating an existing installation, run `migrations/001_order_quotes.sql` once before deploying the updated PHP pages. Import the updated schema as well to create the `audit_logs` and `testimonials` tables and seed the social-contact settings. Existing site-contact settings are preserved when the new defaults are seeded.
2. Set `MIMI_DB_HOST`, `MIMI_DB_PORT`, `MIMI_DB_NAME`, `MIMI_DB_USER`, and `MIMI_DB_PASS` in the PHP/Apache process environment. Local XAMPP on this computer uses port `3307` because another MySQL Server already owns port `3306`; use `MIMI_DB_PORT=3306` for other installations as appropriate. The local defaults (`127.0.0.1`, database `mimi_joki`, user `root`, and an empty password) work only when they match your MySQL installation; other local MySQL servers often require the password configured during installation. Set `MIMI_ENV=production` with a dedicated database account and non-empty password in production; the app rejects the local root/blank-password defaults there.
3. Optionally set `MIMI_BASE_PATH` when installing under a subfolder (for example, `/mimi-joki`). In production, session cookies are always marked Secure and the site should use HTTPS. Set `MIMI_COOKIE_SECURE=1` in development when HTTPS terminates at a trusted proxy outside PHP.
4. Create the first Super Admin with a password hash. Generate one with `php -r "echo password_hash('your-strong-password', PASSWORD_DEFAULT), PHP_EOL;"`, then insert the returned hash:

   ```sql
   INSERT INTO users (full_name, email, whatsapp, password_hash, role, is_active)
   VALUES ('Owner MIMI JOKI', 'owner@example.com', '6280000000000', 'PASTE_HASH_HERE', 'super_admin', 1);
   ```

No default account or plaintext password is included.

## Super Admin controls

After signing in, use the Super Admin navigation to:

- Edit the public landing page copy, brand name, logo/poster, and validated theme colors at `superadmin/website_editor.php`.
- Add and edit service categories/packages at `superadmin/catalog.php`.
- Create as many individual Admin accounts as needed, and activate or deactivate them at `superadmin/admins.php`. Admin passwords must be 12–72 characters; use a unique password and share it with each person privately.
- Review customer accounts and activate or deactivate them at `superadmin/users.php`.
- Manage orders, payment verification, assignment, social contacts, testimonials, email, and audit history from the existing Super Admin pages.

Logo and poster uploads accept JPG/PNG up to 10 MB and are stored under the protected `storage` directory; the public media endpoint only serves the selected image assets.

## Run locally

Install the JavaScript dependencies once:

```powershell
npm install
```

Install the PHP mail dependency from the project folder:

```powershell
composer install
```

### VS Code workspace

Open the repository folder in VS Code. The workspace settings improve navigation and readability for PHP, TypeScript/React, CSS, JSON, and Markdown; recommended extensions add PHP/SQL language support and optional debugging/formatting. Select **Install Workspace Recommended Extensions** from the Extensions view to install them.

Use **Terminal → Run Task** to start the PHP backend (`MIMI JOKI: Start PHP backend`), start Vite (`MIMI JOKI: Start Vite frontend`), or build the frontend. The local database and application environment variables still need to be configured as described below.

Generate a private encryption key once for the Gmail App Password and keep it outside source control. Reuse this same key whenever you start PHP:

```powershell
$env:MIMI_APP_KEY = php -r "echo bin2hex(random_bytes(32));"
```

In one PowerShell terminal, configure the database variables and start the PHP server. Enter the local MySQL password at the prompt; it is not shown while typing and is not stored in the repository:

```powershell
$env:MIMI_DB_HOST = '127.0.0.1'
$env:MIMI_DB_PORT = '3307'
$env:MIMI_DB_NAME = 'mimi_joki'
$env:MIMI_DB_USER = 'root'
$dbPassword = Read-Host 'MySQL password for MIMI_DB_USER' -AsSecureString
$env:MIMI_DB_PASS = (New-Object System.Net.NetworkCredential('', $dbPassword)).Password
$env:MIMI_APP_KEY = 'paste-the-saved-64-character-key-here'
& 'C:\xampp\php\php.exe' -S 0.0.0.0:8000 -t . php-dev-router.php
```

Use a PHP executable with `pdo_mysql` enabled. If you use a different local database username or database name, update the corresponding variables above. To use a local MySQL account with no password, press Enter at the password prompt.

In a second terminal, start Vite:

```powershell
npm run dev
```

Open `http://localhost:3000`. PHP routes are proxied to `127.0.0.1:8000`. The development router blocks direct requests to `config`, `includes`, and `storage`; do not serve the private storage directory from another web server.

### Test on Android

1. Connect the phone and computer to the same trusted Wi-Fi network.
2. Keep the PHP server running on `0.0.0.0:8000`, then find the computer's Wi-Fi IPv4 address with `ipconfig`.
3. Open `http://<computer-ipv4>:8000` on the phone (for example, `http://192.168.1.20:8000`). This serves the built website and its PHP/database routes.
4. If the phone cannot connect, check that Windows Firewall permits PHP on the private network. Do not expose this development server on public Wi-Fi or the internet.

For an invited remote partner, use a temporary HTTPS tunnel to a separately configured test database and storage directory. Set both `MIMI_PREVIEW_USER` and `MIMI_PREVIEW_PASS` on the PHP process to require HTTP Basic authentication; keep the tunnel process running only while testing, then stop it to invalidate the public URL. Never tunnel the normal local database or the local `storage` directory.

## Deploy with Apache

1. Point the Apache document root at this project folder and enable `.htaccess` overrides.
2. Ensure `pdo_mysql` and `fileinfo` are enabled in the Apache PHP configuration and the database environment variables are set for the Apache process. If the hosting control panel does not support PHP environment variables, copy `config/hosting.example.php` to `config/hosting.php`, replace its values with the hosting control panel settings, and upload that private file separately. `config/hosting.php` is ignored by Git and direct web requests to `config/` are blocked; never publish it or paste its secrets into chat.
3. Run `npm run build`.
4. Visit the site through Apache. `index.php` serves the built Vite application and private customer files remain accessible only through `download.php`.
5. The landing page reads active categories, packages, WhatsApp/social handles, and payment instructions from `public-config.php`. It shows a notice and the bundled preview catalog if the live catalog service cannot be reached.
6. Admin accounts can set final prices for “Mulai dari” and “Rentang” orders within the package's configured bounds; customers review and accept the quote before payment is enabled. Admins can then update work status, upload drafts/final files, and open the discussion for their assigned orders. Uploading a final file marks the order complete; customers can request revisions after receiving a draft or final file, with only one open revision request at a time. Cancelled orders cannot accept new payments. Regular discussion messages are visible to the customer, assigned Admin, and Super Admin; team-only notes are hidden from the customer. Customers can open the same discussion from their order list, while Super Admins can access discussions from the order dashboard.
7. Super Admins can manage categories and service packages, review the latest 150 audit events, moderate customer testimonials, and update WhatsApp/social links and payment instructions from the backend navigation. The default brand mark is `logo-mimi-joki.svg`; a custom JPG/PNG logo can be uploaded in **Edit website**. Configure a static QRIS image in **Kontak**; customers scan it, enter the exact amount, upload proof, and wait for manual Super Admin verification.
8. Customers can review completed orders once. Approved testimonials appear publicly using only the customer's first name; the floating contact widget sends the visitor's message to the configured WhatsApp number and links to configured social accounts.
9. Admin/Super Admin status changes and new orders send email through the SMTP settings when PHPMailer is installed and Gmail is configured. Set a stable `MIMI_APP_KEY` in the PHP process before saving the App Password; losing or changing this key makes the saved password unreadable. Never commit the key or a Gmail App Password.
10. The production `.htaccess` forces HTTPS, removes `www`, blocks private/source/configuration paths, and enables compression and browser caching. Deploy only with working HTTPS configured directly at Apache; this redirect is for production, not the local PHP development server.
11. SEO metadata and the sitemap use `MIMI_SITE_URL` (for example `https://your-real-domain.example`) as the canonical production URL. Configure it to the actual HTTPS site origin, then register that domain and submit `/sitemap.xml` in Google Search Console. Public service listings currently share the homepage, so the sitemap contains the homepage only.
12. A successful GitHub Actions run publishes a `mimi-joki-php-hosting` artifact containing the built site and Composer runtime dependencies. Download it from the latest **Website checks** workflow run and upload its ZIP contents to the hosting document root. Import the included `database.sql`, configure the environment variables in the hosting control panel, and keep `storage/` private. The artifact expires after seven days; rerun the workflow to create a fresh one.

The `storage/` directory contains private customer documents. Keep its deny rules enabled and do not expose it through a public static-file server.
