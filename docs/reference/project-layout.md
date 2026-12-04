# Project layout

```
.
├── index.php                  Front controller. Every non-file request starts here.
├── .htaccess                  Apache rewrites and access blocks.
├── .gitignore                 Keeps data/ and app/config.php out of git.
├── README.md
├── app/
│   ├── .htaccess              Denies web access.
│   ├── config.sample.php      Default settings. Copy to config.php.
│   ├── bootstrap.php          Loads config, creates data/, starts the session.
│   ├── routes.php             Maps the URL to a handler.
│   ├── helpers.php            Escaping, URLs, rendering, flash messages, CSRF, IDs, input.
│   ├── Store.php              All file-system reads and writes, including image handling.
│   ├── Mailer.php             Sends mail through PHPMailer.
│   ├── handlers/
│   │   ├── public.php         Event page, contribution form, contribution page, feedback, edit, media.
│   │   └── admin.php          Setup, login, events, label sheets, moderation.
│   └── views/                 PHP templates.
│       ├── layout.php         Page shell: header, flash messages, scripts.
│       ├── message.php        Simple title and message page (404s, notices).
│       ├── event.php          Public event page.
│       ├── item_view.php      Public contribution page with the feedback form.
│       ├── item_form.php      Contribution create and edit form, plus feedback list on edit.
│       ├── admin_setup.php    First-run password form.
│       ├── admin_login.php
│       ├── admin_home.php     Event list and create form.
│       ├── admin_event.php    One event's admin page.
│       └── labels.php         Printable QR label sheet (standalone page).
├── assets/
│   ├── style.css              All styles, including print styles for labels.
│   ├── app.js                 Progressive enhancements (see below).
│   └── qrcode.js              QR code generator (MIT).
├── lib/
│   ├── .htaccess              Denies web access.
│   └── PHPMailer/             PHPMailer 7.3.0 (LGPL-2.1), vendored.
├── docs/                      This documentation.
└── data/                      Created at runtime. See the data files reference.
```

## Request flow

1. Apache (`.htaccess`) or nginx (`try_files`) sends the request to `index.php`, unless it's a real file under `assets/`.
2. `index.php` loads `app/bootstrap.php`, then `app/routes.php`.
3. `routes.php` strips the base path, splits the URL into segments, and calls a handler.
4. The handler reads or writes through `Store`, then calls `render()` or `redirect()`. Both end the request.

## What `app.js` does

All of these are enhancements. The pages work without JavaScript, except that QR codes are drawn in the browser.

| Feature | Applies to |
|---|---|
| Draws QR codes into elements with `data-qr="<url>"` | Admin event page, label sheet |
| Builds a .zip of the sheet's QR codes as PNG or SVG files plus `urls.csv`, using a small built-in ZIP writer | Label sheet |
| Copy buttons next to read-only link fields | Flash messages, admin event page |
| Confirmation prompts on forms with `data-confirm` | Delete buttons |
| Allergen and diet filters | Event page |
| Resizes chosen photos to `max_image_px` as JPEG, fixes rotation, shows previews | Contribution form |
| Adds another photo picker after each ingredient photo is chosen, up to `max_label_photos`, and warns when over the limit | Contribution form |
