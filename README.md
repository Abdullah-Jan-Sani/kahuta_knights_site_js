# Kahuta Knights PHP Website

This project is a dependency-free PHP 8.1+ application.

## Run locally

```powershell
php -S 127.0.0.1:5000 index.php
```

Open `http://127.0.0.1:5000`.

Apache hosting requires `mod_rewrite` and the included `.htaccess`.

## Configuration

Set environment variables or create a `.env` file:

- `ADMIN_PASSWORD`
- `ADMIN_EMAIL`
- `WHATSAPP_GROUP_LINK`

Data is stored in the existing JSON and CSV files. Uploaded screenshots and posters remain in `static/uploads`.
