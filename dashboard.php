<?php
session_start();
require_once 'db.php';

// Check auth
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'client') {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Get user data
$stmt = $db->prepare("SELECT * FROM users WHERE id = :id");
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch();

// Fetch stats for this client
$stmt = $db->prepare("SELECT COUNT(*) FROM requests WHERE user_id = :uid");
$stmt->execute([':uid' => $user_id]);
$total_reqs = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM requests WHERE user_id = :uid AND status = 'Pending'");
$stmt->execute([':uid' => $user_id]);
$pending_reqs = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM requests WHERE user_id = :uid AND status = 'In Progress'");
$stmt->execute([':uid' => $user_id]);
$progress_reqs = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM requests WHERE user_id = :uid AND status = 'Completed'");
$stmt->execute([':uid' => $user_id]);
$completed_reqs = $stmt->fetchColumn();

// Fetch requests
$stmt = $db->prepare("SELECT * FROM requests WHERE user_id = :uid ORDER BY id DESC");
$stmt->execute([':uid' => $user_id]);
$requests = $stmt->fetchAll();

require_once 'header.php';
?>

<div class="container" style="margin-top: 120px; margin-bottom: 60px;">
    
    <!-- User Greetings -->
    <div style="margin-bottom: 30px;">
        <h2 style="font-size: 28px; font-weight: 800; color: var(--text-main);">لوحة تحكم <span style="color: var(--primary);">العملاء</span></h2>
        <p style="color: var(--text-muted);">مرحباً، <?php echo htmlspecialchars($user['username']); ?>. من هنا يمكنك تقديم طلبات أنظمة جديدة ومتابعة حالة تنفيذها مباشرة.</p>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card glass">
            <div class="stat-info">
                <h4>طلباتي الكلية</h4>
                <p><?php echo $total_reqs; ?></p>
            </div>
            <div class="stat-icon" style="background: rgba(255,255,255,0.05); color: #fff;"><i class="fa-solid fa-list-check"></i></div>
        </div>
        <div class="stat-card glass">
            <div class="stat-info">
                <h4>طلبات قيد المراجعة</h4>
                <p><?php echo $pending_reqs; ?></p>
            </div>
            <div class="stat-icon" style="background: rgba(245,158,11,0.15); color: var(--warning);"><i class="fa-solid fa-clock"></i></div>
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
                <h4>المكتملة والجاهزة</h4>
                <p><?php echo $completed_reqs; ?></p>
            </div>
            <div class="stat-icon" style="background: rgba(16,185,129,0.15); color: var(--success);"><i class="fa-solid fa-circle-check"></i></div>
        </div>
    </div>

    <!-- Grid: New Request Form & Requests List -->
    <div class="dashboard-grid">
        
        <!-- Left: Quick Request Form -->
        <div class="glass" style="padding: 25px; height: fit-content;">
            <h3 style="font-size: 18px; font-weight: 700; margin-bottom: 20px; color: var(--primary);"><i class="fa-solid fa-circle-plus"></i> طلب نظام جديد</h3>
            
            <?php
            if (isset($_SESSION['alert'])) {
                $alert = $_SESSION['alert'];
                echo "<div class='alert alert-{$alert['type']}' style='padding: 10px; font-size: 13px;'>" . htmlspecialchars($alert['message']) . "</div>";
                unset($_SESSION['alert']);
            }
            ?>

            <form action="submit_request.php" method="POST">
                <input type="hidden" name="client_name" value="<?php echo htmlspecialchars($user['username']); ?>">
                <input type="hidden" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>">
                <input type="hidden" name="whatsapp" value="<?php echo htmlspecialchars($user['whatsapp']); ?>">

                <div class="form-group">
                    <label for="business_name">اسم النشاط أو الشركة *</label>
                    <input type="text" id="business_name" name="business_name" placeholder="مثال: مطابع العلا، حمزة للعطور" required>
                </div>

                <div class="form-group">
                    <label for="system_type">نوع النظام المطلوب *</label>
                    <select id="system_type" name="system_type" required>
                        <option value="" disabled selected>-- اختر النوع --</option>
                        <option value="نظام ERP متكامل للشركات">نظام ERP متكامل للشركات</option>
                        <option value="نظام إدارة حسابات ومخازن للمحلات">نظام إدارة حسابات ومخازن للمحلات</option>
                        <option value="نظام إدارة خطوط إنتاج وتكاليف للمطابع">نظام إدارة خطوط إنتاج وتكاليف للمطابع</option>
                        <option value="متجر أو موقع إلكتروني متكامل">متجر أو موقع إلكتروني متكامل</option>
                        <option value="أخرى">أخرى / نظام مخصص</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="notes">تفاصيل أو متطلبات خاصة</label>
                    <textarea id="notes" name="notes" placeholder="أدخل هنا أي تفاصيل تود إضافتها للطلب..." style="min-height: 80px;"></textarea>
                </div>

                <button type="submit" class="cta-btn submit-btn">تقديم الطلب الآن</button>
            </form>
        </div>

        <!-- Right: Current Requests List -->
        <div class="glass" style="padding: 25px;">
            <h3 style="font-size: 18px; font-weight: 700; margin-bottom: 20px; color: var(--primary);"><i class="fa-solid fa-list-ul"></i> حالة طلباتك الحالية</h3>
            
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>الشركة / النشاط</th>
                            <th>نوع النظام المطلوب</th>
                            <th>حالة الطلب</th>
                            <th>تاريخ الطلب</th>
                            <th>ملاحظات الإدارة</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($requests)): ?>
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 30px; color: var(--text-muted);">لم تقم بتقديم أي طلبات أنظمة حتى الآن. يمكنك استخدام النموذج الجانبي لتقديم أول طلب!</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($requests as $req): ?>
                                <tr>
                                    <td data-label="الشركة / النشاط">
                                        <strong><?php echo htmlspecialchars($req['business_name']); ?></strong>
                                    </td>
                                    <td data-label="نوع النظام"><span><?php echo htmlspecialchars($req['system_type']); ?></span></td>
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
                                    <td data-label="التاريخ"><?php echo date('Y-m-d', strtotime($req['created_at'])); ?></td>
                                    <td data-label="ملاحظات" title="<?php echo htmlspecialchars($req['notes']); ?>">
                                        <?php echo htmlspecialchars($req['notes'] ?: 'لا توجد ملاحظات'); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</div>

<?php require_once 'footer.php'; ?>
