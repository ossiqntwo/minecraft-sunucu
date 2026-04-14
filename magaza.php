<?php
require_once 'config.php';

try {
    $col_check = $db->query("SHOW COLUMNS FROM products LIKE 'command'");
    if($col_check->rowCount() == 0) {
        $db->exec("ALTER TABLE products ADD COLUMN command VARCHAR(255) NULL AFTER description");
    }

    $img_check1 = $db->query("SHOW COLUMNS FROM products LIKE 'image'");
    if($img_check1->rowCount() == 0) {
        $db->exec("ALTER TABLE products ADD COLUMN image VARCHAR(255) NULL");
    }

    $img_check2 = $db->query("SHOW COLUMNS FROM product_categories LIKE 'image'");
    if($img_check2->rowCount() == 0) {
        $db->exec("ALTER TABLE product_categories ADD COLUMN image VARCHAR(255) NULL");
    }

    $img_check3 = $db->query("SHOW COLUMNS FROM game_modes LIKE 'image'");
    if($img_check3->rowCount() == 0) {
        $db->exec("ALTER TABLE game_modes ADD COLUMN image VARCHAR(255) NULL");
    }
    
    $test_check = $db->query("SELECT id FROM products WHERE name = '0 TL Test Ürünü'")->fetch();
    if (!$test_check) {
        $cat_check = $db->query("SELECT id FROM product_categories LIMIT 1")->fetch();
        $cat_id = $cat_check ? $cat_check['id'] : 1;
        if (!$cat_check) {
            $db->exec("INSERT INTO product_categories (id, name, slug, is_active) VALUES (1, 'Test', 'test', 1) ON DUPLICATE KEY UPDATE id=id");
        }
        $db->exec("INSERT INTO products (name, description, price, category_id, command, is_active) VALUES ('0 TL Test Ürünü', 'Envanter sistemini test etmek için ücretsiz eşya.', 0, $cat_id, 'give {player} diamond 1', 1)");
    }
} catch(Exception $e) {}

if (isset($_POST['action']) && $_POST['action'] === 'buy_item' && isset($_SESSION['user_id'])) {
    @ob_clean();
    header('Content-Type: application/json');
    $product_id = (int)$_POST['product_id'];
    $user = currentUser($db);

    if (!$user) {
        echo json_encode(['status' => 'error', 'message' => 'Oturum bulunamadı.']);
        exit;
    }

    $mc_name = getMcUsername($user);

    $prod_stmt = $db->prepare("SELECT * FROM products WHERE id = ? AND is_active = 1");
    $prod_stmt->execute([$product_id]);
    $product = $prod_stmt->fetch();

    if (!$product) {
        echo json_encode(['status' => 'error', 'message' => 'Ürün bulunamadı veya satıştan kaldırılmış.']);
        exit;
    }

    $price = $product['discount_price'] ? $product['discount_price'] : $product['price'];
    $user_balance = isset($user['credits']) ? (float)$user['credits'] : 0;

    if ($user_balance < $price) {
        echo json_encode(['status' => 'error', 'message' => 'Yetersiz kredi. Lütfen hesabınıza kredi yükleyin.']);
        exit;
    }

    try {
        $db->beginTransaction();
        
        $db->prepare("UPDATE users SET credits = credits - ? WHERE id = ? AND credits >= ?")->execute([$price, $user['id'], $price]);
        if ($db->rowCount() === 0 && $price > 0) {
            $db->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Yetersiz kredi.']);
            exit;
        }
        
        $db->prepare("INSERT INTO orders (user_id, product_id, price, status, created_at) VALUES (?, ?, ?, 'completed', NOW())")->execute([$user['id'], $product_id, $price]);
        
        if ($price > 0) {
            $db->prepare("INSERT INTO credit_transactions (user_id, amount, type, description, balance_before, balance_after, created_at) VALUES (?, ?, 'deduct', ?, ?, ?, NOW())")->execute([
                $user['id'], -$price, 'Mağaza: ' . $product['name'], $user_balance, $user_balance - $price
            ]);
        }
        
        $db->commit();
        echo json_encode(['status' => 'success', 'message' => 'Satın alım başarılı! Ürün <b>Envanterine</b> eklendi. İstediğin zaman kullanabilirsin.']);
        exit;
    } catch (Exception $e) {
        $db->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'İşlem sırasında bir hata oluştu. Lütfen tekrar deneyin.']);
        exit;
    }
}

$page_title = 'Mağaza';
include 'header.php';

$cat_filter  = isset($_GET['cat'])  ? sanitize($_GET['cat'])  : '';
$game_filter = isset($_GET['game']) ? sanitize($_GET['game']) : '';
$sort        = isset($_GET['sort']) ? sanitize($_GET['sort']) : 'sort_order';

$cats_stmt  = $db->query("SELECT pc.*, COUNT(p.id) as product_count FROM product_categories pc LEFT JOIN products p ON p.category_id = pc.id AND p.is_active = 1 WHERE pc.is_active = 1 GROUP BY pc.id ORDER BY pc.sort_order ASC");
$categories = $cats_stmt->fetchAll();

$game_modes_stmt = $db->query("SELECT * FROM game_modes WHERE is_active = 1 ORDER BY sort_order ASC, id DESC");
$game_modes      = $game_modes_stmt->fetchAll();

$sql = "SELECT p.*, pc.name as category_name, pc.slug as category_slug, pc.icon as cat_icon, s.display_name as server_name, s.game_mode, COALESCE(p.discount_price, p.price) as final_price FROM products p LEFT JOIN product_categories pc ON pc.id = p.category_id LEFT JOIN servers s ON s.id = p.server_id WHERE p.is_active = 1";

if ($cat_filter) {
    $sql .= " AND pc.slug = :cat";
}

switch ($sort) {
    case 'price_asc':  $sql .= " ORDER BY final_price ASC"; break;
    case 'price_desc': $sql .= " ORDER BY final_price DESC"; break;
    case 'popular':    $sql .= " ORDER BY p.total_sold DESC"; break;
    case 'newest':     $sql .= " ORDER BY p.created_at DESC"; break;
    default:           $sql .= " ORDER BY p.sort_order ASC"; break;
}

$stmt = $db->prepare($sql);
if ($cat_filter) {
    $stmt->bindParam(':cat', $cat_filter);
}
$stmt->execute();
$products = $stmt->fetchAll();

$view = 'main';
if ($cat_filter)    $view = 'products';
elseif ($game_filter) $view = 'subcats';

$current_user = null;
$mc_delivery  = '';
$user_credits = 0;
$is_logged_in = 'false';

if (isset($_SESSION['user_id'])) {
    $current_user = currentUser($db);
    $mc_delivery  = getMcUsername($current_user);
    $user_credits = (float)($current_user['credits'] ?? 0);
    $is_logged_in = 'true';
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
    
    --glass-bg: rgba(255, 255, 255, 0.02);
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
    
    --glass-bg: rgba(0, 0, 0, 0.02);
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
@keyframes ixPulse { 0% { transform: scale(1); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.4); } 70% { transform: scale(1); box-shadow: 0 0 0 10px rgba(16, 185, 129, 0); } 100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); } }
@keyframes textShine{0%{background-position:0% center}100%{background-position:200% center}}

.page-spacer { height: 100px; width: 100%; }

.ix-breadcrumb {
    display: flex; align-items: center; gap: 10px; background: var(--ix-card);
    padding: 12px 24px; border-radius: 16px; font-size: 12px; font-weight: 700;
    color: var(--ix-text-sec); text-transform: uppercase; margin-bottom: 40px;
    border: 1px solid var(--ix-border); backdrop-filter: blur(20px);
}
.ix-breadcrumb a { color: var(--ix-text-sec); text-decoration: none; transition: 0.3s; }
.ix-breadcrumb a:hover, .ix-breadcrumb .active { color: var(--ix-text); }

.ix-hero {
    position: relative; padding: 60px 50px; margin-bottom: 50px;
    background: var(--ix-card); border: 1px solid var(--ix-border);
    border-radius: 40px; box-shadow: 0 20px 50px var(--shadow-color), inset 0 1px 0 rgba(255,255,255,0.05);
    backdrop-filter: blur(30px); display: flex; align-items: center; justify-content: space-between; gap: 40px;
    overflow: hidden; animation: ixFadeUp 0.8s ease-out;
}

.ix-hero::before {
    content: ''; position: absolute; top: -100px; left: -100px; width: 500px; height: 500px;
    background: radial-gradient(circle, var(--ix-accent-glow), transparent 70%);
    z-index: -1; pointer-events: none; filter: blur(40px);
}

.ix-hero-left { max-width: 500px; position: relative; z-index: 10; }

.ix-hero-tag {
    display: inline-flex; align-items: center; gap: 8px; padding: 6px 16px;
    background: rgba(236, 72, 153, 0.1); border: 1px solid rgba(236, 72, 153, 0.2);
    border-radius: 100px; color: var(--ix-pink); font-size: 12px; font-weight: 800;
    margin-bottom: 20px; text-transform: uppercase; letter-spacing: 1px;
}

.ix-hero h1 { font-size: clamp(36px, 5vw, 46px); font-weight: 800; line-height: 1.1; margin-bottom: 16px; color: var(--ix-text); }
.ix-text-grad {
    background: linear-gradient(135deg, var(--ix-primary), var(--ix-accent), var(--ix-pink), var(--ix-primary));
    background-size: 300% auto; -webkit-background-clip: text; -webkit-text-fill-color: transparent;
    animation: textShine 6s linear infinite;
}

.ix-hero p { font-size: 15px; color: var(--ix-text-sec); line-height: 1.7; font-weight: 500; margin-bottom: 30px; }

.ix-user-info-box {
    display: flex; flex-direction: column; gap: 12px;
}

.ix-badge-pill {
    display: inline-flex; align-items: center; gap: 10px; padding: 10px 20px;
    border-radius: 16px; font-size: 13px; font-weight: 700;
}
.ix-badge-pill.credit { background: var(--ix-glass-bg); border: 1px solid var(--ix-border); color: var(--ix-text); }
.ix-badge-pill.delivery { background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); color: var(--ix-success); }
.ix-badge-pill i { font-size: 16px; }

.ix-hero-img { position: relative; z-index: 10; width: 360px; max-width: 100%; display: flex; justify-content: center; }
.ix-hero-img img { max-width: 100%; max-height: 300px; object-fit: contain; filter: drop-shadow(0 20px 40px rgba(0,0,0,0.4)); }

.ix-section-title { font-size: 26px; font-weight: 800; color: var(--ix-text); margin-bottom: 24px; font-family: 'Syne', sans-serif; }

.ix-bento-grid {
    display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 24px; margin-bottom: 60px;
}

.ix-cat-card {
    background: var(--ix-card); backdrop-filter: blur(20px); border: 1px solid var(--ix-border);
    border-radius: 32px; overflow: hidden; display: flex; flex-direction: column;
    transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1); text-decoration: none; position: relative;
}
.ix-cat-card::before { content: ''; position: absolute; inset: 0; background: var(--glass-shine); opacity: 0.5; pointer-events: none; }
.ix-cat-card:hover { transform: translateY(-6px); border-color: var(--ix-border-hover); box-shadow: 0 20px 40px var(--shadow-color); background: var(--ix-card-hover); }

.ix-cat-img { height: 180px; background: var(--ix-card-solid); display: flex; align-items: center; justify-content: center; overflow: hidden; }
.ix-cat-img img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s ease; opacity: 0.8; }
.ix-cat-card:hover .ix-cat-img img { transform: scale(1.05); opacity: 1; }

.ix-cat-foot { padding: 20px 26px; display: flex; align-items: center; justify-content: space-between; position: relative; z-index: 1; }
.ix-cat-name { font-size: 16px; font-weight: 800; color: var(--ix-text); text-transform: uppercase; font-family: 'Syne', sans-serif; }
.ix-cat-icon { width: 36px; height: 36px; background: var(--glass-bg); border: 1px solid var(--ix-border); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--ix-text-sec); font-size: 14px; transition: 0.3s; }
.ix-cat-card:hover .ix-cat-icon { background: var(--ix-accent); color: #fff; border-color: var(--ix-accent); }

.ix-store-layout { display: grid; grid-template-columns: 300px 1fr; gap: 30px; align-items: start; }

.ix-sidebar { background: var(--ix-card); backdrop-filter: blur(20px); border: 1px solid var(--ix-border); border-radius: 28px; padding: 28px; position: sticky; top: 100px; }
.ix-sb-title { font-size: 16px; font-weight: 800; color: var(--ix-text); margin-bottom: 20px; font-family: 'Syne', sans-serif; }
.ix-sb-list { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 8px; }
.ix-sb-list a { display: flex; align-items: center; justify-content: space-between; padding: 14px 18px; background: var(--glass-bg); border: 1px solid transparent; border-radius: 16px; color: var(--ix-text-sec); text-decoration: none; font-size: 13px; font-weight: 700; transition: all 0.3s; }
.ix-sb-list a:hover, .ix-sb-list a.active { background: var(--ix-card-solid); color: var(--ix-text); border-color: var(--ix-border-hover); box-shadow: 0 10px 20px var(--shadow-color); }
.ix-sb-list a i { font-size: 12px; opacity: 0.5; transition: transform 0.3s; }
.ix-sb-list a:hover i { transform: translateX(4px); color: var(--ix-accent); opacity: 1; }

.ix-products-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 24px; }

.ix-p-card { background: var(--ix-card); border: 1px solid var(--ix-border); border-radius: 28px; padding: 24px; display: flex; flex-direction: column; transition: all 0.4s; backdrop-filter: blur(20px); position: relative; overflow: hidden; }
.ix-p-card::before { content: ''; position: absolute; inset: 0; background: var(--glass-shine); opacity: 0; transition: opacity 0.4s; pointer-events: none; }
.ix-p-card:hover { transform: translateY(-6px); border-color: var(--ix-border-hover); box-shadow: 0 20px 40px var(--shadow-color); background: var(--ix-card-hover); }
.ix-p-card:hover::before { opacity: 0.5; }

.ix-p-img { height: 180px; display: flex; align-items: center; justify-content: center; margin-bottom: 20px; position: relative; z-index: 1; }
.ix-p-img img { max-width: 80%; max-height: 80%; object-fit: contain; filter: drop-shadow(0 15px 25px rgba(0,0,0,0.4)); transition: transform 0.4s; }
.ix-p-card:hover .ix-p-img img { transform: translateY(-8px) scale(1.05); }

.ix-p-info { flex: 1; display: flex; flex-direction: column; position: relative; z-index: 1; }
.ix-p-title { font-size: 18px; font-weight: 800; color: var(--ix-text); margin-bottom: 8px; font-family: 'Syne', sans-serif; }
.ix-p-price { font-size: 24px; font-weight: 900; color: var(--ix-success); margin-bottom: 4px; display: flex; align-items: center; gap: 6px; }
.ix-p-price small { font-size: 14px; color: var(--ix-text-dim); font-weight: 600; }
.ix-p-old { font-size: 13px; color: var(--ix-text-dim); text-decoration: line-through; margin-bottom: 20px; font-weight: 500; }

.ix-p-btn { width: 100%; padding: 14px; background: var(--ix-card-solid); border: 1px solid var(--ix-border); border-radius: 14px; color: var(--ix-text); font-size: 14px; font-weight: 800; font-family: inherit; cursor: pointer; transition: all 0.3s; margin-top: auto; display: flex; justify-content: center; align-items: center; gap: 8px; }
.ix-p-card:hover .ix-p-btn { background: var(--ix-primary); color: #fff; border-color: var(--ix-primary); box-shadow: 0 10px 20px rgba(59, 130, 246, 0.3); }

.ix-modal-ov { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.8); backdrop-filter: blur(10px); z-index: 9999; align-items: center; justify-content: center; padding: 20px; opacity: 0; transition: opacity 0.3s; }
.ix-modal-ov.active { display: flex; opacity: 1; }

.ix-modal-box { background: var(--ix-card-solid); border: 1px solid var(--ix-border-hover); border-radius: 32px; width: 100%; max-width: 900px; display: flex; overflow: hidden; box-shadow: 0 40px 100px rgba(0,0,0,0.8); transform: translateY(20px); transition: transform 0.3s; max-height: 90vh; }
.ix-modal-ov.active .ix-modal-box { transform: translateY(0); }

.ix-m-close { position: absolute; top: 20px; right: 24px; background: var(--glass-bg); border: 1px solid var(--ix-border); width: 40px; height: 40px; border-radius: 14px; color: var(--ix-text-sec); font-size: 18px; display: flex; align-items: center; justify-content: center; cursor: pointer; z-index: 10; transition: 0.3s; }
.ix-m-close:hover { background: rgba(239,68,68,0.1); color: var(--ix-danger); border-color: rgba(239,68,68,0.2); }

.ix-m-left { flex: 0 0 40%; background: var(--glass-bg); display: flex; align-items: center; justify-content: center; padding: 40px; position: relative; }
.ix-m-left::after { content: ''; position: absolute; width: 300px; height: 300px; background: radial-gradient(circle, var(--ix-accent-glow), transparent 70%); filter: blur(40px); }
.ix-m-left img { max-width: 100%; position: relative; z-index: 2; filter: drop-shadow(0 20px 40px rgba(0,0,0,0.5)); }

.ix-m-right { flex: 1; padding: 40px; display: flex; flex-direction: column; overflow-y: auto; }
.ix-m-cat { color: var(--ix-primary); font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 10px; }
.ix-m-title { font-size: 32px; font-weight: 900; color: var(--ix-text); margin-bottom: 16px; font-family: 'Syne', sans-serif; line-height: 1.1; }
.ix-m-meta { display: flex; gap: 20px; font-size: 13px; color: var(--ix-text-sec); margin-bottom: 24px; padding-bottom: 20px; border-bottom: 1px solid var(--ix-border); }
.ix-m-meta span { color: var(--ix-text); font-weight: 700; }
.ix-m-desc { font-size: 14px; color: var(--ix-text-sec); line-height: 1.7; flex: 1; margin-bottom: 30px; white-space: pre-wrap; font-weight: 500; }
.ix-m-desc .red-text { color: var(--ix-danger); font-weight: 800; }
.ix-m-desc .yellow-text { color: var(--ix-warning); font-weight: 700; }

.ix-m-info { background: rgba(16,185,129,0.05); border: 1px solid rgba(16,185,129,0.15); border-radius: 16px; padding: 16px 20px; display: flex; align-items: center; gap: 12px; margin-bottom: 24px; }
.ix-m-info i { color: var(--ix-success); font-size: 20px; }
.ix-m-info div { font-size: 13px; color: var(--ix-success); font-weight: 600; }
.ix-m-info strong { font-weight: 800; font-size: 14px; }

.ix-m-foot { display: flex; align-items: center; justify-content: space-between; background: var(--glass-bg); padding: 20px 24px; border-radius: 20px; border: 1px solid var(--ix-border); }
.ix-m-price { font-size: 28px; font-weight: 900; color: var(--ix-success); font-family: 'Syne', sans-serif; }
.ix-m-btn { background: var(--ix-success); color: #fff; border: none; padding: 16px 36px; border-radius: 14px; font-size: 15px; font-weight: 800; cursor: pointer; transition: 0.3s; font-family: inherit; box-shadow: 0 10px 20px rgba(16,185,129,0.3); }
.ix-m-btn:hover { background: #059669; transform: translateY(-2px); box-shadow: 0 15px 30px rgba(16,185,129,0.4); }

.ix-m-no-log { background: rgba(245,158,11,0.05); border: 1px solid rgba(245,158,11,0.15); border-radius: 16px; padding: 16px; font-size: 13px; color: var(--ix-warning); font-weight: 600; text-align: center; margin-bottom: 24px; }

@media (max-width: 992px) {
    .ix-hero { flex-direction: column; text-align: center; padding: 40px 30px; }
    .ix-hero-left { margin: 0 auto; }
    .ix-store-layout { grid-template-columns: 1fr; }
    .ix-sidebar { position: static; display: flex; flex-direction: column; }
    .ix-sb-list { flex-direction: row; flex-wrap: wrap; }
    .ix-sb-list a { flex: 1; justify-content: center; gap: 8px; }
    .ix-modal-box { flex-direction: column; }
    .ix-m-left { padding: 30px; height: 200px; }
    .ix-m-right { padding: 30px; }
}

@media (max-width: 600px) {
    .ix-hero h1 { font-size: 36px; }
    .ix-bento-grid { grid-template-columns: 1fr; }
    .ix-products-grid { grid-template-columns: 1fr; }
    .ix-m-foot { flex-direction: column; gap: 16px; text-align: center; }
    .ix-m-btn { width: 100%; }
}

.swal2-container { z-index: 10000 !important; }
.swal2-popup { background: var(--ix-card-solid) !important; color: var(--ix-text) !important; border: 1px solid var(--ix-border-hover) !important; border-radius: 28px !important; box-shadow: 0 20px 50px rgba(0,0,0,0.5) !important; }
.swal2-title { font-family: 'Syne', sans-serif !important; font-weight: 800 !important; }
.swal2-html-container { font-family: 'DM Sans', sans-serif !important; color: var(--ix-text-sec) !important; font-weight: 500 !important; }
.swal2-confirm { border-radius: 14px !important; padding: 14px 28px !important; font-weight: 800 !important; font-family: 'DM Sans', sans-serif !important; }
.swal2-cancel { border-radius: 14px !important; padding: 14px 28px !important; font-weight: 800 !important; font-family: 'DM Sans', sans-serif !important; background: var(--glass-bg) !important; border: 1px solid var(--ix-border) !important; color: var(--ix-text) !important; }
</style>

<div class="page-spacer"></div>

<div class="ix-container">

<?php if ($view === 'main'): ?>
    
    <div class="ix-hero">
        <div class="ix-hero-left">
            <span class="ix-hero-tag"><i class="fas fa-shopping-bag"></i> MAĞAZA</span>
            <h1 class="ix-syne">Türkiye'nin En Kaliteli <span class="ix-text-grad">Mağazası</span></h1>
            <p>Oyuncu deneyimini bir üst seviyeye taşı. VIP paketler, özel eşyalar ve daha fazlası burada.</p>
            
            <div class="ix-user-info-box">
                <?php if ($current_user): ?>
                    <div class="ix-badge-pill credit"><i class="fas fa-wallet" style="color:var(--ix-warning);"></i> Bakiye: <?= number_format($user_credits, 2) ?> ₺</div>
                    <div class="ix-badge-pill delivery"><i class="fas fa-gamepad"></i> Teslimat Hesabı: <?= sanitize($mc_delivery) ?></div>
                <?php else: ?>
                    <div class="ix-badge-pill credit" style="border-color:rgba(239,68,68,0.2); color:var(--ix-danger);"><i class="fas fa-exclamation-circle"></i> Alışveriş yapmak için giriş yapmalısınız.</div>
                <?php endif; ?>
            </div>
        </div>
        <div class="ix-hero-img">
            <img src="images/hero-character.png" alt="" onerror="this.style.display='none'">
        </div>
    </div>

    <h2 class="ix-section-title">Kategoriler</h2>
    <div class="ix-bento-grid">
        <?php foreach ($game_modes as $gm): ?>
        <a href="magaza.php?game=<?= sanitize($gm['slug']) ?>" class="ix-cat-card">
            <div class="ix-cat-img"><img src="<?= !empty($gm['image']) ? sanitize($gm['image']) : 'images/gamemodes/'.$gm['id'].'.jpg' ?>" alt="<?= sanitize($gm['name']) ?>" onerror="this.src='https://via.placeholder.com/400x200/18181b/ffffff?text=<?= urlencode($gm['name']) ?>'"></div>
            <div class="ix-cat-foot">
                <div class="ix-cat-name"><?= sanitize($gm['name']) ?></div>
                <div class="ix-cat-icon"><i class="fas fa-arrow-right"></i></div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>

<?php elseif ($view === 'subcats'): ?>

    <div class="ix-breadcrumb">
        <a href="index.php"><i class="fas fa-home"></i> Anasayfa</a>
        <i class="fas fa-chevron-right" style="opacity:0.4; font-size:10px;"></i>
        <a href="magaza.php">Mağaza</a>
        <i class="fas fa-chevron-right" style="opacity:0.4; font-size:10px;"></i>
        <span class="active"><?= strtoupper($game_filter) ?></span>
    </div>

    <h2 class="ix-section-title">Alt Kategoriler</h2>
    <div class="ix-bento-grid">
        <?php foreach ($categories as $c): ?>
        <a href="magaza.php?cat=<?= sanitize($c['slug']) ?>" class="ix-cat-card">
            <div class="ix-cat-img"><img src="<?= !empty($c['image']) ? sanitize($c['image']) : 'images/categories/'.$c['id'].'.jpg' ?>" alt="<?= sanitize($c['name']) ?>" onerror="this.src='https://via.placeholder.com/400x200/18181b/ffffff?text=<?= urlencode($c['name']) ?>'"></div>
            <div class="ix-cat-foot">
                <div class="ix-cat-name"><?= sanitize($c['name']) ?></div>
                <div class="ix-cat-icon"><i class="fas fa-arrow-right"></i></div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>

<?php elseif ($view === 'products'): ?>

    <div class="ix-breadcrumb">
        <a href="index.php"><i class="fas fa-home"></i></a>
        <i class="fas fa-chevron-right" style="opacity:0.4; font-size:10px;"></i>
        <a href="magaza.php">Mağaza</a>
        <i class="fas fa-chevron-right" style="opacity:0.4; font-size:10px;"></i>
        <a href="javascript:history.back()">Kategori</a>
        <i class="fas fa-chevron-right" style="opacity:0.4; font-size:10px;"></i>
        <span class="active"><?= str_replace('-', ' ', strtoupper($cat_filter)) ?></span>
    </div>

    <div class="ix-store-layout">
        <div class="ix-sidebar">
            <div class="ix-sb-title">Kategoriler</div>
            <ul class="ix-sb-list">
                <?php foreach ($categories as $c): ?>
                <li><a href="magaza.php?cat=<?= sanitize($c['slug']) ?>" class="<?= $cat_filter == $c['slug'] ? 'active' : '' ?>"><?= strtoupper(sanitize($c['name'])) ?> <i class="fas fa-chevron-right"></i></a></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="ix-products-area">
            <?php if ($current_user): ?>
            <div style="display:flex; align-items:center; gap:16px; margin-bottom: 24px; flex-wrap:wrap;">
                <div class="ix-badge-pill credit"><i class="fas fa-wallet" style="color:var(--ix-warning);"></i> Bakiye: <?= number_format($user_credits, 2) ?> ₺</div>
                <div class="ix-badge-pill delivery"><i class="fas fa-gamepad"></i> Teslimat Hesabı: <?= sanitize($mc_delivery) ?></div>
            </div>
            <?php endif; ?>

            <div class="ix-products-grid">
                <?php if (empty($products)): ?>
                    <div style="grid-column:1/-1; padding: 60px 20px; text-align:center; background:var(--ix-card); border-radius:24px; border:1px solid var(--ix-border);">
                        <i class="fas fa-box-open" style="font-size:40px; color:var(--ix-text-dim); margin-bottom:16px;"></i>
                        <h4 class="ix-syne" style="font-size:18px; color:var(--ix-text-sec);">Bu kategoride ürün bulunamadı.</h4>
                    </div>
                <?php endif; ?>

                <?php foreach ($products as $p): ?>
                <div class="ix-p-card">
                    <div class="ix-p-img">
                        <img src="<?= !empty($p['image']) ? sanitize($p['image']) : 'images/products/'.(int)$p['id'].'.png' ?>" alt="<?= sanitize($p['name']) ?>" onerror="this.src='https://via.placeholder.com/200x200/18181b/ffffff?text=Item'">
                    </div>
                    <div class="ix-p-info">
                        <div class="ix-p-title"><?= sanitize($p['name']) ?></div>
                        <div class="ix-p-price"><?= number_format($p['final_price'], 2) ?> <small>₺</small></div>
                        <?php if ($p['discount_price'] && $p['discount_price'] < $p['price']): ?>
                        <div class="ix-p-old"><?= number_format($p['price'], 2) ?> ₺</div>
                        <?php else: ?>
                        <div style="height: 20px; margin-bottom: 20px;"></div>
                        <?php endif; ?>
                        
                        <button class="ix-p-btn" onclick='openModal(<?= json_encode($p) ?>)'><i class="fas fa-shopping-cart"></i> İncele ve Al</button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

<?php endif; ?>
</div>

<div class="ix-modal-ov" id="pModal">
    <div class="ix-modal-box">
        <button class="ix-m-close" onclick="closeModal()"><i class="fas fa-times"></i></button>
        <div class="ix-m-left">
            <img id="mImg" src="" alt="">
        </div>
        <div class="ix-m-right">
            <div class="ix-m-cat" id="mCat">KATEGORİ</div>
            <div class="ix-m-title" id="mTitle">Ürün Adı</div>
            <div class="ix-m-meta">
                <div>Fiyat: <span id="mPriceTop">0</span> ₺</div>
                <div>Süre: <span id="mDays">Sınırsız</span></div>
            </div>
            
            <div class="ix-m-desc" id="mDesc"></div>
            
            <?php if ($current_user): ?>
            <div class="ix-m-info">
                <i class="fas fa-check-circle"></i>
                <div>
                    Teslim edilecek oyun içi hesap:<br>
                    <strong><?= sanitize($mc_delivery) ?></strong>
                </div>
            </div>
            <?php else: ?>
            <div class="ix-m-no-log"><i class="fas fa-exclamation-triangle"></i> İşleme devam etmek için giriş yapmalısınız.</div>
            <?php endif; ?>
            
            <div class="ix-m-foot">
                <div class="ix-m-price" id="mPriceBig">0.00 ₺</div>
                <button class="ix-m-btn" id="mActionBtn" onclick="handleBuy()">Giriş Yap</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
const isLoggedIn = <?= $is_logged_in ?>;
const targetUsername = "<?= sanitize($mc_delivery) ?>";
let currentProductId = 0;
let currentProductName = "";
let currentProductPrice = 0;

function formatDescription(text) {
    if (!text) return 'Açıklama bulunmuyor.';
    let f = text.replace(/(Yetkiler:|Komutlar:|Hediyeler:|Özellikler:)/g, '<span class="red-text">$1</span>');
    f = f.replace(/(\[[^\]]+\])/g, '<span class="yellow-text">$1</span>');
    f = f.replace(/(\/[a-zA-Z0-9_]+)/g, '<span class="yellow-text">$1</span>');
    f = f.replace(/(x[0-9]+)/g, '<span class="yellow-text">$1</span>');
    return f;
}

function openModal(p) {
    currentProductId = p.id;
    currentProductName = p.name;
    currentProductPrice = parseFloat(p.final_price);

    document.getElementById('mImg').src = p.image ? p.image : 'images/products/' + p.id + '.png';
    document.getElementById('mImg').onerror = function() { this.src = 'https://via.placeholder.com/200x200/18181b/ffffff?text=Item'; };
    
    document.getElementById('mCat').innerText = (p.category_name || 'Ürün').toUpperCase();
    document.getElementById('mTitle').innerText = p.name;
    document.getElementById('mPriceTop').innerText = parseFloat(p.final_price).toFixed(2);
    document.getElementById('mPriceBig').innerText = parseFloat(p.final_price).toFixed(2) + ' ₺';
    document.getElementById('mDays').innerText = p.duration_days ? p.duration_days + ' Gün' : 'Sınırsız';
    document.getElementById('mDesc').innerHTML = formatDescription(p.description || p.short_description || '');

    const btn = document.getElementById('mActionBtn');
    if (isLoggedIn) {
        btn.innerHTML = '<i class="fas fa-check"></i> Hemen Satın Al';
    } else {
        btn.innerHTML = 'Giriş Yap';
    }

    document.getElementById('pModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeModal() {
    document.getElementById('pModal').classList.remove('active');
    document.body.style.overflow = '';
}

function handleBuy() {
    if (!isLoggedIn) {
        window.location.href = 'giris.php';
        return;
    }
    
    Swal.fire({
        title: 'Emin misin?',
        html: '<b>' + currentProductName + '</b> adlı ürünü satın almak üzeresin.<br><br>Ürün <b style="color:#10b981">' + targetUsername + '</b> adlı hesaba aktarılacak.<br>Hesabından <b>' + currentProductPrice.toFixed(2) + ' ₺</b> düşülecek.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#10b981',
        confirmButtonText: 'Evet, Onaylıyorum',
        cancelButtonText: 'İptal Et',
        reverseButtons: true,
        background: 'var(--ix-card-solid)',
        color: 'var(--ix-text)'
    }).then(function(result) {
        if (result.isConfirmed) {
            Swal.fire({title: 'Lütfen Bekleyin', text: 'İşleminiz gerçekleştiriliyor...', allowOutsideClick: false, didOpen: function() { Swal.showLoading(); }});
            
            const fd = new FormData();
            fd.append('action', 'buy_item');
            fd.append('product_id', currentProductId);
            
            fetch('magaza.php', {method: 'POST', body: fd})
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.status === 'success') {
                    Swal.fire({
                        title: 'Tebrikler!', 
                        html: data.message, 
                        icon: 'success', 
                        confirmButtonText: 'Envantere Git',
                        showCancelButton: true,
                        cancelButtonText: 'Mağazada Kal',
                        confirmButtonColor: '#10b981',
                        cancelButtonColor: 'var(--ix-card-hover)',
                        background: 'var(--ix-card-solid)',
                        color: 'var(--ix-text)'
                    })
                    .then(function(res) { 
                        if(res.isConfirmed) { window.location.href = 'envanterim.php'; }
                        else { window.location.reload(); }
                    });
                } else {
                    Swal.fire({title: 'Başarısız!', text: data.message, icon: 'error', confirmButtonColor: '#ef4444'});
                }
            })
            .catch(function() {
                Swal.fire({title: 'Hata!', text: 'Sunucuyla bağlantı koptu. Lütfen daha sonra tekrar dene.', icon: 'error', confirmButtonColor: '#ef4444'});
            });
        }
    });
}

document.getElementById('pModal').addEventListener('click', function(e) { if (e.target === this) closeModal(); });
</script>

<?php include 'footer.php'; ?>