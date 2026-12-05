# Putting ArgusCMS on a server

`dev/` holds a working example: nginx in front of PHP-FPM (`dev/compose.yml`, `dev/nginx.conf`, `dev/php.ini`).
A live site is the same with your own names and a certificate.

## The web server

- The web root is `public/`, nothing above it. Only `public/index.php` is run as PHP; `dev/nginx.conf` shows how.
- Never PHP's built-in server (`php -S`, `artisan serve`) for a site others reach: it is made for trying things out.
- https, with the certificate at the web server or at the proxy in front of it.

## Before setup

Open the site once: the wizard asks for the **setup code**. It is in `storage/app/setup-code.txt` on the server, so
only someone who can read the server's files can set the site up. The file is removed when setup is done.

## `.env`

| Line | When |
|---|---|
| `APP_URL=https://play.example` | always: the address the site is set up under |
| `TRUSTED_PROXIES=192.0.2.10` | behind a reverse proxy: its address, so the site sees each visitor's own address and knows the page came over https |
| `TRUSTED_PROXIES=192.0.2.10,cloudflare` | behind Cloudflare and a proxy of your own |
| `TRUSTED_HOSTS=play.example,www.play.example` | optional: any other name gets "400 Bad Request" |

The file holds the key and the database passwords: readable by the web server's user only (`chmod 600`). Keep a copy
somewhere safe; without the key the stored realm passwords cannot be read.

In Admin -> Site -> Settings, save **The site's address**. E-mails, the sitemap and link previews use it, whatever
address a request claims. Settings shows a red notice while a proxy sends visitors the site has not been told about;
the same is written to `storage/logs/security-<day>.log`.

## The databases

- The site's own database: a user with rights on that database only.
- The game server's: select on the characters database; select, insert, update and delete on the account tables of
  the login database. Nothing else.
- The remote console (SOAP): reachable from the website's server only, with an account made for the website.

## After an update

`composer install --no-dev`, `php artisan migrate --force`, then restart PHP-FPM. Run `composer audit` now and then.
