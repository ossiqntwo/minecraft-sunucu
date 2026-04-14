<?php
require_once 'config.php';

try {
    $img_check_srv = $db->query("SHOW COLUMNS FROM servers LIKE 'image'");
    if($img_check_srv->rowCount() == 0) {
        $db->exec("ALTER TABLE servers ADD COLUMN image VARCHAR(255) NULL");
    }

    $idx_chk = $db->query("SHOW TABLES LIKE 'index_settings'");
    if($idx_chk->rowCount() == 0) {
        $db->exec("CREATE TABLE index_settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            hero_title_2 VARCHAR(255) DEFAULT 'Minecraft Sunucusu',
            hero_desc TEXT,
            hero_logo VARCHAR(255) DEFAULT 'images/123.png',
            box_1_title VARCHAR(255) DEFAULT 'Duyurular',
            box_1_sub VARCHAR(255) DEFAULT 'Son Gelişmeler',
            box_2_title VARCHAR(255) DEFAULT 'Son Alışverişler',
            box_2_sub VARCHAR(255) DEFAULT 'Radar',
            box_3_title VARCHAR(255) DEFAULT 'Envanterim',
            box_4_title VARCHAR(255) DEFAULT 'Oyuncu Ara',
            box_5_title VARCHAR(255) DEFAULT 'Sıralama',
            box_6_title VARCHAR(255) DEFAULT 'Son Kayıtlar'
        )");
        $db->exec("INSERT INTO index_settings (hero_desc) VALUES ('Türkiye''nin en kaliteli Minecraft deneyimi. Survival, SkyBlock, PvP ve daha fazlası seni bekliyor.')");
    }
    $idx_set = $db->query("SELECT * FROM index_settings LIMIT 1")->fetch(PDO::FETCH_ASSOC);
} catch(Exception $e) {
    $idx_set = [];
}

$idx_hero_t2 = $idx_set['hero_title_2'] ?? 'Minecraft Sunucusu';
$idx_hero_desc = $idx_set['hero_desc'] ?? "Türkiye'nin en kaliteli Minecraft deneyimi. Survival, SkyBlock, PvP ve daha fazlası seni bekliyor.";
$idx_hero_logo = $idx_set['hero_logo'] ?? 'images/123.png';
$idx_b1 = $idx_set['box_1_title'] ?? 'Duyurular';
$idx_b1s = $idx_set['box_1_sub'] ?? 'Son Gelişmeler';
$idx_b2 = $idx_set['box_2_title'] ?? 'Son Alışverişler';
$idx_b2s = $idx_set['box_2_sub'] ?? 'Radar';
$idx_b3 = $idx_set['box_3_title'] ?? 'Envanterim';
$idx_b4 = $idx_set['box_4_title'] ?? 'Oyuncu Ara';
$idx_b5 = $idx_set['box_5_title'] ?? 'Sıralama';
$idx_b6 = $idx_set['box_6_title'] ?? 'Son Kayıtlar';

$page_title = 'Anasayfa';
include 'header.php';

$current_user = null;
if(isset($_SESSION['user_id'])) {
    $current_user = currentUser($db);
}

$news_stmt = $db->query("SELECT n.*, u.username as author_name FROM news n LEFT JOIN users u ON u.id = n.author_id WHERE n.is_published = 1 ORDER BY n.is_pinned DESC, n.published_at DESC LIMIT 5");
$news_list = $news_stmt->fetchAll();

$purchases_stmt = $db->query("SELECT p.*, u.mc_username FROM v_recent_purchases p LEFT JOIN users u ON p.username = u.username LIMIT 12");
$purchases = $purchases_stmt->fetchAll();

$servers_stmt = $db->query("SELECT * FROM servers WHERE is_active = 1 ORDER BY sort_order ASC");
$servers = $servers_stmt->fetchAll();

$top_players = $db->query("SELECT username, mc_username, role, total_play_time, total_kills, total_deaths, is_online FROM users WHERE role NOT IN ('admin','owner') ORDER BY total_kills DESC LIMIT 5")->fetchAll();

$total_online = 0;
$total_max = 0;
foreach ($servers as $sv) {
    $total_online += $sv['current_players'];
    $total_max += $sv['max_players'];
}

$total_orders = $db->query("SELECT COUNT(*) as c FROM orders WHERE status = 'completed'")->fetch()['c'];
$total_votes = $db->query("SELECT COUNT(*) as c FROM votes")->fetch()['c'];
$recent_users = $db->query("SELECT username, mc_username, is_online, created_at FROM users ORDER BY created_at DESC LIMIT 5")->fetchAll();

$main_server_q = $db->query("SELECT ip_address FROM servers WHERE is_active = 1 ORDER BY sort_order ASC LIMIT 1")->fetch();
$display_ip = (!empty($main_server_q['ip_address'])) ? $main_server_q['ip_address'] : 'play.giyuwb.com';
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@500;600;700;800;900&family=DM+Sans:wght@400;500;600;700;800&display=swap');

:root {
    --bg-dark: #111111;
    --card-bg: #161618;
    --card-hover: #1c1c1e;
    --text-main: #ffffff;
    --text-muted: #a1a1aa;
    --border-color: #27272a;
    --border-hover: rgba(255, 255, 255, 0.15);
    --c-purple: 139, 92, 246;
    --c-blue: 59, 130, 246;
    --c-green: 16, 185, 129;
    --c-pink: 236, 72, 153;
    --c-cyan: 6, 182, 212;
    --c-orange: 245, 158, 11;
    --c-yellow: 234, 179, 8;
    --glass-bg: rgba(255, 255, 255, 0.02);
    --shadow-color: rgba(0, 0, 0, 0.4);
}

html[data-theme="light"] {
    --bg-dark: #f4f5fd;
    --card-bg: #ffffff;
    --card-hover: #f9f9fb;
    --text-main: #09090b;
    --text-muted: #52525b;
    --border-color: #e4e4e7;
    --border-hover: rgba(0, 0, 0, 0.15);
    --c-purple: 124, 58, 237;
    --c-blue: 37, 99, 235;
    --c-green: 5, 150, 105;
    --c-pink: 219, 39, 119;
    --c-cyan: 8, 145, 178;
    --c-orange: 217, 119, 6;
    --c-yellow: 202, 138, 4;
    --glass-bg: rgba(0, 0, 0, 0.03);
    --shadow-color: rgba(0, 0, 0, 0.06);
}

html, body {
    margin: 0 !important;
    padding: 0 !important;
    background-color: var(--bg-dark);
    color: var(--text-main);
    transition: background-color 0.3s, color 0.3s;
}

.ix-wrap, .idx-profile-wrap { font-family: 'DM Sans', sans-serif; }
.ix-hl h1, .ix-st-num, .idx-profile-details h3, .idx-stat-num, .ix-srv-title, .ix-ch-l, .ix-ot-num, .ix-empty h4, .ix-news-title, .ix-cta h3 { font-family: 'Syne', sans-serif; }

@keyframes idxFadeUp{from{opacity:0;transform:translateY(30px) scale(.97)}to{opacity:1;transform:translateY(0) scale(1)}}
@keyframes idxFadeLeft{from{opacity:0;transform:translateX(40px)}to{opacity:1;transform:translateX(0)}}
@keyframes borderGlow{0%,100%{border-color:var(--border-color)}50%{border-color:var(--border-hover)}}
@keyframes float1{0%,100%{transform:translate(0,0) rotate(0)}50%{transform:translate(-20px,30px) rotate(-5deg)}}
@keyframes float2{0%,100%{transform:translate(0,0) scale(1)}50%{transform:translate(30px,-40px) scale(1.05)}}
@keyframes pingRing{0%{transform:scale(1);opacity:.6}100%{transform:scale(2.5);opacity:0}}
@keyframes barFill{from{width:0}to{width:var(--fill)}}
@keyframes textGrad{0%,100%{background-position:0% center}50%{background-position:100% center}}

.page-spacer { height: 100px; width: 100%; }

.ix-wrap { max-width: 1200px; margin: 0 auto; padding: 0 20px 40px; }
.ix{position:relative;z-index:1}

.ix-hero{ padding:0; animation:idxFadeUp 1s cubic-bezier(.16,1,.3,1) }
.ix-hero-wrap{ position:relative; border-radius:40px; overflow:hidden; min-height:520px; box-shadow: 0 20px 60px var(--shadow-color); border:1px solid var(--border-color); backdrop-filter:blur(20px); background:var(--card-bg); }

.ix-hbg-grad{ position:absolute;inset:0; background: radial-gradient(ellipse 70% 70% at 30% 50%, rgba(var(--c-purple),0.12), transparent), radial-gradient(ellipse 60% 60% at 70% 40%, rgba(var(--c-blue),0.08), transparent), linear-gradient(180deg,transparent 0%,var(--card-bg) 100%); }
.ix-hbg-orb{ position:absolute; border-radius:50%; filter:blur(120px); pointer-events:none }
.ix-hbg-orb.o1{ width:700px;height:700px; top:-250px;right:-150px; background:rgba(var(--c-purple),.08); animation:float1 25s ease-in-out infinite }
.ix-hbg-orb.o2{ width:600px;height:600px; bottom:-250px;left:-200px; background:rgba(var(--c-blue),.06); animation:float2 20s ease-in-out infinite }
.ix-hbg-mesh{ position:absolute;inset:0; background-image: linear-gradient(var(--glass-bg) 1px,transparent 1px), linear-gradient(90deg,var(--glass-bg) 1px,transparent 1px); background-size:60px 60px; mask-image:radial-gradient(ellipse 80% 80% at 50% 50%,black 0%,transparent 100%); -webkit-mask-image:radial-gradient(ellipse 80% 80% at 50% 50%,black 0%,transparent 100%) }
.ix-hbg-border{ position:absolute;inset:0; border-radius:40px; border:1px solid var(--border-color); pointer-events:none;z-index:10; animation:borderGlow 5s ease-in-out infinite }

.ix-hero-inner{ position:relative;z-index:5; padding:80px 70px; display:flex; align-items:center; justify-content:space-between; gap:60px }
.ix-hl{ max-width:600px; flex-shrink:0 }
.ix-badge{ display:inline-flex; align-items:center; gap:12px; padding:6px 16px 6px 8px; background:rgba(var(--c-green),.08); border:1px solid rgba(var(--c-green),.15); border-radius:100px; margin-bottom:30px; animation:idxFadeUp .8s .2s cubic-bezier(.16,1,.3,1) both; backdrop-filter:blur(10px); }
.ix-badge-dot{ width:24px;height:24px; background:rgba(var(--c-green),.15); border-radius:50%; display:flex;align-items:center;justify-content:center; position:relative }
.ix-badge-dot::before{ content:'';width:8px;height:8px; background:rgb(var(--c-green));border-radius:50%; box-shadow:0 0 10px rgb(var(--c-green)) }
.ix-badge-dot::after{ content:'';position:absolute; width:10px;height:10px; background:rgb(var(--c-green));border-radius:50%; animation:pingRing 2s infinite }
.ix-badge>span{ font-size:13px;font-weight:700; color:rgb(var(--c-green)); letter-spacing:.5px }

.ix-hl h1{ font-size:clamp(32px, 6vw, 64px); font-weight:900; letter-spacing:-1.5px; line-height:1.1; margin-bottom:24px; animation:idxFadeUp .9s .1s cubic-bezier(.16,1,.3,1) both }
.ix-hl h1 .h1-white{ display:block; color:var(--text-main); }
.ix-hl h1 .h1-color{ display:block; background:linear-gradient(135deg, rgb(var(--c-blue)), rgb(var(--c-purple)), rgb(var(--c-pink)), rgb(var(--c-blue))); background-size:300% auto; -webkit-background-clip:text;-webkit-text-fill-color:transparent; animation:textGrad 6s linear infinite }
.ix-hl>p{ font-size:16px;color:var(--text-muted); line-height:1.7;margin-bottom:40px; max-width:480px; animation:idxFadeUp .9s .2s cubic-bezier(.16,1,.3,1) both }

.ix-actions{ display:flex;align-items:center;gap:16px; flex-wrap:wrap;margin-bottom:40px; animation:idxFadeUp .9s .3s cubic-bezier(.16,1,.3,1) both }
.ix-ip{ display:flex;align-items:center; padding:6px; background:var(--card-bg); border:1px solid var(--border-color); border-radius:20px; cursor:pointer; transition:all .4s cubic-bezier(.16,1,.3,1); position:relative; overflow:hidden; backdrop-filter:blur(16px); }
.ix-ip:hover{ border-color:var(--border-hover); transform:translateY(-4px); box-shadow: 0 15px 35px var(--shadow-color); }
.ix-ip-logo{ width:52px;height:52px; background:linear-gradient(135deg,rgb(var(--c-blue)),rgb(var(--c-purple))); border-radius:16px; display:flex;align-items:center;justify-content:center; flex-shrink:0;position:relative;z-index:1; overflow:hidden; }
.ix-ip-logo img{width:100%;height:100%;object-fit:cover;}
.ix-ip-text{ padding:0 20px;position:relative;z-index:1 }
.ix-ip-label{ font-size:11px;color:var(--text-muted); font-weight:700;text-transform:uppercase; letter-spacing:1px;margin-bottom:4px }
.ix-ip-addr{ font-family:monospace; font-size:18px;font-weight:800;color:var(--text-main); letter-spacing:.5px }
.ix-ip-copy{ width:48px;height:48px; background:var(--glass-bg); border:1px solid var(--border-color); border-radius:14px; display:flex;align-items:center;justify-content:center; color:var(--text-main);font-size:16px; transition:all .3s;position:relative;z-index:1; margin-left:4px }
.ix-ip:hover .ix-ip-copy{ background:rgb(var(--c-purple)); color:#fff; border-color:rgb(var(--c-purple)) }
.ix-hl-dc{ padding:16px 32px; border-radius:16px; font-size:15px; font-weight:700; background: rgba(88,101,242,0.1); border: 1px solid rgba(88,101,242,0.2); color: #5865F2; text-decoration:none; transition: all 0.3s; }
.ix-hl-dc:hover { background: #5865F2; color: #fff; transform: translateY(-4px); box-shadow: 0 10px 25px rgba(88,101,242,0.3); }

.ix-hr{ flex:1; display:grid; grid-template-columns:repeat(2,1fr); gap:20px; max-width:400px; animation:idxFadeLeft 1s .3s cubic-bezier(.16,1,.3,1) both }
.ix-stat{ background:var(--card-bg); border:1px solid var(--border-color); border-radius:28px; padding:36px 24px; text-align:center; position:relative;overflow:hidden; transition:all .4s cubic-bezier(.16,1,.3,1); backdrop-filter:blur(10px); }
.ix-stat::before{ content:'';position:absolute; top:0;left:0;right:0;height:100%; background:linear-gradient(180deg, var(--glass-bg) 0%, transparent 100%); pointer-events:none; }
.ix-stat:hover{ transform:translateY(-8px); border-color:var(--border-hover); box-shadow:0 25px 50px var(--shadow-color) }
.ix-st-icon{ width:56px;height:56px; border-radius:18px; display:flex;align-items:center;justify-content:center; margin:0 auto 20px; position:relative;z-index:1; font-size:24px; }
.ix-stat.c-green .ix-st-icon{background:rgba(var(--c-green),.1); color:rgb(var(--c-green)); box-shadow: 0 0 20px rgba(var(--c-green),0.2);}
.ix-stat.c-purple .ix-st-icon{background:rgba(var(--c-purple),.1); color:rgb(var(--c-purple)); box-shadow: 0 0 20px rgba(var(--c-purple),0.2);}
.ix-stat.c-cyan .ix-st-icon{background:rgba(var(--c-cyan),.1); color:rgb(var(--c-cyan)); box-shadow: 0 0 20px rgba(var(--c-cyan),0.2);}
.ix-stat.c-pink .ix-st-icon{background:rgba(var(--c-pink),.1); color:rgb(var(--c-pink)); box-shadow: 0 0 20px rgba(var(--c-pink),0.2);}
.ix-st-num{ font-size:40px;font-weight:900; position:relative;z-index:1; margin-bottom:4px; letter-spacing:-1px; }
.ix-stat.c-green .ix-st-num{color:rgb(var(--c-green))}
.ix-stat.c-purple .ix-st-num{color:rgb(var(--c-purple))}
.ix-stat.c-cyan .ix-st-num{color:rgb(var(--c-cyan))}
.ix-stat.c-pink .ix-st-num{color:rgb(var(--c-pink))}
.ix-st-lbl{ font-size:13px;color:var(--text-muted); font-weight:600;text-transform:uppercase;letter-spacing:0.5px; }

.ix-servers{ margin:50px 0; animation:idxFadeUp .8s .5s cubic-bezier(.16,1,.3,1) both }
.ix-srv-head{ display:flex;align-items:center;justify-content:space-between; margin-bottom:24px; padding: 0 10px; }
.ix-srv-title{ font-size:18px;font-weight:800; display:flex;align-items:center;gap:12px; color: var(--text-main); }
.ix-srv-dot{ width:12px;height:12px; background:rgb(var(--c-green));border-radius:50%; box-shadow:0 0 15px rgba(var(--c-green),.5); position:relative }
.ix-srv-dot::after{ content:'';position:absolute;inset:-4px; border-radius:50%; border:2px solid rgba(var(--c-green),.3); animation:pingRing 2.5s infinite }
.ix-srv-total{font-size:14px;color:var(--text-muted);font-weight:600;background:var(--glass-bg);padding:6px 16px;border-radius:100px;border:1px solid var(--border-color);}
.ix-srv-grid{ display:grid; grid-template-columns:repeat(auto-fill,minmax(280px,1fr)); gap:20px }
.ix-srv{ background:var(--card-bg); border:1px solid var(--border-color); border-radius:24px; padding:24px; display:flex;align-items:center;gap:20px; transition:all .4s cubic-bezier(.16,1,.3,1); cursor:pointer;position:relative;overflow:hidden; }
.ix-srv::after{ content:'';position:absolute;inset:0; background:linear-gradient(90deg,var(--sc,.05),transparent 70%); opacity:0;transition:opacity .4s }
.ix-srv:hover{ border-color:var(--border-hover); transform:translateY(-6px); box-shadow:0 20px 40px var(--shadow-color); background:var(--card-hover); }
.ix-srv:hover::after{opacity:1}
.ix-srv-icon{ width:56px;height:56px; border-radius:16px; display:flex;align-items:center;justify-content:center; flex-shrink:0;overflow:hidden; position:relative;z-index:1; font-size:24px; }
.ix-srv-info{flex:1;min-width:0;position:relative;z-index:1}
.ix-srv-name{font-size:16px;font-weight:800;margin-bottom:8px;color:var(--text-main);}
.ix-srv-bar{ display:flex;align-items:center;gap:10px }
.ix-srv-track{ flex:1;height:6px; background:var(--glass-bg); border-radius:4px;overflow:hidden; }
.ix-srv-fill{ height:100%;border-radius:4px; --fill:0%; animation:barFill 1.5s cubic-bezier(.16,1,.3,1) forwards; }
.ix-srv-cnt{ font-size:15px;font-weight:800; white-space:nowrap;color:var(--text-main); position:relative;z-index:1; background:var(--glass-bg); padding: 6px 12px; border-radius: 12px; }
.ix-srv-cnt small{color:var(--text-muted);font-weight:500;font-size:12px}

.gs-survival .ix-srv-icon{background:rgba(var(--c-green),.1); color:rgb(var(--c-green)); box-shadow:0 0 15px rgba(var(--c-green),0.2);}
.gs-survival .ix-srv-fill{background:rgb(var(--c-green))}
.gs-survival{--sc:rgba(var(--c-green),.1)}
.gs-skyblock .ix-srv-icon{background:rgba(var(--c-cyan),.1); color:rgb(var(--c-cyan)); box-shadow:0 0 15px rgba(var(--c-cyan),0.2);}
.gs-skyblock .ix-srv-fill{background:rgb(var(--c-cyan))}
.gs-skyblock{--sc:rgba(var(--c-cyan),.1)}
.gs-pvp .ix-srv-icon{background:rgba(var(--c-red),.1); color:rgb(var(--c-red)); box-shadow:0 0 15px rgba(var(--c-red),0.2);}
.gs-pvp .ix-srv-fill{background:rgb(var(--c-red))}
.gs-pvp{--sc:rgba(var(--c-red),.1)}

.ix-main{ display:grid; grid-template-columns:1fr 450px; gap:30px; padding:20px 0 100px }
.ix-left{display:flex;flex-direction:column;gap:30px}
.ix-right{display:flex;flex-direction:column;gap:30px}

.ix-card{ background:var(--card-bg); border:1px solid var(--border-color); border-radius:32px; overflow:hidden; transition:all .4s cubic-bezier(.16,1,.3,1); }
.ix-card:hover{ border-color:var(--border-hover); box-shadow:0 25px 60px var(--shadow-color) }
.ix-ch{ display:flex;align-items:center;justify-content:space-between; padding:28px 32px; border-bottom:1px solid var(--border-color); background: linear-gradient(180deg, var(--glass-bg) 0%, transparent 100%); }
.ix-ch-l{ display:flex;align-items:center;gap:16px; font-size:18px;font-weight:800;color:var(--text-main); }
.ix-ch-icon{ width:48px;height:48px; border-radius:14px; display:flex;align-items:center;justify-content:center; overflow:hidden;position:relative;font-size:20px; }
.ix-ch-icon.ic-n{background:rgba(var(--c-blue),.1); color:rgb(var(--c-blue)); border:1px solid rgba(var(--c-blue),0.2);}
.ix-ch-icon.ic-s{background:rgba(var(--c-green),.1); color:rgb(var(--c-green)); border:1px solid rgba(var(--c-green),0.2);}
.ix-ch-icon.ic-t{background:rgba(var(--c-orange),.1); color:rgb(var(--c-orange)); border:1px solid rgba(var(--c-orange),0.2);}
.ix-ch-icon.ic-u{background:rgba(var(--c-purple),.1); color:rgb(var(--c-purple)); border:1px solid rgba(var(--c-purple),0.2);}
.ix-ch-r{ font-size:13px;color:var(--text-muted);font-weight:600; display:flex;align-items:center;gap:8px }

.ix-live{ display:inline-flex;align-items:center;gap:8px; padding:6px 14px; background:rgba(var(--c-green),.1); border:1px solid rgba(var(--c-green),.2); border-radius:100px; font-size:11px;font-weight:800;color:rgb(var(--c-green)); letter-spacing:.5px;text-transform:uppercase }
.ix-live-dot{ width:6px;height:6px; background:rgb(var(--c-green));border-radius:50%; animation:pingRing 1.5s infinite }

.ix-empty{padding:80px 40px;text-align:center}
.ix-empty-icon{ width:100px;height:100px; background:var(--glass-bg); border:1px solid var(--border-color); border-radius:30px; display:flex;align-items:center;justify-content:center; margin:0 auto 30px; position:relative; font-size:40px;color:var(--text-muted); }
.ix-empty h4{font-size:20px;font-weight:800;color:var(--text-main);margin-bottom:12px}
.ix-empty p{font-size:15px;color:var(--text-muted);line-height:1.7}

.ix-news{ padding:30px 32px; border-bottom:1px solid var(--border-color); display:flex;align-items:center;gap:24px; transition:all .4s cubic-bezier(.16,1,.3,1); cursor:pointer;position:relative }
.ix-news:last-child{border-bottom:none}
.ix-news:hover{ padding-left:45px; background:var(--card-hover); }
.ix-news-img{ width:80px;height:80px; border-radius:20px;flex-shrink:0; overflow:hidden; border:1px solid var(--border-color); box-shadow: 0 10px 20px var(--shadow-color); }
.ix-news-img img{width:100%;height:100%;object-fit:cover}
.ix-news-body{flex:1;min-width:0;}
.ix-news-pin{ display:inline-flex;align-items:center;gap:6px; padding:4px 10px;border-radius:6px; background:rgba(var(--c-orange),.1);color:rgb(var(--c-orange)); font-size:10px;font-weight:800;text-transform:uppercase; margin-bottom:8px; border:1px solid rgba(var(--c-orange),.2); }
.ix-news-title{font-size:18px;font-weight:800;margin-bottom:10px;line-height:1.4;color:var(--text-main);}
.ix-news-meta{ font-size:13px;color:var(--text-muted);font-weight:500; display:flex;align-items:center;gap:16px;flex-wrap:wrap }
.ix-news-cat{ padding:4px 12px;border-radius:8px; background:rgba(var(--c-purple),.1);color:rgb(var(--c-purple)); font-size:11px;font-weight:800;text-transform:uppercase; border:1px solid rgba(var(--c-purple),.2) }

.ix-tbl{width:100%;border-collapse:collapse}
.ix-tbl thead th{ padding:18px 32px;font-size:11px;font-weight:800; color:var(--text-muted);text-align:left; text-transform:uppercase;letter-spacing:1px; border-bottom:1px solid var(--border-color); background:var(--glass-bg) }
.ix-tbl tbody tr{ border-bottom:1px solid var(--border-color); transition:all .3s cubic-bezier(.16,1,.3,1) }
.ix-tbl tbody tr:hover{background:var(--card-hover)}
.ix-tbl tbody tr:last-child{border-bottom:none}
.ix-tbl td{padding:20px 32px;font-size:14px;color:var(--text-main);font-weight:500;}
.ix-tbl td:first-child{color:var(--text-muted);font-weight:900;}

.ix-uc{display:flex;align-items:center;gap:16px}
.ix-av{ width:44px;height:44px;border-radius:14px; overflow:hidden;flex-shrink:0; border:2px solid var(--border-color); transition:all .4s cubic-bezier(.16,1,.3,1); }
.ix-av img{width:100%;height:100%;object-fit:cover}
.ix-tbl tr:hover .ix-av{ transform:scale(1.1) rotate(-5deg); border-color:rgb(var(--c-purple)); box-shadow:0 10px 20px rgba(var(--c-purple),.3) }
.ix-un{font-weight:800;color:var(--text-main);font-size:15px}
.ix-tag{ padding:6px 16px;border-radius:10px;font-size:12px;font-weight:700; display:inline-flex;align-items:center; }
.t-survival{background:rgba(var(--c-green),.1);color:rgb(var(--c-green));border:1px solid rgba(var(--c-green),.2)}
.t-skyblock{background:rgba(var(--c-cyan),.1);color:rgb(var(--c-cyan));border:1px solid rgba(var(--c-cyan),.2)}

.ix-pc{display:flex;align-items:center;gap:14px;font-size:14px;font-weight:600;}
.ix-pi{ width:40px;height:40px;border-radius:12px; background:var(--glass-bg); border:1px solid var(--border-color); overflow:hidden;flex-shrink:0; display:flex;align-items:center;justify-content:center;color:rgb(var(--c-purple)); }

.ix-online{ background:var(--card-bg); border:1px solid rgba(var(--c-green),.2); border-radius:32px; padding:36px; display:flex;align-items:center;gap:26px; position:relative;overflow:hidden; box-shadow: 0 20px 50px var(--shadow-color), inset 0 0 0 1px rgba(var(--c-green),0.1); }
.ix-online::before{ content:'';position:absolute; top:-50px;right:-50px; width:200px;height:200px; background:radial-gradient(circle,rgba(var(--c-green),.1),transparent 70%); }
.ix-oi{ width:70px;height:70px; background:rgba(var(--c-green),.1); border-radius:20px; display:flex;align-items:center;justify-content:center; position:relative;flex-shrink:0; border: 1px solid rgba(var(--c-green),0.2); }
.ix-oi i{color:rgb(var(--c-green));font-size:30px; text-shadow: 0 0 15px rgba(var(--c-green),0.5);}
.ix-ot{flex:1;position:relative;z-index:1;}
.ix-ot-num{font-size:38px;font-weight:900;margin-bottom:4px;color:var(--text-main);}
.ix-ot-lbl{font-size:14px;color:var(--text-muted);font-weight:600;text-transform:uppercase;letter-spacing:0.5px;}
.ix-ot-bar{ width:100%;height:8px; background:var(--glass-bg); border-radius:6px;margin-top:16px; overflow:hidden; }
.ix-ot-fill{ height:100%; background:linear-gradient(90deg,rgb(var(--c-green)),#6ee7b7); border-radius:6px; transition:width 2s cubic-bezier(.16,1,.3,1); box-shadow: 0 0 20px rgba(var(--c-green),0.5); }

.ix-search{padding:32px}
.ix-search-label{ font-size:16px;font-weight:800;margin-bottom:18px; display:flex;align-items:center;gap:12px;color:var(--text-main); }
.ix-search-label i{ color:rgb(var(--c-blue)); width:32px;height:32px; background:rgba(var(--c-blue),0.1); border-radius:10px; display:flex;align-items:center;justify-content:center; font-size:14px; border:1px solid rgba(var(--c-blue),0.2); }
.ix-sinput{position:relative}
.ix-sinput input{ width:100%;padding:20px 24px 20px 56px; background:var(--card-bg); border:1px solid var(--border-color); border-radius:20px;color:var(--text-main); font-size:15px;font-family:inherit;font-weight:500; outline:none; transition:all .4s cubic-bezier(.16,1,.3,1); box-sizing:border-box; }
.ix-sinput input:focus{ border-color:rgb(var(--c-purple)); box-shadow:0 0 0 4px rgba(var(--c-purple),.15); background:var(--card-hover); }
.ix-sinput input::placeholder{color:var(--text-muted)}
.ix-sinput .si-icon{ position:absolute;left:22px;top:50%;transform:translateY(-50%); color:var(--text-muted);font-size:16px;transition:all .3s }
.ix-sinput input:focus~.si-icon{color:rgb(var(--c-purple))}
.ix-sinput .si-btn{ position:absolute;right:8px;top:50%; transform:translateY(-50%) scale(.8); width:48px;height:48px; background:linear-gradient(135deg,rgb(var(--c-blue)),rgb(var(--c-purple))); border:none;border-radius:16px; color:#fff;font-size:15px;cursor:pointer; display:flex;align-items:center;justify-content:center; opacity:0; transition:all .4s cubic-bezier(.16,1,.3,1); box-shadow:0 10px 20px rgba(var(--c-purple),.3) }
.ix-sinput input:focus~.si-btn{opacity:1;transform:translateY(-50%) scale(1)}
.ix-sinput .si-btn:hover{transform:translateY(-50%) scale(1.05); box-shadow:0 15px 30px rgba(var(--c-purple),.5)}

.ix-top5{list-style:none;padding:0}
.ix-top5 li{ display:flex;align-items:center;gap:16px; padding:18px 32px; border-bottom:1px solid var(--border-color); transition:all .3s cubic-bezier(.16,1,.3,1) }
.ix-top5 li:last-child{border-bottom:none}
.ix-top5 li:hover{padding-left:42px; background:var(--card-hover);}
.ix-t5r{ width:34px;height:34px; border-radius:12px; display:flex;align-items:center;justify-content:center; font-size:13px;font-weight:900;flex-shrink:0; }
.ix-t5r.g1{background:rgba(var(--c-orange),.1);color:rgb(var(--c-orange));border:1px solid rgba(var(--c-orange),.3); box-shadow:0 0 15px rgba(var(--c-orange),0.2);}
.ix-t5r.g2{background:rgba(148,163,184,.1);color:var(--text-muted);border:1px solid rgba(148,163,184,.3);}
.ix-t5r.g3{background:rgba(205,127,50,.1);color:#cd7f32;border:1px solid rgba(205,127,50,.3);}
.ix-t5r.gn{background:var(--glass-bg);color:var(--text-muted);border:1px solid var(--border-color);}
.ix-top5 .t5a{ width:42px;height:42px;border-radius:14px; flex-shrink:0;overflow:hidden; border:2px solid var(--border-color) }
.ix-top5 .t5a img{width:100%;height:100%;object-fit:cover}
.ix-top5 .t5n{font-size:15px;font-weight:800;flex:1;color:var(--text-main);}
.ix-top5 .t5k{ font-size:14px;color:var(--text-muted);font-weight:700; display:flex;align-items:center;gap:6px; background:var(--glass-bg); padding:4px 10px; border-radius:8px; }
.ix-top5 .t5d{ width:10px;height:10px;border-radius:50%;flex-shrink:0 }
.t5d.on{background:rgb(var(--c-green));box-shadow:0 0 12px rgba(var(--c-green),.6)}
.t5d.off{background:rgba(100,116,139,.5)}

.ix-newusers{list-style:none;padding:0}
.ix-newusers li{ display:flex;align-items:center;gap:16px; padding:16px 32px; border-bottom:1px solid var(--border-color); font-size:14px;color:var(--text-main); transition:all .3s }
.ix-newusers li:last-child{border-bottom:none}
.ix-newusers li:hover{padding-left:42px; background:var(--card-hover);}
.ix-newusers .nu-av{ width:38px;height:38px;border-radius:12px; overflow:hidden;flex-shrink:0; border:2px solid var(--border-color) }
.ix-newusers .nu-av img{width:100%;height:100%;object-fit:cover}
.ix-newusers .nu-name{font-weight:800;flex:1;}
.ix-newusers .nu-date{font-size:12px;color:var(--text-muted);font-weight:600;}
.ix-newusers .nu-dot{ width:8px;height:8px;border-radius:50%;flex-shrink:0 }
.nu-dot.on{background:rgb(var(--c-green));box-shadow:0 0 10px rgba(var(--c-green),.5)}
.nu-dot.off{background:rgba(100,116,139,.5)}

.ix-simple-list{list-style:none;padding:0;margin:0}
.ix-simple-list li{display:flex;align-items:center;gap:16px;padding:16px 32px;border-bottom:1px solid var(--border-color);transition:all .3s}
.ix-simple-list li:last-child{border-bottom:none}
.ix-simple-list li:hover{padding-left:42px;background:var(--card-hover)}
.ix-simple-list .li-av{width:42px;height:42px;border-radius:12px;overflow:hidden;flex-shrink:0;border:2px solid var(--border-color)}
.ix-simple-list .li-av img{width:100%;height:100%;object-fit:cover}
.ix-simple-list .li-info{flex:1}
.ix-simple-list .li-name{font-size:15px;font-weight:800;color:var(--text-main);margin-bottom:4px}
.ix-simple-list .li-sub{font-size:12px;color:var(--text-muted);font-weight:600;display:flex;align-items:center;gap:6px}

@media(max-width:1100px){ .ix-main{grid-template-columns:1fr} }
@media(max-width:900px){
    .ix-hero-inner{ flex-direction:column;text-align:center; padding:50px 40px;gap:50px }
    .ix-hr{max-width:100%;grid-template-columns:repeat(2,1fr)}
    .ix-hl>p{margin:0 auto 36px}
    .ix-actions{justify-content:center}
    .ix-srv-grid{grid-template-columns:1fr 1fr}
}
@media(max-width:560px){
    .ix-hl h1{font-size:42px;letter-spacing:-1.5px}
    .ix-hr{gap:16px;grid-template-columns:1fr}
    .ix-stat{padding:28px 20px}
    .ix-st-num{font-size:32px}
    .ix-srv-grid{grid-template-columns:1fr}
    .ix-ch{padding:20px}
    .ix-top5 li, .ix-newusers li, .ix-simple-list li {padding: 16px 20px;}
    .ix-top5 li:hover, .ix-newusers li:hover, .ix-simple-list li:hover {padding-left: 20px;}
}
</style>

<div class="page-spacer"></div>

<div class="ix">
<div class="ix-wrap">

<div class="ix-hero">
    <div class="ix-hero-wrap">
        <div class="ix-hbg">
            <div class="ix-hbg-grad"></div>
            <div class="ix-hbg-orb o1"></div>
            <div class="ix-hbg-orb o2"></div>
            <div class="ix-hbg-mesh"></div>
            <div class="ix-hbg-border"></div>
        </div>

        <div class="ix-hero-inner">
            <div class="ix-hl">
                <div class="ix-badge">
                    <span class="ix-badge-dot"></span>
                    <span><?php echo number_format($total_online); ?> Oyuncu Çevrimiçi</span>
                </div>

                <h1>
                    <span class="h1-white"><?php echo sanitize($site_name); ?></span>
                    <span class="h1-color"><?php echo sanitize($idx_hero_t2); ?></span>
                </h1>

                <p><?php echo sanitize($idx_hero_desc); ?></p>

                <div class="ix-actions">
                    <div class="ix-ip" onclick="navigator.clipboard.writeText('<?php echo sanitize($display_ip); ?>');showToast('IP adresi kopyalandı!')">
                        <div class="ix-ip-logo"><img src="<?php echo sanitize($idx_hero_logo); ?>" alt="" onerror="this.src='images/123.png'"></div>
                        <div class="ix-ip-text">
                            <div class="ix-ip-label">Sunucu Adresi</div>
                            <div class="ix-ip-addr"><?php echo sanitize($display_ip); ?></div>
                        </div>
                        <div class="ix-ip-copy"><i class="far fa-copy"></i></div>
                    </div>
                    <a href="<?php echo sanitize($discord_link ?? '#'); ?>" target="_blank" class="ix-hl-dc"><i class="fab fa-discord"></i> Discord</a>
                </div>
            </div>

            <div class="ix-hr">
                <div class="ix-stat c-green">
                    <div class="ix-st-icon"><i class="fas fa-users"></i></div>
                    <div class="ix-st-num" id="hOn">0</div>
                    <div class="ix-st-lbl">Çevrimiçi</div>
                </div>
                <div class="ix-stat c-purple">
                    <div class="ix-st-icon"><i class="fas fa-trophy"></i></div>
                    <div class="ix-st-num" id="hRec">0</div>
                    <div class="ix-st-lbl">Rekor</div>
                </div>
                <div class="ix-stat c-cyan">
                    <div class="ix-st-icon"><i class="fas fa-user-check"></i></div>
                    <div class="ix-st-num" id="hTot">0</div>
                    <div class="ix-st-lbl">Toplam Üye</div>
                </div>
                <div class="ix-stat c-pink">
                    <div class="ix-st-icon"><i class="fas fa-shopping-cart"></i></div>
                    <div class="ix-st-num" id="hOrd">0</div>
                    <div class="ix-st-lbl">Toplam Satış</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="ix-servers">
    <div class="ix-srv-head">
        <div class="ix-srv-title"><span class="ix-srv-dot"></span> Aktif Sunucular</div>
        <div class="ix-srv-total"><?php echo number_format($total_online); ?> / <?php echo number_format($total_max); ?> Oyuncu</div>
    </div>
    <div class="ix-srv-grid">
        <?php foreach ($servers as $si => $sv):
            $pct = $sv['max_players'] > 0 ? round(($sv['current_players'] / $sv['max_players']) * 100) : 0;
        ?>
        <div class="ix-srv gs-<?php echo sanitize($sv['game_mode']); ?>" style="animation:idxFadeUp .8s <?php echo 0.2 + ($si*0.1); ?>s both cubic-bezier(.16,1,.3,1)" onclick="window.location.href='magaza.php?game=<?php echo sanitize($sv['game_mode']); ?>'">
            <div class="ix-srv-icon">
                <?php if(!empty($sv['image'])): ?>
                    <img src="<?php echo sanitize($sv['image']); ?>" style="width:100%;height:100%;object-fit:cover;border-radius:16px;" alt="">
                <?php else: ?>
                    <i class="fas fa-gamepad"></i>
                <?php endif; ?>
            </div>
            <div class="ix-srv-info">
                <div class="ix-srv-name"><?php echo sanitize($sv['display_name']); ?></div>
                <div class="ix-srv-bar">
                    <div class="ix-srv-track"><div class="ix-srv-fill" style="--fill:<?php echo $pct; ?>%"></div></div>
                </div>
            </div>
            <div class="ix-srv-cnt"><?php echo number_format($sv['current_players']); ?><small>/<?php echo $sv['max_players']; ?></small></div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="ix-main">
    <div class="ix-left">

        <div class="ix-card" style="animation:idxFadeUp .8s .3s both cubic-bezier(.16,1,.3,1)">
            <div class="ix-ch">
                <div class="ix-ch-l"><div class="ix-ch-icon ic-n"><i class="fas fa-bullhorn"></i></div> <?php echo sanitize($idx_b1); ?></div>
                <div class="ix-ch-r"><i class="fas fa-bolt"></i> <?php echo sanitize($idx_b1s); ?></div>
            </div>
            <?php if (empty($news_list)): ?>
            <div class="ix-empty">
                <div class="ix-empty-icon"><i class="fas fa-inbox"></i></div>
                <h4>Şu an buralar çok sessiz.</h4>
                <p>Yakında yepyeni sistemler ve duyurularla burada olacağız.</p>
            </div>
            <?php else: ?>
                <?php foreach ($news_list as $n): ?>
                <div class="ix-news" onclick="window.location.href='haber.php?slug=<?php echo sanitize($n['slug']); ?>'">
                    <div class="ix-news-img"><img src="<?php echo $n['cover_image'] ? sanitize($n['cover_image']) : 'images/default_news.jpg'; ?>" onerror="this.src='https://via.placeholder.com/80/2a2a2a/ffffff?text=Haber'"></div>
                    <div class="ix-news-body">
                        <?php if ($n['is_pinned']): ?><div class="ix-news-pin"><i class="fas fa-thumbtack"></i> Önemli</div><?php endif; ?>
                        <div class="ix-news-title"><?php echo sanitize($n['title']); ?></div>
                        <div class="ix-news-meta">
                            <span class="ix-news-cat"><?php echo sanitize($n['category'] ?? 'Genel'); ?></span>
                            <span><i class="fas fa-user-shield"></i> <?php echo sanitize($n['author_name'] ?? 'Yönetim'); ?></span>
                            <span><?php echo date('d.m.Y', strtotime($n['published_at'] ?? $n['created_at'])); ?></span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="ix-card" style="animation:idxFadeUp .8s .4s both cubic-bezier(.16,1,.3,1)">
            <div class="ix-ch">
                <div class="ix-ch-l"><div class="ix-ch-icon ic-s"><i class="fas fa-shopping-bag"></i></div> <?php echo sanitize($idx_b2); ?></div>
                <div class="ix-ch-r"><span class="ix-live"><span class="ix-live-dot"></span> <?php echo sanitize($idx_b2s); ?></span></div>
            </div>
            <?php if (empty($purchases)): ?>
            <div class="ix-empty">
                <div class="ix-empty-icon"><i class="fas fa-box-open"></i></div>
                <h4>Son zamanlarda hareketlilik yok.</h4>
                <p>Mağazadaki ürünlere göz atarak ilk sen olabilirsin.</p>
            </div>
            <?php else: ?>
            <div style="overflow-x:auto">
                <table class="ix-tbl">
                    <thead><tr><th>#</th><th>Oyuncu</th><th>Alan</th><th>Paket</th></tr></thead>
                    <tbody>
                    <?php foreach ($purchases as $pi => $p): 
                        $p_name = !empty($p['mc_username']) ? $p['mc_username'] : $p['username'];
                    ?>
                    <tr>
                        <td><?php echo str_pad($pi + 1, 2, '0', STR_PAD_LEFT); ?></td>
                        <td>
                            <div class="ix-uc">
                                <div class="ix-av"><img src="https://mc-heads.net/avatar/<?php echo sanitize($p_name); ?>/38" alt=""></div>
                                <span class="ix-un"><?php echo sanitize($p_name); ?></span>
                            </div>
                        </td>
                        <td><span class="ix-tag t-<?php echo sanitize($p['game_mode'] ?? 'survival'); ?>"><?php echo sanitize($p['server_name'] ?? 'Genel'); ?></span></td>
                        <td>
                            <div class="ix-pc">
                                <div class="ix-pi"><i class="fas fa-box"></i></div>
                                <?php echo sanitize($p['product_name']); ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

    </div>

    <div class="ix-right">

        <?php if($current_user): ?>
        <div class="ix-card" style="animation:idxFadeUp .8s .2s both cubic-bezier(.16,1,.3,1)">
            <div class="ix-ch">
                <div class="ix-ch-l"><div class="ix-ch-icon ic-u" style="color:var(--text-main);background:linear-gradient(135deg,rgb(var(--c-blue)),rgb(var(--c-purple)));border:none"><i class="fas fa-box-open"></i></div> <?php echo sanitize($idx_b3); ?></div>
                <div class="ix-ch-r"><a href="profil.php" style="color:rgb(var(--c-purple));font-weight:800;font-size:12px;text-decoration:none;">Detaylar &rarr;</a></div>
            </div>
            <?php if(empty($my_inventory)): ?>
            <div class="ix-empty" style="padding:40px 20px;">
                <div class="ix-empty-icon" style="width:60px;height:60px;font-size:24px;margin-bottom:15px;"><i class="fas fa-ghost"></i></div>
                <h4 style="font-size:16px;">Envanterin boş.</h4>
                <p style="font-size:13px;">Mağazadan ürün alarak doldurabilirsin.</p>
            </div>
            <?php else: ?>
            <ul class="ix-simple-list">
                <?php foreach($my_inventory as $inv): ?>
                <li>
                    <div class="li-av"><img src="images/products/<?php echo (int)$inv['pid']; ?>.png" onerror="this.src='https://via.placeholder.com/40/18181b/ffffff?text=Item'"></div>
                    <div class="li-info">
                        <div class="li-name"><?php echo sanitize($inv['name']); ?></div>
                        <div class="li-sub"><i class="fas fa-clock"></i> <?php echo date('d.m.Y', strtotime($inv['created_at'])); ?></div>
                    </div>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="ix-online" style="animation:idxFadeUp .8s .3s both cubic-bezier(.16,1,.3,1)">
            <div class="ix-oi"><i class="fas fa-chart-line"></i></div>
            <div class="ix-ot">
                <div class="ix-ot-num" id="sOn">0</div>
                <div class="ix-ot-lbl">Anlık Oyuncu</div>
                <div class="ix-ot-bar"><div class="ix-ot-fill" style="width:<?php echo $total_max > 0 ? round(($total_online / $total_max) * 100) : 0; ?>%"></div></div>
            </div>
        </div>

        <div class="ix-card ix-search" style="animation:idxFadeUp .8s .4s both cubic-bezier(.16,1,.3,1)">
            <div class="ix-search-label"><i class="fas fa-search"></i> <?php echo sanitize($idx_b4); ?></div>
            <form action="siralama.php" method="GET">
                <div class="ix-sinput">
                    <input type="text" name="q" placeholder="Kullanıcı adını yaz..." required>
                    <i class="fas fa-user si-icon"></i>
                    <button type="submit" class="si-btn"><i class="fas fa-arrow-right"></i></button>
                </div>
            </form>
        </div>

        <div class="ix-card" style="animation:idxFadeUp .8s .5s both cubic-bezier(.16,1,.3,1)">
            <div class="ix-ch">
                <div class="ix-ch-l"><div class="ix-ch-icon ic-t"><i class="fas fa-trophy"></i></div> <?php echo sanitize($idx_b5); ?></div>
                <div class="ix-ch-r"><a href="siralama.php" style="color:rgb(var(--c-purple));font-weight:800;font-size:12px;text-decoration:none;">Tümü &rarr;</a></div>
            </div>
            <div>
                <ul class="ix-top5">
                    <?php foreach ($top_players as $ti => $tp):
                        $rc = $ti == 0 ? 'g1' : ($ti == 1 ? 'g2' : ($ti == 2 ? 'g3' : 'gn'));
                        $tp_name = !empty($tp['mc_username']) ? $tp['mc_username'] : $tp['username'];
                    ?>
                    <li>
                        <span class="ix-t5r <?php echo $rc; ?>"><?php echo $ti + 1; ?></span>
                        <div class="t5a"><img src="https://mc-heads.net/avatar/<?php echo sanitize($tp_name); ?>/38" alt=""></div>
                        <span class="t5n"><?php echo sanitize($tp_name); ?></span>
                        <span class="t5k"><i class="fas fa-skull" style="font-size:10px;"></i> <?php echo number_format($tp['total_kills']); ?> Kill</span>
                        <span class="t5d <?php echo $tp['is_online'] ? 'on' : 'off'; ?>"></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <div class="ix-card" style="animation:idxFadeUp .8s .6s both cubic-bezier(.16,1,.3,1)">
            <div class="ix-ch">
                <div class="ix-ch-l"><div class="ix-ch-icon ic-u"><i class="fas fa-user-plus"></i></div> <?php echo sanitize($idx_b6); ?></div>
            </div>
            <div>
                <ul class="ix-newusers">
                    <?php foreach ($recent_users as $ru): 
                        $ru_name = !empty($ru['mc_username']) ? $ru['mc_username'] : $ru['username'];
                    ?>
                    <li>
                        <div class="nu-av"><img src="https://mc-heads.net/avatar/<?php echo sanitize($ru_name); ?>/34" alt=""></div>
                        <span class="nu-name"><?php echo sanitize($ru_name); ?></span>
                        <span class="nu-date"><?php echo date('d.m.Y', strtotime($ru['created_at'])); ?></span>
                        <span class="nu-dot <?php echo $ru['is_online'] ? 'on' : 'off'; ?>"></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

    </div>
</div>

</div>
</div>

<script>
animCount(document.getElementById('hOn'),<?php echo (int)$total_online; ?>);
animCount(document.getElementById('hRec'),<?php echo (int)$peak_players; ?>);
animCount(document.getElementById('hTot'),<?php echo (int)$total_users; ?>);
animCount(document.getElementById('hOrd'),<?php echo (int)$total_orders; ?>);
animCount(document.getElementById('sOn'),<?php echo (int)$total_online; ?>);
</script>

<?php include 'footer.php'; ?>