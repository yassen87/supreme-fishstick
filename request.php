<?php
$page_title = "اطلب نظامك الآن | استشارة برمجية مجانية لأعمالك";
$page_desc = "اطلب تصميم نظام ERP مخصص، موقع إلكتروني، أو برنامج لإدارة مطبعتك ونشاطك التجاري. املأ النموذج وسيتصل بك خبراؤنا لدراسة متطلباتك مجاناً.";
require_once 'header.php';
?>

    <!-- Page Banner -->
    <section class="page-banner" style="position: relative; padding: 120px 0 60px 0; overflow: hidden; text-align: center;">
        <div class="container">
            <span style="font-size: 13px; font-weight: 700; color: var(--primary); letter-spacing: 2px; text-transform: uppercase;">تكامل وأتمتة</span>
            <h1 class="reveal-up" style="font-size: 42px; font-weight: 900; margin-top: 10px; margin-bottom: 15px; line-height: 1.3; color: var(--text-main);">
                اطلب <span class="gradient-text">نظامك الآن</span>
            </h1>
            <p class="reveal-up delay-100" style="color: var(--text-muted); font-size: 18px; max-width: 600px; margin: 0 auto; line-height: 1.7;">
                هل ترغب في أتمتة أعمالك وزيادة أرباحك؟ املأ النموذج بالأسفل، وسنقوم بدراسة متطلباتك والتواصل معك لعرض الحلول المناسبة.
            </p>
        </div>
    </section>

    <!-- Request Form Section -->
    <section style="padding: 30px 0 100px 0; position: relative; z-index: 2;">
        <div class="container">
            <div class="form-container glass reveal-scale" style="max-width: 800px; margin: 0 auto; padding: 40px; background: rgba(15, 20, 36, 0.7); border: 1px solid rgba(0, 102, 255, 0.15); box-shadow: var(--shadow);">
                
                <?php
                if (isset($_SESSION['alert'])) {
                    $alert = $_SESSION['alert'];
                    echo "<div class='alert alert-{$alert['type']}'>" . htmlspecialchars($alert['message']) . "</div>";
                    unset($_SESSION['alert']);
                }
                ?>
                
                <form action="submit_request.php" method="POST">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="client_name"><i class="fa-solid fa-user" style="color: var(--primary); margin-left: 5px;"></i> اسم العميل أو المسؤول *</label>
                            <input type="text" id="client_name" name="client_name" placeholder="أدخل اسمك الكريم" required>
                        </div>
                        <div class="form-group">
                            <label for="business_name"><i class="fa-solid fa-building" style="color: var(--primary); margin-left: 5px;"></i> اسم الشركة / النشاط التجاري *</label>
                            <input type="text" id="business_name" name="business_name" placeholder="مثال: مطبعة العلا، عطور الشرق" required>
                        </div>
                        <div class="form-group">
                            <label for="phone"><i class="fa-solid fa-phone" style="color: var(--primary); margin-left: 5px;"></i> رقم الهاتف للاتصال *</label>
                            <input type="tel" id="phone" name="phone" placeholder="مثال: 011xxxxxxxx" required>
                        </div>
                        <div class="form-group">
                            <label for="whatsapp"><i class="fa-brands fa-whatsapp" style="color: var(--success); margin-left: 5px;"></i> رقم الواتساب</label>
                            <input type="tel" id="whatsapp" name="whatsapp" placeholder="مثال: 012xxxxxxxx">
                        </div>
                        <div class="form-group full-width">
                            <label for="system_type"><i class="fa-solid fa-computer" style="color: var(--primary); margin-left: 5px;"></i> نوع النظام أو الموقع المطلوب *</label>
                            <select id="system_type" name="system_type" required style="cursor: pointer;">
                                <option value="" disabled selected>-- اختر النوع --</option>
                                <option value="نظام ERP متكامل للشركات">نظام ERP متكامل للشركات</option>
                                <option value="نظام إدارة حسابات ومخازن للمحلات">نظام إدارة حسابات ومخازن للمحلات</option>
                                <option value="نظام إدارة خطوط إنتاج وتكاليف للمطابع">نظام إدارة خطوط إنتاج وتكاليف للمطابع</option>
                                <option value="متجر أو موقع إلكتروني متكامل">متجر أو موقع إلكتروني متكامل</option>
                                <option value="أخرى">أخرى / نظام مخصص</option>
                            </select>
                        </div>
                        <div class="form-group full-width">
                            <label for="notes"><i class="fa-solid fa-file-lines" style="color: var(--primary); margin-left: 5px;"></i> تفاصيل إضافية أو متطلبات خاصة</label>
                            <textarea id="notes" name="notes" placeholder="اكتب هنا تفاصيل عملك، والخصائص الرئيسية التي تحتاجها في النظام..." rows="5"></textarea>
                        </div>
                    </div>
                    
                    <?php if (!$is_logged_in): ?>
                        <div style="text-align: center; margin-bottom: 25px; background: var(--primary-glow); padding: 16px; border-radius: 12px; border: 1.5px dashed rgba(0, 102, 255, 0.25); font-size: 13.5px; line-height: 1.6;">
                            💡 <a href="login.php" style="color: var(--primary); font-weight: 700; border-bottom: 1px solid rgba(0, 102, 255, 0.3); padding-bottom: 1px;">سجل دخولك أولاً</a> لحفظ طلبك في لوحة تحكمك ومتابعته مباشرة، أو أرسل كزائر وسيتصل بك أحد ممثلينا.
                        </div>
                    <?php endif; ?>
                    
                    <button type="submit" class="cta-btn submit-btn" style="width: 100%; padding: 14px; font-size: 16px;">إرسال الطلب الآن <i class="fa-solid fa-paper-plane" style="margin-right: 5px;"></i></button>
                </form>
            </div>
        </div>
    </section>

<style>
    .form-group select option {
        background: var(--bg-card);
        color: var(--text-main);
    }
    
    @media (max-width: 767px) {
        .form-grid {
            grid-template-columns: 1fr !important;
        }
        .form-container {
            padding: 24px !important;
        }
        .page-banner h1 {
            font-size: 34px !important;
        }
    }
</style>

<?php
require_once 'footer.php';
?>
