<?php
session_start();
require_once 'db.php';

// Check if user is logged in as Admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    // If not logged in at all or not an admin, redirect to login page
    header('Location: login.php');
    exit;
}

// Handle request status updates
if (isset($_POST['update_status'])) {
    $request_id = intval($_POST['request_id']);
    $new_status = filter_input(INPUT_POST, 'status', FILTER_SANITIZE_SPECIAL_CHARS);
    $admin_notes = filter_input(INPUT_POST, 'admin_notes', FILTER_SANITIZE_SPECIAL_CHARS);

    if ($request_id > 0 && in_array($new_status, ['Pending', 'Contacted', 'In Progress', 'Completed'])) {
        try {
            $stmt = $db->prepare("UPDATE requests SET status = :status, notes = :notes WHERE id = :id");
            $stmt->execute([
                ':status' => $new_status,
                ':notes' => $admin_notes,
                ':id' => $request_id
            ]);
            $_SESSION['admin_alert'] = 'تم تحديث حالة الطلب بنجاح.';
        } catch (PDOException $e) {
            $_SESSION['admin_alert'] = 'حدث خطأ أثناء التحديث: ' . $e->getMessage();
        }
    }
    header('Location: admin.php');
    exit;
}

// Handle request deletions
if (isset($_POST['delete_request'])) {
    $request_id = intval($_POST['request_id']);
    if ($request_id > 0) {
        try {
            $stmt = $db->prepare("DELETE FROM requests WHERE id = :id");
            $stmt->execute([':id' => $request_id]);
            $_SESSION['admin_alert'] = 'تم حذف الطلب بنجاح.';
        } catch (PDOException $e) {
            $_SESSION['admin_alert'] = 'حدث خطأ أثناء حذف الطلب: ' . $e->getMessage();
        }
    }
    header('Location: admin.php');
    exit;
}

// Stats queries
$total_reqs = $db->query("SELECT COUNT(*) FROM requests")->fetchColumn();
$pending_reqs = $db->query("SELECT COUNT(*) FROM requests WHERE status = 'Pending'")->fetchColumn();
$contacted_reqs = $db->query("SELECT COUNT(*) FROM requests WHERE status = 'Contacted'")->fetchColumn();
$progress_reqs = $db->query("SELECT COUNT(*) FROM requests WHERE status = 'In Progress'")->fetchColumn();
$completed_reqs = $db->query("SELECT COUNT(*) FROM requests WHERE status = 'Completed'")->fetchColumn();

// Filters and search
$status_filter = $_GET['status_filter'] ?? '';
$search_query = $_GET['search'] ?? '';

$sql = "SELECT * FROM requests WHERE 1=1";
$params = [];

if ($status_filter && in_array($status_filter, ['Pending', 'Contacted', 'In Progress', 'Completed'])) {
    $sql .= " AND status = :status";
    $params[':status'] = $status_filter;
}

if ($search_query) {
    $sql .= " AND (client_name LIKE :search OR business_name LIKE :search OR phone LIKE :search OR system_type LIKE :search)";
    $params[':search'] = '%' . $search_query . '%';
}

$sql .= " ORDER BY id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();

require_once 'header.php';
?>

<div class="container" style="margin-top: 120px; margin-bottom: 60px;">
    
    <!-- Title Section -->
    <div class="admin-title-section">
        <div>
            <h2 class="admin-page-title"><i class="fa-solid fa-user-shield" style="margin-left: 8px;"></i>لوحة تحكم <span style="color: var(--accent);">المدير العام</span></h2>
            <p style="color: var(--text-muted);">متابعة وتحديث حالات طلبات الأنظمة والمواقع المستلمة من العملاء.</p>
        </div>
    </div>

    <!-- Admin Navigation Cards -->
    <div class="stats-grid" style="grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); margin-bottom: 30px;">
        <a href="admin_crm.php" class="stat-card glass" style="text-decoration: none;">
            <div class="stat-info">
                <h4 style="font-size: 14px; color: var(--text-main); font-weight: 700;"><i class="fa-solid fa-users-gear" style="color: var(--primary); margin-left: 6px;"></i> CRM العملاء</h4>
                <p style="font-size: 12.5px; font-weight: 500; margin-top: 4px; color: var(--primary);">إضافة ومتابعة العملاء والاجتماعات</p>
            </div>
            <div class="stat-icon" style="background: var(--primary-glow); color: var(--primary);"><i class="fa-solid fa-users"></i></div>
        </a>
        <a href="admin_users.php" class="stat-card glass" style="text-decoration: none;">
            <div class="stat-info">
                <h4 style="font-size: 14px; color: var(--text-main); font-weight: 700;"><i class="fa-solid fa-user-shield" style="color: var(--accent); margin-left: 6px;"></i> المستخدمين والصلاحيات</h4>
                <p style="font-size: 12.5px; font-weight: 500; margin-top: 4px; color: var(--accent);">إنشاء مودريتور وتحديد الصلاحيات</p>
            </div>
            <div class="stat-icon" style="background: var(--accent-glow); color: var(--accent);"><i class="fa-solid fa-sliders"></i></div>
        </a>
        <a href="admin_moderators.php" class="stat-card glass" style="text-decoration: none;">
            <div class="stat-info">
                <h4 style="font-size: 14px; color: var(--text-main); font-weight: 700;"><i class="fa-solid fa-chart-simple" style="color: var(--success); margin-left: 6px;"></i> تقارير المودريتورز</h4>
                <p style="font-size: 12.5px; font-weight: 500; margin-top: 4px; color: var(--success);">متابعة وتقييم أداء فريق المودريتورز</p>
            </div>
            <div class="stat-icon" style="background: rgba(16,185,129,0.15); color: var(--success);"><i class="fa-solid fa-chart-bar"></i></div>
        </a>
        <a href="admin_programmers.php" class="stat-card glass" style="text-decoration: none;">
            <div class="stat-info">
                <h4 style="font-size: 14px; color: var(--text-main); font-weight: 700;"><i class="fa-solid fa-code" style="color: var(--primary); margin-left: 6px;"></i> فريق المبرمجين</h4>
                <p style="font-size: 12.5px; font-weight: 500; margin-top: 4px; color: var(--primary);">إضافة مبرمجين وتوزيع المهام</p>
            </div>
            <div class="stat-icon" style="background: var(--primary-glow); color: var(--primary);"><i class="fa-solid fa-laptop-code"></i></div>
        </a>
        <a href="admin_device_requests.php" class="stat-card glass" style="text-decoration: none;">
            <div class="stat-info">
                <h4 style="font-size: 14px; color: var(--text-main); font-weight: 700;"><i class="fa-solid fa-print" style="color: var(--warning); margin-left: 6px;"></i> طلبات الأجهزة</h4>
                <p style="font-size: 12.5px; font-weight: 500; margin-top: 4px; color: var(--warning);">طابعات، سكانر، فواتير حرارية</p>
            </div>
            <div class="stat-icon" style="background: rgba(245,158,11,0.15); color: var(--warning);"><i class="fa-solid fa-barcode"></i></div>
        </a>
        <a href="admin_programmer_tracking.php" class="stat-card glass" style="text-decoration: none;">
            <div class="stat-info">
                <h4 style="font-size: 14px; color: var(--text-main); font-weight: 700;"><i class="fa-solid fa-users-cog" style="color: var(--primary); margin-left: 6px;"></i> متابعة المبرمجين</h4>
                <p style="font-size: 12.5px; font-weight: 500; margin-top: 4px; color: var(--primary);">تقارير، اجتماعات، تقدم المشاريع</p>
            </div>
            <div class="stat-icon" style="background: var(--primary-glow); color: var(--primary);"><i class="fa-solid fa-user-gear"></i></div>
        </a>
        <a href="admin_offers.php" class="stat-card glass" style="text-decoration: none;">
            <div class="stat-info">
                <h4 style="font-size: 14px; color: var(--text-main); font-weight: 700;"><i class="fa-solid fa-gift" style="color: var(--accent); margin-left: 6px;"></i> العروض والإعلانات</h4>
                <p style="font-size: 12.5px; font-weight: 500; margin-top: 4px; color: var(--accent);">إرسال صور ونصوص للعملاء</p>
            </div>
            <div class="stat-icon" style="background: var(--accent-glow); color: var(--accent);"><i class="fa-solid fa-bullhorn"></i></div>
        </a>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card glass">
            <div class="stat-info">
                <h4>إجمالي الطلبات</h4>
                <p><?php echo $total_reqs; ?></p>
            </div>
            <div class="stat-icon" style="background: rgba(255,255,255,0.05); color: #fff;"><i class="fa-solid fa-list-check"></i></div>
        </div>
        <div class="stat-card glass">
            <div class="stat-info">
                <h4>طلبات معلقة</h4>
                <p><?php echo $pending_reqs; ?></p>
            </div>
            <div class="stat-icon" style="background: rgba(245,158,11,0.15); color: var(--warning);"><i class="fa-solid fa-clock"></i></div>
        </div>
        <div class="stat-card glass">
            <div class="stat-info">
                <h4>تم التواصل</h4>
                <p><?php echo $contacted_reqs; ?></p>
            </div>
            <div class="stat-icon" style="background: rgba(59,130,246,0.15); color: var(--info);"><i class="fa-solid fa-comment-dots"></i></div>
        </div>
        <div class="stat-card glass">
            <div class="stat-info">
                <h4>قيد التنفيذ</h4>
                <p><?php echo $progress_reqs; ?></p>
            </div>
            <div class="stat-icon" style="background: rgba(0,240,255,0.15); color: var(--primary);"><i class="fa-solid fa-spinner"></i></div>
        </div>
        <div class="stat-card glass">
            <div class="stat-info">
                <h4>مكتملة</h4>
                <p><?php echo $completed_reqs; ?></p>
            </div>
            <div class="stat-icon" style="background: rgba(16,185,129,0.15); color: var(--success);"><i class="fa-solid fa-check-double"></i></div>
        </div>
    </div>

    <!-- Dashboard Controls -->
    <div class="dashboard-controls">
        <h3 style="font-size: 20px; font-weight: 700;">قائمة طلبات الأنظمة</h3>
        
        <form action="admin.php" method="GET" class="search-filter">
            <input type="text" name="search" class="search-input" placeholder="بحث باسم العميل أو الشركة..." value="<?php echo htmlspecialchars($search_query); ?>">
            <select name="status_filter" class="filter-select" onchange="this.form.submit()">
                <option value="">كل الحالات</option>
                <option value="Pending" <?php echo $status_filter === 'Pending' ? 'selected' : ''; ?>>معلق</option>
                <option value="Contacted" <?php echo $status_filter === 'Contacted' ? 'selected' : ''; ?>>تم التواصل</option>
                <option value="In Progress" <?php echo $status_filter === 'In Progress' ? 'selected' : ''; ?>>قيد التنفيذ</option>
                <option value="Completed" <?php echo $status_filter === 'Completed' ? 'selected' : ''; ?>>مكتمل</option>
            </select>
            <button type="submit" class="cta-btn" style="padding: 10px 15px; border-radius: 8px; box-shadow: none;">تصفية</button>
            <?php if ($search_query || $status_filter): ?>
                <a href="admin.php" class="cta-btn" style="padding: 10px 15px; border-radius: 8px; background: rgba(255,255,255,0.1); box-shadow: none; color: var(--text-main);">إلغاء التصفية</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (isset($_SESSION['admin_alert'])): ?>
        <div class="alert alert-success" style="padding: 12px; font-size: 14px; margin-bottom: 20px;">
            <?php 
            echo $_SESSION['admin_alert']; 
            unset($_SESSION['admin_alert']);
            ?>
        </div>
    <?php endif; ?>

    <!-- Table of Requests -->
    <div class="table-responsive glass" style="border: none;">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>العميل والشركة</th>
                    <th>معلومات الاتصال</th>
                    <th>نوع النظام المطلوب</th>
                    <th>الحالة</th>
                    <th>تاريخ الطلب</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
            <tbody>
                    <?php if (empty($requests)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: var(--text-muted); padding: 30px;">لا توجد طلبات مطابقة للبحث أو التصفية حالياً.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($requests as $index => $req): ?>
                            <tr>
                                <td data-label="#"><?php echo $index + 1; ?></td>
                                <td data-label="العميل">
                                    <strong style="display: block; color: var(--text-main);"><?php echo htmlspecialchars($req['client_name']); ?></strong>
                                    <span style="font-size: 12px; color: var(--text-muted);"><?php echo htmlspecialchars($req['business_name']); ?></span>
                                </td>
                                <td data-label="الاتصال">
                                    <div style="font-size: 13px;">
                                        <a href="tel:<?php echo $req['phone']; ?>" style="color: var(--text-main); text-decoration: none;"><i class="fa-solid fa-phone" style="color: var(--primary); margin-left: 5px;"></i><?php echo htmlspecialchars($req['phone']); ?></a>
                                    </div>
                                    <?php if ($req['whatsapp']): ?>
                                        <div style="font-size: 13px; margin-top: 4px;">
                                            <a href="https://wa.me/20<?php echo ltrim($req['whatsapp'], '0'); ?>" target="_blank" style="color: var(--success); text-decoration: none;"><i class="fa-brands fa-whatsapp" style="margin-left: 5px;"></i>راسل واتساب</a>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td data-label="النظام"><span><?php echo htmlspecialchars($req['system_type']); ?></span></td>
                                <td data-label="الحالة">
                                    <?php 
                                    $badge_class = 'badge-pending';
                                    $status_text = 'معلق';
                                    if ($req['status'] === 'Contacted') {
                                        $badge_class = 'badge-contacted';
                                        $status_text = 'تم التواصل';
                                    } elseif ($req['status'] === 'In Progress') {
                                        $badge_class = 'badge-inprogress';
                                        $status_text = 'قيد التنفيذ';
                                    } elseif ($req['status'] === 'Completed') {
                                        $badge_class = 'badge-completed';
                                        $status_text = 'مكتمل';
                                    }
                                    ?>
                                    <span class="badge <?php echo $badge_class; ?>"><?php echo $status_text; ?></span>
                                </td>
                                <td data-label="التاريخ"><?php echo date('Y-m-d H:i', strtotime($req['created_at'])); ?></td>
                                <td data-label="إجراءات">
                                    <button onclick="openEditModal(<?php echo htmlspecialchars(json_encode($req)); ?>)" class="action-btn" style="margin-left: 10px;"><i class="fa-solid fa-pen-to-square"></i> إدارة</button>
                                    
                                    <form action="admin.php" method="POST" style="display:inline;" onsubmit="return confirm('هل أنت متأكد من رغبتك في حذف هذا الطلب نهائياً؟');">
                                        <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                        <button type="submit" name="delete_request" class="action-btn btn-danger"><i class="fa-solid fa-trash"></i> حذف</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

<!-- Edit/Manage Modal -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <button class="close-modal" onclick="closeEditModal()">&times;</button>
        <h3 style="font-size: 20px; font-weight: 700; margin-bottom: 20px; color: var(--primary);"><i class="fa-solid fa-user-gear" style="margin-left: 8px;"></i>إدارة تفاصيل الطلب</h3>
        
        <div id="modalDetails" style="margin-bottom: 20px; line-height: 1.8; font-size: 14px;">
            <!-- Filled dynamically by JS -->
        </div>

        <form action="admin.php" method="POST">
            <input type="hidden" name="request_id" id="modal_request_id">
            
            <div class="form-group" style="margin-bottom: 15px;">
                <label for="modal_status">تغيير حالة الطلب</label>
                <select name="status" id="modal_status" required style="width: 100%;">
                    <option value="Pending">معلق</option>
                    <option value="Contacted">تم التواصل</option>
                    <option value="In Progress">قيد التنفيذ</option>
                    <option value="Completed">مكتمل</option>
                </select>
            </div>

            <div class="form-group" style="margin-bottom: 20px;">
                <label for="modal_notes">ملاحظات الإدارة وتفاصيل الطلب</label>
                <textarea name="admin_notes" id="modal_notes" style="width: 100%; min-height: 100px;"></textarea>
            </div>

            <button type="submit" name="update_status" class="cta-btn submit-btn" style="margin-top: 0;">حفظ التغييرات</button>
        </form>
    </div>
</div>

<script>
    const modal = document.getElementById('editModal');
    const modalDetails = document.getElementById('modalDetails');
    const modalRequestId = document.getElementById('modal_request_id');
    const modalStatus = document.getElementById('modal_status');
    const modalNotes = document.getElementById('modal_notes');

    function openEditModal(request) {
        modalRequestId.value = request.id;
        modalStatus.value = request.status;
        modalNotes.value = request.notes || '';

        modalDetails.innerHTML = `
            <div style="border-bottom: 1px solid var(--border-color); padding-bottom: 10px; margin-bottom: 10px;">
                <strong>اسم العميل:</strong> ${request.client_name}<br>
                <strong>اسم الشركة/النشاط:</strong> ${request.business_name}<br>
                <strong>رقم الاتصال:</strong> <a href="tel:${request.phone}" style="color: var(--primary);">${request.phone}</a><br>
                <strong>رقم الواتساب:</strong> ${request.whatsapp ? `<a href="https://wa.me/20${request.whatsapp.replace(/^0/, '')}" target="_blank" style="color: var(--success);">${request.whatsapp}</a>` : 'غير محدد'}<br>
            </div>
            <div>
                <strong>نوع النظام المطلوب:</strong> <span style="color: var(--accent);">${request.system_type}</span><br>
                <strong>تاريخ تقديم الطلب:</strong> ${request.created_at}
            </div>
        `;

        modal.style.display = 'flex';
    }

    function closeEditModal() {
        modal.style.display = 'none';
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        if (event.target === modal) {
            closeEditModal();
        }
    }
</script>

<?php require_once 'footer.php'; ?>
