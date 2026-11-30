<?php
// game.php?id=123 : the detail page for one game.
// Shows the game's facts, genres, average rating and every review.
// Logged-in members can also write/edit their review and add/remove a favorite.
require 'session.php';
require 'database.php';

// ---------------------------------------------------------------
// 1. Which game? Read ?id= from the URL and make sure it's a number.
// ---------------------------------------------------------------
$gameId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$userId = $_SESSION['user_id'] ?? null;

// A random token stored in the session. Our forms send it back, so other
// websites can't secretly submit reviews/favorites for a logged-in member.
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

// ---------------------------------------------------------------
// 2. Handle form posts (review or favorite), then redirect back.
//    Redirecting after a POST means refreshing the page won't resubmit.
// ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $gameId) {
    $back = 'game.php?id=' . $gameId;

    if (!$userId) {
        header("Location: $back&msg=login");
        exit;
    }
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        header("Location: $back&msg=expired");
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'review') {
        $rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
        $body   = trim($_POST['body'] ?? '');
        if (!$rating) {
            header("Location: $back&msg=rating#write");
            exit;
        }
        // The reviews table only allows one row per (user_id, game_id).
        // If this member already reviewed the game, update that review instead.
        $stmt = $pdo->prepare("
            INSERT INTO reviews (user_id, game_id, rating, body)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE rating = VALUES(rating), body = VALUES(body)
        ");
        $stmt->execute([$userId, $gameId, $rating, $body === '' ? null : $body]);
        header("Location: $back&msg=reviewed#reviews");
        exit;
    }

    if ($action === 'favorite') {
        // Toggle: try to delete the favorite; if nothing was deleted, add it.
        $del = $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND game_id = ?");
        $del->execute([$userId, $gameId]);
        if ($del->rowCount() === 0) {
            $add = $pdo->prepare("INSERT IGNORE INTO favorites (user_id, game_id) VALUES (?, ?)");
            $add->execute([$userId, $gameId]);
            header("Location: $back&msg=faved");
        } else {
            header("Location: $back&msg=unfaved");
        }
        exit;
    }

    header("Location: $back");
    exit;
}

// ---------------------------------------------------------------
// 3. Load the game: facts, average rating and review count in one query.
// ---------------------------------------------------------------
$game = false;
if ($gameId) {
    $stmt = $pdo->prepare("
        SELECT g.game_id, g.title, g.release_year, g.description, g.cover_image_url,
               c.name AS console, c.emulator,
               COALESCE(p.name, 'Unknown') AS publisher,
               (SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.game_id = g.game_id) AS avg_rating,
               (SELECT COUNT(*)               FROM reviews r WHERE r.game_id = g.game_id) AS review_count
        FROM games g
        JOIN consoles c        ON g.console_id = c.console_id
        LEFT JOIN publishers p ON g.publisher_id = p.publisher_id
        WHERE g.game_id = ?
    ");
    $stmt->execute([$gameId]);
    $game = $stmt->fetch();
}

$genres = $reviews = [];
$isFavorite = false;
$myReview = null;
$favCount = 0;

if ($game) {
    // Genres for this game (many-to-many through game_genres)
    $stmt = $pdo->prepare("
        SELECT ge.name
        FROM game_genres gg
        JOIN genres ge ON gg.genre_id = ge.genre_id
        WHERE gg.game_id = ?
        ORDER BY ge.name
    ");
    $stmt->execute([$gameId]);
    $genres = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // Every review, newest first
    $stmt = $pdo->prepare("
        SELECT r.user_id, u.username, r.rating, r.body, r.created_at, r.updated_at
        FROM reviews r
        JOIN users u ON r.user_id = u.user_id
        WHERE r.game_id = ?
        ORDER BY r.created_at DESC
    ");
    $stmt->execute([$gameId]);
    $reviews = $stmt->fetchAll();

    // How many members favorited it
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM favorites WHERE game_id = ?");
    $stmt->execute([$gameId]);
    $favCount = (int)$stmt->fetchColumn();

    if ($userId) {
        $stmt = $pdo->prepare("SELECT 1 FROM favorites WHERE user_id = ? AND game_id = ?");
        $stmt->execute([$userId, $gameId]);
        $isFavorite = (bool)$stmt->fetchColumn();

        foreach ($reviews as $r) {
            if ((int)$r['user_id'] === (int)$userId) {
                $myReview = $r;
            }
        }
    }
} else {
    http_response_code(404);
}

// Small helpers
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function stars($n) { $n = (int)round($n); return str_repeat('★', $n) . str_repeat('☆', 5 - $n); }

$messages = [
    'reviewed' => ['notice', 'Thanks! Your review has been saved.'],
    'faved'    => ['notice', 'Added to your favorites! ❤'],
    'unfaved'  => ['notice', 'Removed from your favorites.'],
    'rating'   => ['error',  'Please pick a rating from 1 to 5 stars.'],
    'login'    => ['error',  'Please log in first.'],
    'expired'  => ['error',  'That form expired. Please try again.'],
];
$msg = $messages[$_GET['msg'] ?? ''] ?? null;

$pageTitle = $game ? $game['title'] : 'Game not found';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($pageTitle) ?> - Emulator Site</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="win">
  <div class="titlebar"><span>Emulator Site - Internet Explorer</span><span class="btns"><span>_</span><span>□</span><span>x</span></span></div>
  <div class="menu"><a href="index.php#browse">Browse</a><a href="index.php#consoles">Consoles</a><a href="index.php#reviews">Reviews</a><a href="index.php#favorites">Favorites</a><a href="index.php#join">Join / Log In</a></div>
  <div class="ticker"><span>*** Welcome to the Emulator Site!!! *** Browse the game catalog *** Rate your favorites *** Best viewed at 800x600 in Internet Explorer 6 ***</span></div>

  <div class="page">
    <aside class="side">
      <h3>Menu</h3>
      <ul>
        <li><a href="index.php#browse">Browse Games</a></li>
        <li><a href="index.php#consoles">Consoles</a></li>
        <li><a href="index.php#reviews">Reviews</a></li>
        <li><a href="index.php#favorites">Favorites</a></li>
        <li><a href="index.php#join">Join Us!</a></li>
      </ul>
      <?php if ($game): ?>
        <h3>This Game</h3>
        <p>
          <a href="#details">Details</a><br>
          <a href="#reviews">Reviews (<?= (int)$game['review_count'] ?>)</a><br>
          <a href="#write">Write a review</a>
        </p>
      <?php endif; ?>
      <h3>Member</h3>
      <p>
        <?php if (isset($_SESSION['username'])): ?>
          Logged in as <b><?= h($_SESSION['username']) ?></b><br>
          <form method="POST" action="site-logout.php" style="display:inline"><button type="submit">Log out</button></form>
        <?php else: ?>
          Not logged in.<br><a href="index.php#join">Log in or join</a>
        <?php endif; ?>
      </p>
    </aside>

    <main class="main">
      <p class="crumbs"><a href="index.php#browse">&laquo; Back to the game catalog</a></p>

<?php if (!$game): ?>
      <h1>GAME NOT FOUND</h1>
      <div class="box">
        <b>Sorry, we couldn't find that game!</b><br>
        The link may be old, or the game was removed from the catalog.
        <br><br><a href="index.php#browse"><button type="button">Browse all games</button></a>
      </div>
<?php else: ?>
      <h1><?= h($game['title']) ?></h1>

      <?php if ($msg): ?>
        <div class="<?= $msg[0] ?>"><?= h($msg[1]) ?></div>
      <?php endif; ?>

      <h2 id="details">🎮 Game Info</h2>
      <table class="facts">
        <tr><th>Console</th><td><?= h($game['console']) ?></td></tr>
        <tr><th>Publisher</th><td><?= h($game['publisher']) ?></td></tr>
        <tr><th>Release year</th><td><?= h($game['release_year'] ?? '') ?></td></tr>
        <tr><th>Genres</th><td>
          <?php foreach ($genres as $g): ?><span class="tag"><?= h($g) ?></span><?php endforeach; ?>
          <?php if (!$genres): ?><i>none listed</i><?php endif; ?>
        </td></tr>
        <?php if ($game['emulator']): ?>
          <tr><th>Play it with</th><td><?= h($game['emulator']) ?></td></tr>
        <?php endif; ?>
        <tr><th>Rating</th><td>
          <?php if ($game['review_count'] > 0): ?>
            <span class="stars"><?= stars($game['avg_rating']) ?></span>
            <b><?= h($game['avg_rating']) ?></b> / 5 from <?= (int)$game['review_count'] ?> review<?= $game['review_count'] == 1 ? '' : 's' ?>
          <?php else: ?>
            <i>No reviews yet. Be the first!</i>
          <?php endif; ?>
        </td></tr>
        <tr><th>Favorites</th><td>❤ <?= $favCount ?> member<?= $favCount === 1 ? '' : 's' ?></td></tr>
      </table>

      <?php if ($game['description']): ?>
        <p><?= nl2br(h($game['description'])) ?></p>
      <?php endif; ?>

      <div class="bar">
        <?php if ($userId): ?>
          <form method="POST" action="game.php?id=<?= (int)$gameId ?>">
            <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
            <input type="hidden" name="action" value="favorite">
            <?php if ($isFavorite): ?>
              <button type="submit"><span class="fav-on">❤</span> Remove from Favorites</button>
            <?php else: ?>
              <button type="submit">♡ Add to Favorites</button>
            <?php endif; ?>
          </form>
        <?php else: ?>
          <button type="button" disabled>♡ Add to Favorites</button>
          <span><a href="index.php#join">Log in</a> to save favorites.</span>
        <?php endif; ?>
      </div>

      <h2 id="reviews">★ Member Reviews (<?= (int)$game['review_count'] ?>)</h2>
      <?php if (!$reviews): ?>
        <p><i>Nobody has reviewed this game yet.</i></p>
      <?php endif; ?>
      <?php foreach ($reviews as $r): ?>
        <div class="rev">
          <span class="stars"><?= stars($r['rating']) ?></span>
          <b><?= h($r['username']) ?></b>
          <small>&middot; <?= h(date('M j, Y', strtotime($r['created_at']))) ?><?= $r['updated_at'] ? ' (edited)' : '' ?></small>
          <?php if ($r['body'] !== null && $r['body'] !== ''): ?>
            <br>&ldquo;<?= nl2br(h($r['body'])) ?>&rdquo;
          <?php endif; ?>
        </div>
      <?php endforeach; ?>

      <h2 id="write">✎ <?= $myReview ? 'Edit Your Review' : 'Write a Review' ?></h2>
      <?php if ($userId): ?>
        <div class="box review-form">
          <form method="POST" action="game.php?id=<?= (int)$gameId ?>">
            <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
            <input type="hidden" name="action" value="review">
            <label>Rating
              <select name="rating" required>
                <option value="">Pick...</option>
                <?php for ($i = 5; $i >= 1; $i--): ?>
                  <option value="<?= $i ?>" <?= $myReview && (int)$myReview['rating'] === $i ? 'selected' : '' ?>><?= stars($i) ?> (<?= $i ?>)</option>
                <?php endfor; ?>
              </select>
            </label>
            <br>
            <label>Your review (optional)
              <textarea name="body" maxlength="2000"><?= h($myReview['body'] ?? '') ?></textarea>
            </label>
            <button type="submit"><?= $myReview ? 'Update Review' : 'Post Review' ?></button>
          </form>
        </div>
      <?php else: ?>
        <div class="box"><a href="index.php#join">Log in or join the club</a> to write a review.</div>
      <?php endif; ?>
<?php endif; ?>

      <p class="tiny">&copy; 2026 Emulator Site. Game titles belong to their respective owners.</p>
    </main>
  </div>
  <div class="status"><span>Done</span><span>🌐 Internet</span></div>
</div>
</body>
</html>
