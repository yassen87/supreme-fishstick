<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'programmer') {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

$pp = $db->prepare("SELECT * FROM programmer_permissions WHERE user_id = :uid");
$pp->execute([':uid' => $user_id]);
$perm = $pp->fetch();

$can_auto_accept = $perm && $perm['can_auto_accept'];
$can_browse_all = $perm && $perm['can_browse_all'];

// Create meeting_results table if not exists (SQLite compatible)
$driver = $db->getAttribute(PDO::ATTR_DRIVER_NAME);
if ($driver === 'mysql') {
    $db->exec("CREATE TABLE IF NOT EXISTS meeting_results (
        id INT AUTO_INCREMENT PRIMARY KEY,
        project_id INT NOT NULL,
        programmer_id INT NOT NULL,
        meeting_date DATETIME NOT NULL,
        meeting_result TEXT,
        recording_path VARCHAR(255),
        notes TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
        FOREIGN KEY (programmer_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} else {
    $db->exec("CREATE TABLE IF NOT EXISTS meeting_results (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        project_id INTEGER NOT NULL,
        programmer_id INTEGER NOT NULL,
        meeting_date DATETIME NOT NULL,
        meeting_result TEXT,
        recording_path TEXT,
        notes TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
        FOREIGN KEY (programmer_id) REFERENCES users(id) ON DELETE CASCADE
    )");
}

if (isset($_GET['accept_project'])) {
    $pid = intval($_GET['accept_project']);
    $proj = $db->prepare("SELECT * FROM projects WHERE id = :id AND assigned_to = :uid");
    $proj->execute([':id' => $pid, ':uid' => $user_id]);
    $pdata = $proj->fetch();
    if ($pdata && !$pdata['is_accepted']) {
        $db->prepare("UPDATE projects SET is_accepted = 1, accepted_at = datetime('now', 'localtime'), status = 'in_progress' WHERE id = :id")
            ->execute([':id' => $pid]);
        $_SESSION['prog_dash_msg'] = 'تم قبول المشروع وبدء العمل عليه';
    }
    header('Location: programmer_dashboard.php');
    exit;
}

if (isset($_POST['add_flow'])) {
    $pid = intval($_POST['project_id']);
    $stage_name = filter_input(INPUT_POST, 'stage_name', FILTER_SANITIZE_SPECIAL_CHARS);
    $proj = $db->prepare("SELECT * FROM projects WHERE id = :id AND assigned_to = :uid");
    $proj->execute([':id' => $pid, ':uid' => $user_id]);
    if ($proj->fetch() && $stage_name) {
        $max = $db->prepare("SELECT COALESCE(MAX(stage_order), -1) + 1 FROM project_flows WHERE project_id=:pid");
        $max->execute([':pid' => $pid]);
        $order = intval($max->fetchColumn());
        $db->prepare("INSERT INTO project_flows (project_id, stage_name, stage_order) VALUES (:pid, :sn, :so)")
            ->execute([':pid' => $pid, ':sn' => $stage_name, ':so' => $order]);
    }
    header('Location: programmer_dashboard.php?project=' . $pid);
    exit;
}

if (isset($_GET['toggle_pflow'])) {
    $fid = intval($_GET['toggle_pflow']);
    $flow = $db->prepare("SELECT pf.*, p.assigned_to FROM project_flows pf JOIN projects p ON p.id = pf.project_id WHERE pf.id = :id");
    $flow->execute([':id' => $fid]);
    $fdata = $flow->fetch();
    if ($fdata && $fdata['assigned_to'] == $user_id) {
        $new = $fdata['is_completed'] ? 0 : 1;
        $ca = $new ? date('Y-m-d H:i:s') : null;
        $db->prepare("UPDATE project_flows SET is_completed=:ic, completed_at=:ca WHERE id=:id")
            ->execute([':ic' => $new, ':ca' => $ca, ':id' => $fid]);
        header('Location: programmer_dashboard.php?project=' . $fdata['project_id']);
        exit;
    }
    header('Location: programmer_dashboard.php');
    exit;
}

if (isset($_POST['delete_pflow'])) {
    $fid = intval($_POST['flow_id']);
    $flow = $db->prepare("SELECT pf.*, p.assigned_to FROM project_flows pf JOIN projects p ON p.id = pf.project_id WHERE pf.id = :id");
    $flow->execute([':id' => $fid]);
    $fdata = $flow->fetch();
    if ($fdata && $fdata['assigned_to'] == $user_id) {
        $db->prepare("DELETE FROM project_flows WHERE id = :id")->execute([':id' => $fid]);
        header('Location: programmer_dashboard.php?project=' . $fdata['project_id']);
        exit;
    }
    header('Location: programmer_dashboard.php');
    exit;
}

if (isset($_POST['add_ptask'])) {
    $fid = intval($_POST['flow_id']);
    $task_text = filter_input(INPUT_POST, 'task_text', FILTER_SANITIZE_SPECIAL_CHARS);
    $flow = $db->prepare("SELECT pf.*, p.assigned_to FROM project_flows pf JOIN projects p ON p.id = pf.project_id WHERE pf.id = :id");
    $flow->execute([':id' => $fid]);
    $fdata = $flow->fetch();
    if ($fdata && $fdata['assigned_to'] == $user_id && $task_text) {
        $db->prepare("INSERT INTO project_tasks (flow_id, task_text) VALUES (:fid, :tt)")->execute([':fid' => $fid, ':tt' => $task_text]);
        header('Location: programmer_dashboard.php?project=' . $fdata['project_id']);
        exit;
    }
    header('Location: programmer_dashboard.php');
    exit;
}

if (isset($_GET['toggle_ptask'])) {
    $tid = intval($_GET['toggle_ptask']);
    $task = $db->prepare("SELECT pt.*, pf.project_id, p.assigned_to FROM project_tasks pt JOIN project_flows pf ON pf.id = pt.flow_id JOIN projects p ON p.id = pf.project_id WHERE pt.id = :id");
    $task->execute([':id' => $tid]);
    $tdata = $task->fetch();
    if ($tdata && $tdata['assigned_to'] == $user_id) {
        $new = $tdata['is_done'] ? 0 : 1;
        $da = $new ? date('Y-m-d H:i:s') : null;
        $db->prepare("UPDATE project_tasks SET is_done=:id, done_at=:da WHERE id=:tid")->execute([':id' => $new, ':da' => $da, ':tid' => $tid]);
        header('Location: programmer_dashboard.php?project=' . $tdata['project_id']);
        exit;
    }
    header('Location: programmer_dashboard.php');
    exit;
}

if (isset($_POST['delete_ptask'])) {
    $tid = intval($_POST['task_id']);
    $task = $db->prepare("SELECT pt.*, pf.project_id, p.assigned_to FROM project_tasks pt JOIN project_flows pf ON pf.id = pt.flow_id JOIN projects p ON p.id = pf.project_id WHERE pt.id = :id");
    $task->execute([':id' => $tid]);
    $tdata = $task->fetch();
    if ($tdata && $tdata['assigned_to'] == $user_id) {
        $db->prepare("DELETE FROM project_tasks WHERE id = :id")->execute([':id' => $tid]);
        header('Location: programmer_dashboard.php?project=' . $tdata['project_id']);
        exit;
    }
    header('Location: programmer_dashboard.php');
    exit;
}

if (isset($_POST['submit_complete'])) {
    $pid = intval($_POST['project_id']);
    $proj = $db->prepare("SELECT * FROM projects WHERE id = :id AND assigned_to = :uid");
    $proj->execute([':id' => $pid, ':uid' => $user_id]);
    $pdata = $proj->fetch();
    if ($pdata) {
        $report_text = filter_input(INPUT_POST, 'report_text', FILTER_SANITIZE_SPECIAL_CHARS);
        $estimated_hours = floatval($_POST['estimated_hours']);
        $report_file = '';
        if (isset($_FILES['report_file']) && $_FILES['report_file']['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['report_file']['name'], PATHINFO_EXTENSION);
            $fname = 'project_' . $pid . '_' . time() . '.' . $ext;
            $dest = __DIR__ . '/uploads/projects/' . $fname;
            if (move_uploaded_file($_FILES['report_file']['tmp_name'], $dest)) {
                $report_file = 'uploads/projects/' . $fname;
            }
        }
        $db->prepare("UPDATE projects SET report_text=:rt, report_file=:rf, estimated_hours=:eh, actual_hours=:eh, status='completed', completed_at=datetime('now','localtime') WHERE id=:id")
            ->execute([':rt' => $report_text, ':rf' => $report_file, ':eh' => $estimated_hours, ':id' => $pid]);
        $_SESSION['prog_dash_msg'] = 'تم إرسال تقرير الإنجاز. في انتظار مراجعة المدير';
    }
    header('Location: programmer_dashboard.php');
    exit;
}

// Add meeting result
if (isset($_POST['add_meeting'])) {
    $pid = intval($_POST['project_id']);
    $proj = $db->prepare("SELECT * FROM projects WHERE id = :id AND assigned_to = :uid");
    $proj->execute([':id' => $pid, ':uid' => $user_id]);
    $pdata = $proj->fetch();
    if ($pdata) {
        $meeting_date = $_POST['meeting_date'];
        $meeting_result = filter_input(INPUT_POST, 'meeting_result', FILTER_SANITIZE_SPECIAL_CHARS);
        $notes = filter_input(INPUT_POST, 'meeting_notes', FILTER_SANITIZE_SPECIAL_CHARS);
        $recording_path = '';
        if (isset($_FILES['meeting_recording']) && $_FILES['meeting_recording']['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['meeting_recording']['name'], PATHINFO_EXTENSION);
            $fname = 'meeting_' . $pid . '_' . time() . '.' . $ext;
            $dest = __DIR__ . '/uploads/meetings/' . $fname;
            if (!is_dir(__DIR__ . '/uploads/meetings')) mkdir(__DIR__ . '/uploads/meetings', 0777, true);
            if (move_uploaded_file($_FILES['meeting_recording']['tmp_name'], $dest)) {
                $recording_path = 'uploads/meetings/' . $fname;
            }
        }
        $db->prepare("INSERT INTO meeting_results (project_id, programmer_id, meeting_date, meeting_result, recording_path, notes) VALUES (:pid, :uid, :md, :mr, :rp, :mn)")
            ->execute([':pid' => $pid, ':uid' => $user_id, ':md' => $meeting_date, ':mr' => $meeting_result, ':rp' => $recording_path, ':mn' => $notes]);
        $_SESSION['prog_dash_msg'] = 'تم إضافة نتيجة الاجتماع بنجاح';
    }
    header('Location: programmer_dashboard.php?project=' . $pid);
    exit;
}

if (isset($_POST['delete_meeting'])) {
    $mid = intval($_POST['meeting_id']);
    $meet = $db->prepare("SELECT * FROM meeting_results WHERE id = :id AND programmer_id = :uid");
    $meet->execute([':id' => $mid, ':uid' => $user_id]);
    $mdata = $meet->fetch();
    if ($mdata) {
        $db->prepare("DELETE FROM meeting_results WHERE id = :id")->execute([':id' => $mid]);
        header('Location: programmer_dashboard.php?project=' . $mdata['project_id']);
        exit;
    }
    header('Location: programmer_dashboard.php');
    exit;
}

$view_project = isset($_GET['project']) ? intval($_GET['project']) : 0;

if ($can_browse_all) {
    $my_projects = $db->query("SELECT p.*, c.name as client_name, c.company FROM projects p JOIN crm_clients c ON c.id = p.client_id ORDER BY p.id DESC")->fetchAll();
} else {
    $stmt = $db->prepare("SELECT p.*, c.name as client_name, c.company FROM projects p JOIN crm_clients c ON c.id = p.client_id WHERE p.assigned_to = :uid ORDER BY p.id DESC");
    $stmt->execute([':uid' => $user_id]);
    $my_projects = $stmt->fetchAll();
}

if ($can_browse_all) {
    $unassigned = $db->query("SELECT p.*, c.name as client_name, c.company FROM projects p JOIN crm_clients c ON c.id = p.client_id WHERE p.assigned_to IS NULL AND p.status = 'pending' ORDER BY p.id DESC")->fetchAll();
} else {
    $unassigned = [];
}

require_once 'header.php';
?>

<div class="container" style="margin-top: 120px; margin-bottom: 60px;">
    <div class="admin-title-section">
        <div>
            <h2 class="admin-page-title"><i class="fa-solid fa-laptop-code"></i> لوحة المبرمج</h2>
            <p style="color: var(--text-muted);">مرحباً، <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong> - متابعة المشاريع المسندة إليك</p>
        </div>
    </div>

    <?php if (isset($_SESSION['prog_dash_msg'])): ?>
        <div class="alert alert-success" style="padding: 12px; font-size: 14px; margin-bottom: 20px;"><?php echo $_SESSION['prog_dash_msg']; unset($_SESSION['prog_dash_msg']); ?></div>
    <?php endif; ?>

    <?php if ($view_project):
        $proj = $db->prepare("SELECT p.*, c.name as client_name, c.company, c.phone as client_phone, u.username as assigner_name 
            FROM projects p JOIN crm_clients c ON c.id = p.client_id LEFT JOIN users u ON u.id = p.assigned_by WHERE p.id = :id");
        $proj->execute([':id' => $view_project]);
        $proj = $proj->fetch();
        $project_error = (!$proj || (!$can_browse_all && $proj['assigned_to'] != $user_id));

        if ($project_error):
            echo '<div class="alert alert-error">المشروع غير موجود أو غير مسند إليك</div>';
        else:
            $pflows = $db->prepare("SELECT * FROM project_flows WHERE project_id = :pid ORDER BY stage_order ASC");
            $pflows->execute([':pid' => $view_project]);
            $pflows = $pflows->fetchAll();
    ?>
        <div style="margin-bottom: 20px;">
            <a href="programmer_dashboard.php" class="cta-btn btn-ghost" style="padding: 8px 16px;"><i class="fa-solid fa-arrow-right"></i> العودة</a>
        </div>

        <div class="glass" style="padding: 25px; margin-bottom: 25px;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 15px;">
                <div>
                    <h3 style="font-size: 22px; font-weight: 800;"><?php echo htmlspecialchars($proj['name']); ?></h3>
                    <p style="color: var(--text-muted); font-size: 14px; margin-top: 5px;">
                        <i class="fa-solid fa-user"></i> <?php echo htmlspecialchars($proj['client_name']); ?>
                        <?php if ($proj['company']): ?> &mdash; <?php echo htmlspecialchars($proj['company']); endif; ?>
                        <?php if ($proj['client_phone']): ?> &mdash; <i class="fa-solid fa-phone"></i> <?php echo htmlspecialchars($proj['client_phone']); endif; ?>
                    </p>
                    <?php if ($proj['description']): ?>
                        <p style="margin-top: 10px; font-size: 14px; color: var(--text-muted);"><?php echo nl2br(htmlspecialchars($proj['description'])); ?></p>
                    <?php endif; ?>
                </div>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <span class="badge <?php
                        $ps = ['pending'=>'badge-pending','in_progress'=>'badge-inprogress','completed'=>'badge-completed'];
                        echo $ps[$proj['status']] ?? 'badge-pending';
                    ?>"><?php echo ['pending'=>'معلق','in_progress'=>'قيد التنفيذ','completed'=>'مكتمل'][$proj['status']] ?? $proj['status']; ?></span>
                </div>
            </div>

            <?php if ($proj['assigned_to'] == $user_id && !$proj['is_accepted']): ?>
                <div style="margin-top: 15px; padding: 15px; background: rgba(0,240,255,0.05); border-radius: 10px; border: 1px dashed var(--primary);">
                    <p style="font-size: 14px; margin-bottom: 10px;"><i class="fa-solid fa-info-circle" style="color: var(--primary);"></i> تم إسناد هذا المشروع إليك. يرجى قبوله لبدء العمل.</p>
                    <a href="?accept_project=<?php echo $proj['id']; ?>" class="cta-btn" style="padding: 10px 25px;">
                        <i class="fa-solid fa-check"></i> قبول المشروع
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($proj['is_accepted']): ?>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 25px;">
            <div class="glass" style="padding: 20px;">
                <h4 style="font-size: 16px; font-weight: 700; margin-bottom: 15px; color: var(--accent);"><i class="fa-solid fa-diagram-project"></i> تدفق العمل (Flow)</h4>
                <form action="programmer_dashboard.php" method="POST" style="display:flex; gap: 10px; margin-bottom: 20px;">
                    <input type="hidden" name="project_id" value="<?php echo $proj['id']; ?>">
                    <input type="text" name="stage_name" placeholder="اسم المرحلة" required style="flex:1; padding: 8px 12px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--bg-card); color: var(--text-main);">
                    <button type="submit" name="add_flow" class="cta-btn" style="padding: 8px 16px; font-size: 13px;"><i class="fa-solid fa-plus"></i></button>
                </form>

                <?php if (empty($pflows)): ?>
                    <p style="color: var(--text-muted); font-size: 13px; text-align: center; padding: 20px;">أضف المراحل التي ستمر بها في هذا المشروع</p>
                <?php else: ?>
                    <?php foreach ($pflows as $i => $f): ?>
                        <div style="display: flex; gap: 12px; margin-bottom: 15px; position: relative;">
                            <?php if ($i < count($pflows) - 1): ?>
                                <div style="position: absolute; right: 14px; top: 34px; bottom: -15px; width: 2px; background: var(--border-color); z-index: 0;"></div>
                            <?php endif; ?>
                            <div style="position: relative; z-index: 1;">
                                <a href="?toggle_pflow=<?php echo $f['id']; ?>&project=<?php echo $proj['id']; ?>" style="display: flex; width: 30px; height: 30px; border-radius: 50%; background: <?php echo $f['is_completed'] ? 'var(--success)' : 'var(--bg-card)'; ?>; border: 2px solid <?php echo $f['is_completed'] ? 'var(--success)' : 'var(--primary)'; ?>; align-items: center; justify-content: center; color: <?php echo $f['is_completed'] ? '#fff' : 'var(--text-muted)'; ?>; text-decoration: none; font-size: 13px;">
                                    <?php echo $f['is_completed'] ? '<i class="fa-solid fa-check"></i>' : ($i + 1); ?>
                                </a>
                            </div>
                            <div style="flex: 1; padding: 10px 14px; border: 1px solid <?php echo $f['is_completed'] ? 'rgba(16,185,129,0.3)' : 'var(--border-color)'; ?>; border-radius: 8px; background: <?php echo $f['is_completed'] ? 'rgba(16,185,129,0.05)' : 'rgba(255,255,255,0.02)'; ?>;">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <strong style="font-size: 14px; <?php echo $f['is_completed'] ? 'color: var(--success);' : ''; ?>"><?php echo htmlspecialchars($f['stage_name']); ?></strong>
                                    <form action="programmer_dashboard.php" method="POST" style="display:inline;">
                                        <input type="hidden" name="flow_id" value="<?php echo $f['id']; ?>">
                                        <button type="submit" name="delete_pflow" class="action-btn btn-danger" style="border:none; background:none; cursor:pointer; font-size: 12px;"><i class="fa-solid fa-xmark"></i></button>
                                    </form>
                                </div>
                                <?php
                                $ptasks = $db->prepare("SELECT * FROM project_tasks WHERE flow_id = :fid ORDER BY id ASC");
                                $ptasks->execute([':fid' => $f['id']]);
                                $ptasks = $ptasks->fetchAll();
                                ?>
                                <div style="margin-top: 8px; padding-top: 8px; border-top: 1px solid var(--border-color);">
                                    <?php foreach ($ptasks as $t): ?>
                                        <div style="display: flex; align-items: center; gap: 8px; padding: 3px 0; font-size: 13px;">
                                            <a href="?toggle_ptask=<?php echo $t['id']; ?>&project=<?php echo $proj['id']; ?>" style="text-decoration: none; color: <?php echo $t['is_done'] ? 'var(--success)' : 'var(--text-muted)'; ?>;">
                                                <i class="fa-regular <?php echo $t['is_done'] ? 'fa-circle-check' : 'fa-circle'; ?>"></i>
                                            </a>
                                            <span style="flex: 1; <?php echo $t['is_done'] ? 'text-decoration: line-through; color: var(--text-muted);' : ''; ?>"><?php echo htmlspecialchars($t['task_text']); ?></span>
                                            <form action="programmer_dashboard.php" method="POST" style="display:inline;">
                                                <input type="hidden" name="task_id" value="<?php echo $t['id']; ?>">
                                                <button type="submit" name="delete_ptask" class="action-btn btn-danger" style="border:none; background:none; cursor:pointer; font-size: 11px;"><i class="fa-solid fa-xmark"></i></button>
                                            </form>
                                        </div>
                                    <?php endforeach; ?>
                                    <form action="programmer_dashboard.php" method="POST" style="display:flex; gap: 6px; margin-top: 6px;">
                                        <input type="hidden" name="flow_id" value="<?php echo $f['id']; ?>">
                                        <input type="text" name="task_text" placeholder="إضافة مهمة..." style="flex:1; padding: 4px 8px; font-size: 12px; border: 1px dashed var(--border-color); border-radius: 6px; background: transparent; color: var(--text-main);">
                                        <button type="submit" name="add_ptask" style="padding: 4px 8px; font-size: 12px; border: none; border-radius: 6px; background: var(--primary); color: #fff; cursor: pointer;"><i class="fa-solid fa-plus"></i></button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="glass" style="padding: 20px;">
                <h4 style="font-size: 16px; font-weight: 700; margin-bottom: 15px; color: var(--success);"><i class="fa-solid fa-flag-checkered"></i> تسليم المشروع</h4>
                <?php if ($proj['status'] === 'completed'): ?>
                    <div style="background: rgba(16,185,129,0.1); border: 1px solid var(--success); border-radius: 10px; padding: 20px; text-align: center;">
                        <i class="fa-solid fa-circle-check" style="font-size: 40px; color: var(--success); margin-bottom: 10px;"></i>
                        <p style="font-size: 16px; font-weight: 700; color: var(--success);">تم تسليم المشروع بنجاح!</p>
                        <?php if ($proj['report_text']): ?>
                            <div style="margin-top: 15px; text-align: right; font-size: 14px; color: var(--text-muted); background: rgba(255,255,255,0.03); padding: 12px; border-radius: 8px;">
                                <strong>التقرير:</strong><br><?php echo nl2br(htmlspecialchars($proj['report_text'])); ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($proj['estimated_hours']): ?>
                            <p style="margin-top: 10px; font-size: 14px; color: var(--text-muted);"><i class="fa-solid fa-clock"></i> الوقت المستغرق: <strong><?php echo $proj['estimated_hours']; ?> ساعة</strong></p>
                        <?php endif; ?>
                        <?php if ($proj['report_file']): ?>
                            <a href="<?php echo $proj['report_file']; ?>" class="cta-btn btn-ghost" style="margin-top: 15px; display: inline-block;" download><i class="fa-solid fa-download"></i> تحميل ملف المشروع</a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <p style="color: var(--text-muted); font-size: 13px; margin-bottom: 15px;">بعد الانتهاء من المشروع، أرسل تقرير الإنجاز ورفع ملف المشروع للمراجعة.</p>
                    <form action="programmer_dashboard.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="project_id" value="<?php echo $proj['id']; ?>">
                        <div class="form-group" style="margin-bottom: 12px;">
                            <label style="font-size: 13px;">تقرير الإنجاز *</label>
                            <textarea name="report_text" required style="width:100%; min-height: 100px;" placeholder="اكتب تقريراً مفصلاً عما تم إنجازه في المشروع..."></textarea>
                        </div>
                        <div class="form-group" style="margin-bottom: 12px;">
                            <label style="font-size: 13px;">رفع ملف المشروع (zip, pdf, إلخ)</label>
                            <input type="file" name="report_file" style="width:100%; padding: 8px;">
                        </div>
                        <div class="form-group" style="margin-bottom: 15px;">
                            <label style="font-size: 13px;">الوقت المستغرق (ساعات) *</label>
                            <input type="number" name="estimated_hours" step="0.5" min="0.5" required style="width:100%;" placeholder="مثال: 40">
                        </div>
                        <button type="submit" name="submit_complete" class="cta-btn" style="width:100%;"><i class="fa-solid fa-paper-plane"></i> تسليم المشروع للمراجعة</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; // is_accepted ?>
        
        <?php if ($proj['is_accepted']): ?>
        <!-- Meeting Results Section -->
        <div class="glass" style="padding: 20px; margin-top: 25px;">
            <h4 style="font-size: 16px; font-weight: 700; margin-bottom: 15px; color: var(--accent);"><i class="fa-solid fa-handshake"></i> نتائج الاجتماعات والتسجيلات</h4>
            
            <!-- Add Meeting Form -->
            <div style="margin-bottom: 20px; padding: 15px; background: rgba(255,255,255,0.02); border-radius: 10px; border: 1px dashed var(--border-color);">
                <h5 style="font-size: 14px; margin-bottom: 12px; color: var(--primary);"><i class="fa-solid fa-plus-circle"></i> إضافة نتيجة اجتماع</h5>
                <form action="programmer_dashboard.php" method="POST" enctype="multipart/form-data" style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <input type="hidden" name="project_id" value="<?php echo $proj['id']; ?>">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="font-size: 12px;">تاريخ الاجتماع *</label>
                        <input type="datetime-local" name="meeting_date" required style="width:100%; padding: 8px; border: 1px solid var(--border-color); border-radius: 6px; background: var(--bg-card); color: var(--text-main);">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="font-size: 12px;">رفع تسجيل (صوتي/فيديو)</label>
                        <input type="file" name="meeting_recording" accept="audio/*,video/*" style="width:100%; padding: 8px; font-size: 12px;">
                    </div>
                    <div class="form-group" style="margin-bottom: 0; grid-column: 1 / -1;">
                        <label style="font-size: 12px;">نتيجة الاجتماع *</label>
                        <textarea name="meeting_result" required style="width:100%; min-height: 80px; padding: 8px; border: 1px solid var(--border-color); border-radius: 6px; background: var(--bg-card); color: var(--text-main);" placeholder="اكتب ملخص ما تم الاتفاق عليه في الاجتماع..."></textarea>
                    </div>
                    <div class="form-group" style="margin-bottom: 0; grid-column: 1 / -1;">
                        <label style="font-size: 12px;">ملاحظات إضافية</label>
                        <textarea name="meeting_notes" style="width:100%; min-height: 60px; padding: 8px; border: 1px solid var(--border-color); border-radius: 6px; background: var(--bg-card); color: var(--text-main);" placeholder="أي ملاحظات أو مهام ناتجة عن الاجتماع..."></textarea>
                    </div>
                    <div style="grid-column: 1 / -1; display: flex; justify-content: flex-end;">
                        <button type="submit" name="add_meeting" class="cta-btn" style="padding: 8px 20px; font-size: 13px;"><i class="fa-solid fa-save"></i> حفظ نتيجة الاجتماع</button>
                    </div>
                </form>
            </div>
            
            <!-- Meeting Results List -->
            <?php
            $meetings = $db->prepare("SELECT * FROM meeting_results WHERE project_id = :pid ORDER BY meeting_date DESC");
            $meetings->execute([':pid' => $proj['id']]);
            $meetings = $meetings->fetchAll();
            ?>
            <?php if (empty($meetings)): ?>
                <p style="color: var(--text-muted); text-align: center; padding: 20px;">لا توجد نتائج اجتماعات مسجلة لهذا المشروع</p>
            <?php else: ?>
                <div style="display: flex; flex-direction: column; gap: 12px;">
                    <?php foreach ($meetings as $m): ?>
                    <div style="padding: 15px; border: 1px solid var(--border-color); border-radius: 10px; background: rgba(255,255,255,0.02);">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px;">
                            <div>
                                <strong style="color: var(--primary);"><?php echo date('Y-m-d H:i', strtotime($m['meeting_date'])); ?></strong>
                                <?php if ($m['recording_path']): ?>
                                    <span class="badge badge-inprogress" style="margin-right: 8px; font-size: 11px;"><i class="fa-solid fa-microphone"></i> يوجد تسجيل</span>
                                <?php endif; ?>
                            </div>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="meeting_id" value="<?php echo $m['id']; ?>">
                                <button type="submit" name="delete_meeting" class="action-btn btn-danger" style="padding: 4px 8px; font-size: 11px;" onclick="return confirm('هل أنت متأكد من الحذف؟')"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </div>
                        <div style="font-size: 13px; color: var(--text-main); line-height: 1.6; margin-bottom: 8px;">
                            <strong>النتيجة:</strong> <?php echo nl2br(htmlspecialchars($m['meeting_result'])); ?>
                        </div>
                        <?php if ($m['notes']): ?>
                            <div style="font-size: 12px; color: var(--text-muted); background: rgba(255,255,255,0.03); padding: 8px; border-radius: 6px; margin-bottom: 8px;">
                                <strong>ملاحظات:</strong> <?php echo nl2br(htmlspecialchars($m['notes'])); ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($m['recording_path']): ?>
                            <div style="display: flex; gap: 10px; align-items: center;">
                                <audio controls style="width: 100%; max-width: 400px;" preload="metadata">
                                    <source src="<?php echo $m['recording_path']; ?>" type="audio/mpeg">
                                    متصفحك لا يدعم تشغيل الصوت.
                                </audio>
                                <a href="<?php echo $m['recording_path']; ?>" target="_blank" class="action-btn btn-ghost" style="padding: 4px 10px; font-size: 11px; white-space: nowrap;"><i class="fa-solid fa-download"></i> تحميل</a>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    <?php
        endif; // project_error else
    else: // view_project else ?>
        <div class="stats-grid" style="margin-bottom: 25px;">
            <?php
            $total = count($my_projects);
            $in_progress = 0; $completed = 0; $pending = 0;
            foreach ($my_projects as $p) {
                if ($p['status'] === 'in_progress') $in_progress++;
                elseif ($p['status'] === 'completed') $completed++;
                else $pending++;
            }
            ?>
            <div class="stat-card glass">
                <div class="stat-info">
                    <h4>إجمالي المشاريع</h4>
                    <p><?php echo $total; ?></p>
                </div>
                <div class="stat-icon" style="background: rgba(255,255,255,0.05); color: #fff;"><i class="fa-solid fa-briefcase"></i></div>
            </div>
            <div class="stat-card glass">
                <div class="stat-info">
                    <h4>قيد التنفيذ</h4>
                    <p style="color: var(--primary);"><?php echo $in_progress; ?></p>
                </div>
                <div class="stat-icon" style="background: rgba(0,240,255,0.1); color: var(--primary);"><i class="fa-solid fa-spinner"></i></div>
            </div>
            <div class="stat-card glass">
                <div class="stat-info">
                    <h4>مكتمل</h4>
                    <p style="color: var(--success);"><?php echo $completed; ?></p>
                </div>
                <div class="stat-icon" style="background: rgba(16,185,129,0.1); color: var(--success);"><i class="fa-solid fa-circle-check"></i></div>
            </div>
            <div class="stat-card glass">
                <div class="stat-info">
                    <h4>معلق</h4>
                    <p style="color: var(--text-muted);"><?php echo $pending; ?></p>
                </div>
                <div class="stat-icon" style="background: rgba(245,158,11,0.1); color: var(--warning);"><i class="fa-solid fa-clock"></i></div>
            </div>
        </div>

        <?php if ($can_browse_all && !empty($unassigned)): ?>
        <div class="glass" style="padding: 20px; margin-bottom: 25px;">
            <h4 style="font-size: 16px; font-weight: 700; margin-bottom: 15px; color: var(--accent);"><i class="fa-solid fa-binoculars"></i> مشاريع متاحة للقبول</h4>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 15px;">
                <?php foreach ($unassigned as $up): ?>
                    <div style="padding: 15px; border: 1px solid var(--border-color); border-radius: 10px; cursor: pointer;" onclick="window.location='?project=<?php echo $up['id']; ?>'">
                        <strong><?php echo htmlspecialchars($up['name']); ?></strong>
                        <p style="font-size: 12px; color: var(--text-muted); margin-top: 5px;">
                            <i class="fa-solid fa-user"></i> <?php echo htmlspecialchars($up['client_name']); ?>
                        </p>
                        <?php if ($up['description']): ?>
                            <p style="font-size: 12px; color: var(--text-muted); margin-top: 5px;"><?php echo htmlspecialchars(mb_substr($up['description'], 0, 100)); ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="glass" style="padding: 20px;">
            <h4 style="font-size: 16px; font-weight: 700; margin-bottom: 15px; color: var(--primary);"><i class="fa-solid fa-list"></i> المشاريع الخاصة بي</h4>
            <?php if (empty($my_projects)): ?>
                <p style="color: var(--text-muted); font-size: 13px; text-align: center; padding: 30px;">لا توجد مشاريع مسندة إليك حتى الآن</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>اسم المشروع</th>
                                <th>العميل</th>
                                <th>الحالة</th>
                                <th>مقبول</th>
                                <th>تم التسليم</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($my_projects as $i => $p): ?>
                                <tr>
                                    <td><?php echo $i + 1; ?></td>
                                    <td><strong><?php echo htmlspecialchars($p['name']); ?></strong></td>
                                    <td style="font-size: 13px;"><?php echo htmlspecialchars($p['client_name']); ?></td>
                                    <td>
                                        <span class="badge <?php
                                            $ps = ['pending'=>'badge-pending','in_progress'=>'badge-inprogress','completed'=>'badge-completed'];
                                            echo $ps[$p['status']] ?? 'badge-pending';
                                        ?>"><?php echo ['pending'=>'معلق','in_progress'=>'قيد التنفيذ','completed'=>'مكتمل'][$p['status']] ?? $p['status']; ?></span>
                                    </td>
                                    <td><?php echo $p['is_accepted'] ? '<span style="color: var(--success);"><i class="fa-solid fa-check"></i></span>' : '<span style="color: var(--text-muted);"><i class="fa-solid fa-clock"></i></span>'; ?></td>
                                    <td><?php echo $p['completed_at'] ? date('Y-m-d', strtotime($p['completed_at'])) : '-'; ?></td>
                                    <td><a href="?project=<?php echo $p['id']; ?>" class="action-btn"><i class="fa-solid fa-eye"></i> فتح</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; // view_project ?>
</div>

<?php require_once 'footer.php'; ?>
