# pia-studio
Application web de gestion – Pia Studio

## Installation

```bash
composer install
php -r '$db = new PDO("sqlite:database/pia_studio.sqlite"); $db->exec(file_get_contents("database/schema.sql")); $db->exec(file_get_contents("database/seed.sql"));'
php database/create-admin.php
php -S localhost:8000 -t public
```
