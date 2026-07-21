<?php
require_once 'header.php';
?>

    <!-- Page Banner -->
    <section class="page-banner" style="background: linear-gradient(180deg, rgba(0, 240, 255, 0.04) 0%, rgba(8, 12, 20, 0) 100%);">
        <div class="container" style="text-align: center;">
            <h1 class="reveal-up" style="font-size: 42px; font-weight: 800; margin-bottom: 15px; line-height: 1.3;">اطلب <span>نظامك الآن</span></h1>
            <p class="reveal-up delay-100" style="color: var(--text-muted); font-size: 18px; max-width: 600px; margin: 0 auto;">هل ترغب في أتمتة أعمالك وزيادة أرباحك؟ املأ النموذج بالأسفل، وسنقوم بدراسة متطلباتك والتواصل معك لعرض الحلول المناسبة.</p>
        </div>
    </section>

    <!-- Request Form Section -->
    <section style="padding: 50px 0 100px 0;">
        <div class="container">
            <div class="form-container glass reveal-scale" style="max-width: 800px; margin: 0 auto; padding: 40px;">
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
                            <label for="client_name"><i class="fa-solid fa-user"></i> اسم العميل أو المسؤول *</label>
                            <input type="text" id="client_name" name="client_name" placeholder="أدخل اسمك الكريم" required>
                        </div>
                        <div class="form-group">
                            <label for="business_name"><i class="fa-solid fa-building"></i> اسم الشركة / النشاط التجاري *</label>
                            <input type="text" id="business_name" name="business_name" placeholder="مثال: مطبعة العلا، عطور الشرق" required>
                        </div>
                        <div class="form-group">
                            <label for="phone"><i class="fa-solid fa-phone"></i> رقم الهاتف للاتصال *</label>
                            <input type="tel" id="phone" name="phone" placeholder="مثال: 011xxxxxxxx" required>
                        </div>
                        <div class="form-group">
                            <label for="whatsapp"><i class="fa-brands fa-whatsapp"></i> رقم الواتساب</label>
                            <input type="tel" id="whatsapp" name="whatsapp" placeholder="مثال: 012xxxxxxxx">
                        </div>
                        <div class="form-group full-width">
                            <label for="system_type"><i class="fa-solid fa-computer"></i> نوع النظام أو الموقع المطلوب *</label>
                            <select id="system_type" name="system_type" required>
                                <option value="" disabled selected>-- اختر النوع --</option>
                                <option value="نظام ERP متكامل للشركات">نظام ERP متكامل للشركات</option>
                                <option value="نظام إدارة حسابات ومخازن للمحلات">نظام إدارة حسابات ومخازن للمحلات</option>
                                <option value="نظام إدارة خطوط إنتاج وتكاليف للمطابع">نظام إدارة خطوط إنتاج وتكاليف للمطابع</option>
                                <option value="متجر أو موقع إلكتروني متكامل">متجر أو موقع إلكتروني متكامل</option>
                                <option value="أخرى">أخرى / نظام مخصص</option>
                            </select>
                        </div>
                        <div class="form-group full-width">
                            <label for="notes"><i class="fa-solid fa-file-lines"></i> تفاصيل إضافية أو متطلبات خاصة</label>
                            <textarea id="notes" name="notes" placeholder="اكتب هنا تفاصيل عملك، والخصائص الرئيسية التي تحتاجها في النظام..."></textarea>
                        </div>
                    </div>
                    
                    <?php if (!$is_logged_in): ?>
                        <div style="text-align: center; margin-bottom: 20px; background: rgba(0,240,255,0.05); padding: 12px; border-radius: 8px; border: 1px dashed var(--primary); font-size: 13px;">
                            💡 <a href="login.php" style="color: var(--primary); font-weight: 600;">سجل دخولك أولاً</a> لحفظ طلبك في لوحة تحكمك ومتابعته مباشرة، أو أرسل كزائر وسيتصل بك أحد ممثلينا.
                        </div>
                    <?php endif; ?>
                    
                    <button type="submit" class="cta-btn submit-btn" style="width: 100%;">إرسال الطلب الآن <i class="fa-solid fa-paper-plane" style="margin-right: 5px;"></i></button>
                </form>
            </div>
        </div>
    </section>

<?php
require_once 'footer.php';
?>
