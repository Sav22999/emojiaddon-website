# Emoji add-on — website

The website of the [Emoji add-on](https://github.com/Sav22999/emoji): <https://www.emojiaddon.com>.

Plain PHP, HTML, CSS and JavaScript: no framework, no build step, no dependencies to install.
The interface is made with [SavComponents](https://www.savcomponents.com) (Glass style) and the palette of the add-on's icon.

## What is inside

| Path | What it is |
|---|---|
| `index.php`, `install/`, `help/`, `news/`, `release-notes/`, `donate/`, `newsletter/`, `privacy/` | The pages: one folder each |
| `emojis/` | "All the emojis" (the add-on's emojis, with its search), `emojis/events/` ("Emojis by event") and `emojis/week/` ("Emoji of the week") |
| `emojis/data/<lang>.json` | The emojis, built from the add-on (see below) |
| `emojis/data/unicode.json` | The official data of every emoji (CLDR name, code points, Emoji version, category), for the emoji of the week: `php setup/build-unicode.php <path of emoji-test.txt>` |
| `emojis/svg/` | SavEmojis Color pictures of every emoji, used everywhere on the site (`php setup/build-emoji-svg.php ../emoji-savemojis/savemojis/svg 1.0`, from the add-on repository, branch `savemojis-color`) |
| `admin/` | The admin portal: release notes, news, help articles, media, events, emoji of the week, suggestions, emoji data, settings |
| `api/` | `releases/` (release notes as JSON), `suggest/` and `challenge/` (the suggestion form) |
| `include/` | Shared code: database, settings, posts, events, emoji of the week, suggestions, mail, header and footer |
| `lang/en.json` | Every word of the interface |
| `route.php` | Single posts, events, the emojis of past weeks, the feed, the sitemap and the redirects from the old WordPress addresses |
| `setup/` | Installation and the script that builds the emoji data |
| `uploads/` | Images of the posts (the ones of the old site kept their `year/month/` path) |
| `_wordpress-old/` | The old WordPress site, kept aside and git-ignored. Delete it when the new site is live |

## Run it on your computer

```bash
cp include/credentials-sample.php include/credentials.php   # then set $db_driver = "sqlite"
php setup/install.php --admin=yourname                      # tables, content of the old site, your account
php -S localhost:8094 router.php
```

Open <http://localhost:8094> and <http://localhost:8094/admin/>. With SQLite the database is a file in `data/`
(git-ignored); with `$mail_mode = "log"` emails are written to `data/mail.log` instead of being sent.

## Put it online

Requirements: PHP 8.1 or newer with PDO (MySQL), mbstring, intl, dom and fileinfo; Apache with mod_rewrite.

1. Upload everything except `_wordpress-old/`, `data/`, `.idea/`, `.claude/` and `include/credentials.php`.
2. On the server copy `include/credentials-sample.php` to `include/credentials.php` and fill it in: the MySQL
   database (the same one of the old site is fine: the tables of this site start with `ea_`), a long random
   `$setup_key`, and the SMTP account for the notifications.
3. Open `https://www.emojiaddon.com/admin/setup/`: it creates the tables, imports the 64 posts of the old site plus the one about the new site
   the starter set of events and the candidates for the emoji of the week, and creates your account. It asks for the `$setup_key` and stops working once
   an administrator exists.
4. In the portal go through **Settings** (numbers of the stores, links, the address for suggestion emails).
5. Check that `uploads/` and `emojis/data/` are writable by PHP (media uploads, emoji data updates, the pictures of
   the emoji of the week in `uploads/emoji-fonts/`), and that PHP can make HTTPS requests (curl, or `allow_url_fopen`).

The old WordPress tables (`wp_emoji_*`) are not used by this site: remove them only after checking that the new
site works, and after exporting the newsletter subscribers (see below).

## Sign in with SavAccount

The admin portal can show **Continue with SavAccount** (https://www.savaccount.eu, OpenID Connect) next to the username
and password, which keep working. It is off until it is configured.

1. In the SavAccount panel (https://www.savaccount.eu/services, two-step verification needed) create a **confidential**
   service with exactly these redirect addresses, with the final slash:
   - `https://www.emojiaddon.com/admin/login/savaccount/`
   - `http://localhost:8094/admin/login/savaccount/` (only for running the site on your computer)

   The address is always `$site_url` + `/admin/login/savaccount/`: on another domain, register that one. Scopes:
   `openid` and `email` (the address is only shown in Admin → Account). Turning on "two-step verification required"
   for the service is a good idea: SavAccount then asks it at every sign-in to this portal.
2. Copy the client ID and the client secret into `include/credentials.php`: `$savaccount_client_id` and
   `$savaccount_client_secret` (`$savaccount_issuer` stays `https://www.savaccount.eu`). PHP needs curl and openssl.
3. Sign in with your password, open **Admin → Account** and press "Continue with SavAccount" under SavAccount (your
   password is asked again). On a site installed before this feature the card first offers to create the two new
   columns of the administrators' table. Unlink it from the same card.

Each administrator links their own SavAccount. The portal recognises it only by the identifier SavAccount gives this
site: SavAccount never creates administrators and an email address alone never signs anyone in; a SavAccount that is not
linked gets "not linked to any administrator" and nothing more. What a sign-in checks: state, PKCE (S256), the code
exchanged on the server with the secret, the ID token's RS256 signature (SavAccount's keys are kept in the settings
table for an hour), issuer, audience, expiry and nonce; failures count towards a limit per address (10 in 15 minutes).

## After each release of the add-on

1. **Release note**: Admin → Release notes → New. Ticking "This is the current version" updates the version
   shown on the site.
2. **Emoji data**: with the add-on repository next to this one run `php setup/build-emojis.php ../emoji` and
   upload `emojis/data/`, or upload `js/emojis.js` in Admin → Emoji data.
3. If the Emoji standard or the numbers changed: Admin → Settings → The add-on.

## Newsletter (SavNewsletters)

The form on `/newsletter/` is the SavNewsletters widget: an iframe, so the address typed in it never reaches
this site.

1. In SavNewsletters create the group and set its SMTP account (without it the form says it is not ready).
2. Open the group's **Share** tab: the slug is the word in `data-savnewsletters="…"`.
3. Write it in Admin → Settings → Newsletter. Until then the page says "subscriptions open soon".

To move the subscribers of the old site: export the confirmed ones from the WordPress "Newsletter" plugin as CSV
(a column `email`, optionally `lang`), then SavNewsletters → Subscribers → Import CSV. Leave out who unsubscribed.

## Suggestions and spam

Visitors can suggest an emoji, a keyword or report a problem from `/emojis/`. Suggestions are anonymous, land in
Admin → Suggestions and are emailed to the address set in the settings (never to anyone else).
What keeps robots out: a hidden field, a small proof of work solved by the browser, no links allowed in the text,
5 suggestions an hour per address and 150 a day in total, and at most 6 emails an hour and 20 a day.
A switch in the settings closes the form.

## Events

Admin → Events. Each event has its emojis (only the ones the add-on has are kept) and a day: the same every year,
relative to Easter, the n-th weekday of a month, or one exact date for holidays that follow another calendar —
those (Lunar New Year, Hanukkah, Diwali in the starter set) need their next date every year, and the dashboard
reminds you when one is over. While an event is on, it is shown on the home page.

## Emoji of the week

`/emojis/week/` shows one emoji every ISO week (`2026-W49`), with a card on the home page; past weeks stay at
`/emojis/week/2026-w48/` (future weeks are not public). Each week has a curiosity, the official Unicode data
(`emojis/data/unicode.json`), the `:alias:` and the keywords that find it in the add-on (checked against the same
search as the popup) and how SavEmojis Color, the visitor's own system, Twemoji, Noto Color Emoji and OpenMoji draw it.

- **Election.** When a page needs the current week and it has no emoji yet, one is elected from the pool and stored:
  first the candidates of the events happening that week, then the ones of its month, then any; never one used
  within 26 weeks, and one never used if possible. The draw depends only on the week and the database, so two
  requests at the same moment agree (the unique key on the week settles the rest).
- **Pool.** The candidates live in the table `ea_emoji_week_pool`, filled by the setup from
  `setup/seed/emoji-week.json` (each with its curiosity, months and event slugs). Admin → Emoji of the week: edit or add
  candidates, change the emoji or the curiosity of this week and of the next ones, elect one again, or elect the next
  weeks early to check them. When a week is elected its curiosity is copied there, so past pages never change by themselves.
- **Other fonts.** The server downloads the pictures of Twemoji, Noto Color Emoji and OpenMoji once, when an emoji is
  elected, into `uploads/emoji-fonts/` (git-ignored), after checking that they are plain SVG drawings; pages serve them
  from there, so visitors' browsers never contact anyone else. A set that cannot be downloaded is not shown and is
  tried again after a day. The versions are pinned in `include/emoji-fonts.php`.
- **A site installed before this feature:** open Admin → Emoji of the week once (it offers to create the two tables),
  or run `php setup/install.php`.
- **After a new Emoji version:** download the new `emoji-test.txt` from https://unicode.org/Public/emoji/latest/ and run
  `php setup/build-unicode.php emoji-test.txt`; update the versions in `include/emoji-fonts.php` when the sets catch up.

## Languages

The site is in English. It is ready for more: every file in `lang/` is a language. Copy `en.json` to, say,
`it.json`, set its `"name"` and translate it: the language menu, the `hreflang` links and the detection of the
browser's language switch on by themselves. With one language there is no menu.

## Maintenance mode

See `.maintenance-sample`.

## Licence and credits

The code is released under the [Mozilla Public License 2.0](LICENSE), like the add-on.
Third-party fonts, SavEmojis Color and the other credits are in [NOTICE.md](NOTICE.md).

Emoji add-on and this website are by [Saverio Morelli](https://www.saveriomorelli.com).

## Before you commit

`include/credentials.php`, `data/` (database, mail log, local admin login) and `_wordpress-old/` are git-ignored
and must stay out of the repository: `git status` should never list them.
