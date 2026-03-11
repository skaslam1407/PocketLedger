<?php
// Global bootstrap for PocketLedger.
$config = require __DIR__ . '/../config.php';

date_default_timezone_set($config['app']['timezone'] ?? 'UTC');

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/transactions.php';
