<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['admin', 'moderator'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$perm = $db->prepare("SELECT * FROM user_permissions WHERE user_id = :uid");
$perm->execute([':uid' => $user_id]);
$perm_data = $perm->fetch();

// Handle add client
if (isset($_POST['add_client'])) {
    if ($_SESSION['user_role'] !== 'admin') {
        $_SESSION['crm_msg'] = 'خطأ: غير مسموح للمشرفين بإضافة عملاء';
        header('Location: admin_crm.php');
        exit;
    }
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_SPECIAL_CHARS);
    $phone = filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_SPECIAL_CHARS);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_SPECIAL_CHARS);
    $company = filter_input(INPUT_POST, 'company', FILTER_SANITIZE_SPECIAL_CHARS);
    $source = filter_input(INPUT_POST, 'source', FILTER_SANITIZE_SPECIAL_CHARS);
    $notes = filter_input(INPUT_POST, 'notes', FILTER_SANITIZE_SPECIAL_CHARS);
    if ($name) {
        $stmt = $db->prepare("INSERT INTO crm_clients (name, phone, email, company, source, notes, created_by) VALUES (:n, :p, :e, :c, :s, :notes, :uid)");
        $stmt->execute([':n' => $name, ':p' => $phone, ':e' => $email, ':c' => $company, ':s' => $source, ':notes' => $notes, ':uid' => $user_id]);
        $_SESSION['crm_msg'] = 'تم إضافة العميل بنجاح';
    }
    header('Location: admin_crm.php');
    exit;
}

// Handle edit client
if (isset($_POST['edit_client'])) {
    if ($_SESSION['user_role'] !== 'admin') {
        $_SESSION['crm_msg'] = 'خطأ: غير مسموح للمشرفين بتعديل العملاء';
        header('Location: admin_crm.php');
        exit;
    }
    $cid = intval($_POST['client_id']);
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_SPECIAL_CHARS);
    $phone = filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_SPECIAL_CHARS);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_SPECIAL_CHARS);
    $company = filter_input(INPUT_POST, 'company', FILTER_SANITIZE_SPECIAL_CHARS);
    $source = filter_input(INPUT_POST, 'source', FILTER_SANITIZE_SPECIAL_CHARS);
    $status = filter_input(INPUT_POST, 'status', FILTER_SANITIZE_SPECIAL_CHARS);
    $notes = filter_input(INPUT_POST, 'notes', FILTER_SANITIZE_SPECIAL_CHARS);
    if ($cid && $name) {
        $stmt = $db->prepare("UPDATE crm_clients SET name=:n, phone=:p, email=:e, company=:c, source=:s, status=:st, notes=:notes WHERE id=:id");
        $stmt->execute([':n' => $name, ':p' => $phone, ':e' => $email, ':c' => $company, ':s' => $source, ':st' => $status, ':notes' => $notes, ':id' => $cid]);
        $_SESSION['crm_msg'] = 'تم تحديث بيانات العميل';
    }
    header('Location: admin_crm.php');
    exit;
}

// Handle delete client
if (isset($_POST['delete_client'])) {
    if ($_SESSION['user_role'] !== 'admin') {
        $_SESSION['crm_msg'] = 'خطأ: غير مسموح للمشرفين بحذف العملاء';
        header('Location: admin_crm.php');
        exit;
    }
    $cid = intval($_POST['client_id']);
    if ($cid) {
        $db->prepare("DELETE FROM crm_clients WHERE id=:id")->execute([':id' => $cid]);
        $_SESSION['crm_msg'] = 'تم حذف العميل';
    }
    header('Location: admin_crm.php');
    exit;
}

// Handle add meeting
if (isset($_POST['add_meeting'])) {
    $cid = intval($_POST['client_id']);
    $meeting_date = $_POST['meeting_date'];
    $meeting_notes = filter_input(INPUT_POST, 'meeting_notes', FILTER_SANITIZE_SPECIAL_CHARS);
    $recording_path = '';
    if (isset($_FILES['recording']) && $_FILES['recording']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['recording']['name'], PATHINFO_EXTENSION);
        $fname = 'meeting_' . time() . '_' . $cid . '.' . $ext;
        $dest = __DIR__ . '/uploads/meetings/' . $fname;
        if (move_uploaded_file($_FILES['recording']['tmp_name'], $dest)) {
            $recording_path = 'uploads/meetings/' . $fname;
        }
    }
    if ($cid && $meeting_date) {
        $stmt = $db->prepare("INSERT INTO meetings (client_id, meeting_date, recording_path, notes, created_by) VALUES (:cid, :md, :rp, :n, :uid)");
        $stmt->execute([':cid' => $cid, ':md' => $meeting_date, ':rp' => $recording_path, ':n' => $meeting_notes, ':uid' => $user_id]);
        $_SESSION['crm_msg'] = 'تم إضافة الاجتماع';
    }
    header('Location: admin_crm.php?view=' . $cid);
    exit;
}

// Handle delete meeting
if (isset($_POST['delete_meeting'])) {
    $mid = intval($_POST['meeting_id']);
    if ($mid) {
        $m = $db->prepare("SELECT recording_path, client_id FROM meetings WHERE id=:id");
        $m->execute([':id' => $mid]);
        $mdata = $m->fetch();
        if ($mdata && $mdata['recording_path'] && file_exists(__DIR__ . '/' . $mdata['recording_path'])) {
            unlink(__DIR__ . '/' . $mdata['recording_path']);
        }
        $db->prepare("DELETE FROM meetings WHERE id=:id")->execute([':id' => $mid]);
        $_SESSION['crm_msg'] = 'تم حذف الاجتماع';
        header('Location: admin_crm.php?view=' . $mdata['client_id']);
        exit;
    }
    header('Location: admin_crm.php');
    exit;
}

// Handle add flow stage
if (isset($_POST['add_flow'])) {
    $cid = intval($_POST['client_id']);
    $stage_name = filter_input(INPUT_POST, 'stage_name', FILTER_SANITIZE_SPECIAL_CHARS);
    if ($cid && $stage_name) {
        $max = $db->prepare("SELECT COALESCE(MAX(stage_order), -1) + 1 FROM client_flows WHERE client_id=:cid");
        $max->execute([':cid' => $cid]);
        $order = intval($max->fetchColumn());
        $stmt = $db->prepare("INSERT INTO client_flows (client_id, stage_name, stage_order) VALUES (:cid, :sn, :so)");
        $stmt->execute([':cid' => $cid, ':sn' => $stage_name, ':so' => $order]);
        $_SESSION['crm_msg'] = 'تم إضافة مرحلة التدفق';
    }
    header('Location: admin_crm.php?view=' . $cid);
    exit;
}

// Handle toggle flow stage
if (isset($_GET['toggle_flow'])) {
    $fid = intval($_GET['toggle_flow']);
    $flow = $db->prepare("SELECT client_id, is_completed FROM client_flows WHERE id=:id");
    $flow->execute([':id' => $fid]);
    $fdata = $flow->fetch();
    if ($fdata) {
        $new = $fdata['is_completed'] ? 0 : 1;
        $completed_at = $new ? date('Y-m-d H:i:s') : null;
        $db->prepare("UPDATE client_flows SET is_completed=:ic, completed_at=:ca WHERE id=:id")->execute([':ic' => $new, ':ca' => $completed_at, ':id' => $fid]);
        $_SESSION['crm_msg'] = $new ? 'تم إكمال المرحلة' : 'تم إعادة فتح المرحلة';
        header('Location: admin_crm.php?view=' . $fdata['client_id']);
        exit;
    }
    header('Location: admin_crm.php');
    exit;
}

// Handle delete flow stage
if (isset($_POST['delete_flow'])) {
    $fid = intval($_POST['flow_id']);
    $flow = $db->prepare("SELECT client_id FROM client_flows WHERE id=:id");
    $flow->execute([':id' => $fid]);
    $fdata = $flow->fetch();
    if ($fdata) {
        $db->prepare("DELETE FROM client_flows WHERE id=:id")->execute([':id' => $fid]);
        $_SESSION['crm_msg'] = 'تم حذف المرحلة';
        header('Location: admin_crm.php?view=' . $fdata['client_id']);
        exit;
    }
    header('Location: admin_crm.php');
    exit;
}

// Handle add flow task
if (isset($_POST['add_task'])) {
    $fid = intval($_POST['flow_id']);
    $task_text = filter_input(INPUT_POST, 'task_text', FILTER_SANITIZE_SPECIAL_CHARS);
    if ($fid && $task_text) {
        $flow_chk = $db->prepare("SELECT client_id FROM client_flows WHERE id=:id");
        $flow_chk->execute([':id' => $fid]);
        $fdata = $flow_chk->fetch();
        if ($fdata) {
            $stmt = $db->prepare("INSERT INTO flow_tasks (flow_id, task_text) VALUES (:fid, :tt)");
            $stmt->execute([':fid' => $fid, ':tt' => $task_text]);
            $_SESSION['crm_msg'] = 'تم إضافة المهمة';
            header('Location: admin_crm.php?view=' . $fdata['client_id']);
            exit;
        }
    }
    header('Location: admin_crm.php');
    exit;
}

// Handle toggle task
if (isset($_GET['toggle_task'])) {
    $tid = intval($_GET['toggle_task']);
    $task = $db->prepare("SELECT ft.id, ft.flow_id, cf.client_id FROM flow_tasks ft JOIN client_flows cf ON cf.id = ft.flow_id WHERE ft.id=:id");
    $task->execute([':id' => $tid]);
    $tdata = $task->fetch();
    if ($tdata) {
        $new_done = $tdata['is_done'] ? 0 : 1;
        $done_at = $new_done ? date('Y-m-d H:i:s') : null;
        $db->prepare("UPDATE flow_tasks SET is_done=:id, done_at=:da WHERE id=:tid")->execute([':id' => $new_done, ':da' => $done_at, ':tid' => $tid]);
        header('Location: admin_crm.php?view=' . $tdata['client_id']);
        exit;
    }
    header('Location: admin_crm.php');
    exit;
}

// Handle delete task
if (isset($_POST['delete_task'])) {
    $tid = intval($_POST['task_id']);
    $task = $db->prepare("SELECT ft.id, cf.client_id FROM flow_tasks ft JOIN client_flows cf ON cf.id = ft.flow_id WHERE ft.id=:id");
    $task->execute([':id' => $tid]);
    $tdata = $task->fetch();
    if ($tdata) {
        $db->prepare("DELETE FROM flow_tasks WHERE id=:id")->execute([':id' => $tid]);
        header('Location: admin_crm.php?view=' . $tdata['client_id']);
        exit;
    }
    header('Location: admin_crm.php');
    exit;
}

// Handle add project
if (isset($_POST['add_project'])) {
    $cid = intval($_POST['client_id']);
    $name = filter_input(INPUT_POST, 'project_name', FILTER_SANITIZE_SPECIAL_CHARS);
    $desc = filter_input(INPUT_POST, 'project_desc', FILTER_SANITIZE_SPECIAL_CHARS);
    $assign_to = intval($_POST['assign_to'] ?? 0);
    $can_auto = isset($_POST['can_auto_accept']) ? 1 : 0;
    if ($cid && $name) {
        $stmt = $db->prepare("INSERT INTO projects (client_id, name, description, assigned_to, assigned_by, can_auto_accept, created_by) VALUES (:cid, :n, :d, :at, :ab, :caa, :cb)");
        $stmt->execute([':cid' => $cid, ':n' => $name, ':d' => $desc, ':at' => $assign_to ?: null, ':ab' => $user_id, ':caa' => $can_auto, ':cb' => $user_id]);
        $_SESSION['crm_msg'] = 'تم إضافة المشروع';
    }
    header('Location: admin_crm.php?view=' . $cid);
    exit;
}

// Handle delete project
if (isset($_POST['delete_project'])) {
    $pid = intval($_POST['project_id']);
    $proj = $db->prepare("SELECT client_id FROM projects WHERE id=:id");
    $proj->execute([':id' => $pid]);
    $pdata = $proj->fetch();
    if ($pdata) {
        $db->prepare("DELETE FROM projects WHERE id=:id")->execute([':id' => $pid]);
        $_SESSION['crm_msg'] = 'تم حذف المشروع';
        header('Location: admin_crm.php?view=' . $pdata['client_id']);
        exit;
    }
    header('Location: admin_crm.php');
    exit;
}

// Get current view
$view_client = isset($_GET['view']) ? intval($_GET['view']) : 0;

// Fetch all clients with creator info
$clients = $db->query("SELECT c.*, u.username as creator_name FROM crm_clients c LEFT JOIN users u ON u.id = c.created_by ORDER BY c.id DESC")->fetchAll();

require_once 'header.php';
?>

<div class="container" style="margin-top: 120px; margin-bottom: 60px;">
    <div class="admin-title-section">
        <div>
            <h2 class="admin-page-title"><i class="fa-solid fa-users-gear"></i> إدارة العملاء - CRM</h2>
            <p style="color: var(--text-muted);">إضافة ومتابعة العملاء، تسجيل الاجتماعات، ورسم تدفق العمل</p>
        </div>
        <div>
            <a href="admin.php" class="cta-btn btn-ghost"><i class="fa-solid fa-arrow-right"></i> العودة للإدارة</a>
        </div>
    </div>

    <?php if (isset($_SESSION['crm_msg'])): ?>
        <div class="alert alert-success" style="padding: 12px; font-size: 14px; margin-bottom: 20px;"><?php echo $_SESSION['crm_msg']; unset($_SESSION['crm_msg']); ?></div>
    <?php endif; ?>

    <?php if ($view_client): ?>
        <!-- Client Detail View -->
        <?php
        $client = $db->prepare("SELECT c.*, u.username as creator_name FROM crm_clients c LEFT JOIN users u ON u.id = c.created_by WHERE c.id=:id");
        $client->execute([':id' => $view_client]);
        $client = $client->fetch();
        if (!$client) { echo '<div class="alert alert-error">العميل غير موجود</div>'; }
        else {
            $meetings = $db->prepare("SELECT * FROM meetings WHERE client_id=:cid ORDER BY meeting_date DESC");
            $meetings->execute([':cid' => $view_client]);
            $meetings = $meetings->fetchAll();

            $flows = $db->prepare("SELECT * FROM client_flows WHERE client_id=:cid ORDER BY stage_order ASC");
            $flows->execute([':cid' => $view_client]);
            $flows = $flows->fetchAll();
        ?>
        <div style="display: flex; gap: 20px; margin-bottom: 25px; flex-wrap: wrap;">
            <a href="admin_crm.php" class="cta-btn btn-ghost" style="padding: 8px 16px;"><i class="fa-solid fa-arrow-right"></i> العودة للقائمة</a>
        </div>

        <!-- Client Info Card -->
        <div class="glass" style="padding: 25px; margin-bottom: 25px;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 15px;">
                <?php if ($_SESSION['user_role'] === 'admin'): ?>
                    <div>
                        <h3 style="font-size: 22px; font-weight: 800;"><i class="fa-solid fa-user"></i> <?php echo htmlspecialchars($client['name']); ?></h3>
                        <p style="color: var(--text-muted); font-size: 14px; margin-top: 5px;">
                            <?php if ($client['company']): ?><i class="fa-solid fa-building"></i> <?php echo htmlspecialchars($client['company']); ?> &mdash; <?php endif; ?>
                            <i class="fa-solid fa-phone"></i> <?php echo htmlspecialchars($client['phone'] ?: '-'); ?>
                            <?php if ($client['email']): ?> &mdash; <i class="fa-solid fa-envelope"></i> <?php echo htmlspecialchars($client['email']); endif; ?>
                        </p>
                    </div>
                <?php else: ?>
                    <div>
                        <h3 style="font-size: 22px; font-weight: 800;"><i class="fa-solid fa-user"></i> عميل #<?php echo $client['id']; ?></h3>
                        <p style="color: var(--text-muted); font-size: 14px; margin-top: 5px;">
                            <span style="color: var(--text-light);"><i class="fa-solid fa-lock"></i> معلومات العميل والبراند محجوبة للمشرفين ومتاحة للآدمن فقط</span>
                        </p>
                    </div>
                <?php endif; ?>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <span class="badge <?php
                        $status_class = ['new'=>'badge-pending','contacted'=>'badge-contacted','contracted'=>'badge-inprogress','in_progress'=>'badge-inprogress','completed'=>'badge-completed','failed'=>'badge-pending'];
                        echo $status_class[$client['status']] ?? 'badge-pending';
                    ?>"><?php echo ['new'=>'جديد','contacted'=>'تم التواصل','contracted'=>'تم التعاقد','in_progress'=>'قيد التنفيذ','completed'=>'مكتمل','failed'=>'فاشل'][$client['status']] ?? $client['status']; ?></span>
                    <span style="font-size: 12px; color: var(--text-muted);"><i class="fa-solid fa-user-plus"></i> <?php echo htmlspecialchars($client['creator_name'] ?: 'غير معروف'); ?></span>
                </div>
            </div>
            <?php if ($_SESSION['user_role'] === 'admin' && $client['notes']): ?>
                <p style="margin-top: 15px; padding: 12px; background: rgba(255,255,255,0.03); border-radius: 8px; font-size: 14px; color: var(--text-muted);"><?php echo nl2br(htmlspecialchars($client['notes'])); ?></p>
            <?php endif; ?>
            <?php if ($_SESSION['user_role'] === 'admin'): ?>
                <div style="margin-top: 15px; display: flex; gap: 10px; flex-wrap: wrap;">
                    <button onclick="openEditClient(<?php echo htmlspecialchars(json_encode($client)); ?>)" class="cta-btn btn-ghost" style="padding: 8px 16px; font-size: 13px;"><i class="fa-solid fa-pen"></i> تعديل</button>
                    <form action="admin_crm.php" method="POST" style="display:inline;" onsubmit="return confirm('حذف العميل وجميع اجتماعاته؟');">
                        <input type="hidden" name="client_id" value="<?php echo $client['id']; ?>">
                        <button type="submit" name="delete_client" class="cta-btn" style="padding: 8px 16px; font-size: 13px; background: rgba(239,68,68,0.15); border: 1px solid var(--danger); box-shadow: none; color: var(--danger);"><i class="fa-solid fa-trash"></i> حذف</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>

        <!-- Projects Section -->
        <?php
        $projects = $db->prepare("SELECT p.*, u.username as programmer_name FROM projects p LEFT JOIN users u ON u.id = p.assigned_to WHERE p.client_id = :cid ORDER BY p.id DESC");
        $projects->execute([':cid' => $view_client]);
        $projects = $projects->fetchAll();
        $programmers_list = $db->query("SELECT id, username FROM users WHERE role = 'programmer' ORDER BY username ASC")->fetchAll();
        ?>
        <div class="glass" style="padding: 20px; margin-bottom: 25px;">
            <h4 style="font-size: 16px; font-weight: 700; margin-bottom: 15px; color: var(--primary);"><i class="fa-solid fa-briefcase"></i> المشاريع</h4>
            
            <!-- Add Project Form -->
            <form action="admin_crm.php" method="POST" style="display: grid; grid-template-columns: 2fr 2fr 1fr 1fr auto; gap: 12px; margin-bottom: 20px; padding: 15px; background: rgba(255,255,255,0.02); border-radius: 10px;">
                <input type="hidden" name="client_id" value="<?php echo $view_client; ?>">
                <div class="form-group">
                    <label style="font-size: 12px;">اسم المشروع *</label>
                    <input type="text" name="project_name" required placeholder="مثال: نظام ERP">
                </div>
                <div class="form-group">
                    <label style="font-size: 12px;">وصف المشروع</label>
                    <input type="text" name="project_desc" placeholder="وصف مختصر">
                </div>
                <div class="form-group">
                    <label style="font-size: 12px;">إسناد إلى</label>
                    <select name="assign_to">
                        <option value="">-- اختر مبرمج --</option>
                        <?php foreach ($programmers_list as $pr): ?>
                            <option value="<?php echo $pr['id']; ?>"><?php echo htmlspecialchars($pr['username']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="display: flex; align-items: end; padding-bottom: 4px;">
                    <label style="font-size: 12px; display: flex; align-items: center; gap: 4px; cursor: pointer;">
                        <input type="checkbox" name="can_auto_accept"> <span style="font-size: 11px;">قبول مباشر</span>
                    </label>
                </div>
                <button type="submit" name="add_project" class="cta-btn" style="padding: 8px 16px; font-size: 13px; align-self: end;"><i class="fa-solid fa-plus"></i> إضافة</button>
            </form>

            <?php if (empty($projects)): ?>
                <p style="color: var(--text-muted); font-size: 13px; text-align: center; padding: 20px;">لا توجد مشاريع لهذا العميل. أضف أول مشروع!</p>
            <?php else: ?>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 15px;">
                    <?php foreach ($projects as $pj): ?>
                        <div style="padding: 15px; border: 1px solid <?php echo $pj['status'] === 'completed' ? 'var(--success)' : 'var(--border-color)'; ?>; border-radius: 10px; background: <?php echo $pj['status'] === 'completed' ? 'rgba(16,185,129,0.03)' : 'transparent'; ?>;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                                <div>
                                    <strong style="font-size: 15px;"><?php echo htmlspecialchars($pj['name']); ?></strong>
                                    <span class="badge" style="font-size: 10px; margin-right: 8px; <?php 
                                        $ps = ['pending'=>'background: rgba(245,158,11,0.15); color: var(--warning);','in_progress'=>'background: rgba(0,240,255,0.15); color: var(--primary);','completed'=>'background: rgba(16,185,129,0.15); color: var(--success);'];
                                        echo $ps[$pj['status']] ?? $ps['pending'];
                                    ?>"><?php echo ['pending'=>'معلق','in_progress'=>'قيد التنفيذ','completed'=>'مكتمل'][$pj['status']] ?? $pj['status']; ?></span>
                                </div>
                                <form action="admin_crm.php" method="POST" style="display:inline;" onsubmit="return confirm('حذف المشروع؟');">
                                    <input type="hidden" name="project_id" value="<?php echo $pj['id']; ?>">
                                    <button type="submit" name="delete_project" class="action-btn btn-danger" style="border:none; background:none; cursor:pointer; font-size: 13px;"><i class="fa-solid fa-xmark"></i></button>
                                </form>
                            </div>
                            <?php if ($pj['description']): ?>
                                <p style="font-size: 12px; color: var(--text-muted); margin-top: 8px;"><?php echo htmlspecialchars($pj['description']); ?></p>
                            <?php endif; ?>
                            <div style="margin-top: 10px; display: flex; gap: 15px; font-size: 12px; color: var(--text-muted);">
                                <span><i class="fa-solid fa-user-gear"></i> <?php echo htmlspecialchars($pj['programmer_name'] ?: 'غير مسند'); ?></span>
                                <?php if ($pj['estimated_hours']): ?>
                                    <span><i class="fa-solid fa-clock"></i> <?php echo $pj['estimated_hours']; ?> س</span>
                                <?php endif; ?>
                                <?php if ($pj['is_accepted']): ?>
                                    <span style="color: var(--success);"><i class="fa-solid fa-check-circle"></i> مقبول</span>
                                <?php endif; ?>
                            </div>
                            <?php if ($pj['report_text']): ?>
                                <div style="margin-top: 8px; padding: 8px; background: rgba(255,255,255,0.03); border-radius: 6px; font-size: 12px; color: var(--text-muted); max-height: 60px; overflow-y: auto;">
                                    <strong>التقرير:</strong> <?php echo nl2br(htmlspecialchars(mb_substr($pj['report_text'], 0, 200))); ?>
                                    <?php if (mb_strlen($pj['report_text']) > 200): ?>...<?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <?php if ($pj['report_file']): ?>
                                <a href="<?php echo $pj['report_file']; ?>" class="action-btn" style="display: inline-block; margin-top: 8px; font-size: 12px;" download><i class="fa-solid fa-download"></i> تحميل ملف المشروع</a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 25px; margin-bottom: 25px;">
            <!-- Meetings -->
            <div class="glass" style="padding: 20px;">
                <h4 style="font-size: 16px; font-weight: 700; margin-bottom: 15px; color: var(--primary);"><i class="fa-solid fa-video"></i> الاجتماعات والتسجيلات</h4>
                
                <!-- Add Meeting Form -->
                <form action="admin_crm.php" method="POST" enctype="multipart/form-data" style="margin-bottom: 20px; padding: 15px; background: rgba(255,255,255,0.02); border-radius: 10px;">
                    <input type="hidden" name="client_id" value="<?php echo $client['id']; ?>">
                    <div class="form-group" style="margin-bottom: 10px;">
                        <label style="font-size: 13px;">موعد الاجتماع *</label>
                        <input type="datetime-local" name="meeting_date" required style="width:100%;">
                    </div>
                    <div class="form-group" style="margin-bottom: 10px;">
                        <label style="font-size: 13px;">تسجيل صوتي (mp3, wav)</label>
                        <input type="file" name="recording" accept="audio/*,.mp3,.wav,.ogg" style="width:100%; padding: 8px;">
                    </div>
                    <div class="form-group" style="margin-bottom: 10px;">
                        <label style="font-size: 13px;">ملاحظات الاجتماع</label>
                        <textarea name="meeting_notes" style="width:100%; min-height: 50px;" placeholder="أي ملاحظات عن الاجتماع..."></textarea>
                    </div>
                    <button type="submit" name="add_meeting" class="cta-btn" style="padding: 8px 16px; font-size: 13px; width:100%;"><i class="fa-solid fa-plus"></i> إضافة اجتماع</button>
                </form>

                <!-- Meetings List -->
                <?php if (empty($meetings)): ?>
                    <p style="color: var(--text-muted); font-size: 13px; text-align: center; padding: 20px;">لا توجد اجتماعات مسجلة لهذا العميل</p>
                <?php else: ?>
                    <?php foreach ($meetings as $m): ?>
                        <div style="padding: 12px; border: 1px solid var(--border-color); border-radius: 8px; margin-bottom: 10px;">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <div>
                                    <strong style="font-size: 14px;"><i class="fa-solid fa-calendar"></i> <?php echo date('Y-m-d H:i', strtotime($m['meeting_date'])); ?></strong>
                                    <?php if ($m['recording_path']): ?>
                                        <audio controls style="display:block; margin-top: 8px; width:100%; height: 35px;">
                                            <source src="<?php echo $m['recording_path']; ?>" type="audio/mpeg">
                                        </audio>
                                    <?php endif; ?>
                                    <?php if ($m['notes']): ?>
                                        <p style="font-size: 12px; color: var(--text-muted); margin-top: 5px;"><?php echo nl2br(htmlspecialchars($m['notes'])); ?></p>
                                    <?php endif; ?>
                                </div>
                                <form action="admin_crm.php" method="POST" style="display:inline;" onsubmit="return confirm('حذف هذا الاجتماع؟');">
                                    <input type="hidden" name="meeting_id" value="<?php echo $m['id']; ?>">
                                    <button type="submit" name="delete_meeting" class="action-btn btn-danger" style="border:none; background:none; cursor:pointer;"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Flow / Timeline -->
            <div class="glass" style="padding: 20px;">
                <h4 style="font-size: 16px; font-weight: 700; margin-bottom: 15px; color: var(--accent);"><i class="fa-solid fa-diagram-project"></i> تدفق العمل (Flow)</h4>
                
                <!-- Add Flow Stage -->
                <form action="admin_crm.php" method="POST" style="display:flex; gap: 10px; margin-bottom: 20px;">
                    <input type="hidden" name="client_id" value="<?php echo $client['id']; ?>">
                    <input type="text" name="stage_name" placeholder="اسم المرحلة (مثال: تم توقيع العقد)" required style="flex:1; padding: 8px 12px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--bg-card); color: var(--text-main);">
                    <button type="submit" name="add_flow" class="cta-btn" style="padding: 8px 16px; font-size: 13px;"><i class="fa-solid fa-plus"></i></button>
                </form>

                <!-- Flow Stages -->
                <?php if (empty($flows)): ?>
                    <p style="color: var(--text-muted); font-size: 13px; text-align: center; padding: 20px;">لم يتم إضافة مراحل تدفق بعد. أضف المرحلة الأولى!</p>
                <?php else: ?>
                    <div style="position: relative;">
                        <?php foreach ($flows as $i => $f): ?>
                            <div style="display: flex; gap: 15px; margin-bottom: 15px; position: relative;">
                                <!-- Timeline Line -->
                                <?php if ($i < count($flows) - 1): ?>
                                    <div style="position: absolute; right: 15px; top: 35px; bottom: -15px; width: 2px; background: var(--border-color); z-index: 0;"></div>
                                <?php endif; ?>
                                
                                <!-- Stage Circle -->
                                <div style="position: relative; z-index: 1;">
                                    <a href="?toggle_flow=<?php echo $f['id']; ?>&view=<?php echo $client['id']; ?>" style="display: flex; width: 32px; height: 32px; border-radius: 50%; background: <?php echo $f['is_completed'] ? 'var(--success)' : 'var(--bg-card)'; ?>; border: 2px solid <?php echo $f['is_completed'] ? 'var(--success)' : 'var(--primary)'; ?>; align-items: center; justify-content: center; color: <?php echo $f['is_completed'] ? '#fff' : 'var(--text-muted)'; ?>; text-decoration: none; font-size: 14px; transition: all 0.3s;">
                                        <?php echo $f['is_completed'] ? '<i class="fa-solid fa-check"></i>' : ($i + 1); ?>
                                    </a>
                                </div>
                                
                                <!-- Stage Content -->
                                <div style="flex: 1; padding: 10px 15px; border: 1px solid <?php echo $f['is_completed'] ? 'rgba(16,185,129,0.3)' : 'var(--border-color)'; ?>; border-radius: 8px; background: <?php echo $f['is_completed'] ? 'rgba(16,185,129,0.05)' : 'rgba(255,255,255,0.02)'; ?>;">
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <div>
                                            <strong style="font-size: 14px; <?php echo $f['is_completed'] ? 'color: var(--success);' : ''; ?>"><?php echo htmlspecialchars($f['stage_name']); ?></strong>
                                            <?php if ($f['completed_at']): ?>
                                                <span style="font-size: 11px; color: var(--text-muted); margin-right: 8px;"><i class="fa-solid fa-check-circle"></i> <?php echo date('Y-m-d', strtotime($f['completed_at'])); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div style="display: flex; gap: 8px;">
                                            <form action="admin_crm.php" method="POST" style="display:inline;" onsubmit="return confirm('حذف هذه المرحلة؟');">
                                                <input type="hidden" name="flow_id" value="<?php echo $f['id']; ?>">
                                                <button type="submit" name="delete_flow" class="action-btn btn-danger" style="border:none; background:none; cursor:pointer; font-size: 12px;"><i class="fa-solid fa-xmark"></i></button>
                                            </form>
                                        </div>
                                    </div>

                                    <!-- Tasks (Todo List) within Stage -->
                                    <?php
                                    $tasks = $db->prepare("SELECT * FROM flow_tasks WHERE flow_id=:fid ORDER BY id ASC");
                                    $tasks->execute([':fid' => $f['id']]);
                                    $tasks = $tasks->fetchAll();
                                    ?>
                                    <div style="margin-top: 10px; padding-top: 10px; border-top: 1px solid var(--border-color);">
                                        <?php foreach ($tasks as $t): ?>
                                            <div style="display: flex; align-items: center; gap: 10px; padding: 4px 0; font-size: 13px;">
                                                <a href="?toggle_task=<?php echo $t['id']; ?>&view=<?php echo $client['id']; ?>" style="text-decoration: none; color: <?php echo $t['is_done'] ? 'var(--success)' : 'var(--text-muted)'; ?>;">
                                                    <i class="fa-regular <?php echo $t['is_done'] ? 'fa-circle-check' : 'fa-circle'; ?>"></i>
                                                </a>
                                                <span style="flex: 1; <?php echo $t['is_done'] ? 'text-decoration: line-through; color: var(--text-muted);' : ''; ?>"><?php echo htmlspecialchars($t['task_text']); ?></span>
                                                <form action="admin_crm.php" method="POST" style="display:inline;">
                                                    <input type="hidden" name="task_id" value="<?php echo $t['id']; ?>">
                                                    <button type="submit" name="delete_task" class="action-btn btn-danger" style="border:none; background:none; cursor:pointer; font-size: 11px;"><i class="fa-solid fa-xmark"></i></button>
                                                </form>
                                            </div>
                                        <?php endforeach; ?>
                                        
                                        <!-- Add Task -->
                                        <form action="admin_crm.php" method="POST" style="display:flex; gap: 8px; margin-top: 8px;">
                                            <input type="hidden" name="flow_id" value="<?php echo $f['id']; ?>">
                                            <input type="text" name="task_text" placeholder="إضافة مهمة لهذه المرحلة..." style="flex:1; padding: 5px 10px; font-size: 12px; border: 1px dashed var(--border-color); border-radius: 6px; background: transparent; color: var(--text-main);">
                                            <button type="submit" name="add_task" style="padding: 5px 10px; font-size: 12px; border: none; border-radius: 6px; background: var(--primary); color: #fff; cursor: pointer;"><i class="fa-solid fa-plus"></i></button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php } ?>
    <?php else: ?>
        <!-- Clients List View -->
        <div style="display: flex; gap: 10px; align-items: center; margin-bottom: 15px;">
            <span style="font-size: 14px; color: var(--text-muted);">إجمالي العملاء: <strong style="color: var(--text-main);"><?php echo count($clients); ?></strong></span>
            <?php
            $success_count = 0; $fail_count = 0;
            foreach ($clients as $c) {
                if ($c['status'] === 'completed') $success_count++;
                if ($c['status'] === 'failed') $fail_count++;
            }
            ?>
            <span style="font-size: 13px; color: var(--success);"><i class="fa-solid fa-circle-check"></i> <?php echo $success_count; ?></span>
            <span style="font-size: 13px; color: var(--danger);"><i class="fa-solid fa-circle-xmark"></i> <?php echo $fail_count; ?></span>
        </div>

        <?php if ($_SESSION['user_role'] === 'admin'): ?>
        <!-- Inline Add Client Form -->
        <div class="glass" style="padding: 20px; margin-bottom: 20px;">
            <h4 style="font-size: 16px; font-weight: 700; margin-bottom: 15px; color: var(--primary);"><i class="fa-solid fa-user-plus"></i> إضافة عميل جديد</h4>
            <form action="admin_crm.php" method="POST">
                <div class="form-grid" style="margin-bottom: 12px;">
                    <div class="form-group">
                        <label style="font-size: 13px;">اسم العميل *</label>
                        <input type="text" name="name" required placeholder="الاسم كاملاً">
                    </div>
                    <div class="form-group">
                        <label style="font-size: 13px;">رقم الهاتف</label>
                        <input type="text" name="phone" placeholder="011xxxxxxx">
                    </div>
                    <div class="form-group">
                        <label style="font-size: 13px;">البريد الإلكتروني</label>
                        <input type="email" name="email" placeholder="example@mail.com">
                    </div>
                    <div class="form-group">
                        <label style="font-size: 13px;">الشركة / النشاط</label>
                        <input type="text" name="company" placeholder="اسم الشركة">
                    </div>
                </div>
                <div class="form-grid" style="align-items: end;">
                    <div class="form-group">
                        <label style="font-size: 13px;">المصدر</label>
                        <select name="source">
                            <option value="manual">إضافة يدوية</option>
                            <option value="website">الموقع الإلكتروني</option>
                            <option value="referral">توصية</option>
                            <option value="social_media">تواصل اجتماعي</option>
                            <option value="call">اتصال هاتفي</option>
                            <option value="other">أخرى</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label style="font-size: 13px;">ملاحظات</label>
                        <input type="text" name="notes" placeholder="أي ملاحظات إضافية...">
                    </div>
                    <div class="form-group">
                        <button type="submit" name="add_client" class="cta-btn" style="padding: 10px 24px; width: 100%; justify-content: center; white-space: nowrap;"><i class="fa-solid fa-plus"></i> إضافة</button>
                    </div>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <!-- Search -->
        <div style="margin-bottom: 20px;">
            <input type="text" id="clientSearch" placeholder="بحث عن عميل..." style="width:100%; padding: 10px 15px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--bg-card); color: var(--text-main);">
        </div>

        <!-- Clients Table -->
        <div class="table-responsive glass" style="border: none;">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>الاسم</th>
                        <th>الشركة</th>
                        <th>رقم الهاتف</th>
                        <th>المصدر</th>
                        <th>الحالة</th>
                        <th>أضيف بواسطة</th>
                        <th>التاريخ</th>
                        <th>إجراءات</th>
                    </tr>
                </thead>
                <tbody id="clientsTableBody">
                    <?php if (empty($clients)): ?>
                        <tr><td colspan="9" style="text-align: center; color: var(--text-muted); padding: 30px;">لا يوجد عملاء بعد. أضف أول عميل!</td></tr>
                    <?php else: ?>
                        <?php foreach ($clients as $i => $c): ?>
                            <tr class="client-row">
                                <td data-label="#"><?php echo $i + 1; ?></td>
                                <?php if ($_SESSION['user_role'] === 'admin'): ?>
                                    <td data-label="الاسم"><a href="?view=<?php echo $c['id']; ?>" style="color: var(--primary); font-weight: 600; text-decoration: none;"><?php echo htmlspecialchars($c['name']); ?></a></td>
                                    <td data-label="الشركة" style="font-size: 13px;"><?php echo htmlspecialchars($c['company'] ?: '-'); ?></td>
                                    <td data-label="رقم الهاتف" style="font-size: 13px; direction: ltr; text-align: left;"><?php echo htmlspecialchars($c['phone'] ?: '-'); ?></td>
                                <?php else: ?>
                                    <td data-label="الاسم"><a href="?view=<?php echo $c['id']; ?>" style="color: var(--primary); font-weight: 600; text-decoration: none;">عميل #<?php echo $c['id']; ?></a></td>
                                    <td data-label="الشركة" style="font-size: 13px; color: var(--text-muted);">محجوب للادمن</td>
                                    <td data-label="رقم الهاتف" style="font-size: 13px; color: var(--text-muted);">محجوب للادمن</td>
                                <?php endif; ?>
                                <td data-label="المصدر"><span class="badge badge-pending" style="font-size: 11px;"><?php echo htmlspecialchars($c['source']); ?></span></td>
                                <td data-label="الحالة">
                                    <span class="badge <?php
                                        $sc = ['new'=>'badge-pending','contacted'=>'badge-contacted','contracted'=>'badge-inprogress','in_progress'=>'badge-inprogress','completed'=>'badge-completed','failed'=>'badge-pending'];
                                        echo $sc[$c['status']] ?? 'badge-pending';
                                    ?>"><?php echo ['new'=>'جديد','contacted'=>'تم التواصل','contracted'=>'تم التعاقد','in_progress'=>'قيد التنفيذ','completed'=>'مكتمل','failed'=>'فاشل'][$c['status']] ?? $c['status']; ?></span>
                                </td>
                                <td data-label="أضيف بواسطة" style="font-size: 12px; color: var(--text-muted);"><?php echo htmlspecialchars($c['creator_name'] ?: '-'); ?></td>
                                <td data-label="التاريخ" style="font-size: 12px; color: var(--text-muted);"><?php echo date('Y-m-d', strtotime($c['created_at'])); ?></td>
                                <td data-label="إجراءات">
                                    <div style="display: flex; gap: 5px;">
                                        <a href="?view=<?php echo $c['id']; ?>" class="action-btn" title="فتح"><i class="fa-solid fa-eye"></i></a>
                                        <?php if ($_SESSION['user_role'] === 'admin'): ?>
                                            <button onclick="openEditClient(<?php echo htmlspecialchars(json_encode($c)); ?>)" class="action-btn" title="تعديل" style="border:none; background:none; cursor:pointer;"><i class="fa-solid fa-pen"></i></button>
                                            <form action="admin_crm.php" method="POST" style="display:inline;" onsubmit="return confirm('حذف العميل؟');">
                                                <input type="hidden" name="client_id" value="<?php echo $c['id']; ?>">
                                                <button type="submit" name="delete_client" class="action-btn btn-danger" title="حذف" style="border:none; background:none; cursor:pointer;"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Edit Client Modal -->
<div id="editClientModal" class="modal">
    <div class="modal-content glass" style="max-width: 500px;">
        <button class="close-modal" onclick="document.getElementById('editClientModal').style.display='none'">&times;</button>
        <h3 style="font-size: 20px; font-weight: 700; margin-bottom: 20px; color: var(--accent);"><i class="fa-solid fa-pen"></i> تعديل بيانات العميل</h3>
        <form action="admin_crm.php" method="POST">
            <input type="hidden" name="client_id" id="edit_client_id">
            <div class="form-group" style="margin-bottom: 12px;">
                <label>اسم العميل *</label>
                <input type="text" name="name" id="edit_name" required>
            </div>
            <div class="form-group" style="margin-bottom: 12px;">
                <label>رقم الهاتف</label>
                <input type="text" name="phone" id="edit_phone">
            </div>
            <div class="form-group" style="margin-bottom: 12px;">
                <label>البريد الإلكتروني</label>
                <input type="email" name="email" id="edit_email">
            </div>
            <div class="form-group" style="margin-bottom: 12px;">
                <label>الشركة / النشاط</label>
                <input type="text" name="company" id="edit_company">
            </div>
            <div class="form-group" style="margin-bottom: 12px;">
                <label>المصدر</label>
                <select name="source" id="edit_source">
                    <option value="manual">إضافة يدوية</option>
                    <option value="website">الموقع الإلكتروني</option>
                    <option value="referral">توصية</option>
                    <option value="social_media">تواصل اجتماعي</option>
                    <option value="call">اتصال هاتفي</option>
                    <option value="other">أخرى</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 12px;">
                <label>الحالة</label>
                <select name="status" id="edit_status">
                    <option value="new">جديد</option>
                    <option value="contacted">تم التواصل</option>
                    <option value="contracted">تم التعاقد</option>
                    <option value="in_progress">قيد التنفيذ</option>
                    <option value="completed">مكتمل</option>
                    <option value="failed">فاشل</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 15px;">
                <label>ملاحظات</label>
                <textarea name="notes" id="edit_notes" style="min-height: 60px;"></textarea>
            </div>
            <button type="submit" name="edit_client" class="cta-btn submit-btn" style="margin-top: 0;">حفظ التعديلات</button>
        </form>
    </div>
</div>

<script>
    // Search clients
    const searchInput = document.getElementById('clientSearch');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const q = this.value.toLowerCase();
            document.querySelectorAll('.client-row').forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(q) ? '' : 'none';
            });
        });
    }

    // Edit client modal
    function openEditClient(client) {
        document.getElementById('edit_client_id').value = client.id;
        document.getElementById('edit_name').value = client.name;
        document.getElementById('edit_phone').value = client.phone || '';
        document.getElementById('edit_email').value = client.email || '';
        document.getElementById('edit_company').value = client.company || '';
        document.getElementById('edit_source').value = client.source || 'manual';
        document.getElementById('edit_status').value = client.status || 'new';
        document.getElementById('edit_notes').value = client.notes || '';
        document.getElementById('editClientModal').style.display = 'flex';
    }
</script>

<?php require_once 'footer.php'; ?>
