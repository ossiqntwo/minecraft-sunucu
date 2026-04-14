<?php
$page_title = 'Kredi & VIP';
include 'header.php';

$credits = $db->query("SELECT * FROM credit_packages WHERE is_active = 1 ORDER BY sort_order ASC")->fetchAll();
$vips    = $db->query("SELECT * FROM vip_packages WHERE is_active = 1 ORDER BY price ASC")->fetchAll();

$current_user = currentUser($db);
$mc_delivery  = $current_user ? getMcUsername($current_user) : '';
$user_credits = $current_user ? (float)($current_user['credits'] ?? 0) : 0;
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@700;800;900&family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700;9..40,800&display=swap');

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
@keyframes textShine { 0% { background-position: 0% center; } 100% { background-position: 200% center; } }
@keyframes iconFloat { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-6px); } }

.page-spacer { height: 100px; width: 100%; }

.ix-hero { text-align: center; padding: 60px 20px; margin-bottom: 50px; position: relative; animation: ixFadeUp 0.8s ease-out; }
.ix-hero::before { content: ''; position: absolute; top: -50px; left: 50%; transform: translateX(-50%); width: 600px; height: 300px; background: radial-gradient(circle, rgba(245, 158, 11, 0.15), transparent 70%); z-index: -1; pointer-events: none; filter: blur(40px); }

.ix-hero-tag { display: inline-flex; align-items: center; gap: 8px; padding: 6px 16px; background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.2); border-radius: 100px; color: var(--ix-warning); font-size: 12px; font-weight: 800; margin-bottom: 16px; text-transform: uppercase; letter-spacing: 1px; }
.ix-hero h1 { font-size: clamp(36px, 5vw, 56px); font-weight: 900; line-height: 1.1; margin-bottom: 16px; color: var(--ix-text); }
.ix-text-grad { background: linear-gradient(135deg, #f59e0b, #fbbf24, #fcd34d, #f59e0b); background-size: 300% auto; -webkit-background-clip: text; -webkit-text-fill-color: transparent; animation: textShine 6s linear infinite; }
.ix-hero p { font-size: 16px; color: var(--ix-text-sec); max-width: 500px; margin: 0 auto 24px; line-height: 1.6; font-weight: 500; }

.ix-user-info { display: inline-flex; align-items: center; justify-content: center; flex-wrap: wrap; gap: 12px; }
.ix-badge { padding: 10px 20px; border-radius: 16px; font-size: 13px; font-weight: 700; display: inline-flex; align-items: center; gap: 8px; }
.ix-badge-mc { background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); color: var(--ix-success); }
.ix-badge-cr { background: rgba(99, 102, 241, 0.1); border: 1px solid rgba(99, 102, 241, 0.2); color: #818cf8; }

.ix-section-title { display: flex; align-items: center; gap: 14px; margin-bottom: 30px; }
.ix-st-icon { width: 48px; height: 48px; flex-shrink: 0; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 22px; animation: iconFloat 4s ease-in-out infinite; }
.ix-st-icon.cr { background: linear-gradient(135deg, var(--ix-primary), var(--ix-accent)); color: #fff; box-shadow: 0 10px 20px rgba(99, 102, 241, 0.2); }
.ix-st-icon.vp { background: linear-gradient(135deg, #f59e0b, #d97706); color: #fff; box-shadow: 0 10px 20px rgba(245, 158, 11, 0.2); }
.ix-section-title h2 { font-size: 26px; font-weight: 900; color: var(--ix-text); font-family: 'Syne', sans-serif; margin-bottom: 4px; }
.ix-section-title p { font-size: 13px; color: var(--ix-text-sec); font-weight: 500; }

.ix-cr-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 24px; margin-bottom: 70px; }
.ix-cr-card { background: var(--ix-card); border: 1px solid var(--ix-border); border-radius: 28px; padding: 36px 24px; text-align: center; position: relative; overflow: hidden; transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1); backdrop-filter: blur(20px); }
.ix-cr-card::before { content: ''; position: absolute; inset: 0; background: var(--glass-shine); opacity: 0; transition: opacity 0.4s; pointer-events: none; }
.ix-cr-card:hover { transform: translateY(-8px); border-color: rgba(99, 102, 241, 0.4); box-shadow: 0 20px 40px rgba(99, 102, 241, 0.15); background: var(--ix-card-hover); }
.ix-cr-card:hover::before { opacity: 0.5; }
.ix-cr-card.featured { border-color: rgba(99, 102, 241, 0.5); background: linear-gradient(160deg, var(--ix-card), rgba(99, 102, 241, 0.05)); }

.ix-cr-val { font-size: 42px; font-weight: 900; color: var(--ix-text); margin-bottom: 4px; font-family: 'Syne', sans-serif; line-height: 1; }
.ix-cr-name { font-size: 14px; font-weight: 700; color: var(--ix-text-sec); margin-bottom: 12px; }
.ix-cr-bonus { font-size: 11px; font-weight: 800; color: var(--ix-success); background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); padding: 6px 14px; border-radius: 100px; display: inline-block; margin-bottom: 24px; }
.ix-cr-price { font-size: 20px; font-weight: 800; color: var(--ix-accent); margin-bottom: 24px; }

.ix-btn-buy { width: 100%; padding: 14px; border: none; border-radius: 16px; background: var(--ix-card-solid); color: var(--ix-text); font-size: 14px; font-weight: 800; font-family: inherit; cursor: pointer; transition: all 0.3s; border: 1px solid var(--ix-border); display: flex; justify-content: center; align-items: center; gap: 8px; }
.ix-cr-card:hover .ix-btn-buy { background: var(--ix-accent); color: #fff; border-color: var(--ix-accent); box-shadow: 0 10px 20px rgba(99, 102, 241, 0.3); }

.ix-vip-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 24px; margin-bottom: 70px; }
.ix-vip-card { background: var(--ix-card); border: 1px solid var(--ix-border); border-radius: 32px; padding: 40px 30px; position: relative; overflow: hidden; transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1); backdrop-filter: blur(20px); }
.ix-vip-card::before { content: ''; position: absolute; inset: 0; background: var(--glass-shine); opacity: 0; transition: opacity 0.4s; pointer-events: none; }
.ix-vip-card:hover { transform: translateY(-8px); border-color: rgba(245, 158, 11, 0.4); box-shadow: 0 20px 50px rgba(245, 158, 11, 0.15); background: var(--ix-card-hover); }
.ix-vip-card:hover::before { opacity: 0.5; }

.ix-vip-badge { display: inline-block; padding: 6px 16px; background: rgba(245, 158, 11, 0.1); color: var(--ix-warning); border: 1px solid rgba(245, 158, 11, 0.2); border-radius: 100px; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 20px; }
.ix-vip-name { font-size: 26px; font-weight: 900; color: var(--ix-text); margin-bottom: 8px; font-family: 'Syne', sans-serif; }
.ix-vip-price { font-size: 28px; font-weight: 900; color: var(--ix-warning); margin-bottom: 4px; display: flex; align-items: baseline; gap: 4px; }
.ix-vip-price small { font-size: 14px; color: var(--ix-text-dim); }
.ix-vip-dur { font-size: 13px; color: var(--ix-text-sec); font-weight: 600; margin-bottom: 30px; display: flex; align-items: center; gap: 6px; }

.ix-vip-perks { list-style: none; padding: 0; margin: 0 0 30px 0; display: flex; flex-direction: column; gap: 12px; }
.ix-vip-perks li { font-size: 14px; color: var(--ix-text-sec); display: flex; align-items: flex-start; gap: 12px; line-height: 1.5; font-weight: 500; }
.ix-vip-perks li i { color: var(--ix-success); font-size: 14px; margin-top: 3px; }

.ix-vip-card:hover .ix-btn-buy { background: var(--ix-warning); color: #000; border-color: var(--ix-warning); box-shadow: 0 10px 20px rgba(245, 158, 11, 0.3); }

.swal2-container { z-index: 10000 !important; }
.swal2-popup { background: var(--ix-card-solid) !important; color: var(--ix-text) !important; border: 1px solid var(--ix-border-hover) !important; border-radius: 28px !important; box-shadow: 0 20px 50px rgba(0,0,0,0.5) !important; font-family: 'DM Sans', sans-serif !important; }
.swal2-title { font-family: 'Syne', sans-serif !important; font-weight: 800 !important; }
.swal2-confirm { border-radius: 14px !important; padding: 14px 28px !important; font-weight: 800 !important; }
.swal2-cancel { border-radius: 14px !important; padding: 14px 28px !important; font-weight: 800 !important; background: transparent !important; border: 1px solid var(--ix-border) !important; color: var(--ix-text) !important; }

@media (max-width: 768px) {
    .ix-hero { padding: 30px 20px; }
    .ix-cr-grid { grid-template-columns: 1fr 1fr; }
    .ix-vip-grid { grid-template-columns: 1fr; }
}
@media (max-width: 480px) {
    .ix-cr-grid { grid-template-columns: 1fr; }
}
</style>

<div class="page-spacer"></div>

<div class="ix-container">

    <div class="ix-hero">
        <div class="ix-hero-tag"><i class="fas fa-crown"></i> KREDİ & VIP</div>
        <h1 class="ix-syne">Premium <span class="ix-text-grad">Ayrıcalıklar</span></h1>
        <p>Sunucudaki deneyimini bir üst seviyeye taşı. Özel yetkiler, kozmetikler ve çok daha fazlası seni bekliyor.</p>
        
        <div class="ix-user-info">
            <?php if ($current_user): ?>
                <div class="ix-badge ix-badge-mc"><i class="fas fa-gamepad"></i> Teslimat: <?= sanitize($mc_delivery) ?></div>
                <div class="ix-badge ix-badge-cr"><i class="fas fa-coins"></i> Bakiye: <?= number_format($user_credits, 2) ?> ₺</div>
            <?php else: ?>
                <div class="ix-badge" style="background:rgba(245,158,11,0.1); border-color:rgba(245,158,11,0.2); color:var(--ix-warning);">
                    <i class="fas fa-exclamation-triangle"></i> İşlem yapmak için giriş yapmalısınız.
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div>
        <div class="ix-section-title">
            <div class="ix-st-icon cr"><i class="fas fa-coins"></i></div>
            <div>
                <h2>Kredi Paketleri</h2>
                <p>Mağazadaki eşyaları satın almak için kredi yükle.</p>
            </div>
        </div>

        <div class="ix-cr-grid">
            <?php foreach ($credits as $i => $c): 
                $c_amt = $c['credits'] ?? $c['credit_amount'] ?? 0;
                $b_amt = $c['bonus_credits'] ?? $c['bonus_credit'] ?? 0;
            ?>
            <div class="ix-cr-card <?= $i === 2 ? 'featured' : '' ?>" style="animation: ixFadeUp 0.6s <?= $i * 0.1 ?>s both;">
                <div class="ix-cr-val"><?= number_format($c_amt) ?></div>
                <div class="ix-cr-name"><?= sanitize($c['name']) ?></div>
                
                <?php if ($b_amt > 0): ?>
                    <div class="ix-cr-bonus"><i class="fas fa-plus-circle"></i> <?= number_format($b_amt) ?> BONUS</div>
                <?php else: ?>
                    <div style="height: 38px; margin-bottom: 24px;"></div>
                <?php endif; ?>
                
                <div class="ix-cr-price"><?= number_format($c['price'], 2) ?> ₺</div>
                
                <button class="ix-btn-buy" onclick="handlePurchase('Kredi Paketi', '<?= sanitize($c['name']) ?>', <?= $c['price'] ?>)">
                    <i class="fas fa-shopping-cart"></i> Satın Al
                </button>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div>
        <div class="ix-section-title">
            <div class="ix-st-icon vp"><i class="fas fa-crown"></i></div>
            <div>
                <h2>VIP Üyelikler</h2>
                <p>Oyun içinde sınırları kaldır ve ayrıcalıkların tadını çıkar.</p>
            </div>
        </div>

        <div class="ix-vip-grid">
            <?php foreach ($vips as $i => $v): ?>
            <div class="ix-vip-card" style="animation: ixFadeUp 0.6s <?= $i * 0.1 ?>s both;">
                <div class="ix-vip-badge"><i class="fas fa-star"></i> PREMIUM PAKET</div>
                <div class="ix-vip-name"><?= sanitize($v['name']) ?></div>
                <div class="ix-vip-price"><?= number_format($v['price'], 2) ?> <small>₺</small></div>
                <div class="ix-vip-dur"><i class="fas fa-calendar-alt"></i> <?= ($v['duration_days'] ?? 0) >= 9999 ? 'Sınırsız Kullanım' : ($v['duration_days'] ?? 30) . ' Günlük' ?></div>
                
                <ul class="ix-vip-perks">
                    <?php foreach (explode(',', $v['perks'] ?? '') as $perk): $perk = trim($perk); if ($perk): ?>
                    <li><i class="fas fa-check-circle"></i> <?= sanitize($perk) ?></li>
                    <?php endif; endforeach; ?>
                </ul>
                
                <button class="ix-btn-buy" onclick="handlePurchase('VIP Paketi', '<?= sanitize($v['name']) ?>', <?= $v['price'] ?>)">
                    <i class="fas fa-bolt"></i> Hemen Yükselt
                </button>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
const isLoggedIn = <?= $current_user ? 'true' : 'false' ?>;
const targetMc = "<?= sanitize($mc_delivery) ?>";

function handlePurchase(type, name, price) {
    if (!isLoggedIn) {
        window.location.href = 'giris.php';
        return;
    }

    Swal.fire({
        title: 'Satın Alma Onayı',
        html: `<b>${name}</b> isimli ${type}ni satın almak üzeresin.<br><br>Fiyat: <b>${price.toFixed(2)} ₺</b><br>Teslimat Hesabı: <b style="color:var(--ix-success)">${targetMc}</b>`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: 'var(--ix-primary)',
        cancelButtonColor: 'transparent',
        confirmButtonText: 'Ödemeye Geç',
        cancelButtonText: 'İptal',
        reverseButtons: true,
        background: 'var(--ix-card-solid)',
        color: 'var(--ix-text)'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Yönlendiriliyorsunuz',
                text: 'Güvenli ödeme sayfasına aktarılıyorsunuz...',
                icon: 'info',
                showConfirmButton: false,
                allowOutsideClick: false,
                background: 'var(--ix-card-solid)',
                color: 'var(--ix-text)',
                didOpen: () => {
                    Swal.showLoading();
                    // Ödeme sistemi entegre edildiğinde buraya yönlendirme kodu eklenecek
                    setTimeout(() => {
                        Swal.fire({
                            title: 'Ödeme Sistemi Kapalı',
                            text: 'Şu anda ödeme altyapısı aktif değil. Lütfen yönetici ile iletişime geçin.',
                            icon: 'warning',
                            confirmButtonColor: 'var(--ix-primary)',
                            background: 'var(--ix-card-solid)',
                            color: 'var(--ix-text)'
                        });
                    }, 1500);
                }
            });
        }
    });
}
</script>

<?php include 'footer.php'; ?>