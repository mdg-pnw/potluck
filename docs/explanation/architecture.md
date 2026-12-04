# Architecture and design decisions

Potluck is meant to be dropped onto ordinary PHP hosting and forgotten about until the next event. Most of its design follows from three goals: no database, no build or install step, and data you can read and fix by hand.

## Why flat files instead of a database

A potluck has a few dozen contributions and maybe a few hundred page views over an afternoon. That's far below the point where a database earns its keep, and a database brings real costs for this kind of app:

- Some hosts run their database servers on separate, shared machines, where every query pays a network round trip. On busy shared hosting that can make simple pages noticeably slow.
- It's one more service to provision, secure, back up and migrate.
- Backups and restores need tools rather than a file copy.

Files avoid all of that. Reading a contribution is one `file_get_contents()` and one `json_decode()`. The operating system's file cache keeps hot records in memory, so repeated reads are nearly free. Backing up is copying a folder. The trade-off is that there's no querying across records, but the app never needs it: every page is either one event or one contribution.

The same reasoning drives flat-file CMSs like Grav and Kirby.

## Why one folder per contribution

The URL `/<event>/<item>` maps directly onto `data/events/<event>/items/<item>/`. That gives the app a few things almost for free:

- **Existence checks are a single file test.** That's exactly the question the core workflow asks: "is there a contribution at this label yet?"
- **Claiming a label is atomic.** Creating a contribution starts with `mkdir()` on its folder. The file system guarantees only one `mkdir()` of the same path can succeed. If two people scan the same label and submit at the same moment, exactly one wins, and the other is told to take a fresh label. No locking code is needed.
- **Photos live with their record.** Deleting or restoring a contribution is moving one folder.
- **Listing an event is one `glob()`.**

## Keeping writes consistent

Without a database there are no transactions, so the app relies on two file-system techniques.

**Atomic replace.** Every JSON file is written to a temporary file next to it and then `rename()`d over the original. On a local file system, rename is atomic: readers see either the whole old file or the whole new one, never a half-written mix. This is why a backup taken while the app is running is safe.

**Locking for read-modify-write.** Feedback is the one place where two requests might change the same file at once, since several people can rate a contribution in the same second. Adding feedback takes an exclusive `flock()` on a companion `.lock` file, reads the list, changes it, writes it back atomically, and releases the lock. Contribution edits don't need this, because only the contributor or the admin edits a contribution.

## Why labels are pre-printed QR codes

The core workflow is "any unused URL becomes a contribution". Pre-printed labels make that physical: the ID is decided before anyone arrives, and the label sits next to the food. The label IDs are six characters from an alphabet without look-alikes (no `0`/`o` or `1`/`l`/`i`), which gives close to a billion possibilities. That's enough that two printed sheets will practically never collide, and short enough to type if a camera won't scan.

The QR codes are drawn in the browser by a small JavaScript library instead of on the server. That keeps the server free of image-generation dependencies, and the result is an SVG that prints sharply at any size.

The "download QR codes" option follows the same rule. The browser draws each code to a PNG with a canvas (or writes an SVG), and about 60 lines of JavaScript package them into a .zip. The server only supplies the list of unused IDs, so it needs neither a PHP QR library nor the `zip` extension, which not every host enables. The zip uses no compression, since PNGs are already compressed.

## Why photos are resized in the browser

Phone photos are commonly 3 to 10 MB. Uploading them over crowded event Wi-Fi is slow, and they often exceed PHP's default upload limit, which makes PHP silently drop the whole form. So before upload, the browser decodes the photo, applies its rotation, scales it to `max_image_px`, and re-encodes it as a JPEG. Typical results are 200 to 400 KB.

The server doesn't trust that this happened. It checks the real file type with `fileinfo`, enforces the size limit, and, if GD is installed, shrinks and rotates anything still too large. If the browser can't resize (an old browser, or a format it can't decode), the original is uploaded and the server handles it.

## Why photos are served through PHP

Photos are stored inside `data/`, which is blocked from the web, and served through `/<event>/<item>/media/<which>`. That costs a little PHP work per image, but it means:

- the entire data folder can be locked down with one rule,
- a deleted contribution's photos stop being reachable immediately, and
- the app controls the `Content-Type`, so an upload can't be served as anything other than the image type it was checked to be.

To offset the cost, media URLs include the file's modification time (`?v=...`) and are sent with a one-week cache header. Browsers fetch each photo once, and still see a new photo immediately after it's replaced because the URL changes.

## Why there's no framework

The app is about 1,700 lines of PHP, templates included, split into a front controller, a router, two handler files, a storage class and plain PHP templates. A framework would add more code than the app itself, plus Composer and an upgrade treadmill. The two third-party pieces, PHPMailer and the QR code library, are vendored as plain files so a fresh clone runs without any install step.

## Progressive enhancement

Every form is a normal HTML form that posts to the server, and every page renders on the server. JavaScript only adds conveniences: photo resizing and previews, allergen filtering, copy buttons, delete confirmations and drawing QR codes. Apart from the QR codes on the admin pages, the app works with JavaScript off.
