<?php
// =============================================================
// Database settings: EXAMPLE file (this one IS committed to git)
// =============================================================
// How to use it:
//   1. Copy this file and name the copy  config.php
//   2. Change the values in config.php to match YOUR computer.
//
// config.php is listed in .gitignore, so your real password never
// gets pushed to GitHub. If config.php doesn't exist, the site falls
// back to these defaults, which work on a fresh XAMPP install.
//
// You can also set any of these with environment variables
// (DB_HOST, DB_NAME, DB_USER, DB_PASS, DB_PORT), handy on a real server.

return [
    'host'    => 'localhost',
    'name'    => 'emulator_site',
    'user'    => 'root',
    'pass'    => '',      // Default XAMPP has no password for root
    'port'    => 3306,
    'charset' => 'utf8mb4',

    // true = show the real database error on the page (only for your own laptop).
    // Keep this false anywhere other people can see the site.
    'debug'   => false,
];
