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

The local PHP installation must have the MySQL and Fileinfo extensions enabled. Check with `php -m`.

## Database setup

1. Start MySQL/MariaDB and import `database.sql` using phpMyAdmin or the MySQL client.
   When updating an existing installation, import the updated schema as well to create the `audit_logs` and `testimonials` tables and seed the social-contact settings. Existing site-contact settings are preserved when the new defaults are seeded.
2. Set `MIMI_DB_HOST`, `MIMI_DB_NAME`, `MIMI_DB_USER`, and `MIMI_DB_PASS` in the PHP/Apache process environment. For local XAMPP, the default connection uses `127.0.0.1`, database `mimi_joki`, and user `root` with an empty password. Set `MIMI_ENV=production` with a dedicated database account and non-empty password in production; the app rejects the local root/blank-password defaults there.
3. Optionally set `MIMI_BASE_PATH` when installing under a subfolder (for example, `/mimi-joki`). In production, session cookies are always marked Secure and the site should use HTTPS. Set `MIMI_COOKIE_SECURE=1` in development when HTTPS terminates at a trusted proxy outside PHP.
4. Create the first Super Admin with a password hash. Generate one with `php -r "echo password_hash('your-strong-password', PASSWORD_DEFAULT), PHP_EOL;"`, then insert the returned hash:

   ```sql
   INSERT INTO users (full_name, email, whatsapp, password_hash, role, is_active)
   VALUES ('Owner MIMI JOKI', 'owner@example.com', '6280000000000', 'PASTE_HASH_HERE', 'super_admin', 1);
   ```

No default account or plaintext password is included.

## Run locally

Install the JavaScript dependencies once:

```powershell
npm install
```

Install the PHP mail dependency from the project folder:

```powershell
composer install
```

Generate a private encryption key once for the Gmail App Password and keep it outside source control. Reuse this same key whenever you start PHP:

```powershell
$env:MIMI_APP_KEY = php -r "echo bin2hex(random_bytes(32));"
```

In one PowerShell terminal, configure the database variables and start the PHP server:

```powershell
$env:MIMI_DB_HOST = '127.0.0.1'
$env:MIMI_DB_NAME = 'mimi_joki'
$env:MIMI_DB_USER = 'root'
$env:MIMI_DB_PASS = ''
$env:MIMI_APP_KEY = 'paste-the-saved-64-character-key-here'
npm run dev:php
```

In a second terminal, start Vite:

```powershell
npm run dev
```

Open `http://localhost:3000`. PHP routes are proxied to `127.0.0.1:8000`. The development router blocks direct requests to `config`, `includes`, and `storage`; do not serve the private storage directory from another web server.

## Deploy with Apache

1. Point the Apache document root at this project folder and enable `.htaccess` overrides.
2. Ensure `pdo_mysql` and `fileinfo` are enabled in the Apache PHP configuration and the database environment variables are set for the Apache process.
3. Run `npm run build`.
4. Visit the site through Apache. `index.php` serves the built Vite application and private customer files remain accessible only through `download.php`.
5. The landing page reads active categories, packages, WhatsApp/social handles, and payment instructions from `public-config.php`. It shows a notice and the bundled preview catalog if the live catalog service cannot be reached.
6. Admin accounts see only assigned work. Super Admins can assign orders, verify payment proofs, manage revisions, and access order discussions.
7. Super Admins can manage categories and service packages, review the latest 150 audit events, moderate customer testimonials, and update WhatsApp/social links from the backend navigation.
8. Customers can review completed orders once. Approved testimonials appear publicly using only the customer's first name; the floating contact widget sends the visitor's message to the configured WhatsApp number and links to configured social accounts.
9. Admin/Super Admin status changes and new orders send email through the SMTP settings when PHPMailer is installed and Gmail is configured. Set a stable `MIMI_APP_KEY` in the PHP process before saving the App Password; losing or changing this key makes the saved password unreadable. Never commit the key or a Gmail App Password.
10. The production `.htaccess` forces HTTPS, removes `www`, blocks private/source/configuration paths, and enables compression and browser caching. Deploy only with working HTTPS configured directly at Apache; this redirect is for production, not the local PHP development server.
11. SEO metadata and the sitemap use `MIMI_SITE_URL` (for example `https://your-real-domain.example`) as the canonical production URL. Configure it to the actual HTTPS site origin, then register that domain and submit `/sitemap.xml` in Google Search Console. Public service listings currently share the homepage, so the sitemap contains the homepage only.
12. A successful GitHub Actions run publishes a `mimi-joki-php-hosting` artifact containing the built site and Composer runtime dependencies. Download it from the latest **Website checks** workflow run and upload its ZIP contents to the hosting document root. Import the included `database.sql`, configure the environment variables in the hosting control panel, and keep `storage/` private. The artifact expires after seven days; rerun the workflow to create a fresh one.

The `storage/` directory contains private customer documents. Keep its deny rules enabled and do not expose it through a public static-file server.
