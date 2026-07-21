<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

// Track view when user clicks on offer
if (isset($_GET['view_offer'])) {
    $oid = intval($_GET['view_offer']);
    $offer = $db->prepare("SELECT * FROM offers WHERE id = :id AND status = 'published'");
    $offer->execute([':id' => $oid]);
    $offer = $offer->fetch();
    
    if ($offer) {
        // Increment view count
        $db->prepare("UPDATE offers SET view_count = view_count + 1 WHERE id = :id")->execute([':id' => $oid]);
        
        // Log view
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $db->prepare("INSERT INTO offer_views (offer_id, user_id, ip_address, user_agent) VALUES (:oid, :uid, :ip, :ua)")
            ->execute([':oid' => $oid, ':uid' => $user_id, ':ip' => $ip, ':ua' => $ua]);
        
        // If there's a link, redirect
        if ($offer['link_url']) {
            header('Location: ' . $offer['link_url']);
            exit;
        }
    }
    header('Location: offers.php');
    exit;
}

// Get published offers for this user's role
$audience_map = [
    'admin' => 'all',
    'client' => 'clients',
    'programmer' => 'programmers',
    'moderator' => 'moderators'
];
$my_audience = $audience_map[$user_role] ?? 'all';

$where = "WHERE status = 'published' AND (target_audience = 'all' OR target_audience = :audience)";
$params = [':audience' => $my_audience];

// Check date validity
$date_func = isset($using_fallback) && $using_fallback ? "datetime('now','localtime')" : "NOW()";
$where .= " AND (start_date IS NULL OR start_date <= $date_func) 
            AND (end_date IS NULL OR end_date >= $date_func)";

$offers = $db->prepare("SELECT * FROM offers $where ORDER BY priority DESC, created_at DESC");
$offers->execute($params);
$offers = $offers->fetchAll();

require_once 'header.php';
?>

<div class="container" style="margin-top: 120px; margin-bottom: 60px;">
    <div class="admin-title-section">
        <div>
            <h2 class="admin-page-title"><i class="fa-solid fa-gift"></i> العروض والإعلانات</h2>
            <p style="color: var(--text-muted);">أحدث العروض المتاحة لك</p>
        </div>
    </div>

    <?php if (empty($offers)): ?>
        <div class="glass" style="padding: 60px; text-align: center;">
            <i class="fa-solid fa-gift" style="font-size: 60px; color: var(--text-muted); margin-bottom: 20px;"></i>
            <h3 style="color: var(--text-main); margin-bottom: 10px;">لا توجد عروض حالياً</h3>
            <p style="color: var(--text-muted);">تحقق لاحقاً للعروض الجديدة</p>
        </div>
    <?php else: ?>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 25px;">
            <?php foreach ($offers as $o): ?>
            <div class="glass" style="padding: 0; overflow: hidden; transition: transform 0.3s, box-shadow 0.3s;" onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 15px 35px rgba(0,240,255,0.1)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='none'">
                <?php if ($o['image_path']): ?>
                    <div style="height: 180px; overflow: hidden; position: relative;">
                        <img src="<?php echo $o['image_path']; ?>" alt="<?php echo htmlspecialchars($o['title']); ?>" style="width: 100%; height: 100%; object-fit: cover; transition: transform 0.3s;">
                        <div style="position: absolute; top: 15px; left: 15px;">
                            <span class="badge" style="font-size: 11px; background: var(--accent); color: #000; padding: 4px 10px; border-radius: 20px;">
                                <i class="fa-solid fa-fire"></i> عرض
                            </span>
                        </div>
                        <?php if ($o['priority'] >= 3): ?>
                            <div style="position: absolute; top: 15px; right: 15px;">
                                <span class="badge" style="font-size: 11px; background: var(--danger); color: #fff; padding: 4px 10px; border-radius: 20px;">
                                    <i class="fa-solid fa-bolt"></i> عاجل
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div style="height: 120px; background: linear-gradient(135deg, var(--primary), var(--accent)); display: flex; align-items: center; justify-content: center;">
                        <i class="fa-solid fa-gift" style="font-size: 40px; color: rgba(255,255,255,0.3);"></i>
                    </div>
                <?php endif; ?>
                
                <div style="padding: 20px;">
                    <h3 style="font-size: 18px; font-weight: 700; margin-bottom: 10px; color: var(--text-main);"><?php echo htmlspecialchars($o['title']); ?></h3>
                    
                    <?php if ($o['description']): ?>
                        <p style="color: var(--text-muted); font-size: 14px; line-height: 1.6; margin-bottom: 15px; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;"><?php echo htmlspecialchars($o['description']); ?></p>
                    <?php endif; ?>
                    
                    <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap; margin-bottom: 15px; font-size: 12px;">
                        <span class="badge" style="background: var(--bg-card); color: var(--primary);">
                            <i class="fa-solid fa-users"></i> 
                            <?php 
                                $aud = ['all'=>'الكل','clients'=>'العملاء','programmers'=>'المبرمجين','moderators'=>'المشرفين'];
                                echo $aud[$o['target_audience']] ?? $o['target_audience'];
                            ?>
                        </span>
                        <?php if ($o['end_date']): ?>
                            <span class="badge" style="background: var(--bg-card); color: var(--warning);">
                                <i class="fa-solid fa-calendar-xmark"></i> ينتهي <?php echo date('Y-m-d', strtotime($o['end_date'])); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    
                    <div style="display: flex; gap: 10px;">
                        <button class="cta-btn" onclick="viewOffer(<?php echo $o['id']; ?>)" style="flex: 1; padding: 12px; font-size: 13px;">
                            <i class="fa-solid fa-eye"></i> عرض التفاصيل
                        </button>
                        <?php if ($o['link_url']): ?>
                            <a href="<?php echo htmlspecialchars($o['link_url']); ?>" target="_blank" class="cta-btn btn-ghost" style="padding: 12px 20px; font-size: 13px; white-space: nowrap;">
                                <i class="fa-solid fa-external-link-alt"></i> الرابط
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Offer Detail Modal -->
<div id="offerDetailModal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 1000; align-items: center; justify-content: center; padding: 20px;">
    <div class="glass" style="width: 100%; max-width: 600px; max-height: 90vh; padding: 30px; margin: 20px; overflow-y: auto; position: relative;">
        <button onclick="closeOfferDetail()" style="position: absolute; top: 15px; left: 15px; background: none; border: none; font-size: 24px; color: var(--text-muted); cursor: pointer;">&times;</button>
        <div id="offerDetailContent"></div>
    </div>
</div>

<script>
function viewOffer(offerId) {
    fetch('offers.php?view_offer=' + offerId)
        .then(response => {
            if (response.redirected) {
                window.location.href = response.url;
            }
        });
}

function openOfferDetail(offer) {
    document.getElementById('offerDetailContent').innerHTML = `
        ${offer.image_path ? `<img src="${offer.image_path}" alt="" style="width: 100%; max-height: 300px; object-fit: cover; border-radius: 12px; margin-bottom: 20px;">` : ''}
        <h3 style="font-size: 22px; font-weight: 800; margin-bottom: 15px; color: var(--text-main);">${offer.title}</h3>
        ${offer.description ? `<p style="color: var(--text-muted); line-height: 1.7; margin-bottom: 20px;">${offer.description}</p>` : ''}
        <div style="display: flex; gap: 15px; flex-wrap: wrap; margin-bottom: 20px; font-size: 13px;">
            <span class="badge" style="background: var(--bg-card); color: var(--primary);">
                <i class="fa-solid fa-users"></i> ${['all'=>'الكل','clients'=>'العملاء','programmers'=>'المبرمجين','moderators'=>'المشرفين'][offer.target_audience] || offer.target_audience}
            </span>
            ${offer.end_date ? `<span class="badge" style="background: var(--bg-card); color: var(--warning);"><i class="fa-solid fa-calendar-xmark"></i> ينتهي ${offer.end_date.split(' ')[0]}</span>` : ''}
            <span class="badge" style="background: var(--bg-card); color: var(--text-muted);">
                <i class="fa-solid fa-eye"></i> ${offer.view_count} مشاهدة
            </span>
        </div>
        <div style="display: flex; gap: 10px; justify-content: flex-end;">
            ${offer.link_url ? `<a href="${offer.link_url}" target="_blank" class="cta-btn"><i class="fa-solid fa-external-link-alt"></i> فتح الرابط</a>` : ''}
            <button onclick="closeOfferDetail()" class="cta-btn btn-ghost"><i class="fa-solid fa-xmark"></i> إغلاق</button>
        </div>
    `;
    document.getElementById('offerDetailModal').style.display = 'flex';
}

function closeOfferDetail() {
    document.getElementById('offerDetailModal').style.display = 'none';
}

document.getElementById('offerDetailModal').addEventListener('click', function(e) {
    if (e.target === this) closeOfferDetail();
});

// Make cards clickable to open detail
document.querySelectorAll('.glass[onmouseover]').forEach(card => {
    card.style.cursor = 'pointer';
    card.addEventListener('click', function(e) {
        if (!e.target.closest('button, a')) {
            const offerId = this.querySelector('button[onclick^="viewOffer"]').getAttribute('onclick').match(/\d+/)[0];
            openOfferDetail(JSON.parse('<?php echo json_encode($offers, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>').find(o => o.id == offerId));
        }
    });
});
</script>

<?php require_once 'footer.php'; ?>