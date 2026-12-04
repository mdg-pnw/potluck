# How to run a live event

This guide covers the admin tasks before, during and after a potluck. It assumes the app is deployed and email works.

## Before the event

### Create the event

1. Go to `/admin` and log in.
2. Under **Create an event**, enter the name, and optionally the date, location and description.
3. Select **Create event**.

### Share the event link

On the event's admin page, copy the **Event link** and share it however you invite people. The QR code next to it is handy for a sign at the entrance or near the food.

### Print QR labels

1. Under **QR labels for contributions**, choose how many labels you need. Print a few more than the number of guests you expect.
2. Select **Make label sheet**, then **Print**. Each page holds 12 labels on US Letter.
3. Cut them apart and leave them, with tape or tent cards, at the food table.

Every sheet gets new, unused IDs, so you can print extra sheets at any time.

### Or use your own label software

If you'd rather print on sticker sheets or design your own labels, download the QR codes as plain images instead:

1. Under **QR labels for contributions**, choose how many you need and select **Download QR codes (.zip)**.
2. A label sheet opens in a new tab and the download starts. The zip holds one image per code, named after its label ID, plus `urls.csv` listing every ID and the address it points to.
3. To pick a different format, use **Download just the QR codes** on that page. The options are PNG at 300, 600 or 1200 pixels, or SVG, which scales to any size without blurring.

Each image includes the white border that scanners need, and nothing else. If your labels carry no other text, consider printing the ID from `urls.csv` next to each code, so people can type it if their camera won't scan.

> Check `base_url` in your config before printing. The QR codes contain full URLs, so labels printed with the wrong address won't work.

### Tell guests how to add their contribution

The event page shows only what you write in the event's description, so put any instructions for guests there. That way each event can explain its own setup. For example:

```
When you arrive, grab a QR label from the table, set it next to what you brought, and scan it with your phone to tell everyone what it is.
```

A small sign at the table with the same wording helps too.

## During the event

### Help a guest who lost their edit link

In the **Contributions** table, select **Resend link** next to their contribution. If email fails, the app shows the link so you can pass it on yourself.

### Fix a mistake in someone's listing

Select **Edit** next to the contribution. As the admin, you can change any field or photo without the contributor's link.

### Remove a duplicate or test contribution

Select **Remove** next to the contribution and confirm. The contribution moves to `data/trash/`.

### Two people scanned the same label

The first to submit gets the label. The second is taken to the first person's contribution with a message asking them to grab a fresh label. Their form isn't saved, so they'll need to fill it in again on the new label.

### Delete inappropriate feedback

Open the contribution's **Edit** page. Each feedback entry has a **Delete feedback** link.

## After the event

### Stop new submissions

On the event's admin page, untick **Accepting new contributions** and save. Leftover labels then show "no longer accepting new contributions" instead of the form. Existing contributions stay visible, and people can still leave feedback.

### Keep or remove the event

Events stay up until you delete them, so guests can look up recipes and contributors can keep reading feedback. When you're done, select **Delete event** at the bottom of its admin page. It moves to `data/trash/`.
