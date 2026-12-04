<?php
/**
 * Copy this file to app/config.php and edit it.
 * (If config.php is missing, the app falls back to these defaults.)
 */
return [
    'site_title' => 'Potluck',

    // Shown at the bottom of every page. HTML is allowed, so you can add links,
    // e.g. 'Questions? <a href="mailto:host@example.com">Email the organizer</a>'.
    // Only people who can edit this file can change it. Leave blank for no footer.
    'footer_html' => '',

    // Public address of the app with no trailing slash, used in emails and QR codes.
    // Leave blank to detect it from the request.
    // Example: 'https://potluck.example.com' or 'https://example.com/potluck'
    'base_url' => '',

    // Where events, contributions, photos and feedback are stored. Keep it outside the
    // web root if you can; the bundled .htaccess blocks it either way.
    'data_dir' => __DIR__ . '/../data',

    'timezone' => 'America/Los_Angeles',

    // Uploads. Photos are shrunk in the browser before upload; the server
    // shrinks anything still larger than max_image_px (needs the GD extension).
    'max_upload_mb' => 15,
    'max_image_px'  => 1600,

    // How many ingredient-label photos one contribution can have.
    'max_label_photos' => 6,

    // Checkbox lists on the contribution form. Keys are stored in the records,
    // labels are what people see. Add, remove or reword freely, but avoid
    // renaming keys after an event has started.
    'allergens' => [
        'milk'      => 'Milk / dairy',
        'eggs'      => 'Eggs',
        'wheat'     => 'Wheat',
        'soy'       => 'Soy',
        'peanuts'   => 'Peanuts',
        'tree_nuts' => 'Tree nuts',
        'sesame'    => 'Sesame',
        'fish'      => 'Fish',
        'shellfish' => 'Shellfish',
    ],
    'diets' => [
        'vegetarian'  => 'Vegetarian',
        'vegan'       => 'Vegan',
        'gluten_free' => 'Gluten-free',
        'halal'       => 'Halal',
        'kosher'      => 'Kosher',
    ],

    'mail' => [
        // Address the emails come from. Must be a mailbox you own on this domain.
        'from_email' => '',
        'from_name'  => 'Potluck',

        // Your mail provider's SMTP server. Most use port 465 with 'ssl'
        // or port 587 with 'tls'. Leave smtp_host blank to fall back to
        // PHP mail(), which often lands in spam.
        'smtp_host'   => '',          // e.g. 'smtp.example.com'
        'smtp_port'   => 465,
        'smtp_secure' => 'ssl',   // 'ssl', 'tls', or ''
        'smtp_user'   => '',      // usually the full mailbox address
        'smtp_pass'   => '',

        // Email the contributor when someone leaves feedback on their contribution.
        'notify_owner_on_feedback' => true,
    ],
];
