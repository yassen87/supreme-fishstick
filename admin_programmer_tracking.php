<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Handle project time unit update
if (isset($_POST['update_time_unit'])) {
    $pid = intval($_POST['project_id']);
    $time_unit = $_POST['time_unit'] ?? 'hours';
    $estimated_hours = floatval($_POST['estimated_hours'] ?? 0);
    $db->prepare("UPDATE projects SET time_unit = :tu, estimated_hours = :eh WHERE id = :id")
        ->execute([':tu' => $time_unit, ':eh' => $estimated_hours, ':id' => $pid]);
    $_SESSION['admin_msg'] = 'تم تحديث وقت المشروع';
    header('Location: admin_programmer_tracking.php');
    exit;
}

// Handle meeting result approval/review
if (isset($_POST['review_meeting'])) {
    $mid = intval($_POST['meeting_id']);
    $status = $_POST['meeting_status'] ?? 'reviewed';
    // Could add status field to meeting_results later
    $_SESSION['admin_msg'] = 'تم مراجعة نتيجة الاجتماع';
    header('Location: admin_programmer_tracking.php');
    exit;
}

// Get all programmers with their stats
$prog_stmt = $db->query("
    SELECT u.*, 
           COUNT(DISTINCT p.id) as total_projects,
           COUNT(DISTINCT CASE WHEN p.status = 'in_progress' THEN p.id END) as in_progress_projects,
           COUNT(DISTINCT CASE WHEN p.status = 'completed' THEN p.id END) as completed_projects,
           COUNT(DISTINCT CASE WHEN p.status = 'pending' AND p.is_accepted = 0 THEN p.id END) as pending_projects,
           pp.can_auto_accept, pp.can_browse_all
    FROM users u
    LEFT JOIN projects p ON p.assigned_to = u.id
    LEFT JOIN programmer_permissions pp ON pp.user_id = u.id
    WHERE u.role = 'programmer'
    GROUP BY u.id
    ORDER BY u.username
");
$programmers = $prog_stmt->fetchAll();

// Get all projects with details
$proj_stmt = $db->query("
    SELECT p.*, c.name as client_name, c.company, c.phone as client_phone,
           u.username as programmer_name, u.id as programmer_id,
           au.username as assigned_by_name
    FROM projects p
    JOIN crm_clients c ON c.id = p.client_id
    LEFT JOIN users u ON u.id = p.assigned_to
    LEFT JOIN users au ON au.id = p.assigned_by
    ORDER BY p.created_at DESC
");
$all_projects = $proj_stmt->fetchAll();

// Get meeting results
$meet_stmt = $db->query("
    SELECT mr.*, p.name as project_name, u.username as programmer_name
    FROM meeting_results mr
    JOIN projects p ON p.id = mr.project_id
    JOIN users u ON u.id = mr.programmer_id
    ORDER BY mr.meeting_date DESC
");
$meetings = $meet_stmt->fetchAll();

// Get project flows for progress tracking
$flows = $db->query("SELECT * FROM project_flows ORDER BY project_id, stage_order")->fetchAll();
$flow_by_project = [];
foreach ($flows as $f) {
    $flow_by_project[$f['project_id']][] = $f;
}

$tasks = $db->query("SELECT pt.*, pf.project_id FROM project_tasks pt JOIN project_flows pf ON pf.id = pt.flow_id")->fetchAll();
$task_by_flow = [];
foreach ($tasks as $t) {
    $task_by_flow[$t['flow_id']][] = $t;
}

require_once 'header.php';
?>

<div class="container" style="margin-top: 120px; margin-bottom: 60px;">
    <div class="admin-title-section">
        <div>
            <h2 class="admin-page-title"><i class="fa-solid fa-users-cog"></i> متابعة المبرمجين</h2>
            <p style="color: var(--text-muted);">مراقبة تقارير المبرمجين، المشاريع المسندة، ونتائج الاجتماعات</p>
        </div>
    </div>

    <?php if (isset($_SESSION['admin_msg'])): ?>
        <div class="alert alert-success" style="margin-bottom: 20px;"><?php echo $_SESSION['admin_msg']; unset($_SESSION['admin_msg']); ?></div>
    <?php endif; ?>

    <!-- Programmers Overview Cards -->
    <div class="stats-grid" style="margin-bottom: 30px;">
        <?php foreach ($programmers as $prog): ?>
        <div class="stat-card glass" style="padding: 20px; cursor: pointer;" onclick="window.location='?programmer=<?php echo $prog['id']; ?>'">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <h4 style="font-size: 16px; font-weight: 700; margin-bottom: 5px;">
                        <i class="fa-solid fa-user-code" style="color: var(--primary);"></i> <?php echo htmlspecialchars($prog['username']); ?>
                    </h4>
                    <p style="font-size: 12px; color: var(--text-muted);"><?php echo $prog['email']; ?></p>
                    <div style="display: flex; gap: 10px; margin-top: 8px; font-size: 12px;">
                        <span class="badge <?php echo $prog['can_auto_accept'] ? 'badge-completed' : 'badge-pending'; ?>">
                            <i class="fa-solid fa-bolt"></i> <?php echo $prog['can_auto_accept'] ? 'قبول تلقائي' : 'بحاجة موافقة'; ?>
                        </span>
                        <span class="badge <?php echo $prog['can_browse_all'] ? 'badge-inprogress' : 'badge-pending'; ?>">
                            <i class="fa-solid fa-eye"></i> <?php echo $prog['can_browse_all'] ? 'تصفح الكل' : 'مشاريعه فقط'; ?>
                        </span>
                    </div>
                </div>
                <div style="text-align: right;">
                    <div style="font-size: 28px; font-weight: 800; color: var(--primary);"><?php echo $prog['total_projects']; ?></div>
                    <div style="font-size: 11px; color: var(--text-muted);">إجمالي مشاريع</div>
                </div>
            </div>
            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-top: 15px; padding-top: 15px; border-top: 1px solid var(--border-color);">
                <div style="text-align: center;">
                    <div style="font-size: 18px; font-weight: 700; color: var(--warning);"><?php echo $prog['pending_projects']; ?></div>
                    <div style="font-size: 10px; color: var(--text-muted);">معلقة</div>
                </div>
                <div style="text-align: center;">
                    <div style="font-size: 18px; font-weight: 700; color: var(--primary);"><?php echo $prog['in_progress_projects']; ?></div>
                    <div style="font-size: 10px; color: var(--text-muted);">قيد التنفيذ</div>
                </div>
                <div style="text-align: center;">
                    <div style="font-size: 18px; font-weight: 700; color: var(--success);"><?php echo $prog['completed_projects']; ?></div>
                    <div style="font-size: 10px; color: var(--text-muted);">مكتملة</div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if (empty($programmers)): ?>
        <div class="glass" style="padding: 40px; text-align: center; color: var(--text-muted);">
            لا يوجد مبرمجون مسجلون. <a href="admin_programmers.php" class="cta-btn" style="margin-right: 10px;"><i class="fa-solid fa-plus"></i> إضافة مبرمج</a>
        </div>
        <?php endif; ?>
    </div>

    <!-- Projects Table with Time Unit Editing -->
    <div class="glass" style="padding: 20px; margin-bottom: 30px;">
        <h4 style="font-size: 16px; font-weight: 700; margin-bottom: 15px; color: var(--primary);"><i class="fa-solid fa-project-diagram"></i> جميع المشاريع</h4>
        
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>اسم المشروع</th>
                        <th>العميل</th>
                        <th>المبرمج</th>
                        <th>الحالة</th>
                        <th>الوقت المتوقع</th>
                        <th>وحدة الوقت</th>
                        <th>التقدم</th>
                        <th>تاريخ الإنشاء</th>
                        <th>إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($all_projects as $i => $p): 
                        $project_flows = $flow_by_project[$p['id']] ?? [];
                        $total_stages = count($project_flows);
                        $completed_stages = 0;
                        foreach ($project_flows as $fl) {
                            if ($fl['is_completed']) $completed_stages++;
                            $flow_tasks = $task_by_flow[$fl['id']] ?? [];
                            foreach ($flow_tasks as $tk) if ($tk['is_done']) $completed_stages += 0.1; // small weight
                        }
                        $progress = $total_stages > 0 ? round(($completed_stages / $total_stages) * 100) : 0;
                    ?>
                    <tr>
                        <td><?php echo $i + 1; ?></td>
                        <td><strong><?php echo htmlspecialchars($p['name']); ?></strong></td>
                        <td style="font-size: 13px;">
                            <?php echo htmlspecialchars($p['client_name']); ?>
                            <?php if ($p['company']): ?><br><span style="color: var(--text-muted); font-size: 11px;"><?php echo htmlspecialchars($p['company']); ?></span><?php endif; ?>
                        </td>
                        <td>
                            <?php if ($p['programmer_name']): ?>
                                <span style="color: var(--primary);"><?php echo htmlspecialchars($p['programmer_name']); ?></span>
                            <?php else: ?>
                                <span style="color: var(--text-muted);">— غير مسند —</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?php
                                $ps = ['pending'=>'badge-pending','in_progress'=>'badge-inprogress','completed'=>'badge-completed'];
                                echo $ps[$p['status']] ?? 'badge-pending';
                            ?>">
                                <?php echo ['pending'=>'معلق','in_progress'=>'قيد التنفيذ','completed'=>'مكتمل'][$p['status']] ?? $p['status']; ?>
                            </span>
                            <?php if ($p['is_accepted']): ?><span class="badge badge-completed" style="font-size: 10px; margin-right: 5px;"><i class="fa-solid fa-check"></i> مقبول</span><?php endif; ?>
                        </td>
                        <td>
                            <strong><?php echo $p['estimated_hours'] ?? '-'; ?></strong>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo $p['time_unit'] === 'days' ? 'inprogress' : ($p['time_unit'] === 'months' ? 'completed' : 'pending'); ?>">
                                <?php echo ['hours'=>'ساعات','days'=>'أيام','months'=>'شهور'][$p['time_unit']] ?? $p['time_unit']; ?>
                            </span>
                        </td>
                        <td>
                            <div style="width: 100px; height: 6px; background: var(--border-color); border-radius: 3px; overflow: hidden;">
                                <div style="width: <?php echo $progress; ?>%; height: 100%; background: linear-gradient(90deg, var(--primary), var(--accent)); border-radius: 3px; transition: width 0.3s;"></div>
                            </div>
                            <span style="font-size: 11px; color: var(--text-muted);"><?php echo $progress; ?>%</span>
                        </td>
                        <td style="font-size: 12px; color: var(--text-muted);"><?php echo date('Y-m-d', strtotime($p['created_at'])); ?></td>
                        <td>
                            <button class="action-btn" onclick="openTimeModal(<?php echo htmlspecialchars(json_encode($p)); ?>)" style="padding: 6px 10px; font-size: 12px;">
                                <i class="fa-solid fa-clock"></i> تعديل الوقت
                            </button>
                            <a href="?project=<?php echo $p['id']; ?>" class="action-btn" style="padding: 6px 10px; font-size: 12px;"><i class="fa-solid fa-eye"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Meeting Results -->
    <div class="glass" style="padding: 20px;">
        <h4 style="font-size: 16px; font-weight: 700; margin-bottom: 15px; color: var(--accent);"><i class="fa-solid fa-handshake"></i> نتائج اجتماعات المبرمجين</h4>
        <?php if (empty($meetings)): ?>
            <p style="color: var(--text-muted); text-align: center; padding: 30px;">لا توجد نتائج اجتماعات مسجلة</p>
        <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>المشروع</th>
                        <th>المبرمج</th>
                        <th>تاريخ الاجتماع</th>
                        <th>نتيجة الاجتماع</th>
                        <th>التسجيل</th>
                        <th>ملاحظات</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($meetings as $i => $m): ?>
                    <tr>
                        <td><?php echo $i + 1; ?></td>
                        <td><strong><?php echo htmlspecialchars($m['project_name']); ?></strong></td>
                        <td style="color: var(--primary);"><?php echo htmlspecialchars($m['programmer_name']); ?></td>
                        <td style="font-size: 13px;"><?php echo date('Y-m-d H:i', strtotime($m['meeting_date'])); ?></td>
                        <td style="max-width: 300px;">
                            <div style="font-size: 13px;"><?php echo nl2br(htmlspecialchars(mb_substr($m['meeting_result'] ?? '', 0, 200))); ?></div>
                        </td>
                        <td>
                            <?php if ($m['recording_path']): ?>
                                <a href="<?php echo $m['recording_path']; ?>" target="_blank" class="action-btn" style="padding: 4px 8px; font-size: 12px;">
                                    <i class="fa-solid fa-play"></i> تشغيل
                                </a>
                            <?php else: ?>
                                <span style="color: var(--text-muted); font-size: 12px;">—</span>
                            <?php endif; ?>
                        </td>
                        <td style="font-size: 12px; color: var(--text-muted); max-width: 200px;"><?php echo htmlspecialchars(mb_substr($m['notes'] ?? '', 0, 100)); ?></td>
                        <td>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="meeting_id" value="<?php echo $m['id']; ?>">
                                <select name="meeting_status" style="padding: 4px 8px; font-size: 11px; border: 1px solid var(--border-color); border-radius: 6px; background: var(--bg-card); color: var(--text-main);">
                                    <option value="reviewed">تمت المراجعة</option>
                                    <option value="needs_followup">يحتاج متابعة</option>
                                    <option value="approved">معتمد</option>
                                </select>
                                <button type="submit" name="review_meeting" class="action-btn" style="padding: 4px 8px; font-size: 11px; margin-right: 5px;"><i class="fa-solid fa-check"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Time Unit Edit Modal -->
<div id="timeModal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 1000; align-items: center; justify-content: center;">
    <div class="glass" style="width: 100%; max-width: 500px; padding: 30px; margin: 20px;">
        <h3 style="margin-bottom: 20px; color: var(--primary);"><i class="fa-solid fa-clock"></i> تعديل وقت المشروع</h3>
        <form method="POST" id="timeForm">
            <input type="hidden" name="project_id" id="modal_project_id">
            <div class="form-group" style="margin-bottom: 15px;">
                <label>اسم المشروع</label>
                <input type="text" id="modal_project_name" readonly style="width: 100%; padding: 10px; background: rgba(255,255,255,0.05); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-main);">
            </div>
            <div class="form-group" style="margin-bottom: 15px;">
                <label>الوقت المتوقع</label>
                <input type="number" name="estimated_hours" id="modal_estimated_hours" step="0.5" min="0" style="width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--bg-card); color: var(--text-main);">
            </div>
            <div class="form-group" style="margin-bottom: 20px;">
                <label>وحدة الوقت</label>
                <select name="time_unit" id="modal_time_unit" style="width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--bg-card); color: var(--text-main);">
                    <option value="hours">ساعات</option>
                    <option value="days">أيام</option>
                    <option value="months">شهور</option>
                </select>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" onclick="closeTimeModal()" class="cta-btn btn-ghost">إلغاء</button>
                <button type="submit" name="update_time_unit" class="cta-btn"><i class="fa-solid fa-save"></i> حفظ</button>
            </div>
        </form>
    </div>
</div>

<script>
function openTimeModal(project) {
    document.getElementById('modal_project_id').value = project.id;
    document.getElementById('modal_project_name').value = project.name;
    document.getElementById('modal_estimated_hours').value = project.estimated_hours || '';
    document.getElementById('modal_time_unit').value = project.time_unit || 'hours';
    document.getElementById('timeModal').style.display = 'flex';
}
function closeTimeModal() {
    document.getElementById('timeModal').style.display = 'none';
}
document.getElementById('timeModal').addEventListener('click', function(e) {
    if (e.target === this) closeTimeModal();
});
</script>

<?php require_once 'footer.php'; ?>