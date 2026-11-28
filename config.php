<?php
// config.php - إعدادات التطبيق للنشر على Hostinger
// انسخ هذا الملف وعدل القيم حسب إعدادات السيرفر

return [
    // إعدادات قاعدة البيانات
    'database' => [
        'driver' => 'mysql', // أو 'sqlite' للتطوير المحلي
        'host' => 'localhost',
        'name' => 'u868008675_emply', // اسم قاعدة البيانات على Hostinger
        'username' => 'u868008675_emply_1', // مستخدم قاعدة البيانات
        'password' => 'qrz#Ki?0', // كلمة مرور قاعدة البيانات
        'charset' => 'utf8mb4',
        'options' => [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ],
        // SQLite fallback (للتطوير المحلي فقط)
        'sqlite_path' => __DIR__ . '/database.db',
    ],

    // إعدادات التطبيق
    'app' => [
        'name' => 'Transyshub',
        'url' => 'https://emply.alulaprint.com',
        'timezone' => 'Africa/Cairo',
        'locale' => 'ar',
        'debug' => true, // تفعيل إظهار الخطأ الدقيق على السيرفر
        'maintenance_mode' => false,
    ],

    // إعدادات الجلسات
    'session' => [
        'lifetime' => 7200, // ساعتان
        'cookie_secure' => true, // true لـ HTTPS
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_domain' => '', // اتركه فارغ أو ضع دومينك
    ],

    // إعدادات رفع الملفات
    'uploads' => [
        'base_path' => __DIR__ . '/uploads',
        'base_url' => '/uploads',
        'max_size' => 10 * 1024 * 1024, // 10 MB
        'allowed_images' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
        'allowed_documents' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'zip', 'rar'],
    ],

    // إعدادات البريد الإلكتروني (للمستقبل)
    'mail' => [
        'driver' => 'smtp', // smtp, mailgun, sendgrid
        'host' => 'smtp.hostinger.com',
        'port' => 465,
        'encryption' => 'ssl', // ssl أو tls
        'username' => 'noreply@yourdomain.com',
        'password' => 'your_email_password',
        'from_address' => 'noreply@yourdomain.com',
        'from_name' => 'Transyshub',
    ],

    // إعدادات التخزين المؤقت
    'cache' => [
        'enabled' => true,
        'driver' => 'file', // file, redis, memcached
        'path' => __DIR__ . '/storage/cache',
        'ttl' => 3600,
    ],

    // إعدادات السجلات
    'logging' => [
        'enabled' => true,
        'path' => __DIR__ . '/storage/logs',
        'level' => 'error', // debug, info, warning, error
        'max_files' => 30,
    ],

    // إعدادات الأمان
    'security' => [
        'csrf_protection' => true,
        'xss_protection' => true,
        'sql_injection_protection' => true,
        'rate_limiting' => [
            'enabled' => true,
            'max_requests' => 100,
            'window_minutes' => 15,
        ],
        'password_min_length' => 8,
        'password_require_special' => true,
        'password_require_number' => true,
        'password_require_uppercase' => true,
    ],

    // إعدادات العروض
    'offers' => [
        'show_welcome_banner' => true,
        'welcome_banner_days' => 7, // يظهر مرة كل 7 أيام للزائر
        'max_homepage_offers' => 3,
        'auto_archive_days' => 90, // أرشفة تلقائية بعد 90 يوم
        // إعدادات البانر الترحيبي
        'welcome_banner' => [
            'enabled' => true,
            'position' => 'top', // top أو bottom
            'show_on_mobile' => true,
            'show_on_desktop' => true,
            'cookie_days' => 7,
            'priority_min' => 3, // يظهر العروض ذات الأولوية 3 فما فوق
        ],
        // تتبع المشاهدات
        'tracking' => [
            'track_views' => true,
            'track_clicks' => true,
            'anonymize_ip' => false,
        ],
    ],

    // إعدادات التصدير
    'export' => [
        'csv_delimiter' => ',',
        'excel_enabled' => true,
        'pdf_enabled' => true,
    ],

    // إعدادات تسجيل الدخول عبر Google OAuth
    'google_oauth' => [
        'enabled' => true,
        'client_id' => '1060015252580-19un336u3hhdkqr86iigf4desfq0e2a7.apps.googleusercontent.com',
        'client_secret' => '', // Client Secret من Google Cloud Console
        'redirect_uri' => 'https://yourdomain.com/auth/google_login.php',
    ],

    // إعدادات التتبع والتحليلات
    'tracking' => [
        // Facebook Pixel
        'facebook_pixel_id' => '', // مثال: '1234567890123456'
        
        // Google Analytics 4
        'ga_measurement_id' => '', // مثال: 'G-ABC123DEF4'
        
        // Google Tag Manager
        'gtm_container_id' => '', // مثال: 'GTM-ABC123D'
        
        // تفعيل/تعطيل
        'enabled' => true,
    ],

    // إعدادات واتساب
    'whatsapp' => [
        'numbers' => [
            ['number' => '201141058632', 'label' => 'المبيعات والدعم الفني', 'default' => true],
            ['number' => '201271928066', 'label' => 'خدمة العملاء', 'default' => false],
        ],
        'default_message' => 'مرحباً، أود الاستفسار عن أنظمة ERP وتطبيقات الويب من Transyshub',
        'position' => 'left', // right أو left
        'show_on_mobile' => true,
        'show_on_desktop' => true,
    ],
];