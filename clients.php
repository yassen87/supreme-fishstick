<?php
require_once 'header.php';
?>

    <!-- Page Banner -->
    <section class="page-banner" style="background: linear-gradient(180deg, rgba(16, 185, 129, 0.04) 0%, rgba(8, 12, 20, 0) 100%);">
        <div class="container" style="text-align: center;">
            <h1 class="reveal-up" style="font-size: 42px; font-weight: 800; margin-bottom: 15px; line-height: 1.3;">شركاء <span>النجاح</span></h1>
            <p class="reveal-up delay-100" style="color: var(--text-muted); font-size: 18px; max-width: 600px; margin: 0 auto;">فخورون بثقة نخبة من الشركات الكبرى والمصانع والمطابع الرائدة التي تعتمد على أنظمتنا البرمجية لإدارة أعمالها وتشغيل عملياتها اليومية بكفاءة.</p>
        </div>
    </section>

    <!-- Clients Showcase Grid -->
    <section style="padding: 50px 0 100px 0;">
        <div class="container">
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
                    <p class="client-desc">ربط وإدارة موقعهم الإلكتروني ونظام الفروع لمزامنة الكميات والأسعار لضمان تجربة مستخدم متكاملة وسلسة.</p>
                    <a href="https://zeinperfumes.com/" target="_blank" class="client-link">
                        زيارة الموقع <i class="fa-solid fa-arrow-up-right-from-square"></i>
                    </a>
                </div>

                <!-- Miami Press -->
                <div class="client-card glass reveal-up delay-100">
                    <div class="client-logo-container">
                        <?php if (file_exists('assets/miami_press.jpg')): ?>
                            <img src="assets/miami_press.jpg" alt="ميامي برس">
                        <?php else: ?>
                            <div class="client-logo-fallback"><i class="fa-solid fa-file-invoice"></i></div>
                        <?php endif; ?>
                    </div>
                    <h3>ميامي برس</h3>
                    <span class="client-type">مطابع وتغليف</span>
                    <p class="client-desc">نظام متقدم لحساب التكاليف وطلبيات الكرتون والتغليف، وإدارة طلبيات العملاء وجداول تسليمات الإنتاج والقص.</p>
                </div>

                <!-- Al Ola Press -->
                <div class="client-card glass reveal-up delay-200">
                    <div class="client-logo-container">
                        <div class="client-logo-fallback" style="color: #4ade80;"><i class="fa-solid fa-newspaper"></i></div>
                    </div>
                    <h3>مطابع العلا</h3>
                    <span class="client-type">دور نشر ومطابع</span>
                    <p class="client-desc">نظام كاشير ونظام مخزني شامل لإدارة خطوط الإنتاج والورق وحساب استهلاكات الخامات والقص والتجليد.</p>
                </div>

                <!-- New Track -->
                <div class="client-card glass reveal-up delay-300">
                    <div class="client-logo-container">
                        <?php if (file_exists('assets/new_track.jpg')): ?>
                            <img src="assets/new_track.jpg" alt="نيو تراك">
                        <?php else: ?>
                            <div class="client-logo-fallback" style="color: #ff3b30;"><i class="fa-solid fa-print"></i></div>
                        <?php endif; ?>
                    </div>
                    <h3>New Track</h3>
                    <span class="client-type">مطابع بنرات ودعاية</span>
                    <p class="client-desc">تطوير نظام لحساب مساحات وأطوال البنرات وتكاليف الخامات والألوان، ومتابعة تنفيذ وتركيب لوحات الدعاية والإعلان.</p>
                </div>

                <!-- Power Advanced -->
                <div class="client-card glass reveal-up delay-100">
                    <div class="client-logo-container">
                        <div class="client-logo-fallback" style="color: #f59e0b;"><i class="fa-solid fa-bolt"></i></div>
                    </div>
                    <h3>Power Advanced</h3>
                    <span class="client-type">مولدات وطاقة</span>
                    <p class="client-desc">نظام إدارة صيانة المولدات، العقود الدورية، قطع الغيار، وطلبات الصيانة الميدانية للمهندسين والفنيين بالشركة.</p>
                    <a href="https://poweradvanced.tech/" target="_blank" class="client-link">
                        زيارة الموقع <i class="fa-solid fa-arrow-up-right-from-square"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

<?php
require_once 'footer.php';
?>
