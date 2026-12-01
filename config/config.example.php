<?php
// Copy this file to config/config.php and fill in your values. config.php is git-ignored.
return [
    'db_host' => 'localhost',
    'db_name' => 'parceltrack',
    'db_user' => 'root',
    'db_pass' => '',

    // TEMPORARY: enables public/dev_login.php on localhost until M1's login exists.
    // Never set to true on a shared or production server.
    'dev_login' => false,
];
