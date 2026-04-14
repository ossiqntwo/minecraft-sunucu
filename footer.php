<footer class="footer">
<div class="container">
    <div class="footer-grid">

        <div class="footer-brand">
            <a href="index.php" class="nav-brand" style="display:inline-flex;margin-bottom:4px">
                <div class="brand-icon"><i class="fas fa-gamepad" style="color:#fff;font-size:18px"></i></div>
                <span style="font-family:'Unbounded',sans-serif;font-weight:700;font-size:15px"><?php echo sanitize($site_name); ?></span>
            </a>
            <p>Türkiye'nin en kaliteli Minecraft sunucu ağı. Survival, SkyBlock, PvP ve daha fazlası seni bekliyor.</p>
            <div class="footer-social">
                <?php foreach ($social_links as $sl): ?>
                <a href="<?php echo sanitize($sl['url']); ?>" target="_blank" title="<?php echo sanitize($sl['name']??''); ?>">
                    <i class="<?php echo sanitize($sl['icon_class']); ?>"></i>
                </a>
                <?php endforeach; ?>
                <a href="<?php echo sanitize($discord_link); ?>" target="_blank" title="Discord"><i class="fab fa-discord"></i></a>
            </div>
        </div>

        <div class="footer-col">
            <h4><i class="fas fa-link"></i> Sayfalar</h4>
            <a href="index.php"><i class="fas fa-home"></i> Anasayfa</a>
            <a href="magaza.php"><i class="fas fa-store"></i> Mağaza</a>
            <a href="siralama.php"><i class="fas fa-trophy"></i> Sıralama</a>
            <a href="oyunlar.php"><i class="fas fa-gamepad"></i> Oyunlar</a>
            <a href="indir.php"><i class="fas fa-download"></i> Launcher</a>
        </div>

        <div class="footer-col">
            <h4><i class="fas fa-user"></i> Hesap</h4>
            <a href="kayit.php"><i class="fas fa-user-plus"></i> Kayıt Ol</a>
            <a href="giris.php"><i class="fas fa-sign-in-alt"></i> Giriş Yap</a>
            <a href="kredi.php"><i class="fas fa-coins"></i> Kredi & VIP</a>
            <a href="profil.php"><i class="fas fa-id-card"></i> Profilim</a>
        </div>

        <div class="footer-col">
            <h4><i class="fas fa-headset"></i> Destek</h4>
            <a href="destek.php"><i class="fas fa-question-circle"></i> Destek Merkezi</a>
            <a href="<?php echo sanitize($discord_link); ?>" target="_blank"><i class="fab fa-discord"></i> Discord</a>
            <a href="#"><i class="fas fa-scroll"></i> Sunucu Kuralları</a>
            <a href="#"><i class="fas fa-shield-alt"></i> Gizlilik Politikası</a>
        </div>

    </div>

    <div class="footer-bottom">
        <div>
            <strong><?php echo sanitize($site_name); ?></strong> &copy; <?php echo date('Y'); ?> — Tüm hakları saklıdır.
            <span style="margin-left:10px;color:var(--text4);font-size:11px">Mojang Studios ile bağlantısı bulunmamaktadır.</span>
        </div>
        <div class="footer-badges">
            <span class="footer-badge"><i class="fas fa-lock" style="color:var(--green);font-size:10px"></i> SSL</span>
            <span class="footer-badge"><i class="fas fa-shield-alt" style="color:var(--accent);font-size:10px"></i> DDoS Koruma</span>
            <span class="footer-badge"><i class="fas fa-circle" style="color:var(--green);font-size:8px"></i> 7/24 Aktif</span>
        </div>
    </div>
</div>
</footer>

<div class="toast" id="toast"><i class="fas fa-check-circle"></i><span id="toastMsg"></span></div>

<script>
window.addEventListener('scroll',function(){
    document.getElementById('navbar').classList.toggle('scrolled',window.scrollY>30);
});
function showToast(m){
    var t=document.getElementById('toast');
    document.getElementById('toastMsg').textContent=m;
    t.classList.add('show');
    setTimeout(function(){t.classList.remove('show');},3200);
}
(function(){
    var obs=new IntersectionObserver(function(entries){
        entries.forEach(function(e){if(e.isIntersecting){e.target.classList.add('vis');obs.unobserve(e.target);}});
    },{threshold:.08});
    document.querySelectorAll('.reveal').forEach(function(el){obs.observe(el);});
})();
function animCount(el,target,dur){
    if(!el)return;
    dur=dur||1400;
    var s=0,step=target/((dur/1000)*60);
    (function tick(){
        s+=step;
        if(s>=target){el.textContent=target.toLocaleString('tr-TR');return;}
        el.textContent=Math.floor(s).toLocaleString('tr-TR');
        requestAnimationFrame(tick);
    })();
}
</script>
</body>
</html>
