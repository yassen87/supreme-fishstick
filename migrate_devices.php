<?php
require_once 'db.php';

try {
    $driver = $db->getAttribute(PDO::ATTR_DRIVER_NAME);
    
    // Create device_requests table
    if ($driver === 'mysql') {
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
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } else {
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
    }
    echo "device_requests created\n";

    // Create website_requests table
    if ($driver === 'mysql') {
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
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } else {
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
    }
    echo "website_requests created\n";

    // Create thermal_templates table
    if ($driver === 'mysql') {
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
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } else {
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
    }
    echo "thermal_templates created\n";

    // Insert default thermal template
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
        echo "Default template inserted\n";
    }

    echo "All tables created successfully!\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
}