<?php
require_once 'config.php';

$api_key = 'SHOPIER_API_KEY_BURAYA';
$api_secret = 'SHOPIER_API_SECRET_BURAYA';

$post = $_POST;
if (!isset($post['hash']) || !isset($post['status'])) {
    exit('Eksik parametre.');
}

$hash = $post['hash'];
$status = $post['status'];
$order_id = $post['order_id'];
$amount = (float)$post['total_amount'];
$user_id = (int)$post['custom_order_number']; 

$data = $post['custom_order_number'] . $post['order_id'] . $post['currency'] . $post['total_amount'] . $post['custom_order_number'];
$expected_hash = base64_encode(hash_hmac('sha256', $data . $api_secret, $api_secret, true));

if ($hash === $expected_hash) {
    if ($status === 'success') {
        try {
            $db->beginTransaction();
            
            $u_stmt = $db->prepare("SELECT credits FROM users WHERE id = ?");
            $u_stmt->execute([$user_id]);
            $user = $u_stmt->fetch();
            
            if ($user) {
                $before = (float)$user['credits'];
                $after = $before + $amount;
                
                $db->prepare("UPDATE users SET credits = ? WHERE id = ?")->execute([$after, $user_id]);
                
                $db->prepare("INSERT INTO credit_transactions (user_id, amount, type, description, balance_before, balance_after, created_at) VALUES (?, ?, 'add', ?, ?, ?, NOW())")
                   ->execute([$user_id, $amount, 'Shopier Bakiye Yükleme (No: '.$order_id.')', $before, $after]);
                   
                $db->commit();
                echo "OK";
            } else {
                $db->rollBack();
                echo "User not found";
            }
        } catch (Exception $e) {
            $db->rollBack();
            echo "DB Error";
        }
    } else {
        echo "Payment not successful";
    }
} else {
    echo "Hash mismatch";
}
?>