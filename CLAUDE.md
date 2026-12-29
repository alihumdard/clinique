# Working on this project

Clinique Juridique FSJP-UAM: a Laravel 12 site (public site + admin + Registre)
for the legal clinic of Université Abdou Moumouni, Niamey. The client reviews
it and sends feedback in French; the developer relays it.

Read `docs/CONTEXT.md` for the architecture decisions (two databases, the
Registre, what is deliberately missing). This file holds the working rules.

## Talking to the developer

- **Reply in Roman Urdu**, short and plain.
- Client messages: Roman Urdu first, then French, short WhatsApp style, no
  code boxes, no lists of page names unless asked.

## Live site and deploy

- Live: https://clinique.40-160-97-168.sslip.io (app in `/var/www/clinique`).
- SSH from the dev machine does not work: give the developer one
  copy-paste command, in a code block, and let them run it:

```
cd /var/www/clinique && git pull origin main && npm run build && php artisan migrate --force && php artisan migrate --database=registre --path=database/migrations/registre --force && php artisan config:cache && php artisan route:cache && php artisan view:clear && sudo systemctl restart $(systemctl list-units --type=service --no-legend | grep -o -E 'php[0-9.]*-fpm' | head -1)
```

- The server keeps a **route cache**: without `route:cache` in the deploy,
  a new or changed route (or its middleware) is not live — the Registre
  permission middleware was ignored once for this reason (December 2026).
- Registre migrations are not picked up by the plain `migrate`; the second
  `migrate` line runs them.

- **Never** put `php artisan config:clear` in a deploy command: it once left
  the live site without its APP_KEY (500 on every page). Use `config:cache`.
- **Never** run `key:generate` on the server: it would make the encrypted
  Registre data unreadable.
- If `git pull` fails with "Permission denied":
  `sudo chown -R hxpeed:www-data /var/www/clinique` then retry, and always
  follow it with
  `sudo chmod -R ug+rwX storage bootstrap/cache && sudo find storage bootstrap/cache -type d -exec chmod g+s {} +`.
  Without the group write bit PHP (www-data) cannot save uploads, and Laravel
  drops a failed image silently: the row saves with the placeholder picture
  (happened to actualités and rapports annuels, December 2026).
- Always restart PHP-FPM after a deploy (opcache keeps old code).

## Accounts used for review

All review accounts have the password `password` (the developer's decision;
change before real use). Set them with
`php artisan db:seed --class=DemoAccountsSeeder --force`.

- Admin panel `/admin/login`: admin@clinique-fsjp.ne (administrator — keep this
  email), editeurclinique@gmail.com (coordinateur), membreclinique@gmail.com (membre).
- Registre `/registre/connexion`: accounts from `RegistreSeeder` (coordinateur,
  encadrant, etudiant, administrateur_technique). Admin accounts do not log in here.

## Content and images

- Real content added by the Clinic (activities, team) goes in as **content
  migrations** guarded by `app()->runningUnitTests()` — see
  `database/migrations/2026_12_12_000001_add_boukoki_activity.php`.
  Activity bodies are plain text (printed with line breaks), not HTML.
- **Do not delete the demo entries** (articles, videos, fiches, reports): the
  developer wants them kept; only their images were made real.
- Bundled images live in `public/images/photos/` (Clinic photos),
  `public/images/team/`, `public/images/placeholders/` (all now real Clinic
  photos under the old names). Resize new photos to 1600px wide, write a
  `.jpg` and a `.webp`, then run `php scripts/make-image-variants.php`
  (never `--force`).
- Image URLs carry `?v=filemtime` (`App\Support\Media::asset`) because the
  server caches images for a month; keep using it for any bundled image.
- Page banners are 1600x535: navy on the left, photo on the right.
- Tailwind v4: a new class needs `npm run build`.

## Tests

`php artisan test` — 803 pass and **10 fail already** (partner without website,
fees ×3, presaisine ×2, tarifs ×2, contact, SEO heading level). A change is fine
when the count stays at 10.

## Git

Work on `main`, commit with a clear message, push. Untracked client folders in
the root (`boukoki/`, `lossogougou/`, `images-new/`, zips, `mock design/`) are
source material: do not commit them.
