<?php
require_once __DIR__ . '/../src/db.php';
function getDB(): PDO { return db(); }
