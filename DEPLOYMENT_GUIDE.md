# 📋 دليل نشر TransSystem على Hostinger

## 1. الملفات المطلوبة للرفع

### المجلدات والملفات الأساسية:
```
public_html/
├── index.php                 # الصفحة الرئيسية
├── services.php              # الخدمات
├── clients.php               # شركاء النجاح
├── request.php               # اطلب نظامك
├── login.php                 # تسجيل الدخول
├── register.php              # إنشاء حساب
├── logout.php                # تسجيل الخروج
├── dashboard.php             # لوحة تحكم العميل
├── admin.php                 # لوحة الإدارة
├── admin_crm.php             # CRM العملاء
├── admin_users.php           # المستخدمين والصلاحيات
├── admin_moderators.php      # تقارير المودريتورز
├── admin_programmers.php     # إدارة المبرمجين
├── admin_device_requests.php # طلبات الأجهزة
├── admin_programmer_tracking.php # متابعة المبرمجين
├── admin_offers.php          # إدارة العروض
├── offers.php                # صفحة العروض للمستخدمين
├── programmer_dashboard.php  # لوحة المبرمج
├── programmer_website_requests.php # طلبات المواقع
├── config.php                # ⚠️ مهم: إعدادات قاعدة البيانات
├── db.php                    # اتصال قاعدة البيانات
├── header.php                # الهيدر المشترك
├── footer.php                # الفوتر المشترك
├── styles.css                # جميع التنسيقات
├── .htaccess                 # إعدادات السيرفر
├── assets/                   # الصور والشعار
│   └── Gemini_Generated_Image_wes25qwes25qwes2.png
├── uploads/                  # مجلدات الرفع (يجب أن تكون قابلة للكتابة)
│   ├── projects/
│   ├── meetings/
│   └── offers/
└── database.db               # SQLite fallback (اختياري)
```

## 2. إعداد قاعدة البيانات على Hostinger

### أ. إنشاء قاعدة بيانات MySQL:
1. ادخل لوحة تحكم Hostinger (hPanel)
2. اذهب إلى **Databases** → **MySQL Databases**
3. أنشئ قاعدة بيانات جديدة:
   - Database Name: `u868008675_emply`
   - Username: `u868008675_emply_1`
   - Password: `qrz#Ki?0` (أو كلمة مرور قوية جديدة)

### ب. استيراد الجداول:
الجداول ستُنشأ **تلقائياً** عند أول زيارة للموقع لأن `db.php` يحتوي على `CREATE TABLE IF NOT EXISTS`.

## 3. تعديل config.php للإنتاج

```php
// config.php - عدل هذه القيم:
return [
    'database' => [
        'driver' => 'mysql',
        'host' => 'localhost',           // غالباً localhost على Hostinger
        'name' => 'u868008675_emply',    // اسم قاعدة البيانات
        'username' => 'u868008675_emply_1', // مستخدم قاعدة البيانات
        'password' => 'كلمة_المرور_الجديدة', // غير كلمة المرور هنا!
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'url' => 'https://yourdomain.com', // ضع دومينك هنا
        'debug' => false,                  // مهم: false في الإنتاج
    ],
    'session' => [
        'cookie_secure' => true,           // true لأن الموقع على HTTPS
    ],
];
```

## 4. صلاحيات المجلدات (مهم جداً)

اجعل هذه المجلدات قابلة للكتابة (755 أو 775):
```bash
chmod 755 uploads/
chmod 755 uploads/projects/
chmod 755 uploads/meetings/
chmod 755 uploads/offers/
chmod 755 assets/
```

## 5. رفع الملفات

### عبر File Manager في hPanel:
1. ادخل **File Manager**
2. اذهب إلى `public_html`
3. ارفع جميع الملفات والمجلدات
4. تأكد من رفع `.htaccess` (ملف مخفي)

### أو عبر FTP:
```
Host: ftp.yourdomain.com
Username: your_ftp_username
Password: your_ftp_password
Port: 21
Remote Directory: /public_html
```

## 6. اختبار الموقع

1. افتح `https://yourdomain.com` - يجب أن تظهر الصفحة الرئيسية
2. جرب تسجيل الدخول: `admin` / `admin123`
3. ادخل `/admin.php` - يجب أن تفتح لوحة الإدارة
4. جرب إضافة عرض من `/admin_offers.php`
5. تحقق من ظهور العرض في `/offers.php`

## 7. حسابات افتراضية (بعد أول تشغيل)

| الدور | اسم المستخدم | كلمة المرور |
|-------|--------------|-------------|
| Admin | admin | admin123 |
| Client | client | client123 |

⚠️ **غير كلمات المرور فوراً بعد أول دخول!**

## 8. إعداد SSL (مجاني على Hostinger)

1. في hPanel اذهب إلى **SSL**
2. فعّل **Free SSL Certificate** (Let's Encrypt)
3. انتظر 10-15 دقيقة للتفعيل
4. الموقع سيعمل تلقائياً على HTTPS بفضل `.htaccess`

## 9. إعداد البريد الإلكتروني (اختياري)

في `config.php` عدل قسم `mail`:
```php
'mail' => [
    'driver' => 'smtp',
    'host' => 'smtp.hostinger.com',
    'port' => 465,
    'encryption' => 'ssl',
    'username' => 'noreply@yourdomain.com',
    'password' => 'email_password',
    'from_address' => 'noreply@yourdomain.com',
    'from_name' => 'TransSystem',
],
```

## 10. النسخ الاحتياطي

### قاعدة البيانات:
- في hPanel: **Databases** → **phpMyAdmin** → **Export**

### الملفات:
- احتفظ بنسخة من مجلد `public_html` كاملاً

## 10. استكشاف الأخطاء

| المشكلة | الحل |
|-----------|------|
| خطأ 500 | تحقق من `error_log` في File Manager، غالباً مشكلة في `config.php` |
| قاعدة البيانات لا تتصل | تأكد من host/username/password في `config.php` |
| الصور لا تظهر | تحقق من صلاحيات مجلد `uploads/` و `assets/` |
| العروض لا تظهر | تأكد من أن العرض `status = 'published'` و `priority >= 3` |
| الصفحة بيضاء | فعّل `debug = true` مؤقتاً في `config.php` لرؤية الخطأ |

## 11. تحديثات مستقبلية

للتحديثات، ارفع فقط الملفات المعدلة (`.php`, `.css`, `.htaccess`) ولا ترفع `config.php` إلا إذا تغيرت إعدادات قاعدة البيانات.

---

**ملاحظة:** هذا النظام مصمم للعمل على PHP 8.0+ و MySQL 5.7+/MariaDB 10.3+ المتوفرة على Hostinger.