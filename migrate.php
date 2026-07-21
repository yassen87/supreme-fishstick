<?php
require_once 'db.php';
try {
    $db->exec('ALTER TABLE projects ADD COLUMN time_unit VARCHAR(20) DEFAULT "hours"');
    echo 'Added time_unit column\n';
} catch (Exception $e) {
    echo 'time_unit may exist: ' . $e->getMessage() . '\n';
}
try {
    $db->exec('CREATE TABLE IF NOT EXISTS meeting_results (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        project_id INTEGER NOT NULL,
        programmer_id INTEGER NOT NULL,
        meeting_date DATETIME NOT NULL,
        meeting_result TEXT,
        recording_path TEXT,
        notes TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )');
    echo 'Created meeting_results table\n';
} catch (Exception $e) {
    echo 'meeting_results error: ' . $e->getMessage() . '\n';
}
echo 'Migration done';