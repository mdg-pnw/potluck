# How to deploy to a web server

This guide covers putting Potluck on a server that runs Apache or nginx with PHP 8.1 or newer. It works at a domain root (`https://potluck.example.com/`) or in a subfolder (`https://example.com/potluck/`).

## Before you start

You need:

- **PHP 8.1 or newer.** Use the newest version your host offers; 8.1 is already end-of-life.
- These PHP extensions. Most hosts enable all of them by default.

  | Extension | Needed for | If it's missing |
  |---|---|---|
  | `fileinfo` | Checking that uploads really are images | **Required.** Photo uploads fail. |
  | `openssl` | Encrypted SMTP connections | **Required for email** over SSL or TLS. |
  | `gd` | Shrinking and rotating photos the browser didn't | Uploads still work, but some photos may be large or sideways. |
  | `mbstring` | Trimming long text without breaking accented letters or emoji | Text is trimmed byte by byte instead. |
  | `exif` | Reading a photo's rotation on the server | The server can't fix rotation. Modern browsers usually already have. |

- A way to copy files to the server: `git`, SFTP or `rsync`.
- An SMTP mailbox for edit-link emails. See [Set up email](configure-email.md).

If you have shell access, check the PHP version and extensions your site will use. Make sure you check the same PHP version the website runs, since a host's command-line `php` can be a different version:

```sh
php -v
php -m | grep -Ei 'fileinfo|openssl|gd|mbstring|exif'
```

You don't need shell access to check, though. Once the app is running, the admin page shows a **Server check** box listing anything that's missing or not configured.

## 1. Copy the files

Clone or upload the project into the folder your web server serves:

```sh
cd /var/www
git clone https://github.com/<you>/potluck.git
```

If you can, point the site's document root at the project folder itself. The bundled rules block `app/`, `data/`, `lib/` and `docs/` from the web either way.

## 2. Configure

```sh
cp app/config.sample.php app/config.php
```

Edit `app/config.php`. At minimum, set:

- `base_url` to the public address, for example `https://potluck.example.com`. This is used in emails and QR codes, so it must be right before you print labels.
- The `mail` settings. See [Set up email](configure-email.md).

All keys are described in the [configuration reference](../reference/configuration.md).

## 3. Make the data folder writable

The app creates `data/` on the first request. The user PHP runs as needs to be able to write there:

```sh
mkdir -p data
chown -R www-data:www-data data   # use your PHP user
chmod 775 data
```

On shared hosting where PHP runs as your own user, you usually don't need to do anything.

## 4a. Apache

The included `.htaccess` handles everything. Make sure that:

- `mod_rewrite` is enabled, and
- the site allows overrides (`AllowOverride All`, or at least `FileInfo Options Indexes`).

**Subfolder installs:** if contribution links return 404, open `.htaccess` and uncomment `RewriteBase`, setting it to your folder:

```apache
RewriteBase /potluck/
```

## 4b. nginx

nginx ignores `.htaccess`, so you have to add the same rules to the server block. Adjust `root` and the PHP-FPM socket:

```nginx
server {
    server_name potluck.example.com;
    root /var/www/potluck;
    index index.php;

    client_max_body_size 40m;

    # Never serve app code, data, vendored libraries, docs or dotfiles.
    location ~ ^/(app|data|lib|docs)(/|$) { return 403; }
    location ~ (^|/)\.                    { return 403; }
    location ~ \.md$                      { return 403; }

    # Real files (CSS, JS) as-is; everything else goes to the front controller.
    location / {
        try_files $uri /index.php$is_args$args;
    }

    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root/index.php;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }

    # No other PHP file should ever run directly.
    location ~ \.php$ { return 404; }
}
```

For a subfolder install under nginx, set `base_url` in the config (including the folder) so the app knows its path.

## 5. Raise PHP upload limits

Phones produce large photos. The browser shrinks them before upload, but older browsers send the original. Raise these limits wherever your host lets you set PHP options (`php.ini`, a per-site `.user.ini`, or a control panel):

```ini
upload_max_filesize = 16M
post_max_size = 40M
```

`post_max_size` must be larger than `upload_max_filesize`, because one form can carry several photos: the main photo plus up to `max_label_photos` ingredient photos.

## 6. Use HTTPS

Serve the site over HTTPS. The edit links in emails act like passwords, so you don't want them sent in the clear. Let's Encrypt or your host's certificate tool is enough.

## 7. Set the admin password right away

Visit `/admin` as soon as the site is reachable. **The first person to open it chooses the admin password.**

## 8. Check it works

Run through the [practice-event tutorial](../tutorials/first-event.md). It exercises everything that depends on your server: URL rewriting, photo uploads, QR codes pointing at the right address, and email. It ends by deleting the practice event.

If anything fails, check `data/logs/mail.log` and your web server's error log.

## Updating

```sh
git pull
```

Your `app/config.php` and `data/` are ignored by git, so an update never touches them. After updating, compare `app/config.sample.php` with your `config.php` for new keys.
