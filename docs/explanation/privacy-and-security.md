# Privacy and security model

Potluck is designed for a friendly, low-stakes setting: people sharing food at a community event. Its protections are sized for that. It keeps personal details private and makes casual misuse awkward, but it isn't built to withstand a determined attacker, and it shouldn't hold anything more sensitive than contribution listings.

## Who can do what

| Person | Can |
|---|---|
| Anyone with the event link | Browse contributions, see average ratings, leave feedback, post a contribution on any unused label URL while the event is open. |
| A contributor with their edit link | Edit their own contribution and read all feedback on it (names and messages, not emails). |
| The admin | Everything: create and delete events, edit or remove any contribution, delete feedback, see all email addresses, resend edit links. |

There are no other accounts. This is deliberate: asking guests to sign up at a potluck means most of them won't.

## Unguessable URLs instead of access control

Events are reached by a 12-character random ID, for example `/qndfb838pugb`. With 31 possible characters per position there are roughly 7 × 10^17 combinations, so an event can't be found by guessing. Only people you share the link with, or who scan a code at the event, will see it. Pages also ask search engines not to index them.

This is "security by obscurity" in the literal sense, and that's acceptable here. The event page is meant to be seen by everyone at the event, so the goal is only to keep it out of strangers' way.

## Edit links as bearer tokens

Each contribution has a random 128-bit `edit_token`. The edit link contains it, and anyone holding the link can edit the contribution. That's the same model as a "magic link" or a shared document link:

- **Pros:** no passwords to forget, works from any device, nothing for guests to set up.
- **Cons:** anyone the contributor forwards the email to can edit the contribution.

Tokens are compared in constant time. They're stored in plain text in `item.json` so the admin can resend them. Since `data/` is never served, that's an acceptable trade for this setting. Use HTTPS so links aren't exposed on the network.

## What stays private

**Email addresses.** Contributors' and reviewers' emails are never shown on public pages. A contributor's email is used only to send their edit link and feedback notifications. A reviewer's email is visible only to the admin, where it lets one person's repeat rating replace their earlier one and lets the admin follow up on abuse. The forms tell people this at the point where they type their address.

**Feedback messages.** Only the average rating is public. Names and messages are shown on the contributor's private page and to the admin. The idea is that candid comments ("a bit salty for me") are more useful, and kinder, when they go to the contributor instead of the whole room.

**Stored data.** Everything is in `data/`, which the bundled web server rules block entirely. Photos are only reachable through the app's media route, and only while the contribution exists.

## Abuse resistance

- **Rating stuffing.** One rating per email address per contribution, so posting again replaces the earlier entry. Someone can still invent addresses. If that matters, the admin can delete entries.
- **Spam bots.** Public forms include a hidden "website" field that people never see but bots often fill in. Submissions that fill it are quietly discarded.
- **Malicious uploads.** File types are checked from the file contents, not the name or the browser's claim. Only JPEG, PNG, WebP and GIF are accepted, and files are served back with their checked type plus `nosniff`.
- **Cross-site scripting.** All user text is HTML-escaped on output.
- **Cross-site request forgery.** Every admin form carries a per-session token. Public forms don't, because they don't act on anyone's behalf.
- **Password guessing.** A failed admin login waits one second before responding. Passwords are hashed with PHP's `password_hash()`.
- **Leftover labels.** Closing an event stops new contributions, so a label picked up later can't add one.

## Known limits

These are acceptable for a potluck, but you should know about them:

- **First visitor sets the admin password.** Until you've visited `/admin` on a new install, anyone who finds it can claim the admin account. Set it immediately after deploying.
- **No login lockout.** The one-second delay slows guessing but doesn't stop it. Use a long password.
- **No rate limiting.** A determined person could post many contributions on made-up label URLs or flood feedback. The admin can clean up, and closing the event stops new contributions.
- **Edit links don't expire.** Anyone with an old link can edit that contribution for as long as the event exists.
- **Allergen information is self-reported.** The app shows what contributors tick, nothing more. Pages say so, and encourage people with serious allergies to check the label photos and ask the contributor.

If you need stronger guarantees, such as real per-guest accounts, audit trails or guarded personal data, this app isn't the right foundation.
