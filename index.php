<?php
require_once 'header.php';
?>

    <!-- Hero Section -->
    <section id="hero" class="hero">
        <div class="hero-shapes">
            <div class="hero-shape"></div>
            <div class="hero-shape"></div>
            <div class="hero-shape"></div>
        </div>
        <div class="hero-particles">
            <div class="hero-particle"></div>
            <div class="hero-particle"></div>
            <div class="hero-particle"></div>
            <div class="hero-particle"></div>
            <div class="hero-particle"></div>
            <div class="hero-particle"></div>
            <div class="hero-particle"></div>
            <div class="hero-particle"></div>
        </div>
        <div class="container">
            <div class="hero-grid">
                <div class="hero-content animate-fade-in">
                    <h1 id="heroTitle">نهيئ لعملك بيئة رقمية متكاملة عبر <span>أنظمة ذكية</span></h1>
                    <p>في TransSystem نقوم بتصميم وتطوير أنظمة ERP مخصصة، برامج إدارة المطابع، مواقع التجارة الإلكترونية، وأنظمة تسيير الأنشطة التجارية الكبيرة لتناسب احتياجات شركتك بدقة وكفاءة.</p>
                    <div style="display: flex; gap: 15px;">
                        <a href="request.php" class="cta-btn">ابدأ مشروعك الآن</a>
                        <a href="clients.php" class="cta-btn" style="background: transparent; border: 1px solid var(--primary); box-shadow: none;">عملائنا</a>
                    </div>
                </div>
                <div class="hero-visual animate-scale-in">
                    <div class="hero-circle">
                        <i class="fa-solid fa-laptop-code" style="font-size: 80px; color: rgba(0, 240, 255, 0.4);"></i>
                    </div>
                    <div class="hero-inner-card glass">
                        <i class="fa-solid fa-chart-line" style="color: var(--primary); font-size: 24px; margin-bottom: 10px;"></i>
                        <h4 style="font-size: 16px; margin-bottom: 5px;">أتمتة العمليات بنسبة 100%</h4>
                        <p style="font-size: 12px; color: var(--text-muted);">تحكم كامل في المخازن، المبيعات، الحسابات والإنتاج في مكان واحد.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Services Teaser Section -->
    <section id="services" style="background: rgba(255,255,255,0.01); padding: 80px 0;">
        <div class="container">
            <div class="section-title reveal-up">
                <h2>خدماتنا <span>البرمجية</span></h2>
                <p>نصنع برمجيات مخصصة لتواكب نمو أعمالك وتضمن لك السيطرة الكاملة على كافة التفاصيل التشغيلية.</p>
            </div>
            
            <div class="services-grid">
                <div class="service-card glass reveal-up delay-100">
                    <div class="service-icon"><i class="fa-solid fa-gears"></i></div>
                    <h3>أنظمة ERP المتكاملة</h3>
                    <p>أنظمة مخصصة للشركات الكبيرة لربط الفروع، إدارة المخازن، إدارة الموارد البشرية، المشتريات، والمبيعات مع تقارير تحليلية شاملة.</p>
                </div>
                <div class="service-card glass reveal-up delay-200">
                    <div class="service-icon"><i class="fa-solid fa-print"></i></div>
                    <h3>أنظمة إدارة المطابع</h3>
                    <p>حلول برمجية مبتكرة لمطابع التغليف والعلب لحساب تكاليف الطباعة بدقة، متابعة خطوط الإنتاج والقص، ومراقبة تسليمات العملاء.</p>
                </div>
                <div class="service-card glass reveal-up delay-300">
                    <div class="service-icon"><i class="fa-solid fa-cart-shopping"></i></div>
                    <h3>مواقع التجارة الإلكترونية</h3>
                    <p>تصميم وتطوير متاجر إلكترونية احترافية مدمجة بنظام كاشير ومخازن متزامن بالكامل، لبيع منتجاتك بسلاسة وأمان.</p>
                </div>
            </div>
            
            <div style="text-align: center; margin-top: 40px;" class="reveal-up">
                <a href="services.php" class="cta-btn btn-ghost">عرض كافة الخدمات البرمجية <i class="fa-solid fa-arrow-left" style="margin-right: 8px;"></i></a>
            </div>
        </div>
    </section>

    <!-- Clients Teaser Section -->
    <section id="clients" style="padding: 80px 0;">
        <div class="container">
            <div class="section-title reveal-up">
                <h2>شركاء <span>النجاح</span></h2>
                <p>فخورون بثقة نخبة من الشركات والأنشطة التجارية الكبيرة والمطابع التي تعتمد على أنظمتنا في إدارة أعمالها اليومية.</p>
            </div>
            
            <div class="clients-grid">
                <!-- Hamza Perfumes -->
                <div class="client-card glass reveal-up delay-100">
                    <div class="client-logo-container">
                        <?php if (file_exists('assets/hamza_perfumes.png')): ?>
                            <img src="assets/hamza_perfumes.png" alt="حمزه للعطور">
                        <?php else: ?>
                            <div class="client-logo-fallback"><i class="fa-solid fa-spray-can-sparkles"></i></div>
                        <?php endif; ?>
                    </div>
                    <h3>حمزه للعطور</h3>
                    <span class="client-type">عطور وتجميل</span>
                    <p class="client-desc">تم تصميم وتطوير نظام لإدارة المخزون وفروع المبيعات والتوزيع وربط الكاشير بنقاط البيع المركزية.</p>
                </div>

                <!-- Om AlQura Perfumes -->
                <div class="client-card glass reveal-up delay-200">
                    <div class="client-logo-container">
                        <?php if (file_exists('assets/om_alqura_perfumes.jpg')): ?>
                            <img src="assets/om_alqura_perfumes.jpg" alt="عطور أم القرى">
                        <?php else: ?>
                            <div class="client-logo-fallback"><i class="fa-solid fa-mosque"></i></div>
                        <?php endif; ?>
                    </div>
                    <h3>عطور أم القرى</h3>
                    <span class="client-type">عطور وبخور</span>
                    <p class="client-desc">تطوير نظام ERP متكامل لإدارة المخازن، حسابات الموردين، وإدارة المبيعات والتوزيع للبيع بالجملة والتجزئة.</p>
                </div>

                <!-- Zein Perfumes -->
                <div class="client-card glass reveal-up delay-300">
                    <div class="client-logo-container">
                        <div class="client-logo-fallback" style="color: var(--accent);"><i class="fa-solid fa-gem"></i></div>
                    </div>
                    <h3>زين للعطور</h3>
                    <span class="client-type">عطور فاخرة</span>
                    <p class="client-desc">ربط وإدارة موقعهم الإلكتروني ونظام الفروع لمزامنة الكميات والأسعار لضمان تجربة مستخدم متكاملة.</p>
                </div>
            </div>
            
            <div style="text-align: center; margin-top: 40px;" class="reveal-up">
                <a href="clients.php" class="cta-btn btn-ghost">مشاهدة جميع شركاء النجاح <i class="fa-solid fa-arrow-left" style="margin-right: 8px;"></i></a>
            </div>
        </div>
    </section>

    <!-- Request Teaser CTA Section -->
    <section id="cta-section" style="background: rgba(0, 240, 255, 0.01); padding: 80px 0 120px 0;">
        <div class="container">
            <div class="glass reveal-scale" style="padding: 60px 40px; text-align: center; border-color: rgba(0, 240, 255, 0.2); box-shadow: 0 10px 40px rgba(0, 240, 255, 0.08);">
                <h2 style="font-size: 34px; font-weight: 800; margin-bottom: 20px; line-height: 1.3;">هل أنت جاهز لتطوير وأتمتة <span>عملك؟</span></h2>
                <p style="color: var(--text-muted); font-size: 17px; max-width: 650px; margin: 0 auto 35px auto; line-height: 1.7;">تواصل معنا الآن للحصول على استشارة برمجية مجانية ونظام ذكي مخصص ومصمم خصيصاً ليناسب طبيعة نشاطك ويضمن لك أتمتة كاملة لعملياتك بنسبة 100%.</p>
                <a href="request.php" class="cta-btn" style="padding: 14px 35px; font-size: 16px;">ابدأ مشروعك الآن واطلب نظامك <i class="fa-solid fa-paper-plane" style="margin-right: 8px;"></i></a>
            </div>
        </div>
    </section>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Typewriter effect for hero heading
        const heroTitle = document.getElementById('heroTitle');
        if (heroTitle) {
            const span = heroTitle.querySelector('span');
            const originalText = span.textContent;
            span.textContent = '';
            let charIndex = 0;
            const cursor = document.createElement('span');
            cursor.className = 'typewriter-cursor';
            span.after(cursor);

            function typeNextChar() {
                if (charIndex < originalText.length) {
                    span.textContent += originalText.charAt(charIndex);
                    charIndex++;
                    setTimeout(typeNextChar, 80);
                } else {
                    cursor.style.animation = 'cursorBlink 0.8s step-end infinite';
                }
            }
            setTimeout(typeNextChar, 500);
        }
    });
</script>

<?php
require_once 'footer.php';
?>
