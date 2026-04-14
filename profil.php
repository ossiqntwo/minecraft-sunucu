<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('giris.php');
}

$user = currentUser($db);
if (!$user) {
    redirect('giris.php');
}

$mc_name = getMcUsername($user);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_mc') {
        $new_mc = trim($_POST['mc_username'] ?? '');
        if ($new_mc && preg_match('/^[a-zA-Z0-9_]{3,16}$/', $new_mc)) {
            $check = $db->prepare("SELECT id FROM users WHERE mc_username = ? AND id != ?");
            $check->execute([$new_mc, $user['id']]);
            if ($check->rowCount() > 0) {
                $error = 'Bu Minecraft adı başka bir hesapta zaten kayıtlı.';
            } else {
                $db->prepare("UPDATE users SET mc_username = ? WHERE id = ?")->execute([$new_mc, $user['id']]);
                $success = 'Minecraft adınız güncellendi!';
                $user = currentUser($db);
                $mc_name = getMcUsername($user);
            }
        } else {
            $error = 'Geçerli bir Minecraft adı girin (3-16 karakter, harf/rakam/alt çizgi).';
        }
    }
    if ($_POST['action'] === 'update_password') {
        $old = $_POST['old_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if (!$old || !$new || !$confirm) {
            $error = 'Tüm şifre alanlarını doldurun.';
        } elseif ($new !== $confirm) {
            $error = 'Yeni şifreler eşleşmiyor.';
        } elseif (strlen($new) < 6) {
            $error = 'Yeni şifre en az 6 karakter olmalı.';
        } elseif (!password_verify($old, $user['password'])) {
            $error = 'Mevcut şifreniz yanlış.';
        } else {
            $db->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            $success = 'Şifreniz başarıyla güncellendi!';
        }
    }
}

try {
    $orders = $db->prepare("SELECT o.*, p.name as product_name FROM orders o LEFT JOIN products p ON p.id = o.product_id WHERE o.user_id = ? ORDER BY o.created_at DESC LIMIT 20");
    $orders->execute([$user['id']]);
    $order_list = $orders->fetchAll();
} catch (Exception $e) { $order_list = []; }

try {
    $tickets = $db->prepare("SELECT t.*, (SELECT COUNT(*) FROM ticket_messages WHERE ticket_id = t.id) as msg_count FROM tickets t WHERE t.user_id = ? ORDER BY t.updated_at DESC LIMIT 10");
    $tickets->execute([$user['id']]);
    $ticket_list = $tickets->fetchAll();
} catch (Exception $e) { $ticket_list = []; }

$kd = ($user['total_deaths'] ?? 0) > 0 ? round(($user['total_kills'] ?? 0) / $user['total_deaths'], 2) : ($user['total_kills'] ?? 0);
$play_hours = floor(($user['total_play_time'] ?? 0) / 60);

$role_labels = [
    'user' => ['Oyuncu', '#6b7280'],
    'vip'  => ['VIP', '#f59e0b'],
    'mvp'  => ['MVP', '#06b6d4'],
    'mvpplus' => ['MVP+', '#ec4899'],
    'moderator' => ['Moderatör', '#10b981'],
    'admin' => ['Admin', '#ef4444'],
    'owner' => ['Owner', '#a78bfa'],
];
$role_info = $role_labels[$user['role']] ?? ['Oyuncu', '#6b7280'];

$status_map = ['open' => 'Açık', 'in_progress' => 'İşlemde', 'waiting_reply' => 'Bekleniyor', 'resolved' => 'Çözüldü', 'closed' => 'Kapalı'];
$status_colors = ['open' => '#3b82f6', 'in_progress' => '#f59e0b', 'waiting_reply' => '#a855f7', 'resolved' => '#10b981', 'closed' => '#6b7280'];

$page_title = 'Profilim';
include 'header.php';
?>
<style>
@keyframes fadeUp{from{opacity:0;transform:translateY(24px)}to{opacity:1;transform:translateY(0)}}
@keyframes avatarPulse{0%,100%{box-shadow:0 0 0 0 rgba(99,102,241,.3)}70%{box-shadow:0 0 0 16px rgba(99,102,241,0)}}

.prof-wrap{max-width:1160px;margin:0 auto;padding:40px 24px 80px;animation:fadeUp .9s cubic-bezier(.16,1,.3,1)}

.prof-hero{
    position:relative;border-radius:28px;overflow:hidden;margin-bottom:32px;
    background:var(--card);border:1px solid var(--border);
    box-shadow:var(--sh2);
}
.prof-hero-bg{
    position:absolute;inset:0;
    background:radial-gradient(ellipse 80% 80% at 10% 50%,rgba(99,102,241,.12),transparent),
               radial-gradient(ellipse 60% 60% at 80% 20%,rgba(139,92,246,.08),transparent);
}
.prof-hero-inner{position:relative;z-index:1;padding:40px 48px;display:flex;align-items:center;gap:36px;flex-wrap:wrap}
.prof-avatar-wrap{position:relative;flex-shrink:0}
.prof-avatar{
    width:100px;height:100px;border-radius:24px;
    background:linear-gradient(135deg,var(--accent),var(--pink));
    display:flex;align-items:center;justify-content:center;
    font-family:'Unbounded',sans-serif;font-size:38px;font-weight:900;color:#fff;
    box-shadow:0 8px 32px rgba(99,102,241,.3);
    animation:avatarPulse 3s ease-in-out infinite;
}
.prof-avatar img{width:100%;height:100%;border-radius:24px;object-fit:cover}
.prof-online-dot{
    position:absolute;bottom:-4px;right:-4px;
    width:20px;height:20px;border-radius:50%;
    border:3px solid var(--card);
}
.prof-online-dot.on{background:var(--green);}
.prof-online-dot.off{background:var(--text4);}

.prof-info{flex:1;min-width:200px}
.prof-role{display:inline-flex;align-items:center;gap:6px;padding:4px 12px;border-radius:8px;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.6px;margin-bottom:10px;border:1px solid}
.prof-username{font-family:'Unbounded',sans-serif;font-size:28px;font-weight:800;line-height:1.1;margin-bottom:6px}
.prof-mc-tag{display:inline-flex;align-items:center;gap:7px;background:rgba(16,185,129,.08);border:1px solid rgba(16,185,129,.15);border-radius:10px;padding:6px 14px;font-size:13px;font-weight:700;color:var(--green);margin-bottom:14px}
.prof-meta{display:flex;align-items:center;gap:16px;font-size:12px;color:var(--text3);flex-wrap:wrap}
.prof-meta span{display:flex;align-items:center;gap:5px}

.prof-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:4px;margin-left:auto;background:rgba(0,0,0,.2);border-radius:20px;padding:4px;border:1px solid var(--border)}
html[data-theme="light"] .prof-stats{background:rgba(0,0,0,.04)}
.prof-stat{padding:20px 28px;text-align:center;border-radius:16px}
.prof-stat-num{font-family:'Unbounded',sans-serif;font-size:24px;font-weight:800;line-height:1;margin-bottom:5px}
.prof-stat-lbl{font-size:11px;color:var(--text3);font-weight:600;text-transform:uppercase;letter-spacing:.5px}

.prof-grid{display:grid;grid-template-columns:1fr 380px;gap:24px;align-items:start}
.prof-card{background:var(--card);border:1px solid var(--border);border-radius:22px;overflow:hidden;box-shadow:var(--sh)}
.prof-card-head{padding:20px 28px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:12px}
.prof-card-icon{width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:15px;flex-shrink:0}
.prof-card-title{font-size:14px;font-weight:800}
.prof-card-body{padding:24px 28px}

.tab-btns{display:flex;gap:6px;padding:6px;background:rgba(0,0,0,.2);border-radius:14px;margin-bottom:24px;border:1px solid var(--border)}
html[data-theme="light"] .tab-btns{background:rgba(0,0,0,.04)}
.tab-btn{flex:1;padding:10px;border-radius:10px;border:none;background:transparent;color:var(--text3);font-size:13px;font-weight:700;cursor:pointer;transition:all .25s;font-family:inherit}
.tab-btn.active{background:var(--card2);color:var(--text);box-shadow:0 2px 12px rgba(0,0,0,.2)}

.tab-panel{display:none}
.tab-panel.active{display:block}

.order-row{display:flex;align-items:center;gap:14px;padding:14px 0;border-bottom:1px solid var(--border)}
.order-row:last-child{border:none;padding-bottom:0}
.order-icon{width:40px;height:40px;border-radius:12px;background:rgba(99,102,241,.1);display:flex;align-items:center;justify-content:center;color:var(--accent);font-size:16px;flex-shrink:0}
.order-name{font-size:13px;font-weight:700;margin-bottom:3px}
.order-meta{font-size:11px;color:var(--text3)}
.order-price{margin-left:auto;font-size:13px;font-weight:800;color:var(--green)}
.order-status{font-size:10px;padding:3px 9px;border-radius:6px;font-weight:700;background:rgba(16,185,129,.1);color:var(--green);margin-top:3px;display:inline-block}

.ticket-row{padding:14px 0;border-bottom:1px solid var(--border);cursor:pointer;transition:all .2s}
.ticket-row:last-child{border:none;padding-bottom:0}
.ticket-row:hover{opacity:.8}
.ticket-num{font-size:10px;color:var(--text4);font-weight:700;letter-spacing:.5px;margin-bottom:4px}
.ticket-subj{font-size:13px;font-weight:700;margin-bottom:6px;line-height:1.4}
.ticket-meta{display:flex;align-items:center;gap:10px;font-size:11px;color:var(--text3)}
.ticket-status{padding:3px 9px;border-radius:6px;font-size:10px;font-weight:800;border:1px solid}

.form-label{display:block;font-size:12px;font-weight:700;color:var(--text3);margin-bottom:8px;text-transform:uppercase;letter-spacing:.5px}
.form-input{width:100%;padding:12px 16px;background:var(--bg2);border:1px solid var(--border);border-radius:12px;color:var(--text);font-size:14px;font-family:inherit;outline:none;transition:all .25s;box-sizing:border-box}
.form-input:focus{border-color:var(--accent);background:rgba(99,102,241,.05);box-shadow:0 0 0 3px rgba(99,102,241,.1)}
.form-group{margin-bottom:18px}
.form-btn{width:100%;padding:13px;background:linear-gradient(135deg,var(--accent),var(--accent2));border:none;border-radius:12px;color:#fff;font-size:14px;font-weight:800;cursor:pointer;transition:all .25s;font-family:inherit}
.form-btn:hover{transform:translateY(-2px);box-shadow:var(--sh-accent)}
.form-divider{height:1px;background:var(--border);margin:24px 0}
.form-section-title{font-size:13px;font-weight:800;color:var(--text2);margin-bottom:16px;display:flex;align-items:center;gap:8px}

.alert{padding:12px 16px;border-radius:12px;font-size:13px;font-weight:600;margin-bottom:20px;display:flex;align-items:center;gap:10px}
.alert-success{background:rgba(16,185,129,.1);color:var(--green);border:1px solid rgba(16,185,129,.2)}
.alert-error{background:rgba(239,68,68,.1);color:var(--red);border:1px solid rgba(239,68,68,.2)}

.empty-state{text-align:center;padding:40px 20px;color:var(--text3)}
.empty-state i{font-size:36px;margin-bottom:12px;opacity:.4;display:block}
.empty-state p{font-size:13px;line-height:1.6}

@media(max-width:1000px){.prof-grid{grid-template-columns:1fr}}
@media(max-width:768px){
    .prof-hero-inner{padding:28px 24px;gap:24px}
    .prof-stats{grid-template-columns:repeat(2,1fr);margin-left:0;width:100%}
    .prof-username{font-size:22px}
}
@media(max-width:480px){.prof-stat{padding:16px 12px}.prof-stat-num{font-size:20px}}
</style>

<div class="prof-wrap">

<?php if (!empty($success)): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= sanitize($success) ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= sanitize($error) ?></div>
<?php endif; ?>

<div class="prof-hero">
    <div class="prof-hero-bg"></div>
    <div class="prof-hero-inner">
        <div class="prof-avatar-wrap">
            <div class="prof-avatar">
                <img src="https://mc-heads.net/avatar/<?= sanitize($mc_name) ?>/100" alt="" onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                <span style="display:none;width:100%;height:100%;align-items:center;justify-content:center"><?= strtoupper($user['username'][0]) ?></span>
            </div>
            <div class="prof-online-dot <?= $user['is_online'] ? 'on' : 'off' ?>"></div>
        </div>

        <div class="prof-info">
            <div class="prof-role" style="color:<?= $role_info[1] ?>;background:<?= $role_info[1] ?>18;border-color:<?= $role_info[1] ?>30">
                <i class="fas fa-shield-alt" style="font-size:9px"></i> <?= $role_info[0] ?>
            </div>
            <div class="prof-username"><?= sanitize($user['username']) ?></div>
            <div class="prof-mc-tag">
                <i class="fas fa-gamepad" style="font-size:11px"></i>
                Minecraft: <strong><?= sanitize($mc_name) ?></strong>
            </div>
            <div class="prof-meta">
                <span><i class="fas fa-coins" style="color:var(--yellow)"></i> <?= number_format($user['credits'] ?? 0, 2) ?> Kredi</span>
                <span><i class="fas fa-calendar" style="color:var(--accent3)"></i> <?= date('d.m.Y', strtotime($user['created_at'])) ?></span>
                <span><i class="fas fa-circle" style="color:<?= $user['is_online'] ? 'var(--green)' : 'var(--text4)' ?>;font-size:8px"></i> <?= $user['is_online'] ? 'Çevrimiçi' : 'Çevrimdışı' ?></span>
            </div>
        </div>

        <div class="prof-stats">
            <div class="prof-stat">
                <div class="prof-stat-num" style="color:var(--red)"><?= number_format($user['total_kills'] ?? 0) ?></div>
                <div class="prof-stat-lbl">Kill</div>
            </div>
            <div class="prof-stat">
                <div class="prof-stat-num" style="color:var(--text3)"><?= number_format($user['total_deaths'] ?? 0) ?></div>
                <div class="prof-stat-lbl">Ölüm</div>
            </div>
            <div class="prof-stat">
                <div class="prof-stat-num" style="color:var(--cyan)"><?= $kd ?></div>
                <div class="prof-stat-lbl">K/D</div>
            </div>
            <div class="prof-stat">
                <div class="prof-stat-num" style="color:var(--green)"><?= $play_hours ?></div>
                <div class="prof-stat-lbl">Saat</div>
            </div>
        </div>
    </div>
</div>

<div class="prof-grid">

    <div>
        <div class="prof-card reveal">
            <div class="prof-card-head">
                <div class="prof-card-icon" style="background:rgba(99,102,241,.12);color:var(--accent)"><i class="fas fa-history"></i></div>
                <div class="prof-card-title">Aktivite</div>
            </div>
            <div class="prof-card-body">
                <div class="tab-btns">
                    <button class="tab-btn active" onclick="switchTab('orders',this)"><i class="fas fa-shopping-bag" style="margin-right:6px"></i>Siparişlerim</button>
                    <button class="tab-btn" onclick="switchTab('tickets',this)"><i class="fas fa-ticket-alt" style="margin-right:6px"></i>Destek Taleplerim</button>
                </div>

                <div class="tab-panel active" id="tab-orders">
                    <?php if (empty($order_list)): ?>
                    <div class="empty-state">
                        <i class="fas fa-box-open"></i>
                        <p>Henüz sipariş geçmişin yok.<br>Mağazayı keşfet!</p>
                        <a href="magaza.php" style="display:inline-flex;align-items:center;gap:7px;margin-top:16px;padding:10px 20px;background:rgba(99,102,241,.1);border:1px solid rgba(99,102,241,.2);border-radius:10px;font-size:13px;font-weight:700;color:var(--accent)">
                            <i class="fas fa-store"></i> Mağazaya Git
                        </a>
                    </div>
                    <?php else: ?>
                    <?php foreach ($order_list as $o): ?>
                    <div class="order-row">
                        <div class="order-icon"><i class="fas fa-box"></i></div>
                        <div>
                            <div class="order-name"><?= sanitize($o['product_name'] ?? 'Ürün #'.$o['product_id']) ?></div>
                            <div class="order-meta"><?= date('d.m.Y H:i', strtotime($o['created_at'])) ?></div>
                            <span class="order-status">Tamamlandı</span>
                        </div>
                        <div class="order-price"><?= number_format($o['price'], 2) ?> kr</div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="tab-panel" id="tab-tickets">
                    <?php if (empty($ticket_list)): ?>
                    <div class="empty-state">
                        <i class="fas fa-headset"></i>
                        <p>Açık destek talebin yok.<br>Sorun yaşıyorsan yardıma hazırız.</p>
                        <a href="destek.php" style="display:inline-flex;align-items:center;gap:7px;margin-top:16px;padding:10px 20px;background:rgba(99,102,241,.1);border:1px solid rgba(99,102,241,.2);border-radius:10px;font-size:13px;font-weight:700;color:var(--accent)">
                            <i class="fas fa-headset"></i> Destek Al
                        </a>
                    </div>
                    <?php else: ?>
                    <?php foreach ($ticket_list as $tk):
                        $sc = $status_colors[$tk['status']] ?? '#6b7280';
                    ?>
                    <div class="ticket-row" onclick="window.location.href='destek.php?ticket=<?= $tk['id'] ?>'">
                        <div class="ticket-num"><?= sanitize($tk['ticket_number'] ?? '#'.$tk['id']) ?></div>
                        <div class="ticket-subj"><?= sanitize($tk['subject']) ?></div>
                        <div class="ticket-meta">
                            <span class="ticket-status" style="color:<?= $sc ?>;background:<?= $sc ?>18;border-color:<?= $sc ?>30">
                                <?= $status_map[$tk['status']] ?? $tk['status'] ?>
                            </span>
                            <span><?= $tk['msg_count'] ?> mesaj</span>
                            <span><?= date('d.m.Y', strtotime($tk['updated_at'] ?? $tk['created_at'])) ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div style="display:flex;flex-direction:column;gap:20px">
        <div class="prof-card reveal rd1">
            <div class="prof-card-head">
                <div class="prof-card-icon" style="background:rgba(16,185,129,.1);color:var(--green)"><i class="fas fa-gamepad"></i></div>
                <div class="prof-card-title">Minecraft Adını Güncelle</div>
            </div>
            <div class="prof-card-body">
                <p style="font-size:12px;color:var(--text3);margin-bottom:16px;line-height:1.6;background:rgba(245,158,11,.07);border:1px solid rgba(245,158,11,.15);border-radius:10px;padding:10px 14px">
                    <i class="fas fa-exclamation-triangle" style="color:var(--yellow)"></i> Mağazadan aldığınız ürünler bu Minecraft adına teslim edilir. Değiştirmeden önce dikkatli olun.
                </p>
                <form method="POST">
                    <input type="hidden" name="action" value="update_mc">
                    <div class="form-group">
                        <label class="form-label">Mevcut MC Adınız</label>
                        <div style="padding:10px 16px;background:rgba(16,185,129,.06);border:1px solid rgba(16,185,129,.15);border-radius:12px;font-size:14px;font-weight:700;color:var(--green);display:flex;align-items:center;gap:8px">
                            <img src="https://mc-heads.net/avatar/<?= sanitize($mc_name) ?>/24" style="width:24px;height:24px;border-radius:6px" onerror="this.style.display='none'">
                            <?= sanitize($mc_name) ?>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Yeni MC Adı</label>
                        <input type="text" name="mc_username" class="form-input" placeholder="Yeni Minecraft adınız" maxlength="16" pattern="[a-zA-Z0-9_]+" required>
                    </div>
                    <button type="submit" class="form-btn"><i class="fas fa-save"></i> Güncelle</button>
                </form>
            </div>
        </div>

        <div class="prof-card reveal rd2">
            <div class="prof-card-head">
                <div class="prof-card-icon" style="background:rgba(139,92,246,.1);color:var(--accent2)"><i class="fas fa-lock"></i></div>
                <div class="prof-card-title">Şifre Değiştir</div>
            </div>
            <div class="prof-card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="update_password">
                    <div class="form-group">
                        <label class="form-label">Mevcut Şifre</label>
                        <input type="password" name="old_password" class="form-input" placeholder="••••••••" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Yeni Şifre</label>
                        <input type="password" name="new_password" class="form-input" placeholder="Min. 6 karakter" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Yeni Şifre Tekrar</label>
                        <input type="password" name="confirm_password" class="form-input" placeholder="••••••••" required>
                    </div>
                    <button type="submit" class="form-btn" style="background:linear-gradient(135deg,#7c3aed,#a855f7)"><i class="fas fa-key"></i> Şifreyi Değiştir</button>
                </form>
            </div>
        </div>

        <div class="prof-card reveal rd3">
            <div class="prof-card-head">
                <div class="prof-card-icon" style="background:rgba(239,68,68,.1);color:var(--red)"><i class="fas fa-info-circle"></i></div>
                <div class="prof-card-title">Hesap Bilgileri</div>
            </div>
            <div class="prof-card-body" style="display:flex;flex-direction:column;gap:12px">
                <?php
                $info_rows = [
                    ['fas fa-user', 'Kullanıcı Adı', $user['username'], 'var(--accent3)'],
                    ['fas fa-gamepad', 'MC Kullanıcı Adı', $mc_name, 'var(--green)'],
                    ['fas fa-envelope', 'E-Posta', $user['email'], 'var(--cyan)'],
                    ['fas fa-coins', 'Kredi Bakiyesi', number_format($user['credits'] ?? 0, 2).' kr', 'var(--yellow)'],
                    ['fas fa-shield-alt', 'Rol', $role_info[0], $role_info[1]],
                    ['fas fa-calendar-plus', 'Kayıt Tarihi', date('d.m.Y', strtotime($user['created_at'])), 'var(--text3)'],
                ];
                foreach ($info_rows as $row): ?>
                <div style="display:flex;align-items:center;gap:12px;padding:10px 14px;background:var(--bg2);border-radius:12px;border:1px solid var(--border)">
                    <i class="<?= $row[0] ?>" style="color:<?= $row[3] ?>;font-size:13px;width:16px;text-align:center"></i>
                    <span style="font-size:12px;color:var(--text3);font-weight:600;min-width:110px"><?= $row[1] ?></span>
                    <span style="font-size:13px;font-weight:700;color:<?= $row[3] ?>"><?= sanitize($row[2]) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

</div>
</div>

<script>
function switchTab(name, btn) {
    document.querySelectorAll('.tab-panel').forEach(function(p){ p.classList.remove('active'); });
    document.querySelectorAll('.tab-btn').forEach(function(b){ b.classList.remove('active'); });
    document.getElementById('tab-' + name).classList.add('active');
    btn.classList.add('active');
}
</script>

<?php include 'footer.php'; ?>
