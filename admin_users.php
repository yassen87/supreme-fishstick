<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Handle add user
if (isset($_POST['add_user'])) {
    $username = trim(filter_input(INPUT_POST, 'username', FILTER_SANITIZE_SPECIAL_CHARS));
    $email = trim(filter_input(INPUT_POST, 'email', FILTER_SANITIZE_SPECIAL_CHARS));
    $password = $_POST['password'] ?? '123456';
    $role = 'moderator';
    $phone = filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_SPECIAL_CHARS);

    $check = $db->prepare("SELECT COUNT(*) FROM users WHERE username = :u");
    $check->execute([':u' => $username]);
    if ($check->fetchColumn() > 0) {
        $_SESSION['users_msg'] = 'اسم المستخدم موجود بالفعل';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        if (!$email) $email = $username . '_mod@transsystem.local';
        $chk_email = $db->prepare("SELECT COUNT(*) FROM users WHERE email = :e");
        $chk_email->execute([':e' => $email]);
        if ($chk_email->fetchColumn() > 0) $email = $username . '_' . time() . '@transsystem.local';
        $stmt = $db->prepare("INSERT INTO users (username, email, password, phone, role) VALUES (:u, :e, :p, :ph, :r)");
        $stmt->execute([':u' => $username, ':e' => $email, ':p' => $hash, ':ph' => $phone, ':r' => $role]);
        $new_id = $db->lastInsertId();
        // Create default permissions
        $db->exec("INSERT INTO user_permissions (user_id) VALUES ($new_id)");
        $_SESSION['users_msg'] = 'تم إضافة المستخدم بنجاح';
    }
    header('Location: admin_users.php');
    exit;
}

// Handle update permissions
if (isset($_POST['update_perms'])) {
    $uid = intval($_POST['user_id']);
    $fields = ['can_view_clients','can_add_clients','can_edit_clients','can_delete_clients','can_view_meetings','can_add_meetings','can_view_flows','can_edit_flows','can_view_reports'];
    $sets = [];
    foreach ($fields as $f) {
        $val = isset($_POST[$f]) ? 1 : 0;
        $sets[] = "$f = $val";
    }
    $db->exec("UPDATE user_permissions SET " . implode(', ', $sets) . " WHERE user_id = $uid");
    $_SESSION['users_msg'] = 'تم تحديث الصلاحيات';
    header('Location: admin_users.php');
    exit;
}

// Handle reset password
if (isset($_POST['reset_pass'])) {
    $uid = intval($_POST['user_id']);
    $new_pass = $_POST['new_password'] ?? '123456';
    $hash = password_hash($new_pass, PASSWORD_DEFAULT);
    $db->prepare("UPDATE users SET password = :p WHERE id = :id")->execute([':p' => $hash, ':id' => $uid]);
    $_SESSION['users_msg'] = 'تم تغيير كلمة المرور';
    header('Location: admin_users.php');
    exit;
}

// Handle delete user
if (isset($_POST['delete_user'])) {
    $uid = intval($_POST['user_id']);
    if ($uid > 2) { // Prevent deleting admin and default client
        $db->prepare("DELETE FROM user_permissions WHERE user_id = :id")->execute([':id' => $uid]);
        $db->prepare("DELETE FROM users WHERE id = :id")->execute([':id' => $uid]);
        $_SESSION['users_msg'] = 'تم حذف المستخدم';
    } else {
        $_SESSION['users_msg'] = 'لا يمكن حذف هذا المستخدم';
    }
    header('Location: admin_users.php');
    exit;
}

$users = $db->query("SELECT * FROM users ORDER BY role ASC, id ASC")->fetchAll();

require_once 'header.php';
?>

<div class="container" style="margin-top: 120px; margin-bottom: 60px;">
    <div class="admin-title-section">
        <div>
            <h2 class="admin-page-title"><i class="fa-solid fa-user-shield"></i> إدارة المستخدمين والصلاحيات</h2>
            <p style="color: var(--text-muted);">إنشاء مستخدمين جدد (مودريتورز) وتحديد صلاحياتهم في النظام</p>
        </div>
        <div>
            <a href="admin.php" class="cta-btn btn-ghost"><i class="fa-solid fa-arrow-right"></i> العودة للإدارة</a>
        </div>
    </div>

    <?php if (isset($_SESSION['users_msg'])): ?>
        <div class="alert alert-success" style="padding: 12px; font-size: 14px; margin-bottom: 20px;"><?php echo $_SESSION['users_msg']; unset($_SESSION['users_msg']); ?></div>
    <?php endif; ?>

    <!-- Add User Form -->
    <div class="glass" style="padding: 25px; margin-bottom: 30px;">
        <h3 style="font-size: 18px; font-weight: 700; margin-bottom: 20px; color: var(--primary);"><i class="fa-solid fa-user-plus"></i> إنشاء مستخدم جديد (مودريتور)</h3>
        <form action="admin_users.php" method="POST" style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 15px;">
            <div class="form-group">
                <label>اسم المستخدم *</label>
                <input type="text" name="username" required placeholder="moderator_name">
            </div>
            <div class="form-group">
                <label>البريد الإلكتروني</label>
                <input type="email" name="email" placeholder="mod@example.com">
            </div>
            <div class="form-group">
                <label>رقم الهاتف</label>
                <input type="text" name="phone" placeholder="011xxxxxxx">
            </div>
            <div class="form-group">
                <label>كلمة المرور (افتراضي: 123456)</label>
                <input type="text" name="password" placeholder="123456">
            </div>
            <div style="grid-column: span 4;">
                <button type="submit" name="add_user" class="cta-btn" style="padding: 10px 25px;">إنشاء المستخدم</button>
            </div>
        </form>
    </div>

    <!-- Users Table with Permissions -->
    <div class="table-responsive glass" style="border: none;">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>اسم المستخدم</th>
                    <th>الدور</th>
                    <th>البريد</th>
                    <th>الهاتف</th>
                    <th>الصلاحيات</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $i => $u):
                    $perm = $db->prepare("SELECT * FROM user_permissions WHERE user_id = :uid");
                    $perm->execute([':uid' => $u['id']]);
                    $pdata = $perm->fetch();
                ?>
                    <tr>
                        <td><?php echo $i + 1; ?></td>
                        <td><strong><?php echo htmlspecialchars($u['username']); ?></strong></td>
                        <td>
                            <span class="badge <?php echo $u['role'] === 'admin' ? 'badge-inprogress' : 'badge-pending'; ?>">
                                <?php echo $u['role'] === 'admin' ? 'مدير عام' : 'مودريتور'; ?>
                            </span>
                        </td>
                        <td style="font-size: 13px;"><?php echo htmlspecialchars($u['email'] ?: '-'); ?></td>
                        <td style="font-size: 13px;"><?php echo htmlspecialchars($u['phone'] ?: '-'); ?></td>
                        <td>
                            <?php if ($u['role'] === 'admin'): ?>
                                <span style="color: var(--accent); font-size: 12px;">جميع الصلاحيات</span>
                            <?php elseif ($pdata): ?>
                                <button onclick="openPermModal(<?php echo $u['id']; ?>, '<?php echo htmlspecialchars($u['username']); ?>', <?php echo htmlspecialchars(json_encode($pdata)); ?>)" class="action-btn" style="border:none; background:none; cursor:pointer;">
                                    <i class="fa-solid fa-sliders"></i> إدارة الصلاحيات
                                </button>
                            <?php else: ?>
                                <span style="color: var(--text-muted); font-size: 12px;">لا توجد صلاحيات</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display: flex; gap: 8px;">
                                <button onclick="openResetPass(<?php echo $u['id']; ?>)" class="action-btn" style="border:none; background:none; cursor:pointer;" title="تغيير كلمة المرور"><i class="fa-solid fa-key"></i></button>
                                <?php if ($u['id'] > 2): ?>
                                    <form action="admin_users.php" method="POST" style="display:inline;" onsubmit="return confirm('حذف المستخدم <?php echo htmlspecialchars($u['username']); ?>؟');">
                                        <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                        <button type="submit" name="delete_user" class="action-btn btn-danger" style="border:none; background:none; cursor:pointer;" title="حذف"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <!-- Permissions inline form (hidden) -->
                    <tr id="perm-row-<?php echo $u['id']; ?>" style="display:none;">
                        <td colspan="7" style="padding: 0;">
                            <form action="admin_users.php" method="POST" style="padding: 20px; background: rgba(255,255,255,0.02);">
                                <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                <div style="display: flex; flex-wrap: wrap; gap: 15px; align-items: center;">
                                    <label style="font-size: 13px; display: flex; align-items: center; gap: 5px;"><input type="checkbox" name="can_view_clients" <?php echo ($pdata['can_view_clients'] ?? 1) ? 'checked' : ''; ?>> عرض العملاء</label>
                                    <label style="font-size: 13px; display: flex; align-items: center; gap: 5px;"><input type="checkbox" name="can_add_clients" <?php echo ($pdata['can_add_clients'] ?? 1) ? 'checked' : ''; ?>> إضافة عملاء</label>
                                    <label style="font-size: 13px; display: flex; align-items: center; gap: 5px;"><input type="checkbox" name="can_edit_clients" <?php echo ($pdata['can_edit_clients'] ?? 1) ? 'checked' : ''; ?>> تعديل عملاء</label>
                                    <label style="font-size: 13px; display: flex; align-items: center; gap: 5px;"><input type="checkbox" name="can_delete_clients" <?php echo ($pdata['can_delete_clients'] ?? 0) ? 'checked' : ''; ?>> حذف عملاء</label>
                                    <label style="font-size: 13px; display: flex; align-items: center; gap: 5px;"><input type="checkbox" name="can_view_meetings" <?php echo ($pdata['can_view_meetings'] ?? 1) ? 'checked' : ''; ?>> عرض الاجتماعات</label>
                                    <label style="font-size: 13px; display: flex; align-items: center; gap: 5px;"><input type="checkbox" name="can_add_meetings" <?php echo ($pdata['can_add_meetings'] ?? 1) ? 'checked' : ''; ?>> إضافة اجتماعات</label>
                                    <label style="font-size: 13px; display: flex; align-items: center; gap: 5px;"><input type="checkbox" name="can_view_flows" <?php echo ($pdata['can_view_flows'] ?? 1) ? 'checked' : ''; ?>> عرض التدفقات</label>
                                    <label style="font-size: 13px; display: flex; align-items: center; gap: 5px;"><input type="checkbox" name="can_edit_flows" <?php echo ($pdata['can_edit_flows'] ?? 1) ? 'checked' : ''; ?>> تعديل التدفقات</label>
                                    <label style="font-size: 13px; display: flex; align-items: center; gap: 5px;"><input type="checkbox" name="can_view_reports" <?php echo ($pdata['can_view_reports'] ?? 1) ? 'checked' : ''; ?>> التقارير</label>
                                    <button type="submit" name="update_perms" class="cta-btn" style="padding: 8px 16px; font-size: 13px;">حفظ</button>
                                </div>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Reset Password Modal -->
<div id="resetPassModal" class="modal">
    <div class="modal-content glass" style="max-width: 400px;">
        <button class="close-modal" onclick="document.getElementById('resetPassModal').style.display='none'">&times;</button>
        <h3 style="font-size: 18px; font-weight: 700; margin-bottom: 20px; color: var(--accent);"><i class="fa-solid fa-key"></i> تغيير كلمة المرور</h3>
        <form action="admin_users.php" method="POST">
            <input type="hidden" name="user_id" id="reset_user_id">
            <div class="form-group" style="margin-bottom: 15px;">
                <label>كلمة المرور الجديدة</label>
                <input type="text" name="new_password" id="reset_password" value="123456" required>
            </div>
            <button type="submit" name="reset_pass" class="cta-btn submit-btn" style="margin-top: 0;">تغيير كلمة المرور</button>
        </form>
    </div>
</div>

<script>
    function openPermModal(userId, username, permData) {
        const row = document.getElementById('perm-row-' + userId);
        if (row) {
            const display = row.style.display;
            row.style.display = display === 'none' ? 'table-row' : 'none';
        }
    }

    function openResetPass(userId) {
        document.getElementById('reset_user_id').value = userId;
        document.getElementById('reset_password').value = '123456';
        document.getElementById('resetPassModal').style.display = 'flex';
    }
</script>

<?php require_once 'footer.php'; ?>
