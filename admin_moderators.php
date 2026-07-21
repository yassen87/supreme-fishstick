<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Get all moderators
$moderators = $db->query("SELECT * FROM users WHERE role = 'moderator' ORDER BY id ASC")->fetchAll();

// Get stats for each moderator
$mod_stats = [];
foreach ($moderators as $m) {
    $total = $db->prepare("SELECT COUNT(*) FROM crm_clients WHERE created_by = :uid");
    $total->execute([':uid' => $m['id']]);
    $total_clients = $total->fetchColumn();

    $success = $db->prepare("SELECT COUNT(*) FROM crm_clients WHERE created_by = :uid AND status = 'completed'");
    $success->execute([':uid' => $m['id']]);
    $success_clients = $success->fetchColumn();

    $failed = $db->prepare("SELECT COUNT(*) FROM crm_clients WHERE created_by = :uid AND status = 'failed'");
    $failed->execute([':uid' => $m['id']]);
    $failed_clients = $failed->fetchColumn();

    $in_progress = $db->prepare("SELECT COUNT(*) FROM crm_clients WHERE created_by = :uid AND status IN ('contacted', 'contracted', 'in_progress')");
    $in_progress->execute([':uid' => $m['id']]);
    $in_progress_clients = $in_progress->fetchColumn();

    $new_count = $db->prepare("SELECT COUNT(*) FROM crm_clients WHERE created_by = :uid AND status = 'new'");
    $new_count->execute([':uid' => $m['id']]);
    $new_clients = $new_count->fetchColumn();

    $mod_stats[$m['id']] = [
        'total' => $total_clients,
        'success' => $success_clients,
        'failed' => $failed_clients,
        'in_progress' => $in_progress_clients,
        'new' => $new_clients
    ];
}

// Get moderator detail view
$view_mod = isset($_GET['mod_id']) ? intval($_GET['mod_id']) : 0;

require_once 'header.php';
?>

<div class="container" style="margin-top: 120px; margin-bottom: 60px;">
    <div class="admin-title-section">
        <div>
            <h2 class="admin-page-title"><i class="fa-solid fa-chart-simple"></i> تقارير المودريتورز</h2>
            <p style="color: var(--text-muted);">إحصائيات أداء المودريتورز وعدد العملاء الناجحين والفاشلين</p>
        </div>
        <div>
            <a href="admin.php" class="cta-btn btn-ghost"><i class="fa-solid fa-arrow-right"></i> العودة للإدارة</a>
        </div>
    </div>

    <?php if ($view_mod): ?>
        <?php
        $mod = $db->prepare("SELECT * FROM users WHERE id = :id AND role = 'moderator'");
        $mod->execute([':id' => $view_mod]);
        $mod = $mod->fetch();
        if (!$mod) { echo '<div class="alert alert-error">المودريتور غير موجود</div>'; }
        else {
            $clients = $db->prepare("SELECT * FROM crm_clients WHERE created_by = :uid ORDER BY id DESC");
            $clients->execute([':uid' => $view_mod]);
            $clients = $clients->fetchAll();
        ?>
        <div style="margin-bottom: 25px;">
            <a href="admin_moderators.php" class="cta-btn btn-ghost" style="padding: 8px 16px;"><i class="fa-solid fa-arrow-right"></i> العودة للقائمة</a>
        </div>
        
        <div class="glass" style="padding: 25px; margin-bottom: 25px;">
            <h3 style="font-size: 20px; font-weight: 700;"><i class="fa-solid fa-user-gear"></i> <?php echo htmlspecialchars($mod['username']); ?></h3>
            <p style="color: var(--text-muted); font-size: 14px;"><?php echo htmlspecialchars($mod['email'] ?: 'لا يوجد بريد'); ?> &mdash; <?php echo htmlspecialchars($mod['phone'] ?: 'لا يوجد هاتف'); ?></p>
        </div>

        <div class="stats-grid" style="margin-bottom: 25px;">
            <div class="stat-card glass">
                <div class="stat-info">
                    <h4>إجمالي العملاء</h4>
                    <p><?php echo $mod_stats[$view_mod]['total'] ?? 0; ?></p>
                </div>
                <div class="stat-icon" style="background: rgba(255,255,255,0.05); color: #fff;"><i class="fa-solid fa-users"></i></div>
            </div>
            <div class="stat-card glass">
                <div class="stat-info">
                    <h4>ناجح</h4>
                    <p style="color: var(--success);"><?php echo $mod_stats[$view_mod]['success'] ?? 0; ?></p>
                </div>
                <div class="stat-icon" style="background: rgba(16,185,129,0.15); color: var(--success);"><i class="fa-solid fa-circle-check"></i></div>
            </div>
            <div class="stat-card glass">
                <div class="stat-info">
                    <h4>فاشل</h4>
                    <p style="color: var(--danger);"><?php echo $mod_stats[$view_mod]['failed'] ?? 0; ?></p>
                </div>
                <div class="stat-icon" style="background: rgba(239,68,68,0.15); color: var(--danger);"><i class="fa-solid fa-circle-xmark"></i></div>
            </div>
            <div class="stat-card glass">
                <div class="stat-info">
                    <h4>قيد التنفيذ</h4>
                    <p style="color: var(--primary);"><?php echo $mod_stats[$view_mod]['in_progress'] ?? 0; ?></p>
                </div>
                <div class="stat-icon" style="background: rgba(0,240,255,0.15); color: var(--primary);"><i class="fa-solid fa-spinner"></i></div>
            </div>
        </div>

        <div class="table-responsive glass" style="border: none;">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>الاسم</th>
                        <th>الشركة</th>
                        <th>الهاتف</th>
                        <th>المصدر</th>
                        <th>الحالة</th>
                        <th>التاريخ</th>
                        <th>إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($clients)): ?>
                        <tr><td colspan="8" style="text-align: center; color: var(--text-muted); padding: 30px;">لا يوجد عملاء لهذا المودريتور</td></tr>
                    <?php else: ?>
                        <?php foreach ($clients as $i => $c): ?>
                            <tr>
                                <td data-label="#"><?php echo $i + 1; ?></td>
                                <td data-label="الاسم"><a href="admin_crm.php?view=<?php echo $c['id']; ?>" style="color: var(--primary); text-decoration: none;"><?php echo htmlspecialchars($c['name']); ?></a></td>
                                <td data-label="الشركة"><?php echo htmlspecialchars($c['company'] ?: '-'); ?></td>
                                <td data-label="الهاتف"><?php echo htmlspecialchars($c['phone'] ?: '-'); ?></td>
                                <td data-label="المصدر"><span class="badge badge-pending" style="font-size: 11px;"><?php echo htmlspecialchars($c['source']); ?></span></td>
                                <td data-label="الحالة">
                                    <span class="badge <?php
                                        $sc = ['new'=>'badge-pending','contacted'=>'badge-contacted','contracted'=>'badge-inprogress','in_progress'=>'badge-inprogress','completed'=>'badge-completed','failed'=>'badge-pending'];
                                        echo $sc[$c['status']] ?? 'badge-pending';
                                    ?>"><?php echo ['new'=>'جديد','contacted'=>'تم التواصل','contracted'=>'تم التعاقد','in_progress'=>'قيد التنفيذ','completed'=>'مكتمل','failed'=>'فاشل'][$c['status']] ?? $c['status']; ?></span>
                                </td>
                                <td data-label="التاريخ"><?php echo date('Y-m-d', strtotime($c['created_at'])); ?></td>
                                <td data-label="إجراءات"><a href="admin_crm.php?view=<?php echo $c['id']; ?>" class="action-btn"><i class="fa-solid fa-eye"></i></a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php } ?>
    <?php else: ?>
        <!-- Moderator Overview Cards -->
        <?php if (empty($moderators)): ?>
            <div class="glass" style="padding: 40px; text-align: center;">
                <p style="color: var(--text-muted);">لا يوجد مودريتورز بعد. قم بإنشاء مودريتور من صفحة <a href="admin_users.php" style="color: var(--primary);">إدارة المستخدمين</a></p>
            </div>
        <?php else: ?>
            <div class="stats-grid">
                <?php foreach ($moderators as $m): 
                    $s = $mod_stats[$m['id']];
                ?>
                    <div class="stat-card glass" style="cursor: pointer;" onclick="window.location='?mod_id=<?php echo $m['id']; ?>'">
                        <div class="stat-info">
                            <h4><i class="fa-solid fa-user"></i> <?php echo htmlspecialchars($m['username']); ?></h4>
                            <p style="font-size: 16px; font-weight: 400; margin-top: 5px;">
                                <span style="color: var(--text-muted);">الإجمالي: </span><strong><?php echo $s['total']; ?></strong>
                            </p>
                            <div style="display: flex; gap: 15px; margin-top: 10px; font-size: 14px;">
                                <span style="color: var(--success);"><i class="fa-solid fa-circle-check"></i> <?php echo $s['success']; ?> ناجح</span>
                                <span style="color: var(--danger);"><i class="fa-solid fa-circle-xmark"></i> <?php echo $s['failed']; ?> فاشل</span>
                                <span style="color: var(--primary);"><i class="fa-solid fa-spinner"></i> <?php echo $s['in_progress']; ?></span>
                            </div>
                            <?php if ($s['total'] > 0): ?>
                                <div style="margin-top: 10px; height: 6px; background: var(--border-color); border-radius: 3px; overflow: hidden;">
                                    <div style="height: 100%; width: <?php echo ($s['success'] / $s['total']) * 100; ?>%; background: var(--success); border-radius: 3px; display: inline-block;"></div>
                                    <div style="height: 100%; width: <?php echo ($s['failed'] / $s['total']) * 100; ?>%; background: var(--danger); border-radius: 3px; display: inline-block;"></div>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="stat-icon" style="background: rgba(255,255,255,0.05); color: var(--text-muted);">
                            <i class="fa-solid fa-chart-line"></i>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once 'footer.php'; ?>
