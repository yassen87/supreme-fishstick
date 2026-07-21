<?php
session_start();
require_once 'db.php';

function sendWhatsAppNotification($phone, $message) {
    // For now, we'll use WhatsApp's click-to-chat link
    // Later you can integrate with a service like Twilio, WhatsApp Business API, etc.
    // For this demo, we'll log the message for testing
    $logFile = __DIR__ . '/whatsapp_notifications.log';
    $logMessage = date('Y-m-d H:i:s') . " | Phone: $phone | Message: $message\n";
    file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
    return true;
}

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Handle form submissions
if (isset($_POST['save_offer'])) {
    $id = intval($_POST['offer_id'] ?? 0);
    $title = filter_input(INPUT_POST, 'title', FILTER_SANITIZE_SPECIAL_CHARS);
    $description = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_SPECIAL_CHARS);
    $link_url = filter_input(INPUT_POST, 'link_url', FILTER_SANITIZE_URL);
    $target_audience = $_POST['target_audience'] ?? 'all';
    $status = $_POST['status'] ?? 'draft';
    $priority = intval($_POST['priority'] ?? 1);
    $start_date = $_POST['start_date'] ?: null;
    $end_date = $_POST['end_date'] ?: null;
    
    $image_path = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array($ext, $allowed)) {
            $fname = 'offer_' . time() . '_' . uniqid() . '.' . $ext;
            $dest = __DIR__ . '/uploads/offers/' . $fname;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                $image_path = 'uploads/offers/' . $fname;
            }
        }
    }
    
    $old_status = null;
    if ($id > 0) {
        // Get old status
        $old_stmt = $db->prepare("SELECT status FROM offers WHERE id = :id");
        $old_stmt->execute([':id' => $id]);
        $old_status = $old_stmt->fetchColumn();
    }
    
    if ($id > 0) {
        // Update
        if ($image_path) {
            // Get old image to delete
            $old = $db->prepare("SELECT image_path FROM offers WHERE id = :id");
            $old->execute([':id' => $id]);
            $old_img = $old->fetchColumn();
            if ($old_img && file_exists(__DIR__ . '/' . $old_img)) {
                @unlink(__DIR__ . '/' . $old_img);
            }
            $db->prepare("UPDATE offers SET title=:t, description=:d, image_path=:img, link_url=:l, target_audience=:ta, status=:s, priority=:p, start_date=:sd, end_date=:ed, updated_at=datetime('now','localtime') WHERE id=:id")
                ->execute([':t'=>$title, ':d'=>$description, ':img'=>$image_path, ':l'=>$link_url, ':ta'=>$target_audience, ':s'=>$status, ':p'=>$priority, ':sd'=>$start_date, ':ed'=>$end_date, ':id'=>$id]);
        } else {
            $db->prepare("UPDATE offers SET title=:t, description=:d, link_url=:l, target_audience=:ta, status=:s, priority=:p, start_date=:sd, end_date=:ed, updated_at=datetime('now','localtime') WHERE id=:id")
                ->execute([':t'=>$title, ':d'=>$description, ':l'=>$link_url, ':ta'=>$target_audience, ':s'=>$status, ':p'=>$priority, ':sd'=>$start_date, ':ed'=>$end_date, ':id'=>$id]);
        }
    } else {
        // Insert
        $db->prepare("INSERT INTO offers (title, description, image_path, link_url, target_audience, status, priority, start_date, end_date, created_by, created_at, updated_at) VALUES (:t, :d, :img, :l, :ta, :s, :p, :sd, :ed, :by, datetime('now','localtime'), datetime('now','localtime'))")
            ->execute([':t'=>$title, ':d'=>$description, ':img'=>$image_path, ':l'=>$link_url, ':ta'=>$target_audience, ':s'=>$status, ':p'=>$priority, ':sd'=>$start_date, ':ed'=>$end_date, ':by'=>$user_id]);
        $id = $db->lastInsertId();
    }
    
    // Check if offer is being published (old status was draft or new status is published)
    if (($old_status === 'draft' && $status === 'published') || (!$id && $status === 'published')) {
        // Create notifications for users
        $user_query = "SELECT id, username, whatsapp, phone, whatsapp_enabled FROM users WHERE 1=1";
        $params = [];
        if ($target_audience !== 'all') {
            $user_query .= " AND role = :role";
            $params[':role'] = $target_audience;
        }
        $stmt = $db->prepare($user_query);
        $stmt->execute($params);
        $users = $stmt->fetchAll();
        
        foreach ($users as $user) {
            // Create database notification
            $notif_stmt = $db->prepare("INSERT INTO notifications (user_id, title, message, type, created_at) VALUES (:uid, :title, :msg, 'offer', datetime('now','localtime'))");
            $notif_stmt->execute([
                ':uid' => $user['id'],
                ':title' => "عرض جديد: $title",
                ':msg' => $description ?: "شاهد العرض الجديد الآن!"
            ]);
            
            // Send WhatsApp notification if enabled
            if (!empty($user['whatsapp']) && $user['whatsapp_enabled']) {
                $whatsapp_msg = "🔔 عرض جديد من TransSystem!\n\n" .
                                "🎁 العنوان: $title\n" .
                                ($description ? "📝 الوصف: $description\n" : '') .
                                ($link_url ? "🔗 الرابط: $link_url\n" : '') .
                                "\nتابعنا للمزيد من العروض!";
                sendWhatsAppNotification($user['whatsapp'], $whatsapp_msg);
            }
        }
    }
    
    $_SESSION['admin_msg'] = $id ? 'تم تحديث العرض' : 'تم إضافة العرض';
    header('Location: admin_offers.php');
    exit;
}

if (isset($_POST['delete_offer'])) {
    $id = intval($_POST['offer_id']);
    $old = $db->prepare("SELECT image_path FROM offers WHERE id = :id");
    $old->execute([':id' => $id]);
    $old_img = $old->fetchColumn();
    if ($old_img && file_exists(__DIR__ . '/' . $old_img)) {
        @unlink(__DIR__ . '/' . $old_img);
    }
    $db->prepare("DELETE FROM offers WHERE id = :id")->execute([':id' => $id]);
    $db->prepare("DELETE FROM offer_views WHERE offer_id = :id")->execute([':id' => $id]);
    $db->prepare("DELETE FROM notifications WHERE type = 'offer' AND title LIKE :pattern")->execute([':pattern' => "%$id%"]); // optional
    $_SESSION['admin_msg'] = 'تم حذف العرض';
    header('Location: admin_offers.php');
    exit;
}

if (isset($_POST['toggle_status'])) {
    $id = intval($_POST['offer_id']);
    $current = $db->prepare("SELECT status, title, description, link_url, target_audience FROM offers WHERE id = :id");
    $current->execute([':id' => $id]);
    $offer = $current->fetch();
    $old_status = $offer['status'];
    $new_status = $old_status === 'published' ? 'draft' : 'published';
    $db->prepare("UPDATE offers SET status = :s, updated_at = datetime('now','localtime') WHERE id = :id")
        ->execute([':s' => $new_status, ':id' => $id]);
    
    if ($old_status === 'draft' && $new_status === 'published') {
        // Send notifications
        $user_query = "SELECT id, username, whatsapp, phone, whatsapp_enabled FROM users WHERE 1=1";
        $params = [];
        if ($offer['target_audience'] !== 'all') {
            $user_query .= " AND role = :role";
            $params[':role'] = $offer['target_audience'];
        }
        $stmt = $db->prepare($user_query);
        $stmt->execute($params);
        $users = $stmt->fetchAll();
        
        foreach ($users as $user) {
            $notif_stmt = $db->prepare("INSERT INTO notifications (user_id, title, message, type, created_at) VALUES (:uid, :title, :msg, 'offer', datetime('now','localtime'))");
            $notif_stmt->execute([
                ':uid' => $user['id'],
                ':title' => "عرض جديد: {$offer['title']}",
                ':msg' => $offer['description'] ?: "شاهد العرض الجديد الآن!"
            ]);
            
            if (!empty($user['whatsapp']) && $user['whatsapp_enabled']) {
                $whatsapp_msg = "🔔 عرض جديد من TransSystem!\n\n" .
                                "🎁 العنوان: {$offer['title']}\n" .
                                ($offer['description'] ? "📝 الوصف: {$offer['description']}\n" : '') .
                                ($offer['link_url'] ? "🔗 الرابط: {$offer['link_url']}\n" : '') .
                                "\nتابعنا للمزيد من العروض!";
                sendWhatsAppNotification($user['whatsapp'], $whatsapp_msg);
            }
        }
    }
    
    $_SESSION['admin_msg'] = 'تم تغيير الحالة';
    header('Location: admin_offers.php');
    exit;
}

// Filters
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

$where = "WHERE 1=1";
$params = [];

if ($status_filter && in_array($status_filter, ['draft', 'published', 'archived'])) {
    $where .= " AND status = :status";
    $params[':status'] = $status_filter;
}
if ($search) {
    $where .= " AND (title LIKE :search OR description LIKE :search)";
    $params[':search'] = "%$search%";
}

$sql = "SELECT * FROM offers $where ORDER BY 
    CASE status WHEN 'published' THEN 1 WHEN 'draft' THEN 2 ELSE 3 END,
    priority DESC, created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$offers = $stmt->fetchAll();

// Stats
$stats = [
    'total' => $db->query("SELECT COUNT(*) FROM offers")->fetchColumn(),
    'published' => $db->query("SELECT COUNT(*) FROM offers WHERE status = 'published'")->fetchColumn(),
    'draft' => $db->query("SELECT COUNT(*) FROM offers WHERE status = 'draft'")->fetchColumn(),
    'archived' => $db->query("SELECT COUNT(*) FROM offers WHERE status = 'archived'")->fetchColumn(),
];

require_once 'header.php';
?>

<div class="container" style="margin-top: 120px; margin-bottom: 60px;">
    <div class="admin-title-section">
        <div>
            <h2 class="admin-page-title"><i class="fa-solid fa-bullhorn"></i> إدارة العروض والإعلانات</h2>
            <p style="color: var(--text-muted);">إنشاء عروض بالصور والنصوص وإرسالها للمستخدمين</p>
        </div>
        <button class="cta-btn" onclick="openOfferModal()" style="margin-top: 10px;"><i class="fa-solid fa-plus"></i> عرض جديد</button>
    </div>

    <?php if (isset($_SESSION['admin_msg'])): ?>
        <div class="alert alert-success" style="margin-bottom: 20px;"><?php echo $_SESSION['admin_msg']; unset($_SESSION['admin_msg']); ?></div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stats-grid" style="margin-bottom: 25px;">
        <div class="stat-card glass">
            <div class="stat-info">
                <h4>إجمالي العروض</h4>
                <p style="font-size: 24px; font-weight: 800; color: var(--primary);"><?php echo $stats['total']; ?></p>
            </div>
            <div class="stat-icon" style="background: rgba(0,240,255,0.1); color: var(--primary);"><i class="fa-solid fa-bullhorn"></i></div>
        </div>
        <div class="stat-card glass">
            <div class="stat-info">
                <h4>منشورة</h4>
                <p style="font-size: 24px; font-weight: 800; color: var(--success);"><?php echo $stats['published']; ?></p>
            </div>
            <div class="stat-icon" style="background: rgba(16,185,129,0.1); color: var(--success);"><i class="fa-solid fa-check-circle"></i></div>
        </div>
        <div class="stat-card glass">
            <div class="stat-info">
                <h4>مسودات</h4>
                <p style="font-size: 24px; font-weight: 800; color: var(--warning);"><?php echo $stats['draft']; ?></p>
            </div>
            <div class="stat-icon" style="background: rgba(245,158,11,0.1); color: var(--warning);"><i class="fa-solid fa-pen"></i></div>
        </div>
        <div class="stat-card glass">
            <div class="stat-info">
                <h4>مؤرشفة</h4>
                <p style="font-size: 24px; font-weight: 800; color: var(--text-muted);"><?php echo $stats['archived']; ?></p>
            </div>
            <div class="stat-icon" style="background: rgba(255,255,255,0.05); color: var(--text-muted);"><i class="fa-solid fa-box-archive"></i></div>
        </div>
    </div>

    <!-- Filters -->
    <div class="glass" style="padding: 20px; margin-bottom: 25px;">
        <form method="GET" style="display: flex; flex-wrap: wrap; gap: 15px; align-items: flex-end;">
            <div style="flex: 1; min-width: 250px;">
                <label style="font-size: 12px; color: var(--text-muted); display: block; margin-bottom: 5px;">البحث</label>
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="عنوان، وصف..." style="width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--bg-card); color: var(--text-main);">
            </div>
            <div style="min-width: 150px;">
                <label style="font-size: 12px; color: var(--text-muted); display: block; margin-bottom: 5px;">الحالة</label>
                <select name="status" style="width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--bg-card); color: var(--text-main);">
                    <option value="">جميع الحالات</option>
                    <option value="published" <?php echo $status_filter==='published'?'selected':''; ?>>منشورة</option>
                    <option value="draft" <?php echo $status_filter==='draft'?'selected':''; ?>>مسودات</option>
                    <option value="archived" <?php echo $status_filter==='archived'?'selected':''; ?>>مؤرشفة</option>
                </select>
            </div>
            <button type="submit" class="cta-btn" style="padding: 10px 20px;"><i class="fa-solid fa-filter"></i> تصفية</button>
            <a href="admin_offers.php" class="cta-btn btn-ghost" style="padding: 10px 20px;"><i class="fa-solid fa-xmark"></i> مسح</a>
        </form>
    </div>

    <!-- Offers Table -->
    <div class="glass" style="padding: 20px;">
        <h4 style="font-size: 16px; font-weight: 700; margin-bottom: 15px; color: var(--primary);"><i class="fa-solid fa-table-list"></i> قائمة العروض</h4>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>الصورة</th>
                        <th>العنوان</th>
                        <th>الوصف</th>
                        <th>الجمهور</th>
                        <th>الحالة</th>
                        <th>الأولوية</th>
                        <th>الفترة</th>
                        <th>المشاهدات/النقرات</th>
                        <th>التاريخ</th>
                        <th>إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($offers)): ?>
                        <tr>
                            <td colspan="11" style="text-align: center; color: var(--text-muted); padding: 30px;">لا توجد عروض</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($offers as $i => $o): ?>
                        <tr>
                            <td><?php echo $i + 1; ?></td>
                            <td>
                                <?php if ($o['image_path']): ?>
                                    <img src="<?php echo $o['image_path']; ?>" alt="" style="width: 60px; height: 40px; object-fit: cover; border-radius: 6px; border: 1px solid var(--border-color);">
                                <?php else: ?>
                                    <span style="color: var(--text-muted); font-size: 12px;">—</span>
                                <?php endif; ?>
                            </td>
                            <td><strong><?php echo htmlspecialchars($o['title']); ?></strong></td>
                            <td style="max-width: 200px; color: var(--text-muted); font-size: 13px;"><?php echo htmlspecialchars(mb_substr($o['description'] ?? '', 0, 80)); ?></td>
                            <td>
                                <span class="badge" style="font-size: 11px; background: var(--bg-card);">
                                    <?php
                                        $aud = ['all'=>'الكل','clients'=>'العملاء','programmers'=>'المبرمجين','moderators'=>'المشرفين'];
                                        echo $aud[$o['target_audience']] ?? $o['target_audience'];
                                    ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?php echo $o['status']==='published'?'badge-completed':($o['status']==='draft'?'badge-pending':'badge-pending'); ?>">
                                    <?php echo $o['status']==='published'?'منشور':($o['status']==='draft'?'مسودة':'مؤرشف'); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?php echo $o['priority']>=3?'badge-completed':($o['priority']>=2?'badge-inprogress':'badge-pending'); ?>">
                                    <?php echo $o['priority']>=3?'عالية':($o['priority']>=2?'متوسطة':'منخفضة'); ?>
                                </span>
                            </td>
                            <td style="font-size: 12px; color: var(--text-muted);">
                                <?php if ($o['start_date']): ?>
                                    <?php echo date('Y-m-d', strtotime($o['start_date'])); ?>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                                <?php if ($o['end_date']): ?>
                                    → <?php echo date('Y-m-d', strtotime($o['end_date'])); ?>
                                <?php endif; ?>
                            </td>
                            <td style="font-size: 12px; color: var(--text-muted);"><?php echo $o['view_count']; ?> / <?php echo $o['click_count']; ?></td>
                            <td style="font-size: 12px; color: var(--text-muted);"><?php echo date('Y-m-d', strtotime($o['created_at'])); ?></td>
                            <td>
                                <button class="action-btn" onclick="openOfferModal(<?php echo htmlspecialchars(json_encode($o), ENT_QUOTES, 'UTF-8'); ?>)" style="padding: 6px 10px; font-size: 12px;"><i class="fa-solid fa-pen"></i></button>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('تغيير الحالة؟')">
                                    <input type="hidden" name="offer_id" value="<?php echo $o['id']; ?>">
                                    <button type="submit" name="toggle_status" class="action-btn" style="padding: 6px 10px; font-size: 12px;"><i class="fa-solid <?php echo $o['status']==='published'?'fa-pause':'fa-play'; ?>"></i></button>
                                </form>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('حذف العرض نهائياً؟')">
                                    <input type="hidden" name="offer_id" value="<?php echo $o['id']; ?>">
                                    <button type="submit" name="delete_offer" class="action-btn btn-danger" style="padding: 6px 10px; font-size: 12px;"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Offer Modal -->
<div id="offerModal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 1000; align-items: center; justify-content: center; padding: 20px;">
    <div class="glass" style="width: 100%; max-width: 800px; max-height: 90vh; padding: 30px; margin: 20px; overflow-y: auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="font-size: 20px; font-weight: 700; color: var(--primary);" id="modalTitle"><i class="fa-solid fa-plus-circle"></i> عرض جديد</h3>
            <button onclick="closeOfferModal()" style="background: none; border: none; font-size: 24px; color: var(--text-muted); cursor: pointer;">&times;</button>
        </div>
        
        <form method="POST" enctype="multipart/form-data" id="offerForm">
            <input type="hidden" name="offer_id" id="offer_id">
            
            <div class="form-group" style="margin-bottom: 15px;">
                <label style="font-size: 13px; display: block; margin-bottom: 5px;">عنوان العرض *</label>
                <input type="text" name="title" id="offer_title" required style="width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--bg-card); color: var(--text-main);">
            </div>
            
            <div class="form-group" style="margin-bottom: 15px;">
                <label style="font-size: 13px; display: block; margin-bottom: 5px;">الوصف</label>
                <textarea name="description" id="offer_description" rows="4" style="width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--bg-card); color: var(--text-main);"></textarea>
            </div>
            
            <div class="form-group" style="margin-bottom: 15px;">
                <label style="font-size: 13px; display: block; margin-bottom: 5px;">رابط العرض (اختياري)</label>
                <input type="url" name="link_url" id="offer_link_url" placeholder="https://example.com/offer" style="width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--bg-card); color: var(--text-main);">
            </div>
            
            <div class="form-group" style="margin-bottom: 15px;">
                <label style="font-size: 13px; display: block; margin-bottom: 5px;">الصورة (JPG, PNG, GIF, WebP)</label>
                <input type="file" name="image" id="offer_image" accept="image/*" style="width: 100%; padding: 8px;">
                <div id="imagePreview" style="margin-top: 10px; display: none;">
                    <img id="previewImg" src="" alt="" style="max-width: 200px; max-height: 150px; border-radius: 8px; border: 1px solid var(--border-color);">
                </div>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label style="font-size: 13px;">الجمهور المستهدف</label>
                    <select name="target_audience" id="offer_target" style="width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--bg-card); color: var(--text-main);">
                        <option value="all">الكل</option>
                        <option value="clients">العملاء</option>
                        <option value="programmers">المبرمجين</option>
                        <option value="moderators">المشرفين</option>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label style="font-size: 13px;">الحالة</label>
                    <select name="status" id="offer_status" style="width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--bg-card); color: var(--text-main);">
                        <option value="draft">مسودة</option>
                        <option value="published">منشور</option>
                        <option value="archived">مؤرشف</option>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label style="font-size: 13px;">الأولوية</label>
                    <select name="priority" id="offer_priority" style="width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--bg-card); color: var(--text-main);">
                        <option value="1">منخفضة</option>
                        <option value="2" selected>متوسطة</option>
                        <option value="3">عالية</option>
                    </select>
                </div>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label style="font-size: 13px;">تاريخ البداية</label>
                    <input type="date" name="start_date" id="offer_start" style="width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--bg-card); color: var(--text-main);">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label style="font-size: 13px;">تاريخ النهاية</label>
                    <input type="date" name="end_date" id="offer_end" style="width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--bg-card); color: var(--text-main);">
                </div>
            </div>
            
            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" onclick="closeOfferModal()" class="cta-btn btn-ghost" style="padding: 10px 20px;"><i class="fa-solid fa-xmark"></i> إلغاء</button>
                <button type="submit" name="save_offer" class="cta-btn" style="padding: 10px 20px;"><i class="fa-solid fa-save"></i> حفظ</button>
            </div>
        </form>
    </div>
</div>

<script>
function openOfferModal(offer = null) {
    const form = document.getElementById('offerForm');
    form.reset();
    document.getElementById('imagePreview').style.display = 'none';
    document.getElementById('modalTitle').innerHTML = offer ? '<i class="fa-solid fa-pen"></i> تعديل العرض' : '<i class="fa-solid fa-plus-circle"></i> عرض جديد';
    
    if (offer) {
        document.getElementById('offer_id').value = offer.id;
        document.getElementById('offer_title').value = offer.title;
        document.getElementById('offer_description').value = offer.description || '';
        document.getElementById('offer_link_url').value = offer.link_url || '';
        document.getElementById('offer_target').value = offer.target_audience || 'all';
        document.getElementById('offer_status').value = offer.status || 'draft';
        document.getElementById('offer_priority').value = offer.priority || 2;
        document.getElementById('offer_start').value = offer.start_date ? offer.start_date.split(' ')[0] : '';
        document.getElementById('offer_end').value = offer.end_date ? offer.end_date.split(' ')[0] : '';
        
        if (offer.image_path) {
            document.getElementById('previewImg').src = offer.image_path;
            document.getElementById('imagePreview').style.display = 'block';
        }
    }
    
    document.getElementById('offerModal').style.display = 'flex';
}

function closeOfferModal() {
    document.getElementById('offerModal').style.display = 'none';
}

document.getElementById('offer_image').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('previewImg').src = e.target.result;
            document.getElementById('imagePreview').style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
});

document.getElementById('offerModal').addEventListener('click', function(e) {
    if (e.target === this) closeOfferModal();
});
</script>

<?php require_once 'footer.php'; ?>