<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'programmer') {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Get permissions
$pp = $db->prepare("SELECT * FROM programmer_permissions WHERE user_id = :uid");
$pp->execute([':uid' => $user_id]);
$perm = $pp->fetch();
$can_browse_all = $perm && $perm['can_browse_all'];

// Handle status update
if (isset($_POST['update_status'])) {
    $id = intval($_POST['request_id']);
    $status = $_POST['status'];
    $notes = filter_input(INPUT_POST, 'dev_notes', FILTER_SANITIZE_SPECIAL_CHARS);
    
    $stmt = $db->prepare("SELECT * FROM website_requests WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $req = $stmt->fetch();
    
    if ($req && ($can_browse_all || $req['assigned_to'] == $user_id)) {
        $update = "UPDATE website_requests SET status = :status, dev_notes = :notes, updated_at = datetime('now','localtime')";
        if ($status === 'in_progress' && !$req['started_at']) {
            $update .= ", started_at = datetime('now','localtime')";
        } elseif ($status === 'completed' && !$req['completed_at']) {
            $update .= ", completed_at = datetime('now','localtime'), actual_hours = COALESCE(actual_hours, estimated_hours)";
        }
        $update .= " WHERE id = :id";
        $db->prepare($update)->execute([':status' => $status, ':notes' => $notes, ':id' => $id]);
        $_SESSION['dev_msg'] = 'تم تحديث حالة الطلب';
    }
    header('Location: programmer_website_requests.php');
    exit;
}

// Filters
$status_filter = $_GET['status'] ?? '';
$type_filter = $_GET['type'] ?? '';
$search = $_GET['search'] ?? '';

$where = "WHERE 1=1";
$params = [];

if (!$can_browse_all) {
    $where .= " AND (wr.assigned_to = :uid OR wr.assigned_to IS NULL)";
    $params[':uid'] = $user_id;
}
if ($status_filter) {
    $where .= " AND wr.status = :status";
    $params[':status'] = $status_filter;
}
if ($type_filter) {
    $where .= " AND wr.project_type = :type";
    $params[':type'] = $type_filter;
}
if ($search) {
    $where .= " AND (c.name LIKE :search OR c.company LIKE :search OR wr.project_type LIKE :search OR wr.description LIKE :search)";
    $params[':search'] = "%$search%";
}

$sql = "SELECT wr.*, c.name as client_name, c.company, c.phone as client_phone, c.email as client_email,
               u.username as programmer_name,
               au.username as assigned_by_name
        FROM website_requests wr
        JOIN crm_clients c ON c.id = wr.client_id
        LEFT JOIN users u ON u.id = wr.assigned_to
        LEFT JOIN users au ON au.id = wr.assigned_by
        $where
        ORDER BY 
            CASE wr.priority WHEN 4 THEN 1 WHEN 3 THEN 2 WHEN 2 THEN 3 ELSE 4 END,
            wr.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();

// Get stats
$stats_sql = "SELECT status, COUNT(*) as cnt FROM website_requests $where GROUP BY status";
$stats_stmt = $db->prepare($stats_sql);
$stats_stmt->execute($params);
$stats = $stats_stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Get project types for filter
$types = $db->query("SELECT DISTINCT project_type FROM website_requests WHERE project_type IS NOT NULL ORDER BY project_type")->fetchAll(PDO::FETCH_COLUMN);

require_once 'header.php';
?>

<div class="container" style="margin-top: 120px; margin-bottom: 60px;">
    <div class="admin-title-section">
        <div>
            <h2 class="admin-page-title"><i class="fa-solid fa-globe"></i> طلبات تطوير المواقع</h2>
            <p style="color: var(--text-muted);">متابعة طلبات العملاء لتطوير مواقع وأنظمة الويب</p>
        </div>
    </div>

    <?php if (isset($_SESSION['dev_msg'])): ?>
        <div class="alert alert-success" style="margin-bottom: 20px;"><?php echo $_SESSION['dev_msg']; unset($_SESSION['dev_msg']); ?></div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stats-grid" style="margin-bottom: 25px;">
        <div class="stat-card glass">
            <div class="stat-info">
                <h4>إجمالي الطلبات</h4>
                <p style="font-size: 24px; font-weight: 800; color: var(--primary);"><?php echo array_sum($stats); ?></p>
            </div>
            <div class="stat-icon" style="background: rgba(0,240,255,0.1); color: var(--primary);"><i class="fa-solid fa-globe"></i></div>
        </div>
        <div class="stat-card glass">
            <div class="stat-info">
                <h4>جديدة</h4>
                <p style="font-size: 24px; font-weight: 800; color: var(--info);"><?php echo $stats['new'] ?? 0; ?></p>
            </div>
            <div class="stat-icon" style="background: rgba(59,130,246,0.1); color: var(--info);"><i class="fa-solid fa-plus-circle"></i></div>
        </div>
        <div class="stat-card glass">
            <div class="stat-info">
                <h4>قيد المراجعة</h4>
                <p style="font-size: 24px; font-weight: 800; color: var(--warning);"><?php echo $stats['under_review'] ?? 0; ?></p>
            </div>
            <div class="stat-icon" style="background: rgba(245,158,11,0.1); color: var(--warning);"><i class="fa-solid fa-search"></i></div>
        </div>
        <div class="stat-card glass">
            <div class="stat-info">
                <h4>قيد التنفيذ</h4>
                <p style="font-size: 24px; font-weight: 800; color: var(--primary);"><?php echo $stats['in_progress'] ?? 0; ?></p>
            </div>
            <div class="stat-icon" style="background: rgba(0,240,255,0.1); color: var(--primary);"><i class="fa-solid fa-code"></i></div>
        </div>
        <div class="stat-card glass">
            <div class="stat-info">
                <h4>قيد المراجعة</h4>
                <p style="font-size: 24px; font-weight: 800; color: var(--accent);"><?php echo $stats['review'] ?? 0; ?></p>
            </div>
            <div class="stat-icon" style="background: rgba(255,183,0,0.1); color: var(--accent);"><i class="fa-solid fa-eye"></i></div>
        </div>
        <div class="stat-card glass">
            <div class="stat-info">
                <h4>مكتملة</h4>
                <p style="font-size: 24px; font-weight: 800; color: var(--success);"><?php echo $stats['completed'] ?? 0; ?></p>
            </div>
            <div class="stat-icon" style="background: rgba(16,185,129,0.1); color: var(--success);"><i class="fa-solid fa-check-double"></i></div>
        </div>
    </div>

    <!-- Filters -->
    <div class="glass" style="padding: 20px; margin-bottom: 25px;">
        <form method="GET" style="display: flex; flex-wrap: wrap; gap: 15px; align-items: flex-end;">
            <div style="flex: 1; min-width: 200px;">
                <label style="font-size: 12px; color: var(--text-muted); display: block; margin-bottom: 5px;">البحث</label>
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="عميل، شركة، نوع المشروع، وصف..." style="width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--bg-card); color: var(--text-main);">
            </div>
            <div style="min-width: 150px;">
                <label style="font-size: 12px; color: var(--text-muted); display: block; margin-bottom: 5px;">الحالة</label>
                <select name="status" style="width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--bg-card); color: var(--text-main);">
                    <option value="">جميع الحالات</option>
                    <option value="new" <?php echo $status_filter==='new'?'selected':''; ?>>جديدة</option>
                    <option value="under_review" <?php echo $status_filter==='under_review'?'selected':''; ?>>قيد المراجعة</option>
                    <option value="assigned" <?php echo $status_filter==='assigned'?'selected':''; ?>>مُسندة</option>
                    <option value="in_progress" <?php echo $status_filter==='in_progress'?'selected':''; ?>>قيد التنفيذ</option>
                    <option value="review" <?php echo $status_filter==='review'?'selected':''; ?>>قيد المراجعة</option>
                    <option value="completed" <?php echo $status_filter==='completed'?'selected':''; ?>>مكتملة</option>
                    <option value="cancelled" <?php echo $status_filter==='cancelled'?'selected':''; ?>>ملغية</option>
                </select>
            </div>
            <div style="min-width: 150px;">
                <label style="font-size: 12px; color: var(--text-muted); display: block; margin-bottom: 5px;">نوع المشروع</label>
                <select name="type" style="width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--bg-card); color: var(--text-main);">
                    <option value="">جميع الأنواع</option>
                    <?php foreach ($types as $t): ?>
                        <option value="<?php echo htmlspecialchars($t); ?>" <?php echo $type_filter===$t?'selected':''; ?>><?php echo htmlspecialchars($t); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="cta-btn" style="padding: 10px 20px;"><i class="fa-solid fa-filter"></i> تصفية</button>
            <a href="programmer_website_requests.php" class="cta-btn btn-ghost" style="padding: 10px 20px;"><i class="fa-solid fa-xmark"></i> مسح</a>
        </form>
    </div>

    <!-- Requests Table -->
    <div class="glass" style="padding: 20px;">
        <h4 style="font-size: 16px; font-weight: 700; margin-bottom: 15px; color: var(--primary);"><i class="fa-solid fa-table-list"></i> قائمة طلبات تطوير المواقع</h4>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>العميل</th>
                        <th>نوع المشروع</th>
                        <th>الوصف</th>
                        <th>المميزات</th>
                        <th>التقنيات</th>
                        <th>الميزانية</th>
                        <th>الأولوية</th>
                        <th>الحالة</th>
                        <th>المبرمج</th>
                        <th>التاريخ</th>
                        <th>إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($requests)): ?>
                        <tr>
                            <td colspan="12" style="text-align: center; color: var(--text-muted); padding: 30px;">لا توجد طلبات مطابقة</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($requests as $i => $r): ?>
                        <tr>
                            <td><?php echo $i + 1; ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($r['client_name']); ?></strong>
                                <?php if ($r['company']): ?><br><span style="font-size: 12px; color: var(--text-muted);"><?php echo htmlspecialchars($r['company']); ?></span><?php endif; ?>
                                <?php if ($r['client_phone']): ?><br><span style="font-size: 11px; color: var(--primary);"><i class="fa-solid fa-phone"></i> <?php echo htmlspecialchars($r['client_phone']); ?></span><?php endif; ?>
                            </td>
                            <td>
                                <span class="badge" style="background: var(--bg-card); color: var(--accent); font-size: 12px;">
                                    <?php echo htmlspecialchars($r['project_type'] ?? 'غير محدد'); ?>
                                </span>
                            </td>
                            <td style="max-width: 200px;">
                                <span style="font-size: 13px; color: var(--text-muted);"><?php echo htmlspecialchars(mb_substr($r['description'] ?? '', 0, 100)); ?></span>
                            </td>
                            <td style="max-width: 150px;">
                                <span style="font-size: 12px; color: var(--text-muted);"><?php echo htmlspecialchars(mb_substr($r['features'] ?? '', 0, 80)); ?></span>
                            </td>
                            <td style="max-width: 150px;">
                                <span style="font-size: 12px; color: var(--text-muted);"><?php echo htmlspecialchars(mb_substr($r['tech_stack'] ?? '', 0, 80)); ?></span>
                            </td>
                            <td><?php echo $r['budget_range'] ? htmlspecialchars($r['budget_range']) : '-'; ?></td>
                            <td>
                                <span class="badge <?php 
                                    $p = $r['priority'] ?? 1;
                                    echo $p >= 4 ? 'badge-completed' : ($p >= 3 ? 'badge-inprogress' : ($p >= 2 ? 'badge-pending' : 'badge-pending'));
                                ?>">
                                    <?php echo $p >= 4 ? 'عاجل' : ($p >= 3 ? 'عالية' : ($p >= 2 ? 'متوسطة' : 'منخفضة')); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?php
                                    $s = $r['status'];
                                    $cls = ['new'=>'badge-pending','under_review'=>'badge-inprogress','assigned'=>'badge-inprogress','in_progress'=>'badge-inprogress','review'=>'badge-pending','completed'=>'badge-completed','cancelled'=>'badge-pending'];
                                    echo $cls[$s] ?? 'badge-pending';
                                ?>">
                                    <?php
                                        $st = ['new'=>'جديدة','under_review'=>'قيد المراجعة','assigned'=>'مُسندة','in_progress'=>'قيد التنفيذ','review'=>'قيد المراجعة','completed'=>'مكتملة','cancelled'=>'ملغية'];
                                        echo $st[$s] ?? $s;
                                    ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($r['programmer_name']): ?>
                                    <span style="color: var(--primary);"><?php echo htmlspecialchars($r['programmer_name']); ?></span>
                                <?php else: ?>
                                    <span style="color: var(--text-muted);">—</span>
                                <?php endif; ?>
                            </td>
                            <td style="font-size: 12px; color: var(--text-muted);"><?php echo date('Y-m-d', strtotime($r['created_at'])); ?></td>
                            <td>
                                <button class="action-btn" onclick="openDetailsModal(<?php echo htmlspecialchars(json_encode($r), ENT_QUOTES, 'UTF-8'); ?>)" style="padding: 6px 10px; font-size: 12px;">
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Details Modal -->
<div id="detailsModal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 1000; align-items: center; justify-content: center; padding: 20px;">
    <div class="glass" style="width: 100%; max-width: 900px; max-height: 90vh; overflow-y: auto; padding: 30px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="font-size: 20px; font-weight: 700; color: var(--primary);"><i class="fa-solid fa-globe"></i> تفاصيل طلب الموقع</h3>
            <button onclick="closeDetailsModal()" style="background: none; border: none; font-size: 24px; color: var(--text-muted); cursor: pointer;">&times;</button>
        </div>
        
        <div id="modalContent"></div>
        
        <form method="POST" id="statusForm" style="margin-top: 20px; padding-top: 20px; border-top: 1px solid var(--border-color);">
            <input type="hidden" name="request_id" id="modal_request_id">
            <div style="display: flex; gap: 15px; flex-wrap: wrap; align-items: center; margin-bottom: 15px;">
                <div style="flex: 1; min-width: 200px;">
                    <label style="font-size: 13px; display: block; margin-bottom: 5px;">تغيير الحالة</label>
                    <select name="status" id="modal_status" style="width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--bg-card); color: var(--text-main);">
                        <option value="new">جديدة</option>
                        <option value="under_review">قيد المراجعة</option>
                        <option value="assigned">مُسندة</option>
                        <option value="in_progress">قيد التنفيذ</option>
                        <option value="review">قيد المراجعة (انتظار اعتماد)</option>
                        <option value="completed">مكتملة</option>
                        <option value="cancelled">ملغية</option>
                    </select>
                </div>
                <button type="submit" name="update_status" class="cta-btn" style="padding: 10px 20px;"><i class="fa-solid fa-save"></i> حفظ الحالة</button>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label style="font-size: 13px;">ملاحظات المطور</label>
                <textarea name="dev_notes" id="modal_dev_notes" style="width: 100%; min-height: 100px; padding: 10px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--bg-card); color: var(--text-main);" placeholder="أضف ملاحظات حول التقدم، المشاكل، أو الخطوات التالية..."></textarea>
            </div>
        </form>
    </div>
</div>

<script>
function openDetailsModal(request) {
    document.getElementById('modal_request_id').value = request.id;
    document.getElementById('modal_status').value = request.status;
    document.getElementById('modal_dev_notes').value = request.dev_notes || '';
    
    const priorityLabels = {1: 'منخفضة', 2: 'متوسطة', 3: 'عالية', 4: 'عاجلة'};
    const priorityColors = {1: 'var(--text-muted)', 2: 'var(--warning)', 3: 'var(--primary)', 4: 'var(--danger)'};
    const statusLabels = {
        'new': 'جديدة', 'under_review': 'قيد المراجعة', 'assigned': 'مُسندة',
        'in_progress': 'قيد التنفيذ', 'review': 'قيد المراجعة', 'completed': 'مكتملة', 'cancelled': 'ملغية'
    };
    
    let content = `
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
            <div>
                <h4 style="color: var(--primary); margin-bottom: 10px; font-size: 14px;"><i class="fa-solid fa-user"></i> معلومات العميل</h4>
                <p style="font-size: 18px; font-weight: 700; margin-bottom: 5px;">${request.client_name}</p>
                ${request.company ? `<p style="color: var(--text-muted); font-size: 14px;">${request.company}</p>` : ''}
                ${request.client_phone ? `<p style="font-size: 13px;"><i class="fa-solid fa-phone" style="color: var(--primary);"></i> ${request.client_phone}</p>` : ''}
                ${request.client_email ? `<p style="font-size: 13px;"><i class="fa-solid fa-envelope" style="color: var(--accent);"></i> ${request.client_email}</p>` : ''}
            </div>
            <div>
                <h4 style="color: var(--primary); margin-bottom: 10px; font-size: 14px;"><i class="fa-solid fa-info-circle"></i> تفاصيل الطلب</h4>
                <p><strong>نوع المشروع:</strong> <span style="color: var(--accent);">${request.project_type || 'غير محدد'}</span></p>
                <p><strong>الأولوية:</strong> <span style="color: ${priorityColors[request.priority] || 'var(--text-muted)'}; font-weight: 600;">${priorityLabels[request.priority] || 'منخفضة'}</span></p>
                <p><strong>الحالة:</strong> <span class="badge" style="font-size: 12px;">${statusLabels[request.status] || request.status}</span></p>
                <p><strong>المبرمج:</strong> ${request.programmer_name ? '<span style="color: var(--primary);">' + request.programmer_name + '</span>' : '<span style="color: var(--text-muted);">—</span>'}</p>
                <p><strong>تاريخ الإنشاء:</strong> ${new Date(request.created_at).toLocaleDateString('ar-EG')}</p>
                ${request.started_at ? `<p><strong>تاريخ البدء:</strong> ${new Date(request.started_at).toLocaleDateString('ar-EG')}</p>` : ''}
                ${request.completed_at ? `<p><strong>تاريخ الإنجاز:</strong> ${new Date(request.completed_at).toLocaleDateString('ar-EG')}</p>` : ''}
            </div>
        </div>
        
        <div style="margin-bottom: 15px;">
            <h4 style="color: var(--primary); margin-bottom: 10px; font-size: 14px;"><i class="fa-solid fa-file-lines"></i> الوصف</h4>
            <div style="padding: 15px; background: rgba(255,255,255,0.02); border-radius: 8px; border: 1px solid var(--border-color); white-space: pre-wrap; font-size: 13px; line-height: 1.6;">${request.description || 'لا يوجد وصف'}</div>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
            <div>
                <h4 style="color: var(--primary); margin-bottom: 10px; font-size: 14px;"><i class="fa-solid fa-list-check"></i> المميزات المطلوبة</h4>
                <div style="padding: 15px; background: rgba(255,255,255,0.02); border-radius: 8px; border: 1px solid var(--border-color); white-space: pre-wrap; font-size: 13px; line-height: 1.6;">${request.features || 'غير محدد'}</div>
            </div>
            <div>
                <h4 style="color: var(--primary); margin-bottom: 10px; font-size: 14px;"><i class="fa-solid fa-code"></i> التقنيات المفضلة</h4>
                <div style="padding: 15px; background: rgba(255,255,255,0.02); border-radius: 8px; border: 1px solid var(--border-color); white-space: pre-wrap; font-size: 13px; line-height: 1.6;">${request.tech_stack || 'غير محدد'}</div>
            </div>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
            <div>
                <h4 style="color: var(--primary); margin-bottom: 10px; font-size: 14px;"><i class="fa-solid fa-paintbrush"></i> تفضيلات التصميم</h4>
                <div style="padding: 15px; background: rgba(255,255,255,0.02); border-radius: 8px; border: 1px solid var(--border-color); white-space: pre-wrap; font-size: 13px; line-height: 1.6;">${request.design_preference || 'غير محدد'}</div>
            </div>
            <div>
                <h4 style="color: var(--primary); margin-bottom: 10px; font-size: 14px;"><i class="fa-solid fa-link"></i> مواقع مرجعية</h4>
                <div style="padding: 15px; background: rgba(255,255,255,0.02); border-radius: 8px; border: 1px solid var(--border-color); white-space: pre-wrap; font-size: 13px; line-height: 1.6;">${request.reference_urls || 'لا توجد'}</div>
            </div>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px; margin-bottom: 15px;">
            <div>
                <h4 style="color: var(--primary); margin-bottom: 10px; font-size: 14px;"><i class="fa-solid fa-clock"></i> الجدول الزمني</h4>
                <div style="padding: 15px; background: rgba(255,255,255,0.02); border-radius: 8px; border: 1px solid var(--border-color); font-size: 13px;">${request.timeline || 'غير محدد'}</div>
            </div>
            <div>
                <h4 style="color: var(--primary); margin-bottom: 10px; font-size: 14px;"><i class="fa-solid fa-money-bill"></i> نطاق الميزانية</h4>
                <div style="padding: 15px; background: rgba(255,255,255,0.02); border-radius: 8px; border: 1px solid var(--border-color); font-size: 13px;">${request.budget_range || 'غير محدد'}</div>
            </div>
            <div>
                <h4 style="color: var(--primary); margin-bottom: 10px; font-size: 14px;"><i class="fa-solid fa-hourglass-half"></i> الساعات المتوقعة/ال فعلية</h4>
                <div style="padding: 15px; background: rgba(255,255,255,0.02); border-radius: 8px; border: 1px solid var(--border-color); font-size: 13px;">
                    متوقع: ${request.estimated_hours || '-'} ساعة<br>
                    فعلي: ${request.actual_hours || '-'} ساعة
                </div>
            </div>
        </div>
    `;
    
    document.getElementById('modalContent').innerHTML = content;
    document.getElementById('detailsModal').style.display = 'flex';
}

function closeDetailsModal() {
    document.getElementById('detailsModal').style.display = 'none';
}

document.getElementById('detailsModal').addEventListener('click', function(e) {
    if (e.target === this) closeDetailsModal();
});
</script>

<?php require_once 'footer.php'; ?>