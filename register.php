<?php
session_start();
require_once 'db.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['user_role'] === 'admin') {
        header('Location: admin.php');
    } else {
        header('Location: dashboard.php');
    }
    exit;
}

$error = '';
$success = '';
$google_client_id = config('google_oauth.client_id', '');
$google_enabled = config('google_oauth.enabled', true) && $google_client_id;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim(filter_input(INPUT_POST, 'username', FILTER_SANITIZE_SPECIAL_CHARS));
    $email = trim(filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL));
    $phone = trim(filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_SPECIAL_CHARS));
    $whatsapp = trim(filter_input(INPUT_POST, 'whatsapp', FILTER_SANITIZE_SPECIAL_CHARS));
    $password = $_POST['password'] ?? '';
    
    if (!$username || !$email || !$phone || !$password) {
        $error = 'الرجاء إدخال الحقول المطلوبة بشكل صحيح.';
    } else {
        try {
            // Check if username or email exists
            $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE username = :u OR email = :e");
            $stmt->execute([':u' => $username, ':e' => $email]);
            if ($stmt->fetchColumn() > 0) {
                $error = 'اسم المستخدم أو البريد الإلكتروني مسجل بالفعل.';
            } else {
                // Insert new user
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("INSERT INTO users (username, email, password, phone, whatsapp, role) 
                                      VALUES (:u, :e, :p, :ph, :w, 'client')");
                $stmt->execute([
                    ':u' => $username,
                    ':e' => $email,
                    ':p' => $hash,
                    ':ph' => $phone,
                    ':w' => $whatsapp ?: $phone
                ]);

                // Automatically log them in
                $user_id = $db->lastInsertId();
                $_SESSION['user_id'] = $user_id;
                $_SESSION['username'] = $username;
                $_SESSION['user_role'] = 'client';

                header('Location: dashboard.php');
                exit;
            }
        } catch (PDOException $e) {
            $error = 'حدث خطأ أثناء إنشاء الحساب: ' . $e->getMessage();
        }
    }
}

require_once 'header.php';
?>

<div class="container" style="margin-top: 120px; margin-bottom: 60px;">
    <div class="login-box glass" style="max-width: 500px;">
        <i class="fa-solid fa-user-plus" style="font-size: 40px; color: var(--primary); margin-bottom: 20px;"></i>
        <h2>إنشاء حساب جديد</h2>
        <p style="color: var(--text-muted); font-size: 14px; margin-bottom: 25px;">قم بإنشاء حساب لمتابعة طلبات أنظمتك ومواقعك مباشرة</p>
        
        <?php if ($error): ?>
            <div class="alert alert-error" style="font-size: 13px; padding: 10px; margin-bottom: 15px;"><?php echo $error; ?></div>
        <?php endif; ?>

        <form action="register.php" method="POST" style="text-align: right;">
            <div class="form-group" style="margin-bottom: 15px;">
                <label for="username"><i class="fa-solid fa-user"></i> اسم المستخدم *</label>
                <input type="text" id="username" name="username" placeholder="اسم المستخدم بالإنجليزية" required>
            </div>
            
            <div class="form-group" style="margin-bottom: 15px;">
                <label for="email"><i class="fa-solid fa-envelope"></i> البريد الإلكتروني *</label>
                <input type="email" id="email" name="email" placeholder="example@mail.com" required>
            </div>

            <div class="form-group" style="margin-bottom: 15px;">
                <label for="phone"><i class="fa-solid fa-phone"></i> رقم الهاتف *</label>
                <input type="tel" id="phone" name="phone" placeholder="مثال: 011xxxxxxxx" required>
            </div>

            <div class="form-group" style="margin-bottom: 15px;">
                <label for="whatsapp"><i class="fa-brands fa-whatsapp"></i> رقم الواتساب</label>
                <input type="tel" id="whatsapp" name="whatsapp" placeholder="مثال: 012xxxxxxxx">
            </div>

            <div class="form-group" style="margin-bottom: 25px;">
                <label for="password"><i class="fa-solid fa-key"></i> كلمة المرور *</label>
                <input type="password" id="password" name="password" placeholder="أدخل كلمة المرور" required>
            </div>

            <button type="submit" class="cta-btn submit-btn" style="margin-top: 0;">إنشاء الحساب ودخول</button>
        </form>

        <?php if ($google_enabled): ?>
        <div class="google-divider"><span>أو</span></div>
        <div id="googleSignInBtn" class="google-btn-wrapper"></div>
        <?php endif; ?>

        <p style="font-size: 13px; margin-top: 20px; color: var(--text-muted);">
            لديك حساب بالفعل؟ <a href="login.php" style="color: var(--primary); text-decoration: none;">تسجيل الدخول من هنا</a>
        </p>
    </div>
</div>

<?php if ($google_enabled): ?>
<script>
function handleGoogleCredential(response) {
    if (!response.credential) return;
    var form = new FormData();
    form.append('credential', response.credential);
    fetch('auth/google_login.php', { method: 'POST', body: form })
    .then(function(res) { return res.json(); })
    .then(function(data) {
        if (data.success && data.redirect) {
            window.location.href = data.redirect;
        } else {
            alert(data.error || 'حدث خطأ في التسجيل عبر Google');
        }
    })
    .catch(function() { alert('حدث خطأ في الاتصال بالخادم'); });
}
function initGoogleSignIn() {
    google.accounts.id.initialize({
        client_id: '<?php echo htmlspecialchars($google_client_id, ENT_QUOTES, 'UTF-8'); ?>',
        callback: handleGoogleCredential,
        cancel_on_tap_outside: false,
    });
    google.accounts.id.renderButton(
        document.getElementById('googleSignInBtn'),
        { theme: 'outline', size: 'large', text: 'signup_with', shape: 'pill', width: 280 }
    );
}
</script>
<script src="https://accounts.google.com/gsi/client" onload="initGoogleSignIn()" async defer></script>
<?php endif; ?>

<?php require_once 'footer.php'; ?>
