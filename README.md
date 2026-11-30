# romsite

Our class project: a catalog site for GameCube, Wii and Wii U games (about 2,500 of them). MySQL database, PHP pages.

## Setup

You need MySQL 8 (we use Workbench) and PHP. XAMPP gives you both.

1. Run `emulator_site.sql` in Workbench. It builds the database with sample data. Heads up: it drops the database first, so running it again wipes everything.
2. Load the full game list. Open `import_games.sql` and run step 1. Then right-click the `games_import` table, pick Table Data Import Wizard, and import `games.csv`. Then run steps 3 to 7. The comments in the file explain it.
3. Database login: if you're on XAMPP with `root` and no password, skip this. Otherwise copy `config.example.php` to `config.php` and put your settings in the copy. `config.php` is git-ignored, so your password stays on your machine.
4. In the project folder, run `php -S localhost:8000` and go to http://localhost:8000. Or drop the folder in XAMPP's `htdocs` and use Apache.

To try logging in, use one of the test accounts: `retro_fan` / `retro-demo-1` or `pixelqueen` / `pixel-demo-1`.

## Files

- `emulator_site.sql`: creates the tables (consoles, publishers, genres, games, game_genres, users, reviews, favorites)
- `games.csv` and `import_games.sql`: the full game list and the script that loads it
- `database.php`: the database connection, reads `config.php`
- `config.example.php`: default database settings, copy it to `config.php` to change them
- `session.php`: login session setup, every page that uses login includes it
- `index.php`: the main page
- `game.php`: page for one game, with its reviews and favorites
- `style.css`: shared styles
- `signup_setup.php`, `site-login.php`, `site-logout.php`: accounts
- `index-retro-site.html`: static mockup, works without a database
- `data-forretrosite.json` and `pull_json.php`: old way of loading data, you don't need it if you ran `import_games.sql`

## Working together

- `git pull` before you start.
- Add files by name (`git add index.php`), not `git add .`
- Don't commit passwords or `config.php`.
