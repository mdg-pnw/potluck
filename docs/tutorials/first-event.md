# Tutorial: run your first event locally

In this tutorial you'll run Potluck on your own computer and go through a whole event: you'll create it as the admin, print labels, post a dish as a guest, leave feedback, and read that feedback as the cook.

It takes about 15 minutes. You only need PHP 8.1 or newer. You don't need a web server or an email account.

## 1. Start the app

From the project folder:

```sh
cp app/config.sample.php app/config.php
php -S localhost:8000 index.php
```

Leave that terminal running. The `index.php` at the end tells PHP's built-in server to send every request through the app, the same way `.htaccess` does on Apache.

## 2. Set the admin password

Open http://localhost:8000/admin.

Because this is the first visit, the app asks you to choose a password. Pick one with at least eight characters and save it.

You're now logged in, and you'll see an empty **Events** list with a **Create an event** form below it.

> Look in the project folder: a `data/` folder has appeared. Everything the app stores lives there.

## 3. Create an event

Fill in the form:

- **Name:** `Practice Potluck`
- **Date:** any date
- **Description:** `Bring something to share!`

Select **Create event**. You land on the event's admin page, which shows:

- the public **event link** and a QR code for it,
- a **QR labels** section,
- an empty **Dishes** table,
- the event details form.

## 4. Make a label sheet

Under **QR labels for dishes**, set **How many** to `6` and select **Make label sheet**.

A new tab opens with six labels. Each one has a different short ID, like `k7m2qx`, and a QR code that points to `http://localhost:8000/<event>/<label-id>`. At a real event you'd print and cut these. For now, you'll use one directly.

Copy the URL from one label. An easy way is to take the event link and add one of the IDs printed under the QR codes.

## 5. Post a dish as a guest

Guests don't log in, so open a **private or incognito window** to act as one. Paste the label URL into it.

Because no dish exists at that URL yet, you get the **Tell us about your dish** form. Fill it in:

- **What did you bring?:** `Lemon bars`
- **Your name:** `Alex`
- **Photo of your dish:** any image on your computer
- **This dish contains:** tick **Eggs**, **Milk / dairy** and **Wheat**
- **This dish is:** tick **Vegetarian**
- **Your email:** `alex@example.com`

Select **Post my dish**.

The page now shows the dish. Above it is a yellow notice saying the email couldn't be sent, along with a private link. That's expected, because you haven't set up email. **Copy that link**, because it's the cook's edit link. You'll use it in step 8.

## 6. See it on the event page

Select **All dishes** at the top. Your lemon bars appear as a card.

Open **Filter by allergens and diet** and tick **Eggs** under "Hide dishes that contain". The card disappears, and the counter shows 0 of 1 dishes. Untick it again.

## 7. Leave feedback

Open the lemon bars page. Under **Leave feedback**, pick 4 stars, enter a name and an email, write `Perfectly tart!`, and send it.

The dish now shows `4.0 from 1 rating`. Your message doesn't appear on the public page, because messages go only to the cook.

## 8. Read feedback as the cook

Paste the edit link you copied in step 5 into the private window.

This is the cook's private page. They can change any details or photos, and the **Feedback** section at the bottom shows your 4-star rating with the message `Perfectly tart!`.

Try changing the dish name to `Lemon bars (gluten-free crust)`, untick **Wheat**, and select **Save changes**.

## 9. Moderate as the admin

Switch back to your normal window, where you're logged in, and open the event's admin page from **All events**. The **Dishes** table lists the lemon bars with the cook's email, the rating, and **Edit**, **Resend link** and **Remove** buttons.

Select **Remove**, then confirm. The dish disappears from the event. Look in `data/trash/`: the dish's folder was moved there rather than deleted.

## What you learned

- The admin creates events and prints labels. Guests never need an account.
- A label URL becomes a dish the first time someone fills in its form.
- Ratings are public, while messages and emails stay private.
- Everything is stored as plain files under `data/`.

## Next steps

- [Deploy to a web server](../how-to/deploy.md)
- [Set up email](../how-to/configure-email.md) so cooks actually receive their edit links
- [Run a live event](../how-to/run-an-event.md)
