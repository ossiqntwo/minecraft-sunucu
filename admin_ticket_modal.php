<?php
ob_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    ob_end_clean();
    header('Content-Type: application/json');
    echo json_encode(['ok' => false, 'e' => 'auth']);
    exit;
}
$me = currentUser($db);
if (!$me || !in_array($me['role'], ['admin','owner','moderator'])) {
    ob_end_clean();
    header('Content-Type: application/json');
    echo json_encode(['ok' => false, 'e' => 'perm']);
    exit;
}

if (isset($_GET['ajax']) && $_GET['ajax'] === 'poll') {
    ob_end_clean();
    header('Content-Type: application/json');
    $tid   = (int)($_GET['tid']   ?? 0);
    $after = (int)($_GET['after'] ?? 0);
    $s = $db->prepare("SELECT m.id, m.message, m.is_staff_reply, m.created_at, u.username
                        FROM ticket_messages m
                        LEFT JOIN users u ON u.id = m.user_id
                        WHERE m.ticket_id = ? AND m.id > ?
                        ORDER BY m.created_at ASC");
    $s->execute([$tid, $after]);
    echo json_encode($s->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

if (isset($_POST['ajax']) && $_POST['ajax'] === 'admin_send') {
    ob_end_clean();
    header('Content-Type: application/json');
    $tid = (int)($_POST['tid'] ?? 0);
    $msg = trim($_POST['msg'] ?? '');
    if (!$tid || $msg === '') { echo json_encode(['ok' => false, 'e' => 'empty']); exit; }
    $chk = $db->prepare("SELECT id, status FROM tickets WHERE id = ?");
    $chk->execute([$tid]);
    $t = $chk->fetch();
    if (!$t) { echo json_encode(['ok' => false, 'e' => 'notfound']); exit; }
    $db->prepare("INSERT INTO ticket_messages (ticket_id, user_id, message, is_staff_reply) VALUES (?, ?, ?, 1)")
       ->execute([$tid, $me['id'], $msg]);
    $nid = (int)$db->lastInsertId();
    $db->prepare("UPDATE tickets SET status='in_progress', updated_at=NOW() WHERE id=?")->execute([$tid]);
    echo json_encode(['ok' => true, 'id' => $nid]);
    exit;
}

if (isset($_POST['ajax']) && $_POST['ajax'] === 'set_status') {
    ob_end_clean();
    header('Content-Type: application/json');
    $tid    = (int)($_POST['tid']    ?? 0);
    $status = trim($_POST['status'] ?? '');
    $valid  = ['open','in_progress','waiting_reply','resolved','closed'];
    if (!$tid || !in_array($status, $valid)) { echo json_encode(['ok' => false]); exit; }
    $db->prepare("UPDATE tickets SET status=?, updated_at=NOW() WHERE id=?")->execute([$status, $tid]);
    echo json_encode(['ok' => true]);
    exit;
}

if (!isset($_GET['ticket_id'])) { ob_end_clean(); exit; }

$tid  = (int)$_GET['ticket_id'];
$stmt = $db->prepare("SELECT t.*, u.username, u.email FROM tickets t JOIN users u ON t.user_id = u.id WHERE t.id = ?");
$stmt->execute([$tid]);
$tk = $stmt->fetch();
if (!$tk) {
    ob_end_clean();
    echo '<div style="padding:40px;text-align:center;color:#ef4444;font-family:sans-serif">Talep bulunamadı.</div>';
    exit;
}

$ms = $db->prepare("SELECT m.id, m.message, m.is_staff_reply, m.created_at, u.username
                      FROM ticket_messages m
                      LEFT JOIN users u ON m.user_id = u.id
                      WHERE m.ticket_id = ?
                      ORDER BY m.created_at ASC");
$ms->execute([$tid]);
$msgs    = $ms->fetchAll();
$last_id = !empty($msgs) ? (int)end($msgs)['id'] : 0;
$closed  = in_array($tk['status'], ['resolved','closed']);

$cat_map = ['genel'=>['💬','Genel'],'teknik'=>['🔧','Teknik'],'odeme'=>['💳','Ödeme'],'hile_rapor'=>['🚨','Hile Raporu'],'ban_itiraz'=>['⚖️','Ban İtirazı'],'oneri'=>['💡','Öneri'],'bug'=>['🐛','Bug']];
$prio_lbl = ['low'=>'Düşük','medium'=>'Orta','high'=>'Yüksek','critical'=>'Kritik'];
$prio_col = ['low'=>'#10b981','medium'=>'#3b82f6','high'=>'#f59e0b','critical'=>'#ef4444'];
$stat_lbl = ['open'=>'Açık','in_progress'=>'İşlemde','waiting_reply'=>'Bekleniyor','resolved'=>'Çözüldü','closed'=>'Kapalı'];
$stat_col = ['open'=>'#3b82f6','in_progress'=>'#f59e0b','waiting_reply'=>'#a855f7','resolved'=>'#10b981','closed'=>'#64748b'];

$cat  = $cat_map[$tk['category']] ?? ['📝', ucfirst($tk['category'])];
$pc   = $prio_col[$tk['priority']] ?? '#6b7280';
$pl   = $prio_lbl[$tk['priority']] ?? ucfirst($tk['priority']);
$sc   = $stat_col[$tk['status']]   ?? '#6b7280';
$sl   = $stat_lbl[$tk['status']]   ?? $tk['status'];

$js_tid      = (int)$tid;
$js_last     = (int)$last_id;
$js_mename   = json_encode(htmlspecialchars($me['username'], ENT_QUOTES));
$js_meinit   = json_encode(strtoupper(mb_substr($me['username'], 0, 1)));
$modal_url   = json_encode((isset($_SERVER['HTTPS'])&&$_SERVER['HTTPS']==='on'?'https':'http').'://'.$_SERVER['HTTP_HOST'].rtrim(dirname($_SERVER['PHP_SELF']),'/')  .'/admin_ticket_modal.php');

ob_end_clean();
?><!DOCTYPE html><html><head><meta charset="UTF-8"></head><body style="margin:0;padding:0;background:transparent">
<style>
*{box-sizing:border-box;margin:0;padding:0}
.atm{display:flex;flex-direction:column;height:84vh;max-height:800px;background:#06080f;border-radius:18px;overflow:hidden;font-family:'DM Sans','Inter',sans-serif}
.atm-head{padding:18px 22px;background:linear-gradient(180deg,#0c1221 0%,#06080f 100%);border-bottom:1px solid rgba(255,255,255,.05);flex-shrink:0}
.atm-h1{display:flex;justify-content:space-between;align-items:flex-start;gap:10px;margin-bottom:12px}
.atm-tnum{font-size:10px;letter-spacing:1.5px;text-transform:uppercase;color:#6366f1;font-weight:700;margin-bottom:5px;display:flex;align-items:center;gap:6px}
.atm-tnum::before{content:'';width:5px;height:5px;border-radius:50%;background:#6366f1;box-shadow:0 0 6px #6366f1;display:block}
.atm-subj{font-size:16px;font-weight:800;color:#eef0f8;line-height:1.35;word-break:break-word}
.atm-close{width:32px;height:32px;border-radius:9px;background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.07);color:#6b7280;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all .2s;flex-shrink:0}
.atm-close:hover{background:rgba(239,68,68,.12);border-color:rgba(239,68,68,.25);color:#ef4444;transform:rotate(90deg)}
.atm-meta{display:flex;align-items:center;gap:7px;flex-wrap:wrap}
.mbdg{display:inline-flex;align-items:center;gap:4px;padding:4px 9px;border-radius:6px;font-size:10.5px;font-weight:700;border:1px solid rgba(255,255,255,.06);white-space:nowrap}
.atm-user{display:inline-flex;align-items:center;gap:7px;padding:4px 10px 4px 4px;border-radius:7px;background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.05);font-size:11.5px;font-weight:600;color:#9ca3af}
.atm-uav{width:22px;height:22px;border-radius:6px;background:linear-gradient(135deg,#3b82f6,#8b5cf6);display:flex;align-items:center;justify-content:center;font-size:10px;color:#fff;font-weight:800}
.atm-ssel{padding:4px 22px 4px 9px;border-radius:7px;font-size:10.5px;font-weight:700;cursor:pointer;border:1px solid;font-family:inherit;outline:none;appearance:none;-webkit-appearance:none;transition:all .2s;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='10' viewBox='0 0 24 24' fill='none' stroke='%23ffffff' stroke-width='2.5'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 6px center}
.atm-ssel option{background:#0c1221;color:#eef0f8;font-weight:600}
.atm-live{display:flex;align-items:center;gap:5px;font-size:10.5px;color:#10b981;font-weight:700;margin-left:auto;background:rgba(16,185,129,.07);padding:4px 10px;border-radius:6px;border:1px solid rgba(16,185,129,.18)}
.ldot{width:6px;height:6px;border-radius:50%;background:#10b981;position:relative;flex-shrink:0}
.ldot::after{content:'';position:absolute;inset:-3px;border-radius:50%;border:1.5px solid #10b981;animation:lp 1.5s ease infinite}
@keyframes lp{0%{transform:scale(.8);opacity:.8}100%{transform:scale(2.2);opacity:0}}
.atm-chat{flex:1;overflow-y:auto;padding:18px 22px;display:flex;flex-direction:column;gap:14px;background:#06080f;scroll-behavior:smooth}
.atm-chat::-webkit-scrollbar{width:3px}
.atm-chat::-webkit-scrollbar-thumb{background:rgba(255,255,255,.06);border-radius:3px}
.amsg{display:flex;gap:9px;opacity:0;animation:ami .28s ease forwards}
@keyframes ami{from{opacity:0;transform:translateY(7px)}to{opacity:1;transform:none}}
.amsg.staff{flex-direction:row-reverse}
.amsg-av{width:32px;height:32px;border-radius:9px;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:800}
.amsg.user .amsg-av{background:#0d1526;border:1px solid rgba(255,255,255,.06);color:#4b5563}
.amsg.staff .amsg-av{background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;box-shadow:0 3px 10px rgba(99,102,241,.3)}
.amsg-wrap{display:flex;flex-direction:column;gap:3px;max-width:70%}
.amsg.staff .amsg-wrap{align-items:flex-end}
.amsg-who{font-size:10.5px;font-weight:700;padding:0 3px}
.amsg.user .amsg-who{color:#4b5563}
.amsg.staff .amsg-who{color:#818cf8}
.amsg-bubble{padding:11px 14px;border-radius:13px;font-size:13px;line-height:1.6;word-break:break-word;white-space:pre-wrap}
.amsg.user .amsg-bubble{background:#0d1526;border:1px solid rgba(255,255,255,.05);color:#c8d0e0;border-radius:13px 13px 13px 3px}
.amsg.staff .amsg-bubble{background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;border-radius:13px 13px 3px 13px;box-shadow:0 4px 14px rgba(79,70,229,.25)}
.amsg-time{font-size:10px;color:#2d3748;padding:0 3px}
.amsg.staff .amsg-time{text-align:right;color:#5a5fa8}
.achat-empty{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;color:#1e2738}
.achat-empty-i{font-size:40px;opacity:.2}
.atm-foot{padding:14px 18px;border-top:1px solid rgba(255,255,255,.04);background:#06080f;flex-shrink:0}
.atm-ibox{display:flex;gap:8px;align-items:flex-end;background:#0c1221;border:1.5px solid rgba(255,255,255,.07);border-radius:13px;padding:9px 11px;transition:all .2s}
.atm-ibox.focused{border-color:rgba(99,102,241,.45);box-shadow:0 0 0 3px rgba(99,102,241,.07)}
.atm-ta{flex:1;background:none;border:none;outline:none;color:#eef0f8;font-size:13px;font-family:inherit;resize:none;line-height:1.55;max-height:100px;min-height:20px;padding:1px 0}
.atm-ta::placeholder{color:#1e2738}
.atm-sb{width:36px;height:36px;border-radius:10px;background:linear-gradient(135deg,#6366f1,#8b5cf6);border:none;color:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;flex-shrink:0;transition:all .25s;box-shadow:0 3px 10px rgba(99,102,241,.3)}
.atm-sb:hover:not(:disabled){transform:scale(1.08);box-shadow:0 6px 16px rgba(99,102,241,.45)}
.atm-sb:disabled{background:#0d1526;opacity:.35;cursor:not-allowed;box-shadow:none;transform:none}
.atm-closed{padding:14px;text-align:center;font-size:12.5px;font-weight:600;color:#374151;background:rgba(239,68,68,.03);border-top:1px solid rgba(239,68,68,.08);display:flex;align-items:center;justify-content:center;gap:7px}
</style>

<div class="atm">
  <div class="atm-head">
    <div class="atm-h1">
      <div style="flex:1;min-width:0">
        <div class="atm-tnum"><?= htmlspecialchars($tk['ticket_number']) ?></div>
        <div class="atm-subj"><?= htmlspecialchars($tk['subject']) ?></div>
      </div>
      <button class="atm-close" id="atm-close-btn" title="Kapat">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <div class="atm-meta">
      <span class="mbdg"><?= $cat[0] ?> <?= htmlspecialchars($cat[1]) ?></span>
      <span class="mbdg" style="background:<?= $pc ?>18;color:<?= $pc ?>;border-color:<?= $pc ?>40"><?= $pl ?></span>
      <select class="atm-ssel" id="atm-status-sel"
        style="background-color:<?= $sc ?>14;color:<?= $sc ?>;border-color:<?= $sc ?>50"
        onchange="ATM.setStatus(this.value,this)">
        <?php foreach ($stat_lbl as $sv_k => $sv_v): ?>
        <option value="<?= $sv_k ?>" <?= $tk['status'] === $sv_k ? 'selected' : '' ?>><?= $sv_v ?></option>
        <?php endforeach; ?>
      </select>
      <span class="atm-user">
        <span class="atm-uav"><?= strtoupper(mb_substr($tk['username'], 0, 1)) ?></span>
        <?= htmlspecialchars($tk['username']) ?>
      </span>
      <?php if (!$closed): ?>
      <span class="atm-live"><span class="ldot"></span> Canlı</span>
      <?php endif; ?>
    </div>
  </div>

  <div class="atm-chat" id="atm-chat">
    <?php if (empty($msgs)): ?>
      <div class="achat-empty"><div class="achat-empty-i">💬</div><p>Henüz mesaj yok</p></div>
    <?php else: foreach ($msgs as $m):
      $sf   = (int)$m['is_staff_reply'];
      $init = strtoupper(mb_substr($m['username'] ?? 'U', 0, 1));
      $cls  = $sf ? 'staff' : 'user';
    ?>
    <div class="amsg <?= $cls ?>" data-id="<?= (int)$m['id'] ?>">
      <div class="amsg-av"><?= $init ?></div>
      <div class="amsg-wrap">
        <div class="amsg-who"><?= htmlspecialchars($m['username'] ?? '') ?><?= $sf ? ' ✓' : '' ?></div>
        <div class="amsg-bubble"><?= nl2br(htmlspecialchars($m['message'])) ?></div>
        <div class="amsg-time"><?= date('d.m H:i', strtotime($m['created_at'])) ?></div>
      </div>
    </div>
    <?php endforeach; endif; ?>
  </div>

  <?php if (!$closed): ?>
  <div class="atm-foot">
    <div class="atm-ibox" id="atm-ibox">
      <textarea class="atm-ta" id="atm-ta" rows="1" placeholder="Yanıtınızı yazın..."
        onfocus="document.getElementById('atm-ibox').classList.add('focused')"
        onblur="document.getElementById('atm-ibox').classList.remove('focused')"
        oninput="this.style.height='auto';this.style.height=Math.min(this.scrollHeight,100)+'px'"></textarea>
      <button class="atm-sb" id="atm-sb" title="Gönder (Enter)">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
      </button>
    </div>
  </div>
  <?php else: ?>
  <div class="atm-closed">🔒 Bu talep kapalı — yeni mesaj gönderilemez</div>
  <?php endif; ?>
</div>

<script>
(function() {
  var TID    = <?= $js_tid ?>;
  var lastId = <?= $js_last ?>;
  var MENAME = <?= $js_mename ?>;
  var MEINIT = <?= $js_meinit ?>;
  var MURL   = <?= $modal_url ?>;
  var busy   = false;
  var ptimer = null;

  var STAT_COL = {open:'#3b82f6',in_progress:'#f59e0b',waiting_reply:'#a855f7',resolved:'#10b981',closed:'#64748b'};

  function esc(s) {
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/\n/g,'<br>');
  }

  function appendMsg(id, htmlContent, cls, who, timeStr) {
    var area = document.getElementById('atm-chat');
    if (!area) return;
    var empty = area.querySelector('.achat-empty');
    if (empty) empty.remove();
    if (area.querySelector('[data-id="'+id+'"]')) return;
    var nearBottom = area.scrollHeight - area.scrollTop - area.clientHeight < 140;
    var init = who.replace(/ ✓/,'').charAt(0).toUpperCase();
    var div = document.createElement('div');
    div.className = 'amsg ' + cls;
    div.dataset.id = id;
    div.innerHTML =
      '<div class="amsg-av">'+init+'</div>' +
      '<div class="amsg-wrap">' +
        '<div class="amsg-who">'+esc(who)+'</div>' +
        '<div class="amsg-bubble">'+htmlContent+'</div>' +
        '<div class="amsg-time">'+timeStr+'</div>' +
      '</div>';
    area.appendChild(div);
    lastId = Math.max(lastId, parseInt(id) || 0);
    if (nearBottom) area.scrollTo({ top: area.scrollHeight, behavior: 'smooth' });
  }

  function doSend() {
    var ta  = document.getElementById('atm-ta');
    var btn = document.getElementById('atm-sb');
    if (!ta || busy) return;
    var text = ta.value.trim();
    if (!text) return;

    busy = true;
    btn.disabled = true;

    var fd = new FormData();
    fd.append('ajax', 'admin_send');
    fd.append('tid',  TID);
    fd.append('msg',  text);

    fetch(MURL, { method: 'POST', body: fd })
      .then(function(r) {
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.json();
      })
      .then(function(d) {
        if (d.ok) {
          var now = new Date();
          var ts  = now.getHours().toString().padStart(2,'0') + ':' + now.getMinutes().toString().padStart(2,'0');
          appendMsg(d.id, esc(text), 'staff', MENAME + ' ✓', ts);
          ta.value = '';
          ta.style.height = 'auto';
        }
      })
      .catch(function(e) { console.error('ATM send error:', e); })
      .finally(function() {
        busy = false;
        btn.disabled = false;
        if (ta) ta.focus();
      });
  }

  function doPoll() {
    fetch(MURL + '?ajax=poll&tid=' + TID + '&after=' + lastId)
      .then(function(r) { return r.json(); })
      .then(function(msgs) {
        msgs.forEach(function(m) {
          var sf  = parseInt(m.is_staff_reply);
          var who = (m.username || '?') + (sf ? ' ✓' : '');
          var d   = new Date((m.created_at || '').replace(' ', 'T'));
          var ts  = d.toLocaleTimeString('tr-TR', { hour: '2-digit', minute: '2-digit' });
          appendMsg(m.id, esc(m.message), sf ? 'staff' : 'user', who, ts);
        });
      })
      .catch(function() {});
  }

  window.ATM = {
    setStatus: function(val, sel) {
      var col = STAT_COL[val] || '#6b7280';
      sel.style.backgroundColor = col + '14';
      sel.style.color            = col;
      sel.style.borderColor      = col + '50';
      var fd = new FormData();
      fd.append('ajax',   'set_status');
      fd.append('tid',    TID);
      fd.append('status', val);
      fetch(MURL, { method: 'POST', body: fd }).catch(function() {});
    },
    stop: function() { if (ptimer) { clearInterval(ptimer); ptimer = null; } }
  };

  var sbtn = document.getElementById('atm-sb');
  var ta   = document.getElementById('atm-ta');
  if (sbtn) sbtn.addEventListener('click', doSend);
  if (ta) ta.addEventListener('keydown', function(e) {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); doSend(); }
  });

  var cbtn = document.getElementById('atm-close-btn');
  if (cbtn) cbtn.addEventListener('click', function() {
    if (window.closeAdminTicketModal) window.closeAdminTicketModal();
  });

  setTimeout(function() {
    var a = document.getElementById('atm-chat');
    if (a) a.scrollTo({ top: a.scrollHeight, behavior: 'instant' });
  }, 60);

  <?php if (!$closed): ?>
  ptimer = setInterval(doPoll, 3000);
  <?php endif; ?>

  window._atmStopPoll = ATM.stop;
})();
</script>
</body></html>
<?php
