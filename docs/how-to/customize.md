# How to customize the app

## Change the allergen and diet checkboxes

Edit the `allergens` and `diets` lists in `app/config.php`. Each entry is `key => label`:

```php
'allergens' => [
    'milk'      => 'Milk / dairy',
    'eggs'      => 'Eggs',
    // ...
    'mustard'   => 'Mustard',      // added
],
'diets' => [
    'vegetarian' => 'Vegetarian',
    'vegan'      => 'Vegan',
    'pescatarian' => 'Pescatarian', // added
],
```

- The **key** is what gets saved in each contribution's record. Use lowercase letters and underscores.
- The **label** is what people see. You can reword it any time.
- Avoid renaming or removing keys once contributions exist. Contributions that used an old key will no longer show it or match the filter.

The defaults are the nine major US food allergens. Many countries regulate a different list (the EU and UK have 14, including celery, mustard, lupin, molluscs and sulphites), so adjust to suit your audience.

## Change the site title

Set `site_title` in `app/config.php`. It appears in the browser tab and in the header on pages outside an event.

## Add a footer

Set `footer_html` in `app/config.php`. It appears at the bottom of every page except the printable label sheet:

```php
'footer_html' => 'Hosted by the Riverside Community Garden. Questions? <a href="mailto:host@example.com">Email the organizer</a>.',
```

HTML is allowed and isn't escaped, so links and simple formatting work. That's safe because only someone who can edit the config file can change it. Never put text from visitors into this setting. Leave it blank (`''`) for no footer.

If your config file predates this setting, just add the line; the app treats a missing key as blank.

## Change the colors

Colors are CSS variables at the top of `assets/style.css`:

```css
:root {
  --bg: #fbf7f1;      /* page background */
  --accent: #c2410c;  /* buttons and links */
  --star: #e8a317;    /* rating stars */
  /* ... */
}
```

Browsers cache CSS, but the app adds the file's modification time to the URL, so changes show up on the next page load.

## Change the email wording

The messages are in `app/handlers/public.php`:

- `send_edit_link()` writes the edit-link email.
- `handle_feedback()` writes the feedback notification.

Both are plain text. Keep the edit link (`edit_url($item, true)`) in both, because contributors rely on it.

## Change photo size limits

In `app/config.php`:

- `max_image_px` is the longest side a stored photo will have. Browsers resize to this before upload, and the server enforces it too when GD is installed.
- `max_label_photos` is how many ingredient-label photos one contribution can have. Raising it means bigger form submissions, so check `post_max_size` too.
- `max_upload_mb` is the largest file the server accepts. Your PHP `upload_max_filesize` must be at least this big.

## Change the label sheet layout

The label styles are at the bottom of `assets/style.css` under `/* Printable QR label sheet */`. Each label is 2.45 inches square in a three-column grid. To fit a specific sticker product, change the `.sheet` grid columns, the `.label` height and the `@page` margin.
