<?php
require_once 'db.php';
$cols = $db->query('PRAGMA table_info(device_requests)')->fetchAll();
foreach ($cols as $c) echo $c['name'] . "\n";