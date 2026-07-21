<?php
require_once 'db.php';

try {
    $driver = $db->getAttribute(PDO::ATTR_DRIVER_NAME);
    
    // Offers table
    if ($driver === 'mysql') {
        $db->exec("CREATE TABLE IF NOT EXISTS offers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            image_path VARCHAR(255),
            link_url VARCHAR(500),
            target_audience VARCHAR(50) DEFAULT 'all', -- all, clients, programmers, moderators
            status VARCHAR(20) DEFAULT 'draft', -- draft, published, archived
            start_date DATETIME,
            end_date DATETIME,
            priority INT DEFAULT 1, -- 1=low, 2=medium, 3=high
            view_count INT DEFAULT 0,
            click_count INT DEFAULT 0,
            created_by INT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } else {
        $db->exec("CREATE TABLE IF NOT EXISTS offers (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            description TEXT,
            image_path TEXT,
            link_url TEXT,
            target_audience TEXT DEFAULT 'all',
            status TEXT DEFAULT 'draft',
            start_date DATETIME,
            end_date DATETIME,
            priority INTEGER DEFAULT 1,
            view_count INTEGER DEFAULT 0,
            click_count INTEGER DEFAULT 0,
            created_by INTEGER,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
    }
    
    // Offer views tracking (for analytics)
    if ($driver === 'mysql') {
        $db->exec("CREATE TABLE IF NOT EXISTS offer_views (
            id INT AUTO_INCREMENT PRIMARY KEY,
            offer_id INT NOT NULL,
            user_id INT,
            ip_address VARCHAR(45),
            user_agent TEXT,
            viewed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (offer_id) REFERENCES offers(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } else {
        $db->exec("CREATE TABLE IF NOT EXISTS offer_views (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            offer_id INTEGER NOT NULL,
            user_id INTEGER,
            ip_address TEXT,
            user_agent TEXT,
            viewed_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
    }
    
    // Create uploads/offers directory
    $offers_dir = __DIR__ . '/uploads/offers';
    if (!is_dir($offers_dir)) {
        mkdir($offers_dir, 0777, true);
    }
    
    echo "Offers tables created successfully!\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}