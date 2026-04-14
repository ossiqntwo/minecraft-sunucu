<?php
ob_start();
require_once 'config.php';
if (isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }

$error = ''; $success = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username    = trim($_POST['username'] ?? '');
    $mc_username = trim($_POST['mc_username'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $password    = $_POST['password'] ?? '';
    $password2   = $_POST['password_confirm'] ?? '';
    if (!$username || !$mc_username || !$email || !$password || !$password2) {
        $error = 'Tüm alanları doldurun.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]{3,16}$/', $mc_username)) {
        $error = 'Minecraft adı 3-16 karakter, sadece harf/rakam/alt çizgi olmalı.';
    } elseif ($password !== $password2) {
        $error = 'Şifreler eşleşmiyor.';
    } elseif (strlen($password) < 6) {
        $error = 'Şifre en az 6 karakter olmalı.';
    } else {
        $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR mc_username = ? OR email = ?");
        $stmt->execute([$username, $mc_username, $email]);
        if ($stmt->rowCount() > 0) {
            $error = 'Bu kullanıcı adı, MC adı veya e-posta zaten kayıtlı.';
        } else {
            $insert = $db->prepare("INSERT INTO users (username, mc_username, email, password, role, created_at) VALUES (?, ?, ?, ?, 'user', NOW())");
            if ($insert->execute([$username, $mc_username, $email, password_hash($password, PASSWORD_DEFAULT)])) {
                $success = 'Kayıt başarılı! Giriş sayfasına yönlendiriliyorsunuz...';
                header("refresh:2;url=giris.php");
            } else { $error = 'Kayıt sırasında bir hata oluştu.'; }
        }
    }
}
$page_title = 'Kayıt Ol';
include 'header.php';
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@700;800;900&family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700;9..40,800&display=swap');

:root {
    --ix-bg: #09090b; --ix-card: rgba(24, 24, 27, 0.6); --ix-card-solid: #18181b;
    --ix-border: rgba(255, 255, 255, 0.08); --ix-border-hover: rgba(255, 255, 255, 0.15);
    --ix-text: #ffffff; --ix-text-sec: #a1a1aa;
    --ix-success: #10b981; --ix-danger: #ef4444;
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
.auth-container { width: 100%; max-width: 1100px; display: flex; background: var(--ix-card-solid); border: 1px solid var(--ix-border); border-radius: 36px; overflow: hidden; box-shadow: 0 30px 60px var(--shadow-color); animation: slideUp 0.6s cubic-bezier(0.16,1,0.3,1); }
@keyframes slideUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: none; } }

.auth-left { flex: 0 0 45%; position: relative; background: linear-gradient(135deg, rgba(16,185,129,0.05), rgba(5,150,105,0.1)); padding: 60px; display: flex; flex-direction: column; justify-content: center; border-right: 1px solid var(--ix-border); overflow: hidden; }
.auth-left::before { content: ''; position: absolute; top: -50%; left: -50%; width: 200%; height: 200%; background: radial-gradient(circle, rgba(16,185,129,0.15) 0%, transparent 50%); z-index: 0; animation: pulseGlow 10s infinite alternate; pointer-events: none; }
@keyframes pulseGlow { 0% { transform: scale(1); } 100% { transform: scale(1.1); } }
.auth-l-content { position: relative; z-index: 1; }
.auth-l-icon { width: 72px; height: 72px; border-radius: 20px; background: linear-gradient(135deg, var(--ix-success), #059669); display: flex; align-items: center; justify-content: center; font-size: 32px; color: #fff; margin-bottom: 24px; box-shadow: 0 15px 30px rgba(16,185,129,0.3); }
.auth-l-content h2 { font-family: 'Syne', sans-serif; font-size: 42px; font-weight: 900; color: var(--ix-text); margin-bottom: 16px; line-height: 1.1; }
.auth-l-content p { font-size: 16px; color: var(--ix-text-sec); line-height: 1.6; font-weight: 500; }

.auth-right { flex: 1; padding: 60px 50px; background: var(--ix-card); backdrop-filter: blur(20px); display: flex; flex-direction: column; justify-content: center; }
.auth-r-head { margin-bottom: 30px; }
.auth-r-head h1 { font-family: 'Syne', sans-serif; font-size: 28px; font-weight: 800; color: var(--ix-text); margin-bottom: 8px; }
.auth-r-head p { font-size: 14px; color: var(--ix-text-sec); font-weight: 500; }

.alert-error { background: rgba(239,68,68,0.1); color: var(--ix-danger); border: 1px solid rgba(239,68,68,0.2); padding: 14px 18px; border-radius: 16px; font-size: 13px; font-weight: 700; margin-bottom: 24px; display: flex; align-items: center; gap: 10px; }
.alert-success { background: rgba(16,185,129,0.1); color: var(--ix-success); border: 1px solid rgba(16,185,129,0.2); padding: 14px 18px; border-radius: 16px; font-size: 13px; font-weight: 700; margin-bottom: 24px; display: flex; align-items: center; gap: 10px; }

.mc-highlight { background: rgba(16,185,129,0.05); border: 1px solid rgba(16,185,129,0.15); border-radius: 16px; padding: 12px 18px; font-size: 12px; color: var(--ix-success); margin-bottom: 24px; display: flex; align-items: center; gap: 10px; font-weight: 600; }
.mc-highlight i { font-size: 16px; }

.two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
.form-group { margin-bottom: 20px; }
.form-label { display: block; font-size: 11px; font-weight: 800; color: var(--ix-text-sec); margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px; }
.input-wrap { position: relative; }
.input-wrap i.fi { position: absolute; left: 18px; top: 50%; transform: translateY(-50%); color: var(--ix-text-sec); font-size: 15px; transition: color 0.3s; }
.form-input { width: 100%; padding: 16px 20px 16px 50px; background: rgba(0,0,0,0.2); border: 1px solid var(--ix-border); border-radius: 16px; color: var(--ix-text); font-size: 14px; font-family: inherit; font-weight: 500; outline: none; transition: all 0.3s; box-sizing: border-box; }
.form-input:focus { border-color: var(--ix-success); box-shadow: 0 0 0 4px rgba(16,185,129,0.15); background: var(--ix-bg); }
.form-input:focus + i.fi { color: var(--ix-success); }

.form-btn { width: 100%; padding: 16px; background: var(--ix-success); color: #fff; border: none; border-radius: 16px; font-size: 15px; font-weight: 800; cursor: pointer; transition: all 0.3s; font-family: inherit; margin-top: 10px; display: flex; align-items: center; justify-content: center; gap: 10px; box-shadow: 0 10px 25px rgba(16,185,129,0.3); }
.form-btn:hover { background: #059669; transform: translateY(-3px); box-shadow: 0 15px 35px rgba(16,185,129,0.4); }

.auth-footer { text-align: center; margin-top: 30px; font-size: 14px; color: var(--ix-text-sec); font-weight: 500; }
.auth-footer a { color: var(--ix-success); font-weight: 800; text-decoration: none; transition: 0.3s; }
.auth-footer a:hover { color: #059669; }

@media(max-width: 992px) {
    .auth-container { flex-direction: column; max-width: 600px; }
    .auth-left { display: none; }
    .auth-right { padding: 50px 30px; }
}
@media(max-width: 600px) {
    .two-col { grid-template-columns: 1fr; gap: 0; }
}
</style>

<div class="auth-page">
    <div class="auth-container">
        
        <div class="auth-left">
            <div class="auth-l-content">
                <div class="auth-l-icon"><i class="fas fa-rocket"></i></div>
                <h2>Aramıza Katıl</h2>
                <p>Türkiye'nin en yenilikçi Minecraft sunucusunda yerini al. Hemen ücretsiz hesabını oluştur ve maceraya başla.</p>
            </div>
        </div>

        <div class="auth-right">
            <div class="auth-r-head">
                <h1>Hesap Oluştur</h1>
                <p>Oyun içi adını doğru girdiğinden emin ol.</p>
            </div>
            
            <div class="mc-highlight">
                <i class="fas fa-exclamation-circle"></i>
                <span>Mağaza alışverişleri <strong>Minecraft Adı</strong>'na gönderilecektir. Büyük/küçük harfe dikkat edin.</span>
            </div>
            
            <?php if ($error): ?><div class="alert-error"><i class="fas fa-exclamation-triangle"></i><?= sanitize($error)?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert-success"><i class="fas fa-check-circle"></i><?= sanitize($success)?></div><?php endif; ?>
            
            <form method="POST" autocomplete="off">
                <div class="two-col">
                    <div class="form-group">
                        <label class="form-label">Kullanıcı Adı</label>
                        <div class="input-wrap">
                            <input type="text" name="username" class="form-input" placeholder="Sitede görünen ad" required value="<?= isset($_POST['username'])?sanitize($_POST['username']):'' ?>">
                            <i class="fas fa-user fi"></i>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Minecraft Adı <span style="color:var(--ix-success)">*</span></label>
                        <div class="input-wrap">
                            <input type="text" name="mc_username" class="form-input" placeholder="Oyundaki adın" required maxlength="16" pattern="[a-zA-Z0-9_]+" value="<?= isset($_POST['mc_username'])?sanitize($_POST['mc_username']):'' ?>">
                            <i class="fas fa-gamepad fi"></i>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">E-Posta Adresi</label>
                    <div class="input-wrap">
                        <input type="email" name="email" class="form-input" placeholder="ornek@mail.com" required value="<?= isset($_POST['email'])?sanitize($_POST['email']):'' ?>">
                        <i class="fas fa-envelope fi"></i>
                    </div>
                </div>
                
                <div class="two-col">
                    <div class="form-group">
                        <label class="form-label">Şifre</label>
                        <div class="input-wrap">
                            <input type="password" name="password" class="form-input" placeholder="Min. 6 karakter" required>
                            <i class="fas fa-lock fi"></i>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Şifre Tekrar</label>
                        <div class="input-wrap">
                            <input type="password" name="password_confirm" class="form-input" placeholder="••••••••" required>
                            <i class="fas fa-lock fi"></i>
                        </div>
                    </div>
                </div>
                
                <button type="submit" class="form-btn">Kayıt Ol <i class="fas fa-check-circle"></i></button>
            </form>
            
            <div class="auth-footer">Zaten hesabın var mı? <a href="giris.php">Giriş Yap</a></div>
        </div>

    </div>
</div>

<?php include 'footer.php'; ?>