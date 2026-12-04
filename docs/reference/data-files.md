# Data files

Everything is stored under `data/` (or wherever `data_dir` points). All records are UTF-8 JSON, pretty-printed so you can read and edit them by hand.

## Layout

```
data/
├── .htaccess                      Blocks web access (created automatically)
├── admin.json                     Admin password hash
├── events/
│   └── <event>/
│       ├── event.json
│       └── items/
│           └── <item>/
│               ├── item.json
│               ├── feedback.json        (once someone leaves feedback)
│               ├── feedback.json.lock   (lock file, safe to ignore)
│               ├── primary.jpg          (contribution photo; .png/.webp/.gif possible)
│               └── label-<random>.jpg   (ingredient-label photos, 0 or more)
├── trash/                         Deleted events and contributions
└── logs/
    └── mail.log                   Every email attempt
```

## `admin.json`

```json
{
    "password_hash": "$2y$10$...",
    "created": 1796341950
}
```

| Field | Description |
|---|---|
| `password_hash` | Output of PHP `password_hash()`. |
| `created` | Unix timestamp. |

## `event.json`

```json
{
    "name": "Winter Solstice Potluck",
    "description": "Bring something to share.",
    "date": "2026-12-21",
    "location": "Community Hall",
    "open": true,
    "id": "qndfb838pugb",
    "created": 1796341960,
    "updated": 1796342100
}
```

| Field | Description |
|---|---|
| `id` | 12 random characters. Also the folder name and the URL segment. |
| `name` | Required. Up to 150 characters. |
| `description` | Optional. Up to 4000 characters of plain text. HTML is shown as typed, not rendered, and line breaks are kept. |
| `date` | Optional. `YYYY-MM-DD` or empty. |
| `location` | Optional. Up to 200 characters. |
| `open` | `true` while new contributions are accepted. |
| `created`, `updated` | Unix timestamps. `updated` appears after the first edit. |

## `item.json`

```json
{
    "name": "Lemon bars",
    "brought_by": "Alex",
    "email": "alex@example.com",
    "ingredients": "Flour, butter, sugar, eggs, lemons",
    "description": "Best served cold.",
    "contains": ["milk", "eggs", "wheat"],
    "suitable": ["vegetarian"],
    "id": "k7m2qx",
    "event": "qndfb838pugb",
    "photo": "primary.jpg",
    "label_photos": ["label-x8yak2.jpg", "label-4keycm.jpg"],
    "edit_token": "144bd694d4adfceec2a902c5b94675fc",
    "created": 1796341970,
    "updated": 1796341970
}
```

| Field | Description |
|---|---|
| `id` | The label ID from the URL. Also the folder name. |
| `event` | ID of the parent event. |
| `name` | Required. Up to 120 characters. |
| `brought_by` | Required. Up to 120 characters. |
| `email` | Required. Never shown publicly. |
| `ingredients` | Optional. Up to 3000 characters. |
| `description` | Optional. Up to 1000 characters. |
| `contains` | Keys from the `allergens` config list. |
| `suitable` | Keys from the `diets` config list. |
| `photo` | File name of the contribution photo in the same folder. |
| `label_photos` | File names of the ingredient-label photos in the same folder, in display order. Up to `max_label_photos`. |
| `edit_token` | 32 hex characters. Anyone holding it can edit the contribution. |
| `created`, `updated` | Unix timestamps. |

Records saved by earlier versions have a single `label_photo` field (a file name or `null`) instead of `label_photos`, with the file stored as `label.jpg`. They're read as a one-photo list, and converted the next time the contribution is edited.

## `feedback.json`

An array, one entry per email address:

```json
[
    {
        "name": "Bob",
        "email": "bob@example.com",
        "rating": 4,
        "message": "Perfectly tart!",
        "created": 1796341980,
        "id": "u6gdkvny"
    }
]
```

| Field | Description |
|---|---|
| `id` | 8 random characters. |
| `name` | Up to 80 characters. Shown to the contributor and the admin. |
| `email` | Shown to the admin only. Matched case-insensitively; a second submission from the same address replaces the first. |
| `rating` | Integer, 1 to 5. Counted in the public average. |
| `message` | Optional. Up to 2000 characters. Shown to the contributor and the admin. |
| `created` | Unix timestamp of the latest submission. |

## Trash folder names

```
<YYYYMMDD-HHMMSS>-event-<event>-<random>
<YYYYMMDD-HHMMSS>-item-<event>-<item>-<random>
```

The folder contents are unchanged from when they were live. See [Back up, restore and recover](../how-to/backup-and-restore.md).

## `mail.log`

One line per attempt: an ISO 8601 timestamp, then `sent to`, `FAILED to` or `NOT SENT to`, the recipient, and the subject or error.
