<?php
$page_title = 'Sıralama';
include 'header.php';

$server_filter = isset($_GET['server']) ? sanitize($_GET['server']) : '';
$search_query = isset($_GET['q']) ? sanitize($_GET['q']) : '';

$servers_stmt = $db->query("SELECT * FROM servers WHERE is_active = 1 ORDER BY sort_order ASC");
$all_servers = $servers_stmt->fetchAll();

if ($search_query) {
    $stmt = $db->prepare("SELECT * FROM users WHERE username LIKE ? AND role NOT IN ('admin','owner') ORDER BY total_play_time DESC");
    $stmt->execute(["%$search_query%"]);
    $players = $stmt->fetchAll();
} elseif ($server_filter) {
    $stmt = $db->prepare("
        SELECT u.username, u.mc_username, u.role, u.is_online,
               pss.play_time as total_play_time,
               pss.kills as total_kills,
               pss.deaths as total_deaths
        FROM player_server_stats pss
        JOIN users u ON u.id = pss.user_id
        JOIN servers s ON s.id = pss.server_id
        WHERE s.slug = ? AND u.role NOT IN ('admin','owner')
        ORDER BY pss.play_time DESC
    ");
    $stmt->execute([$server_filter]);
    $players = $stmt->fetchAll();
} else {
    $stmt = $db->query("SELECT * FROM users WHERE role NOT IN ('admin','owner') ORDER BY total_play_time DESC");
    $players = $stmt->fetchAll();
}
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
@keyframes goldGlow { 0%, 100% { box-shadow: 0 10px 30px rgba(251, 191, 36, 0.15); } 50% { box-shadow: 0 15px 40px rgba(251, 191, 36, 0.3); } }
@keyframes silverGlow { 0%, 100% { box-shadow: 0 10px 30px rgba(148, 163, 184, 0.1); } 50% { box-shadow: 0 15px 40px rgba(148, 163, 184, 0.2); } }
@keyframes bronzeGlow { 0%, 100% { box-shadow: 0 10px 30px rgba(205, 127, 50, 0.1); } 50% { box-shadow: 0 15px 40px rgba(205, 127, 50, 0.2); } }

.page-spacer { height: 100px; width: 100%; }

.ix-hero {
    text-align: center;
    padding: 60px 20px;
    margin-bottom: 40px;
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
    background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.2);
    border-radius: 100px; color: var(--ix-warning); font-size: 12px; font-weight: 800;
    margin-bottom: 16px; text-transform: uppercase; letter-spacing: 1px;
}

.ix-hero h1 { font-size: clamp(36px, 5vw, 56px); font-weight: 900; line-height: 1.1; margin-bottom: 16px; color: var(--ix-text); }
.ix-text-grad { background: linear-gradient(135deg, #f59e0b, #fbbf24, #fcd34d, #f59e0b); background-size: 300% auto; -webkit-background-clip: text; -webkit-text-fill-color: transparent; animation: textShine 6s linear infinite; }
.ix-hero p { font-size: 16px; color: var(--ix-text-sec); max-width: 500px; margin: 0 auto; line-height: 1.6; font-weight: 500; }

.ix-filters {
    display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 20px; margin-bottom: 40px; animation: ixFadeUp 0.8s 0.1s both;
}

.ix-tabs { display: flex; flex-wrap: wrap; gap: 10px; }
.ix-tab {
    padding: 12px 24px; background: var(--ix-card); border: 1px solid var(--ix-border);
    border-radius: 16px; font-size: 14px; font-weight: 700; color: var(--ix-text-sec);
    text-decoration: none; transition: all 0.3s; backdrop-filter: blur(10px);
}
.ix-tab:hover { background: var(--ix-card-hover); color: var(--ix-text); border-color: var(--ix-border-hover); transform: translateY(-2px); }
.ix-tab.active { background: rgba(245, 158, 11, 0.1); color: var(--ix-warning); border-color: rgba(245, 158, 11, 0.3); }

.ix-search-box { position: relative; width: 100%; max-width: 320px; }
.ix-search-box input {
    width: 100%; padding: 14px 20px 14px 46px; background: var(--ix-card);
    border: 1px solid var(--ix-border); border-radius: 16px; color: var(--ix-text);
    font-family: inherit; font-size: 14px; font-weight: 500; outline: none; transition: 0.3s;
    backdrop-filter: blur(10px); box-sizing: border-box;
}
.ix-search-box input:focus { border-color: var(--ix-warning); box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.1); }
.ix-search-box i { position: absolute; left: 18px; top: 50%; transform: translateY(-50%); color: var(--ix-text-sec); font-size: 16px; pointer-events: none; }

.ix-podium { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; margin-bottom: 40px; animation: ixFadeUp 0.8s 0.2s both; }

.ix-p-card {
    background: var(--ix-card); border: 1px solid var(--ix-border); border-radius: 32px;
    padding: 40px 24px; text-align: center; position: relative; overflow: hidden;
    backdrop-filter: blur(20px); transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
}
.ix-p-card::before { content: ''; position: absolute; inset: 0; background: var(--glass-shine); opacity: 0.5; pointer-events: none; }
.ix-p-card:hover { transform: translateY(-8px); }

.ix-p-card.rank-1 { border-color: rgba(251, 191, 36, 0.3); animation: goldGlow 4s infinite; }
.ix-p-card.rank-1:hover { border-color: rgba(251, 191, 36, 0.6); }
.ix-p-card.rank-2 { border-color: rgba(148, 163, 184, 0.2); animation: silverGlow 4s infinite; }
.ix-p-card.rank-3 { border-color: rgba(205, 127, 50, 0.2); animation: bronzeGlow 4s infinite; }

.ix-p-pos {
    position: absolute; top: 20px; left: 24px; font-size: 24px; font-weight: 900;
    font-family: 'Syne', sans-serif; opacity: 0.8;
}
.rank-1 .ix-p-pos { color: #fbbf24; }
.rank-2 .ix-p-pos { color: #94a3b8; }
.rank-3 .ix-p-pos { color: #d97706; }

.ix-p-av { width: 90px; height: 90px; border-radius: 24px; margin: 0 auto 20px; position: relative; z-index: 1; border: 4px solid var(--ix-border); overflow: hidden; background: var(--ix-card-solid); }
.rank-1 .ix-p-av { border-color: rgba(251, 191, 36, 0.4); box-shadow: 0 10px 25px rgba(251, 191, 36, 0.3); }
.rank-2 .ix-p-av { border-color: rgba(148, 163, 184, 0.3); }
.rank-3 .ix-p-av { border-color: rgba(205, 127, 50, 0.3); }
.ix-p-av img { width: 100%; height: 100%; object-fit: cover; }

.ix-p-name { font-size: 20px; font-weight: 800; color: var(--ix-text); margin-bottom: 8px; font-family: 'Syne', sans-serif; }
.ix-p-stat { font-size: 13px; font-weight: 700; color: var(--ix-text-sec); display: inline-flex; align-items: center; gap: 6px; background: rgba(255,255,255,0.03); padding: 6px 14px; border-radius: 12px; border: 1px solid var(--ix-border); margin-bottom: 6px; }

.ix-list-wrap { background: var(--ix-card); border: 1px solid var(--ix-border); border-radius: 32px; backdrop-filter: blur(20px); overflow: hidden; animation: ixFadeUp 0.8s 0.3s both; }

.ix-l-head { display: grid; grid-template-columns: 80px 1fr 150px 150px 120px; padding: 20px 30px; border-bottom: 1px solid var(--ix-border); font-size: 12px; font-weight: 800; color: var(--ix-text-dim); text-transform: uppercase; letter-spacing: 1px; background: rgba(255,255,255,0.01); }

.ix-l-row { display: grid; grid-template-columns: 80px 1fr 150px 150px 120px; align-items: center; padding: 18px 30px; border-bottom: 1px solid var(--ix-border); transition: all 0.3s; }
.ix-l-row:last-child { border-bottom: none; }
.ix-l-row:hover { background: var(--ix-card-hover); padding-left: 36px; }

.ix-l-pos { font-size: 16px; font-weight: 900; color: var(--ix-text-sec); font-family: 'Syne', sans-serif; }
.ix-l-user { display: flex; align-items: center; gap: 14px; }
.ix-l-user img { width: 44px; height: 44px; border-radius: 14px; border: 2px solid var(--ix-border); object-fit: cover; }
.ix-l-name { font-size: 15px; font-weight: 800; color: var(--ix-text); }
.ix-l-stat { font-size: 14px; font-weight: 600; color: var(--ix-text-sec); }
.ix-l-kd { font-size: 14px; font-weight: 700; color: var(--ix-text); display: flex; align-items: center; gap: 6px; }
.ix-l-kd i { color: var(--ix-danger); font-size: 12px; }

.ix-l-status { display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 700; }
.ix-l-status.on { color: var(--ix-success); }
.ix-l-status.on .dot { width: 8px; height: 8px; border-radius: 50%; background: var(--ix-success); box-shadow: 0 0 10px var(--ix-success); }
.ix-l-status.off { color: var(--ix-text-dim); }
.ix-l-status.off .dot { width: 8px; height: 8px; border-radius: 50%; background: var(--ix-border-hover); }

@media (max-width: 992px) {
    .ix-podium { grid-template-columns: 1fr; gap: 16px; }
    .ix-filters { flex-direction: column; align-items: stretch; }
    .ix-search-box { max-width: 100%; }
}

@media (max-width: 768px) {
    .ix-l-head { display: none; }
    .ix-l-row { grid-template-columns: 40px 1fr auto; padding: 16px 20px; gap: 10px; }
    .ix-l-row:hover { padding-left: 20px; }
    .ix-l-stat, .ix-l-kd { display: none; }
    .ix-l-user img { width: 36px; height: 36px; border-radius: 10px; }
    .ix-l-name { font-size: 14px; }
    .ix-l-status { justify-content: flex-end; }
}
</style>

<div class="page-spacer"></div>

<div class="ix-container">

    <div class="ix-hero">
        <div class="ix-hero-tag"><i class="fas fa-medal"></i> Liderlik Tablosu</div>
        <h1 class="ix-syne">En Güçlü <span class="ix-text-grad">Oyuncular</span></h1>
        <p>Sunucunun en aktif, en çok savaşan ve zirveyi hak eden efsaneleri burada listeleniyor.</p>
    </div>

    <div class="ix-filters">
        <div class="ix-tabs">
            <a href="siralama.php" class="ix-tab <?= !$server_filter ? 'active' : '' ?>">Genel Sıralama</a>
            <?php foreach($all_servers as $sv): ?>
                <a href="siralama.php?server=<?= sanitize($sv['slug']) ?>" class="ix-tab <?= $server_filter == $sv['slug'] ? 'active' : '' ?>">
                    <?= sanitize($sv['display_name']) ?>
                </a>
            <?php endforeach; ?>
        </div>
        
        <form action="siralama.php" method="GET" class="ix-search-box">
            <?php if($server_filter): ?><input type="hidden" name="server" value="<?= sanitize($server_filter) ?>"><?php endif; ?>
            <i class="fas fa-search"></i>
            <input type="text" name="q" placeholder="Oyuncu ara..." value="<?= sanitize($search_query) ?>">
        </form>
    </div>

    <?php if (count($players) >= 3 && !$search_query): ?>
    <div class="ix-podium">
        <?php for($i=0; $i<3; $i++):
            $p = $players[$i];
            $kd = ($p['total_deaths'] ?? 0) > 0 ? round(($p['total_kills'] ?? 0)/$p['total_deaths'], 2) : ($p['total_kills'] ?? 0);
            $cls = $i == 0 ? 'rank-1' : ($i == 1 ? 'rank-2' : 'rank-3');
            $p_name = !empty($p['mc_username']) ? $p['mc_username'] : $p['username'];
        ?>
        <div class="ix-p-card <?= $cls ?>">
            <div class="ix-p-pos">#<?= $i+1 ?></div>
            <div class="ix-p-av"><img src="https://mc-heads.net/avatar/<?= sanitize($p_name) ?>/90" alt=""></div>
            <div class="ix-p-name"><?= sanitize($p_name) ?></div>
            <div style="display:flex; flex-direction:column; align-items:center; gap:4px;">
                <span class="ix-p-stat"><i class="fas fa-clock" style="color:var(--ix-primary)"></i> <?= number_format($p['total_play_time'] ?? 0) ?> Dk</span>
                <span class="ix-p-stat"><i class="fas fa-skull" style="color:var(--ix-danger)"></i> K/D: <?= $kd ?></span>
            </div>
        </div>
        <?php endfor; ?>
    </div>
    <?php endif; ?>

    <div class="ix-list-wrap">
        <div class="ix-l-head">
            <div>Sıra</div>
            <div>Oyuncu</div>
            <div>Oynama Süresi</div>
            <div>K/D Oranı</div>
            <div style="text-align:right;">Durum</div>
        </div>
        
        <?php if(empty($players)): ?>
            <div style="padding: 60px 20px; text-align:center; color:var(--ix-text-sec);">
                <i class="fas fa-ghost" style="font-size: 32px; opacity:0.5; margin-bottom: 16px; display:block;"></i>
                <div style="font-weight:700; font-size:15px;">Oyuncu bulunamadı.</div>
            </div>
        <?php else: ?>
            <?php foreach($players as $i => $p):
                $kd = ($p['total_deaths'] ?? 0) > 0 ? round(($p['total_kills'] ?? 0)/$p['total_deaths'], 2) : ($p['total_kills'] ?? 0);
                $p_name = !empty($p['mc_username']) ? $p['mc_username'] : $p['username'];
            ?>
            <div class="ix-l-row" style="animation-delay: <?= $i * 0.03 ?>s">
                <div class="ix-l-pos">#<?= $i+1 ?></div>
                <div class="ix-l-user">
                    <img src="https://mc-heads.net/avatar/<?= sanitize($p_name) ?>/44" alt="">
                    <div class="ix-l-name"><?= sanitize($p_name) ?></div>
                </div>
                <div class="ix-l-stat"><?= number_format($p['total_play_time'] ?? 0) ?> Dakika</div>
                <div class="ix-l-kd"><i class="fas fa-crosshairs"></i> <?= $kd ?></div>
                <div class="ix-l-status <?= $p['is_online'] ? 'on' : 'off' ?>" style="text-align:right;">
                    <span class="dot"></span>
                    <span class="st-text"><?= $p['is_online'] ? 'Çevrimiçi' : 'Çevrimdışı' ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</div>

<?php include 'footer.php'; ?>