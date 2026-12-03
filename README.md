# Emoji add-on — website

The website of the [Emoji add-on](https://github.com/Sav22999/emoji): <https://www.emojiaddon.com>.

Plain PHP, HTML, CSS and JavaScript: no framework, no build step, no dependencies to install.
The interface is made with [SavComponents](https://www.savcomponents.com) (Glass style) and the palette of the add-on's icon.

## What is inside

| Path | What it is |
|---|---|
| `index.php`, `install/`, `help/`, `news/`, `release-notes/`, `donate/`, `newsletter/`, `privacy/` | The pages: one folder each |
| `emojis/` | "All the emojis" (the add-on's emojis, with its search) and `emojis/events/` ("Emojis by event") |
| `emojis/data/<lang>.json` | The emojis, built from the add-on (see below) |
| `emojis/svg/` | SavEmojis Color pictures of every emoji, used everywhere on the site (`php setup/build-emoji-svg.php ../emoji-savemojis/savemojis/svg 1.0`, from the add-on repository, branch `savemojis-color`) |
| `admin/` | The admin portal: release notes, news, help articles, media, events, suggestions, emoji data, settings |
| `api/` | `releases/` (release notes as JSON), `suggest/` and `challenge/` (the suggestion form) |
| `include/` | Shared code: database, settings, posts, events, suggestions, mail, header and footer |
| `lang/en.json` | Every word of the interface |
| `route.php` | Single posts, events, the feed, the sitemap and the redirects from the old WordPress addresses |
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
   and the starter set of events, and creates your account. It asks for the `$setup_key` and stops working once
   an administrator exists.
4. In the portal go through **Settings** (numbers of the stores, links, the address for suggestion emails).
5. Check that `uploads/` and `emojis/data/` are writable by PHP (media uploads, emoji data updates).

The old WordPress tables (`wp_emoji_*`) are not used by this site: remove them only after checking that the new
site works, and after exporting the newsletter subscribers (see below).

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
