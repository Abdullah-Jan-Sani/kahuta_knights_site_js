# Kahuta Knights PHP Website

The site runs on PHP 8.1+ and Apache `mod_rewrite`; it does not need Node.js, Composer, or a database.

## InfinityFree deployment

1. Select PHP 8.4 in the InfinityFree control panel.
2. Show hidden files in your FTP client and upload the project contents into the domain's `htdocs` folder, including `.htaccess`. Keep `index.php`, `php/`, `static/`, `events.json`, `rankings.json`, `settings.json`, and `team_members.json` at the same relative paths as here.
3. Do not upload `.git/` or local development files. In the InfinityFree File Manager, enable showing hidden files, then create the exact file `htdocs/.env` (not `.env.txt`) and put a unique admin password in it:

   ```ini
   ADMIN_PASSWORD=use-a-long-unique-password
   ADMIN_EMAIL=your-email@example.com
   SITE_URL=https://kahutaknights.site.je
   GMAIL_USER=your-sending-gmail@gmail.com
   GMAIL_PASSWORD=your-google-app-password
   ```

   Use plain UTF-8 text with one `KEY=value` per line. Use a Google App Password for `GMAIL_PASSWORD`, not your normal account password. When both Gmail settings are configured, PHP sends email through authenticated Gmail SMTP over TLS; otherwise it falls back to the host's `mail()` service. Set `SITE_URL` to your exact public HTTPS domain; athlete sign-in links use this configured origin rather than the incoming Host header. `.env` and the JSON/CSV data files are denied by `.htaccess` for web requests. If login reports the password is not configured, confirm the file is in `htdocs` beside `index.php`, that the name is exactly `.env`, and that PHP can read it.
4. Ensure PHP can write all JSON data files, including `athlete_profiles.json`, and the `private_uploads/` and `static/uploads/` folders. The app creates upload folders if missing, but the JSON files and site root must be writable for admin changes and CSV registration updates. Upload the included `private_uploads/.htaccess` too.
5. Test the public pages, admin login, tournament edit, event registration upload, and team application before announcing the site.

The domain must serve over HTTPS so the session cookie is marked secure. The `.htaccess` routes clean URLs through `index.php`, protects source/data files, and routes upload access through PHP. If the host's Apache configuration rejects `Options -Indexes` or rewrite directives, contact InfinityFree support rather than removing the data-file protections.

## Local development

```powershell
php -S 127.0.0.1:5000 index.php
```

Open `http://127.0.0.1:5000`.

## Data and notifications

Events, rankings, settings, and members continue to use JSON files. Registration records use CSV. Approved payment proofs are stored outside the static asset directory and are only served to authenticated admins. Public event posters remain in `static/uploads/`.

Email notifications use Gmail SMTP when `GMAIL_USER` and `GMAIL_PASSWORD` are configured; otherwise they use PHP `mail()`. Gmail SMTP requires an App Password and outbound TLS connections to `smtp.gmail.com:587`; verify that the host allows this before relying on email for important registration updates.

Athlete profiles are available from roster and ranking links. Administrators can add verified records, preferred style, weight-class history, placements, and highlight URLs from each profile. Missing competition records are shown as not recorded; the site does not infer wins or placements.

Athletes use **Athlete Portal** to request a private email sign-in link. First, an admin must open that athlete's profile editor and assign their unique account email. Links expire after 15 minutes, are single-use, and require a confirmation click to avoid being consumed by email security scanners. A one-minute per-email/IP request limit is applied. Signed-in athletes can edit preferred style, weight-class history, and highlight links; admins retain control of official rankings, W/L records, and placements. Test Gmail SMTP delivery on the hosting provider before inviting athletes. PHP must be able to write `athlete_profiles.json` and the token store in the site root; both are blocked from direct web access by `.htaccess`.

Event payment submissions appear under **Event Registrations**. Approving a payment issues a unique private pass link and attempts to email it to the registrant; rejecting a registration sends a status email. Admins can use the pass QR or admin list to record check-in and weigh-in details. The QR library is loaded in the visitor's browser, and only the opaque private pass URL is encoded in the QR.
