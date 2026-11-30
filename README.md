# romsite

Database and website for an emulator catalog (GameCube, Wii, Wii U and more), built with MySQL.

## Getting started

```
git clone https://github.com/WCM20XXv/romsite
```

Before you start working each time, run `git pull`. When you're done:

```
git add .
git commit -m "what you changed"
git push
```

Never commit passwords. Put them in your own `config.php` (or a `.env` file), which `.gitignore` keeps out of the repo.

## Running the site locally (XAMPP)

1. Start Apache and MySQL in XAMPP, and put this folder in `htdocs`.
2. Load the database: run `emulator_site.sql` (it creates `emulator_site` with sample data).
3. Open `http://localhost/romsite/index.php`.

### Database settings

The site reads its database settings from `config.php`. That file is **not** in git, so each person keeps their own.

- On a fresh XAMPP install (user `root`, no password) you don't need to do anything: without `config.php` the site uses the defaults in `config.example.php`.
- If your MySQL has a password, a different user, or another port: copy `config.example.php` to `config.php` and edit the copy. Never commit `config.php`.
- Set `'debug' => true` in your own `config.php` to see the real database error on the page while you're working.

### Demo accounts

After loading `emulator_site.sql` you can log in with these test accounts:

| Username | Password |
|---|---|
| `retro_fan` | `retro-demo-1` |
| `pixelqueen` | `pixel-demo-1` |

They are for local testing only. Delete them before the site goes anywhere public.
