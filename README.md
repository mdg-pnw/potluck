# Potluck

A small, self-hosted web app for potluck events. Guests scan a QR label at the food table, post their dish with a photo, an ingredients label and allergen info, and everyone else can browse, filter by allergen or diet, and leave feedback for the cook.

It's plain PHP with flat-file storage. There is no database, no Composer, no Node and no build step. You upload the folder and it runs.

## Features

- **Events** with a name, description, date and location, each at its own unguessable URL.
- **Printable QR label sheets.** Every label points to a fresh, unused dish page.
- **Dish pages** with a dish photo, an optional ingredients-label photo, an ingredients list, allergen and diet checkboxes, and who brought it.
- **Allergen and diet filters** on the event page.
- **Private edit links by email.** Cooks edit their listing and read feedback without an account.
- **Feedback** with a 1 to 5 star rating and a message. Ratings are public as an average, messages go privately to the cook.
- **One admin account** that can create events, edit or remove any dish, delete feedback and resend edit links.
- **Photos shrink in the browser** before upload, which keeps uploads fast on venue Wi-Fi.

## Requirements

- PHP 8.1 or newer with the `fileinfo` extension. `gd` and `exif` are optional but recommended.
- Apache with `mod_rewrite`, or nginx with PHP-FPM.
- An SMTP mailbox for sending edit links (optional but strongly recommended).

## Quick start

```sh
git clone https://github.com/mdg-pnw/potluck.git
cd potluck
cp app/config.sample.php app/config.php
php -S localhost:8000 index.php
```

Open http://localhost:8000/admin, set a password, and create an event. The [first-event tutorial](docs/tutorials/first-event.md) walks through the whole flow.

## Documentation

The docs follow the [Diátaxis](https://diataxis.fr/) framework. Start with whichever section matches what you need right now.

| | |
|---|---|
| **[Tutorial](docs/tutorials/first-event.md)**<br>Learn by running an event end to end on your own machine. | **[How-to guides](docs/how-to/)**<br>Deploy, configure email, run a live event, customize, back up. |
| **[Reference](docs/reference/)**<br>Configuration keys, URLs, data files and project layout. | **[Explanation](docs/explanation/)**<br>Why it uses flat files, how it stays consistent, and its privacy and security model. |

See [docs/README.md](docs/README.md) for the full list.

## Third-party code

- [PHPMailer](https://github.com/PHPMailer/PHPMailer) 7.3.0, LGPL-2.1, in `lib/PHPMailer/`.
- [qrcode-generator](https://github.com/kazuhikoarase/qrcode-generator) 2.0.4 by Kazuhiko Arase, MIT, in `assets/qrcode.js`.
