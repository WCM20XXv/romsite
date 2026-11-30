# romsite

Catalog site for GameCube, Wii and Wii U games (about 2,500). MySQL database, PHP pages.

## Setup

Requires MySQL 8 and PHP (or XAMPP, which has both).

1. Run `emulator_site.sql` in MySQL Workbench. This creates the database and sample data. It drops the database first, so rerunning it deletes all data.
2. Open `import_games.sql` and run step 1. Right-click the `games_import` table, choose Table Data Import Wizard, and import `games.csv`. Then run steps 3 to 7.
3. If your MySQL login is not `root` with no password, copy `config.example.php` to `config.php` and enter your settings there. `config.php` is in `.gitignore`.
4. In the project folder, run `php -S localhost:8000` and open http://localhost:8000. With XAMPP, put the folder in `htdocs` and start Apache.

Test accounts: `retro_fan` / `retro-demo-1` and `pixelqueen` / `pixel-demo-1`.

## Files

- `emulator_site.sql`: creates the tables (consoles, publishers, genres, games, game_genres, users, reviews, favorites)
- `games.csv`: full game list
- `import_games.sql`: loads `games.csv` into the database
- `database.php`: database connection, reads `config.php`
- `config.example.php`: default database settings
- `session.php`: login session setup
- `index.php`: main page
- `game.php`: single game page with reviews and favorites
- `style.css`: shared styles
- `signup_setup.php`, `site-login.php`, `site-logout.php`: sign up, log in, log out
- `index-retro-site.html`: static mockup, no database needed
- `data-forretrosite.json`, `pull_json.php`: older data import, replaced by `import_games.sql`

## Git

- Run `git pull` before starting work.
- Add files by name (`git add index.php`) instead of `git add .`
- Do not commit passwords or `config.php`.
