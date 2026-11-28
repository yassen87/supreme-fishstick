<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'db.php';
require_once 'config.php';

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
$user_role = $_SESSION['user_role'] ?? 'client';
$username = $_SESSION['username'] ?? '';
$user_id = $_SESSION['user_id'] ?? null;

// Get unread notifications count
$unread_notifs_count = 0;
$notifications = [];
if ($is_logged_in) {
    $count_stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0");
    $count_stmt->execute([':uid' => $user_id]);
    $unread_notifs_count = $count_stmt->fetchColumn();
    
    $notif_stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = :uid ORDER BY created_at DESC LIMIT 10");
    $notif_stmt->execute([':uid' => $user_id]);
    $notifications = $notif_stmt->fetchAll();
}

$current_page = basename($_SERVER['PHP_SELF']);
function is_active($page) {
    global $current_page;
    return ($current_page === $page) ? 'active' : '';
}

// Get welcome offer for banner
$welcome_offer = null;
if (config('offers.show_welcome_banner', true)) {
    $global_dismissed = isset($_COOKIE['ts_offer_dismissed_all']) && $_COOKIE['ts_offer_dismissed_all'] === '1';
    
    if (!$global_dismissed) {
        $audience_map = [
            'admin' => 'all',
            'client' => 'clients',
            'programmer' => 'programmers',
            'moderator' => 'moderators'
        ];
        $my_audience = $is_logged_in ? ($audience_map[$user_role] ?? 'all') : 'all';
        
        $date_func = isset($using_fallback) && $using_fallback ? "datetime('now','localtime')" : "NOW()";
        $stmt = $db->prepare("SELECT * FROM offers 
            WHERE status = 'published' 
            AND priority >= 3
            AND (target_audience = 'all' OR target_audience = :audience)
            AND (start_date IS NULL OR start_date <= $date_func)
            AND (end_date IS NULL OR end_date >= $date_func)
            ORDER BY priority DESC, created_at DESC 
            LIMIT 1");
        $stmt->execute([':audience' => $my_audience]);
        $welcome_offer = $stmt->fetch();
        
        if ($welcome_offer) {
            $dismissed = isset($_COOKIE['offer_dismissed_' . $welcome_offer['id']]) && $_COOKIE['offer_dismissed_' . $welcome_offer['id']] === '1';
            if ($dismissed) {
                $welcome_offer = null;
            }
        }
    }
}

// Tracking codes
$fb_pixel_id = config('tracking.facebook_pixel_id', '');
$ga_id = config('tracking.ga_measurement_id', '');
$gtm_id = config('tracking.gtm_container_id', '');
$tracking_enabled = config('tracking.enabled', true);

// WhatsApp config
$whatsapp_numbers = config('whatsapp.numbers', []);
$whatsapp_position = config('whatsapp.position', 'left');
$whatsapp_default_msg = config('whatsapp.default_message', 'مرحباً، أود الاستفسار عن أنظمة ERP وتطبيقات الويب من Transyshub');
$whatsapp_show_mobile = config('whatsapp.show_on_mobile', true);
$whatsapp_show_desktop = config('whatsapp.show_on_desktop', true);

// Dashboard link helper
$dashboard_url = 'dashboard.php';
if ($user_role === 'admin') {
    $dashboard_url = 'admin.php';
} elseif ($user_role === 'moderator') {
    $dashboard_url = 'admin_crm.php';
} elseif ($user_role === 'programmer') {
    $dashboard_url = 'programmer_dashboard.php';
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php
    $default_title = "Transyshub | تصميم سيستم ERP، سيستم محاسبة ومخازن وتطبيقات ويب للشركات";
    $default_desc = "شركة Transyshub الرائدة في تصميم وبرمجة سيستم ERP متكامل، سيستم محاسبة ومخازن وفروع، سيستم إدارة مطابع وكاشير، وتطوير تطبيقات الويب والمتاجر الإلكترونية بقيادة المؤسسين ياسين مصطفى وعمرو سمير.";
    $default_keywords = "سيستم, سيستم شركات, سيستم محاسبة, سيستم مخازن, سيستم مبيعات, سيستم كاشير, سيستم مطابع, سيستم ERP, تصميم سيستم, برمجة سيستم مخصص, شركة برمجة سيستم, نظام ERP للشركات والمصانع, تطبيقات ويب, برمجة مواقع ومتاجر, Transyshub, Yassen Mostafa, Amr Samir, ياسين مصطفى, عمرو سمير";

    $meta_title = isset($page_title) ? $page_title : $default_title;
    $meta_desc = isset($page_desc) ? $page_desc : $default_desc;
    $meta_keywords = isset($page_keywords) ? $page_keywords : $default_keywords;

    $public_seo_pages = ['index.php', 'services.php', 'clients.php', 'request.php'];
    $is_public_seo_page = in_array($current_page, $public_seo_pages, true);
    $robots_directive = $is_public_seo_page
        ? 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1'
        : 'noindex, nofollow';

    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'] ?? 'transyshub.com';
    $base_site_url = rtrim($protocol . $host, '/');
    $req_uri = $_SERVER['REQUEST_URI'] ?? '/';
    $clean_path = explode('?', $req_uri)[0];
    if ($clean_path === '/index.php') {
        $clean_path = '/';
    }
    $page_url = $base_site_url . $req_uri;
    $canonical_url = $base_site_url . $clean_path;

    // Build Schema.org JSON-LD Knowledge Graph for Google Rich Results
    $schema_graph = [
        [
            '@type' => ['Organization', 'ProfessionalService'],
            '@id' => $base_site_url . '/#organization',
            'name' => 'Transyshub',
            'alternateName' => ['ترانسيس هب', 'Transyshub ERP & Web Systems'],
            'url' => $base_site_url . '/',
            'logo' => $base_site_url . '/assets/transyshub-logo.svg',
            'image' => $base_site_url . '/assets/transyshub-logo.svg',
            'description' => $default_desc,
            'founder' => [
                [
                    '@type' => 'Person',
                    'name' => 'Yassen Mostafa',
                    'alternateName' => 'ياسين مصطفى',
                    'jobTitle' => 'Co-Founder',
                    'worksFor' => ['@id' => $base_site_url . '/#organization']
                ],
                [
                    '@type' => 'Person',
                    'name' => 'Amr Samir',
                    'alternateName' => 'عمرو سمير',
                    'jobTitle' => 'Co-Founder',
                    'worksFor' => ['@id' => $base_site_url . '/#organization']
                ]
            ],
            'contactPoint' => [
                [
                    '@type' => 'ContactPoint',
                    'telephone' => '+20-114-105-8632',
                    'contactType' => 'sales',
                    'availableLanguage' => ['Arabic', 'English'],
                    'areaServed' => ['EG', 'SA', 'AE', 'KW', 'QA']
                ],
                [
                    '@type' => 'ContactPoint',
                    'telephone' => '+20-127-192-8066',
                    'contactType' => 'customer support',
                    'availableLanguage' => ['Arabic', 'English'],
                    'areaServed' => ['EG', 'SA', 'AE', 'KW', 'QA']
                ]
            ],
            'knowsAbout' => [
                'سيستم ERP متكامل للشركات والمصانع',
                'سيستم محاسبة ومخازن وفروع',
                'سيستم مبيعات ونقاط بيع كاشير POS',
                'سيستم إدارة المطابع وحساب تكاليف الإنتاج',
                'تصميم وبرمجة سيستم مخصص',
                'تطوير تطبيقات الويب السحابية Web Applications',
                'تصميم المتاجر الإلكترونية المترابطة'
            ]
        ],
        [
            '@type' => 'WebSite',
            '@id' => $base_site_url . '/#website',
            'url' => $base_site_url . '/',
            'name' => 'Transyshub | تصميم سيستم ERP وتطبيقات ويب',
            'publisher' => ['@id' => $base_site_url . '/#organization'],
            'inLanguage' => 'ar'
        ],
        [
            '@type' => 'SoftwareApplication',
            '@id' => $base_site_url . '/#erp-system',
            'name' => 'سيستم Transyshub ERP لإدارة الشركات والمخازن والمطابع',
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Web, Cloud, Windows, macOS, iOS, Android',
            'description' => 'سيستم سحابي متكامل ومخصص لإدارة الحسابات، المخازن، الفروع، نقاط البيع الكاشير، الموارد البشرية، وخطوط الإنتاج والمطابع.',
            'creator' => ['@id' => $base_site_url . '/#organization'],
            'offers' => [
                '@type' => 'Offer',
                'url' => $base_site_url . '/request.php',
                'priceCurrency' => 'EGP',
                'availability' => 'https://schema.org/InStock'
            ],
            'aggregateRating' => [
                '@type' => 'AggregateRating',
                'ratingValue' => '4.9',
                'bestRating' => '5',
                'ratingCount' => '100'
            ]
        ]
    ];

    if ($current_page !== 'index.php' && $is_public_seo_page) {
        $page_names = [
            'services.php' => 'خدمات برمجة السيستم وتطبيقات الويب',
            'clients.php'  => 'شركاء النجاح وسابقة الأعمال',
            'request.php'  => 'اطلب سيستم مخصص لشركتك'
        ];
        $schema_graph[] = [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => 'الرئيسية - Transyshub',
                    'item' => $base_site_url . '/'
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => $page_names[$current_page] ?? $meta_title,
                    'item' => $canonical_url
                ]
            ]
        ];
    }
    ?>
    <title><?php echo htmlspecialchars($meta_title); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($meta_desc); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($meta_keywords); ?>">
    <meta name="author" content="Yassen Mostafa, Amr Samir - Transyshub">
    <meta name="robots" content="<?php echo $robots_directive; ?>">
    <meta name="googlebot" content="<?php echo $robots_directive; ?>">
    <meta name="theme-color" content="#030f0c">

    <link rel="canonical" href="<?php echo htmlspecialchars($canonical_url); ?>">
    <link rel="alternate" hreflang="ar" href="<?php echo htmlspecialchars($canonical_url); ?>">
    <link rel="alternate" hreflang="x-default" href="<?php echo htmlspecialchars($canonical_url); ?>">

    <!-- Performance Preconnects -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <!-- Open Graph / Facebook / WhatsApp -->
    <meta property="og:type" content="website">
    <meta property="og:locale" content="ar_EG">
    <meta property="og:site_name" content="Transyshub">
    <meta property="og:url" content="<?php echo htmlspecialchars($canonical_url); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($meta_title); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($meta_desc); ?>">
    <meta property="og:image" content="<?php echo $base_site_url; ?>/assets/transyshub-logo.svg">

    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="<?php echo htmlspecialchars($canonical_url); ?>">
    <meta property="twitter:title" content="<?php echo htmlspecialchars($meta_title); ?>">
    <meta property="twitter:description" content="<?php echo htmlspecialchars($meta_desc); ?>">
    <meta property="twitter:image" content="<?php echo $base_site_url; ?>/assets/transyshub-logo.svg">

    <?php if ($is_public_seo_page): ?>
    <script type="application/ld+json">
    <?php echo json_encode(['@context' => 'https://schema.org', '@graph' => $schema_graph], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT); ?>
    </script>
    <?php endif; ?>

    <link rel="icon" type="image/svg+xml" href="assets/transyshub-logo.svg">
    <link rel="stylesheet" href="styles.css?v=<?php echo filemtime(__DIR__ . '/styles.css'); ?>">
    <link rel="stylesheet" href="assets/fontawesome/css/all.min.css">

    <?php if ($tracking_enabled && $gtm_id): ?>
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
    new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
    j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
    'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
    })(window,document,'script','dataLayer','<?php echo htmlspecialchars($gtm_id); ?>');</script>
    <?php endif; ?>

    <?php if ($tracking_enabled && $ga_id): ?>
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo htmlspecialchars($ga_id); ?>"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
      gtag('config', '<?php echo htmlspecialchars($ga_id); ?>');
    </script>
    <?php endif; ?>

    <?php if ($tracking_enabled && $fb_pixel_id): ?>
    <script>
      !function(f,b,e,v,n,t,s)
      {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
      n.callMethod.apply(n,arguments):n.queue.push(arguments)};
      if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
      n.queue=[];t=b.createElement(e);t.async=!0;
      t.src=v;s=b.getElementsByTagName(e)[0];
      s.parentNode.insertBefore(t,s)}(window, document,'script',
      'https://connect.facebook.net/en_US/fbevents.js');
      fbq('init', '<?php echo htmlspecialchars($fb_pixel_id); ?>');
      fbq('track', 'PageView');
    </script>
    <noscript><img height="1" width="1" style="display:none"
      src="https://www.facebook.com/tr?id=<?php echo htmlspecialchars($fb_pixel_id); ?>&ev=PageView&noscript=1"
    /></noscript>
    <?php endif; ?>

    <script>
        (function() {
            const savedTheme = localStorage.getItem('theme') || 'dark';
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
    </script>
</head>
<body class="<?php echo ($current_page === 'index.php') ? 'home-page' : ''; ?>">

    <!-- Ambient Emerald-Forest Spotlight Background -->
    <div class="ambient-bg" aria-hidden="true"></div>

    <?php if ($tracking_enabled && $gtm_id): ?>
    <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?php echo htmlspecialchars($gtm_id); ?>"
    height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    <?php endif; ?>

    <!-- Welcome Offer Modal Popup -->
    <?php if ($welcome_offer): ?>
    <div class="welcome-offer-modal" id="welcomeOfferBanner" data-offer-id="<?php echo $welcome_offer['id']; ?>" style="display: flex; position: fixed; inset: 0; z-index: 100010; background: rgba(0,0,0,0.72); backdrop-filter: blur(8px); align-items: center; justify-content: center; padding: 20px;">
        <div class="glass" style="max-width: 460px; width: 100%; padding: 28px; position: relative; border-radius: 24px; text-align: center; box-shadow: var(--shadow);">
            <button onclick="hideWelcomeOffer(<?php echo $welcome_offer['id']; ?>)" style="position: absolute; top: 15px; left: 15px; width: 32px; height: 32px; border-radius: 50%; border: 1px solid var(--border-color); background: transparent; color: var(--text-muted); cursor: pointer; display: flex; align-items: center; justify-content: center;"><i class="fa-solid fa-xmark"></i></button>
            <?php if ($welcome_offer['image_path']): ?>
                <img src="<?php echo $welcome_offer['image_path']; ?>" alt="<?php echo htmlspecialchars($welcome_offer['title']); ?>" style="max-height: 180px; width: 100%; object-fit: cover; border-radius: 14px; margin-bottom: 15px;">
            <?php endif; ?>
            <h4 style="font-size: 18px; font-weight: 700; color: var(--primary); margin-bottom: 8px;"><i class="fa-solid fa-gift"></i> <?php echo htmlspecialchars($welcome_offer['title']); ?></h4>
            <?php if ($welcome_offer['description']): ?>
                <p style="font-size: 13.5px; color: var(--text-muted); line-height: 1.65; margin-bottom: 20px;"><?php echo htmlspecialchars($welcome_offer['description']); ?></p>
            <?php endif; ?>
            <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
                <?php if ($welcome_offer['link_url']): ?>
                    <a href="<?php echo htmlspecialchars($welcome_offer['link_url']); ?>" target="_blank" class="cta-btn" style="padding: 10px 22px; font-size: 13px;">
                        استعرض العرض <i class="fa-solid fa-arrow-left"></i>
                    </a>
                <?php endif; ?>
                <a href="offers.php" class="cta-btn btn-ghost" style="padding: 10px 22px; font-size: 13px;">
                    كل العروض
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Preloader & Smooth Page Transition Veil -->
    <div class="preloader" id="preloader">
        <div class="preloader-spinner"></div>
        <div class="preloader-text"><span>.</span>Transyshub</div>
    </div>
    <div class="page-transition-veil" id="pageTransitionVeil" aria-hidden="true"></div>

    <!-- Scroll Progress Bar -->
    <div id="scrollProgress"></div>

    <!-- Floating Capsule Header -->
    <header id="header">
        <div class="header-pill-shell">
            <!-- Brand Wordmark (Right side in RTL, matching reference capsule) -->
            <a href="index.php" class="brand-wordmark" id="brandLogoLink" aria-label="Transyshub الرئيسية">
                <span class="brand-dot">.</span>Transys<span class="brand-accent">hub</span>
            </a>

            <!-- Navigation -->
            <nav id="mainNav" aria-label="القائمة الرئيسية">
                <ul class="nav-links-desktop">
                    <li><a href="<?php echo ($current_page === 'index.php') ? '#about' : 'index.php#about'; ?>">عن الشركة</a></li>
                    <li><a href="services.php" class="<?php echo is_active('services.php'); ?>">الخدمات</a></li>
                    <li><a href="clients.php" class="<?php echo is_active('clients.php'); ?>">المشاريع</a></li>
                    <li><a href="<?php echo ($current_page === 'index.php') ? '#process' : 'index.php#process'; ?>">الخبرات</a></li>
                    <li><a href="<?php echo ($current_page === 'index.php') ? '#testimonials' : 'index.php#testimonials'; ?>">الشهادات</a></li>
                    <li><a href="request.php" class="<?php echo is_active('request.php'); ?>">تواصل</a></li>
                </ul>

                <!-- Mobile Side Drawer -->
                <div class="nav-header-mobile">
                    <span class="brand-wordmark" style="padding: 0;">
                        <span class="brand-dot">.</span>Transys<span class="brand-accent">hub</span>
                    </span>
                    <button class="nav-close-sheet" id="navCloseSheet" aria-label="إغلاق القائمة"><i class="fa-solid fa-xmark"></i></button>
                </div>

                <div class="nav-links-mobile">
                    <a href="index.php" class="<?php echo is_active('index.php'); ?>"><i class="fa-solid fa-house"></i> الرئيسية</a>
                    <a href="index.php#about"><i class="fa-solid fa-building-shield"></i> عن الشركة</a>
                    <a href="services.php" class="<?php echo is_active('services.php'); ?>"><i class="fa-solid fa-layer-group"></i> الخدمات والحلول</a>
                    <a href="clients.php" class="<?php echo is_active('clients.php'); ?>"><i class="fa-solid fa-briefcase"></i> المشاريع وشركاء النجاح</a>
                    <a href="index.php#process"><i class="fa-solid fa-diagram-project"></i> منهجية العمل</a>
                    <a href="index.php#testimonials"><i class="fa-solid fa-star"></i> الشهادات</a>
                    <a href="request.php" class="<?php echo is_active('request.php'); ?>"><i class="fa-solid fa-paper-plane"></i> اطلب نظامك</a>

                    <?php if ($is_logged_in): ?>
                        <div class="nav-section-label">حسابي</div>
                        <a href="<?php echo $dashboard_url; ?>"><i class="fa-solid fa-gauge-high"></i> لوحة التحكم</a>
                        <?php if ($user_role !== 'admin'): ?>
                            <a href="offers.php"><i class="fa-solid fa-gift"></i> العروض</a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <div class="nav-auth-mobile">
                    <?php if ($is_logged_in): ?>
                        <a href="<?php echo $dashboard_url; ?>" class="cta-btn">لوحة التحكم (<?php echo htmlspecialchars($username); ?>)</a>
                        <a href="logout.php" class="cta-btn btn-logout">تسجيل الخروج</a>
                    <?php else: ?>
                        <a href="request.php" class="cta-btn">اطلب نظامك الآن</a>
                        <a href="login.php" class="cta-btn btn-ghost">دخول العملاء</a>
                    <?php endif; ?>
                </div>
            </nav>

            <!-- Capsule Left Controls -->
            <div class="header-actions">
                <button id="themeToggleBtn" class="theme-toggle" aria-label="تبديل المظهر" title="تبديل المظهر">
                    <i class="fa-solid fa-moon"></i>
                </button>

                <?php if ($is_logged_in): ?>
                    <div class="notification-dropdown">
                        <button class="notification-bell" id="notifBell" aria-label="الإشعارات">
                            <i class="fa-solid fa-bell"></i>
                            <?php if ($unread_notifs_count > 0): ?>
                                <span class="notif-badge"><?php echo $unread_notifs_count; ?></span>
                            <?php endif; ?>
                        </button>
                        <div class="notification-panel" id="notifPanel">
                            <div class="notif-header">
                                <h4>الإشعارات</h4>
                                <button id="markAllRead" class="mark-all-btn">تعليم الكل كمقروء</button>
                            </div>
                            <div class="notif-list">
                                <?php if (empty($notifications)): ?>
                                    <p class="no-notifs">لا توجد إشعارات جديدة</p>
                                <?php else: ?>
                                    <?php foreach ($notifications as $notif): ?>
                                        <div class="notif-item <?php echo $notif['is_read'] ? 'read' : 'unread'; ?>" data-id="<?php echo $notif['id']; ?>">
                                            <div class="notif-icon"><i class="fa-solid fa-bell"></i></div>
                                            <div class="notif-content">
                                                <p class="notif-title"><?php echo htmlspecialchars($notif['title']); ?></p>
                                                <p class="notif-message"><?php echo htmlspecialchars($notif['message']); ?></p>
                                                <p class="notif-time"><?php echo date('d/m/Y H:i', strtotime($notif['created_at'])); ?></p>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <a href="<?php echo $dashboard_url; ?>" class="pill-utility-btn hide-mobile">
                        <i class="fa-solid fa-table-columns"></i> لوحتي
                    </a>
                    <a href="logout.php" class="cta-btn btn-logout hide-mobile">خروج</a>
                <?php else: ?>
                    <a href="login.php" class="pill-utility-btn hide-mobile">
                        <i class="fa-regular fa-user"></i> دخول
                    </a>
                    <a href="request.php" class="header-cta-pill hide-mobile" id="headerCtaBtn">
                        ابدأ مشروعك
                    </a>
                <?php endif; ?>

                <button class="menu-toggle" id="menuToggle" aria-label="فتح القائمة" aria-expanded="false">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
            </div>
        </div>
    </header>
    <div class="nav-backdrop" id="navBackdrop"></div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const themeToggleBtn = document.getElementById('themeToggleBtn');
            const icon = themeToggleBtn.querySelector('i');

            function updateToggleIcon(theme) {
                icon.className = (theme === 'light') ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
            }
            updateToggleIcon(document.documentElement.getAttribute('data-theme'));

            themeToggleBtn.addEventListener('click', () => {
                const nowTheme = document.documentElement.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
                document.documentElement.setAttribute('data-theme', nowTheme);
                localStorage.setItem('theme', nowTheme);
                updateToggleIcon(nowTheme);
            });

            // Notifications
            const notifBell = document.getElementById('notifBell');
            const notifPanel = document.getElementById('notifPanel');
            const markAllBtn = document.getElementById('markAllRead');

            if (notifBell && notifPanel) {
                notifBell.addEventListener('click', (e) => {
                    e.stopPropagation();
                    notifPanel.classList.toggle('show');
                });
                document.addEventListener('click', (e) => {
                    if (!notifPanel.contains(e.target) && !notifBell.contains(e.target)) {
                        notifPanel.classList.remove('show');
                    }
                });
                if (markAllBtn) {
                    markAllBtn.addEventListener('click', async () => {
                        try {
                            const response = await fetch('mark_notification_read.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                body: 'action=mark_all'
                            });
                            const data = await response.json();
                            if (data.success) {
                                const badge = notifBell.querySelector('.notif-badge');
                                if (badge) badge.remove();
                                document.querySelectorAll('.notif-item.unread').forEach(el => {
                                    el.classList.remove('unread');
                                    el.classList.add('read');
                                });
                            }
                        } catch (err) {
                            console.error(err);
                        }
                    });
                }
                document.querySelectorAll('.notif-item.unread').forEach(item => {
                    item.addEventListener('click', async () => {
                        const notifId = item.getAttribute('data-id');
                        try {
                            await fetch('mark_notification_read.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                body: 'action=mark_one&notif_id=' + notifId
                            });
                            item.classList.remove('unread');
                            item.classList.add('read');
                            const badge = notifBell.querySelector('.notif-badge');
                            if (badge) {
                                const count = parseInt(badge.textContent, 10) - 1;
                                if (count <= 0) badge.remove();
                                else badge.textContent = count;
                            }
                        } catch (err) {
                            console.error(err);
                        }
                    });
                });
            }

            // Capsule scroll state
            const header = document.getElementById('header');
            let ticking = false;
            function toggleHeaderScroll() {
                if (window.scrollY > 24) header.classList.add('scrolled');
                else header.classList.remove('scrolled');
                ticking = false;
            }
            window.addEventListener('scroll', () => {
                if (!ticking) {
                    requestAnimationFrame(toggleHeaderScroll);
                    ticking = true;
                }
            });
            toggleHeaderScroll();

            // Mobile Drawer
            const menuToggle = document.getElementById('menuToggle');
            const mainNav = document.getElementById('mainNav');
            const navBackdrop = document.getElementById('navBackdrop');
            const navCloseSheet = document.getElementById('navCloseSheet');

            function openNav() {
                mainNav.classList.add('nav-open');
                menuToggle.classList.add('is-active');
                menuToggle.setAttribute('aria-expanded', 'true');
                navBackdrop.classList.add('active');
            }
            function closeNav() {
                mainNav.classList.remove('nav-open');
                menuToggle.classList.remove('is-active');
                menuToggle.setAttribute('aria-expanded', 'false');
                navBackdrop.classList.remove('active');
            }
            menuToggle.addEventListener('click', () => {
                if (mainNav.classList.contains('nav-open')) closeNav();
                else openNav();
            });
            navBackdrop.addEventListener('click', closeNav);
            if (navCloseSheet) navCloseSheet.addEventListener('click', closeNav);
            mainNav.querySelectorAll('a').forEach(link => link.addEventListener('click', closeNav));

            // Scroll reveal with automatic grid stagger
            document.querySelectorAll('.services-grid, .clients-grid, .process-grid, .testimonials-grid, .metrics-strip').forEach(grid => {
                Array.from(grid.children).forEach((child, idx) => {
                    if (!child.classList.contains('reveal-up') && !child.classList.contains('reveal-scale')) {
                        child.classList.add('reveal-up');
                    }
                    child.style.transitionDelay = `${(idx % 4) * 85}ms`;
                });
            });

            const revealObserver = new IntersectionObserver((entries, obs) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('active');
                        setTimeout(() => {
                            entry.target.style.transitionDelay = '0ms';
                        }, 900);
                        obs.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.06, rootMargin: '0px 0px -30px 0px' });

            document.querySelectorAll('.reveal, .reveal-up, .reveal-down, .reveal-scale').forEach(el => {
                revealObserver.observe(el);
            });

            // Sliding Capsule Navbar Hover Pill
            const desktopNavList = document.querySelector('.nav-links-desktop');
            if (desktopNavList) {
                const hoverPill = document.createElement('span');
                hoverPill.className = 'nav-hover-pill';
                desktopNavList.appendChild(hoverPill);

                const movePillTo = (linkEl) => {
                    const li = linkEl.parentElement;
                    hoverPill.style.width = `${li.offsetWidth}px`;
                    hoverPill.style.transform = `translate3d(${li.offsetLeft}px, -50%, 0)`;
                    hoverPill.style.opacity = '1';
                };

                desktopNavList.querySelectorAll('li > a').forEach(link => {
                    link.addEventListener('mouseenter', () => movePillTo(link));
                    link.addEventListener('focus', () => movePillTo(link));
                });

                desktopNavList.addEventListener('mouseleave', () => {
                    const activeLink = desktopNavList.querySelector('li > a.active');
                    if (activeLink) {
                        movePillTo(activeLink);
                    } else {
                        hoverPill.style.opacity = '0';
                    }
                });

                const initialActive = desktopNavList.querySelector('li > a.active');
                if (initialActive) {
                    requestAnimationFrame(() => movePillTo(initialActive));
                }
            }

            // Smooth Page-to-Page Transition Veil
            window.addEventListener('pageshow', () => {
                document.body.classList.remove('is-leaving');
            });

            document.querySelectorAll('a[href]').forEach(anchor => {
                anchor.addEventListener('click', (e) => {
                    const href = anchor.getAttribute('href');
                    if (
                        !href ||
                        href.startsWith('#') ||
                        href.startsWith('javascript:') ||
                        href.startsWith('mailto:') ||
                        href.startsWith('tel:') ||
                        anchor.target === '_blank' ||
                        e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ||
                        e.defaultPrevented
                    ) {
                        return;
                    }
                    // Same-page hash navigation check
                    try {
                        const dest = new URL(anchor.href, window.location.href);
                        if (dest.origin !== window.location.origin) return;
                        if (dest.pathname === window.location.pathname && dest.search === window.location.search && dest.hash) {
                            return;
                        }
                        // If browser doesn't support native cross-document view transitions, play smooth veil transition
                        if (!('ViewTransition' in window)) {
                            e.preventDefault();
                            document.body.classList.add('is-leaving');
                            setTimeout(() => {
                                window.location.href = dest.href;
                            }, 210);
                        }
                    } catch (_) {}
                });
            });

            // Desktop Interactive Motion: Card Spotlight + Subtle 3D Tilt + Magnetic Buttons
            const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const canHover = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

            if (!prefersReduced && canHover) {
                const interactiveCards = document.querySelectorAll('.service-card, .client-card, .metric-card, .process-step, .testimonial-card, .founder-card');
                interactiveCards.forEach(card => {
                    card.addEventListener('mousemove', (e) => {
                        const rect = card.getBoundingClientRect();
                        const x = e.clientX - rect.left;
                        const y = e.clientY - rect.top;
                        card.style.setProperty('--mouse-x', `${x}px`);
                        card.style.setProperty('--mouse-y', `${y}px`);

                        const normX = (x / rect.width) - 0.5;
                        const normY = (y / rect.height) - 0.5;
                        const rotY = normX * 4.2;
                        const rotX = -normY * 4.2;
                        card.style.transform = `perspective(950px) translateY(-6px) rotateX(${rotX.toFixed(2)}deg) rotateY(${rotY.toFixed(2)}deg)`;
                    });

                    card.addEventListener('mouseleave', () => {
                        card.style.transform = '';
                    });
                });

                // Subtle Magnetic Pull on Primary Hero & Header CTAs
                document.querySelectorAll('.hero-cta-row .cta-btn, #headerCtaBtn').forEach(btn => {
                    btn.addEventListener('mousemove', (e) => {
                        const rect = btn.getBoundingClientRect();
                        const dx = (e.clientX - (rect.left + rect.width / 2)) * 0.16;
                        const dy = (e.clientY - (rect.top + rect.height / 2)) * 0.22;
                        btn.style.transform = `translate3d(${dx.toFixed(1)}px, ${(dy - 2).toFixed(1)}px, 0)`;
                    });
                    btn.addEventListener('mouseleave', () => {
                        btn.style.transform = '';
                    });
                });

                // Subtle Parallax on Hero Confetti Dashes
                const heroConfetti = document.querySelector('.hero-confetti');
                if (heroConfetti) {
                    window.addEventListener('mousemove', (e) => {
                        const mx = ((e.clientX / window.innerWidth) - 0.5) * -18;
                        const my = ((e.clientY / window.innerHeight) - 0.5) * -14;
                        heroConfetti.style.transform = `translate3d(${mx.toFixed(1)}px, ${my.toFixed(1)}px, 0)`;
                    }, { passive: true });
                }
            }

            // Scroll progress bar
            const scrollProgress = document.getElementById('scrollProgress');
            let progTicking = false;
            window.addEventListener('scroll', () => {
                if (!progTicking) {
                    requestAnimationFrame(() => {
                        const docHeight = document.documentElement.scrollHeight - window.innerHeight;
                        scrollProgress.style.width = (docHeight > 0 ? (window.scrollY / docHeight) * 100 : 0) + '%';
                        progTicking = false;
                    });
                    progTicking = true;
                }
            });

            // Preloader dismiss
            const preloader = document.getElementById('preloader');
            const hidePreloader = () => preloader.classList.add('hidden');
            if (document.readyState !== 'loading') hidePreloader();
            else document.addEventListener('DOMContentLoaded', hidePreloader);
            setTimeout(hidePreloader, 350);

            // Welcome Offer Dismiss
            window.hideWelcomeOffer = function(offerId) {
                const banner = document.getElementById('welcomeOfferBanner');
                if (!banner) return;
                banner.style.display = 'none';
                const expires = new Date();
                expires.setTime(expires.getTime() + (7 * 24 * 60 * 60 * 1000));
                document.cookie = 'offer_dismissed_' + offerId + '=1;expires=' + expires.toUTCString() + ';path=/;SameSite=Lax';
            };
            window.dismissWelcomeOffer = window.hideWelcomeOffer;

            // Floating Emerald WhatsApp Button (Matching bottom-corner emerald circle in reference)
            <?php if (!empty($whatsapp_numbers)): ?>
            (function() {
                const numbers = <?php echo json_encode($whatsapp_numbers); ?>;
                const defaultMsg = '<?php echo addslashes($whatsapp_default_msg); ?>';
                const showMobile = <?php echo $whatsapp_show_mobile ? 'true' : 'false'; ?>;
                const showDesktop = <?php echo $whatsapp_show_desktop ? 'true' : 'false'; ?>;
                const defaultNumber = numbers.find(n => n.default) || numbers[0];
                const isMobile = window.innerWidth <= 1024;

                if ((isMobile && showMobile) || (!isMobile && showDesktop)) {
                    const btn = document.createElement('button');
                    btn.id = 'whatsapp-float-btn';
                    btn.type = 'button';
                    btn.setAttribute('aria-label', 'تواصل عبر واتساب');
                    btn.style.cssText = `
                        position: fixed;
                        left: 24px;
                        bottom: 26px;
                        z-index: 99990;
                        background: #16e0a0;
                        color: #032017;
                        border: none;
                        border-radius: 50%;
                        width: 54px;
                        height: 54px;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        box-shadow: 0 8px 28px rgba(22, 224, 160, 0.38);
                        cursor: pointer;
                        transition: transform 0.25s ease, box-shadow 0.25s ease;
                    `;
                    btn.innerHTML = '<i class="fa-brands fa-whatsapp" style="font-size: 26px;"></i>';
                    btn.title = defaultNumber.label || 'تواصل معنا عبر واتساب';
                    btn.addEventListener('mouseenter', () => {
                        btn.style.transform = 'translateY(-3px) scale(1.06)';
                        btn.style.boxShadow = '0 12px 34px rgba(22, 224, 160, 0.55)';
                    });
                    btn.addEventListener('mouseleave', () => {
                        btn.style.transform = 'none';
                        btn.style.boxShadow = '0 8px 28px rgba(22, 224, 160, 0.38)';
                    });
                    btn.addEventListener('click', () => {
                        window.open(`https://wa.me/${defaultNumber.number}?text=${encodeURIComponent(defaultMsg)}`, '_blank');
                        if (typeof fbq !== 'undefined') fbq('track', 'Contact', { method: 'whatsapp' });
                        if (typeof gtag !== 'undefined') gtag('event', 'whatsapp_click', { number: defaultNumber.number });
                    });
                    document.body.appendChild(btn);
                }
            })();
            <?php endif; ?>
        });
    </script>
