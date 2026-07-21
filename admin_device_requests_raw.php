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
    header('Location: admin_device_requests_raw.php');
    exit;
}

// Handle assign programmer
if (isset($_POST['assign_programmer'])) {
    $id = intval($_POST['request_id']);
    $assigned_to = intval($_POST['assigned_to']);
    $db->prepare("UPDATE device_requests SET assigned_to = :uid, assigned_by = :by, updated_at = datetime('now', 'localtime') WHERE id = :id")
        ->execute([':uid' => $assigned_to, ':by' => $user_id, ':id' => $id]);
    $_SESSION['admin_msg'] = 'تم إسناد الطلب للمبرمج';
    header('Location: admin_device_requests_raw.php');
    exit;
}

// Handle delete request
if (isset($_POST['delete_request'])) {
    $id = intval($_POST['request_id']);
    $db->prepare("DELETE FROM device_requests WHERE id = :id")->execute([':id' => $id]);
    $_SESSION['admin_msg'] = 'تم حذف الطلب';
    header('Location: admin_device_requests_raw.php');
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
$stats = $db->query("SELECT status, COUNT(*) as cnt FROM device_requests GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);

// Get programmers for assignment
$programmers = $db->query("SELECT id, username FROM users WHERE role = 'programmer' ORDER BY username")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>طلبات الأجهزة - نسخة خام (بدون CSS)</title>
    <style>
        /* حد أدنى للتنسيق فقط للقراءة */
        body { font-family: Arial, sans-serif; margin: 20px; direction: rtl; }
        table { border-collapse: collapse; width: 100%; margin-bottom: 20px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: right; font-size: 12px; }
        th { background: #f0f0f0; }
        input, select, textarea { padding: 5px; margin: 2px; }
        button { padding: 5px 10px; margin: 2px; cursor: pointer; }
        .alert { background: #d4edda; color: #155724; padding: 10px; margin: 10px 0; border: 1px solid #c3e6cb; }
        h1, h2, h3 { color: #333; }
        form { margin-bottom: 10px; }
        .modal { display: none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; border: 1px solid #ccc; padding: 20px; z-index: 1000; width: 90%; max-width: 800px; max-height: 80vh; overflow: auto; box-shadow: 0 0 10px rgba(0,0,0,0.3); }
        .modal.active { display: block; }
        .overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 999; }
        .overlay.active { display: block; }
    </style>
</head>
<body>

<h1>طلبات الأجهزة (طابعات، سكانر، فواتير حرارية)</h1>

<?php if (isset($_SESSION['admin_msg'])): ?>
    <div class="alert"><?php echo $_SESSION['admin_msg']; unset($_SESSION['admin_msg']); ?></div>
<?php endif; ?>

<!-- Stats -->
<h2>إحصائيات</h2>
<table>
    <tr>
        <th>إجمالي</th><th>معلقة</th><th>موافقة</th><th>مسلمة/مثبتة</th><th>ملغية</th>
    </tr>
    <tr>
        <td><?php echo array_sum($stats); ?></td>
        <td><?php echo $stats['pending'] ?? 0; ?></td>
        <td><?php echo $stats['approved'] ?? 0; ?></td>
        <td><?php echo ($stats['delivered'] ?? 0) + ($stats['installed'] ?? 0); ?></td>
        <td><?php echo $stats['cancelled'] ?? 0; ?></td>
    </tr>
</table>

<!-- Filters -->
<h2>فلترة</h2>
<form method="GET">
    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="بحث...">
    <select name="status_filter">
        <option value="">جميع الحالات</option>
        <option value="pending" <?php echo $status_filter==='pending'?'selected':''; ?>>معلقة</option>
        <option value="approved" <?php echo $status_filter==='approved'?'selected':''; ?>>موافقة</option>
        <option value="ordered" <?php echo $status_filter==='ordered'?'selected':''; ?>>تم الطلب</option>
        <option value="delivered" <?php echo $status_filter==='delivered'?'selected':''; ?>>مسلمة</option>
        <option value="installed" <?php echo $status_filter==='installed'?'selected':''; ?>>مثبتة</option>
        <option value="cancelled" <?php echo $status_filter==='cancelled'?'selected':''; ?>>ملغية</option>
    </select>
    <select name="type_filter">
        <option value="">جميع الأنواع</option>
        <option value="printer" <?php echo $type_filter==='printer'?'selected':''; ?>>طابعة</option>
        <option value="scanner" <?php echo $type_filter==='scanner'?'selected':''; ?>>سكانر</option>
        <option value="thermal_printer" <?php echo $type_filter==='thermal_printer'?'selected':''; ?>>طابعة حرارية</option>
        <option value="pos_system" <?php echo $type_filter==='pos_system'?'selected':''; ?>>POS</option>
        <option value="tablet" <?php echo $type_filter==='tablet'?'selected':''; ?>>تابلت</option>
        <option value="router" <?php echo $type_filter==='router'?'selected':''; ?>>راوتر</option>
        <option value="server" <?php echo $type_filter==='server'?'selected':''; ?>>سيرفر</option>
    </select>
    <button type="submit">تصفية</button>
    <a href="admin_device_requests_raw.php"><button type="button">مسح</button></a>
</form>

<!-- Requests Table -->
<h2>قائمة الطلبات (<?php echo count($requests); ?>)</h2>
<table>
    <thead>
        <tr>
            <th>#</th><th>العميل</th><th>نوع الجهاز</th><th>الماركة/الموديل</th><th>الكمية</th>
            <th>الغرض</th><th>الحالة</th><th>السعر المتوقع</th><th>المبرمج</th><th>التاريخ</th><th>إجراءات</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($requests as $i => $r): ?>
        <tr>
            <td><?php echo $i + 1; ?></td>
            <td><?php echo htmlspecialchars($r['client_name']); ?><?php if ($r['company']) echo ' - ' . htmlspecialchars($r['company']); ?></td>
            <td><?php echo htmlspecialchars($r['device_type']); ?></td>
            <td><?php echo htmlspecialchars($r['brand'] ?? ''); ?><?php if ($r['model']) echo ' / ' . htmlspecialchars($r['model']); ?></td>
            <td><?php echo $r['quantity']; ?></td>
            <td><?php echo htmlspecialchars(mb_substr($r['purpose'] ?? '', 0, 50)); ?></td>
            <td><?php echo htmlspecialchars($r['status']); ?></td>
            <td><?php echo $r['estimated_cost'] ? number_format($r['estimated_cost'], 2) . ' ج.م' : '-'; ?></td>
            <td><?php echo htmlspecialchars($r['programmer_name'] ?? '—'); ?></td>
            <td><?php echo date('Y-m-d', strtotime($r['created_at'])); ?></td>
            <td>
                <button onclick="openDetails(<?php echo htmlspecialchars(json_encode($r), ENT_QUOTES, 'UTF-8'); ?>)">عرض</button>
                <button onclick="openAssign(<?php echo $r['id']; ?>)">إسناد</button>
                <form method="POST" style="display:inline;" onsubmit="return confirm('حذف هذا الطلب؟')">
                    <input type="hidden" name="request_id" value="<?php echo $r['id']; ?>">
                    <button type="submit" name="delete_request">حذف</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<!-- Details Modal -->
<div class="overlay" id="overlay" onclick="closeDetails()"></div>
<div class="modal" id="detailsModal">
    <h3>تفاصيل الطلب</h3>
    <div id="detailsContent"></div>
    <button onclick="closeDetails()">إغلاق</button>
</div>

<!-- Assign Modal -->
<div class="modal" id="assignModal">
    <h3>إسناد لمبرمج</h3>
    <form method="POST">
        <input type="hidden" name="request_id" id="assign_request_id">
        <select name="assigned_to" required>
            <option value="">اختر مبرمج</option>
            <?php foreach ($programmers as $p): ?>
                <option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['username']); ?></option>
            <?php endforeach; ?>
        </select>
        <button type="button" onclick="closeAssign()">إلغاء</button>
        <button type="submit" name="assign_programmer">إسناد</button>
    </form>
</div>

<script>
function openDetails(r) {
    document.getElementById('detailsContent').innerHTML = `
        <p><b>العميل:</b> ${r.client_name} ${r.company ? ' - ' + r.company : ''}</p>
        <p><b>الهاتف:</b> ${r.client_phone}</p>
        <p><b>نوع الجهاز:</b> ${r.device_type}</p>
        <p><b>الماركة/الموديل:</b> ${r.brand || ''} ${r.model ? '/' + r.model : ''}</p>
        <p><b>الكمية:</b> ${r.quantity}</p>
        <p><b>الغرض:</b> ${r.purpose || '-'}</p>
        <p><b>الحالة:</b> ${r.status}</p>
        <p><b>السعر المتوقع:</b> ${r.estimated_cost ? r.estimated_cost + ' ج.م' : '-'}</p>
        <p><b>المبرمج:</b> ${r.programmer_name || '—'}</p>
        <p><b>تاريخ الإنشاء:</b> ${r.created_at}</p>
        <p><b>ملاحظات:</b> ${r.notes || 'لا توجد'}</p>
    `;
    document.getElementById('detailsModal').classList.add('active');
    document.getElementById('overlay').classList.add('active');
}
function closeDetails() {
    document.getElementById('detailsModal').classList.remove('active');
    document.getElementById('overlay').classList.remove('active');
}
function openAssign(id) {
    document.getElementById('assign_request_id').value = id;
    document.getElementById('assignModal').classList.add('active');
    document.getElementById('overlay').classList.add('active');
}
function closeAssign() {
    document.getElementById('assignModal').classList.remove('active');
    document.getElementById('overlay').classList.remove('active');
}
</script>

</body>
</html>