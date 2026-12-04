# Tutorial: run a practice event

In this tutorial you'll walk through a whole event on your own server, playing every role yourself: you'll create the event as the admin, scan a label and post a contribution as a guest, leave feedback, and read that feedback as the contributor. At the end you'll delete the practice event so nothing is left behind.

It takes about 15 minutes.

## Before you start

You need:

- Potluck installed on your web server, with `base_url` and email configured. If you haven't done that yet, follow [Deploy to a web server](../how-to/deploy.md) and [Set up email](../how-to/configure-email.md) first.
- A computer, which you'll use as the **admin**.
- A phone with a camera, which you'll use as a **guest**. Because the phone isn't logged in as admin, it sees exactly what your guests will see.
- Any photo on your phone to use as the contribution photo.

In the steps below, `https://potluck.example.com` stands for your own site's address.

## 1. Log in as the admin

On your computer, open `https://potluck.example.com/admin` and log in with the password you chose when you deployed.

You'll see the **Events** page, with a **Create an event** form below the list.

## 2. Create an event

Fill in the form:

- **Name:** `Practice Potluck`
- **Date:** any date
- **Description:** `Bring something to share!`

Select **Create event**. You land on the event's admin page, which shows:

- the public **event link** and a QR code for it,
- a **QR labels for contributions** section,
- an empty **Contributions** table,
- the event details form.

## 3. Make a label sheet

Under **QR labels for contributions**, set **How many** to `6` and select **Make label sheet**.

A new tab opens with six labels. Each has a QR code and a short ID, like `k7m2qx`. At a real event you'd print these and cut them apart. For the practice run, you can leave them on the screen and scan them from there.

## 4. Post a contribution as a guest

Point your phone's camera at one of the labels on your screen and open the link it finds.

Because nobody has used that label yet, the phone shows the **Tell us about your contribution** form. Fill it in:

- **What did you bring?:** `Lemon bars`
- **Your name:** your name
- **Photo of your contribution:** pick or take any photo
- **This contribution contains:** tick **Eggs**, **Milk / dairy** and **Wheat**
- **This contribution is:** tick **Vegetarian**
- **Your email:** your own email address

Select **Post my contribution**.

The phone now shows the finished contribution page, with a green message saying your edit link has been emailed.

> If you see a yellow message with a link instead, the email couldn't be sent. The contribution is still saved, so you can carry on using that link for step 7. Afterward, see the troubleshooting section of [Set up email](../how-to/configure-email.md).

## 5. Browse the event page

On the phone, select **All contributions** at the top. Your lemon bars appear as a card.

Open **Filter by allergens and diet** and tick **Eggs** under "Hide contributions that contain". The card disappears, and the counter shows 0 of 1 contributions. Untick it again.

## 6. Leave feedback

Still on the phone, open the lemon bars and scroll to **Leave feedback**. Pick 4 stars, enter a name and email, write `Perfectly tart!`, and select **Send feedback**.

The contribution now shows `4.0 from 1 rating`. Your message doesn't appear on the page, because messages go only to the contributor.

## 7. Read feedback as the contributor

Check your email. You should have two messages:

- **Your contribution to Practice Potluck**, with the private edit link.
- **New feedback on your Lemon bars**, with the rating and message.

Open the edit link from either email. This is the contributor's private page. The **Feedback** section at the bottom shows the 4-star rating and `Perfectly tart!`.

Try an edit: change the name to `Lemon bars (gluten-free crust)`, untick **Wheat**, and select **Save changes**. Then select **View public page** to see the change.

## 8. Moderate as the admin

Back on your computer, open the event's admin page (**All events**, then **Practice Potluck**). The **Contributions** table now lists the lemon bars, with the contributor's email, the rating, and three buttons:

- **Edit** opens the same edit page the contributor sees, without needing their link.
- **Resend link** emails the contributor their edit link again.
- **Remove** takes the contribution off the event.

Select **Edit** and scroll to the feedback. As the admin you can also see the reviewer's email, and each entry has a **Delete feedback** link.

## 9. Clean up

At the bottom of the event's admin page, select **Delete event** and confirm. The event and its contribution disappear from the site.

Nothing is destroyed: the event's folder was moved to `data/trash/` on the server, where you could restore it if you needed to.

## What you learned

- The admin creates events and prints labels. Guests never need an account.
- A label becomes a contribution the first time someone fills in its form.
- Contributors manage their contribution through a private link sent by email.
- Ratings are public, while messages and email addresses stay private.
- Deleting moves things to the trash instead of destroying them.

## Next steps

- [Run a live event](../how-to/run-an-event.md)
- [Customize the app](../how-to/customize.md), for example the allergen list or colors
- [Back up, restore and recover](../how-to/backup-and-restore.md)
