# cPanel Deployment Checklist

## Upload

Upload the contents of this project folder directly into `public_html`.
Do not upload the folder inside another folder.

The public entry is `public_html/index.php`.

Run `.\make-deployment.ps1` to create `double-a-water-website.zip`.
Upload that ZIP to cPanel, extract it inside `public_html`, and keep the SQL
files outside the web root or import them through phpMyAdmin.

## Database

1. Create a MySQL database and database user in cPanel.
2. Import `datamysql/triple_a_water_iot_live.sql` with phpMyAdmin.
3. Set these cPanel environment variables or PHP configuration values:
   - `DB_HOST`
   - `DB_PORT` (usually `3306`)
   - `DB_NAME`
   - `DB_USER`
   - `DB_PASS`

For the XAMPP fallback, the app still uses `127.0.0.1`, `triple_a_water_iot`, `root`, and an empty password.

## cPanel Permissions

- PHP, CSS, JS, SQL, image, and text files: `0644`
- Folders: `0755`
- `profile-pictures`: `0755`
- `.htaccess`: `0644`

Do not use `0777` or `0666` on production files.

## Security

- `.htaccess` blocks direct access to the `datamysql` folder.
- `.sql` files are denied by Apache file matching.
- Keep database credentials in cPanel environment variables or protected server configuration, not in source files.
- Use HTTPS for browser GPS permissions.

## Cloudflare Worker Option

A separate Cloudflare conversion is available in `cloudflare/`.

1. Cancel any Create-Cloudflare wizard prompt.
2. Run `.\cloudflare\setup-local.ps1` and enter the public MySQL connection values locally.
3. Never commit `.dev.vars`.
4. Run `npm.cmd install --prefix cloudflare`.
5. Run `npm.cmd run dev --prefix cloudflare`.
6. Configure a Cloudflare Hyperdrive binding for production.
7. Run `npm.cmd run deploy --prefix cloudflare`.

This folder is currently a conversion scaffold with a login page and login API. The remaining PHP dashboards and API actions require conversion one section at a time.
