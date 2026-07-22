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

// Get welcome offer for banner (optimized - skip DB if banner disabled globally)
$welcome_offer = null;
if (config('offers.show_welcome_banner', true)) {
    // Skip query if all offers have been dismissed globally (simple cache)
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
        
        // Check if user dismissed this offer recently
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
$whatsapp_position = config('whatsapp.position', 'right');
$whatsapp_default_msg = config('whatsapp.default_message', 'مرحباً، أود الاستفسار عن خدمات TransSystem');
$whatsapp_show_mobile = config('whatsapp.show_on_mobile', true);
$whatsapp_show_desktop = config('whatsapp.show_on_desktop', true);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php
    $default_title = "TransSystem - الحلول البرمجية المتكاملة للشركات والأنشطة التجارية";
    $default_desc = "شركة TransSystem متخصصة في تصميم وتطوير الأنظمة الذكية، برامج ERP، برامج إدارة المطابع، والمواقع الإلكترونية للأنشطة التجارية الكبيرة والشركات.";
    
    $meta_title = isset($page_title) ? $page_title : $default_title;
    $meta_desc = isset($page_desc) ? $page_desc : $default_desc;
    
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
    $page_url = $protocol . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
    $canonical_url = $protocol . $_SERVER['HTTP_HOST'] . explode('?', $_SERVER['REQUEST_URI'])[0];
    ?>
    <title><?php echo htmlspecialchars($meta_title); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($meta_desc); ?>">
    
    <!-- Canonical Link -->
    <link rel="canonical" href="<?php echo htmlspecialchars($canonical_url); ?>">
    
    <!-- Open Graph / Facebook / WhatsApp -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo htmlspecialchars($page_url); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($meta_title); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($meta_desc); ?>">
    <meta property="og:image" content="<?php echo $protocol . $_SERVER['HTTP_HOST']; ?>/assets/logo-full.png">
    
    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="<?php echo htmlspecialchars($page_url); ?>">
    <meta property="twitter:title" content="<?php echo htmlspecialchars($meta_title); ?>">
    <meta property="twitter:description" content="<?php echo htmlspecialchars($meta_desc); ?>">
    <meta property="twitter:image" content="<?php echo $protocol . $_SERVER['HTTP_HOST']; ?>/assets/logo-full.png">
    <link rel="stylesheet" href="styles.css?v=<?php echo filemtime(__DIR__ . '/styles.css'); ?>">
    <link rel="stylesheet" href="assets/fontawesome/css/all.min.css">
    
    <!-- Google Tag Manager -->
    <?php if ($tracking_enabled && $gtm_id): ?>
    <!-- Google Tag Manager -->
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
    new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
    j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
    'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
    })(window,document,'script','dataLayer','<?php echo htmlspecialchars($gtm_id); ?>');</script>
    <!-- End Google Tag Manager -->
    <?php endif; ?>
    
    <!-- Google Analytics 4 -->
    <?php if ($tracking_enabled && $ga_id): ?>
    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo htmlspecialchars($ga_id); ?>"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
      gtag('config', '<?php echo htmlspecialchars($ga_id); ?>');
    </script>
    <?php endif; ?>
    
    <!-- Facebook Pixel Code -->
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
    <!-- End Facebook Pixel Code -->
    <?php endif; ?>
    
    <script>
        // Immediately set the theme to avoid flash of wrong theme
        (function() {
            const savedTheme = localStorage.getItem('theme') || 'dark';
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
    </script>
</head>
<body>

    <!-- Mesh Background Animation -->
    <div class="mesh-bg-container">
        <div class="mesh-glow-1"></div>
        <div class="mesh-glow-2"></div>
        <div class="mesh-glow-3"></div>
        <div class="grid-overlay"></div>
    </div>

    <!-- Google Tag Manager (noscript) -->
    <?php if ($tracking_enabled && $gtm_id): ?>
    <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?php echo htmlspecialchars($gtm_id); ?>"
    height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    <!-- End Google Tag Manager (noscript) -->
    <?php endif; ?>

    <!-- Welcome Offer Modal Popup -->
    <?php if ($welcome_offer): ?>
    <div class="welcome-offer-modal" id="welcomeOfferBanner" data-offer-id="<?php echo $welcome_offer['id']; ?>" style="display: flex; position: fixed; inset: 0; z-index: 9999; background: rgba(0,0,0,0.7); backdrop-filter: blur(8px); align-items: center; justify-content: center; padding: 20px;">
        <div class="glass" style="max-width: 460px; width: 100%; padding: 25px; position: relative; border-radius: 24px; text-align: center; box-shadow: var(--shadow);">
            <button onclick="hideWelcomeOffer(<?php echo $welcome_offer['id']; ?>)" style="position: absolute; top: 15px; left: 15px; width: 32px; height: 32px; border-radius: 50%; border: 1px solid var(--border-color); background: transparent; color: var(--text-muted); cursor: pointer; display: flex; align-items: center; justify-content: center;"><i class="fa-solid fa-xmark"></i></button>
            <?php if ($welcome_offer['image_path']): ?>
                <img src="<?php echo $welcome_offer['image_path']; ?>" alt="<?php echo htmlspecialchars($welcome_offer['title']); ?>" style="max-height: 180px; width: 100%; object-fit: cover; border-radius: 14px; margin-bottom: 15px;">
            <?php endif; ?>
            <h4 style="font-size: 18px; font-weight: 700; color: var(--primary); margin-bottom: 8px;"><i class="fa-solid fa-gift"></i> <?php echo htmlspecialchars($welcome_offer['title']); ?></h4>
            <?php if ($welcome_offer['description']): ?>
                <p style="font-size: 13.5px; color: var(--text-muted); line-height: 1.6; margin-bottom: 20px;"><?php echo htmlspecialchars($welcome_offer['description']); ?></p>
            <?php endif; ?>
            <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
                <?php if ($welcome_offer['link_url']): ?>
                    <a href="<?php echo htmlspecialchars($welcome_offer['link_url']); ?>" target="_blank" class="cta-btn" style="padding: 10px 20px; font-size: 13px;">
                        <i class="fa-solid fa-arrow-left"></i> استعرض العرض
                    </a>
                <?php endif; ?>
                <a href="offers.php" class="cta-btn btn-ghost" style="padding: 10px 20px; font-size: 13px;">
                    <i class="fa-solid fa-list"></i> كل العروض
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Preloader -->
    <div class="preloader" id="preloader">
        <div class="preloader-spinner"></div>
        <div class="preloader-text">TransSystem</div>
    </div>

    <!-- Scroll Progress Bar -->
    <div id="scrollProgress"></div>

    <!-- Header -->
    <header id="header">
        <div class="container header-container">
            <a href="index.php" class="logo">
                <img src="assets/logo-full.png" alt="TransSystem" class="logo-img">
            </a>

            <nav id="mainNav">
                <!-- Desktop Navigation -->
                <ul class="nav-links-desktop">
                    <li><a href="index.php" class="<?php echo is_active('index.php'); ?>"><i class="fa-solid fa-house"></i> الرئيسية</a></li>
                    <li><a href="services.php" class="<?php echo is_active('services.php'); ?>"><i class="fa-solid fa-cubes"></i> خدماتنا</a></li>
                    <li><a href="clients.php" class="<?php echo is_active('clients.php'); ?>"><i class="fa-solid fa-handshake"></i> شركاء النجاح</a></li>
                    <li><a href="request.php" class="<?php echo is_active('request.php'); ?>"><i class="fa-solid fa-file-pen"></i> اطلب نظامك</a></li>
                </ul>

                <!-- Mobile Side Drawer -->
                <div class="nav-header-mobile">
                    <img src="assets/logo-full.png" alt="TransSystem" class="nav-logo-mobile">
                    <span class="nav-brand-mobile">TransSystem</span>
                    <button class="nav-close-sheet" id="navCloseSheet" aria-label="إغلاق"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <div class="nav-links-mobile">
                    <a href="index.php" class="<?php echo is_active('index.php'); ?>"><i class="fa-solid fa-house"></i> الرئيسية</a>
                    <a href="services.php" class="<?php echo is_active('services.php'); ?>"><i class="fa-solid fa-cubes"></i> خدماتنا</a>
                    <a href="clients.php" class="<?php echo is_active('clients.php'); ?>"><i class="fa-solid fa-handshake"></i> شركاء النجاح</a>
                    <a href="request.php" class="<?php echo is_active('request.php'); ?>"><i class="fa-solid fa-file-pen"></i> اطلب نظامك</a>
                    
                    <?php if ($is_logged_in): ?>
                        <div class="nav-section-label">لوحات التحكم</div>
                        <?php if ($user_role === 'admin'): ?>
                            <a href="admin.php"><i class="fa-solid fa-gauge"></i> لوحة الإدارة</a>
                        <?php elseif ($user_role === 'moderator'): ?>
                            <a href="admin_crm.php"><i class="fa-solid fa-users-gear"></i> CRM</a>
                            <a href="offers.php"><i class="fa-solid fa-gift"></i> العروض</a>
                        <?php elseif ($user_role === 'programmer'): ?>
                            <a href="programmer_dashboard.php"><i class="fa-solid fa-laptop-code"></i> لوحة المبرمج</a>
                            <a href="offers.php"><i class="fa-solid fa-gift"></i> العروض</a>
                        <?php else: ?>
                            <a href="dashboard.php"><i class="fa-solid fa-table-columns"></i> لوحة التحكم</a>
                            <a href="offers.php"><i class="fa-solid fa-gift"></i> العروض</a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <div class="nav-auth-mobile">
                    <?php if ($is_logged_in): ?>
                        <span class="welcome-text">مرحباً، <strong><?php echo htmlspecialchars($username); ?></strong></span>
                        <a href="logout.php" class="cta-btn btn-logout">خروج</a>
                    <?php else: ?>
                        <a href="login.php" class="cta-btn btn-ghost">دخول</a>
                        <a href="register.php" class="cta-btn">إنشاء حساب</a>
                    <?php endif; ?>
                </div>
            </nav>
            <div class="nav-backdrop" id="navBackdrop"></div>

            <div class="header-actions">
                <!-- Light/Dark Toggle -->
                <button id="themeToggleBtn" class="theme-toggle" aria-label="Toggle theme">
                    <i class="fa-solid fa-moon"></i>
                </button>

                <!-- Hamburger Toggle -->
                <button class="menu-toggle" id="menuToggle" aria-label="فتح القائمة" aria-expanded="false">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>

                <?php if ($is_logged_in): ?>
                    <!-- Notifications Bell -->
                    <div class="notification-dropdown">
                        <button class="notification-bell" id="notifBell" aria-label="Notifications">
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
                                    <p class="no-notifs">لا توجد إشعارات</p>
                                <?php else: ?>
                                    <?php foreach ($notifications as $notif): ?>
                                        <div class="notif-item <?php echo $notif['is_read'] ? 'read' : 'unread'; ?>" data-id="<?php echo $notif['id']; ?>">
                                            <div class="notif-icon">
                                                <i class="fa-solid fa-bell"></i>
                                            </div>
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
                    <span class="welcome-text">مرحباً، <strong><?php echo htmlspecialchars($username); ?></strong></span>
                    <a href="logout.php" class="cta-btn btn-logout">خروج</a>
                <?php else: ?>
                    <a href="login.php" class="cta-btn btn-ghost">دخول</a>
                    <a href="register.php" class="cta-btn">إنشاء حساب</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Theme toggle logic
            const themeToggleBtn = document.getElementById('themeToggleBtn');
            const icon = themeToggleBtn.querySelector('i');
            
            const currentTheme = document.documentElement.getAttribute('data-theme');
            updateToggleIcon(currentTheme);

            themeToggleBtn.addEventListener('click', () => {
                const nowTheme = document.documentElement.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
                document.documentElement.setAttribute('data-theme', nowTheme);
                localStorage.setItem('theme', nowTheme);
                updateToggleIcon(nowTheme);
            });

            function updateToggleIcon(theme) {
                if (theme === 'light') {
                    icon.className = 'fa-solid fa-sun';
                } else {
                    icon.className = 'fa-solid fa-moon';
                }
            }

            // Notification Bell Logic
            const notifBell = document.getElementById('notifBell');
            const notifPanel = document.getElementById('notifPanel');
            const markAllBtn = document.getElementById('markAllRead');

            if (notifBell && notifPanel) {
                notifBell.addEventListener('click', (e) => {
                    e.stopPropagation();
                    notifPanel.classList.toggle('show');
                });

                // Close when clicking outside
                document.addEventListener('click', (e) => {
                    if (!notifPanel.contains(e.target) && !notifBell.contains(e.target)) {
                        notifPanel.classList.remove('show');
                    }
                });

                // Mark all as read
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
                                // Update UI
                                const badge = notifBell.querySelector('.notif-badge');
                                if (badge) badge.remove();
                                document.querySelectorAll('.notif-item.unread').forEach(el => {
                                    el.classList.remove('unread');
                                    el.classList.add('read');
                                });
                            }
                        } catch (err) {
                            console.error('Error marking all as read:', err);
                        }
                    });
                }

                // Mark single notification as read on click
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
                            // Update badge count
                            const badge = notifBell.querySelector('.notif-badge');
                            if (badge) {
                                let count = parseInt(badge.textContent) - 1;
                                if (count <= 0) {
                                    badge.remove();
                                } else {
                                    badge.textContent = count;
                                }
                            }
                        } catch (err) {
                            console.error('Error marking notification as read:', err);
                        }
                    });
                });
            }

            // Header scroll effect (optimized with rAF)
            const header = document.getElementById('header');
            let ticking = false;
            function toggleHeaderScroll() {
                if (window.scrollY > 30) {
                    header.classList.add('scrolled');
                } else {
                    header.classList.remove('scrolled');
                }
                ticking = false;
            }
            window.addEventListener('scroll', () => {
                if (!ticking) {
                    requestAnimationFrame(toggleHeaderScroll);
                    ticking = true;
                }
            });
            toggleHeaderScroll(); // Run once on load
            
            // Mobile menu toggle
            const menuToggle = document.getElementById('menuToggle');
            const mainNav = document.getElementById('mainNav');
            const navBackdrop = document.getElementById('navBackdrop');
            const navCloseSheet = document.getElementById('navCloseSheet');

            function openNav() {
                mainNav.classList.add('nav-open');
                menuToggle.classList.add('is-active');
                menuToggle.setAttribute('aria-expanded', 'true');
                navBackdrop.classList.add('active');
                document.body.classList.add('nav-overlay-open');
            }

            function closeNav() {
                mainNav.classList.remove('nav-open');
                menuToggle.classList.remove('is-active');
                menuToggle.setAttribute('aria-expanded', 'false');
                navBackdrop.classList.remove('active');
                document.body.classList.remove('nav-overlay-open');
            }

            menuToggle.addEventListener('click', () => {
                const isOpen = mainNav.classList.contains('nav-open');
                if (isOpen) { closeNav(); } else { openNav(); }
            });

            navBackdrop.addEventListener('click', closeNav);
            if (navCloseSheet) navCloseSheet.addEventListener('click', closeNav);

            // Close menu when a nav link is clicked
            mainNav.querySelectorAll('a').forEach(function(link) {
                link.addEventListener('click', closeNav);
            });

            // Scroll Reveal Animation via Intersection Observer
            const revealCallback = (entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('active');
                        observer.unobserve(entry.target); // Reveal only once
                    }
                });
            };

            const revealObserver = new IntersectionObserver(revealCallback, {
                root: null,
                threshold: 0.05,
                rootMargin: '0px 0px -40px 0px'
            });

            document.querySelectorAll('.reveal, .reveal-up, .reveal-down, .reveal-left, .reveal-right, .reveal-scale, .reveal-fade').forEach(el => {
                revealObserver.observe(el);
            });

            // Scroll progress bar (optimized with rAF)
            const scrollProgress = document.getElementById('scrollProgress');
            let progTicking = false;
            function updateScrollProgress() {
                const scrollTop = window.scrollY;
                const docHeight = document.documentElement.scrollHeight - window.innerHeight;
                const progress = docHeight > 0 ? (scrollTop / docHeight) * 100 : 0;
                scrollProgress.style.width = progress + '%';
                progTicking = false;
            }
            window.addEventListener('scroll', () => {
                if (!progTicking) {
                    requestAnimationFrame(updateScrollProgress);
                    progTicking = true;
                }
            });

            // Hide preloader immediately when DOM is ready
            const preloader = document.getElementById('preloader');
            function hidePreloader() {
                preloader.classList.add('hidden');
            }
            // Try to hide early if DOM is ready
            if (document.readyState !== 'loading') {
                hidePreloader();
            } else {
                document.addEventListener('DOMContentLoaded', hidePreloader);
            }
            // Fallback: hide after 500ms max regardless of load
            setTimeout(hidePreloader, 500);

            // Welcome Offer Banner Handling
            const welcomeBanner = document.getElementById('welcomeOfferBanner');
            const headerEl = document.getElementById('header');
            const body = document.body;

            function initWelcomeBanner() {
                if (!welcomeBanner) return;
                
                // Add has-welcome-banner class to body and header
                body.classList.add('has-welcome-banner');
                headerEl.classList.add('has-welcome-banner');
                
                // Adjust header position after banner animation
                setTimeout(() => {
                    updateHeaderPosition();
                }, 500);
            }

            function updateHeaderPosition() {
                if (!welcomeBanner || welcomeBanner.classList.contains('slide-up')) return;
                const bannerHeight = welcomeBanner.offsetHeight;
                headerEl.style.top = bannerHeight + 'px';
            }

            function hideWelcomeBanner(offerId) {
                if (!welcomeBanner) return;
                welcomeBanner.style.display = 'none';
                const expires = new Date();
                expires.setTime(expires.getTime() + (7 * 24 * 60 * 60 * 1000));
                document.cookie = 'offer_dismissed_' + offerId + '=1;expires=' + expires.toUTCString() + ';path=/;SameSite=Lax';
            }

            // Make hideWelcomeBanner globally accessible
            window.hideWelcomeOffer = hideWelcomeBanner;
            window.dismissWelcomeOffer = hideWelcomeBanner;

            // Initialize banner on load
            if (welcomeBanner) {
                initWelcomeBanner();
                
                // Recalculate on resize
                window.addEventListener('resize', updateHeaderPosition);
            }

            // WhatsApp Floating Button
            <?php if (!empty($whatsapp_numbers)): ?>
            (function() {
                const numbers = <?php echo json_encode($whatsapp_numbers); ?>;
                const defaultMsg = '<?php echo addslashes($whatsapp_default_msg); ?>';
                const position = '<?php echo addslashes($whatsapp_position); ?>';
                const showMobile = <?php echo $whatsapp_show_mobile ? 'true' : 'false'; ?>;
                const showDesktop = <?php echo $whatsapp_show_desktop ? 'true' : 'false'; ?>;

                const defaultNumber = numbers.find(n => n.default) || numbers[0];

                function createWhatsAppButton() {
                    const btn = document.createElement('div');
                    btn.id = 'whatsapp-float-btn';
                    btn.style.cssText = `
                        position: fixed;
                        ${position}: 20px;
                        bottom: 100px;
                        z-index: 9999;
                        background: #25D366;
                        border-radius: 50%;
                        width: 60px;
                        height: 60px;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        box-shadow: 0 4px 20px rgba(37, 211, 102, 0.4);
                        cursor: pointer;
                        animation: whatsappPulse 2s infinite;
                        transition: transform 0.3s, box-shadow 0.3s;
                    `;
                    btn.innerHTML = '<i class="fa-brands fa-whatsapp" style="font-size: 28px; color: white;"></i>';
                    btn.title = defaultNumber.label;
                    
                    // Hover effects
                    btn.addEventListener('mouseenter', () => {
                        btn.style.transform = 'scale(1.1)';
                        btn.style.boxShadow = '0 6px 30px rgba(37, 211, 102, 0.6)';
                    });
                    btn.addEventListener('mouseleave', () => {
                        btn.style.transform = 'scale(1)';
                        btn.style.boxShadow = '0 4px 20px rgba(37, 211, 102, 0.4)';
                    });

                    // Click to open WhatsApp
                    btn.addEventListener('click', () => {
                        const encodedMsg = encodeURIComponent(defaultMsg);
                        const url = `https://wa.me/${defaultNumber.number}?text=${encodedMsg}`;
                        window.open(url, '_blank');
                        
                        // Track click
                        if (typeof fbq !== 'undefined') fbq('track', 'Contact', { method: 'whatsapp' });
                        if (typeof gtag !== 'undefined') gtag('event', 'whatsapp_click', { number: defaultNumber.number });
                    });

                    document.body.appendChild(btn);

                    // Add pulse animation
                    const style = document.createElement('style');
                    style.textContent = `
                        @keyframes whatsappPulse {
                            0% { box-shadow: 0 4px 20px rgba(37, 211, 102, 0.4); }
                            50% { box-shadow: 0 4px 30px rgba(37, 211, 102, 0.7); }
                            100% { box-shadow: 0 4px 20px rgba(37, 211, 102, 0.4); }
                        }
                        @media (max-width: 1024px) {
                            #whatsapp-float-btn {
                                width: 55px !important;
                                height: 55px !important;
                                bottom: 90px !important;
                                ${position}: 15px !important;
                            }
                        }
                    `;
                    document.head.appendChild(style);
                }

                // Check if should show
                const isMobile = window.innerWidth <= 1024;
                if ((isMobile && showMobile) || (!isMobile && showDesktop)) {
                    if (document.readyState === 'loading') {
                        document.addEventListener('DOMContentLoaded', createWhatsAppButton);
                    } else {
                        createWhatsAppButton();
                    }
                }
            })();
            <?php endif; ?>
        });
    </script>
