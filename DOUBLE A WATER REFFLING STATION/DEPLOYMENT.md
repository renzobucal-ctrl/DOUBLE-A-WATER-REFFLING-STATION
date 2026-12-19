# cPanel Deployment Checklist

## Upload

Upload the contents of this project folder directly into `public_html`.
Do not upload the folder inside another folder.

The public entry is `public_html/index.php`.

## Database

1. Create a MySQL database and database user in cPanel.
2. Import `datamysql/triple_a_water_iot_live.sql` with phpMyAdmin.
3. Set these cPanel environment variables or PHP configuration values:
   - `DB_HOST`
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
