<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Handle status updates
if (isset($_POST['update_status'])) {
    $id = intval($_POST['request_id']);
    $status = $_POST['status'];
    $notes = filter_input(INPUT_POST, 'notes', FILTER_SANITIZE_SPECIAL_CHARS);
    $db->prepare("UPDATE device_requests SET status = :status, notes = :notes, updated_at = datetime('now', 'localtime') WHERE id = :id")
        ->execute([':status' => $status, ':notes' => $notes, ':id' => $id]);
    $_SESSION['admin_msg'] = 'تم تحديث حالة الطلب';
    header('Location: admin_device_requests.php');
    exit;
}

// Handle assign programmer
if (isset($_POST['assign_programmer'])) {
    $id = intval($_POST['request_id']);
    $assigned_to = intval($_POST['assigned_to']);
    $db->prepare("UPDATE device_requests SET assigned_to = :uid, assigned_by = :by, updated_at = datetime('now', 'localtime') WHERE id = :id")
        ->execute([':uid' => $assigned_to, ':by' => $user_id, ':id' => $id]);
    $_SESSION['admin_msg'] = 'تم إسناد الطلب للمبرمج';
    header('Location: admin_device_requests.php');
    exit;
}

// Handle delete request
if (isset($_POST['delete_request'])) {
    $id = intval($_POST['request_id']);
    $db->prepare("DELETE FROM device_requests WHERE id = :id")->execute([':id' => $id]);
    $_SESSION['admin_msg'] = 'تم حذف الطلب';
    header('Location: admin_device_requests.php');
    exit;
}

// Filters
$status_filter = $_GET['status_filter'] ?? '';
$type_filter = $_GET['type_filter'] ?? '';
$search = $_GET['search'] ?? '';

$where = "WHERE 1=1";
$params = [];

if ($status_filter) {
    $where .= " AND dr.status = :status";
    $params[':status'] = $status_filter;
}
if ($type_filter) {
    $where .= " AND dr.device_type = :type";
    $params[':type'] = $type_filter;
}
if ($search) {
    $where .= " AND (c.name LIKE :search OR c.company LIKE :search OR dr.brand LIKE :search OR dr.model LIKE :search OR dr.serial_numbers LIKE :search)";
    $params[':search'] = "%$search%";
}

// Get requests
$sql = "SELECT dr.*, c.name as client_name, c.company, c.phone as client_phone,
               u.username as programmer_name,
               au.username as assigned_by_name
        FROM device_requests dr
        JOIN crm_clients c ON c.id = dr.client_id
        LEFT JOIN users u ON u.id = dr.assigned_to
        LEFT JOIN users au ON au.id = dr.assigned_by
        $where
        ORDER BY dr.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();

// Get stats
$stats = [
    'total' => $db->query("SELECT COUNT(*) FROM device_requests")->fetchColumn(),
    'pending' => $db->query("SELECT COUNT(*) FROM device_requests WHERE status = 'pending'")->fetchColumn(),
    'approved' => $db->query("SELECT COUNT(*) FROM device_requests WHERE status = 'approved'")->fetchColumn(),
    'delivered' => $db->query("SELECT COUNT(*) FROM device_requests WHERE status IN ('delivered','installed')")->fetchColumn(),
    'cancelled' => $db->query("SELECT COUNT(*) FROM device_requests WHERE status = 'cancelled'")->fetchColumn(),
];

// Get programmers for assignment
$programmers = $db->query("SELECT id, username FROM users WHERE role = 'programmer' ORDER BY username")->fetchAll();

// Get thermal templates
$templates = $db->query("SELECT * FROM thermal_templates ORDER BY is_default DESC, name")->fetchAll();

// Device types for filter
$device_types = $db->query("SELECT DISTINCT device_type FROM device_requests WHERE device_type IS NOT NULL ORDER BY device_type")->fetchAll(PDO::FETCH_COLUMN);

require_once 'header.php';
?>

<div class="container" style="margin-top: 120px; margin-bottom: 60px;">
    <div class="admin-title-section">
        <div>
            <h2 class="admin-page-title"><i class="fa-solid fa-print"></i> طلبات الأجهزة (طابعات، سكانر، فواتير حرارية)</h2>
            <p style="color: var(--text-muted);">إدارة طلبات العملاء للأجهزة مع طباعة القوالب الحرارية</p>
        </div>
    </div>

    <?php if (isset($_SESSION['admin_msg'])): ?>
        <div class="alert alert-success" style="margin-bottom: 20px;"><?php echo $_SESSION['admin_msg']; unset($_SESSION['admin_msg']); ?></div>
    <?php endif; ?>

    <!-- Stats Cards -->
    <div class="stats-grid" style="margin-bottom: 25px;">
        <div class="stat-card glass">
            <div class="stat-info">
                <h4>إجمالي الطلبات</h4>
                <p style="font-size: 24px; font-weight: 800; color: var(--primary);"><?php echo array_sum($stats); ?></p>
            </div>
            <div class="stat-icon" style="background: rgba(0,240,255,0.1); color: var(--primary);"><i class="fa-solid fa-list"></i></div>
        </div>
        <div class="stat-card glass">
            <div class="stat-info">
                <h4>معلقة</h4>
                <p style="font-size: 24px; font-weight: 800; color: var(--warning);"><?php echo $stats['pending'] ?? 0; ?></p>
            </div>
            <div class="stat-icon" style="background: rgba(245,158,11,0.1); color: var(--warning);"><i class="fa-solid fa-clock"></i></div>
        </div>
        <div class="stat-card glass">
            <div class="stat-info">
                <h4>موافقة</h4>
                <p style="font-size: 24px; font-weight: 800; color: var(--primary);"><?php echo $stats['approved'] ?? 0; ?></p>
            </div>
            <div class="stat-icon" style="background: rgba(0,240,255,0.1); color: var(--primary);"><i class="fa-solid fa-check"></i></div>
        </div>
        <div class="stat-card glass">
            <div class="stat-info">
                <h4>مسلمة/مثبتة</h4>
                <p style="font-size: 24px; font-weight: 800; color: var(--success);"><?php echo ($stats['delivered'] ?? 0) + ($stats['installed'] ?? 0); ?></p>
            </div>
            <div class="stat-icon" style="background: rgba(16,185,129,0.1); color: var(--success);"><i class="fa-solid fa-truck"></i></div>
        </div>
        <div class="stat-card glass">
            <div class="stat-info">
                <h4>ملغية</h4>
                <p style="font-size: 24px; font-weight: 800; color: var(--danger);"><?php echo $stats['cancelled'] ?? 0; ?></p>
            </div>
            <div class="stat-icon" style="background: rgba(239,68,68,0.1); color: var(--danger);"><i class="fa-solid fa-xmark"></i></div>
        </div>
    </div>

    <!-- Filters -->
    <div class="glass" style="padding: 20px; margin-bottom: 25px;">
        <form method="GET" style="display: flex; flex-wrap: wrap; gap: 15px; align-items: flex-end;">
            <div style="flex: 1; min-width: 200px;">
                <label style="font-size: 12px; color: var(--text-muted); display: block; margin-bottom: 5px;">البحث</label>
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="اسم العميل، الشركة، نوع الجهاز، الماركة..." style="width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--bg-card); color: var(--text-main);">
            </div>
            <div style="min-width: 150px;">
                <label style="font-size: 12px; color: var(--text-muted); display: block; margin-bottom: 5px;">الحالة</label>
                <select name="status" style="width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--bg-card); color: var(--text-main);">
                    <option value="">جميع الحالات</option>
                    <option value="pending" <?php echo $filter_status==='pending'?'selected':''; ?>>معلقة</option>
                    <option value="approved" <?php echo $filter_status==='approved'?'selected':''; ?>>موافقة</option>
                    <option value="ordered" <?php echo $filter_status==='ordered'?'selected':''; ?>>تم الطلب</option>
                    <option value="delivered" <?php echo $filter_status==='delivered'?'selected':''; ?>>مسلمة</option>
                    <option value="installed" <?php echo $filter_status==='installed'?'selected':''; ?>>مثبتة</option>
                    <option value="cancelled" <?php echo $filter_status==='cancelled'?'selected':''; ?>>ملغية</option>
                </select>
            </div>
            <div style="min-width: 150px;">
                <label style="font-size: 12px; color: var(--text-muted); display: block; margin-bottom: 5px;">نوع الجهاز</label>
                <select name="type" style="width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--bg-card); color: var(--text-main);">
                    <option value="">جميع الأنواع</option>
                    <?php foreach ($device_types as $dt): ?>
                        <option value="<?php echo htmlspecialchars($dt); ?>" <?php echo $filter_type===$dt?'selected':''; ?>><?php echo htmlspecialchars($dt); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="cta-btn" style="padding: 10px 20px;"><i class="fa-solid fa-filter"></i> تصفية</button>
            <a href="admin_device_requests.php" class="cta-btn btn-ghost" style="padding: 10px 20px;"><i class="fa-solid fa-xmark"></i> مسح</a>
        </form>
    </div>

    <!-- Requests Table -->
    <div class="glass" style="padding: 20px;">
        <h4 style="font-size: 16px; font-weight: 700; margin-bottom: 15px; color: var(--primary);"><i class="fa-solid fa-table-list"></i> قائمة الطلبات</h4>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>العميل</th>
                        <th>نوع الجهاز</th>
                        <th>الماركة/الموديل</th>
                        <th>الكمية</th>
                        <th>الغرض</th>
                        <th>الحالة</th>
                        <th>السعر المتوقع</th>
                        <th>المبرمج المسند</th>
                        <th>التاريخ</th>
                        <th>إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($requests)): ?>
                        <tr>
                            <td colspan="11" style="text-align: center; color: var(--text-muted); padding: 30px;">لا توجد طلبات مطابقة</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($requests as $i => $r): ?>
                        <tr>
                            <td data-label="#"><?php echo $i + 1; ?></td>
                            <td data-label="العميل">
                                <strong><?php echo htmlspecialchars($r['client_name']); ?></strong>
                                <?php if ($r['company']): ?><br><span style="font-size: 12px; color: var(--text-muted);"><?php echo htmlspecialchars($r['company']); ?></span><?php endif; ?>
                            </td>
                            <td data-label="نوع الجهاز">
                                <span class="badge" style="background: var(--bg-card); color: var(--primary); font-size: 12px;">
                                    <i class="fa-solid <?php 
                                        $icons = ['printer'=>'fa-print','scanner'=>'fa-scanner','thermal_printer'=>'fa-receipt','pos_system'=>'fa-cash-register','tablet'=>'fa-tablet','router'=>'fa-router','server'=>'fa-server'];
                                        echo $icons[$r['device_type']] ?? 'fa-box';
                                    ?>"></i>
                                    <?php 
                                        $types = ['printer'=>'طابعة','scanner'=>'سكانر','thermal_printer'=>'طابعة حرارية','pos_system'=>'نظام POS','tablet'=>'تابلت','router'=>'راوتر','server'=>'سيرفر'];
                                        echo $types[$r['device_type']] ?? $r['device_type'];
                                    ?>
                                </span>
                            </td>
                            <td data-label="الماركة/الموديل" style="font-size: 13px;">
                                <?php if ($r['brand']): ?><strong><?php echo htmlspecialchars($r['brand']); ?></strong><?php endif; ?>
                                <?php if ($r['model']): ?><br><span style="color: var(--text-muted);"><?php echo htmlspecialchars($r['model']); ?></span><?php endif; ?>
                            </td>
                            <td data-label="الكمية"><?php echo $r['quantity']; ?></td>
                            <td data-label="الغرض" style="max-width: 200px;">
                                <span style="font-size: 12px; color: var(--text-muted);"><?php echo htmlspecialchars(mb_substr($r['purpose'] ?? '', 0, 80)); ?></span>
                            </td>
                            <td data-label="الحالة">
                                <span class="badge <?php
                                    $status_class = ['pending'=>'badge-pending','approved'=>'badge-inprogress','ordered'=>'badge-inprogress','delivered'=>'badge-completed','installed'=>'badge-completed','cancelled'=>'badge-pending'];
                                    echo $status_class[$r['status']] ?? 'badge-pending';
                                ?>">
                                    <?php
                                        $status_text = ['pending'=>'معلقة','approved'=>'موافقة','ordered'=>'تم الطلب','delivered'=>'مسلمة','installed'=>'مثبتة','cancelled'=>'ملغية'];
                                        echo $status_text[$r['status']] ?? $r['status'];
                                    ?>
                                </span>
                            </td>
                            <td data-label="السعر المتوقع"><?php echo $r['estimated_cost'] ? number_format($r['estimated_cost'], 2) . ' ج.م' : '-'; ?></td>
                            <td data-label="المبرمج المسند">
                                <?php if ($r['programmer_name']): ?>
                                    <span style="color: var(--primary);"><?php echo htmlspecialchars($r['programmer_name']); ?></span>
                                <?php else: ?>
                                    <span style="color: var(--text-muted);">—</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="التاريخ" style="font-size: 12px; color: var(--text-muted);"><?php echo date('Y-m-d', strtotime($r['created_at'])); ?></td>
                            <td data-label="إجراءات">
                                <button class="action-btn" onclick="openDetailsModal(<?php echo htmlspecialchars(json_encode($r), ENT_QUOTES, 'UTF-8'); ?>)" style="padding: 6px 10px; font-size: 12px;">
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                                <button class="action-btn" onclick="openAssignModal(<?php echo $r['id']; ?>)" style="padding: 6px 10px; font-size: 12px;">
                                    <i class="fa-solid fa-user-plus"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
</div>

<!-- Details Modal -->
<div id="detailsModal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 1000; align-items: center; justify-content: center;">
    <div class="glass" style="width: 100%; max-width: 800px; max-height: 90vh; padding: 25px; margin: 20px; overflow-y: auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="color: var(--primary);"><i class="fa-solid fa-print"></i> تفاصيل طلب الجهاز</h3>
            <button onclick="closeDetailsModal()" style="background: none; border: none; font-size: 24px; color: var(--text-muted); cursor: pointer;">&times;</button>
        </div>
        <div id="detailsContent"></div>
    </div>
</div>

<!-- Assign Modal -->
<div id="assignModal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 1000; align-items: center; justify-content: center;">
    <div class="glass" style="width: 100%; max-width: 500px; padding: 25px; margin: 20px;">
        <h3 style="color: var(--primary); margin-bottom: 20px;"><i class="fa-solid fa-user-plus"></i> إسناد طلب لمبرمج</h3>
        <form method="POST">
            <input type="hidden" name="request_id" id="assign_request_id">
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="font-size: 13px;">اختر المبرمج</label>
                <select name="assigned_to" required style="width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--bg-card); color: var(--text-main);">
                    <option value="">-- اختر مبرمج --</option>
                    <?php foreach ($programmers as $p): ?>
                        <option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['username']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" onclick="closeAssignModal()" class="cta-btn btn-ghost">إلغاء</button>
                <button type="submit" name="assign_programmer" class="cta-btn"><i class="fa-solid fa-check"></i> إسناد</button>
            </div>
        </form>
    </div>
</div>

<script>
function openDetailsModal(request) {
    const statusText = {
        'pending': 'معلقة',
        'approved': 'موافقة',
        'ordered': 'تم الطلب',
        'delivered': 'مسلمة',
        'installed': 'مثبتة',
        'cancelled': 'ملغية'
    };
    
    const typeIcons = {
        'printer': 'fa-print',
        'scanner': 'fa-scanner',
        'thermal_printer': 'fa-receipt',
        'pos_system': 'fa-cash-register',
        'tablet': 'fa-tablet',
        'router': 'fa-router',
        'server': 'fa-server'
    };
    
    const typeNames = {
        'printer': 'طابعة',
        'scanner': 'سكانر',
        'thermal_printer': 'طابعة حرارية (فواتير جرارية)',
        'pos_system': 'نظام POS',
        'tablet': 'تابلت',
        'router': 'راوتر',
        'server': 'سيرفر'
    };
    
    const icon = typeIcons[request.device_type] || 'fa-box';
    const typeName = typeNames[request.device_type] || request.device_type;
    const status = statusText[request.status] || request.status;
    
    document.getElementById('detailsContent').innerHTML = `
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div>
                <h4 style="color: var(--primary); margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid var(--border-color);">معلومات العميل</h4>
                <p><strong>الاسم:</strong> ${request.client_name}</p>
                <p><strong>الشركة:</strong> ${request.company || '-'}</p>
                <p><strong>الهاتف:</strong> <a href="tel:${request.client_phone}" style="color: var(--primary);">${request.client_phone}</a></p>
            </div>
            <div>
                <h4 style="color: var(--primary); margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid var(--border-color);">معلومات الجهاز</h4>
                <p><strong>النوع:</strong> <i class="fa-solid ${icon}" style="color: var(--accent); margin-left: 5px;"></i> ${typeName}</p>
                <p><strong>الماركة:</strong> ${request.brand || '-'}</p>
                <p><strong>الموديل:</strong> ${request.model || '-'}</p>
                <p><strong>الكمية:</strong> ${request.quantity}</p>
                <p><strong>المواصفات:</strong> ${request.specifications || '-'}</p>
                <p><strong>الغرض:</strong> ${request.purpose || '-'}</p>
            </div>
            <div>
                <h4 style="color: var(--primary); margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid var(--border-color);">الحالة والتسعير</h4>
                <p><strong>الحالة:</strong> <span class="badge ${['pending'=>'badge-pending','approved'=>'badge-inprogress','ordered'=>'badge-inprogress','delivered'=>'badge-completed','installed'=>'badge-completed','cancelled'=>'badge-pending'][request.status] || 'badge-pending'}">${status}</span></p>
                <p><strong>السعر المتوقع:</strong> ${request.estimated_cost ? request.estimated_cost + ' ج.م' : '-'}</p>
                <p><strong>السعر الفعلي:</strong> ${request.actual_cost ? request.actual_cost + ' ج.م' : '-'}</p>
                <p><strong>المورد:</strong> ${request.vendor || '-'}</p>
                <p><strong>تاريخ الطلب:</strong> ${request.order_date || '-'}</p>
                <p><strong>تاريخ التسليم:</strong> ${request.delivery_date || '-'}</p>
                <p><strong>تاريخ التركيب:</strong> ${request.installation_date || '-'}</p>
                <p><strong>الضمان (أشهر):</strong> ${request.warranty_months || '-'}</p>
            </div>
            <div>
                <h4 style="color: var(--primary); margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid var(--border-color);">معلومات الإسناد</h4>
                <p><strong>المبرمج المسند:</strong> ${request.programmer_name ? '<span style="color: var(--primary);">' + request.programmer_name + '</span>' : '<span style="color: var(--text-muted);">—</span>'}</p>
                <p><strong>مسند بواسطة:</strong> ${request.assigned_by_name || '-'}</p>
                <p><strong>تاريخ الإنشاء:</strong> ${request.created_at}</p>
                <p><strong>آخر تحديث:</strong> ${request.updated_at}</p>
            </div>
            <div style="grid-column: 1 / -1;">
                <h4 style="color: var(--primary); margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid var(--border-color);">ملاحظات</h4>
                <p style="white-space: pre-wrap;">${request.notes || 'لا توجد ملاحظات'}</p>
            </div>
            <div style="grid-column: 1 / -1;">
                <h4 style="color: var(--primary); margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid var(--border-color);">الأرقام التسلسلية</h4>
                <p style="white-space: pre-wrap; font-family: monospace; font-size: 12px; background: rgba(0,0,0,0.2); padding: 10px; border-radius: 6px;">${request.serial_numbers || 'غير مسجلة'}</p>
            </div>
        </div>
    `;
    document.getElementById('detailsModal').style.display = 'flex';
}

function closeDetailsModal() {
    document.getElementById('detailsModal').style.display = 'none';
}

function openAssignModal(requestId) {
    document.getElementById('assign_request_id').value = requestId;
    document.getElementById('assignModal').style.display = 'flex';
}

function closeAssignModal() {
    document.getElementById('assignModal').style.display = 'none';
}

function editTemplate(template) {
    alert('تحرير القالب - قيد التطوير');
}

document.getElementById('detailsModal').addEventListener('click', function(e) {
    if (e.target === this) closeDetailsModal();
});
document.getElementById('assignModal').addEventListener('click', function(e) {
    if (e.target === this) closeAssignModal();
});
</script>

<?php require_once 'footer.php'; ?>