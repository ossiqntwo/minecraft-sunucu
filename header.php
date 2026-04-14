<?php require_once 'config.php'; ?>
<!DOCTYPE html>
<html lang="tr" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
<title><?php echo isset($page_title) ? sanitize($page_title).' – '.sanitize($site_name) : sanitize($site_name); ?></title>
<link rel="icon" href="123.png">
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@700;800;900&family=DM+Sans:wght@500;600;700&family=Unbounded:wght@700;800;900&display=swap');

#navbar {
    position: sticky;
    top: 0;
    z-index: 9000;
    background: rgba(9, 9, 11, 0.85);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border-bottom: 1px solid rgba(255,255,255,0.05);
    height: 60px;
    width: 100%;
    display: flex;
    align-items: center;
}
.nav-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 20px;
    max-width: 1200px;
    width: 100%;
    margin: 0 auto;
    height: 100%;
    position: relative;
}
.nav-brand {
    display: flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
    z-index: 10;
}
.brand-icon {
    width: 28px;
    height: 28px;
    border-radius: 8px;
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    color: #fff;
    box-shadow: 0 4px 10px rgba(99,102,241,0.3);
}
.brand-text {
    font-family: 'Unbounded', sans-serif;
    font-size: 14px;
    font-weight: 800;
    color: #fff;
    letter-spacing: -0.5px;
    white-space: nowrap;
}
.desktop-menu {
    position: absolute;
    left: 50%;
    top: 50%;
    transform: translate(-50%, -50%);
    display: flex;
    align-items: center;
    gap: 2px;
    z-index: 5;
}
.desktop-menu a {
    padding: 6px 12px;
    color: #a1a1aa;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    font-family: 'DM Sans', sans-serif;
    transition: all 0.2s;
    white-space: nowrap;
    display: flex;
    align-items: center;
    gap: 6px;
    border-radius: 8px;
}
.desktop-menu a:hover {
    color: #fff;
    background: rgba(255,255,255,0.05);
}
.desktop-menu a.active {
    color: #fff;
    font-weight: 700;
    background: rgba(139,92,246,0.1);
}
.nav-right {
    display: flex;
    align-items: center;
    gap: 8px;
    z-index: 10;
}
.nav-btn {
    padding: 8px 14px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    font-family: 'DM Sans', sans-serif;
    transition: all 0.2s;
    white-space: nowrap;
}
.btn-login {
    color: #fff;
    background: rgba(255,255,255,0.05);
    border: 1px solid rgba(255,255,255,0.1);
}
.btn-login:hover {
    background: rgba(255,255,255,0.1);
}
.btn-register {
    color: #fff;
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    border: none;
}
.btn-register:hover {
    opacity: 0.9;
}
.nav-user {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 4px 10px 4px 4px;
    background: rgba(255,255,255,0.03);
    border: 1px solid rgba(255,255,255,0.05);
    border-radius: 8px;
    text-decoration: none;
    transition: 0.2s;
}
.nav-user:hover {
    background: rgba(255,255,255,0.08);
}
.nav-avatar {
    width: 24px;
    height: 24px;
    border-radius: 6px;
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-weight: 800;
    font-size: 11px;
    font-family: 'Unbounded', sans-serif;
}
.nav-uname {
    font-size: 12px;
    font-weight: 700;
    color: #fff;
    line-height: 1;
}
.nav-urole {
    font-size: 10px;
    color: #10b981;
    font-weight: 700;
    margin-top: 2px;
    display: block;
    line-height: 1;
}
.theme-toggle, #mobileToggle {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    background: rgba(255,255,255,0.05);
    border: 1px solid rgba(255,255,255,0.1);
    color: #a1a1aa;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: 0.2s;
    font-size: 13px;
    padding: 0;
}
.theme-toggle:hover, #mobileToggle:hover {
    color: #fff;
    background: rgba(255,255,255,0.1);
}
#mobileToggle {
    display: none;
}
.umm-wrap {
    position: fixed;
    top: 0;
    right: -300px;
    width: 280px;
    height: 100vh;
    background: #09090b;
    z-index: 100000;
    display: flex;
    flex-direction: column;
    transition: right 0.3s ease;
    border-left: 1px solid rgba(255,255,255,0.05);
    font-family: 'DM Sans', sans-serif;
}
.umm-wrap.open {
    right: 0;
}
.umm-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 20px;
    border-bottom: 1px solid rgba(255,255,255,0.05);
}
.umm-brand {
    font-family: 'Unbounded', sans-serif;
    font-size: 14px;
    font-weight: 800;
    color: #fff;
    display: flex;
    align-items: center;
    gap: 10px;
}
.umm-close {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    background: rgba(239,68,68,0.1);
    border: 1px solid rgba(239,68,68,0.2);
    color: #ef4444;
    font-size: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    border: none;
}
.umm-body {
    padding: 20px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 8px;
    flex: 1;
}
.umm-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    border-radius: 10px;
    color: #a1a1aa;
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
    transition: 0.2s;
}
.umm-link:hover, .umm-link.active {
    background: rgba(139,92,246,0.1);
    color: #8b5cf6;
}
.umm-action {
    padding: 20px;
    border-top: 1px solid rgba(255,255,255,0.05);
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.umm-btn {
    width: 100%;
    padding: 12px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    text-align: center;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    border: 1px solid transparent;
}
.umm-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.8);
    backdrop-filter: blur(4px);
    -webkit-backdrop-filter: blur(4px);
    z-index: 99999;
    display: none;
    opacity: 0;
    transition: opacity 0.3s;
}
.umm-overlay.show {
    display: block;
    opacity: 1;
}
html[data-theme="light"] #navbar {
    background: rgba(255,255,255,0.95);
    border-color: rgba(0,0,0,0.05);
}
html[data-theme="light"] .brand-text {
    color: #09090b;
}
html[data-theme="light"] .desktop-menu a {
    color: #52525b;
}
html[data-theme="light"] .desktop-menu a:hover, html[data-theme="light"] .desktop-menu a.active {
    color: #09090b;
    background: rgba(0,0,0,0.05);
}
html[data-theme="light"] .btn-login {
    color: #09090b;
    border-color: rgba(0,0,0,0.1);
}
html[data-theme="light"] .nav-user {
    border-color: rgba(0,0,0,0.05);
}
html[data-theme="light"] .nav-uname {
    color: #09090b;
}
html[data-theme="light"] .theme-toggle, html[data-theme="light"] #mobileToggle {
    color: #52525b;
    border-color: rgba(0,0,0,0.1);
}
html[data-theme="light"] .umm-wrap {
    background: #ffffff;
    border-color: rgba(0,0,0,0.1);
}
html[data-theme="light"] .umm-header, html[data-theme="light"] .umm-action {
    border-color: rgba(0,0,0,0.05);
}
html[data-theme="light"] .umm-brand {
    color: #09090b;
}
html[data-theme="light"] .umm-link {
    color: #52525b;
}
@media (max-width: 1080px) {
    .desktop-menu {
        display: none !important;
    }
    .nav-right .nav-btn {
        display: none !important;
    }
    .nav-user {
        display: none !important;
    }
    #mobileToggle {
        display: flex !important;
    }
}
@media (max-width: 480px) {
    .brand-text {
        max-width: 140px;
    }
}
</style>
</head>
<body>

<nav id="navbar">
    <div class="nav-inner">
        
        <a href="index.php" class="nav-brand">
            <div class="brand-icon"><i class="fas fa-gamepad"></i></div>
            <div class="brand-text"><?php echo sanitize($site_name); ?></div>
        </a>

        <div class="desktop-menu">
            <a href="index.php" class="<?php echo $current_page=='index'?'active':''; ?>">Anasayfa</a>
            <a href="magaza.php" class="<?php echo $current_page=='magaza'?'active':''; ?>">Mağaza</a>
            <a href="siralama.php" class="<?php echo $current_page=='siralama'?'active':''; ?>">Sıralama</a>
            <a href="oyunlar.php" class="<?php echo $current_page=='oyunlar'?'active':''; ?>">Oyunlar</a>
            <a href="kredi.php" class="<?php echo $current_page=='kredi'?'active':''; ?>"><i class="fas fa-crown" style="color:#f59e0b"></i> Kredi & VIP</a>
            <a href="destek.php" class="<?php echo $current_page=='destek'?'active':''; ?>">Destek</a>
            <a href="envanterim.php" class="<?php echo $current_page=='profil'?'active':''; ?>">Envanterim</a>
        </div>

        <div class="nav-right">
            <?php if ($logged_in_user): ?>
                <?php if (in_array($logged_in_user['role'], ['admin','owner'])): ?>
                <a href="admin.php" class="nav-btn" style="background:linear-gradient(135deg,#f59e0b,#d97706);color:#fff;border:none"><i class="fas fa-cog"></i></a>
                <?php endif; ?>
                <a href="profil.php" class="nav-user">
                    <div class="nav-avatar"><?php echo strtoupper($logged_in_user['username'][0]); ?></div>
                    <div>
                        <div class="nav-uname"><?php echo sanitize($logged_in_user['username']); ?></div>
                        <span class="nav-urole"><i class="fas fa-gamepad"></i> <?php echo sanitize(getMcUsername($logged_in_user)); ?></span>
                    </div>
                </a>
                <a href="cikis.php" class="nav-btn btn-login"><i class="fas fa-sign-out-alt"></i></a>
            <?php else: ?>
                <a href="giris.php" class="nav-btn btn-login">Giriş Yap</a>
                <a href="kayit.php" class="nav-btn btn-register">Kayıt Ol</a>
            <?php endif; ?>
            
            <button id="theme-toggle" class="theme-toggle"><i class="fas fa-moon"></i></button>
            <button id="mobileToggle" onclick="openMobNav()"><i class="fas fa-bars"></i></button>
        </div>
        
    </div>
</nav>

<div id="mobOverlay" class="umm-overlay" onclick="closeMobNav()"></div>

<div id="mobMenu" class="umm-wrap">
    <div class="umm-header">
        <div class="umm-brand"><i class="fas fa-gamepad"></i> <span><?php echo sanitize($site_name); ?></span></div>
        <button class="umm-close" onclick="closeMobNav()"><i class="fas fa-times"></i></button>
    </div>
    <div class="umm-body">
        <a href="index.php" class="umm-link <?php echo $current_page=='index'?'active':''; ?>"><i class="fas fa-home"></i> Anasayfa</a>
        <a href="magaza.php" class="umm-link <?php echo $current_page=='magaza'?'active':''; ?>"><i class="fas fa-store"></i> Mağaza</a>
        <a href="siralama.php" class="umm-link <?php echo $current_page=='siralama'?'active':''; ?>"><i class="fas fa-trophy"></i> Sıralama</a>
        <a href="oyunlar.php" class="umm-link <?php echo $current_page=='oyunlar'?'active':''; ?>"><i class="fas fa-gamepad"></i> Oyunlar</a>
        <a href="kredi.php" class="umm-link <?php echo $current_page=='kredi'?'active':''; ?>"><i class="fas fa-crown" style="color:#f59e0b"></i> Kredi & VIP</a>
        <a href="destek.php" class="umm-link <?php echo $current_page=='destek'?'active':''; ?>"><i class="fas fa-headset"></i> Destek</a>
        <a href="profil.php" class="umm-link <?php echo $current_page=='profil'?'active':''; ?>"><i class="fas fa-box-open"></i> Envanterim</a>
    </div>
    <div class="umm-action">
        <?php if ($logged_in_user): ?>
            <?php if (in_array($logged_in_user['role'], ['admin','owner'])): ?>
            <a href="admin.php" class="umm-btn" style="background:rgba(245,158,11,0.1); color:#f59e0b;"><i class="fas fa-cog"></i> Yönetim Paneli</a>
            <?php endif; ?>
            <a href="profil.php" class="umm-btn" style="background:rgba(99,102,241,0.1); color:#8b5cf6;"><i class="fas fa-user"></i> Profilim</a>
            <a href="cikis.php" class="umm-btn" style="background:rgba(239,68,68,0.1); color:#ef4444;"><i class="fas fa-sign-out-alt"></i> Çıkış Yap</a>
        <?php else: ?>
            <a href="giris.php" class="umm-btn" style="background:rgba(99,102,241,0.1); color:#8b5cf6;"><i class="fas fa-sign-in-alt"></i> Giriş Yap</a>
            <a href="kayit.php" class="umm-btn" style="background:rgba(16,185,129,0.1); color:#10b981;"><i class="fas fa-user-plus"></i> Kayıt Ol</a>
        <?php endif; ?>
    </div>
</div>

<script>
(function(){
    var h=document.documentElement,t=document.getElementById('theme-toggle');
    var saved=localStorage.getItem('theme')||'dark';
    h.setAttribute('data-theme',saved);
    if(t){t.querySelector('i').className=saved==='dark'?'fas fa-sun':'fas fa-moon';}
    if(t){t.addEventListener('click',function(){
        var n=h.getAttribute('data-theme')==='dark'?'light':'dark';
        h.setAttribute('data-theme',n);
        localStorage.setItem('theme',n);
        t.querySelector('i').className=n==='dark'?'fas fa-sun':'fas fa-moon';
    });}
})();

function openMobNav(){
    document.getElementById('mobMenu').classList.add('open');
    var ov = document.getElementById('mobOverlay');
    ov.style.display = 'block';
    setTimeout(function(){ ov.classList.add('show'); }, 10);
    document.body.style.overflow = 'hidden';
}
function closeMobNav(){
    document.getElementById('mobMenu').classList.remove('open');
    var ov = document.getElementById('mobOverlay');
    ov.classList.remove('show');
    setTimeout(function(){ ov.style.display = 'none'; }, 300);
    document.body.style.overflow = '';
}
</script>