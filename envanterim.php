<?php
session_start();
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('giris.php');
}

$user = currentUser($db);
$mc_delivery = getMcUsername($user);

try {
    $cols = $db->query("SHOW COLUMNS FROM orders")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('product_id', $cols)) $db->exec("ALTER TABLE orders ADD COLUMN product_id INT(11) NULL AFTER user_id");
    if (!in_array('is_used', $cols))    $db->exec("ALTER TABLE orders ADD COLUMN is_used TINYINT(1) DEFAULT 0");
} catch(Exception $e) {}

if (isset($_POST['action']) && $_POST['action'] === 'use_item') {
    @ob_clean();
    header('Content-Type: application/json');
    $order_id = (int)$_POST['order_id'];
    
    $stmt = $db->prepare("SELECT o.*, p.command, p.name FROM orders o JOIN products p ON o.product_id = p.id WHERE o.id = ? AND o.user_id = ?");
    $stmt->execute([$order_id, $user['id']]);
    $order = $stmt->fetch();

    if ($order) {
        if ($order['is_used'] == 1) {
            echo json_encode(['status' => 'error', 'message' => 'Bu eşyayı zaten kullandınız.']);
            exit;
        }
        
        $cmd = !empty($order['command']) ? $order['command'] : "say {player} envanterinden " . $order['name'] . " kullandi!";
        $cmd = str_replace('{player}', $mc_delivery, $cmd);

        try {
            $db->beginTransaction();
            $db->prepare("UPDATE orders SET is_used = 1 WHERE id = ?")->execute([$order_id]);
            $db->prepare("INSERT INTO admin_gifts (mc_username, item_command, note, given_by, created_at, status) VALUES (?, ?, ?, 0, NOW(), 'pending')")->execute([$mc_delivery, $cmd, 'Envanter Teslimatı']);
            $db->commit();
            
            echo json_encode(['status' => 'success', 'message' => 'Eşya başarıyla <b>' . sanitize($mc_delivery) . '</b> hesabına gönderildi!']);
            exit;
        } catch (Exception $e) {
            $db->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Kullanım sırasında bir hata oluştu.']);
            exit;
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Sipariş bulunamadı veya size ait değil.']);
        exit;
    }
}

$page_title = 'Envanterim';
include 'header.php';

$inv_stmt = $db->prepare("
    SELECT o.id as order_id, o.created_at, o.is_used, 
           p.name, p.id as pid, p.description, 
           s.display_name as server_name, c.name as cat_name 
    FROM orders o 
    JOIN products p ON o.product_id = p.id 
    LEFT JOIN servers s ON p.server_id = s.id 
    LEFT JOIN product_categories c ON p.category_id = c.id 
    WHERE o.user_id = ? 
    ORDER BY o.is_used ASC, o.created_at DESC
");
$inv_stmt->execute([$user['id']]);
$inventory = $inv_stmt->fetchAll();
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700;9..40,800&display=swap');

:root {
    --ix-bg: #09090b;
    --ix-card: rgba(24, 24, 27, 0.6);
    --ix-card-solid: #18181b;
    --ix-card-hover: rgba(39, 39, 42, 0.8);
    --ix-border: rgba(255, 255, 255, 0.08);
    --ix-border-hover: rgba(255, 255, 255, 0.15);
    --ix-text: #ffffff;
    --ix-text-sec: #a1a1aa;
    --ix-text-dim: #71717a;
    --ix-accent: #8b5cf6;
    --ix-accent-glow: rgba(139, 92, 246, 0.15);
    --ix-primary: #3b82f6;
    --ix-success: #10b981;
    --ix-warning: #f59e0b;
    --ix-danger: #ef4444;
    --glass-shine: linear-gradient(135deg, rgba(255,255,255,0.05) 0%, transparent 100%);
    --shadow-color: rgba(0, 0, 0, 0.4);
}

html[data-theme="light"] {
    --ix-bg: #f4f4f5;
    --ix-card: rgba(255, 255, 255, 0.8);
    --ix-card-solid: #ffffff;
    --ix-card-hover: rgba(255, 255, 255, 1);
    --ix-border: rgba(0, 0, 0, 0.06);
    --ix-border-hover: rgba(0, 0, 0, 0.12);
    --ix-text: #09090b;
    --ix-text-sec: #52525b;
    --ix-text-dim: #a1a1aa;
    --ix-accent: #6d28d9;
    --ix-accent-glow: rgba(109, 40, 217, 0.1);
    --glass-shine: linear-gradient(135deg, rgba(255,255,255,0.8) 0%, transparent 100%);
    --shadow-color: rgba(0, 0, 0, 0.05);
}

body { background-color: var(--ix-bg); transition: background-color 0.3s ease; margin: 0; padding: 0; }

.ix-container { font-family: 'DM Sans', sans-serif; -webkit-font-smoothing: antialiased; max-width: 1200px; margin: 0 auto; padding: 40px 20px; color: var(--ix-text); }
.ix-syne { font-family: 'Syne', sans-serif; letter-spacing: -0.02em; }

@keyframes ixFadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }

.ix-breadcrumb { display: flex; align-items: center; gap: 10px; background: var(--ix-card); padding: 12px 24px; border-radius: 16px; font-size: 12px; font-weight: 700; color: var(--ix-text-sec); text-transform: uppercase; margin-bottom: 40px; border: 1px solid var(--ix-border); backdrop-filter: blur(20px); }
.ix-breadcrumb a { color: var(--ix-text-sec); text-decoration: none; transition: 0.3s; }
.ix-breadcrumb a:hover, .ix-breadcrumb .active { color: var(--ix-text); }

.ix-hero { position: relative; padding: 50px; margin-bottom: 50px; background: var(--ix-card); border: 1px solid var(--ix-border); border-radius: 36px; box-shadow: 0 20px 50px var(--shadow-color), inset 0 1px 0 rgba(255,255,255,0.05); backdrop-filter: blur(30px); display: flex; flex-direction: column; overflow: hidden; animation: ixFadeUp 0.8s ease-out; }
.ix-hero::before { content: ''; position: absolute; top: -150px; right: -100px; width: 400px; height: 400px; background: radial-gradient(circle, rgba(16,185,129,0.15), transparent 70%); z-index: -1; pointer-events: none; filter: blur(40px); }

.ix-hero-tag { display: inline-flex; align-items: center; gap: 8px; padding: 6px 16px; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); border-radius: 100px; color: var(--ix-success); font-size: 12px; font-weight: 800; margin-bottom: 16px; text-transform: uppercase; letter-spacing: 1px; }
.ix-hero h1 { font-size: 40px; font-weight: 800; line-height: 1.1; margin-bottom: 12px; color: var(--ix-text); }
.ix-hero p { font-size: 15px; color: var(--ix-text-sec); line-height: 1.7; font-weight: 500; margin-bottom: 24px; max-width: 600px; }

.ix-user-info { display: inline-flex; align-items: center; gap: 10px; padding: 10px 20px; border-radius: 16px; background: rgba(99,102,241,0.08); border: 1px solid rgba(99,102,241,0.18); font-size: 13px; font-weight: 700; color: #a5b4fc; }

.inv-empty { padding: 80px 20px; text-align: center; background: var(--ix-card); border-radius: 32px; border: 1px solid var(--ix-border); }
.inv-empty i { font-size: 48px; color: var(--ix-text-dim); margin-bottom: 20px; opacity: 0.5; }
.inv-empty h3 { font-size: 20px; font-weight: 800; color: var(--ix-text); margin-bottom: 10px; font-family: 'Syne', sans-serif; }
.inv-empty p { font-size: 14px; color: var(--ix-text-sec); margin-bottom: 24px; }
.inv-empty a { display: inline-flex; align-items: center; gap: 8px; padding: 12px 28px; background: var(--ix-accent); color: #fff; text-decoration: none; border-radius: 14px; font-weight: 700; font-size: 14px; transition: 0.3s; }
.inv-empty a:hover { background: var(--ix-primary); transform: translateY(-2px); }

.inv-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 24px; }

.inv-card { background: var(--ix-card); border: 1px solid var(--ix-border); border-radius: 28px; padding: 24px; display: flex; flex-direction: column; transition: all 0.4s; backdrop-filter: blur(20px); position: relative; overflow: hidden; animation: ixFadeUp 0.6s both; }
.inv-card::before { content: ''; position: absolute; inset: 0; background: var(--glass-shine); opacity: 0; transition: opacity 0.4s; pointer-events: none; }
.inv-card:hover { transform: translateY(-6px); border-color: var(--ix-border-hover); box-shadow: 0 20px 40px var(--shadow-color); background: var(--ix-card-hover); }
.inv-card:hover::before { opacity: 0.5; }
.inv-card.used { opacity: 0.6; filter: grayscale(100%); }
.inv-card.used:hover { transform: none; box-shadow: none; border-color: var(--ix-border); background: var(--ix-card); }

.inv-img { height: 160px; display: flex; align-items: center; justify-content: center; margin-bottom: 20px; position: relative; z-index: 1; }
.inv-img img { max-width: 80%; max-height: 80%; object-fit: contain; filter: drop-shadow(0 15px 25px rgba(0,0,0,0.4)); transition: transform 0.4s; }
.inv-card:not(.used):hover .inv-img img { transform: translateY(-8px) scale(1.05); }

.inv-info { flex: 1; display: flex; flex-direction: column; position: relative; z-index: 1; }
.inv-cat { font-size: 10px; font-weight: 800; color: var(--ix-primary); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 6px; }
.inv-title { font-size: 18px; font-weight: 800; color: var(--ix-text); margin-bottom: 8px; font-family: 'Syne', sans-serif; line-height: 1.2; }
.inv-date { font-size: 12px; color: var(--ix-text-dim); font-weight: 600; margin-bottom: 20px; display: flex; align-items: center; gap: 6px; }

.inv-btn { width: 100%; padding: 14px; border: none; border-radius: 14px; font-size: 14px; font-weight: 800; font-family: inherit; cursor: pointer; transition: all 0.3s; display: flex; justify-content: center; align-items: center; gap: 8px; margin-top: auto; position: relative; z-index: 1; }
.btn-use { background: var(--ix-success); color: #fff; box-shadow: 0 10px 20px rgba(16,185,129,0.2); }
.btn-use:hover { background: #059669; transform: translateY(-2px); box-shadow: 0 15px 30px rgba(16,185,129,0.3); }
.btn-disabled { background: var(--ix-card-solid); color: var(--ix-text-dim); border: 1px solid var(--ix-border); cursor: not-allowed; }

@media (max-width: 768px) {
    .ix-hero { padding: 30px 20px; text-align: center; }
    .ix-user-info { justify-content: center; width: 100%; }
    .inv-grid { grid-template-columns: 1fr; }
}

.swal2-container { z-index: 10000 !important; }
.swal2-popup { background: var(--ix-card-solid) !important; color: var(--ix-text) !important; border: 1px solid var(--ix-border-hover) !important; border-radius: 28px !important; box-shadow: 0 20px 50px rgba(0,0,0,0.5) !important; font-family: 'DM Sans', sans-serif !important; }
.swal2-title { font-family: 'Syne', sans-serif !important; font-weight: 800 !important; }
.swal2-confirm { border-radius: 14px !important; padding: 14px 28px !important; font-weight: 800 !important; }
.swal2-cancel { border-radius: 14px !important; padding: 14px 28px !important; font-weight: 800 !important; background: transparent !important; border: 1px solid var(--ix-border) !important; color: var(--ix-text) !important; }
</style>

<div class="ix-container">

    <div class="ix-breadcrumb">
        <a href="index.php"><i class="fas fa-home"></i> Anasayfa</a>
        <i class="fas fa-chevron-right" style="opacity:0.4; font-size:10px;"></i>
        <span class="active">Envanterim</span>
    </div>

    <div class="ix-hero">
        <div class="ix-hero-left">
            <span class="ix-hero-tag"><i class="fas fa-box-open"></i> ENVANTER</span>
            <h1 class="ix-syne">Kişisel <span style="color:var(--ix-success)">Sandığın</span></h1>
            <p>Mağazadan satın aldığın tüm ürünler güvenle burada saklanır. İstediğin zaman oyun içi hesabına gönderebilirsin.</p>
            <div class="ix-user-info">
                <i class="fas fa-gamepad"></i> Teslimat Hesabı: <?= sanitize($mc_delivery) ?>
            </div>
        </div>
    </div>

    <?php if (empty($inventory)): ?>
        <div class="inv-empty">
            <i class="fas fa-spider"></i>
            <h3>Envanterin şu an bomboş</h3>
            <p>Görünüşe göre henüz bir eşya satın almamışsın.</p>
            <a href="magaza.php"><i class="fas fa-shopping-cart"></i> Mağazayı Keşfet</a>
        </div>
    <?php else: ?>
        <div class="inv-grid">
            <?php foreach ($inventory as $i => $inv): 
                $is_used = $inv['is_used'] == 1;
            ?>
            <div class="inv-card <?= $is_used ? 'used' : '' ?>" style="animation-delay: <?= $i * 0.05 ?>s">
                <div class="inv-img">
                    <img src="images/products/<?= (int)$inv['pid'] ?>.png" onerror="this.src='https://via.placeholder.com/200x200/18181b/ffffff?text=Item'">
                </div>
                <div class="inv-info">
                    <div class="inv-cat"><?= sanitize($inv['cat_name'] ?? 'Genel') ?> • <?= sanitize($inv['server_name'] ?? 'Tüm Sunucular') ?></div>
                    <div class="inv-title"><?= sanitize($inv['name']) ?></div>
                    <div class="inv-date"><i class="fas fa-calendar-alt"></i> Alış: <?= date('d.m.Y H:i', strtotime($inv['created_at'])) ?></div>
                    
                    <?php if (!$is_used): ?>
                        <button class="inv-btn btn-use" onclick="useItem(<?= $inv['order_id'] ?>, '<?= sanitize($inv['name']) ?>')">
                            <i class="fas fa-paper-plane"></i> Şimdi Kullan
                        </button>
                    <?php else: ?>
                        <button class="inv-btn btn-disabled" disabled>
                            <i class="fas fa-check"></i> Kullanıldı
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
const targetUsername = "<?= sanitize($mc_delivery) ?>";

function useItem(orderId, itemName) {
    Swal.fire({
        title: 'Eşyayı Kullan',
        html: `<b>${itemName}</b> isimli eşyayı şimdi kullanmak üzeresin.<br><br>Eşya <b style="color:#10b981">${targetUsername}</b> adlı oyun içi hesabına gönderilecek. Devam etmek istiyor musun?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#10b981',
        cancelButtonColor: 'transparent',
        confirmButtonText: 'Evet, Gönder',
        cancelButtonText: 'İptal',
        reverseButtons: true,
        background: 'var(--ix-card-solid)',
        color: 'var(--ix-text)'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Gönderiliyor...',
                text: 'Lütfen bekleyin, eşya sunucuya iletiliyor.',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });

            const fd = new FormData();
            fd.append('action', 'use_item');
            fd.append('order_id', orderId);

            fetch('envanterim.php', {
                method: 'POST',
                body: fd
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    Swal.fire({
                        title: 'Başarılı!',
                        html: data.message,
                        icon: 'success',
                        confirmButtonColor: '#10b981',
                        background: 'var(--ix-card-solid)',
                        color: 'var(--ix-text)'
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({
                        title: 'Hata!',
                        text: data.message,
                        icon: 'error',
                        confirmButtonColor: '#ef4444',
                        background: 'var(--ix-card-solid)',
                        color: 'var(--ix-text)'
                    });
                }
            })
            .catch(err => {
                Swal.fire({
                    title: 'Bağlantı Hatası!',
                    text: 'Sunucuyla iletişim kurulamadı.',
                    icon: 'error',
                    confirmButtonColor: '#ef4444',
                    background: 'var(--ix-card-solid)',
                    color: 'var(--ix-text)'
                });
            });
        }
    });
}
</script>

<?php include 'footer.php'; ?>