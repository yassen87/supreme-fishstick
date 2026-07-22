<?php
$page_title = "شركاء النجاح | سابقة أعمال TransSystem في الأنظمة والبرمجيات";
$page_desc = "تعرف على نخبة الشركات والمطابع الكبرى التي اعتمدت على حلولنا وأنظمتنا البرمجية المخصصة لإدارة مخازنها، مبيعاتها، وخطوط إنتاجها بنجاح.";
require_once 'header.php';
?>

    <!-- Page Banner -->
    <section class="page-banner" style="position: relative; padding: 120px 0 60px 0; overflow: hidden; text-align: center;">
        <div class="container">
            <span style="font-size: 13px; font-weight: 700; color: var(--primary); letter-spacing: 2px; text-transform: uppercase;">شركاء النجاح</span>
            <h1 class="reveal-up" style="font-size: 42px; font-weight: 900; margin-top: 10px; margin-bottom: 15px; line-height: 1.3; color: var(--text-main);">
                مشاريع وُلدت <span class="gradient-text">لتتصدر</span>
            </h1>
            <p class="reveal-up delay-100" style="color: var(--text-muted); font-size: 18px; max-width: 650px; margin: 0 auto; line-height: 1.7;">
                فخورون بثقة نخبة من الشركات الكبرى، المصانع، والمطابع الرائدة التي تعتمد بالكامل على أنظمتنا البرمجية لإدارة أعمالها وتشغيل عملياتها اليومية بكفاءة متناهية.
            </p>
        </div>
    </section>

    <!-- Clients Showcase Grid -->
    <section style="padding: 30px 0 100px 0; position: relative; z-index: 2;">
        <div class="container">
            <div class="clients-grid" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 25px;">
                
                <!-- Client 1: Hamza Perfumes -->
                <div class="client-card glass reveal-up delay-100" style="padding: 24px; border-radius: 24px; overflow: hidden; display: flex; flex-direction: column; transition: all 0.3s ease;">
                    <div class="client-logo-container" style="height: 160px; background: rgba(255,255,255,0.02); border-radius: 16px; display: flex; align-items: center; justify-content: center; margin-bottom: 20px; overflow: hidden; border: 1px solid var(--border-color);">
                        <?php if (file_exists('assets/hamza_perfumes.png')): ?>
                            <img src="assets/hamza_perfumes.png" alt="حمزه للعطور" style="max-height: 100px; max-width: 80%; object-fit: contain;">
                        <?php else: ?>
                            <div class="client-logo-fallback" style="font-size: 48px; color: var(--primary);"><i class="fa-solid fa-spray-can-sparkles"></i></div>
                        <?php endif; ?>
                    </div>
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;">
                        <h3 style="font-size: 18px; font-weight: 800; margin: 0; color: var(--text-main);">حمزه للعطور</h3>
                        <span class="client-type" style="font-size: 11px; font-weight: 700; color: var(--primary); padding: 3px 10px; border-radius: 20px; background: var(--primary-glow); border: 1px solid rgba(0, 102, 255, 0.12);">عطور وتجميل</span>
                    </div>
                    <p class="client-desc" style="font-size: 13.5px; color: var(--text-muted); line-height: 1.6; margin: 0 0 15px 0;">تم تصميم وتطوير نظام لإدارة المخزون وفروع المبيعات والتوزيع وربط الكاشير بنقاط البيع المركزية.</p>
                </div>

                <!-- Client 2: Om AlQura Perfumes -->
                <div class="client-card glass reveal-up delay-200" style="padding: 24px; border-radius: 24px; overflow: hidden; display: flex; flex-direction: column; transition: all 0.3s ease;">
                    <div class="client-logo-container" style="height: 160px; background: rgba(255,255,255,0.02); border-radius: 16px; display: flex; align-items: center; justify-content: center; margin-bottom: 20px; overflow: hidden; border: 1px solid var(--border-color);">
                        <?php if (file_exists('assets/om_alqura_perfumes.jpg')): ?>
                            <img src="assets/om_alqura_perfumes.jpg" alt="عطور أم القرى" style="max-height: 100px; max-width: 80%; object-fit: contain;">
                        <?php else: ?>
                            <div class="client-logo-fallback" style="font-size: 48px; color: var(--accent);"><i class="fa-solid fa-mosque"></i></div>
                        <?php endif; ?>
                    </div>
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;">
                        <h3 style="font-size: 18px; font-weight: 800; margin: 0; color: var(--text-main);">عطور أم القرى</h3>
                        <span class="client-type" style="font-size: 11px; font-weight: 700; color: var(--accent); padding: 3px 10px; border-radius: 20px; background: var(--accent-glow); border: 1px solid rgba(0, 240, 255, 0.12);">عطور وبخور</span>
                    </div>
                    <p class="client-desc" style="font-size: 13.5px; color: var(--text-muted); line-height: 1.6; margin: 0 0 15px 0;">تطوير نظام ERP متكامل لإدارة المخازن، حسابات الموردين، وإدارة المبيعات والتوزيع للبيع بالجملة والتجزئة.</p>
                </div>

                <!-- Client 3: Zein Perfumes -->
                <div class="client-card glass reveal-up delay-300" style="padding: 24px; border-radius: 24px; overflow: hidden; display: flex; flex-direction: column; transition: all 0.3s ease;">
                    <div class="client-logo-container" style="height: 160px; background: rgba(255,255,255,0.02); border-radius: 16px; display: flex; align-items: center; justify-content: center; margin-bottom: 20px; overflow: hidden; border: 1px solid var(--border-color);">
                        <div class="client-logo-fallback" style="font-size: 48px; color: var(--primary);"><i class="fa-solid fa-gem"></i></div>
                    </div>
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;">
                        <h3 style="font-size: 18px; font-weight: 800; margin: 0; color: var(--text-main);">زين للعطور</h3>
                        <span class="client-type" style="font-size: 11px; font-weight: 700; color: var(--primary); padding: 3px 10px; border-radius: 20px; background: var(--primary-glow); border: 1px solid rgba(0, 102, 255, 0.12);">عطور فاخرة</span>
                    </div>
                    <p class="client-desc" style="font-size: 13.5px; color: var(--text-muted); line-height: 1.6; margin: 0 0 15px 0;">ربط وإدارة موقعهم الإلكتروني ونظام الفروع لمزامنة الكميات والأسعار لضمان تجربة مستخدم متكاملة وسلسة.</p>
                    <div style="margin-top: auto; padding-top: 10px;">
                        <a href="https://zeinperfumes.com/" target="_blank" class="client-link" style="display: inline-flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 700; color: var(--primary); border-bottom: 1px solid rgba(0, 102, 255, 0.2); padding-bottom: 2px;">
                            زيارة الموقع الفعلي <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 11px;"></i>
                        </a>
                    </div>
                </div>

                <!-- Client 4: Miami Press -->
                <div class="client-card glass reveal-up delay-100" style="padding: 24px; border-radius: 24px; overflow: hidden; display: flex; flex-direction: column; transition: all 0.3s ease;">
                    <div class="client-logo-container" style="height: 160px; background: rgba(255,255,255,0.02); border-radius: 16px; display: flex; align-items: center; justify-content: center; margin-bottom: 20px; overflow: hidden; border: 1px solid var(--border-color);">
                        <?php if (file_exists('assets/miami_press.jpg')): ?>
                            <img src="assets/miami_press.jpg" alt="ميامي برس" style="max-height: 100px; max-width: 80%; object-fit: contain;">
                        <?php else: ?>
                            <div class="client-logo-fallback" style="font-size: 48px; color: var(--accent);"><i class="fa-solid fa-file-invoice"></i></div>
                        <?php endif; ?>
                    </div>
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;">
                        <h3 style="font-size: 18px; font-weight: 800; margin: 0; color: var(--text-main);">ميامي برس</h3>
                        <span class="client-type" style="font-size: 11px; font-weight: 700; color: var(--accent); padding: 3px 10px; border-radius: 20px; background: var(--accent-glow); border: 1px solid rgba(0, 240, 255, 0.12);">مطابع وتغليف</span>
                    </div>
                    <p class="client-desc" style="font-size: 13.5px; color: var(--text-muted); line-height: 1.6; margin: 0 0 15px 0;">نظام متقدم لحساب التكاليف وطلبيات الكرتون والتغليف، وإدارة طلبيات العملاء وجداول تسليمات الإنتاج والقص.</p>
                </div>

                <!-- Client 5: Al Ola Press -->
                <div class="client-card glass reveal-up delay-200" style="padding: 24px; border-radius: 24px; overflow: hidden; display: flex; flex-direction: column; transition: all 0.3s ease;">
                    <div class="client-logo-container" style="height: 160px; background: rgba(255,255,255,0.02); border-radius: 16px; display: flex; align-items: center; justify-content: center; margin-bottom: 20px; overflow: hidden; border: 1px solid var(--border-color);">
                        <div class="client-logo-fallback" style="font-size: 48px; color: var(--primary);"><i class="fa-solid fa-newspaper"></i></div>
                    </div>
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;">
                        <h3 style="font-size: 18px; font-weight: 800; margin: 0; color: var(--text-main);">مطابع العلا</h3>
                        <span class="client-type" style="font-size: 11px; font-weight: 700; color: var(--primary); padding: 3px 10px; border-radius: 20px; background: var(--primary-glow); border: 1px solid rgba(0, 102, 255, 0.12);">دور نشر ومطابع</span>
                    </div>
                    <p class="client-desc" style="font-size: 13.5px; color: var(--text-muted); line-height: 1.6; margin: 0 0 15px 0;">نظام كاشير ونظام مخزني شامل لإدارة خطوط الإنتاج والورق وحساب استهلاكات الخامات والقص والتجليد.</p>
                </div>

                <!-- Client 6: New Track -->
                <div class="client-card glass reveal-up delay-300" style="padding: 24px; border-radius: 24px; overflow: hidden; display: flex; flex-direction: column; transition: all 0.3s ease;">
                    <div class="client-logo-container" style="height: 160px; background: rgba(255,255,255,0.02); border-radius: 16px; display: flex; align-items: center; justify-content: center; margin-bottom: 20px; overflow: hidden; border: 1px solid var(--border-color);">
                        <?php if (file_exists('assets/new_track.jpg')): ?>
                            <img src="assets/new_track.jpg" alt="نيو تراك" style="max-height: 100px; max-width: 80%; object-fit: contain;">
                        <?php else: ?>
                            <div class="client-logo-fallback" style="font-size: 48px; color: var(--primary);"><i class="fa-solid fa-print"></i></div>
                        <?php endif; ?>
                    </div>
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;">
                        <h3 style="font-size: 18px; font-weight: 800; margin: 0; color: var(--text-main);">New Track</h3>
                        <span class="client-type" style="font-size: 11px; font-weight: 700; color: var(--primary); padding: 3px 10px; border-radius: 20px; background: var(--primary-glow); border: 1px solid rgba(0, 102, 255, 0.12);">مطابع بنرات ودعاية</span>
                    </div>
                    <p class="client-desc" style="font-size: 13.5px; color: var(--text-muted); line-height: 1.6; margin: 0 0 15px 0;">تطوير نظام لحساب مساحات وأطوال البنرات وتكاليف الخامات والألوان، ومتابعة تنفيذ وتركيب لوحات الدعاية والإعلان.</p>
                </div>

                <!-- Client 7: Power Advanced -->
                <div class="client-card glass reveal-up delay-100" style="padding: 24px; border-radius: 24px; overflow: hidden; display: flex; flex-direction: column; transition: all 0.3s ease;">
                    <div class="client-logo-container" style="height: 160px; background: rgba(255,255,255,0.02); border-radius: 16px; display: flex; align-items: center; justify-content: center; margin-bottom: 20px; overflow: hidden; border: 1px solid var(--border-color);">
                        <div class="client-logo-fallback" style="font-size: 48px; color: var(--accent);"><i class="fa-solid fa-bolt"></i></div>
                    </div>
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;">
                        <h3 style="font-size: 18px; font-weight: 800; margin: 0; color: var(--text-main);">Power Advanced</h3>
                        <span class="client-type" style="font-size: 11px; font-weight: 700; color: var(--accent); padding: 3px 10px; border-radius: 20px; background: var(--accent-glow); border: 1px solid rgba(0, 240, 255, 0.12);">مولدات وطاقة</span>
                    </div>
                    <p class="client-desc" style="font-size: 13.5px; color: var(--text-muted); line-height: 1.6; margin: 0 0 15px 0;">نظام إدارة صيانة المولدات، العقود الدورية، قطع الغيار، وطلبات الصيانة الميدانية للمهندسين والفنيين بالشركة.</p>
                    <div style="margin-top: auto; padding-top: 10px;">
                        <a href="https://poweradvanced.tech/" target="_blank" class="client-link" style="display: inline-flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 700; color: var(--primary); border-bottom: 1px solid rgba(0, 102, 255, 0.2); padding-bottom: 2px;">
                            زيارة الموقع الفعلي <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 11px;"></i>
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </section>

<style>
    /* Hover effects for cards */
    .client-card:hover {
        border-color: rgba(0, 102, 255, 0.4) !important;
        transform: translateY(-5px);
        box-shadow: 0 12px 30px rgba(0, 102, 255, 0.1) !important;
    }
    
    @media (max-width: 991px) {
        .clients-grid {
            grid-template-columns: repeat(2, 1fr) !important;
        }
    }
    @media (max-width: 767px) {
        .clients-grid {
            grid-template-columns: 1fr !important;
        }
        .page-banner h1 {
            font-size: 34px !important;
        }
    }
</style>

<?php
require_once 'footer.php';
?>
