<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db_host = 'localhost';
$db_name = 'giyuwb';
$db_user = 'root';
$db_pass = '';

try {
    $db = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false
    ]);
} catch (PDOException $e) {
    die('Veritabanı bağlantı hatası.');
}

function getSetting($db, $key, $default = '') {
    $stmt = $db->prepare("SELECT value FROM settings WHERE `key` = ?");
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? $row['value'] : $default;
}

function getSettings($db, $keys) {
    $placeholders = implode(',', array_fill(0, count($keys), '?'));
    $stmt = $db->prepare("SELECT `key`, value FROM settings WHERE `key` IN ($placeholders)");
    $stmt->execute($keys);
    $result = [];
    foreach ($stmt->fetchAll() as $row) {
        $result[$row['key']] = $row['value'];
    }
    return $result;
}

function getSocialLinks($db) {
    try {
        $stmt = $db->query("SELECT * FROM social_links WHERE is_active = 1 ORDER BY sort_order ASC");
        return $stmt->fetchAll();
    } catch (Exception $e) { return []; }
}

function getOnlineCount($db) {
    $stmt = $db->query("SELECT COUNT(*) as cnt FROM users WHERE is_online = 1");
    return (int)$stmt->fetch()['cnt'];
}

function getTotalUsers($db) {
    $stmt = $db->query("SELECT COUNT(*) as cnt FROM users");
    return (int)$stmt->fetch()['cnt'];
}

function getPeakPlayers($db) {
    $stmt = $db->query("SELECT COALESCE(MAX(peak_players), 0) as peak FROM servers");
    return (int)$stmt->fetch()['peak'];
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function currentUser($db) {
    if (!isLoggedIn()) return null;
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

function getMcUsername($user) {
    if (!$user) return '';
    return !empty($user['mc_username']) ? $user['mc_username'] : $user['username'];
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function sanitize($str) {
    return htmlspecialchars(trim((string)$str), ENT_QUOTES, 'UTF-8');
}

function ensureMcUsernameColumn($db) {
    try {
        $check = $db->query("SHOW COLUMNS FROM users LIKE 'mc_username'");
        if ($check->rowCount() === 0) {
            $db->exec("ALTER TABLE users ADD COLUMN mc_username VARCHAR(255) NULL AFTER username");
        }
    } catch (Exception $e) {}
}

ensureMcUsernameColumn($db);

$site         = getSettings($db, ['site_name', 'site_description', 'server_ip', 'discord_invite']);
$site_name    = $site['site_name']     ?? 'Giyuwb Network';
$server_ip    = $site['server_ip']     ?? 'play.giyuwb.com.tr';
$discord_link = $site['discord_invite'] ?? 'https://discord.com/invite/nTTZMWMXd3';
$online_count = getOnlineCount($db);
$total_users  = getTotalUsers($db);
$peak_players = getPeakPlayers($db);
$social_links = getSocialLinks($db);
$current_page = basename($_SERVER['PHP_SELF'], '.php');
$logged_in_user = currentUser($db);
