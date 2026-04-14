<?php
ob_start();
require_once 'config.php';

if (!isLoggedIn()) { ob_end_clean(); redirect('giris.php'); }
$me = currentUser($db);
if (!$me || !in_array($me['role'], ['admin','owner'])) { ob_end_clean(); redirect('index.php'); }

try {
    $col_check = $db->query("SHOW COLUMNS FROM products LIKE 'command'");
    if($col_check->rowCount() == 0) {
        $db->exec("ALTER TABLE products ADD COLUMN command VARCHAR(255) NULL AFTER description");
    }
    $db->exec("CREATE TABLE IF NOT EXISTS index_settings (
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
    $idx_check = $db->query("SELECT id FROM index_settings LIMIT 1")->fetch();
    if(!$idx_check){
        $db->exec("INSERT INTO index_settings (hero_desc) VALUES ('Türkiye''nin en kaliteli Minecraft deneyimi.')");
    }
} catch(Exception $e) {}

$tab         = $_GET['tab'] ?? 'dashboard';
$notice      = '';
$notice_type = 'ok';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        switch ($_POST['action']) {

            case 'give_credits':
                $uid  = (int)($_POST['uid']    ?? 0);
                $amt  = (float)($_POST['amount'] ?? 0);
                $note = trim($_POST['note'] ?? 'Admin tarafından verildi');
                if ($uid && $amt != 0) {
                    $u = $db->prepare("SELECT id, credits, username FROM users WHERE id = ?");
                    $u->execute([$uid]);
                    $target = $u->fetch();
                    if ($target) {
                        $before = (float)$target['credits'];
                        $after  = max(0, $before + $amt);
                        $db->prepare("UPDATE users SET credits = ? WHERE id = ?")->execute([$after, $uid]);
                        $db->prepare("INSERT INTO credit_transactions (user_id, amount, type, description, balance_before, balance_after, created_at) VALUES (?, ?, 'admin_grant', ?, ?, ?, NOW())")
                           ->execute([$uid, $amt, $note, $before, $after]);
                        $notice = ($amt >= 0 ? '+' : '').$amt.' kredi verildi → @'.$target['username'].' (Yeni bakiye: '.$after.')';
                    } else { $notice = 'Kullanıcı bulunamadı.'; $notice_type = 'err'; }
                } else { $notice = 'Geçersiz veri.'; $notice_type = 'err'; }
                break;

            case 'give_item':
                $mc_name = trim($_POST['mc_username'] ?? '');
                $item    = trim($_POST['item_command'] ?? '');
                $note    = trim($_POST['note'] ?? '');
                if ($mc_name && $item) {
                    $db->prepare("INSERT INTO admin_gifts (mc_username, item_command, note, given_by, created_at, status) VALUES (?, ?, ?, ?, NOW(), 'pending')")
                       ->execute([$mc_name, $item, $note, $me['id']]);
                    $notice = "Item kuyruğa eklendi → {$mc_name}: {$item}";
                } else { $notice = 'MC adı ve item komutu zorunludur.'; $notice_type = 'err'; }
                break;

            case 'add_news':
                $t = trim($_POST['title'] ?? ''); $c = trim($_POST['content'] ?? '');
                if ($t && $c) {
                    $slug = preg_replace('/[^a-z0-9]+/','-',strtolower($t)).'-'.time();
                    $db->prepare("INSERT INTO news (title,slug,content,author_id,is_published,is_pinned,published_at) VALUES(?,?,?,?,1,?,NOW())")
                       ->execute([$t,$slug,$c,$me['id'],isset($_POST['pinned'])?1:0]);
                    $new_id = $db->lastInsertId();
                    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                        @mkdir('images/news', 0777, true);
                        $path = "images/news/$new_id." . pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                        move_uploaded_file($_FILES['image']['tmp_name'], $path);
                        $db->prepare("UPDATE news SET cover_image=? WHERE id=?")->execute([$path, $new_id]);
                    }
                    $notice = 'Haber eklendi.';
                }
                break;
            case 'del_news':
                $db->prepare("DELETE FROM news WHERE id=?")->execute([(int)$_POST['id']]);
                $notice = 'Haber silindi.';
                break;

            case 'add_server':
                $n=(trim($_POST['sname']??'')); $gm=(trim($_POST['gmode']??'')); $ip=(trim($_POST['sip']??'')); $port=(int)($_POST['sport']??25565); $max=(int)($_POST['smax']??100);
                if ($n && $gm && $ip) {
                    $slug=preg_replace('/[^a-z0-9]+/','-',strtolower($n)).'-'.time();
                    $db->prepare("INSERT INTO servers (name,slug,display_name,game_mode,ip_address,port,max_players,is_active) VALUES(?,?,?,?,?,?,?,1)")
                       ->execute([$n,$slug,$n,$gm,$ip,$port,$max]);
                    $new_id = $db->lastInsertId();
                    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                        @mkdir('images/servers', 0777, true);
                        $path = "images/servers/$new_id." . pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                        move_uploaded_file($_FILES['image']['tmp_name'], $path);
                        $db->prepare("UPDATE servers SET image=? WHERE id=?")->execute([$path, $new_id]);
                    }
                    $notice = 'Sunucu eklendi.';
                }
                break;
            case 'del_server':
                $db->prepare("DELETE FROM servers WHERE id=?")->execute([(int)$_POST['id']]);
                $notice = 'Sunucu silindi.';
                break;

            case 'add_gm':
                $n=(trim($_POST['gname']??'')); $ico=(trim($_POST['gicon']??'🎮')); $d=(trim($_POST['gdesc']??'')); $sid=(int)($_POST['gsid']??0);
                if ($n) {
                    $slug=preg_replace('/[^a-z0-9]+/','-',strtolower($n)).'-'.time();
                    $db->prepare("INSERT INTO game_modes (name,slug,icon,description,server_id,is_active) VALUES(?,?,?,?,?,1)")
                       ->execute([$n,$slug,$ico,$d,$sid?:null]);
                    $new_id = $db->lastInsertId();
                    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                        @mkdir('images/gamemodes', 0777, true);
                        $path = "images/gamemodes/$new_id." . pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                        move_uploaded_file($_FILES['image']['tmp_name'], $path);
                        $db->prepare("UPDATE game_modes SET image=? WHERE id=?")->execute([$path, $new_id]);
                    }
                    $notice = 'Oyun modu eklendi.';
                }
                break;
            case 'del_gm':
                $db->prepare("DELETE FROM game_modes WHERE id=?")->execute([(int)$_POST['id']]);
                $notice = 'Oyun modu silindi.';
                break;
                
            case 'add_category':
                $n=(trim($_POST['cname']??''));
                if ($n) {
                    $slug = preg_replace('/[^a-z0-9]+/','-',strtolower($n));
                    $db->prepare("INSERT INTO product_categories (name,slug,is_active) VALUES(?,?,1)")->execute([$n,$slug]);
                    $new_id = $db->lastInsertId();
                    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                        @mkdir('images/categories', 0777, true);
                        $path = "images/categories/$new_id." . pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                        move_uploaded_file($_FILES['image']['tmp_name'], $path);
                        $db->prepare("UPDATE product_categories SET image=? WHERE id=?")->execute([$path, $new_id]);
                    }
                    $notice = 'Kategori eklendi.';
                }
                break;

            case 'add_product':
                $n=(trim($_POST['pname']??'')); $p=(float)($_POST['pprice']??0); $d=(trim($_POST['pdesc']??'')); $sid=(int)($_POST['pserver']??0); $cid=(int)($_POST['pcategory']??0); $cmd=(trim($_POST['pcommand']??''));
                if ($n && $p > 0 && $cid > 0) {
                    $db->prepare("INSERT INTO products (name,description,price,server_id,category_id,command,is_active) VALUES(?,?,?,?,?,?,1)")->execute([$n,$d,$p,$sid?:null,$cid,$cmd]);
                    $new_id = $db->lastInsertId();
                    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                        @mkdir('images/products', 0777, true);
                        $path = "images/products/$new_id." . pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                        move_uploaded_file($_FILES['image']['tmp_name'], $path);
                        $db->prepare("UPDATE products SET image=? WHERE id=?")->execute([$path, $new_id]);
                    }
                    $notice = 'Ürün eklendi.';
                } else { $notice = 'Ad, fiyat ve kategori zorunludur.'; $notice_type = 'err'; }
                break;
            case 'del_product':
                $db->prepare("DELETE FROM products WHERE id=?")->execute([(int)$_POST['id']]);
                $notice = 'Ürün silindi.';
                break;

            case 'add_vip':
                $n=(trim($_POST['vname']??'')); $p=(float)($_POST['vprice']??0); $days=(int)($_POST['vdays']??30); $pk=(trim($_POST['vperks']??''));
                if ($n && $p > 0) {
                    $db->prepare("INSERT INTO vip_packages (name,price,duration_days,perks,is_active) VALUES(?,?,?,?,1)")->execute([$n,$p,$days,$pk]);
                    $notice = 'VIP paketi eklendi.';
                }
                break;
            case 'del_vip':
                $db->prepare("DELETE FROM vip_packages WHERE id=?")->execute([(int)$_POST['id']]);
                $notice = 'VIP paketi silindi.';
                break;

            case 'add_credit':
                $n=(trim($_POST['cname']??'')); $amt=(int)($_POST['camount']??0); $p=(float)($_POST['cprice']??0); $b=(int)($_POST['cbonus']??0);
                if ($n && $amt > 0 && $p > 0) {
                    $db->prepare("INSERT INTO credit_packages (name,credits,price,bonus_credits) VALUES(?,?,?,?)")->execute([$n,$amt,$p,$b]);
                    $notice = 'Kredi paketi eklendi.';
                }
                break;
            case 'del_credit':
                $db->prepare("DELETE FROM credit_packages WHERE id=?")->execute([(int)$_POST['id']]);
                $notice = 'Kredi paketi silindi.';
                break;

            case 'edit_news':
                $id=(int)($_POST['id']??0); $t=trim($_POST['title']??''); $c=trim($_POST['content']??'');
                if ($id && $t && $c) {
                    $db->prepare("UPDATE news SET title=?,content=?,is_pinned=?,updated_at=NOW() WHERE id=?")->execute([$t,$c,isset($_POST['pinned'])?1:0,$id]);
                    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                        @mkdir('images/news', 0777, true);
                        $path = "images/news/$id." . pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                        move_uploaded_file($_FILES['image']['tmp_name'], $path);
                        $db->prepare("UPDATE news SET cover_image=? WHERE id=?")->execute([$path, $id]);
                    }
                    $notice='Haber güncellendi.';
                }
                break;

            case 'edit_server':
                $id=(int)($_POST['id']??0); $n=trim($_POST['sname']??''); $gm=trim($_POST['gmode']??''); $ip=trim($_POST['sip']??''); $port=(int)($_POST['sport']??25565); $max=(int)($_POST['smax']??100); $active=(int)($_POST['sactive']??1);
                if ($id && $n && $ip) {
                    $db->prepare("UPDATE servers SET display_name=?,name=?,game_mode=?,ip_address=?,port=?,max_players=?,is_active=?,updated_at=NOW() WHERE id=?")->execute([$n,$n,$gm,$ip,$port,$max,$active,$id]);
                    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                        @mkdir('images/servers', 0777, true);
                        $path = "images/servers/$id." . pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                        move_uploaded_file($_FILES['image']['tmp_name'], $path);
                        $db->prepare("UPDATE servers SET image=? WHERE id=?")->execute([$path, $id]);
                    }
                    $notice='Sunucu güncellendi.';
                }
                break;

            case 'edit_gm':
                $id=(int)($_POST['id']??0); $n=trim($_POST['gname']??''); $ico=trim($_POST['gicon']??'🎮'); $d=trim($_POST['gdesc']??''); $sid=(int)($_POST['gsid']??0); $active=(int)($_POST['gactive']??1);
                if ($id && $n) {
                    $db->prepare("UPDATE game_modes SET name=?,icon=?,description=?,server_id=?,is_active=? WHERE id=?")->execute([$n,$ico,$d,$sid?:null,$active,$id]);
                    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                        @mkdir('images/gamemodes', 0777, true);
                        $path = "images/gamemodes/$id." . pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                        move_uploaded_file($_FILES['image']['tmp_name'], $path);
                        $db->prepare("UPDATE game_modes SET image=? WHERE id=?")->execute([$path, $id]);
                    }
                    $notice='Oyun modu güncellendi.';
                }
                break;

            case 'edit_product':
                $id=(int)($_POST['id']??0); $n=trim($_POST['pname']??''); $p=(float)($_POST['pprice']??0); $d=trim($_POST['pdesc']??''); $sid=(int)($_POST['pserver']??0); $cid=(int)($_POST['pcategory']??0); $cmd=(trim($_POST['pcommand']??'')); $active=(int)($_POST['pactive']??1);
                if ($id && $n && $p>0) {
                    $db->prepare("UPDATE products SET name=?,description=?,price=?,server_id=?,category_id=?,command=?,is_active=? WHERE id=?")->execute([$n,$d,$p,$sid?:null,$cid?:null,$cmd,$active,$id]);
                    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                        @mkdir('images/products', 0777, true);
                        $path = "images/products/$id." . pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                        move_uploaded_file($_FILES['image']['tmp_name'], $path);
                        $db->prepare("UPDATE products SET image=? WHERE id=?")->execute([$path, $id]);
                    }
                    $notice='Ürün güncellendi.';
                }
                break;

            case 'edit_vip':
                $id=(int)($_POST['id']??0); $n=trim($_POST['vname']??''); $p=(float)($_POST['vprice']??0); $days=(int)($_POST['vdays']??30); $pk=trim($_POST['vperks']??''); $active=(int)($_POST['vactive']??1);
                if ($id && $n && $p>0) {
                    $db->prepare("UPDATE vip_packages SET name=?,price=?,duration_days=?,perks=?,is_active=? WHERE id=?")->execute([$n,$p,$days,$pk,$active,$id]);
                    $notice='VIP paketi güncellendi.';
                }
                break;

            case 'edit_credit':
                $id=(int)($_POST['id']??0); $n=trim($_POST['cname']??''); $amt=(int)($_POST['camount']??0); $p=(float)($_POST['cprice']??0); $b=(int)($_POST['cbonus']??0);
                if ($id && $n && $amt>0 && $p>0) {
                    $db->prepare("UPDATE credit_packages SET name=?,credits=?,price=?,bonus_credits=? WHERE id=?")->execute([$n,$amt,$p,$b,$id]);
                    $notice='Kredi paketi güncellendi.';
                }
                break;

            case 'edit_index':
                $db->prepare("UPDATE index_settings SET hero_title_2=?, hero_desc=?, box_1_title=?, box_1_sub=?, box_2_title=?, box_2_sub=?, box_3_title=?, box_4_title=?, box_5_title=?, box_6_title=?")->execute([
                    $_POST['hero_title_2'], $_POST['hero_desc'], $_POST['box_1_title'], $_POST['box_1_sub'], $_POST['box_2_title'], $_POST['box_2_sub'], $_POST['box_3_title'], $_POST['box_4_title'], $_POST['box_5_title'], $_POST['box_6_title']
                ]);
                if (isset($_FILES['hero_logo']) && $_FILES['hero_logo']['error'] === UPLOAD_ERR_OK) {
                    @mkdir('images', 0777, true);
                    $path = "images/logo_" . time() . "." . pathinfo($_FILES['hero_logo']['name'], PATHINFO_EXTENSION);
                    move_uploaded_file($_FILES['hero_logo']['tmp_name'], $path);
                    $db->prepare("UPDATE index_settings SET hero_logo=?")->execute([$path]);
                }
                $notice = 'Anasayfa ayarları güncellendi.';
                break;

            case 'edit_user':
                $id=(int)($_POST['uid']??0);
                if ($id && $id !== (int)$me['id']) {
                    $db->prepare("UPDATE users SET username=?, email=?, mc_username=?, credits=?, role=?, is_banned=? WHERE id=?")->execute([
                        $_POST['username'], $_POST['email'], $_POST['mc_username'], $_POST['credits'], $_POST['role'], isset($_POST['is_banned'])?1:0, $id
                    ]);
                    $notice = 'Kullanıcı başarıyla güncellendi.';
                }
                break;

            case 'del_user':
                $id=(int)($_POST['uid']??0);
                if ($id && $id !== (int)$me['id']) {
                    $db->prepare("DELETE FROM users WHERE id=? AND role NOT IN ('admin','owner')")->execute([$id]);
                    $notice = 'Kullanıcı silindi.';
                }
                break;

            case 'bulk_users':
                $uids = $_POST['uids'] ?? [];
                $bact = $_POST['bact'] ?? '';
                if(!empty($uids) && is_array($uids)) {
                    $ids = implode(',', array_map('intval', $uids));
                    if($bact === 'ban') $db->query("UPDATE users SET is_banned=1 WHERE id IN ($ids) AND role NOT IN ('admin','owner')");
                    if($bact === 'unban') $db->query("UPDATE users SET is_banned=0 WHERE id IN ($ids)");
                    if($bact === 'del') $db->query("DELETE FROM users WHERE id IN ($ids) AND role NOT IN ('admin','owner')");
                    $notice = count($uids) . ' kullanıcı için toplu işlem uygulandı.';
                } else {
                    $notice = 'Herhangi bir kullanıcı seçilmedi.'; $notice_type = 'err';
                }
                break;

            case 'ban_user':
                $uid=(int)($_POST['uid']??0);
                if ($uid && $uid !== (int)$me['id']) {
                    $reason = trim($_POST['reason'] ?? 'Admin tarafından banlandı');
                    $db->prepare("UPDATE users SET is_banned=1, ban_reason=? WHERE id=? AND role NOT IN ('admin','owner')")->execute([$reason,$uid]);
                    $notice = 'Kullanıcı banlandı.';
                }
                break;
            case 'unban_user':
                $uid=(int)($_POST['uid']??0);
                if ($uid) { $db->prepare("UPDATE users SET is_banned=0, ban_reason=NULL WHERE id=?")->execute([$uid]); $notice = 'Ban kaldırıldı.'; }
                break;

            case 'change_role':
                $uid=(int)($_POST['uid']??0); $role=trim($_POST['role']??'user');
                $valid_roles=['user','vip','mvp','mvpplus','moderator'];
                if ($uid && in_array($role,$valid_roles) && $uid !== (int)$me['id']) {
                    $db->prepare("UPDATE users SET role=? WHERE id=?")->execute([$role,$uid]);
                    $notice = 'Rol güncellendi.';
                }
                break;

            case 'reply_ticket':
                $tid=(int)($_POST['tid']??0);
                $msg=trim($_POST['message']??'');
                if($tid && $msg) {
                    $db->prepare("INSERT INTO ticket_messages (ticket_id, user_id, message, created_at) VALUES (?, ?, ?, NOW())")->execute([$tid, $me['id'], $msg]);
                    $db->prepare("UPDATE tickets SET status='answered', updated_at=NOW() WHERE id=?")->execute([$tid]);
                    $notice = 'Bilet yanıtlandı.';
                }
                break;

            case 'tkt_status':
                $tid=(int)($_POST['tid']??0); $st=trim($_POST['st']??'');
                $valid=['open','in_progress','answered','waiting_reply','resolved','closed'];
                if ($tid && in_array($st,$valid)) {
                    $db->prepare("UPDATE tickets SET status=?,updated_at=NOW() WHERE id=?")->execute([$st,$tid]);
                    $notice = 'Durum güncellendi.';
                }
                break;
            case 'del_ticket':
                $tid=(int)($_POST['tid']??0);
                if ($tid) {
                    $db->prepare("DELETE FROM ticket_messages WHERE ticket_id=?")->execute([$tid]);
                    $db->prepare("DELETE FROM tickets WHERE id=?")->execute([$tid]);
                    $notice = 'Talep silindi.';
                }
                break;
        }
    } catch (Exception $e) { $notice = 'Hata: '.$e->getMessage(); $notice_type = 'err'; }
}

$stats = [
    'users'    => (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'online'   => (int)$db->query("SELECT COUNT(*) FROM users WHERE is_online=1")->fetchColumn(),
    'servers'  => (int)$db->query("SELECT COUNT(*) FROM servers WHERE is_active=1")->fetchColumn(),
    'gm'       => (int)$db->query("SELECT COUNT(*) FROM game_modes WHERE is_active=1")->fetchColumn(),
    'tkt_open' => (int)$db->query("SELECT COUNT(*) FROM tickets WHERE status='open'")->fetchColumn(),
    'tkt_ip'   => (int)$db->query("SELECT COUNT(*) FROM tickets WHERE status='in_progress'")->fetchColumn(),
    'tkt_all'  => (int)$db->query("SELECT COUNT(*) FROM tickets")->fetchColumn(),
    'products' => (int)$db->query("SELECT COUNT(*) FROM products WHERE is_active=1")->fetchColumn(),
    'vip'      => (int)$db->query("SELECT COUNT(*) FROM vip_packages WHERE is_active=1")->fetchColumn(),
    'credits'  => (int)$db->query("SELECT COUNT(*) FROM credit_packages")->fetchColumn(),
];

ob_end_clean();
?><!DOCTYPE html>
<html lang="tr" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin · <?= sanitize($site_name) ?></title>
<link rel="icon" href="123.png">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800;900&family=DM+Sans:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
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
    --ix-primary: #3b82f6;
    --ix-success: #10b981;
    --ix-warning: #f59e0b;
    --ix-danger: #ef4444;
    --glass-bg: rgba(255, 255, 255, 0.02);
    --shadow-color: rgba(0, 0, 0, 0.4);
    --sw: 260px;
}
html[data-theme=light]{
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
    --glass-bg: rgba(0, 0, 0, 0.03);
    --shadow-color: rgba(0, 0, 0, 0.05);
}

body { font-family: 'DM Sans', sans-serif; background: var(--ix-bg); color: var(--ix-text); min-height: 100vh; display: flex; overflow-x: hidden; -webkit-font-smoothing: antialiased; transition: background 0.3s, color 0.3s; }
a { text-decoration: none; color: inherit; }
button, input, select, textarea { font-family: inherit; }
h1, h2, h3, .ix-syne { font-family: 'Syne', sans-serif; }

.sb { position: fixed; left: 0; top: 0; bottom: 0; width: var(--sw); background: var(--ix-card-solid); border-right: 1px solid var(--ix-border); display: flex; flex-direction: column; z-index: 400; transition: transform .3s cubic-bezier(.16,1,.3,1); }
.sb-head { padding: 24px 20px; border-bottom: 1px solid var(--ix-border); display: flex; align-items: center; gap: 12px; }
.sb-icon { width: 40px; height: 40px; border-radius: 12px; background: linear-gradient(135deg, var(--ix-primary), var(--ix-accent)); display: flex; align-items: center; justify-content: center; font-size: 18px; flex-shrink: 0; color: #fff; box-shadow: 0 10px 20px rgba(99,102,241,0.2); }
.sb-brand { font-family: 'Syne', sans-serif; font-size: 15px; font-weight: 800; color: var(--ix-text); line-height: 1.2; }
.sb-label { font-size: 10px; color: var(--ix-text-sec); font-weight: 700; letter-spacing: .5px; text-transform: uppercase; margin-top: 2px; }

.sb-nav { flex: 1; padding: 20px 14px; overflow-y: auto; display: flex; flex-direction: column; gap: 4px; }
.sb-nav::-webkit-scrollbar { width: 0; }
.sb-sec { font-size: 10px; font-weight: 800; color: var(--ix-text-dim); text-transform: uppercase; letter-spacing: 1px; padding: 12px 14px 6px; }

.nav-item { position: relative; display: flex; align-items: center; gap: 12px; padding: 12px 16px; border-radius: 14px; font-size: 14px; font-weight: 600; color: var(--ix-text-sec); border: none; background: transparent; width: 100%; cursor: pointer; transition: all .2s; text-align: left; }
.nav-item:hover { background: var(--glass-bg); color: var(--ix-text); }
.nav-item.active { background: rgba(99,102,241,.1); color: var(--ix-primary); border: 1px solid rgba(99,102,241,.2); }
.nav-item i { width: 20px; text-align: center; font-size: 16px; flex-shrink: 0; }
.nav-badge { margin-left: auto; background: var(--ix-danger); color: #fff; border-radius: 20px; font-size: 11px; font-weight: 800; padding: 3px 8px; box-shadow: 0 2px 8px rgba(239,68,68,.4); }

.sb-foot { padding: 20px 14px; border-top: 1px solid var(--ix-border); }
.sb-user { display: flex; align-items: center; gap: 12px; padding: 12px 16px; background: var(--glass-bg); border: 1px solid var(--ix-border); border-radius: 14px; margin-bottom: 12px; }
.sb-av { width: 36px; height: 36px; border-radius: 10px; background: linear-gradient(135deg, var(--ix-primary), var(--ix-accent)); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 16px; color: #fff; flex-shrink: 0; font-family: 'Syne', sans-serif; }
.sb-uname { font-size: 14px; font-weight: 800; color: var(--ix-text); }
.sb-urole { font-size: 11px; color: var(--ix-text-sec); font-weight: 600; text-transform: uppercase; }
.sb-logout { display: flex; align-items: center; justify-content: center; gap: 8px; padding: 12px; border-radius: 12px; font-size: 13px; font-weight: 800; color: var(--ix-text-sec); background: transparent; border: 1px solid var(--ix-border); width: 100%; cursor: pointer; transition: .2s; }
.sb-logout:hover { background: rgba(239,68,68,.1); color: var(--ix-danger); border-color: rgba(239,68,68,.2); }

.main { margin-left: var(--sw); flex: 1; display: flex; flex-direction: column; min-height: 100vh; }
.topbar { padding: 16px 32px; border-bottom: 1px solid var(--ix-border); background: rgba(9, 9, 11, 0.8); backdrop-filter: blur(20px); position: sticky; top: 0; z-index: 200; display: flex; align-items: center; justify-content: space-between; gap: 14px; }
html[data-theme=light] .topbar { background: rgba(255, 255, 255, 0.8); }

.tb-title { font-family: 'Syne', sans-serif; font-size: 20px; font-weight: 800; color: var(--ix-text); }
.tb-sub { font-size: 12px; color: var(--ix-text-sec); margin-top: 4px; font-weight: 600; }

.tb-right { display: flex; align-items: center; gap: 12px; }
.tb-online { display: flex; align-items: center; gap: 8px; padding: 8px 16px; border-radius: 100px; font-size: 13px; font-weight: 800; background: rgba(16,185,129,.1); color: var(--ix-success); border: 1px solid rgba(16,185,129,.2); }
.online-dot { width: 8px; height: 8px; border-radius: 50%; background: var(--ix-success); box-shadow: 0 0 10px var(--ix-success); animation: pulse 2s infinite; }
@keyframes pulse{0%{box-shadow:0 0 0 0 rgba(16,185,129,.4)}70%{box-shadow:0 0 0 6px rgba(16,185,129,0)}100%{box-shadow:0 0 0 0 rgba(16,185,129,0)}}

.ico-btn { width: 40px; height: 40px; border-radius: 12px; background: var(--glass-bg); border: 1px solid var(--ix-border); color: var(--ix-text-sec); display: flex; align-items: center; justify-content: center; cursor: pointer; transition: .3s; font-size: 16px; }
.ico-btn:hover { background: var(--ix-card-hover); color: var(--ix-text); border-color: var(--ix-border-hover); }
.mob-ham { display: none; }

.content { padding: 32px; flex: 1; max-width: 1600px; width: 100%; margin: 0 auto; }

.notice { display: flex; align-items: center; gap: 12px; padding: 16px 20px; border-radius: 16px; margin-bottom: 24px; font-size: 14px; font-weight: 700; border: 1px solid; animation: slideDown .3s ease; }
@keyframes slideDown{from{opacity:0;transform:translateY(-10px)}to{opacity:1;transform:translateY(0)}}
.notice.ok { background: rgba(16,185,129,.1); color: var(--ix-success); border-color: rgba(16,185,129,.2); }
.notice.err { background: rgba(239,68,68,.1); color: var(--ix-danger); border-color: rgba(239,68,68,.2); }

.stat-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 20px; margin-bottom: 32px; }
.stat-tile { background: var(--ix-card); border: 1px solid var(--ix-border); border-radius: 24px; padding: 24px; display: flex; align-items: center; gap: 16px; transition: all .3s; backdrop-filter: blur(12px); }
.stat-tile:hover { transform: translateY(-5px); border-color: var(--ix-border-hover); box-shadow: 0 15px 30px var(--shadow-color); }
.stat-ico { width: 52px; height: 52px; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 22px; flex-shrink: 0; }
.stat-num { font-family: 'Syne', sans-serif; font-size: 28px; font-weight: 900; line-height: 1; margin-bottom: 6px; color: var(--ix-text); }
.stat-lbl { font-size: 12px; font-weight: 700; color: var(--ix-text-sec); text-transform: uppercase; letter-spacing: 0.5px; }

.card { background: var(--ix-card); border: 1px solid var(--ix-border); border-radius: 28px; margin-bottom: 28px; overflow: hidden; backdrop-filter: blur(12px); }
.card-head { padding: 24px 30px; border-bottom: 1px solid var(--ix-border); display: flex; align-items: center; justify-content: space-between; gap: 16px; background: rgba(255,255,255,0.01); }
.card-head-l { display: flex; align-items: center; gap: 14px; }
.card-ico { width: 40px; height: 40px; border-radius: 12px; background: rgba(99,102,241,.1); color: var(--ix-primary); display: flex; align-items: center; justify-content: center; font-size: 18px; border: 1px solid rgba(99,102,241,.2); }
.card-title { font-family: 'Syne', sans-serif; font-size: 18px; font-weight: 800; color: var(--ix-text); }
.card-body { padding: 30px; }

.fgrid { display: grid; gap: 20px; margin-bottom: 20px; }
.fgrid.c2 { grid-template-columns: 1fr 1fr; }
.fgrid.c3 { grid-template-columns: 1fr 1fr 1fr; }
.fg { display: flex; flex-direction: column; gap: 8px; }
.fg label { font-size: 12px; font-weight: 800; color: var(--ix-text-sec); text-transform: uppercase; letter-spacing: .5px; }

.fi, .fs, .fta { width: 100%; padding: 14px 18px; background: var(--glass-bg); border: 1px solid var(--ix-border); border-radius: 14px; color: var(--ix-text); font-size: 14px; font-weight: 500; font-family: inherit; transition: .3s; outline: none; box-sizing: border-box; }
.fi:focus, .fs:focus, .fta:focus { border-color: var(--ix-primary); box-shadow: 0 0 0 4px rgba(59,130,246,.15); background: var(--ix-card-solid); }
.fta { resize: vertical; min-height: 100px; line-height: 1.6; }
.fs option { background: var(--ix-card-solid); color: var(--ix-text); }

.btn { padding: 12px 24px; border: none; border-radius: 14px; font-size: 14px; font-weight: 800; display: inline-flex; align-items: center; gap: 8px; cursor: pointer; transition: all .3s; font-family: inherit; }
.btn i { font-size: 14px; }
.btn-primary { background: var(--ix-primary); color: #fff; box-shadow: 0 10px 20px rgba(59,130,246,.2); }
.btn-primary:hover { background: #2563eb; transform: translateY(-2px); box-shadow: 0 15px 25px rgba(59,130,246,.3); }
.btn-success { background: rgba(16,185,129,.1); color: var(--ix-success); border: 1px solid rgba(16,185,129,.2); }
.btn-success:hover { background: rgba(16,185,129,.2); }
.btn-danger { background: rgba(239,68,68,.1); color: var(--ix-danger); border: 1px solid rgba(239,68,68,.2); }
.btn-danger:hover { background: rgba(239,68,68,.2); }
.btn-warn { background: rgba(245,158,11,.1); color: var(--ix-warning); border: 1px solid rgba(245,158,11,.2); }
.btn-warn:hover { background: rgba(245,158,11,.2); }
.btn-ghost { background: transparent; color: var(--ix-text-sec); border: 1px solid var(--ix-border); }
.btn-ghost:hover { background: var(--ix-card-hover); color: var(--ix-text); border-color: var(--ix-border-hover); }
.btn-sm { padding: 8px 16px; font-size: 12px; border-radius: 10px; }

.tbl-wrap { overflow-x: auto; padding: 0 30px 30px; }
.tbl { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 14px; }
.tbl th { padding: 20px 16px 12px; text-align: left; font-weight: 800; font-size: 11px; color: var(--ix-text-dim); text-transform: uppercase; letter-spacing: 1px; border-bottom: 1px solid var(--ix-border); white-space: nowrap; }
.tbl td { padding: 18px 16px; border-bottom: 1px solid var(--ix-border); color: var(--ix-text); font-weight: 500; vertical-align: middle; }
.tbl tbody tr:last-child td { border-bottom: none; }
.tbl tbody tr:hover { background: var(--ix-card-hover); }
.td-act { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }

.bdg { display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 8px; font-size: 11px; font-weight: 800; letter-spacing: .5px; white-space: nowrap; border: 1px solid; }
.b-blue { background: rgba(59,130,246,.1); color: var(--ix-primary); border-color: rgba(59,130,246,.2); }
.b-green { background: rgba(16,185,129,.1); color: var(--ix-success); border-color: rgba(16,185,129,.2); }
.b-red { background: rgba(239,68,68,.1); color: var(--ix-danger); border-color: rgba(239,68,68,.2); }
.b-yellow { background: rgba(245,158,11,.1); color: var(--ix-warning); border-color: rgba(245,158,11,.2); }
.b-purple { background: rgba(139,92,246,.1); color: var(--ix-accent); border-color: rgba(139,92,246,.2); }
.b-gray { background: var(--glass-bg); color: var(--ix-text-sec); border-color: var(--ix-border); }

.tkt-bar { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 16px; margin-bottom: 28px; }
.tkt-item { background: var(--ix-card); border: 1px solid var(--ix-border); border-radius: 20px; padding: 24px; text-align: center; }
.tkt-n { font-family: 'Syne', sans-serif; font-size: 32px; font-weight: 900; line-height: 1; }
.tkt-l { font-size: 12px; font-weight: 700; color: var(--ix-text-sec); text-transform: uppercase; letter-spacing: 1px; margin-top: 8px; }

.two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
.act-row { display: flex; align-items: center; gap: 16px; padding: 18px 30px; border-bottom: 1px solid var(--ix-border); transition: .3s; }
.act-row:last-child { border: none; }
.act-row:hover { background: var(--ix-card-hover); padding-left: 36px; }
.act-av { width: 44px; height: 44px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 18px; font-weight: 800; background: var(--glass-bg); border: 1px solid var(--ix-border); font-family: 'Syne', sans-serif; }
.act-info { flex: 1; min-width: 0; }
.act-name { font-size: 15px; font-weight: 800; margin-bottom: 4px; color: var(--ix-text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.act-sub { font-size: 12px; color: var(--ix-text-sec); font-weight: 600; }

select.fs-sm { padding: 8px 12px; font-size: 12px; border-radius: 10px; width: auto; background: var(--ix-bg); border: 1px solid var(--ix-border); color: var(--ix-text); cursor: pointer; font-weight: 600; }
select.fs-sm:focus { border-color: var(--ix-primary); }

.modal-ov { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.8); backdrop-filter: blur(12px); z-index: 9999; align-items: center; justify-content: center; padding: 20px; }
.modal-ov.open { display: flex; }
.modal-box { width: 100%; max-width: 750px; background: var(--ix-card-solid); border-radius: 28px; border: 1px solid var(--ix-border-hover); box-shadow: 0 40px 100px rgba(0,0,0,.8); overflow: hidden; animation: slideDown .3s cubic-bezier(.16,1,.3,1); }
.loader { height: 300px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 16px; color: var(--ix-text-sec); font-size: 15px; font-weight: 700; }

.emodal-ov { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.8); backdrop-filter: blur(12px); z-index: 10000; align-items: center; justify-content: center; padding: 20px; }
.emodal-ov.open { display: flex; }
.emodal-box { width: 100%; max-width: 600px; background: var(--ix-card-solid); border-radius: 28px; border: 1px solid var(--ix-border-hover); box-shadow: 0 40px 100px rgba(0,0,0,.8); overflow: hidden; animation: slideDown .3s cubic-bezier(.16,1,.3,1); }
.emodal-head { padding: 24px 30px; border-bottom: 1px solid var(--ix-border); display: flex; align-items: center; justify-content: space-between; }
.emodal-title { font-family: 'Syne', sans-serif; font-size: 18px; font-weight: 800; display: flex; align-items: center; gap: 12px; color: var(--ix-text); }
.emodal-close { width: 36px; height: 36px; border-radius: 12px; background: var(--glass-bg); border: 1px solid var(--ix-border); color: var(--ix-text-sec); cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all .3s; font-size: 16px; }
.emodal-close:hover { background: rgba(239,68,68,.1); color: var(--ix-danger); border-color: rgba(239,68,68,.2); }
.emodal-body { padding: 30px; }
.emodal-foot { padding: 20px 30px; border-top: 1px solid var(--ix-border); display: flex; gap: 12px; justify-content: flex-end; background: rgba(255,255,255,0.01); }

.gift-box { background: rgba(59,130,246,0.05); border: 1px solid rgba(59,130,246,0.15); border-radius: 16px; padding: 20px; margin-bottom: 24px; }
.gift-title { display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 800; margin-bottom: 10px; color: var(--ix-primary); text-transform: uppercase; letter-spacing: 0.5px; }

@media(max-width: 1080px) { .two-col { grid-template-columns: 1fr; } .fgrid.c3 { grid-template-columns: 1fr 1fr; } }
@media(max-width: 768px) {
    .sb { transform: translateX(-100%); } .sb.open { transform: none; box-shadow: 20px 0 60px rgba(0,0,0,.8); }
    .main { margin-left: 0; } .mob-ham { display: flex; }
    .stat-grid { grid-template-columns: 1fr 1fr; } .content { padding: 20px; }
    .topbar { padding: 16px 20px; } .tb-online { display: none; }
    .tbl-wrap { padding: 0 16px 16px; }
}
@media(max-width: 480px) { .stat-grid { grid-template-columns: 1fr; } .fgrid.c2, .fgrid.c3 { grid-template-columns: 1fr; } }
</style>

<aside class="sb" id="sidebar">
    <div class="sb-head">
        <div class="sb-icon"><i class="fas fa-shield-alt"></i></div>
        <div>
            <div class="sb-brand"><?= sanitize($site_name) ?></div>
            <div class="sb-label">Yönetim Paneli</div>
        </div>
    </div>
    <nav class="sb-nav">
        <div class="sb-sec">Genel</div>
        <?php
        $nav_items = [
            ['dashboard', 'fas fa-chart-pie',      'Dashboard',       0],
            ['tickets',   'fas fa-headset',         'Destek Talepleri', $stats['tkt_open']],
            ['users',     'fas fa-users',            'Kullanıcılar',    0],
            ['gifts',     'fas fa-gift',             'Kredi & Item Ver', 0],
            ['sayfalar',  'fas fa-columns',          'Anasayfa Ayarları',0],
            ['haberler',  'fas fa-newspaper',        'Haberler',        0],
            ['sunucular', 'fas fa-server',           'Sunucular',       0],
            ['gamemodes', 'fas fa-gamepad',          'Oyun Modları',    0],
            ['magaza',    'fas fa-store',            'Mağaza',          0],
            ['vip',       'fas fa-crown',            'VIP Paketleri',   0],
            ['kredi',     'fas fa-coins',            'Kredi Paketleri', 0],
        ];
        foreach ($nav_items as [$tid,$ico,$lbl,$badge]):
        ?>
        <button class="nav-item <?= $tab===$tid?'active':'' ?>" onclick="gotoTab('<?= $tid ?>')">
            <i class="<?= $ico ?>"></i> <?= $lbl ?>
            <?php if ($badge > 0): ?><span class="nav-badge"><?= $badge ?></span><?php endif; ?>
        </button>
        <?php endforeach; ?>
        <div class="sb-sec" style="margin-top:14px">Bağlantılar</div>
        <a href="index.php" target="_blank" class="nav-item"><i class="fas fa-external-link-alt"></i> Siteyi Görüntüle</a>
    </nav>
    <div class="sb-foot">
        <div class="sb-user">
            <div class="sb-av"><?= strtoupper($me['username'][0]) ?></div>
            <div>
                <div class="sb-uname"><?= sanitize($me['username']) ?></div>
                <div class="sb-urole"><?= ucfirst($me['role']) ?></div>
            </div>
        </div>
        <button class="sb-logout" onclick="location.href='cikis.php'"><i class="fas fa-sign-out-alt"></i> Güvenli Çıkış</button>
    </div>
</aside>

<div class="main">
<header class="topbar">
    <div>
        <?php $tlbls=['dashboard'=>'Gösterge Paneli','tickets'=>'Destek Talepleri','users'=>'Kullanıcılar','gifts'=>'Kredi & Item Ver','sayfalar'=>'Anasayfa Ayarları','haberler'=>'Haberler','sunucular'=>'Sunucular','gamemodes'=>'Oyun Modları','magaza'=>'Mağaza','vip'=>'VIP Paketleri','kredi'=>'Kredi Paketleri']; ?>
        <div class="tb-title"><?= $tlbls[$tab] ?? 'Panel' ?></div>
        <div class="tb-sub"><?= date('j F Y') ?></div>
    </div>
    <div class="tb-right">
        <div class="tb-online"><span class="online-dot"></span> <?= $stats['online'] ?> Çevrimiçi</div>
        <button class="ico-btn theme-toggle" id="theme-toggle"><i class="fas fa-moon" id="theme-icon"></i></button>
        <button class="ico-btn mob-ham" id="mob-toggle"><i class="fas fa-bars"></i></button>
    </div>
</header>
<main class="content">

<?php if ($notice): ?>
<div class="notice <?= $notice_type ?>">
    <i class="fas <?= $notice_type==='ok' ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i>
    <?= sanitize($notice) ?>
</div>
<?php endif; ?>

<?php if ($tab === 'dashboard'): ?>
<div class="stat-grid">
<?php
$tiles=[
    ['fas fa-users','Users',$stats['users'],'Kayıtlı Kullanıcı','rgba(99,102,241,.1)','var(--ix-primary)'],
    ['fas fa-circle','Online',$stats['online'],'Çevrimiçi','rgba(16,185,129,.1)','var(--ix-success)'],
    ['fas fa-server','Servers',$stats['servers'],'Aktif Sunucu','rgba(6,182,212,.1)','var(--ix-cyan)'],
    ['fas fa-gamepad','GM',$stats['gm'],'Oyun Modu','rgba(245,158,11,.1)','var(--ix-warning)'],
    ['fas fa-headset','Tickets',$stats['tkt_open'],'Bekleyen Talep','rgba(239,68,68,.1)','var(--ix-danger)'],
    ['fas fa-store','Products',$stats['products'],'Mağaza Ürünü','rgba(236,72,153,.1)','var(--ix-pink)'],
    ['fas fa-crown','VIP',$stats['vip'],'VIP Paket','rgba(245,158,11,.1)','var(--ix-warning)'],
    ['fas fa-coins','Credits',$stats['credits'],'Kredi Paketi','rgba(16,185,129,.1)','var(--ix-success)'],
];
foreach($tiles as [$ico,$key,$num,$lbl,$bg,$col]):
?>
<div class="stat-tile">
    <div class="stat-ico" style="background:<?= $bg ?>;color:<?= $col ?>;border:1px solid <?= $bg ?>;"><i class="<?= $ico ?>"></i></div>
    <div><div class="stat-num"><?= number_format($num) ?></div><div class="stat-lbl"><?= $lbl ?></div></div>
</div>
<?php endforeach; ?>
</div>

<div class="two-col">
<div class="card" style="margin:0">
    <div class="card-head">
        <div class="card-head-l"><div class="card-ico"><i class="fas fa-headset"></i></div><div class="card-title">Son Talepler</div></div>
        <button class="btn btn-ghost btn-sm" onclick="gotoTab('tickets')">Tümü</button>
    </div>
    <?php $rt=$db->query("SELECT t.*,u.username FROM tickets t JOIN users u ON t.user_id=u.id ORDER BY t.created_at DESC LIMIT 6")->fetchAll();
    $sc_m=['open'=>'b-blue','in_progress'=>'b-yellow','waiting_reply'=>'b-purple','resolved'=>'b-green','closed'=>'b-gray'];
    $sl_m=['open'=>'Açık','in_progress'=>'İşlemde','waiting_reply'=>'Bekleniyor','resolved'=>'Çözüldü','closed'=>'Kapalı'];
    foreach($rt as $r): ?>
    <div class="act-row">
        <div class="act-av" style="color:var(--ix-primary)"><i class="fas fa-ticket-alt"></i></div>
        <div class="act-info">
            <div class="act-name"><?= sanitize(mb_substr($r['subject'],0,40)) ?></div>
            <div class="act-sub">@<?= sanitize($r['username']) ?> · <?= date('d.m H:i',strtotime($r['created_at'])) ?></div>
        </div>
        <span class="bdg <?= $sc_m[$r['status']]??'b-gray' ?>"><?= $sl_m[$r['status']]??$r['status'] ?></span>
    </div>
    <?php endforeach; ?>
</div>
<div class="card" style="margin:0">
    <div class="card-head">
        <div class="card-head-l"><div class="card-ico" style="background:rgba(16,185,129,.1);color:var(--ix-success);border-color:rgba(16,185,129,.2)"><i class="fas fa-user-plus"></i></div><div class="card-title">Yeni Kayıtlar</div></div>
        <button class="btn btn-ghost btn-sm" onclick="gotoTab('users')">Tümü</button>
    </div>
    <?php $ru=$db->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 6")->fetchAll();
    foreach($ru as $r): ?>
    <div class="act-row">
        <div class="act-av" style="background:linear-gradient(135deg,var(--ix-primary),var(--ix-accent));color:#fff;border:none"><?= strtoupper($r['username'][0]) ?></div>
        <div class="act-info">
            <div class="act-name"><?= sanitize($r['username']) ?></div>
            <div class="act-sub"><?= sanitize($r['email']) ?></div>
        </div>
        <?= $r['is_online'] ? '<span class="bdg b-green">Aktif</span>' : '<span class="bdg b-gray">Çevrimdışı</span>' ?>
    </div>
    <?php endforeach; ?>
</div>
</div>

<?php elseif ($tab === 'sayfalar'): 
$idx_set = $db->query("SELECT * FROM index_settings LIMIT 1")->fetch();
?>
<div class="card">
    <div class="card-head"><div class="card-head-l"><div class="card-ico"><i class="fas fa-columns"></i></div><div class="card-title">Anasayfa İçerik Ayarları</div></div></div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data"><input type="hidden" name="action" value="edit_index">
            <div class="fgrid c2">
                <div class="fg"><label>Anasayfa Başlık (Renkli Kısım)</label><input type="text" name="hero_title_2" class="fi" value="<?= sanitize($idx_set['hero_title_2']) ?>"></div>
                <div class="fg"><label>Anasayfa Logo (.png tavsiye)</label><input type="file" name="hero_logo" class="fi" accept="image/*"></div>
            </div>
            <div class="fg" style="margin-bottom:20px"><label>Anasayfa Açıklaması</label><textarea name="hero_desc" class="fta"><?= sanitize($idx_set['hero_desc']) ?></textarea></div>
            
            <h3 style="font-size:16px;margin:20px 0 10px;color:var(--ix-primary)">Kutu Başlıkları</h3>
            <div class="fgrid c2">
                <div class="fg"><label>Kutu 1 (Sol Üst) Başlık</label><input type="text" name="box_1_title" class="fi" value="<?= sanitize($idx_set['box_1_title']) ?>"></div>
                <div class="fg"><label>Kutu 1 Sağ Yazı</label><input type="text" name="box_1_sub" class="fi" value="<?= sanitize($idx_set['box_1_sub']) ?>"></div>
            </div>
            <div class="fgrid c2">
                <div class="fg"><label>Kutu 2 (Sol Alt) Başlık</label><input type="text" name="box_2_title" class="fi" value="<?= sanitize($idx_set['box_2_title']) ?>"></div>
                <div class="fg"><label>Kutu 2 Sağ Yazı</label><input type="text" name="box_2_sub" class="fi" value="<?= sanitize($idx_set['box_2_sub']) ?>"></div>
            </div>
            <div class="fgrid c3">
                <div class="fg"><label>Kutu 3 (Sağ Üst - Envanterim)</label><input type="text" name="box_3_title" class="fi" value="<?= sanitize($idx_set['box_3_title']) ?>"></div>
                <div class="fg"><label>Kutu 4 (Sağ - Arama)</label><input type="text" name="box_4_title" class="fi" value="<?= sanitize($idx_set['box_4_title']) ?>"></div>
                <div class="fg"><label>Kutu 5 (Sağ - Sıralama)</label><input type="text" name="box_5_title" class="fi" value="<?= sanitize($idx_set['box_5_title']) ?>"></div>
            </div>
            <div class="fgrid c3" style="margin-bottom:16px">
                <div class="fg"><label>Kutu 6 (Sağ Alt - Kayıtlar)</label><input type="text" name="box_6_title" class="fi" value="<?= sanitize($idx_set['box_6_title']) ?>"></div>
            </div>
            <div style="text-align:right"><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Ayarları Kaydet</button></div>
        </form>
    </div>
</div>

<?php elseif ($tab === 'gifts'): ?>
<div class="two-col">
<div>
    <div class="card" style="margin:0">
        <div class="card-head"><div class="card-head-l"><div class="card-ico" style="background:rgba(245,158,11,.1);color:var(--ix-warning);border-color:rgba(245,158,11,.2)"><i class="fas fa-coins"></i></div><div class="card-title">Kullanıcıya Kredi Ver</div></div></div>
        <div class="card-body">
            <div class="gift-box" style="background:rgba(245,158,11,0.05); border-color:rgba(245,158,11,0.15);">
                <div class="gift-title" style="color:var(--ix-warning)"><i class="fas fa-info-circle"></i> Nasıl Çalışır?</div>
                <p style="font-size:12px;color:var(--ix-text-sec);line-height:1.7">Pozitif değer vererek kredi <strong style="color:var(--ix-success)">ekleyebilir</strong>, negatif değer ile <strong style="color:var(--ix-danger)">düşebilirsiniz</strong>.</p>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="give_credits">
                <div class="fgrid c2">
                    <div class="fg">
                        <label>Kullanıcı Seç</label>
                        <select name="uid" class="fs" required>
                            <option value="">Kullanıcı Seçin...</option>
                            <?php $all_u=$db->query("SELECT id, username, mc_username, credits FROM users ORDER BY username ASC")->fetchAll();
                            foreach($all_u as $u): ?>
                            <option value="<?= $u['id'] ?>"><?= sanitize($u['username']) ?><?= $u['mc_username']?' ('.sanitize($u['mc_username']).')':'' ?> — <?= number_format($u['credits']??0,2) ?> kr</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="fg">
                        <label>Kredi Miktarı (+/-)</label>
                        <input type="number" name="amount" class="fi" placeholder="Örn: 500 veya -100" step="0.01" required>
                    </div>
                </div>
                <div class="fg" style="margin-bottom:16px">
                    <label>Not / Sebep</label>
                    <input type="text" name="note" class="fi" placeholder="Admin hediyesi..." value="Admin tarafından verildi">
                </div>
                <button type="submit" class="btn btn-warn" style="width:100%;justify-content:center;padding:14px"><i class="fas fa-coins"></i> Krediyi Gönder</button>
            </form>
        </div>
    </div>
</div>

<div>
    <div class="card" style="margin:0">
        <div class="card-head"><div class="card-head-l"><div class="card-ico" style="background:rgba(236,72,153,.1);color:var(--ix-pink);border-color:rgba(236,72,153,.2)"><i class="fas fa-gift"></i></div><div class="card-title">Oyuncu'ya Item/Komut Ver</div></div></div>
        <div class="card-body">
            <div class="gift-box">
                <div class="gift-title"><i class="fas fa-info-circle"></i> Item Kuyruğu</div>
                <p style="font-size:12px;color:var(--ix-text-sec);line-height:1.7">Komut admin_gifts tablosuna <strong style="color:var(--ix-primary)">pending</strong> olarak eklenir. Sunucu plugin'i bu kuyruğu işleyerek teslim eder.</p>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="give_item">
                <div class="fgrid c2">
                    <div class="fg">
                        <label>Minecraft Adı</label>
                        <select name="mc_username" class="fs" required>
                            <option value="">Oyuncu Seçin...</option>
                            <?php foreach($all_u as $u):
                                $mc = $u['mc_username'] ?: $u['username'];
                            ?>
                            <option value="<?= sanitize($mc) ?>"><?= sanitize($u['username']) ?> → <?= sanitize($mc) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="fg">
                        <label>Komut</label>
                        <input type="text" name="item_command" class="fi" placeholder="give {player} diamond 64" required>
                    </div>
                </div>
                <div class="fg" style="margin-bottom:16px">
                    <label>Not</label>
                    <input type="text" name="note" class="fi" placeholder="Etkinlik ödülü vb.">
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:14px"><i class="fas fa-gift"></i> Kuyruğa Ekle</button>
            </form>
        </div>
    </div>

    <?php
    try {
        $gifts = $db->query("SELECT ag.*, u.username as admin_name FROM admin_gifts ag LEFT JOIN users u ON ag.given_by=u.id ORDER BY ag.created_at DESC LIMIT 15")->fetchAll();
    } catch(Exception $e){ $gifts=[]; }
    if (!empty($gifts)):
    ?>
    <div class="card" style="margin:24px 0 0">
        <div class="card-head"><div class="card-head-l"><div class="card-ico"><i class="fas fa-history"></i></div><div class="card-title">Son Item İstekleri</div></div></div>
        <div class="tbl-wrap" style="padding-top:8px"><table class="tbl">
            <thead><tr><th>MC Adı</th><th>Komut</th><th>Durum</th><th>Tarih</th></tr></thead>
            <tbody>
            <?php foreach($gifts as $g): ?>
            <tr>
                <td style="font-weight:800;color:var(--ix-success)"><?= sanitize($g['mc_username']) ?></td>
                <td><code style="font-size:11px;background:var(--glass-bg);padding:4px 8px;border-radius:6px;border:1px solid var(--ix-border)"><?= sanitize($g['item_command']) ?></code></td>
                <td><span class="bdg <?= $g['status']==='done'?'b-green':($g['status']==='pending'?'b-yellow':'b-red') ?>"><?= sanitize($g['status']) ?></span></td>
                <td style="font-size:11px;color:var(--ix-text-sec)"><?= date('d.m H:i',strtotime($g['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
    <?php endif; ?>
</div>
</div>

<?php elseif ($tab === 'tickets'):
$stat_lbl=['open'=>'Açık','in_progress'=>'İşlemde','waiting_reply'=>'Bekleniyor','answered'=>'Yanıtlandı','resolved'=>'Çözüldü','closed'=>'Kapalı'];
$stat_cls=['open'=>'b-blue','in_progress'=>'b-yellow','waiting_reply'=>'b-purple','answered'=>'b-green','resolved'=>'b-green','closed'=>'b-gray'];
$prio_lbl=['low'=>'Düşük','medium'=>'Orta','high'=>'Yüksek','critical'=>'Kritik'];
$prio_cls=['low'=>'b-green','medium'=>'b-blue','high'=>'b-yellow','critical'=>'b-red'];
$cats    =['genel'=>'💬 Genel','teknik'=>'🔧 Teknik','odeme'=>'💳 Ödeme','hile_rapor'=>'🚨 Hile','ban_itiraz'=>'⚖️ Ban İtirazı','oneri'=>'💡 Öneri','bug'=>'🐛 Bug'];
$all_tkt =$db->query("SELECT t.*,u.username,(SELECT COUNT(*) FROM ticket_messages WHERE ticket_id=t.id) mc FROM tickets t JOIN users u ON t.user_id=u.id ORDER BY FIELD(t.status,'open','in_progress','waiting_reply','answered','resolved','closed'),t.updated_at DESC LIMIT 200")->fetchAll();
$n_res   =(int)$db->query("SELECT COUNT(*) FROM tickets WHERE status='resolved'")->fetchColumn();
$n_wait  =(int)$db->query("SELECT COUNT(*) FROM tickets WHERE status='waiting_reply'")->fetchColumn();
?>
<div class="tkt-bar">
    <div class="tkt-item" style="border-bottom:3px solid var(--ix-primary)"><div class="tkt-n" style="color:var(--ix-primary)"><?= $stats['tkt_open'] ?></div><div class="tkt-l">Açık</div></div>
    <div class="tkt-item" style="border-bottom:3px solid var(--ix-warning)"><div class="tkt-n" style="color:var(--ix-warning)"><?= $stats['tkt_ip'] ?></div><div class="tkt-l">İşlemde</div></div>
    <div class="tkt-item" style="border-bottom:3px solid var(--ix-accent)"><div class="tkt-n" style="color:var(--ix-accent)"><?= $n_wait ?></div><div class="tkt-l">Bekleyen</div></div>
    <div class="tkt-item" style="border-bottom:3px solid var(--ix-success)"><div class="tkt-n" style="color:var(--ix-success)"><?= $n_res ?></div><div class="tkt-l">Çözüldü</div></div>
    <div class="tkt-item" style="border-bottom:3px solid var(--ix-border-hover)"><div class="tkt-n"><?= $stats['tkt_all'] ?></div><div class="tkt-l">Toplam</div></div>
</div>
<div class="card">
    <div class="card-head"><div class="card-head-l"><div class="card-ico"><i class="fas fa-headset"></i></div><div class="card-title">Tüm Talepler (<?= count($all_tkt) ?>)</div></div></div>
    <div class="tbl-wrap" style="padding-top:8px"><table class="tbl">
        <thead><tr><th>No</th><th>Konu</th><th>Kullanıcı</th><th>Kategori</th><th>Öncelik</th><th>Durum</th><th>İşlem</th></tr></thead>
        <tbody>
        <?php foreach($all_tkt as $tk): ?>
        <tr>
            <td><span style="font-family:monospace;font-size:11px;background:var(--glass-bg);padding:4px 8px;border-radius:8px;border:1px solid var(--ix-border)"><?= sanitize($tk['ticket_number']) ?></span></td>
            <td style="max-width:180px;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;font-weight:800"><a href="#" onclick="openATM(<?= $tk['id'] ?>);return false" style="color:var(--ix-text);text-decoration:none"><?= sanitize($tk['subject']) ?></a></td>
            <td><span style="font-weight:700;color:var(--ix-primary)">@<?= sanitize($tk['username']) ?></span></td>
            <td><span style="font-size:12px;font-weight:600"><?= $cats[$tk['category']] ?? $tk['category'] ?></span></td>
            <td><span class="bdg <?= $prio_cls[$tk['priority']]??'b-gray' ?>"><?= $prio_lbl[$tk['priority']]??ucfirst($tk['priority']) ?></span></td>
            <td>
                <form method="POST" style="display:inline">
                    <input type="hidden" name="action" value="tkt_status">
                    <input type="hidden" name="tid" value="<?= (int)$tk['id'] ?>">
                    <select name="st" class="fs-sm" onchange="this.form.submit()">
                        <?php foreach($stat_lbl as $sv=>$sl): ?>
                        <option value="<?= $sv ?>" <?= $tk['status']===$sv?'selected':'' ?>><?= $sl ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </td>
            <td>
                <div class="td-act">
                    <button class="btn btn-primary btn-sm" onclick="openATM(<?= $tk['id'] ?>)"><i class="fas fa-eye"></i> Görüntüle</button>
                    <form method="POST" style="display:inline"><input type="hidden" name="action" value="del_ticket"><input type="hidden" name="tid" value="<?= $tk['id'] ?>"><button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Talebi sil?')"><i class="fas fa-trash"></i></button></form>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
<div class="modal-ov" id="atm-ov"><div class="modal-box" id="atm-box"></div></div>
<script>
function openATM(tid){
    var ov=document.getElementById('atm-ov'), box=document.getElementById('atm-box');
    box.innerHTML='<div class="loader"><i class="fas fa-spinner fa-spin" style="font-size:26px;color:var(--ix-primary)"></i> Yükleniyor...</div>';
    ov.classList.add('open'); document.body.style.overflow='hidden';
    var ATM_URL = '<?= (isset($_SERVER['HTTPS'])&&$_SERVER['HTTPS']==='on'?'https':'http').'://'.$_SERVER['HTTP_HOST'].rtrim(dirname($_SERVER['PHP_SELF']),'/')  .'/admin_ticket_modal.php' ?>';
    fetch(ATM_URL+'?ticket_id='+tid)
        .then(function(r){return r.text();})
        .then(function(html){
            var m=html.match(/<body[^>]*>([\s\S]*?)<\/body>/i);
            box.innerHTML=m?m[1]:html;
            var form = box.querySelector('form');
            if(form){
                form.action = 'admin.php?tab=tickets';
                if(!form.querySelector('input[name="action"]')) {
                    var act = document.createElement('input'); act.type='hidden'; act.name='action'; act.value='reply_ticket';
                    form.appendChild(act);
                }
            }
            Array.from(box.querySelectorAll('script')).forEach(function(o){
                var s=document.createElement('script');
                Array.from(o.attributes).forEach(function(a){s.setAttribute(a.name,a.value);});
                s.textContent=o.textContent; o.parentNode.replaceChild(s,o);
            });
        })
        .catch(function(e){box.innerHTML='<div style="padding:48px;text-align:center;color:var(--ix-danger)"><i class="fas fa-exclamation-circle" style="font-size:32px;margin-bottom:12px;display:block"></i>'+e+'</div>';});
}
function closeAdminTicketModal(){
    if(window._atmStopPoll){window._atmStopPoll();window._atmStopPoll=null;}
    document.getElementById('atm-ov').classList.remove('open');
    document.body.style.overflow='';
}
document.getElementById('atm-ov').addEventListener('click',function(e){if(e.target===this)closeAdminTicketModal();});
document.addEventListener('keydown',function(e){if(e.key==='Escape'&&document.getElementById('atm-ov').classList.contains('open'))closeAdminTicketModal();});
</script>

<?php elseif ($tab === 'users'):
$users=$db->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 500")->fetchAll();
$role_labels=['user'=>'Oyuncu','vip'=>'VIP','mvp'=>'MVP','mvpplus'=>'MVP+','moderator'=>'Moderatör','admin'=>'Admin','owner'=>'Owner'];
$role_cls=['admin'=>'b-red','owner'=>'b-red','moderator'=>'b-yellow','vip'=>'b-purple','mvp'=>'b-cyan','mvpplus'=>'b-pink','user'=>'b-gray'];
?>
<div class="card">
    <div class="card-head">
        <div class="card-head-l"><div class="card-ico"><i class="fas fa-users"></i></div><div class="card-title">Kullanıcı Yönetimi (<?= count($users) ?>)</div></div>
    </div>
    <form method="POST" id="bulk-users-form">
    <input type="hidden" name="action" value="bulk_users">
    <div style="padding:16px 30px;background:rgba(255,255,255,0.02);border-bottom:1px solid var(--ix-border);display:flex;gap:12px;align-items:center;">
        <span style="font-size:13px;font-weight:700;color:var(--ix-text-sec)">Seçili Kullanıcılara:</span>
        <select name="bact" class="fs-sm" required style="min-width:150px">
            <option value="">İşlem Seç...</option>
            <option value="ban">Ban At</option>
            <option value="unban">Ban Kaldır</option>
            <option value="del">Sil</option>
        </select>
        <button type="submit" class="btn btn-primary btn-sm" onclick="return confirm('Toplu işlemi onaylıyor musunuz?')"><i class="fas fa-check"></i> Uygula</button>
    </div>
    <div class="tbl-wrap" style="padding-top:8px"><table class="tbl">
        <thead><tr>
            <th style="width:40px"><input type="checkbox" onclick="document.querySelectorAll('.u-chk').forEach(c=>c.checked=this.checked)"></th>
            <th>Kullanıcı</th><th>MC Adı</th><th>E-posta</th><th>Kredi</th><th>Rol</th><th>Durum</th><th>İşlem</th>
        </tr></thead>
        <tbody>
        <?php foreach($users as $u): ?>
        <tr>
            <td>
                <?php if($u['id']!==(int)$me['id'] && !in_array($u['role'],['admin','owner'])): ?>
                <input type="checkbox" name="uids[]" value="<?= $u['id'] ?>" class="u-chk">
                <?php endif; ?>
            </td>
            <td>
                <div style="display:flex;align-items:center;gap:12px">
                    <div style="width:34px;height:34px;border-radius:10px;background:linear-gradient(135deg,var(--ix-primary),var(--ix-accent));display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800;font-size:14px;flex-shrink:0;font-family:'Syne',sans-serif;"><?= strtoupper($u['username'][0]) ?></div>
                    <span style="font-weight:800;font-size:15px;"><?= sanitize($u['username']) ?></span>
                </div>
            </td>
            <td><span style="font-size:12px;color:var(--ix-success);font-weight:700;background:rgba(16,185,129,.07);padding:5px 10px;border-radius:8px;border:1px solid rgba(16,185,129,.15)"><i class="fas fa-gamepad" style="font-size:10px;margin-right:4px"></i><?= sanitize($u['mc_username']??$u['username']) ?></span></td>
            <td style="color:var(--ix-text-sec);font-size:13px;font-weight:600"><?= sanitize($u['email']) ?></td>
            <td style="font-weight:800;color:var(--ix-warning);font-size:15px;"><?= number_format($u['credits']??0,2) ?></td>
            <td><span class="bdg <?= $role_cls[$u['role']]??'b-gray' ?>"><?= $role_labels[$u['role']]??$u['role'] ?></span></td>
            <td>
                <?php if($u['is_banned']): ?><span class="bdg b-red"><i class="fas fa-ban" style="font-size:10px"></i> Yasaklı</span>
                <?php elseif($u['is_online']): ?><span class="bdg b-green"><i class="fas fa-circle" style="font-size:8px"></i> Çevrimiçi</span>
                <?php else: ?><span class="bdg b-gray">Çevrimdışı</span><?php endif; ?>
            </td>
            <td>
                <?php if($u['id']!==(int)$me['id'] && !in_array($u['role'],['admin','owner'])): ?>
                <div class="td-act">
                    <button type="button" class="btn btn-warn btn-sm" onclick="editUser(<?= htmlspecialchars(json_encode($u),ENT_QUOTES) ?>)"><i class="fas fa-pen"></i> Düzenle</button>
                </div>
                <?php else: ?><span style="color:var(--ix-text-dim);font-size:12px;font-weight:700">Yetki Yok</span><?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    </form>
</div>
<div class="emodal-ov" id="user-modal">
    <div class="emodal-box">
        <div class="emodal-head">
            <div class="emodal-title"><div class="card-ico"><i class="fas fa-user"></i></div> Kullanıcı Düzenle</div>
            <button class="emodal-close" onclick="closeEM('user-modal')"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST"><input type="hidden" name="action" value="edit_user"><input type="hidden" name="uid" id="eu-id">
        <div class="emodal-body">
            <div class="fgrid c2">
                <div class="fg"><label>Kullanıcı Adı</label><input type="text" name="username" id="eu-name" class="fi" required></div>
                <div class="fg"><label>MC Adı</label><input type="text" name="mc_username" id="eu-mc" class="fi"></div>
            </div>
            <div class="fg" style="margin-bottom:16px"><label>E-posta</label><input type="email" name="email" id="eu-email" class="fi" required></div>
            <div class="fgrid c2">
                <div class="fg"><label>Kredi</label><input type="number" name="credits" id="eu-cred" class="fi" step="0.01"></div>
                <div class="fg"><label>Rol</label><select name="role" id="eu-role" class="fs"><?php foreach(['user','vip','mvp','mvpplus','moderator'] as $r): ?><option value="<?= $r ?>"><?= $role_labels[$r] ?></option><?php endforeach; ?></select></div>
            </div>
            <div style="margin-top:16px;padding-top:16px;border-top:1px solid var(--ix-border)">
                <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-size:14px;font-weight:700;color:var(--ix-danger)"><input type="checkbox" name="is_banned" id="eu-ban" style="width:18px;height:18px"> Kullanıcı Banlı Olsun mu?</label>
            </div>
        </div>
        <div class="emodal-foot">
            <button type="button" class="btn btn-danger" onclick="delUserBtn()" style="margin-right:auto"><i class="fas fa-trash"></i> Tamamen Sil</button>
            <button type="button" class="btn btn-ghost" onclick="closeEM('user-modal')">İptal</button>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Kaydet</button>
        </div>
        </form>
        <form id="u-del-form" method="POST" style="display:none"><input type="hidden" name="action" value="del_user"><input type="hidden" name="uid" id="eu-del-id"></form>
    </div>
</div>

<?php elseif ($tab === 'haberler'): ?>
<div class="card">
    <div class="card-head"><div class="card-head-l"><div class="card-ico"><i class="fas fa-newspaper"></i></div><div class="card-title">Haber / Duyuru Ekle</div></div></div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data"><input type="hidden" name="action" value="add_news">
            <div class="fgrid c2">
                <div class="fg"><label>Başlık</label><input type="text" name="title" class="fi" placeholder="Duyuru başlığı..." required></div>
                <div class="fg"><label>Kapak Resmi</label><input type="file" name="image" class="fi" accept="image/*"></div>
            </div>
            <div class="fg" style="margin-bottom:16px"><label>İçerik</label><textarea name="content" class="fta" placeholder="Haberin içeriği..." required></textarea></div>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:12px;padding-top:16px;border-top:1px solid var(--ix-border)">
                <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-size:14px;font-weight:700"><input type="checkbox" name="pinned" style="accent-color:var(--ix-primary);width:18px;height:18px"> Başa Sabitle</label>
                <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Yayınla</button>
            </div>
        </form>
    </div>
</div>
<div class="card">
    <div class="card-head"><div class="card-head-l"><div class="card-ico"><i class="fas fa-list"></i></div><div class="card-title">Yayınlanan Haberler</div></div></div>
    <div class="tbl-wrap" style="padding-top:8px"><table class="tbl">
        <thead><tr><th>Başlık</th><th>Yazar</th><th>Durum</th><th>Tarih</th><th>İşlem</th></tr></thead>
        <tbody>
        <?php $news=$db->query("SELECT n.*,u.username FROM news n LEFT JOIN users u ON n.author_id=u.id ORDER BY n.created_at DESC LIMIT 30")->fetchAll();
        foreach($news as $n): ?>
        <tr>
            <td style="font-weight:800;max-width:280px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:15px;"><?= sanitize($n['title']) ?></td>
            <td style="color:var(--ix-text-sec);font-weight:600;">@<?= sanitize($n['username']??'sistem') ?></td>
            <td><?= $n['is_pinned']?'<span class="bdg b-yellow"><i class="fas fa-thumbtack" style="font-size:10px"></i> Sabitli</span>':'<span class="bdg b-gray">Standart</span>' ?></td>
            <td style="font-size:12px;color:var(--ix-text-sec);font-weight:600;"><?= date('d.m.Y H:i',strtotime($n['created_at'])) ?></td>
            <td>
                <div class="td-act">
                    <button class="btn btn-warn btn-sm" onclick="editNews(<?= $n['id'] ?>,<?= htmlspecialchars(json_encode($n['title']),ENT_QUOTES) ?>,<?= htmlspecialchars(json_encode($n['content']),ENT_QUOTES) ?>,<?= $n['is_pinned'] ?>)"><i class="fas fa-pen"></i> Düzenle</button>
                    <form method="POST" style="display:inline"><input type="hidden" name="action" value="del_news"><input type="hidden" name="id" value="<?= $n['id'] ?>"><button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Haberi sil?')"><i class="fas fa-trash"></i></button></form>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
<div class="emodal-ov" id="news-modal">
    <div class="emodal-box">
        <div class="emodal-head">
            <div class="emodal-title"><div class="card-ico"><i class="fas fa-pen"></i></div> Haber Düzenle</div>
            <button class="emodal-close" onclick="closeEM('news-modal')"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" enctype="multipart/form-data"><input type="hidden" name="action" value="edit_news"><input type="hidden" name="id" id="en-id">
        <div class="emodal-body">
            <div class="fgrid c2">
                <div class="fg"><label>Başlık</label><input type="text" name="title" id="en-title" class="fi" required></div>
                <div class="fg"><label>Kapak Resmi Değiştir</label><input type="file" name="image" class="fi" accept="image/*"></div>
            </div>
            <div class="fg" style="margin-bottom:16px"><label>İçerik</label><textarea name="content" id="en-content" class="fta" style="min-height:140px" required></textarea></div>
            <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-size:14px;font-weight:700"><input type="checkbox" name="pinned" id="en-pinned" style="accent-color:var(--ix-primary);width:18px;height:18px"> Başa Sabitle</label>
        </div>
        <div class="emodal-foot"><button type="button" class="btn btn-ghost" onclick="closeEM('news-modal')">İptal</button><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Kaydet</button></div>
        </form>
    </div>
</div>

<?php elseif ($tab === 'sunucular'): ?>
<div class="card">
    <div class="card-head"><div class="card-head-l"><div class="card-ico"><i class="fas fa-server"></i></div><div class="card-title">Yeni Sunucu Ekle</div></div></div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data"><input type="hidden" name="action" value="add_server">
            <div class="fgrid c3">
                <div class="fg"><label>Sunucu Adı</label><input type="text" name="sname" class="fi" placeholder="Survival Titanium" required></div>
                <div class="fg"><label>Oyun Modu</label><select name="gmode" class="fs" required><option value="">Seçin...</option><?php foreach(['survival','skyblock','pvp','minigames','factions','creative','rpg','bedwars','skywars','other'] as $gm): ?><option value="<?= $gm ?>"><?= ucfirst($gm) ?></option><?php endforeach; ?></select></div>
                <div class="fg"><label>Resim Yükle</label><input type="file" name="image" class="fi" accept="image/*"></div>
            </div>
            <div class="fgrid c3">
                <div class="fg"><label>IP Adresi</label><input type="text" name="sip" class="fi" placeholder="play.sunucu.com" required></div>
                <div class="fg"><label>Port</label><input type="number" name="sport" class="fi" value="25565"></div>
                <div class="fg"><label>Maks. Oyuncu</label><input type="number" name="smax" class="fi" value="100"></div>
            </div>
            <div style="text-align:right;margin-top:12px;padding-top:16px;border-top:1px solid var(--ix-border)"><button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Sunucu Ekle</button></div>
        </form>
    </div>
</div>
<div class="card">
    <div class="card-head"><div class="card-head-l"><div class="card-ico"><i class="fas fa-list"></i></div><div class="card-title">Aktif Sunucular</div></div></div>
    <div class="tbl-wrap" style="padding-top:8px"><table class="tbl">
        <thead><tr><th>Ad</th><th>Mod</th><th>Bağlantı</th><th>Oyuncu</th><th>Durum</th><th>İşlem</th></tr></thead>
        <tbody>
        <?php $srvs=$db->query("SELECT * FROM servers ORDER BY sort_order,id DESC")->fetchAll();
        foreach($srvs as $s): ?>
        <tr>
            <td style="font-weight:800;font-size:15px;">
                <?php if(!empty($s['image'])): ?><img src="<?= sanitize($s['image']) ?>" style="width:30px;height:30px;object-fit:cover;border-radius:8px;vertical-align:middle;margin-right:8px;"><?php endif; ?>
                <?= sanitize($s['display_name']) ?>
            </td>
            <td><span class="bdg b-cyan"><?= strtoupper($s['game_mode']) ?></span></td>
            <td><code style="font-size:12px;font-weight:700;background:var(--glass-bg);padding:4px 10px;border-radius:8px;border:1px solid var(--ix-border)"><?= sanitize($s['ip_address']??'') ?>:<?= $s['port'] ?></code></td>
            <td style="font-weight:800"><?= $s['current_players'] ?> <span style="color:var(--ix-text-sec);font-weight:600">/ <?= $s['max_players'] ?></span></td>
            <td><?= $s['is_active']?'<span class="bdg b-green">Aktif</span>':'<span class="bdg b-gray">Pasif</span>' ?></td>
            <td>
                <div class="td-act">
                    <button class="btn btn-warn btn-sm" onclick="editServer(<?= $s['id'] ?>,<?= htmlspecialchars(json_encode($s),ENT_QUOTES) ?>)"><i class="fas fa-pen"></i> Düzenle</button>
                    <form method="POST" style="display:inline"><input type="hidden" name="action" value="del_server"><input type="hidden" name="id" value="<?= $s['id'] ?>"><button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Sil?')"><i class="fas fa-trash"></i></button></form>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
<div class="emodal-ov" id="server-modal">
    <div class="emodal-box">
        <div class="emodal-head">
            <div class="emodal-title"><div class="card-ico"><i class="fas fa-server"></i></div> Sunucu Düzenle</div>
            <button class="emodal-close" onclick="closeEM('server-modal')"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" enctype="multipart/form-data"><input type="hidden" name="action" value="edit_server"><input type="hidden" name="id" id="es-id">
        <div class="emodal-body">
            <div class="fgrid c3">
                <div class="fg"><label>Sunucu Adı</label><input type="text" name="sname" id="es-name" class="fi" required></div>
                <div class="fg"><label>Oyun Modu</label><select name="gmode" id="es-gmode" class="fs"><?php foreach(['survival','skyblock','pvp','minigames','factions','creative','rpg','bedwars','skywars','other'] as $gm): ?><option value="<?= $gm ?>"><?= ucfirst($gm) ?></option><?php endforeach; ?></select></div>
                <div class="fg"><label>Resim Güncelle</label><input type="file" name="image" class="fi" accept="image/*"></div>
            </div>
            <div class="fgrid c3">
                <div class="fg"><label>IP Adresi</label><input type="text" name="sip" id="es-ip" class="fi" required></div>
                <div class="fg"><label>Port</label><input type="number" name="sport" id="es-port" class="fi"></div>
                <div class="fg"><label>Maks. Oyuncu</label><input type="number" name="smax" id="es-max" class="fi"></div>
            </div>
            <div class="fg" style="margin-top:16px"><label>Durum</label><select name="sactive" id="es-active" class="fs"><option value="1">Aktif</option><option value="0">Pasif</option></select></div>
        </div>
        <div class="emodal-foot"><button type="button" class="btn btn-ghost" onclick="closeEM('server-modal')">İptal</button><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Kaydet</button></div>
        </form>
    </div>
</div>

<?php elseif ($tab === 'gamemodes'): ?>
<div class="card">
    <div class="card-head"><div class="card-head-l"><div class="card-ico"><i class="fas fa-gamepad"></i></div><div class="card-title">Oyun Modu Ekle</div></div></div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data"><input type="hidden" name="action" value="add_gm">
            <div class="fgrid c3">
                <div class="fg"><label>Mod Adı</label><input type="text" name="gname" class="fi" placeholder="Skyblock" required></div>
                <div class="fg"><label>İkon (Emoji)</label><input type="text" name="gicon" class="fi" value="🎮"></div>
                <div class="fg"><label>Resim Yükle</label><input type="file" name="image" class="fi" accept="image/*"></div>
            </div>
            <div class="fg" style="margin-bottom:16px"><label>Bağlı Sunucu</label><select name="gsid" class="fs"><option value="">Genel</option><?php $srvs=$db->query("SELECT id,display_name FROM servers WHERE is_active=1")->fetchAll(); foreach($srvs as $s): ?><option value="<?= $s['id'] ?>"><?= sanitize($s['display_name']) ?></option><?php endforeach; ?></select></div>
            <div class="fg" style="margin-bottom:16px"><label>Açıklama</label><textarea name="gdesc" class="fta" style="min-height:90px" placeholder="Kısa açıklama..."></textarea></div>
            <div style="text-align:right"><button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Ekle</button></div>
        </form>
    </div>
</div>
<div class="card">
    <div class="card-head"><div class="card-head-l"><div class="card-ico"><i class="fas fa-list"></i></div><div class="card-title">Oyun Modları</div></div></div>
    <div class="tbl-wrap" style="padding-top:8px"><table class="tbl">
        <thead><tr><th>Mod</th><th>Sunucu</th><th>Oyuncu</th><th>Durum</th><th>İşlem</th></tr></thead>
        <tbody>
        <?php $gms=$db->query("SELECT gm.*,s.display_name sn FROM game_modes gm LEFT JOIN servers s ON gm.server_id=s.id ORDER BY gm.sort_order,gm.id DESC")->fetchAll();
        foreach($gms as $gm): ?>
        <tr>
            <td style="font-weight:800;font-size:15px;">
                <?php if(!empty($gm['image'])): ?><img src="<?= sanitize($gm['image']) ?>" style="width:30px;height:30px;object-fit:cover;border-radius:8px;vertical-align:middle;margin-right:8px;"><?php endif; ?>
                <span style="margin-right:8px;font-size:18px"><?= sanitize($gm['icon']??'') ?></span><?= sanitize($gm['name']) ?>
            </td>
            <td style="color:var(--ix-text-sec);font-weight:600;"><?= sanitize($gm['sn']??'Genel') ?></td>
            <td style="font-weight:800"><?= (int)$gm['current_players'] ?></td>
            <td><?= $gm['is_active']?'<span class="bdg b-green">Aktif</span>':'<span class="bdg b-gray">Pasif</span>' ?></td>
            <td>
                <div class="td-act">
                    <button class="btn btn-warn btn-sm" onclick="editGM(<?= $gm['id'] ?>,<?= htmlspecialchars(json_encode($gm),ENT_QUOTES) ?>)"><i class="fas fa-pen"></i> Düzenle</button>
                    <form method="POST" style="display:inline"><input type="hidden" name="action" value="del_gm"><input type="hidden" name="id" value="<?= $gm['id'] ?>"><button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Sil?')"><i class="fas fa-trash"></i></button></form>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
<div class="emodal-ov" id="gm-modal">
    <div class="emodal-box">
        <div class="emodal-head">
            <div class="emodal-title"><div class="card-ico"><i class="fas fa-gamepad"></i></div> Oyun Modu Düzenle</div>
            <button class="emodal-close" onclick="closeEM('gm-modal')"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" enctype="multipart/form-data"><input type="hidden" name="action" value="edit_gm"><input type="hidden" name="id" id="egm-id">
        <div class="emodal-body">
            <div class="fgrid c3">
                <div class="fg"><label>Mod Adı</label><input type="text" name="gname" id="egm-name" class="fi" required></div>
                <div class="fg"><label>İkon</label><input type="text" name="gicon" id="egm-icon" class="fi"></div>
                <div class="fg"><label>Resim Güncelle</label><input type="file" name="image" class="fi" accept="image/*"></div>
            </div>
            <div class="fg" style="margin-bottom:16px"><label>Bağlı Sunucu</label><select name="gsid" id="egm-sid" class="fs"><option value="">Genel</option><?php foreach($srvs as $s): ?><option value="<?= $s['id'] ?>"><?= sanitize($s['display_name']) ?></option><?php endforeach; ?></select></div>
            <div class="fg" style="margin-bottom:16px"><label>Açıklama</label><textarea name="gdesc" id="egm-desc" class="fta" style="min-height:90px"></textarea></div>
            <div class="fg"><label>Durum</label><select name="gactive" id="egm-active" class="fs"><option value="1">Aktif</option><option value="0">Pasif</option></select></div>
        </div>
        <div class="emodal-foot"><button type="button" class="btn btn-ghost" onclick="closeEM('gm-modal')">İptal</button><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Kaydet</button></div>
        </form>
    </div>
</div>

<?php elseif ($tab === 'magaza'): ?>
<div class="card">
    <div class="card-head"><div class="card-head-l"><div class="card-ico"><i class="fas fa-folder-plus"></i></div><div class="card-title">Kategori Ekle</div></div></div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data"><input type="hidden" name="action" value="add_category">
            <div class="fgrid c2">
                <div class="fg"><label>Kategori Adı *</label><input type="text" name="cname" class="fi" required></div>
                <div class="fg"><label>Kategori Resmi</label><input type="file" name="image" class="fi" accept="image/*"></div>
            </div>
            <div style="text-align:right"><button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Ekle</button></div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-head"><div class="card-head-l"><div class="card-ico"><i class="fas fa-store"></i></div><div class="card-title">Ürün Ekle</div></div></div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data"><input type="hidden" name="action" value="add_product">
            <div class="fgrid c3">
                <div class="fg"><label>Sunucu</label><select name="pserver" class="fs"><option value="0">Tüm Sunucular</option><?php $srvs=$db->query("SELECT id,display_name FROM servers WHERE is_active=1")->fetchAll(); foreach($srvs as $s): ?><option value="<?= $s['id'] ?>"><?= sanitize($s['display_name']) ?></option><?php endforeach; ?></select></div>
                <div class="fg"><label>Kategori *</label><select name="pcategory" class="fs" required><option value="">Seçin...</option><?php $pcats=$db->query("SELECT id,name FROM product_categories WHERE is_active=1 ORDER BY sort_order")->fetchAll(); foreach($pcats as $c): ?><option value="<?= $c['id'] ?>"><?= sanitize($c['name']) ?></option><?php endforeach; ?></select></div>
                <div class="fg"><label>Ürün Resmi</label><input type="file" name="image" class="fi" accept="image/*"></div>
            </div>
            <div class="fgrid c2">
                <div class="fg"><label>Ürün Adı *</label><input type="text" name="pname" class="fi" placeholder="Örn: Elmas Kılıç" required></div>
                <div class="fg"><label>Fiyat (₺) *</label><input type="number" name="pprice" class="fi" placeholder="99.99" step="0.01" min="0" required></div>
            </div>
            <div class="fg" style="margin-bottom:16px"><label>Oyun İçi Teslimat Komutu</label><input type="text" name="pcommand" class="fi" placeholder="Örn: give {player} diamond 64"></div>
            <div class="fg" style="margin-bottom:16px"><label>Açıklama</label><textarea name="pdesc" class="fta" style="min-height:90px" placeholder="Ürün detayları..."></textarea></div>
            <div style="text-align:right"><button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Mağazaya Ekle</button></div>
        </form>
    </div>
</div>
<div class="card">
    <div class="card-head"><div class="card-head-l"><div class="card-ico"><i class="fas fa-list"></i></div><div class="card-title">Mevcut Ürünler</div></div></div>
    <div class="tbl-wrap" style="padding-top:8px"><table class="tbl">
        <thead><tr><th>Ürün</th><th>Sunucu</th><th>Kategori</th><th>Fiyat</th><th>Durum</th><th>İşlem</th></tr></thead>
        <tbody>
        <?php $prods=$db->query("SELECT p.*,s.display_name s_name,c.name c_name FROM products p LEFT JOIN servers s ON p.server_id=s.id LEFT JOIN product_categories c ON p.category_id=c.id ORDER BY p.created_at DESC")->fetchAll();
        foreach($prods as $p): ?>
        <tr>
            <td style="font-weight:800;font-size:15px;">
                <?php if(!empty($p['image'])): ?><img src="<?= sanitize($p['image']) ?>" style="width:30px;height:30px;object-fit:cover;border-radius:8px;vertical-align:middle;margin-right:8px;"><?php endif; ?>
                <?= sanitize($p['name']) ?>
            </td>
            <td><?= $p['s_name']?'<span class="bdg b-blue">'.sanitize($p['s_name']).'</span>':'<span class="bdg b-gray">Tüm</span>' ?></td>
            <td style="color:var(--ix-text-sec);font-weight:600;"><?= sanitize($p['c_name']??'-') ?></td>
            <td style="font-weight:900;color:var(--ix-success);font-size:15px;"><?= number_format($p['price'],2) ?> ₺</td>
            <td><?= $p['is_active']?'<span class="bdg b-green">Satışta</span>':'<span class="bdg b-gray">Pasif</span>' ?></td>
            <td>
                <div class="td-act">
                    <button class="btn btn-warn btn-sm" onclick="editProd(<?= $p['id'] ?>,<?= htmlspecialchars(json_encode($p),ENT_QUOTES) ?>)"><i class="fas fa-pen"></i> Düzenle</button>
                    <form method="POST" style="display:inline"><input type="hidden" name="action" value="del_product"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Sil?')"><i class="fas fa-trash"></i></button></form>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
<div class="emodal-ov" id="prod-modal">
    <div class="emodal-box">
        <div class="emodal-head">
            <div class="emodal-title"><div class="card-ico"><i class="fas fa-store"></i></div> Ürün Düzenle</div>
            <button class="emodal-close" onclick="closeEM('prod-modal')"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" enctype="multipart/form-data"><input type="hidden" name="action" value="edit_product"><input type="hidden" name="id" id="ep-id">
        <div class="emodal-body">
            <div class="fgrid c3">
                <div class="fg"><label>Sunucu</label><select name="pserver" id="ep-server" class="fs"><option value="0">Tüm Sunucular</option><?php foreach($srvs as $s): ?><option value="<?= $s['id'] ?>"><?= sanitize($s['display_name']) ?></option><?php endforeach; ?></select></div>
                <div class="fg"><label>Kategori</label><select name="pcategory" id="ep-cat" class="fs"><option value="">Seçin...</option><?php foreach($pcats as $c): ?><option value="<?= $c['id'] ?>"><?= sanitize($c['name']) ?></option><?php endforeach; ?></select></div>
                <div class="fg"><label>Resim Değiştir</label><input type="file" name="image" class="fi" accept="image/*"></div>
            </div>
            <div class="fgrid c2">
                <div class="fg"><label>Ürün Adı</label><input type="text" name="pname" id="ep-name" class="fi" required></div>
                <div class="fg"><label>Fiyat (₺)</label><input type="number" name="pprice" id="ep-price" class="fi" step="0.01" required></div>
            </div>
            <div class="fg" style="margin-bottom:16px"><label>Oyun İçi Komut</label><input type="text" name="pcommand" id="ep-command" class="fi"></div>
            <div class="fg" style="margin-bottom:16px"><label>Açıklama</label><textarea name="pdesc" id="ep-desc" class="fta" style="min-height:90px"></textarea></div>
            <div class="fg"><label>Durum</label><select name="pactive" id="ep-active" class="fs"><option value="1">Satışta</option><option value="0">Pasif</option></select></div>
        </div>
        <div class="emodal-foot"><button type="button" class="btn btn-ghost" onclick="closeEM('prod-modal')">İptal</button><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Kaydet</button></div>
        </form>
    </div>
</div>

<?php elseif ($tab === 'vip'): ?>
<div class="card">
    <div class="card-head"><div class="card-head-l"><div class="card-ico" style="color:var(--ix-warning)"><i class="fas fa-crown"></i></div><div class="card-title">VIP Paketi Ekle</div></div></div>
    <div class="card-body">
        <form method="POST"><input type="hidden" name="action" value="add_vip">
            <div class="fgrid c2">
                <div class="fg"><label>Paket Adı</label><input type="text" name="vname" class="fi" placeholder="MVP+ Paket" required></div>
                <div class="fg"><label>Fiyat (₺)</label><input type="number" name="vprice" class="fi" placeholder="150.00" step="0.01" required></div>
            </div>
            <div class="fgrid c2">
                <div class="fg" style="margin-bottom:16px"><label>Süre (Gün)</label><input type="number" name="vdays" class="fi" value="30"></div>
            </div>
            <div class="fg" style="margin-bottom:16px"><label>Avantajlar (satır satır)</label><textarea name="vperks" class="fta" placeholder="- Uçma&#10;- /fly&#10;- 2x Drop"></textarea></div>
            <div style="text-align:right"><button type="submit" class="btn btn-warn"><i class="fas fa-crown"></i> VIP Ekle</button></div>
        </form>
    </div>
</div>
<div class="card">
    <div class="card-head"><div class="card-head-l"><div class="card-ico"><i class="fas fa-list"></i></div><div class="card-title">VIP Paketleri</div></div></div>
    <div class="tbl-wrap" style="padding-top:8px"><table class="tbl">
        <thead><tr><th>Paket</th><th>Fiyat</th><th>Süre</th><th>Avantajlar</th><th>İşlem</th></tr></thead>
        <tbody>
        <?php $vips=$db->query("SELECT * FROM vip_packages ORDER BY price ASC")->fetchAll();
        foreach($vips as $v): ?>
        <tr>
            <td style="font-weight:900;color:var(--ix-warning);font-size:15px;"><?= sanitize($v['name']) ?></td>
            <td style="font-weight:800;font-size:15px;"><?= number_format($v['price'],2) ?> ₺</td>
            <td><span class="bdg b-gray"><?= $v['duration_days'] ?> Gün</span></td>
            <td style="font-size:12px;color:var(--ix-text-sec);font-weight:500;max-width:240px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= sanitize($v['perks']??'') ?></td>
            <td>
                <div class="td-act">
                    <button class="btn btn-warn btn-sm" onclick="editVip(<?= $v['id'] ?>,<?= htmlspecialchars(json_encode($v),ENT_QUOTES) ?>)"><i class="fas fa-pen"></i> Düzenle</button>
                    <form method="POST" style="display:inline"><input type="hidden" name="action" value="del_vip"><input type="hidden" name="id" value="<?= $v['id'] ?>"><button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Sil?')"><i class="fas fa-trash"></i></button></form>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
<div class="emodal-ov" id="vip-modal">
    <div class="emodal-box">
        <div class="emodal-head">
            <div class="emodal-title"><div class="card-ico" style="color:var(--ix-warning)"><i class="fas fa-crown"></i></div> VIP Paketi Düzenle</div>
            <button class="emodal-close" onclick="closeEM('vip-modal')"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST"><input type="hidden" name="action" value="edit_vip"><input type="hidden" name="id" id="ev-id">
        <div class="emodal-body">
            <div class="fgrid c2">
                <div class="fg"><label>Paket Adı</label><input type="text" name="vname" id="ev-name" class="fi" required></div>
                <div class="fg"><label>Fiyat (₺)</label><input type="number" name="vprice" id="ev-price" class="fi" step="0.01" required></div>
            </div>
            <div class="fgrid c2">
                <div class="fg"><label>Süre (Gün)</label><input type="number" name="vdays" id="ev-days" class="fi"></div>
                <div class="fg"><label>Durum</label><select name="vactive" id="ev-active" class="fs"><option value="1">Aktif</option><option value="0">Pasif</option></select></div>
            </div>
            <div class="fg" style="margin-top:16px"><label>Avantajlar</label><textarea name="vperks" id="ev-perks" class="fta" style="min-height:120px"></textarea></div>
        </div>
        <div class="emodal-foot"><button type="button" class="btn btn-ghost" onclick="closeEM('vip-modal')">İptal</button><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Kaydet</button></div>
        </form>
    </div>
</div>

<?php elseif ($tab === 'kredi'): ?>
<div class="card">
    <div class="card-head"><div class="card-head-l"><div class="card-ico" style="color:var(--ix-success)"><i class="fas fa-coins"></i></div><div class="card-title">Kredi Paketi Ekle</div></div></div>
    <div class="card-body">
        <form method="POST"><input type="hidden" name="action" value="add_credit">
            <div class="fgrid c2">
                <div class="fg"><label>Paket Adı</label><input type="text" name="cname" class="fi" placeholder="1000 Kredi Paketi" required></div>
                <div class="fg"><label>Kredi Miktarı</label><input type="number" name="camount" class="fi" placeholder="1000" required></div>
            </div>
            <div class="fgrid c2">
                <div class="fg"><label>Fiyat (₺)</label><input type="number" name="cprice" class="fi" placeholder="50.00" step="0.01" required></div>
                <div class="fg"><label>Ekstra Bonus Kredi</label><input type="number" name="cbonus" class="fi" placeholder="150" value="0"></div>
            </div>
            <div style="text-align:right;margin-top:12px;padding-top:16px;border-top:1px solid var(--ix-border)"><button type="submit" class="btn btn-success"><i class="fas fa-plus"></i> Paket Ekle</button></div>
        </form>
    </div>
</div>
<div class="card">
    <div class="card-head"><div class="card-head-l"><div class="card-ico"><i class="fas fa-list"></i></div><div class="card-title">Satıştaki Kredi Paketleri</div></div></div>
    <div class="tbl-wrap" style="padding-top:8px"><table class="tbl">
        <thead><tr><th>Paket</th><th>Kredi</th><th>Bonus</th><th>Fiyat</th><th>İşlem</th></tr></thead>
        <tbody>
        <?php try { $creds=$db->query("SELECT * FROM credit_packages ORDER BY price ASC, id ASC")->fetchAll(); } catch(Exception $e){ $creds=[]; }
        foreach($creds as $c): ?>
        <tr>
            <td style="font-weight:800;font-size:15px;"><?= sanitize($c['name']) ?></td>
            <td style="font-weight:900;font-size:16px;color:var(--ix-success);"><i class="fas fa-coins" style="margin-right:6px"></i><?= number_format((int)($c['credits'] ?? $c['amount'] ?? 0)) ?></td>
            <td><?= ((int)($c['bonus_credits'] ?? $c['bonus'] ?? 0))>0?'<span class="bdg b-green" style="font-size:12px">+ '.(int)($c['bonus_credits']??$c['bonus']??0).'</span>':'<span style="color:var(--ix-text-dim)">—</span>' ?></td>
            <td style="font-weight:800;color:var(--ix-text);font-size:15px;"><?= number_format($c['price'],2) ?> ₺</td>
            <td>
                <div class="td-act">
                    <button class="btn btn-warn btn-sm" onclick="editCredit(<?= $c['id'] ?>,<?= htmlspecialchars(json_encode($c),ENT_QUOTES) ?>)"><i class="fas fa-pen"></i> Düzenle</button>
                    <form method="POST" style="display:inline"><input type="hidden" name="action" value="del_credit"><input type="hidden" name="id" value="<?= $c['id'] ?>"><button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Sil?')"><i class="fas fa-trash"></i></button></form>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
<div class="emodal-ov" id="cred-modal">
    <div class="emodal-box">
        <div class="emodal-head">
            <div class="emodal-title"><div class="card-ico" style="color:var(--ix-success)"><i class="fas fa-coins"></i></div> Kredi Paketi Düzenle</div>
            <button class="emodal-close" onclick="closeEM('cred-modal')"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST"><input type="hidden" name="action" value="edit_credit"><input type="hidden" name="id" id="ec-id">
        <div class="emodal-body">
            <div class="fgrid c2">
                <div class="fg"><label>Paket Adı</label><input type="text" name="cname" id="ec-name" class="fi" required></div>
                <div class="fg"><label>Kredi Miktarı</label><input type="number" name="camount" id="ec-amount" class="fi" required></div>
            </div>
            <div class="fgrid c2">
                <div class="fg"><label>Fiyat (₺)</label><input type="number" name="cprice" id="ec-price" class="fi" step="0.01" required></div>
                <div class="fg"><label>Bonus Kredi</label><input type="number" name="cbonus" id="ec-bonus" class="fi" value="0"></div>
            </div>
        </div>
        <div class="emodal-foot"><button type="button" class="btn btn-ghost" onclick="closeEM('cred-modal')">İptal</button><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Kaydet</button></div>
        </form>
    </div>
</div>

<?php endif; ?>
</main>
</div>

<script>
function gotoTab(t){ window.location.href='admin.php?tab='+t; }

function openEM(id){ document.getElementById(id).classList.add('open'); document.body.style.overflow='hidden'; }
function closeEM(id){ document.getElementById(id).classList.remove('open'); document.body.style.overflow=''; }
document.querySelectorAll('.emodal-ov').forEach(function(el){
    el.addEventListener('click',function(e){ if(e.target===el) closeEM(el.id); });
});

function editUser(u){
    document.getElementById('eu-id').value=u.id;
    document.getElementById('eu-del-id').value=u.id;
    document.getElementById('eu-name').value=u.username;
    document.getElementById('eu-mc').value=u.mc_username||'';
    document.getElementById('eu-email').value=u.email;
    document.getElementById('eu-cred').value=u.credits||0;
    document.getElementById('eu-ban').checked=u.is_banned==1;
    var r=document.getElementById('eu-role');
    for(var i=0;i<r.options.length;i++){ if(r.options[i].value==u.role){ r.selectedIndex=i; break; } }
    openEM('user-modal');
}
function delUserBtn(){
    if(confirm('Kullanıcıyı tamamen silmek istediğine emin misin?')){
        document.getElementById('u-del-form').submit();
    }
}

function editNews(id,title,content,pinned){
    document.getElementById('en-id').value=id;
    document.getElementById('en-title').value=title;
    document.getElementById('en-content').value=content;
    document.getElementById('en-pinned').checked=pinned==1;
    openEM('news-modal');
}
function editServer(id,s){
    document.getElementById('es-id').value=id;
    document.getElementById('es-name').value=s.display_name||s.name||'';
    document.getElementById('es-ip').value=s.ip_address||'';
    document.getElementById('es-port').value=s.port||25565;
    document.getElementById('es-max').value=s.max_players||100;
    document.getElementById('es-active').value=s.is_active;
    var gm=document.getElementById('es-gmode');
    for(var i=0;i<gm.options.length;i++){ if(gm.options[i].value==s.game_mode){ gm.selectedIndex=i; break; } }
    openEM('server-modal');
}
function editGM(id,g){
    document.getElementById('egm-id').value=id;
    document.getElementById('egm-name').value=g.name||'';
    document.getElementById('egm-icon').value=g.icon||'🎮';
    document.getElementById('egm-desc').value=g.description||'';
    document.getElementById('egm-active').value=g.is_active;
    var sid=document.getElementById('egm-sid');
    for(var i=0;i<sid.options.length;i++){ if(sid.options[i].value==g.server_id){ sid.selectedIndex=i; break; } }
    openEM('gm-modal');
}
function editProd(id,p){
    document.getElementById('ep-id').value=id;
    document.getElementById('ep-name').value=p.name||'';
    document.getElementById('ep-price').value=p.price||'';
    document.getElementById('ep-command').value=p.command||'';
    document.getElementById('ep-desc').value=p.description||'';
    document.getElementById('ep-active').value=p.is_active;
    var srv=document.getElementById('ep-server');
    for(var i=0;i<srv.options.length;i++){ if(srv.options[i].value==p.server_id){ srv.selectedIndex=i; break; } }
    var cat=document.getElementById('ep-cat');
    for(var i=0;i<cat.options.length;i++){ if(cat.options[i].value==p.category_id){ cat.selectedIndex=i; break; } }
    openEM('prod-modal');
}
function editVip(id,v){
    document.getElementById('ev-id').value=id;
    document.getElementById('ev-name').value=v.name||'';
    document.getElementById('ev-price').value=v.price||'';
    document.getElementById('ev-days').value=v.duration_days||30;
    document.getElementById('ev-perks').value=v.perks||'';
    document.getElementById('ev-active').value=v.is_active;
    openEM('vip-modal');
}
function editCredit(id,c){
    document.getElementById('ec-id').value=id;
    document.getElementById('ec-name').value=c.name||'';
    document.getElementById('ec-amount').value=c.credits||c.amount||0;
    document.getElementById('ec-price').value=c.price||'';
    document.getElementById('ec-bonus').value=c.bonus_credits||c.bonus||0;
    openEM('cred-modal');
}

(function(){
    var html=document.documentElement;
    var saved=localStorage.getItem('adm_theme')||'dark';
    html.setAttribute('data-theme',saved);
    var btn=document.getElementById('theme-toggle');
    var ico=document.getElementById('theme-icon');
    function setIcon(t){ if(ico) ico.className=t==='dark'?'fas fa-sun':'fas fa-moon'; }
    setIcon(saved);
    if(btn) btn.addEventListener('click',function(){
        var n=html.getAttribute('data-theme')==='dark'?'light':'dark';
        html.setAttribute('data-theme',n); localStorage.setItem('adm_theme',n); setIcon(n);
    });
})();

(function(){
    var ham=document.getElementById('mob-toggle');
    var sb=document.getElementById('sidebar');
    var ov=document.createElement('div');
    ov.style.cssText='display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);backdrop-filter:blur(6px);z-index:399;';
    document.body.appendChild(ov);
    if(ham && sb){
        ham.addEventListener('click',function(){ sb.classList.toggle('open'); ov.style.display=sb.classList.contains('open')?'block':'none'; });
        ov.addEventListener('click',function(){ sb.classList.remove('open'); ov.style.display='none'; });
    }
})();
</script>
</body></html>