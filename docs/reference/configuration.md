# Configuration reference

Settings live in `app/config.php`, a PHP file that returns an array. Copy `app/config.sample.php` to create it. If `config.php` doesn't exist, the app runs on the sample's defaults.

## Top-level keys

| Key | Type | Default | Description |
|---|---|---|---|
| `site_title` | string | `'Potluck'` | Shown in the browser tab and in the header outside an event. |
| `footer_html` | string | `''` | Text shown at the bottom of every page except the printable label sheet. HTML is allowed and output as-is, so you can include links. Blank means no footer. |
| `base_url` | string | `''` | Public address with no trailing slash, e.g. `https://potluck.example.com` or `https://example.com/potluck`. Used in emails and QR codes, and its path sets the app's URL prefix. Blank means detect from each request. |
| `data_dir` | string | `app/../data` | Folder for all stored data. Must be writable by PHP. |
| `timezone` | string | `'America/Los_Angeles'` | Any [PHP timezone](https://www.php.net/manual/en/timezones.php). Affects displayed times and log timestamps. |
| `max_upload_mb` | int | `15` | Largest accepted photo file, in megabytes. PHP's `upload_max_filesize` also applies. |
| `max_image_px` | int | `1600` | Longest side of a stored photo. The browser resizes to this before upload, and the server re-encodes anything larger when GD is available. |
| `max_label_photos` | int | `6` | Most ingredient-label photos one contribution can have. Extra photos in a submission are left out with a notice. |
| `allergens` | array | 9 major US allergens | `key => label` list for the "This contribution contains" checkboxes and the "Hide contributions that contain" filter. |
| `diets` | array | Vegetarian, Vegan, Gluten-free, Halal, Kosher | `key => label` list for the "This contribution is" checkboxes and the "Only show" filter. |
| `mail` | array | see below | Email settings. |

Default `allergens` keys: `milk`, `eggs`, `wheat`, `soy`, `peanuts`, `tree_nuts`, `sesame`, `fish`, `shellfish`.

Default `diets` keys: `vegetarian`, `vegan`, `gluten_free`, `halal`, `kosher`.

## `mail` keys

| Key | Type | Default | Description |
|---|---|---|---|
| `from_email` | string | `''` | Sender address. Falls back to `smtp_user` when blank. If both are blank, no email is sent. |
| `from_name` | string | `'Potluck'` | Sender display name. |
| `smtp_host` | string | `''` | SMTP server. Blank means use PHP `mail()`. |
| `smtp_port` | int | `465` | SMTP port. |
| `smtp_secure` | string | `'ssl'` | `'ssl'` (implicit TLS, usually port 465), `'tls'` (STARTTLS, usually port 587) or `''` (none). |
| `smtp_user` | string | `''` | SMTP username. Blank disables SMTP authentication. |
| `smtp_pass` | string | `''` | SMTP password. |
| `notify_owner_on_feedback` | bool | `true` | Email the contributor whenever someone leaves feedback on their contribution. |

## Settings outside the config file

| Setting | Where | Notes |
|---|---|---|
| Admin password | `data/admin.json` | Set on first visit to `/admin`. Delete the file to reset. |
| `RewriteBase` | `.htaccess` | Only needed for Apache subfolder installs where routing fails. |
| `upload_max_filesize`, `post_max_size` | PHP configuration | Recommended `16M` and `40M`. |
