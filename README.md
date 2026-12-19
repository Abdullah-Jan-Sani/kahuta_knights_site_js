# Kahuta Knights PHP Website

The site runs on PHP 8.1+ and Apache `mod_rewrite`; it does not need Node.js, Composer, or a database.

## InfinityFree deployment

1. Select PHP 8.4 in the InfinityFree control panel.
2. Show hidden files in your FTP client and upload the project contents into the domain's `htdocs` folder, including `.htaccess`. Keep `index.php`, `php/`, `static/`, `events.json`, `rankings.json`, `settings.json`, and `team_members.json` at the same relative paths as here.
3. Do not upload `.git/`, local development files, or a local `.env`. Create `htdocs/.env` on the server and put a unique admin password in it:

   ```ini
   ADMIN_PASSWORD=use-a-long-unique-password
   ADMIN_EMAIL=your-email@example.com
   ```

   `.env` and the JSON/CSV data files are denied by `.htaccess` for web requests.
4. Ensure PHP can write the four JSON data files and the `private_uploads/` and `static/uploads/` folders. The app creates upload folders if missing, but the JSON files must be writable for admin changes. Upload the included `private_uploads/.htaccess` too.
5. Test the public pages, admin login, tournament edit, event registration upload, and team application before announcing the site.

The domain must serve over HTTPS so the session cookie is marked secure. The `.htaccess` routes clean URLs through `index.php`, protects source/data files, and routes upload access through PHP. If the host's Apache configuration rejects `Options -Indexes` or rewrite directives, contact InfinityFree support rather than removing the data-file protections.

## Local development

```powershell
php -S 127.0.0.1:5000 index.php
```

Open `http://127.0.0.1:5000`.

## Data and notifications

Events, rankings, settings, and members continue to use JSON files. Registration records use CSV. Approved payment proofs are stored outside the static asset directory and are only served to authenticated admins. Public event posters remain in `static/uploads/`.

The server uses PHP `mail()` for email notifications. Delivery depends on the hosting provider's mail policy; verify delivery on InfinityFree or configure an SMTP provider before relying on email for important registration updates.
