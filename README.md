# Zera-git

Zera-git is a GitHub-like office collaboration app built with plain PHP, MySQL, HTML, CSS, and JavaScript. It runs in XAMPP and can be deployed to shared hosting such as InfinityFree.

## Features

- Admin and employee login with `password_hash` / `password_verify`
- Roles: Admin, Manager, Developer, Viewer
- Repository/project management with members and per-repository roles
- File and folder uploads, file preview, browser editing, downloads, and permission-checked delete
- Commit-like history with message, author, timestamp, and changed files
- Branch-like workflow with `main`, branch creation, switching, and branch history
- Merge request workflow with review, approve/reject, and merge into main
- Issues with assignee, labels, priority, status, comments, and project board columns
- Notifications, activity timeline, search, profile, settings, admin stats, and user management
- Responsive GitHub-inspired UI

## Install on XAMPP

1. Copy this folder to `C:\xampp\htdocs\zerame-git`.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Open phpMyAdmin and import `schema.sql`.
4. Edit `config.php` if your database username/password differs.
5. Visit `http://localhost/zerame-git/`.

Default admin:

- Email: `admin@officegit.com`
- Password: `admin123`

## InfinityFree Deployment

1. Create a MySQL database in InfinityFree control panel.
2. Import `schema.sql` through phpMyAdmin.
3. Upload all files to `htdocs`.
4. Update `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS` in `config.php`.
5. Ensure the `uploads` directory is writable.

## Security Notes

- All database calls use prepared PDO statements.
- Sessions are regenerated on login and configured as HTTP-only.
- Forms use CSRF tokens.
- Upload paths are sanitized and uploads are stored under `uploads`.
- `uploads/.htaccess` blocks directory listing and PHP execution on Apache.
- File delete/edit/upload actions are guarded by repository roles.
