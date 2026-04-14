<?php
ob_start();
require_once 'config.php';

if (!isLoggedIn()) {
    ob_end_clean();
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || isset($_GET['ajax']) || isset($_POST['ajax'])) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'e' => 'auth']);
    } else {
        redirect('giris.php');
    }
    exit;
}

$uid = (int)$_SESSION['user_id'];

if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || isset($_GET['ajax']) || isset($_POST['ajax'])) {
    ob_end_clean();
    header('Content-Type: application/json');

    if (isset($_GET['ajax']) && $_GET['ajax'] === 'poll') {
        $tid   = (int)($_GET['tid']   ?? 0);
        $after = (int)($_GET['after'] ?? 0);
        $chk   = $db->prepare("SELECT id FROM tickets WHERE id = ? AND user_id = ?");
        $chk->execute([$tid, $uid]);
        if (!$chk->fetch()) { echo '[]'; exit; }
        $s = $db->prepare("SELECT m.id, m.message, m.is_staff_reply, m.created_at, u.username
                            FROM ticket_messages m
                            LEFT JOIN users u ON u.id = m.user_id
                            WHERE m.ticket_id = ? AND m.id > ?
                            ORDER BY m.created_at ASC");
        $s->execute([$tid, $after]);
        echo json_encode($s->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }

    if (isset($_POST['ajax']) && $_POST['ajax'] === 'send') {
        $tid = (int)($_POST['tid'] ?? 0);
        $msg = trim($_POST['msg'] ?? '');
        if (!$tid || $msg === '') { echo json_encode(['ok' => false, 'e' => 'empty']); exit; }
        $chk = $db->prepare("SELECT id, status FROM tickets WHERE id = ? AND user_id = ?");
        $chk->execute([$tid, $uid]);
        $t = $chk->fetch();
        if (!$t)                                          { echo json_encode(['ok' => false, 'e' => 'notfound']); exit; }
        if (in_array($t['status'], ['resolved','closed'])) { echo json_encode(['ok' => false, 'e' => 'closed']); exit; }
        $db->prepare("INSERT INTO ticket_messages (ticket_id, user_id, message, is_staff_reply) VALUES (?, ?, ?, 0)")
           ->execute([$tid, $uid, $msg]);
        $nid = (int)$db->lastInsertId();
        $db->prepare("UPDATE tickets SET status = 'open', updated_at = NOW() WHERE id = ?")->execute([$tid]);
        echo json_encode(['ok' => true, 'id' => $nid]);
        exit;
    }

    echo json_encode(['ok' => false, 'e' => 'unknown']);
    exit;
}

if (isset($_GET['modal'])) {
    ob_end_clean();
    $tid = (int)$_GET['modal'];
    $st  = $db->prepare("SELECT t.*, u.username FROM tickets t JOIN users u ON t.user_id = u.id WHERE t.id = ? AND t.user_id = ?");
    $st->execute([$tid, $uid]);
    $tk = $st->fetch();
    if (!$tk) { echo '<p style="color:#ef4444;padding:40px;text-align:center;font-family:\'DM Sans\',sans-serif;font-weight:700;">Talep bulunamadı.</p>'; exit; }

    $ms = $db->prepare("SELECT m.id, m.message, m.is_staff_reply, m.created_at, u.username
                         FROM ticket_messages m
                         LEFT JOIN users u ON m.user_id = u.id
                         WHERE m.ticket_id = ? ORDER BY m.created_at ASC");
    $ms->execute([$tid]);
    $msgs    = $ms->fetchAll();
    $last_id = !empty($msgs) ? (int)end($msgs)['id'] : 0;
    $closed  = in_array($tk['status'], ['resolved','closed']);

    $slabels = ['open' => 'Açık', 'in_progress' => 'İşlemde', 'waiting_reply' => 'Bekleniyor', 'resolved' => 'Çözüldü', 'closed' => 'Kapalı'];
    $scolors = ['open' => '#3b82f6', 'in_progress' => '#f59e0b', 'waiting_reply' => '#a855f7', 'resolved' => '#10b981', 'closed' => '#71717a'];
    $sc      = $scolors[$tk['status']] ?? '#71717a';

    $js_uname = json_encode(htmlspecialchars($tk['username'], ENT_QUOTES));
    $js_tid   = (int)$tid;
    $js_last  = (int)$last_id;
    ?><!DOCTYPE html><html lang="tr"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@700;800;900&family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700;9..40,800&display=swap');
*{box-sizing:border-box;margin:0;padding:0}
.mw{display:flex;flex-direction:column;height:85vh;max-height:800px;background:var(--ix-card-solid,#18181b);border-radius:28px;overflow:hidden;font-family:'DM Sans',sans-serif;border:1px solid var(--ix-border,#27272a)}
.mh{padding:24px 30px;background:var(--ix-card,#161618);border-bottom:1px solid var(--ix-border,#27272a);flex-shrink:0;display:flex;align-items:center;gap:16px}
.mh-icon{width:48px;height:48px;border-radius:16px;background:rgba(99,102,241,0.1);color:#818cf8;border:1px solid rgba(99,102,241,0.2);display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0}
.mh-info{flex:1;min-width:0}
.mh-num{font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#818cf8;font-weight:800;margin-bottom:4px;font-family:'Syne',sans-serif}
.mh-title{font-size:16px;font-weight:800;color:var(--ix-text,#fff);line-height:1.3;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-family:'Syne',sans-serif}
.mh-status{display:inline-flex;align-items:center;gap:6px;padding:4px 12px;border-radius:100px;font-size:11px;font-weight:800;border:1px solid;margin-top:8px}
.mh-close{width:40px;height:40px;border-radius:14px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);color:var(--ix-text-sec,#a1a1aa);cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all .3s;flex-shrink:0;font-size:18px}
.mh-close:hover{background:rgba(239,68,68,.1);border-color:rgba(239,68,68,.2);color:#ef4444}
.ca{flex:1;overflow-y:auto;padding:30px;display:flex;flex-direction:column;gap:20px;scroll-behavior:smooth}
.ca::-webkit-scrollbar{width:4px}
.ca::-webkit-scrollbar-thumb{background:var(--ix-border,#27272a);border-radius:4px}
.mr{display:flex;gap:14px;animation:mi .3s ease both}
@keyframes mi{from{opacity:0;transform:translateY(15px)}to{opacity:1;transform:none}}
.mr.mine{flex-direction:row-reverse}
.av{width:40px;height:40px;border-radius:14px;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:900;font-family:'Syne',sans-serif}
.mr.staff .av{background:rgba(245,158,11,0.1);color:#f59e0b;border:1px solid rgba(245,158,11,0.2)}
.mr.mine .av{background:rgba(99,102,241,0.1);color:#818cf8;border:1px solid rgba(99,102,241,0.2)}
.mc{display:flex;flex-direction:column;gap:6px;max-width:75%}
.mr.mine .mc{align-items:flex-end}
.mn{font-size:11px;font-weight:800;padding:0 4px;font-family:'Syne',sans-serif;text-transform:uppercase;letter-spacing:0.5px}
.mr.staff .mn{color:#f59e0b}
.mr.mine .mn{color:#818cf8}
.mb{padding:14px 18px;font-size:14px;line-height:1.6;word-break:break-word;white-space:pre-wrap;font-weight:500}
.mr.staff .mb{background:var(--ix-bg,#09090b);border:1px solid var(--ix-border,#27272a);color:var(--ix-text,#fff);border-radius:18px 18px 18px 6px}
.mr.mine .mb{background:var(--ix-primary,#3b82f6);color:#fff;border-radius:18px 18px 6px 18px;box-shadow:0 10px 25px rgba(59,130,246,0.3)}
.mt{font-size:11px;color:var(--ix-text-dim,#71717a);padding:0 4px;font-weight:600}
.ce{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:12px;color:var(--ix-text-dim,#71717a);text-align:center;padding:40px}
.ce i{font-size:48px;opacity:.3;margin-bottom:8px}
.ce p{font-size:14px;line-height:1.6;font-weight:500}
.ia{padding:20px 30px;border-top:1px solid var(--ix-border,#27272a);background:var(--ix-card,#161618);flex-shrink:0}
.ib{display:flex;gap:14px;align-items:flex-end;background:var(--ix-bg,#09090b);border:1px solid var(--ix-border,#27272a);border-radius:20px;padding:12px 16px;transition:all .3s}
.ib.focused{border-color:var(--ix-primary,#3b82f6);box-shadow:0 0 0 4px rgba(59,130,246,0.15)}
.ta{flex:1;background:none;border:none;outline:none;color:var(--ix-text,#fff);font-size:14px;font-family:inherit;font-weight:500;resize:none;line-height:1.55;max-height:120px;min-height:24px;padding:4px 0}
.ta::placeholder{color:var(--ix-text-dim,#71717a)}
.sb2{width:44px;height:44px;border-radius:14px;background:var(--ix-primary,#3b82f6);border:none;color:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;flex-shrink:0;transition:all .3s;box-shadow:0 10px 20px rgba(59,130,246,0.3);font-size:16px}
.sb2:hover:not(:disabled){transform:translateY(-2px);box-shadow:0 15px 25px rgba(59,130,246,0.4)}
.sb2:disabled{background:var(--ix-border,#27272a);color:var(--ix-text-dim,#71717a);cursor:not-allowed;box-shadow:none;transform:none}
.cb{padding:20px 30px;text-align:center;font-size:13px;font-weight:700;color:var(--ix-text-dim,#71717a);background:var(--ix-card,#161618);border-top:1px solid var(--ix-border,#27272a);display:flex;align-items:center;justify-content:center;gap:10px}
</style>
<div class="mw">
  <div class="mh">
    <div class="mh-icon"><i class="fas fa-headset"></i></div>
    <div class="mh-info">
      <div class="mh-num"><?= sanitize($tk['ticket_number']) ?></div>
      <div class="mh-title"><?= sanitize($tk['subject']) ?></div>
      <div class="mh-status" style="background:<?= $sc ?>18;color:<?= $sc ?>;border-color:<?= $sc ?>30">
        <i class="fas fa-circle" style="font-size:6px"></i> <?= $slabels[$tk['status']] ?? $tk['status'] ?>
      </div>
    </div>
    <button class="mh-close" id="mcbtn" title="Kapat"><i class="fas fa-times"></i></button>
  </div>

  <div class="ca" id="ca">
    <?php if (empty($msgs)): ?>
    <div class="ce"><i class="fas fa-comments"></i><p>Henüz mesaj yok.<br>İlk mesajı sen gönder!</p></div>
    <?php else: foreach ($msgs as $m):
      $sf   = (int)$m['is_staff_reply'];
      $init = strtoupper(mb_substr($m['username'] ?? 'U', 0, 1));
      $cls  = $sf ? 'staff' : 'mine';
    ?>
    <div class="mr <?= $cls ?>" data-id="<?= (int)$m['id'] ?>">
      <div class="av"><?= $init ?></div>
      <div class="mc">
        <div class="mn"><?= sanitize($m['username'] ?? '') ?><?= $sf ? ' <i class="fas fa-shield-alt" style="font-size:10px;margin-left:4px;"></i>' : '' ?></div>
        <div class="mb"><?= nl2br(sanitize($m['message'])) ?></div>
        <div class="mt"><?= date('d.m H:i', strtotime($m['created_at'])) ?></div>
      </div>
    </div>
    <?php endforeach; endif; ?>
  </div>

  <?php if (!$closed): ?>
  <div class="ia">
    <div class="ib" id="ib">
      <textarea class="ta" id="ta" rows="1" placeholder="Mesajınızı yazın... (Enter = Gönder)"
        onfocus="document.getElementById('ib').classList.add('focused')"
        onblur="document.getElementById('ib').classList.remove('focused')"
        oninput="this.style.height='auto';this.style.height=Math.min(this.scrollHeight,120)+'px'"></textarea>
      <button class="sb2" id="sbtn" title="Gönder"><i class="fas fa-paper-plane"></i></button>
    </div>
  </div>
  <?php else: ?>
  <div class="cb"><i class="fas fa-lock"></i> Bu talep kapatılmış. Yeni mesaj gönderilemez.</div>
  <?php endif; ?>
</div>

<script>
(function(){
  var TID    = <?= $js_tid ?>;
  var lastId = <?= $js_last ?>;
  var UNAME  = <?= $js_uname ?>;
  var busy   = false;
  var ptimer = null;

  function esc(s){ return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
  function escNl(s){ return esc(s).replace(/\n/g,'<br>'); }

  function appendMsg(id, text, cls, who, ts){
    var area = document.getElementById('ca');
    if (!area) return;
    var emp = area.querySelector('.ce');
    if (emp) emp.remove();
    if (area.querySelector('[data-id="'+id+'"]')) return;
    var bot = area.scrollHeight - area.scrollTop - area.clientHeight < 160;
    var init = (who||'U').replace(/ <i.*/,'').charAt(0).toUpperCase();
    var d = document.createElement('div');
    d.className = 'mr ' + cls;
    d.dataset.id = id;
    d.innerHTML = '<div class="av">'+init+'</div><div class="mc"><div class="mn">'+who+'</div><div class="mb">'+escNl(text)+'</div><div class="mt">'+esc(ts)+'</div></div>';
    area.appendChild(d);
    lastId = Math.max(lastId, parseInt(id)||0);
    if (bot) area.scrollTo({top:area.scrollHeight,behavior:'smooth'});
  }

  function doSend(){
    var ta  = document.getElementById('ta');
    var btn = document.getElementById('sbtn');
    if (!ta || busy) return;
    var text = ta.value.trim();
    if (!text) return;
    busy = true;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

    var fd = new FormData();
    fd.append('ajax','send'); fd.append('tid',TID); fd.append('msg',text);

    fetch('destek.php', {method:'POST', body:fd, headers:{'X-Requested-With':'XMLHttpRequest'}})
      .then(function(r){ if(!r.ok) throw new Error('HTTP '+r.status); return r.json(); })
      .then(function(d){
        if(d.ok){
          var now = new Date();
          var ts  = now.getHours().toString().padStart(2,'0')+':'+now.getMinutes().toString().padStart(2,'0');
          appendMsg(d.id, text, 'mine', esc(UNAME), ts);
          ta.value = ''; ta.style.height = 'auto';
        } else {
          if(d.e === 'closed') alert('Bu talep kapalı.');
          else alert('Mesaj gönderilemedi: '+d.e);
        }
      })
      .catch(function(e){ alert('Bağlantı hatası: '+e.message); })
      .finally(function(){ busy=false; btn.disabled=false; btn.innerHTML='<i class="fas fa-paper-plane"></i>'; if(ta) ta.focus(); });
  }

  function doPoll(){
    fetch('destek.php?ajax=poll&tid='+TID+'&after='+lastId, {headers:{'X-Requested-With':'XMLHttpRequest'}})
      .then(function(r){ return r.json(); })
      .then(function(msgs){
        msgs.forEach(function(m){
          var sf  = parseInt(m.is_staff_reply);
          var who = esc(m.username||'?') + (sf?' <i class="fas fa-shield-alt" style="font-size:10px;margin-left:4px;"></i>':'');
          var d   = new Date((m.created_at||'').replace(' ','T'));
          var ts  = d.toLocaleTimeString('tr-TR',{hour:'2-digit',minute:'2-digit'});
          appendMsg(m.id, m.message, sf?'staff':'mine', who, ts);
        });
      })
      .catch(function(){});
  }

  var sbtn = document.getElementById('sbtn');
  var ta   = document.getElementById('ta');
  if(sbtn) sbtn.addEventListener('click', doSend);
  if(ta) ta.addEventListener('keydown', function(e){
    if(e.key==='Enter' && !e.shiftKey){ e.preventDefault(); doSend(); }
  });

  document.getElementById('mcbtn').addEventListener('click', function(){
    if(window.DESTEK_CLOSE) window.DESTEK_CLOSE();
  });

  setTimeout(function(){ var a=document.getElementById('ca'); if(a) a.scrollTo({top:a.scrollHeight,behavior:'instant'}); },50);

  <?php if (!$closed): ?>
  ptimer = setInterval(doPoll, 3500);
  <?php endif; ?>

  window.DESTEK_STOP_POLL = function(){ if(ptimer){ clearInterval(ptimer); ptimer=null; } };
})();
</script>
</body></html>
<?php
    exit;
}

$form_err = ''; $form_ok = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_ticket'])) {
    $subject  = trim($_POST['subject']  ?? '');
    $category = trim($_POST['category'] ?? 'genel');
    $priority = trim($_POST['priority'] ?? 'medium');
    $message  = trim($_POST['message']  ?? '');

    $valid_cats  = ['genel','teknik','odeme','hile_rapor','ban_itiraz','oneri','bug'];
    $valid_prios = ['low','medium','high','critical'];
    if (!in_array($category, $valid_cats))  $category = 'genel';
    if (!in_array($priority, $valid_prios)) $priority = 'medium';

    if ($subject === '' || $message === '') {
        $form_err = 'Konu ve mesaj alanları zorunludur.';
    } else {
        $tnum = 'TKT-' . strtoupper(substr(uniqid(), 0, 8));
        $ins  = $db->prepare("INSERT INTO tickets (ticket_number, user_id, category, priority, subject, status) VALUES (?, ?, ?, ?, ?, 'open')");
        $ins->execute([$tnum, $uid, $category, $priority, $subject]);
        $tid_new = (int)$db->lastInsertId();
        $db->prepare("INSERT INTO ticket_messages (ticket_id, user_id, message, is_staff_reply) VALUES (?, ?, ?, 0)")
           ->execute([$tid_new, $uid, $message]);
        $form_ok = "Talebiniz başarıyla oluşturuldu! Destek numarası: #{$tnum}";
    }
}

$tstmt = $db->prepare("
    SELECT t.*,
           (SELECT COUNT(*) FROM ticket_messages WHERE ticket_id = t.id) AS msg_count,
           (SELECT is_staff_reply FROM ticket_messages WHERE ticket_id = t.id ORDER BY created_at DESC LIMIT 1) AS last_is_staff
    FROM tickets t
    WHERE t.user_id = ?
    ORDER BY t.updated_at DESC
");
$tstmt->execute([$uid]);
$tickets  = $tstmt->fetchAll();
$t_total  = count($tickets);
$t_open   = count(array_filter($tickets, fn($t) => $t['status'] === 'open'));
$t_solved = count(array_filter($tickets, fn($t) => in_array($t['status'], ['resolved','closed'])));

$cat_info = [
    'genel'      => ['fas fa-comments',      '#6366f1', 'Genel'],
    'teknik'     => ['fas fa-wrench',         '#06b6d4', 'Teknik Sorun'],
    'odeme'      => ['fas fa-credit-card',    '#10b981', 'Ödeme'],
    'hile_rapor' => ['fas fa-exclamation-triangle', '#ef4444', 'Hile Raporu'],
    'ban_itiraz' => ['fas fa-gavel',          '#f59e0b', 'Ban İtirazı'],
    'oneri'      => ['fas fa-lightbulb',      '#a78bfa', 'Öneri'],
    'bug'        => ['fas fa-bug',            '#ec4899', 'Bug Raporu'],
];
$status_labels = ['open'=>'Açık','in_progress'=>'İşlemde','waiting_reply'=>'Bekleniyor','resolved'=>'Çözüldü','closed'=>'Kapalı'];
$status_colors = ['open'=>'#3b82f6','in_progress'=>'#f59e0b','waiting_reply'=>'#a855f7','resolved'=>'#10b981','closed'=>'#71717a'];

$page_title = 'Destek Merkezi';
ob_end_flush();
include 'header.php';
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@700;800;900&family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700;9..40,800&display=swap');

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
    --glass-shine: linear-gradient(135deg, rgba(255,255,255,0.8) 0%, transparent 100%);
    --shadow-color: rgba(0, 0, 0, 0.05);
}

body { background-color: var(--ix-bg); transition: background-color 0.3s ease; margin: 0; padding: 0; }

.ix-container { font-family: 'DM Sans', sans-serif; -webkit-font-smoothing: antialiased; max-width: 1200px; margin: 0 auto; padding: 40px 20px; color: var(--ix-text); }
.ix-syne { font-family: 'Syne', sans-serif; letter-spacing: -0.02em; }

@keyframes ixFadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
@keyframes textShine { 0% { background-position: 0% center; } 100% { background-position: 200% center; } }
@keyframes ndPulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.4; } }

.page-spacer { height: 100px; width: 100%; }

.ix-hero { text-align: center; padding: 50px 20px; margin-bottom: 40px; position: relative; animation: ixFadeUp 0.8s ease-out; }
.ix-hero::before { content: ''; position: absolute; top: -50px; left: 50%; transform: translateX(-50%); width: 600px; height: 300px; background: radial-gradient(circle, rgba(59, 130, 246, 0.15), transparent 70%); z-index: -1; pointer-events: none; filter: blur(40px); }

.ix-hero-tag { display: inline-flex; align-items: center; gap: 8px; padding: 6px 16px; background: rgba(59, 130, 246, 0.1); border: 1px solid rgba(59, 130, 246, 0.2); border-radius: 100px; color: var(--ix-primary); font-size: 12px; font-weight: 800; margin-bottom: 16px; text-transform: uppercase; letter-spacing: 1px; }
.ix-hero h1 { font-size: clamp(36px, 5vw, 52px); font-weight: 900; line-height: 1.1; margin-bottom: 12px; color: var(--ix-text); }
.ix-text-grad { background: linear-gradient(135deg, #8b5cf6, #3b82f6, #ec4899, #8b5cf6); background-size: 300% auto; -webkit-background-clip: text; -webkit-text-fill-color: transparent; animation: textShine 6s linear infinite; }
.ix-hero p { font-size: 15px; color: var(--ix-text-sec); max-width: 500px; margin: 0 auto; line-height: 1.6; font-weight: 500; }

.ds-stats { display: flex; gap: 16px; justify-content: center; flex-wrap: wrap; margin-bottom: 40px; animation: ixFadeUp 0.8s 0.1s both; }
.ds-stat { background: var(--ix-card); border: 1px solid var(--ix-border); border-radius: 20px; padding: 20px 32px; text-align: center; transition: all 0.3s; backdrop-filter: blur(10px); }
.ds-stat:hover { transform: translateY(-4px); border-color: var(--ix-border-hover); box-shadow: 0 15px 30px var(--shadow-color); background: var(--ix-card-hover); }
.ds-stat-n { font-family: 'Syne', sans-serif; font-size: 32px; font-weight: 900; color: var(--ix-text); line-height: 1; margin-bottom: 6px; }
.ds-stat-l { font-size: 12px; font-weight: 700; color: var(--ix-text-sec); text-transform: uppercase; letter-spacing: 1px; }

.ds-grid { display: grid; grid-template-columns: 1fr 1.5fr; gap: 30px; animation: ixFadeUp 0.8s 0.2s both; }

.ix-card { background: var(--ix-card); border: 1px solid var(--ix-border); border-radius: 32px; overflow: hidden; backdrop-filter: blur(20px); }
.ix-ch { padding: 24px 30px; border-bottom: 1px solid var(--ix-border); display: flex; align-items: center; gap: 14px; background: rgba(255,255,255,0.01); }
.ix-chi { width: 44px; height: 44px; border-radius: 14px; background: rgba(59, 130, 246, 0.1); display: flex; align-items: center; justify-content: center; font-size: 18px; color: var(--ix-primary); flex-shrink: 0; border: 1px solid rgba(59, 130, 246, 0.2); }
.ix-ct { font-size: 18px; font-weight: 800; font-family: 'Syne', sans-serif; color: var(--ix-text); }
.ix-cb { padding: 30px; }

.f-label { display: block; font-size: 12px; font-weight: 800; color: var(--ix-text-sec); margin-bottom: 10px; text-transform: uppercase; letter-spacing: 0.5px; }
.fg2 { margin-bottom: 20px; }
.fi2, .fs2, .fta2 { width: 100%; padding: 14px 18px; background: var(--ix-bg); border: 1px solid var(--ix-border); border-radius: 16px; color: var(--ix-text); font-size: 14px; font-family: inherit; font-weight: 500; outline: none; transition: all 0.3s; box-sizing: border-box; }
.fi2:focus, .fs2:focus, .fta2:focus { border-color: var(--ix-primary); box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.15); background: var(--ix-card-hover); }
.fta2 { resize: vertical; min-height: 120px; line-height: 1.6; }
.fs2 option { background: var(--ix-card-solid); color: var(--ix-text); }

.prio-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 20px; }
.prio-btn { padding: 12px 6px; border-radius: 14px; border: 1px solid var(--ix-border); background: var(--ix-bg); color: var(--ix-text-sec); font-size: 12px; font-weight: 800; cursor: pointer; transition: all 0.3s; text-transform: uppercase; font-family: inherit; text-align: center; }
.prio-btn:hover { border-color: var(--ix-border-hover); color: var(--ix-text); background: var(--ix-card-hover); }
.prio-btn.active { background: rgba(59, 130, 246, 0.1); border-color: rgba(59, 130, 246, 0.4); color: var(--ix-primary); }

.sub-btn { width: 100%; padding: 16px; border: none; border-radius: 16px; background: var(--ix-primary); color: #fff; font-size: 15px; font-weight: 800; cursor: pointer; transition: all 0.3s; font-family: inherit; display: flex; align-items: center; justify-content: center; gap: 10px; box-shadow: 0 10px 20px rgba(59, 130, 246, 0.2); }
.sub-btn:hover { transform: translateY(-3px); box-shadow: 0 15px 30px rgba(59, 130, 246, 0.3); background: #2563eb; }

.al { display: flex; align-items: center; gap: 12px; padding: 16px 20px; border-radius: 16px; margin-bottom: 24px; font-size: 14px; font-weight: 700; border: 1px solid; }
.al-ok { background: rgba(16, 185, 129, 0.1); color: var(--ix-success); border-color: rgba(16, 185, 129, 0.2); }
.al-err { background: rgba(239, 68, 68, 0.1); color: var(--ix-danger); border-color: rgba(239, 68, 68, 0.2); }

.tkt-list { max-height: 640px; overflow-y: auto; padding: 10px; }
.tkt-list::-webkit-scrollbar { width: 4px; }
.tkt-list::-webkit-scrollbar-thumb { background: var(--ix-border); border-radius: 4px; }
.tki { padding: 20px 24px; background: var(--ix-card-solid); border: 1px solid var(--ix-border); border-radius: 20px; cursor: pointer; transition: all 0.3s; position: relative; margin-bottom: 12px; }
.tki:hover { border-color: var(--ix-border-hover); transform: translateY(-2px); box-shadow: 0 10px 20px var(--shadow-color); background: var(--ix-card-hover); }
.tki.new { border-color: rgba(239, 68, 68, 0.3); background: rgba(239, 68, 68, 0.02); }

.tki-top { display: flex; align-items: flex-start; gap: 16px; margin-bottom: 12px; }
.tki-icon { width: 44px; height: 44px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 18px; flex-shrink: 0; border: 1px solid rgba(255,255,255,0.05); }
.tki-body { flex: 1; min-width: 0; }
.tki-subj { font-size: 15px; font-weight: 800; color: var(--ix-text); line-height: 1.4; margin-bottom: 8px; display: flex; align-items: center; gap: 8px; font-family: 'Syne', sans-serif; }
.ndot { width: 8px; height: 8px; border-radius: 50%; background: var(--ix-danger); box-shadow: 0 0 10px var(--ix-danger); flex-shrink: 0; animation: ndPulse 1.5s infinite; }

.tki-meta { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.tki-num { font-size: 11px; font-weight: 800; color: var(--ix-text-sec); background: var(--ix-bg); padding: 4px 10px; border-radius: 8px; font-family: monospace; border: 1px solid var(--ix-border); }
.tki-badge { font-size: 11px; font-weight: 800; padding: 4px 10px; border-radius: 8px; border: 1px solid; }
.tki-msg { font-size: 12px; color: var(--ix-text-dim); display: flex; align-items: center; gap: 6px; margin-left: auto; font-weight: 700; }

.ds-empty { text-align: center; padding: 80px 20px; color: var(--ix-text-dim); }
.ds-empty i { font-size: 56px; opacity: 0.3; margin-bottom: 16px; display: block; }
.ds-empty h4 { font-size: 18px; color: var(--ix-text); font-weight: 800; margin-bottom: 8px; font-family: 'Syne', sans-serif; }
.ds-empty p { font-size: 14px; line-height: 1.6; }

.modal-bg { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.8); backdrop-filter: blur(12px); z-index: 99999; align-items: center; justify-content: center; padding: 20px; opacity: 0; transition: opacity 0.3s; }
.modal-bg.open { display: flex; opacity: 1; }
.modal-box { width: 100%; max-width: 700px; border-radius: 28px; overflow: hidden; box-shadow: 0 40px 100px rgba(0,0,0,0.8); background: var(--ix-card-solid); border: 1px solid var(--ix-border-hover); transform: translateY(20px); transition: transform 0.3s; }
.modal-bg.open .modal-box { transform: translateY(0); }

@media(max-width: 992px) { .ds-grid { grid-template-columns: 1fr; } }
@media(max-width: 600px) {
    .ds-hero { padding: 40px 20px; }
    .ds-hero h1 { font-size: 32px; }
    .prio-grid { grid-template-columns: repeat(2, 1fr); }
    .ix-cb { padding: 20px; }
    .tki { padding: 16px; }
    .modal-bg { padding: 10px; }
}
</style>

<div class="page-spacer"></div>

<div class="ix-container">

    <div class="ix-hero">
        <div class="ix-hero-tag"><i class="fas fa-headset"></i> Destek Merkezi</div>
        <h1 class="ix-syne">Sorunlarını <span class="ix-text-grad">Çözelim</span></h1>
        <p>Hesabınla, ödemelerle veya oyunla ilgili her türlü sorunu bize ilet. Destek ekibimiz en kısa sürede seninle iletişime geçecektir.</p>
    </div>

    <div class="ds-stats">
        <div class="ds-stat"><div class="ds-stat-n"><?= $t_total ?></div><div class="ds-stat-l">Toplam Talep</div></div>
        <div class="ds-stat"><div class="ds-stat-n" style="color:var(--ix-primary)"><?= $t_open ?></div><div class="ds-stat-l">Açık Talep</div></div>
        <div class="ds-stat"><div class="ds-stat-n" style="color:var(--ix-success)"><?= $t_solved ?></div><div class="ds-stat-l">Çözülen</div></div>
    </div>

    <div class="ds-grid">

        <div class="ix-card">
            <div class="ix-ch">
                <div class="ix-chi"><i class="fas fa-plus"></i></div>
                <div class="ix-ct">Yeni Talep Oluştur</div>
            </div>
            <div class="ix-cb">
                <?php if ($form_ok): ?><div class="al al-ok"><i class="fas fa-check-circle"></i><?= sanitize($form_ok) ?></div><?php endif; ?>
                <?php if ($form_err): ?><div class="al al-err"><i class="fas fa-exclamation-circle"></i><?= sanitize($form_err) ?></div><?php endif; ?>
                
                <form method="POST">
                    <input type="hidden" name="new_ticket" value="1">
                    
                    <div class="fg2">
                        <label class="f-label">Kategori</label>
                        <select name="category" class="fs2" required>
                            <option value="">Seçin...</option>
                            <?php foreach ($cat_info as $cid => [$ico, $col, $lbl]): ?>
                            <option value="<?= $cid ?>"><?= $lbl ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="fg2">
                        <label class="f-label">Konu</label>
                        <input type="text" name="subject" class="fi2" placeholder="Sorununuzu kısaca özetleyin..." required>
                    </div>
                    
                    <div class="fg2">
                        <label class="f-label">Öncelik</label>
                        <div class="prio-grid">
                            <button type="button" class="prio-btn" onclick="setPrio('low',this)">Düşük</button>
                            <button type="button" class="prio-btn active" onclick="setPrio('medium',this)">Orta</button>
                            <button type="button" class="prio-btn" onclick="setPrio('high',this)">Yüksek</button>
                            <button type="button" class="prio-btn" onclick="setPrio('critical',this)">Kritik</button>
                        </div>
                        <input type="hidden" name="priority" id="prio-val" value="medium">
                    </div>
                    
                    <div class="fg2">
                        <label class="f-label">Mesajınız</label>
                        <textarea name="message" class="fta2" placeholder="Sorununuzu detaylıca anlatın..." required></textarea>
                    </div>
                    
                    <button type="submit" class="sub-btn"><i class="fas fa-paper-plane"></i> Talep Gönder</button>
                </form>
            </div>
        </div>

        <div class="ix-card">
            <div class="ix-ch">
                <div class="ix-chi" style="background:rgba(16,185,129,0.1);color:var(--ix-success);border-color:rgba(16,185,129,0.2);"><i class="fas fa-list"></i></div>
                <div class="ix-ct">Mevcut Taleplerim</div>
            </div>
            
            <?php if (empty($tickets)): ?>
            <div class="ds-empty">
                <i class="fas fa-inbox"></i>
                <h4>Henüz talep oluşturmadınız.</h4>
                <p>Soldaki formu kullanarak destek ekibimizle iletişime geçebilirsiniz.</p>
            </div>
            <?php else: ?>
            <div class="tkt-list">
                <?php foreach ($tickets as $tk):
                    $ci     = $cat_info[$tk['category']] ?? ['fas fa-file', '#a1a1aa', 'Diğer'];
                    $notif  = ($tk['last_is_staff'] == 1 && !in_array($tk['status'], ['resolved','closed']));
                    $sc     = $status_colors[$tk['status']] ?? '#a1a1aa';
                    $slabel = $status_labels[$tk['status']] ?? $tk['status'];
                ?>
                <div class="tki <?= $notif ? 'new' : '' ?>" onclick="openModal(<?= (int)$tk['id'] ?>)">
                    <div class="tki-top">
                        <div class="tki-icon" style="background:<?= $ci[1] ?>15; color:<?= $ci[1] ?>; border-color:<?= $ci[1] ?>30;"><i class="<?= $ci[0] ?>"></i></div>
                        <div class="tki-body">
                            <div class="tki-subj">
                                <?php if ($notif): ?><span class="ndot"></span><?php endif; ?>
                                <?= sanitize($tk['subject']) ?>
                            </div>
                            <div class="tki-meta">
                                <span class="tki-num"><?= sanitize($tk['ticket_number']) ?></span>
                                <span class="tki-badge" style="color:<?= $sc ?>; background:<?= $sc ?>15; border-color:<?= $sc ?>30;"><?= $slabel ?></span>
                                <?php if ($notif): ?>
                                    <span class="tki-badge" style="color:var(--ix-danger); background:rgba(239,68,68,.1); border-color:rgba(239,68,68,.2);"><i class="fas fa-bell"></i> Yanıt Geldi</span>
                                <?php endif; ?>
                                <span class="tki-msg"><i class="fas fa-comment-dots"></i> <?= (int)$tk['msg_count'] ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<div class="modal-bg" id="modal-bg" onclick="if(event.target===this)closeModal()">
    <div class="modal-box" id="modal-box"></div>
</div>

<script>
function setPrio(v,btn){
    document.querySelectorAll('.prio-btn').forEach(function(b){b.classList.remove('active');});
    btn.classList.add('active');
    document.getElementById('prio-val').value = v;
}

function openModal(tid){
    var bg  = document.getElementById('modal-bg');
    var box = document.getElementById('modal-box');
    box.innerHTML = '<div style="height:300px;display:flex;align-items:center;justify-content:center;gap:12px;color:var(--ix-text-sec);font-size:15px;font-weight:700"><i class="fas fa-spinner fa-spin" style="font-size:24px;color:var(--ix-primary)"></i> Yükleniyor...</div>';
    bg.classList.add('open');
    document.body.style.overflow = 'hidden';

    fetch('destek.php?modal='+tid)
        .then(function(r){ return r.text(); })
        .then(function(html){
            var m = html.match(/<body[^>]*>([\s\S]*?)<\/body>/i);
            box.innerHTML = m ? m[1] : html;
            Array.from(box.querySelectorAll('script')).forEach(function(old){
                var ns = document.createElement('script');
                Array.from(old.attributes).forEach(function(a){ ns.setAttribute(a.name,a.value); });
                ns.textContent = old.textContent;
                old.parentNode.replaceChild(ns, old);
            });
        })
        .catch(function(e){
            box.innerHTML = '<div style="padding:60px 20px;text-align:center;color:var(--ix-danger)"><i class="fas fa-exclamation-triangle" style="font-size:48px;margin-bottom:16px;display:block"></i>Bağlantı hatası: '+e+'</div>';
        });

    window.DESTEK_CLOSE = closeModal;
}

function closeModal(){
    if(window.DESTEK_STOP_POLL){ window.DESTEK_STOP_POLL(); window.DESTEK_STOP_POLL = null; }
    document.getElementById('modal-bg').classList.remove('open');
    document.body.style.overflow = '';
    setTimeout(function(){ window.location.reload(); }, 300);
}

document.addEventListener('keydown', function(e){
    if(e.key==='Escape' && document.getElementById('modal-bg').classList.contains('open')) closeModal();
});
</script>

<?php include 'footer.php'; ?>