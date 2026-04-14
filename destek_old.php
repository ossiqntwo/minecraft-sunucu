<?php
$page_title = 'Destek';
include 'header.php';

$stmt = $db->query("SELECT * FROM faq WHERE is_active = 1 ORDER BY sort_order ASC");
$faqs = $stmt->fetchAll();
?>

<style>
@keyframes dsFadeUp{from{opacity:0;transform:translateY(30px)}to{opacity:1;transform:translateY(0)}}
@keyframes dsGlow{0%,100%{box-shadow:0 0 40px rgba(99,102,241,.08)}50%{box-shadow:0 0 80px rgba(99,102,241,.18)}}
@keyframes dsFloat{0%,100%{transform:translateY(0)}50%{transform:translateY(-8px)}}
@keyframes dsRotate{from{transform:rotate(0)}to{transform:rotate(360deg)}}

.destek-wrap{padding:70px 0 110px;animation:dsFadeUp 1s cubic-bezier(.16,1,.3,1)}

.destek-hero{text-align:center;margin-bottom:60px;position:relative}

.destek-hero::before{
    content:'';
    position:absolute;
    top:-120px;
    left:50%;
    transform:translateX(-50%);
    width:800px;
    height:800px;
    background:radial-gradient(circle,rgba(99,102,241,.05),transparent 60%);
    pointer-events:none
}

.destek-badge{
    display:inline-flex;
    align-items:center;
    gap:8px;
    padding:8px 22px;
    background:rgba(99,102,241,.05);
    border:1px solid rgba(99,102,241,.1);
    border-radius:100px;
    font-size:12px;
    font-weight:600;
    color:#a5b4fc;
    margin-bottom:24px
}

.destek-badge img{width:14px;height:14px;border-radius:3px}

.destek-hero h1{
    font-size:46px;
    font-weight:900;
    letter-spacing:-1px;
    margin-bottom:14px
}

.destek-hero h1 span{
    background:linear-gradient(135deg,#818cf8,#a78bfa,#c084fc);
    -webkit-background-clip:text;
    -webkit-text-fill-color:transparent
}

.destek-hero p{
    font-size:16px;
    color:var(--text3);
    margin-bottom:24px
}

.destek-cards{
    display:grid;
    grid-template-columns:repeat(auto-fill,minmax(280px,1fr));
    gap:20px;
    margin-bottom:60px
}

.destek-card{
    position:relative;
    background:rgba(8,8,14,.75);
    backdrop-filter:blur(20px);
    border-radius:24px;
    border:1px solid rgba(255,255,255,.03);
    padding:36px 30px;
    transition:all .5s cubic-bezier(.16,1,.3,1);
    text-align:center;
    overflow:hidden
}

.destek-card::before{
    content:'';
    position:absolute;
    inset:0;
    border-radius:24px;
    padding:1px;
    background:linear-gradient(90deg,transparent,#6366f1,transparent);
    background-size:200% auto;
    -webkit-mask:linear-gradient(#000 0 0) content-box,linear-gradient(#000 0 0);
    -webkit-mask-composite:xor;
    mask-composite:exclude;
    animation:dsRotate 6s linear infinite;
    opacity:.1
}

.destek-card:hover{
    transform:translateY(-8px);
    box-shadow:0 25px 70px rgba(0,0,0,.25);
    animation:dsGlow 4s infinite
}

.destek-icon{
    width:64px;
    height:64px;
    margin:0 auto 18px;
    border-radius:18px;
    display:flex;
    align-items:center;
    justify-content:center;
    overflow:hidden;
    animation:dsFloat 5s ease-in-out infinite
}

.destek-icon img{width:32px;height:32px;border-radius:8px}

.destek-card:nth-child(1) .destek-icon{background:rgba(99,102,241,.07)}
.destek-card:nth-child(2) .destek-icon{background:rgba(16,185,129,.07)}
.destek-card:nth-child(3) .destek-icon{background:rgba(245,158,11,.07)}
.destek-card:nth-child(4) .destek-icon{background:rgba(236,72,153,.07)}

.destek-card h3{
    font-size:18px;
    font-weight:800;
    margin-bottom:8px
}

.destek-card p{
    font-size:13px;
    color:var(--text3);
    line-height:1.6;
    margin-bottom:18px
}

.destek-card a{
    display:inline-flex;
    align-items:center;
    gap:6px;
    font-size:13px;
    font-weight:600;
    color:#a5b4fc
}

.faq-section h2{
    font-size:28px;
    font-weight:900;
    margin-bottom:24px;
    text-align:center
}

.faq-list{
    display:flex;
    flex-direction:column;
    gap:10px
}

.faq-item{
    background:rgba(8,8,14,.65);
    backdrop-filter:blur(16px);
    border-radius:20px;
    border:1px solid rgba(255,255,255,.03);
    overflow:hidden;
    transition:all .4s
}

.faq-item.open{
    border-color:rgba(99,102,241,.15)
}

.faq-question{
    padding:20px 26px;
    cursor:pointer;
    display:flex;
    align-items:center;
    justify-content:space-between;
    font-size:14px;
    font-weight:700
}

.faq-question i{
    transition:transform .3s
}

.faq-item.open .faq-question i{
    transform:rotate(180deg)
}

.faq-answer{
    max-height:0;
    overflow:hidden;
    transition:max-height .4s cubic-bezier(.16,1,.3,1)
}

.faq-item.open .faq-answer{
    max-height:300px
}

.faq-answer-inner{
    padding:0 26px 20px;
    font-size:13px;
    color:var(--text3);
    line-height:1.7
}

@media(max-width:768px){
    .destek-hero h1{font-size:30px}
    .destek-cards{grid-template-columns:1fr}
}
</style>

<div class="container destek-wrap">

<div class="destek-hero">
    <div class="destek-badge">
        <img src="images/123.png">
        Destek Merkezi
    </div>
    <h1>Yardıma mı <span>İhtiyacın Var?</span></h1>
    <p>Size yardımcı olmak için buradayız. Aşağıdaki yöntemlerden biriyle bize ulaşabilirsiniz.</p>
</div>

<div class="destek-cards">

    <div class="destek-card">
        <div class="destek-icon"><img src="images/123.png"></div>
        <h3>Discord Destek</h3>
        <p>Discord sunucumuz üzerinden anlık destek alabilirsiniz.</p>
        <a href="<?php echo sanitize($discord_link); ?>" target="_blank"><i class="fab fa-discord"></i> Discord'a Katıl</a>
    </div>

    <div class="destek-card">
        <div class="destek-icon"><img src="images/123.png"></div>
        <h3>E-Posta</h3>
        <p>Detaylı sorunlar için e-posta yoluyla bizimle iletişime geçin.</p>
        <a href="mailto:destek@giyuwb.com.tr"><i class="fas fa-envelope"></i> Mail Gönder</a>
    </div>

    <div class="destek-card">
        <div class="destek-icon"><img src="images/123.png"></div>
        <h3>Ticket Sistemi</h3>
        <p>Giriş yaptıktan sonra özel destek talebi oluşturabilirsiniz.</p>
        <a href="giris.php"><i class="fas fa-ticket-alt"></i> Ticket Aç</a>
    </div>

    <div class="destek-card">
        <div class="destek-icon"><img src="images/123.png"></div>
        <h3>Kurallar</h3>
        <p>Sunucu kurallarını okuyarak olası sorunları önleyin.</p>
        <a href="#"><i class="fas fa-book"></i> Kuralları Gör</a>
    </div>

</div>

<div class="faq-section">
    <h2>Sık Sorulan Sorular</h2>

    <div class="faq-list">
        <?php foreach($faqs as $i=>$f): ?>
        <div class="faq-item" style="animation:dsFadeUp .7s <?php echo $i*0.05; ?>s both">
            <div class="faq-question" onclick="this.parentElement.classList.toggle('open')">
                <?php echo sanitize($f['question']); ?>
                <i class="fas fa-chevron-down"></i>
            </div>
            <div class="faq-answer">
                <div class="faq-answer-inner">
                    <?php echo sanitize($f['answer']); ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

</div>

<?php include 'footer.php'; ?>