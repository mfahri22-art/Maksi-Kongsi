BRPL_MAKSI - Ready-to-run package (default DB: localhost, root, empty password)

Instructions:
1. Extract this folder to C:/xampp/htdocs/ (or your XAMPP htdocs).
2. Start Apache & MySQL via XAMPP.
3. Open VSCode -> install SQLTools/MySQL extension -> connect to 127.0.0.1:3306 as root (no password).
4. Run sql/schema.sql via SQLTools or: mysql -u root < sql/schema.sql
5. OPTIONAL: To create initial admin, open browser to http://localhost/brpl_maksi/tools/create_admin.php and follow instructions.
6. Open http://localhost/brpl_maksi in browser.

All important files include 'bahasa bayi' comments to explain lines.
