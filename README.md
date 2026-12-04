# Potluck

A small, self-hosted web app for potluck events. Guests scan a QR label at the food table, post their contribution with a photo, pictures of the ingredient labels and allergen info, and everyone else can browse, filter by allergen or diet, and leave feedback for the contributor.

It's plain PHP with flat-file storage. There is no database, no Composer, no Node and no build step. You put the folder on a PHP web server and it runs.

## Features

- **Events** with a name, description, date and location, each at its own unguessable URL.
- **Printable QR label sheets.** Every label points to a fresh, unused contribution page. The codes can also be downloaded as a .zip of PNG or SVG images for your own label software.
- **Contribution pages** with a photo, up to six ingredient-label photos (handy when something combines several packaged ingredients), an ingredients list, allergen and diet checkboxes, and who brought it.
- **Allergen and diet filters** on the event page.
- **Private edit links by email.** Contributors edit their listing and read feedback without an account.
- **Feedback** with a 1 to 5 star rating and a message. Ratings are public as an average, messages go privately to the contributor.
- **One admin account** that can create events, edit or remove any contribution, delete feedback and resend edit links.
- **Photos shrink in the browser** before upload, which keeps uploads fast on venue Wi-Fi.

## Requirements

- PHP 8.1 or newer with the `fileinfo` and `openssl` extensions. `gd`, `mbstring` and `exif` are recommended.
- Apache with `mod_rewrite`, or nginx with PHP-FPM.
- An SMTP mailbox for sending edit links (optional but strongly recommended).

## Installation

1. Copy the project into a folder your web server serves:

   ```sh
   git clone https://github.com/mdg-pnw/potluck.git
   ```

2. Create your config and fill in `base_url` and the `mail` settings:

   ```sh
   cp app/config.sample.php app/config.php
   ```

3. Make sure PHP can write to the project folder (it creates `data/`).
4. Visit `https://your-site/admin` straight away and set the admin password. The first person to open that page chooses it.

The [deployment guide](docs/how-to/deploy.md) covers Apache, nginx, subfolders, upload limits and HTTPS in detail. Once it's running, the [practice-event tutorial](docs/tutorials/first-event.md) walks you through the whole flow with a computer and a phone.

## Documentation

The docs follow the [Diátaxis](https://diataxis.fr/) framework. Start with whichever section matches what you need right now.

| | |
|---|---|
| **[Tutorial](docs/tutorials/first-event.md)**<br>Run a practice event on your server, from creating it to reading feedback. | **[How-to guides](docs/how-to/)**<br>Deploy, configure email, run a live event, customize, back up. |
| **[Reference](docs/reference/)**<br>Configuration keys, URLs, data files and project layout. | **[Explanation](docs/explanation/)**<br>Why it uses flat files, how it stays consistent, and its privacy and security model. |

See [docs/README.md](docs/README.md) for the full list.

## Third-party code

- [PHPMailer](https://github.com/PHPMailer/PHPMailer) 7.3.0, LGPL-2.1, in `lib/PHPMailer/`.
- [qrcode-generator](https://github.com/kazuhikoarase/qrcode-generator) 2.0.4 by Kazuhiko Arase, MIT, in `assets/qrcode.js`.
