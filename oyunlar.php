<?php
$page_title = 'Oyunlar';
include 'header.php';

$stmt = $db->query("
    SELECT gm.*, s.display_name as server_name, s.current_players, s.max_players
    FROM game_modes gm
    LEFT JOIN servers s ON s.id = gm.server_id
    WHERE gm.is_active = 1
    ORDER BY gm.sort_order ASC
");
$games = $stmt->fetchAll();

$total_players = 0;
foreach ($games as $g) {
    $total_players += $g['current_players'] ?? 0;
}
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

.ix-container {
    font-family: 'DM Sans', sans-serif;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
    max-width: 1200px;
    margin: 0 auto;
    padding: 40px 20px;
    color: var(--ix-text);
}

.ix-syne { font-family: 'Syne', sans-serif; letter-spacing: -0.02em; }

@keyframes ixFadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
@keyframes textShine { 0% { background-position: 0% center; } 100% { background-position: 200% center; } }
@keyframes gmFloat { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-8px); } }
@keyframes gmPulse { 0%, 100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.4); } 70% { box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); } 100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); } }

.page-spacer { height: 100px; width: 100%; }

.ix-hero {
    text-align: center;
    padding: 60px 20px;
    margin-bottom: 50px;
    position: relative;
    animation: ixFadeUp 0.8s ease-out;
}
.ix-hero::before {
    content: ''; position: absolute; top: -50px; left: 50%; transform: translateX(-50%);
    width: 600px; height: 300px; background: radial-gradient(circle, var(--ix-accent-glow), transparent 70%);
    z-index: -1; pointer-events: none; filter: blur(40px);
}

.ix-hero-tag {
    display: inline-flex; align-items: center; gap: 8px; padding: 6px 16px;
    background: rgba(139, 92, 246, 0.1); border: 1px solid rgba(139, 92, 246, 0.2);
    border-radius: 100px; color: var(--ix-accent); font-size: 12px; font-weight: 800;
    margin-bottom: 16px; text-transform: uppercase; letter-spacing: 1px;
}

.ix-hero h1 { font-size: clamp(36px, 5vw, 56px); font-weight: 900; line-height: 1.1; margin-bottom: 16px; color: var(--ix-text); }
.ix-text-grad { background: linear-gradient(135deg, #3b82f6, #8b5cf6, #ec4899, #3b82f6); background-size: 300% auto; -webkit-background-clip: text; -webkit-text-fill-color: transparent; animation: textShine 6s linear infinite; }
.ix-hero p { font-size: 16px; color: var(--ix-text-sec); max-width: 500px; margin: 0 auto 24px; line-height: 1.6; font-weight: 500; }

.ix-hero-stats {
    display: inline-flex; align-items: center; gap: 20px; flex-wrap: wrap; justify-content: center;
}
.ix-hero-stat {
    display: flex; align-items: center; gap: 8px; padding: 10px 20px; background: var(--ix-card);
    border: 1px solid var(--ix-border); border-radius: 16px; font-size: 14px; font-weight: 700;
    color: var(--ix-text); backdrop-filter: blur(10px);
}
.ix-hero-stat i { color: var(--ix-accent); }

.ix-games-grid {
    display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 24px;
}

.ix-gm-card {
    background: var(--ix-card); border: 1px solid var(--ix-border); border-radius: 32px;
    overflow: hidden; display: flex; flex-direction: column; transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
    position: relative; backdrop-filter: blur(20px); text-decoration: none; color: inherit;
}
.ix-gm-card::before { content: ''; position: absolute; inset: 0; background: var(--glass-shine); opacity: 0.5; pointer-events: none; }
.ix-gm-card:hover { transform: translateY(-8px); border-color: var(--ix-border-hover); box-shadow: 0 20px 50px var(--shadow-color); background: var(--ix-card-hover); }

.ix-gm-banner {
    height: 220px; position: relative; background: var(--ix-card-solid); overflow: hidden;
}
.ix-gm-banner img {
    width: 100%; height: 100%; object-fit: cover; opacity: 0.6; transition: transform 0.5s ease, opacity 0.5s ease;
}
.ix-gm-card:hover .ix-gm-banner img { transform: scale(1.05); opacity: 0.8; }

.ix-gm-icon-box {
    position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);
    width: 76px; height: 76px; background: rgba(0, 0, 0, 0.5); border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 20px; display: flex; align-items: center; justify-content: center; font-size: 32px;
    backdrop-filter: blur(10px); animation: gmFloat 5s ease-in-out infinite; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
    z-index: 2;
}

.ix-gm-coming {
    position: absolute; top: 16px; right: 16px; padding: 6px 14px; background: rgba(245, 158, 11, 0.15);
    border: 1px solid rgba(245, 158, 11, 0.3); border-radius: 12px; font-size: 11px; font-weight: 800;
    color: var(--ix-warning); z-index: 2; text-transform: uppercase; letter-spacing: 1px;
}

.ix-gm-body { padding: 30px 26px; display: flex; flex-direction: column; flex: 1; position: relative; z-index: 1; }

.ix-gm-title { font-size: 24px; font-weight: 900; color: var(--ix-text); margin-bottom: 12px; font-family: 'Syne', sans-serif; line-height: 1.2; }
.ix-gm-desc { font-size: 14px; color: var(--ix-text-sec); margin-bottom: 24px; line-height: 1.7; flex: 1; }

.ix-gm-features { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 24px; }
.ix-gm-features span { padding: 6px 14px; font-size: 11px; font-weight: 700; border-radius: 10px; background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.05); color: var(--ix-text-sec); }

.ix-gm-meta { display: flex; justify-content: space-between; align-items: center; padding-top: 20px; border-top: 1px solid var(--ix-border); }

.ix-gm-online { display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 800; }
.ix-gm-online.on { color: var(--ix-success); }
.ix-gm-online.on .dot { width: 8px; height: 8px; border-radius: 50%; background: var(--ix-success); animation: gmPulse 2s infinite; }
.ix-gm-online.off { color: var(--ix-text-dim); }
.ix-gm-online.off .dot { width: 8px; height: 8px; border-radius: 50%; background: var(--ix-border-hover); }

.ix-gm-cap { font-size: 13px; font-weight: 700; color: var(--ix-text-sec); background: var(--glass-bg); padding: 6px 12px; border-radius: 10px; }

html[data-theme="light"] .ix-gm-icon-box { background: rgba(255, 255, 255, 0.5); border-color: rgba(0, 0, 0, 0.1); color: #000; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1); }
html[data-theme="light"] .ix-gm-features span { background: rgba(0, 0, 0, 0.02); border-color: rgba(0, 0, 0, 0.05); color: var(--ix-text-sec); }

@media(max-width: 768px) {
    .ix-games-grid { grid-template-columns: 1fr; }
    .ix-hero { padding: 30px 20px; }
}
</style>

<div class="page-spacer"></div>

<div class="ix-container">

    <div class="ix-hero">
        <div class="ix-hero-tag"><i class="fas fa-server"></i> OYUN MODLARI</div>
        <h1 class="ix-syne">Maceranı <span class="ix-text-grad">Seç</span></h1>
        <p>Her biri kendine özgü sistemler ve sürükleyici deneyimlerle dolu dünyalarımıza adım at.</p>
        
        <div class="ix-hero-stats">
            <div class="ix-hero-stat"><i class="fas fa-layer-group"></i> <?= count($games) ?> Aktif Mod</div>
            <div class="ix-hero-stat"><i class="fas fa-users"></i> <?= number_format($total_players) ?> Çevrimiçi Oyuncu</div>
        </div>
    </div>

    <div class="ix-games-grid">
        <?php foreach ($games as $i => $g):
            $features = json_decode($g['features'] ?? '[]', true);
            $pct = $g['max_players'] > 0 ? round(($g['current_players'] / $g['max_players']) * 100) : 0;
            
            $img_url = "images/gamemodes/" . (int)$g['id'] . ".jpg";
            $fallback_url = "https://via.placeholder.com/600x300/18181b/ffffff?text=" . urlencode($g['name']);
        ?>
        <a href="magaza.php?game=<?= sanitize($g['slug']) ?>" class="ix-gm-card" style="animation-delay: <?= $i * 0.1 ?>s">
            <div class="ix-gm-banner">
                <img src="<?= $img_url ?>" onerror="this.src='<?= $fallback_url ?>'" alt="<?= sanitize($g['name']) ?>">
                
                <div class="ix-gm-icon-box">
                    <?= sanitize($g['icon'] ?? '🎮') ?>
                </div>
                
                <?php if ($g['is_coming_soon']): ?>
                    <div class="ix-gm-coming">Yakında</div>
                <?php endif; ?>
            </div>
            
            <div class="ix-gm-body">
                <h3 class="ix-gm-title"><?= sanitize($g['name']) ?></h3>
                <p class="ix-gm-desc"><?= sanitize($g['description']) ?></p>

                <?php if (!empty($features)): ?>
                <div class="ix-gm-features">
                    <?php foreach ($features as $f): ?>
                        <span><?= sanitize($f) ?></span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <div class="ix-gm-meta">
                    <div class="ix-gm-online <?= $g['current_players'] > 0 ? 'on' : 'off' ?>">
                        <span class="dot"></span>
                        <?= $g['current_players'] > 0 ? 'Aktif' : 'Kapalı' ?>
                    </div>
                    <div class="ix-gm-cap">
                        <i class="fas fa-user-friends"></i> <?= number_format($g['current_players']) ?> / <?= number_format($g['max_players']) ?>
                    </div>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>

</div>

<?php include 'footer.php'; ?>