<?php
// db.php - Database connection with MySQL/SQLite fallback for TransSystem

$config = require __DIR__ . '/config.php';

$db_config = $config['database'];
$db = null;
$using_fallback = false;

try {
    if ($db_config['driver'] === 'mysql') {
        $dsn = "mysql:host={$db_config['host']};dbname={$db_config['name']};charset={$db_config['charset']}";
        $db = new PDO($dsn, $db_config['username'], $db_config['password'], $db_config['options'] ?? []);
    } else {
        throw new Exception('Using SQLite fallback');
    }
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    // If MySQL connection fails or is not configured, fall back to SQLite
    $using_fallback = true;
    $db_file = $db_config['sqlite_path'] ?? __DIR__ . '/database.db';
    try {
        $db = new PDO("sqlite:$db_file");
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    } catch (PDOException $e2) {
        die("Fatal database error: " . $e2->getMessage());
    }
}

// Make config globally available
$GLOBALS['app_config'] = $config;

// Table schema helper function (works for both MySQL and SQLite)
try {
    if (!$using_fallback) {
        // MySQL Tables Setup
        $db->exec("CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(100) NOT NULL UNIQUE,
            email VARCHAR(150) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            phone VARCHAR(50),
            whatsapp VARCHAR(50),
            role VARCHAR(20) NOT NULL DEFAULT 'client',
            google_id VARCHAR(255) NULL UNIQUE,
            avatar VARCHAR(500) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // Add google_id and avatar columns for existing installations
        try { $db->exec("ALTER TABLE users ADD COLUMN google_id VARCHAR(255) NULL UNIQUE"); } catch (PDOException $e) {}
        try { $db->exec("ALTER TABLE users ADD COLUMN avatar VARCHAR(500) NULL"); } catch (PDOException $e) {}

        $db->exec("CREATE TABLE IF NOT EXISTS requests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            client_name VARCHAR(150) NOT NULL,
            business_name VARCHAR(150) NOT NULL,
            phone VARCHAR(50) NOT NULL,
            whatsapp VARCHAR(50) NOT NULL,
            system_type VARCHAR(150) NOT NULL,
            notes TEXT NULL,
            status VARCHAR(50) NOT NULL DEFAULT 'Pending',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    } else {
        // SQLite Tables Setup
        $db->exec("CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            email TEXT NOT NULL UNIQUE,
            password TEXT NOT NULL,
            phone TEXT,
            whatsapp TEXT,
            role TEXT NOT NULL DEFAULT 'client',
            google_id TEXT NULL UNIQUE,
            avatar TEXT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $db->exec("CREATE TABLE IF NOT EXISTS requests (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER,
            client_name TEXT NOT NULL,
            business_name TEXT NOT NULL,
            phone TEXT NOT NULL,
            whatsapp TEXT NOT NULL,
            system_type TEXT NOT NULL,
            notes TEXT,
            status TEXT NOT NULL DEFAULT 'Pending',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        )");

        // Ensure requests table has user_id column in SQLite
        $has_user_id = false;
        $columns = $db->query("PRAGMA table_info(requests)")->fetchAll();
        foreach ($columns as $col) {
            if ($col['name'] === 'user_id') {
                $has_user_id = true;
                break;
            }
        }
        if (!$has_user_id) {
            $db->exec("ALTER TABLE requests ADD COLUMN user_id INTEGER");
        }

        // Ensure users table has google_id and avatar columns (for existing DBs)
        $has_google_id = false;
        $has_avatar = false;
        $user_cols = $db->query("PRAGMA table_info(users)")->fetchAll();
        foreach ($user_cols as $col) {
            if ($col['name'] === 'google_id') $has_google_id = true;
            if ($col['name'] === 'avatar') $has_avatar = true;
        }
        if (!$has_google_id) {
            $db->exec("ALTER TABLE users ADD COLUMN google_id TEXT NULL");
        }
        if (!$has_avatar) {
            $db->exec("ALTER TABLE users ADD COLUMN avatar TEXT NULL");
        }
    }

    // Create CRM tables
    if (!$using_fallback) {
        // MySQL
        $db->exec("CREATE TABLE IF NOT EXISTS crm_clients (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL,
            phone VARCHAR(50),
            email VARCHAR(150),
            company VARCHAR(150),
            source VARCHAR(100) DEFAULT 'manual',
            status VARCHAR(50) DEFAULT 'new',
            notes TEXT,
            created_by INT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $db->exec("CREATE TABLE IF NOT EXISTS meetings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            client_id INT NOT NULL,
            meeting_date DATETIME NOT NULL,
            recording_path VARCHAR(255),
            notes TEXT,
            created_by INT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (client_id) REFERENCES crm_clients(id) ON DELETE CASCADE,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $db->exec("CREATE TABLE IF NOT EXISTS client_flows (
            id INT AUTO_INCREMENT PRIMARY KEY,
            client_id INT NOT NULL,
            stage_name VARCHAR(150) NOT NULL,
            stage_order INT DEFAULT 0,
            is_completed INT DEFAULT 0,
            completed_at DATETIME,
            FOREIGN KEY (client_id) REFERENCES crm_clients(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $db->exec("CREATE TABLE IF NOT EXISTS flow_tasks (
            id INT AUTO_INCREMENT PRIMARY KEY,
            flow_id INT NOT NULL,
            task_text TEXT NOT NULL,
            is_done INT DEFAULT 0,
            done_at DATETIME,
            FOREIGN KEY (flow_id) REFERENCES client_flows(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $db->exec("CREATE TABLE IF NOT EXISTS projects (
            id INT AUTO_INCREMENT PRIMARY KEY,
            client_id INT NOT NULL,
            name VARCHAR(255) NOT NULL,
            description TEXT,
            status VARCHAR(50) DEFAULT 'pending',
            assigned_to INT,
            assigned_by INT,
            can_auto_accept INT DEFAULT 0,
            is_accepted INT DEFAULT 0,
            accepted_at DATETIME,
            estimated_hours DECIMAL(8,1),
            actual_hours DECIMAL(8,1),
            time_unit VARCHAR(20) DEFAULT 'hours',
            report_text TEXT,
            report_file VARCHAR(255),
            completed_at DATETIME,
            created_by INT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (client_id) REFERENCES crm_clients(id) ON DELETE CASCADE,
            FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
            FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $db->exec("CREATE TABLE IF NOT EXISTS project_flows (
            id INT AUTO_INCREMENT PRIMARY KEY,
            project_id INT NOT NULL,
            stage_name VARCHAR(150) NOT NULL,
            stage_order INT DEFAULT 0,
            is_completed INT DEFAULT 0,
            completed_at DATETIME,
            FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $db->exec("CREATE TABLE IF NOT EXISTS project_tasks (
            id INT AUTO_INCREMENT PRIMARY KEY,
            flow_id INT NOT NULL,
            task_text TEXT NOT NULL,
            is_done INT DEFAULT 0,
            done_at DATETIME,
            FOREIGN KEY (flow_id) REFERENCES project_flows(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $db->exec("CREATE TABLE IF NOT EXISTS programmer_permissions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL UNIQUE,
            can_auto_accept INT DEFAULT 0,
            can_browse_all INT DEFAULT 0,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $db->exec("CREATE TABLE IF NOT EXISTS user_permissions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL UNIQUE,
            can_view_clients INT DEFAULT 1,
            can_add_clients INT DEFAULT 1,
            can_edit_clients INT DEFAULT 1,
            can_delete_clients INT DEFAULT 0,
            can_view_meetings INT DEFAULT 1,
            can_add_meetings INT DEFAULT 1,
            can_view_flows INT DEFAULT 1,
            can_edit_flows INT DEFAULT 1,
            can_view_reports INT DEFAULT 1,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $db->exec("CREATE TABLE IF NOT EXISTS device_requests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            client_id INT NOT NULL,
            device_type VARCHAR(100),
            brand VARCHAR(100),
            model VARCHAR(100),
            quantity INT DEFAULT 1,
            specifications TEXT,
            purpose TEXT,
            status VARCHAR(50) DEFAULT 'pending',
            priority INT DEFAULT 1,
            estimated_cost DECIMAL(10,2),
            actual_cost DECIMAL(10,2),
            vendor VARCHAR(150),
            order_date DATE,
            delivery_date DATE,
            installation_date DATE,
            warranty_months INT,
            serial_numbers TEXT,
            notes TEXT,
            assigned_to INT,
            assigned_by INT,
            created_by INT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (client_id) REFERENCES crm_clients(id) ON DELETE CASCADE,
            FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
            FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $db->exec("CREATE TABLE IF NOT EXISTS website_requests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            client_id INT NOT NULL,
            project_type VARCHAR(100),
            description TEXT,
            features TEXT,
            tech_stack VARCHAR(200),
            design_preference TEXT,
            reference_urls TEXT,
            timeline VARCHAR(50),
            budget_range VARCHAR(50),
            status VARCHAR(50) DEFAULT 'new',
            assigned_to INT,
            assigned_by INT,
            priority INT DEFAULT 1,
            estimated_hours DECIMAL(8,1),
            actual_hours DECIMAL(8,1),
            started_at DATETIME,
            completed_at DATETIME,
            created_by INT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (client_id) REFERENCES crm_clients(id) ON DELETE CASCADE,
            FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
            FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $db->exec("CREATE TABLE IF NOT EXISTS thermal_templates (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            type VARCHAR(50) DEFAULT 'receipt',
            width_mm INT DEFAULT 80,
            header_html TEXT,
            body_html TEXT,
            footer_html TEXT,
            css_styles TEXT,
            is_default INT DEFAULT 0,
            created_by INT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $db->exec("CREATE TABLE IF NOT EXISTS offers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            image_path VARCHAR(255),
            link_url VARCHAR(500),
            target_audience VARCHAR(50) DEFAULT 'all',
            status VARCHAR(20) DEFAULT 'draft',
            start_date DATETIME,
            end_date DATETIME,
            priority INT DEFAULT 1,
            view_count INT DEFAULT 0,
            click_count INT DEFAULT 0,
            created_by INT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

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

        $db->exec("CREATE TABLE IF NOT EXISTS notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT,
            title VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            type VARCHAR(50) DEFAULT 'offer',
            is_read INT DEFAULT 0,
            read_at DATETIME,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Add whatsapp_enabled to users table for notifications
        try { $db->exec("ALTER TABLE users ADD COLUMN whatsapp_enabled INT DEFAULT 1"); } catch (PDOException $e) {}
        try { $db->exec("ALTER TABLE users ADD COLUMN push_enabled INT DEFAULT 1"); } catch (PDOException $e) {}
    } else {
        // SQLite
        $db->exec("CREATE TABLE IF NOT EXISTS crm_clients (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            phone TEXT,
            email TEXT,
            company TEXT,
            source TEXT DEFAULT 'manual',
            status TEXT DEFAULT 'new',
            notes TEXT,
            created_by INTEGER,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        )");

        $db->exec("CREATE TABLE IF NOT EXISTS meetings (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            client_id INTEGER NOT NULL,
            meeting_date DATETIME NOT NULL,
            recording_path TEXT,
            notes TEXT,
            created_by INTEGER,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (client_id) REFERENCES crm_clients(id) ON DELETE CASCADE,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        )");

        $db->exec("CREATE TABLE IF NOT EXISTS client_flows (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            client_id INTEGER NOT NULL,
            stage_name TEXT NOT NULL,
            stage_order INTEGER DEFAULT 0,
            is_completed INTEGER DEFAULT 0,
            completed_at DATETIME,
            FOREIGN KEY (client_id) REFERENCES crm_clients(id) ON DELETE CASCADE
        )");

        $db->exec("CREATE TABLE IF NOT EXISTS flow_tasks (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            flow_id INTEGER NOT NULL,
            task_text TEXT NOT NULL,
            is_done INTEGER DEFAULT 0,
            done_at DATETIME,
            FOREIGN KEY (flow_id) REFERENCES client_flows(id) ON DELETE CASCADE
        )");

        $db->exec("CREATE TABLE IF NOT EXISTS projects (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            client_id INTEGER NOT NULL,
            name TEXT NOT NULL,
            description TEXT,
            status TEXT DEFAULT 'pending',
            assigned_to INTEGER,
            assigned_by INTEGER,
            can_auto_accept INTEGER DEFAULT 0,
            is_accepted INTEGER DEFAULT 0,
            accepted_at DATETIME,
            estimated_hours REAL,
            actual_hours REAL,
            time_unit TEXT DEFAULT 'hours',
            report_text TEXT,
            report_file TEXT,
            completed_at DATETIME,
            created_by INTEGER,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (client_id) REFERENCES crm_clients(id) ON DELETE CASCADE,
            FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
            FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        )");

        $db->exec("CREATE TABLE IF NOT EXISTS project_flows (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            project_id INTEGER NOT NULL,
            stage_name TEXT NOT NULL,
            stage_order INTEGER DEFAULT 0,
            is_completed INTEGER DEFAULT 0,
            completed_at DATETIME,
            FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
        )");

        $db->exec("CREATE TABLE IF NOT EXISTS project_tasks (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            flow_id INTEGER NOT NULL,
            task_text TEXT NOT NULL,
            is_done INTEGER DEFAULT 0,
            done_at DATETIME,
            FOREIGN KEY (flow_id) REFERENCES project_flows(id) ON DELETE CASCADE
        )");

        $db->exec("CREATE TABLE IF NOT EXISTS programmer_permissions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL UNIQUE,
            can_auto_accept INTEGER DEFAULT 0,
            can_browse_all INTEGER DEFAULT 0,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )");

        $db->exec("CREATE TABLE IF NOT EXISTS user_permissions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL UNIQUE,
            can_view_clients INTEGER DEFAULT 1,
            can_add_clients INTEGER DEFAULT 1,
            can_edit_clients INTEGER DEFAULT 1,
            can_delete_clients INTEGER DEFAULT 0,
            can_view_meetings INTEGER DEFAULT 1,
            can_add_meetings INTEGER DEFAULT 1,
            can_view_flows INTEGER DEFAULT 1,
            can_edit_flows INTEGER DEFAULT 1,
            can_view_reports INTEGER DEFAULT 1,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )");

        $db->exec("CREATE TABLE IF NOT EXISTS device_requests (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            client_id INTEGER NOT NULL,
            device_type VARCHAR(100),
            brand VARCHAR(100),
            model VARCHAR(100),
            quantity INTEGER DEFAULT 1,
            specifications TEXT,
            purpose TEXT,
            status VARCHAR(50) DEFAULT 'pending',
            priority INTEGER DEFAULT 1,
            estimated_cost REAL,
            actual_cost REAL,
            vendor VARCHAR(150),
            order_date DATE,
            delivery_date DATE,
            installation_date DATE,
            warranty_months INTEGER,
            serial_numbers TEXT,
            notes TEXT,
            assigned_to INTEGER,
            assigned_by INTEGER,
            created_by INTEGER,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $db->exec("CREATE TABLE IF NOT EXISTS website_requests (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            client_id INTEGER NOT NULL,
            project_type VARCHAR(100),
            description TEXT,
            features TEXT,
            tech_stack VARCHAR(200),
            design_preference TEXT,
            reference_urls TEXT,
            timeline VARCHAR(50),
            budget_range VARCHAR(50),
            status VARCHAR(50) DEFAULT 'new',
            assigned_to INTEGER,
            assigned_by INTEGER,
            priority INTEGER DEFAULT 1,
            estimated_hours REAL,
            actual_hours REAL,
            started_at DATETIME,
            completed_at DATETIME,
            created_by INTEGER,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $db->exec("CREATE TABLE IF NOT EXISTS thermal_templates (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name VARCHAR(100) NOT NULL,
            type VARCHAR(50) DEFAULT 'receipt',
            width_mm INTEGER DEFAULT 80,
            header_html TEXT,
            body_html TEXT,
            footer_html TEXT,
            css_styles TEXT,
            is_default INTEGER DEFAULT 0,
            created_by INTEGER,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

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

        $db->exec("CREATE TABLE IF NOT EXISTS offer_views (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            offer_id INTEGER NOT NULL,
            user_id INTEGER,
            ip_address TEXT,
            user_agent TEXT,
            viewed_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $db->exec("CREATE TABLE IF NOT EXISTS notifications (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER,
            title TEXT NOT NULL,
            message TEXT NOT NULL,
            type TEXT DEFAULT 'offer',
            is_read INTEGER DEFAULT 0,
            read_at DATETIME,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        // Ensure users table has whatsapp_enabled and push_enabled in SQLite
        $user_cols = $db->query("PRAGMA table_info(users)")->fetchAll();
        $has_whatsapp_enabled = false;
        $has_push_enabled = false;
        foreach ($user_cols as $col) {
            if ($col['name'] === 'whatsapp_enabled') $has_whatsapp_enabled = true;
            if ($col['name'] === 'push_enabled') $has_push_enabled = true;
        }
        if (!$has_whatsapp_enabled) {
            $db->exec("ALTER TABLE users ADD COLUMN whatsapp_enabled INTEGER DEFAULT 1");
        }
        if (!$has_push_enabled) {
            $db->exec("ALTER TABLE users ADD COLUMN push_enabled INTEGER DEFAULT 1");
        }
    }

    // Create default permissions for admin
    $admin_user = $db->query("SELECT id FROM users WHERE username = 'admin'")->fetch();
    if ($admin_user) {
        $perm_check = $db->prepare("SELECT COUNT(*) FROM user_permissions WHERE user_id = :uid");
        $perm_check->execute([':uid' => $admin_user['id']]);
        if ($perm_check->fetchColumn() == 0) {
            $db->exec("INSERT INTO user_permissions (user_id, can_view_clients, can_add_clients, can_edit_clients, can_delete_clients, can_view_meetings, can_add_meetings, can_view_flows, can_edit_flows, can_view_reports) 
                       VALUES ({$admin_user['id']}, 1,1,1,1,1,1,1,1,1)");
        }
    }

    // Create default thermal template
    $check = $db->query("SELECT COUNT(*) FROM thermal_templates")->fetchColumn();
    if ($check == 0) {
        $stmt = $db->prepare("INSERT INTO thermal_templates (name, type, width_mm, header_html, body_html, footer_html, css_styles, is_default, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            'قالب فاتورة حرارية افتراضي',
            'receipt',
            80,
            '<div style="text-align:center;"><h3>{{company_name}}</h3><p>{{company_address}}<br>{{company_phone}}</p><hr style="border:none;border-top:1px dashed #000;margin:5px 0;"></div>',
            '<table style="width:100%;font-size:12px;"><thead><tr><th style="text-align:right;">الصنف</th><th style="text-align:center;">الكمية</th><th style="text-align:center;">السعر</th><th style="text-align:left;">الإجمالي</th></tr></thead><tbody>{{items}}</tbody></table>',
            '<hr style="border:none;border-top:1px dashed #000;margin:5px 0;"><div style="text-align:center;"><p>الإجمالي: <strong>{{total}}</strong></p><p>الضريبة: {{tax}}</p><p>الصافي: <strong>{{net_total}}</strong></p><p style="margin-top:10px;">شكراً لتعاملكم معنا</p><p>{{date_time}}</p></div>',
            '@media print { body { margin: 0; padding: 5px; font-family: monospace; } table { border-collapse: collapse; } }',
            1,
            1
        ]);
    }

    // Auto-create assets directory and copy client images
    $assets_dir = __DIR__ . '/assets';
    if (!file_exists($assets_dir)) {
        mkdir($assets_dir, 0777, true);
    }

    $brain_dir = 'C:/Users/USER/.gemini/antigravity-ide/brain/df448c86-b73f-419d-8502-249d2a4b0fea';
    $files_to_copy = [
        'media__1784349845643.png' => 'hamza_perfumes.png',
        'media__1784349883638.jpg' => 'om_alqura_perfumes.jpg',
        'media__1784350004929.jpg' => 'miami_press.jpg',
        'media__1784350025529.jpg' => 'new_track.jpg'
    ];

    foreach ($files_to_copy as $src => $dest) {
        $dest_path = $assets_dir . '/' . $dest;
        if (!file_exists($dest_path)) {
            $src_path = $brain_dir . '/' . $src;
            if (file_exists($src_path)) {
                copy($src_path, $dest_path);
            }
        }
    }

    // Populate mock users and data if database is empty
    $user_count = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    if ($user_count == 0) {
        // Create Admin: admin / admin123
        $admin_pass = password_hash('admin123', PASSWORD_DEFAULT);
        $db->exec("INSERT INTO users (username, email, password, phone, whatsapp, role) 
                  VALUES ('admin', 'admin@transsystem.com', '$admin_pass', '01141058632', '01141058632', 'admin')");

        // Create Client: client / client123
        $client_pass = password_hash('client123', PASSWORD_DEFAULT);
        $db->exec("INSERT INTO users (username, email, password, phone, whatsapp, role) 
                  VALUES ('client', 'client@test.com', '$client_pass', '01271928066', '01271928066', 'client')");

        // Get Client User ID
        $client_id = $db->query("SELECT id FROM users WHERE username = 'client'")->fetchColumn();

        // Insert mock requests
        $mock_requests = [
            [
                'user_id' => $client_id,
                'client_name' => 'عميل تجريبي',
                'business_name' => 'شركة المولدات الكهربائية (Power Advanced)',
                'phone' => '01271928066',
                'whatsapp' => '01271928066',
                'system_type' => 'نظام إدارة صيانة المولدات والعقود',
                'notes' => 'تطوير لوحة تحكم لإرسال مهندسي الصيانة للمواقع ومتابعة عقود الصيانة الدورية وتنبيهات الأعطال.',
                'status' => 'In Progress'
            ],
            [
                'user_id' => null,
                'client_name' => 'حمزة أحمد',
                'business_name' => 'حمزة للعطور',
                'phone' => '01122334455',
                'whatsapp' => '01122334455',
                'system_type' => 'نظام إدارة محلات العطور والجرود',
                'notes' => 'تحديث لنظام إدارة المخازن ونقاط البيع وإضافة ميزة طباعة الباركود الخاص بكل عطر وتتبع الفروع.',
                'status' => 'Completed'
            ],
            [
                'user_id' => null,
                'client_name' => 'أحمد العشري',
                'business_name' => 'مطابع العلا',
                'phone' => '01234567890',
                'whatsapp' => '01234567890',
                'system_type' => 'نظام مطابع ذكي متكامل',
                'notes' => 'حساب تكاليف الطباعة ومتابعة الإنتاج والقص والتغليف وربطه بالحسابات.',
                'status' => 'Pending'
            ]
        ];

        $stmt = $db->prepare("INSERT INTO requests (user_id, client_name, business_name, phone, whatsapp, system_type, notes, status) 
                              VALUES (:user_id, :client_name, :business_name, :phone, :whatsapp, :system_type, :notes, :status)");
        foreach ($mock_requests as $req) {
            $stmt->execute($req);
        }
    }

} catch (PDOException $e) {
    die("Database setup error: " . $e->getMessage());
}

// Helper function to get config
function config($key, $default = null) {
    global $app_config;
    $keys = explode('.', $key);
    $value = $app_config;
    foreach ($keys as $k) {
        if (is_array($value) && array_key_exists($k, $value)) {
            $value = $value[$k];
        } else {
            return $default;
        }
    }
    return $value;
}