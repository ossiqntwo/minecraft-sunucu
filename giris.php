<?php
ob_start();
require_once 'config.php';
if (isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $login_id = trim($_POST['login_id'] ?? '');
    $password = $_POST['password'] ?? '';
    if (!$login_id || !$password) {
        $error = 'Lütfen kullanıcı adı ve şifrenizi girin.';
    } else {
        try {
            $stmt = $db->prepare("SELECT * FROM users WHERE username = ? OR mc_username = ? OR email = ? LIMIT 1");
            $stmt->execute([$login_id, $login_id, $login_id]);
            $user = $stmt->fetch();
            if ($user && password_verify($password, $user['password'])) {
                if ($user['is_banned']) {
                    $error = 'Hesabınız yasaklanmıştır.' . (!empty($user['ban_reason']) ? ' Sebep: '.sanitize($user['ban_reason']) : '');
                } else {
                    $_SESSION['user_id'] = $user['id'];
                    $db->prepare("UPDATE users SET is_online = 1, last_login = NOW() WHERE id = ?")->execute([$user['id']]);
                    $redirect_url = in_array($user['role'], ['admin','owner']) ? 'admin.php' : 'index.php';
                    $mc_name = getMcUsername($user);
                    ob_end_clean();
                    echo "<!DOCTYPE html><html lang='tr'><head><meta charset='utf-8'><meta name='viewport' content='width=device-width,initial-scale=1'><link rel='stylesheet' href='https://fonts.googleapis.com/css2?family=DM+Sans:wght@500;700&family=Syne:wght@800&display=swap'></head>
                    <body style='margin:0;background:#09090b;display:flex;align-items:center;justify-content:center;min-height:100vh;font-family:\"DM Sans\",sans-serif;'>
                    <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
                    <script>
                    Swal.fire({icon:'success',title:'Hoş Geldin! 👋',html:'<span style=\"color:#10b981;font-weight:700\">" . addslashes($mc_name) . "</span> Minecraft hesabınıza bağlandınız.<br><small style=\"color:#a1a1aa\">Mağaza alışverişleri bu hesaba teslim edilir.</small>',confirmButtonText:'Devam Et',confirmButtonColor:'#8b5cf6',background:'#18181b',color:'#ffffff',iconColor:'#10b981',customClass:{title:'swal-title-syne'}}).then(function(){window.location.href='" . addslashes($redirect_url) . "';});
                    </script></body></html>";
                    exit;
                }
            } else {
                $error = 'Kullanıcı adı veya şifre hatalı.';
            }
        } catch (Exception $e) { $error = 'Giriş sırasında bir hata oluştu.'; }
    }
}
$page_title = 'Giriş Yap';
include 'header.php';
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@700;800;900&family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700;9..40,800&display=swap');

:root {
    --ix-bg: #09090b; --ix-card: rgba(24, 24, 27, 0.6); --ix-card-solid: #18181b;
    --ix-border: rgba(255, 255, 255, 0.08); --ix-border-hover: rgba(255, 255, 255, 0.15);
    --ix-text: #ffffff; --ix-text-sec: #a1a1aa;
    --ix-accent: #8b5cf6; --ix-primary: #3b82f6; --ix-danger: #ef4444;
    --shadow-color: rgba(0, 0, 0, 0.4);
}
html[data-theme="light"] {
    --ix-bg: #f4f4f5; --ix-card: rgba(255, 255, 255, 0.8); --ix-card-solid: #ffffff;
    --ix-border: rgba(0, 0, 0, 0.06); --ix-border-hover: rgba(0, 0, 0, 0.12);
    --ix-text: #09090b; --ix-text-sec: #52525b; --shadow-color: rgba(0, 0, 0, 0.05);
}

body {
    margin: 0;
    padding: 0;
    background-color: var(--ix-bg);
    color: var(--ix-text);
}

.auth-page { min-height: calc(100vh - 64px); display: flex; align-items: center; justify-content: center; padding: 40px 20px; font-family: 'DM Sans', sans-serif; position: relative; z-index: 1; }
.auth-container { width: 100%; max-width: 1000px; display: flex; background: var(--ix-card-solid); border: 1px solid var(--ix-border); border-radius: 36px; overflow: hidden; box-shadow: 0 30px 60px var(--shadow-color); animation: slideUp 0.6s cubic-bezier(0.16,1,0.3,1); }
@keyframes slideUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: none; } }

.auth-left { flex: 1; position: relative; background: linear-gradient(135deg, rgba(59,130,246,0.05), rgba(139,92,246,0.1)); padding: 60px; display: flex; flex-direction: column; justify-content: center; border-right: 1px solid var(--ix-border); overflow: hidden; }
.auth-left::before { content: ''; position: absolute; top: -50%; left: -50%; width: 200%; height: 200%; background: radial-gradient(circle, rgba(139,92,246,0.15) 0%, transparent 50%); z-index: 0; animation: pulseGlow 10s infinite alternate; pointer-events: none; }
@keyframes pulseGlow { 0% { transform: scale(1); } 100% { transform: scale(1.1); } }
.auth-l-content { position: relative; z-index: 1; }
.auth-l-icon { width: 72px; height: 72px; border-radius: 20px; background: linear-gradient(135deg, var(--ix-primary), var(--ix-accent)); display: flex; align-items: center; justify-content: center; font-size: 32px; color: #fff; margin-bottom: 24px; box-shadow: 0 15px 30px rgba(139,92,246,0.3); }
.auth-l-content h2 { font-family: 'Syne', sans-serif; font-size: 38px; font-weight: 900; color: var(--ix-text); margin-bottom: 16px; line-height: 1.1; }
.auth-l-content p { font-size: 16px; color: var(--ix-text-sec); line-height: 1.6; font-weight: 500; }

.auth-right { flex: 1; padding: 60px 50px; background: var(--ix-card); backdrop-filter: blur(20px); display: flex; flex-direction: column; justify-content: center; }
.auth-r-head { margin-bottom: 36px; }
.auth-r-head h1 { font-family: 'Syne', sans-serif; font-size: 28px; font-weight: 800; color: var(--ix-text); margin-bottom: 8px; }
.auth-r-head p { font-size: 14px; color: var(--ix-text-sec); font-weight: 500; }

.alert-error { background: rgba(239,68,68,0.1); color: var(--ix-danger); border: 1px solid rgba(239,68,68,0.2); padding: 14px 18px; border-radius: 16px; font-size: 13px; font-weight: 700; margin-bottom: 24px; display: flex; align-items: center; gap: 10px; }

.form-group { margin-bottom: 20px; }
.form-label { display: block; font-size: 11px; font-weight: 800; color: var(--ix-text-sec); margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px; }
.input-wrap { position: relative; }
.input-wrap i { position: absolute; left: 18px; top: 50%; transform: translateY(-50%); color: var(--ix-text-sec); font-size: 16px; transition: color 0.3s; }
.form-input { width: 100%; padding: 16px 20px 16px 50px; background: rgba(0,0,0,0.2); border: 1px solid var(--ix-border); border-radius: 16px; color: var(--ix-text); font-size: 14px; font-family: inherit; font-weight: 500; outline: none; transition: all 0.3s; box-sizing: border-box; }
.form-input:focus { border-color: var(--ix-accent); box-shadow: 0 0 0 4px rgba(139,92,246,0.15); background: var(--ix-bg); }
.form-input:focus + i { color: var(--ix-accent); }

.form-btn { width: 100%; padding: 16px; background: var(--ix-accent); color: #fff; border: none; border-radius: 16px; font-size: 15px; font-weight: 800; cursor: pointer; transition: all 0.3s; font-family: inherit; margin-top: 10px; display: flex; align-items: center; justify-content: center; gap: 10px; box-shadow: 0 10px 25px rgba(139,92,246,0.3); }
.form-btn:hover { background: #7c3aed; transform: translateY(-3px); box-shadow: 0 15px 35px rgba(139,92,246,0.4); }

.auth-footer { text-align: center; margin-top: 30px; font-size: 14px; color: var(--ix-text-sec); font-weight: 500; }
.auth-footer a { color: var(--ix-accent); font-weight: 800; text-decoration: none; transition: 0.3s; }
.auth-footer a:hover { color: var(--ix-primary); }

@media(max-width: 900px) {
    .auth-container { flex-direction: column; max-width: 500px; }
    .auth-left { display: none; }
    .auth-right { padding: 50px 30px; }
}
</style>

<div class="auth-page">
    <div class="auth-container">
        
        <div class="auth-left">
            <div class="auth-l-content">
                <div class="auth-l-icon"><i class="fas fa-gamepad"></i></div>
                <h2>Maceraya Kaldığın Yerden Devam Et.</h2>
                <p>Türkiye'nin en aktif ve kesintisiz Minecraft deneyimi. Sunucuya bağlan, mağazadan eşyalarını al ve sıralamada zirveye oyna.</p>
            </div>
        </div>

        <div class="auth-right">
            <div class="auth-r-head">
                <h1>Giriş Yap</h1>
                <p>Kullanıcı adı, e-posta veya MC adınla giriş yapabilirsin.</p>
            </div>
            
            <?php if ($error): ?><div class="alert-error"><i class="fas fa-exclamation-triangle"></i><?= sanitize($error)?></div><?php endif; ?>
            
            <form method="POST" autocomplete="off">
                <div class="form-group">
                    <label class="form-label">Hesap Bilgisi</label>
                    <div class="input-wrap">
                        <input type="text" name="login_id" class="form-input" placeholder="Kullanıcı Adı / E-Posta" required>
                        <i class="fas fa-user"></i>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Şifre</label>
                    <div class="input-wrap">
                        <input type="password" name="password" class="form-input" placeholder="••••••••" required>
                        <i class="fas fa-lock"></i>
                    </div>
                </div>
                <button type="submit" class="form-btn">Giriş Yap <i class="fas fa-arrow-right"></i></button>
            </form>
            
            <div class="auth-footer">Hesabın yok mu? <a href="kayit.php">Ücretsiz Kayıt Ol</a></div>
        </div>

    </div>
</div>

<?php include 'footer.php'; ?>