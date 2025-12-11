<?php
require_once("../common/libs.php");
require_once("../common/auth_adm.php");

if (!isset($_GET['cid'])) {
    echo json_encode(['messages' => []]);
    exit;
}

$cid = (int)$_GET['cid'];
global $DB_PDO;

// 既読化処理（必要なら）
$sql = "UPDATE messages 
        SET is_read = 1 
        WHERE conversation_id = :cid 
          AND sender_type = 'member' 
          AND is_read = 0";
$stmt = $DB_PDO->prepare($sql);
$stmt->execute([':cid' => $cid]);

// メッセージ取得
$sql = "SELECT sender_type, message_text, created_at FROM messages WHERE conversation_id = :cid ORDER BY created_at ASC";
$stmt = $DB_PDO->prepare($sql);
$stmt->execute([':cid' => $cid]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json; charset=utf-8');
echo json_encode(['messages' => $messages]);
exit;
