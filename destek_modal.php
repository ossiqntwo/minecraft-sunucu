<?php
require_once 'config.php';

if (!isset($_SESSION['user_id']) || !isset($_GET['id'])) exit;

$ticket_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

$stmt = $db->prepare("SELECT t.* FROM tickets t
    WHERE t.id = ? AND t.user_id = ?");
$stmt->execute([$ticket_id, $user_id]);
$ticket = $stmt->fetch();

if (!$ticket) exit;

$cat_lookup = [
    'genel'      => ['icon' => '💬', 'name' => 'Genel'],
    'teknik'     => ['icon' => '🔧', 'name' => 'Teknik Sorun'],
    'odeme'      => ['icon' => '💳', 'name' => 'Ödeme'],
    'hile_rapor' => ['icon' => '🚨', 'name' => 'Hile Raporu'],
    'ban_itiraz' => ['icon' => '⚖️', 'name' => 'Ban İtirazı'],
    'oneri'      => ['icon' => '💡', 'name' => 'Öneri'],
    'bug'        => ['icon' => '🐛', 'name' => 'Bug Bildirimi'],
];
$cat = $cat_lookup[$ticket['category']] ?? ['icon' => '💬', 'name' => ucfirst($ticket['category'])];
$ticket['category_name'] = $cat['name'];
$ticket['category_icon'] = $cat['icon'];

$msgs = $db->prepare("SELECT m.*, u.username FROM ticket_messages m
    LEFT JOIN users u ON u.id = m.user_id
    WHERE m.ticket_id = ?
    ORDER BY m.created_at ASC");
$msgs->execute([$ticket_id]);
$messages = $msgs->fetchAll();

$status_map = [
    'open' => 'Açık',
    'in_progress' => 'İşlemde',
    'waiting' => 'Bekleniyor',
    'resolved' => 'Çözüldü',
    'closed' => 'Kapalı'
];
?>

<div class="ticket-header-modal">
    <div class="ticket-title-modal"><?php echo htmlspecialchars($ticket['subject']); ?></div>
    <div class="ticket-info-modal">
        <span class="ticket-number"><?php echo $ticket['ticket_number']; ?></span>
        <span class="ticket-category"><?php echo $ticket['category_icon'] . ' ' . $ticket['category_name']; ?></span>
        <span class="ticket-status status-<?php echo $ticket['status']; ?>">
            <?php echo $status_map[$ticket['status']] ?? $ticket['status']; ?>
        </span>
        <span style="font-size: 11px;">◇ <?php echo date('d.m.Y H:i', strtotime($ticket['created_at'])); ?></span>
    </div>
</div>

<div class="ticket-chat">
    <?php if (empty($messages)): ?>
    <div style="text-align: center; color: var(--text3); padding: 20px;">
        <div style="font-size: 32px; margin-bottom: 8px;">💬</div>
        İlk mesaj
    </div>
    <?php else: ?>
        <?php foreach($messages as $msg): ?>
        <div class="message <?php echo $msg['is_staff_reply'] ? 'admin' : 'user'; ?>">
            <div class="msg-bubble">
                <?php echo htmlspecialchars($msg['message']); ?>
            </div>
            <div class="msg-time">
                <?php if($msg['is_staff_reply']): ?>
                    <strong>👨‍💼 Admin</strong>
                <?php else: ?>
                    <strong>👤 Siz</strong>
                <?php endif; ?>
                • <?php echo date('d.m H:i', strtotime($msg['created_at'])); ?>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php if ($ticket['status'] !== 'closed' && $ticket['status'] !== 'resolved'): ?>
<form method="POST" class="reply-form">
    <input type="hidden" name="reply_ticket" value="1">
    <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
    <textarea name="message" class="reply-textarea" placeholder="Mesajınızı yazın..." required></textarea>
    <button type="submit" class="reply-btn">➤ GÖNDERİ</button>
</form>
<?php else: ?>
<div style="text-align: center; padding: 16px; background: rgba(107,114,128,.1); border-radius: 10px; color: var(--text3); font-size: 13px;">
    ⚠️ Bu talep kapalıdır. Yeni mesaj ekleyemezsiniz.
</div>
<?php endif; ?>
