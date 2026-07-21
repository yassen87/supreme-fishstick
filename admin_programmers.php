<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Handle add programmer
if (isset($_POST['add_programmer'])) {
    $username = trim(filter_input(INPUT_POST, 'username', FILTER_SANITIZE_SPECIAL_CHARS));
    $email = trim(filter_input(INPUT_POST, 'email', FILTER_SANITIZE_SPECIAL_CHARS));
    $password = $_POST['password'] ?? '123456';
    $phone = filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_SPECIAL_CHARS);
    $can_auto_accept = isset($_POST['can_auto_accept']) ? 1 : 0;
    $can_browse_all = isset($_POST['can_browse_all']) ? 1 : 0;

    $check = $db->prepare("SELECT COUNT(*) FROM users WHERE username = :u");
    $check->execute([':u' => $username]);
    if ($check->fetchColumn() > 0) {
        $_SESSION['prog_msg'] = 'اسم المستخدم موجود بالفعل';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        if (!$email) $email = $username . '_prog@transsystem.local';
        // Ensure unique email
        $chk_email = $db->prepare("SELECT COUNT(*) FROM users WHERE email = :e");
        $chk_email->execute([':e' => $email]);
        if ($chk_email->fetchColumn() > 0) $email = $username . '_' . time() . '@transsystem.local';
        $stmt = $db->prepare("INSERT INTO users (username, email, password, phone, role) VALUES (:u, :e, :p, :ph, 'programmer')");
        $stmt->execute([':u' => $username, ':e' => $email, ':p' => $hash, ':ph' => $phone]);
        $new_id = $db->lastInsertId();
        $db->prepare("INSERT INTO programmer_permissions (user_id, can_auto_accept, can_browse_all) VALUES (:uid, :caa, :cba)")
            ->execute([':uid' => $new_id, ':caa' => $can_auto_accept, ':cba' => $can_browse_all]);
        // Also create user_permissions
        $db->prepare("INSERT INTO user_permissions (user_id, can_view_clients, can_add_clients, can_edit_clients, can_view_meetings, can_view_flows, can_edit_flows) 
                       VALUES (:uid, 1, 0, 0, 1, 1, 1)")->execute([':uid' => $new_id]);
        $_SESSION['prog_msg'] = 'تم إضافة المبرمج بنجاح';
    }
    header('Location: admin_programmers.php');
    exit;
}

// Handle update permissions
if (isset($_POST['update_prog_perm'])) {
    $uid = intval($_POST['user_id']);
    $can_auto_accept = isset($_POST['can_auto_accept']) ? 1 : 0;
    $can_browse_all = isset($_POST['can_browse_all']) ? 1 : 0;
    $perm = $db->prepare("SELECT COUNT(*) FROM programmer_permissions WHERE user_id = :uid");
    $perm->execute([':uid' => $uid]);
    if ($perm->fetchColumn() > 0) {
        $db->prepare("UPDATE programmer_permissions SET can_auto_accept=:caa, can_browse_all=:cba WHERE user_id=:uid")
            ->execute([':caa' => $can_auto_accept, ':cba' => $can_browse_all, ':uid' => $uid]);
    } else {
        $db->prepare("INSERT INTO programmer_permissions (user_id, can_auto_accept, can_browse_all) VALUES (:uid, :caa, :cba)")
            ->execute([':uid' => $uid, ':caa' => $can_auto_accept, ':cba' => $can_browse_all]);
    }
    $_SESSION['prog_msg'] = 'تم تحديث صلاحيات المبرمج';
    header('Location: admin_programmers.php');
    exit;
}

// Handle reset password
if (isset($_POST['reset_pass'])) {
    $uid = intval($_POST['user_id']);
    $new_pass = $_POST['new_password'] ?? '123456';
    $hash = password_hash($new_pass, PASSWORD_DEFAULT);
    $db->prepare("UPDATE users SET password = :p WHERE id = :id")->execute([':p' => $hash, ':id' => $uid]);
    $_SESSION['prog_msg'] = 'تم تغيير كلمة المرور';
    header('Location: admin_programmers.php');
    exit;
}

// Handle delete programmer
if (isset($_POST['delete_programmer'])) {
    $uid = intval($_POST['user_id']);
    $db->prepare("DELETE FROM programmer_permissions WHERE user_id = :id")->execute([':id' => $uid]);
    $db->prepare("DELETE FROM user_permissions WHERE user_id = :id")->execute([':id' => $uid]);
    $db->prepare("DELETE FROM users WHERE id = :id")->execute([':id' => $uid]);
    $_SESSION['prog_msg'] = 'تم حذف المبرمج';
    header('Location: admin_programmers.php');
    exit;
}

$programmers = $db->query("SELECT * FROM users WHERE role = 'programmer' ORDER BY id ASC")->fetchAll();

require_once 'header.php';
?>

<div class="container" style="margin-top: 120px; margin-bottom: 60px;">
    <div class="admin-title-section">
        <div>
            <h2 class="admin-page-title"><i class="fa-solid fa-code"></i> إدارة المبرمجين</h2>
            <p style="color: var(--text-muted);">إضافة مبرمجين، تحديد صلاحياتهم (قبول مشاريع مباشر أو بموافقة المدير)</p>
        </div>
        <div>
            <a href="admin.php" class="cta-btn btn-ghost"><i class="fa-solid fa-arrow-right"></i> العودة للإدارة</a>
        </div>
    </div>

    <?php if (isset($_SESSION['prog_msg'])): ?>
        <div class="alert alert-success" style="padding: 12px; font-size: 14px; margin-bottom: 20px;"><?php echo $_SESSION['prog_msg']; unset($_SESSION['prog_msg']); ?></div>
    <?php endif; ?>

    <!-- Add Programmer Form -->
    <div class="glass" style="padding: 25px; margin-bottom: 30px;">
        <h3 style="font-size: 18px; font-weight: 700; margin-bottom: 20px; color: var(--primary);"><i class="fa-solid fa-user-plus"></i> إضافة مبرمج جديد</h3>
        <form action="admin_programmers.php" method="POST">
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 12px; margin-bottom: 15px;">
                <div class="form-group">
                    <label>اسم المستخدم *</label>
                    <input type="text" name="username" required placeholder="programmer_name">
                </div>
                <div class="form-group">
                    <label>البريد الإلكتروني</label>
                    <input type="email" name="email" placeholder="prog@example.com">
                </div>
                <div class="form-group">
                    <label>رقم الهاتف</label>
                    <input type="text" name="phone" placeholder="011xxxxxxx">
                </div>
                <div class="form-group">
                    <label>كلمة المرور</label>
                    <input type="text" name="password" placeholder="123456" value="123456">
                </div>
            </div>
            <div style="display: flex; gap: 25px; align-items: center; margin-bottom: 15px;">
                <label style="font-size: 14px; display: flex; align-items: center; gap: 6px; cursor: pointer;">
                    <input type="checkbox" name="can_auto_accept"> <i class="fa-solid fa-bolt" style="color: var(--accent);"></i> صلاحية القبول المباشر (بدون موافقة المدير)
                </label>
                <label style="font-size: 14px; display: flex; align-items: center; gap: 6px; cursor: pointer;">
                    <input type="checkbox" name="can_browse_all"> <i class="fa-solid fa-eye" style="color: var(--primary);"></i> صلاحية مشاهدة جميع المشاريع
                </label>
            </div>
            <button type="submit" name="add_programmer" class="cta-btn">إضافة المبرمج</button>
        </form>
    </div>

    <!-- Programmers Table -->
    <div class="table-responsive glass" style="border: none;">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>اسم المستخدم</th>
                    <th>البريد / الهاتف</th>
                    <th>القبول المباشر</th>
                    <th>مشاهدة الكل</th>
                    <th>المشاريع المسندة</th>
                    <th>المشاريع المنجزة</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($programmers as $i => $p):
                    $pp = $db->prepare("SELECT * FROM programmer_permissions WHERE user_id = :uid");
                    $pp->execute([':uid' => $p['id']]);
                    $pp_data = $pp->fetch();

                    $assigned = $db->prepare("SELECT COUNT(*) FROM projects WHERE assigned_to = :uid");
                    $assigned->execute([':uid' => $p['id']]);
                    $total_proj = $assigned->fetchColumn();

                    $done = $db->prepare("SELECT COUNT(*) FROM projects WHERE assigned_to = :uid AND status = 'completed'");
                    $done->execute([':uid' => $p['id']]);
                    $done_proj = $done->fetchColumn();
                ?>
                    <tr>
                        <td><?php echo $i + 1; ?></td>
                        <td><strong><?php echo htmlspecialchars($p['username']); ?></strong></td>
                        <td style="font-size: 12px;">
                            <?php echo htmlspecialchars($p['email'] ?: '-'); ?><br>
                            <?php echo htmlspecialchars($p['phone'] ?: ''); ?>
                        </td>
                        <td>
                            <?php if ($pp_data && $pp_data['can_auto_accept']): ?>
                                <span style="color: var(--success);"><i class="fa-solid fa-check-circle"></i> نعم</span>
                            <?php else: ?>
                                <span style="color: var(--text-muted);"><i class="fa-solid fa-xmark"></i> لا</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($pp_data && $pp_data['can_browse_all']): ?>
                                <span style="color: var(--primary);"><i class="fa-solid fa-check-circle"></i> نعم</span>
                            <?php else: ?>
                                <span style="color: var(--text-muted);"><i class="fa-solid fa-xmark"></i> لا</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: center;"><?php echo $total_proj; ?></td>
                        <td style="text-align: center; color: var(--success);"><?php echo $done_proj; ?></td>
                        <td>
                            <div style="display: flex; gap: 8px;">
                                <button onclick="openProgPerm(<?php echo $p['id']; ?>)" class="action-btn" style="border:none; background:none; cursor:pointer;" title="الصلاحيات"><i class="fa-solid fa-sliders"></i></button>
                                <button onclick="openProgReset(<?php echo $p['id']; ?>)" class="action-btn" style="border:none; background:none; cursor:pointer;" title="تغيير كلمة المرور"><i class="fa-solid fa-key"></i></button>
                                <form action="admin_programmers.php" method="POST" style="display:inline;" onsubmit="return confirm('حذف المبرمج؟');">
                                    <input type="hidden" name="user_id" value="<?php echo $p['id']; ?>">
                                    <button type="submit" name="delete_programmer" class="action-btn btn-danger" style="border:none; background:none; cursor:pointer;" title="حذف"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <!-- Inline permissions row -->
                    <tr id="prog-perm-<?php echo $p['id']; ?>" style="display:none;">
                        <td colspan="8" style="padding: 0;">
                            <form action="admin_programmers.php" method="POST" style="padding: 20px; background: rgba(255,255,255,0.02);">
                                <input type="hidden" name="user_id" value="<?php echo $p['id']; ?>">
                                <div style="display: flex; gap: 25px; align-items: center;">
                                    <label style="font-size: 14px; display: flex; align-items: center; gap: 6px; cursor: pointer;">
                                        <input type="checkbox" name="can_auto_accept" <?php echo ($pp_data['can_auto_accept'] ?? 0) ? 'checked' : ''; ?>> 
                                        <i class="fa-solid fa-bolt" style="color: var(--accent);"></i> قبول مباشر
                                    </label>
                                    <label style="font-size: 14px; display: flex; align-items: center; gap: 6px; cursor: pointer;">
                                        <input type="checkbox" name="can_browse_all" <?php echo ($pp_data['can_browse_all'] ?? 0) ? 'checked' : ''; ?>> 
                                        <i class="fa-solid fa-eye" style="color: var(--primary);"></i> مشاهدة الكل
                                    </label>
                                    <button type="submit" name="update_prog_perm" class="cta-btn" style="padding: 8px 16px; font-size: 13px;">حفظ الصلاحيات</button>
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
<div id="progResetModal" class="modal">
    <div class="modal-content glass" style="max-width: 400px;">
        <button class="close-modal" onclick="document.getElementById('progResetModal').style.display='none'">&times;</button>
        <h3 style="font-size: 18px; font-weight: 700; margin-bottom: 20px;"><i class="fa-solid fa-key"></i> تغيير كلمة المرور</h3>
        <form action="admin_programmers.php" method="POST">
            <input type="hidden" name="user_id" id="prog_reset_id">
            <div class="form-group" style="margin-bottom: 15px;">
                <label>كلمة المرور الجديدة</label>
                <input type="text" name="new_password" id="prog_reset_pass" value="123456" required>
            </div>
            <button type="submit" name="reset_pass" class="cta-btn submit-btn" style="margin-top: 0;">تغيير</button>
        </form>
    </div>
</div>

<script>
    function openProgPerm(id) {
        const row = document.getElementById('prog-perm-' + id);
        if (row) row.style.display = row.style.display === 'none' ? 'table-row' : 'none';
    }
    function openProgReset(id) {
        document.getElementById('prog_reset_id').value = id;
        document.getElementById('prog_reset_pass').value = '123456';
        document.getElementById('progResetModal').style.display = 'flex';
    }
</script>

<?php require_once 'footer.php'; ?>
