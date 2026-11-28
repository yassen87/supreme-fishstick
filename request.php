<?php
$page_title = "اطلب سيستم لشركتك الآن | تصميم سيستم ERP وتطبيق ويب مخصص - Transyshub";
$page_desc = "اطلب تصميم وبرمجة سيستم ERP مخصص، سيستم حسابات ومخازن وكاشير، أو تطبيق ويب سحابي لنشاطك التجاري من شركة Transyshub واحصل على استشارة هندسية مجانية.";
require_once 'header.php';
?>

    <!-- Page Banner -->
    <section class="page-banner">
        <div class="container">
            <span class="section-eyebrow"><i class="fa-solid fa-paper-plane"></i> ابدأ مشروعك معنا</span>
            <h1 class="reveal-up">
                اطلب <span class="emerald-highlight">نظامك المخصص</span> الآن
            </h1>
            <p class="reveal-up delay-100">
                شاركنا نبذة عن نشاطك والمتطلبات التي تطمح إليها، وسيتواصل معك فريق Transyshub الهندسي بعرض فني وخطة تنفيذ واضحة.
            </p>
        </div>
    </section>

    <!-- Request Form Section -->
    <section style="padding: 16px 0 96px; position: relative; z-index: 2;">
        <div class="container">
            <div class="form-container glass reveal-scale" style="max-width: 820px; margin: 0 auto; padding: clamp(26px, 4vw, 44px); border-color: var(--border-emerald); box-shadow: var(--shadow);">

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
                            <label for="client_name"><i class="fa-solid fa-user" style="color: var(--primary); margin-left: 5px;"></i> اسم المسؤول *</label>
                            <input type="text" id="client_name" name="client_name" placeholder="أدخل اسمك الكريم" required>
                        </div>
                        <div class="form-group">
                            <label for="business_name"><i class="fa-solid fa-building" style="color: var(--primary); margin-left: 5px;"></i> اسم الشركة / النشاط التجاري *</label>
                            <input type="text" id="business_name" name="business_name" placeholder="مثال: مطبعة العلا، زين للعطور" required>
                        </div>
                        <div class="form-group">
                            <label for="phone"><i class="fa-solid fa-phone" style="color: var(--primary); margin-left: 5px;"></i> رقم الهاتف للاتصال *</label>
                            <input type="tel" id="phone" name="phone" placeholder="مثال: 011xxxxxxxx" required>
                        </div>
                        <div class="form-group">
                            <label for="whatsapp"><i class="fa-brands fa-whatsapp" style="color: var(--primary); margin-left: 5px;"></i> رقم الواتساب</label>
                            <input type="tel" id="whatsapp" name="whatsapp" placeholder="مثال: 012xxxxxxxx">
                        </div>
                        <div class="form-group full-width">
                            <label for="system_type"><i class="fa-solid fa-layer-group" style="color: var(--primary); margin-left: 5px;"></i> نوع النظام أو تطبيق الويب المطلوب *</label>
                            <select id="system_type" name="system_type" required style="cursor: pointer;">
                                <option value="" disabled selected>-- اختر الحل المطلوب --</option>
                                <option value="نظام ERP متكامل للشركات والمصانع">نظام ERP متكامل للشركات والمصانع</option>
                                <option value="تطبيق ويب مخصص (Web Application / SaaS)">تطبيق ويب مخصص (Web Application / SaaS)</option>
                                <option value="نظام إدارة خطوط إنتاج وتكاليف للمطابع">نظام إدارة خطوط إنتاج وتكاليف للمطابع</option>
                                <option value="متجر إلكتروني مربوط بالمخازن ونقاط البيع">متجر إلكتروني مربوط بالمخازن ونقاط البيع</option>
                                <option value="نظام إدارة حسابات ومخازن للفروع">نظام إدارة حسابات ومخازن للفروع</option>
                                <option value="أخرى / نظام مخصص">أخرى / استشارة برمجية مخصصة</option>
                            </select>
                        </div>
                        <div class="form-group full-width">
                            <label for="notes"><i class="fa-solid fa-file-lines" style="color: var(--primary); margin-left: 5px;"></i> تفاصيل إضافية أو متطلبات خاصة</label>
                            <textarea id="notes" name="notes" placeholder="اكتب هنا طبيعة عملك، عدد الفروع أو المستخدمين، وأهم المميزات المطلوبة..." rows="5"></textarea>
                        </div>
                    </div>

                    <?php if (!$is_logged_in): ?>
                        <div style="text-align: center; margin-bottom: 24px; background: var(--primary-glow); padding: 15px 18px; border-radius: 14px; border: 1px dashed var(--border-emerald); font-size: 13.5px; line-height: 1.7;">
                            يمكنك <a href="login.php" style="color: var(--primary); font-weight: 700; text-decoration: underline;">تسجيل الدخول أولاً</a> لحفظ طلبك ومتابعة مراحل تنفيذه عبر لوحة التحكم، أو الإرسال مباشرة الآن وسيتواصل معك فريقنا.
                        </div>
                    <?php endif; ?>

                    <button type="submit" class="cta-btn submit-btn" style="width: 100%; padding: 15px; font-size: 15.5px;">
                        إرسال الطلب الآن <i class="fa-solid fa-paper-plane"></i>
                    </button>
                </form>
            </div>
        </div>
    </section>

<style>
    .form-group select option {
        background: var(--bg-card);
        color: var(--text-main);
    }
</style>

<?php
require_once 'footer.php';
?>
