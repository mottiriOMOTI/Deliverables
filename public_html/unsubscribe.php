<?php
session_start();
if (!isset($_SESSION['tmD2025_mem']['member_id'])) {
    header('Location: login.php');
    exit();
}
$member_id = (int)$_SESSION['tmD2025_mem']['member_id'];

try {
    $dsn  = 'mysql:host=localhost;dbname=j2025ddb;charset=utf8mb4';
    $user = 'j2025ddb';
    $pass = 'HGhAOGIIlKrOKklE!';
    $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

    // memberテーブルのsubscribeを0に更新
    $stmt = $pdo->prepare("UPDATE member SET subscribe = 0 WHERE member_id = :mid");
    $stmt->execute([':mid' => $member_id]);

    // member_subscribeのレコード削除（解除なので退会扱い）
    $stmt2 = $pdo->prepare("DELETE FROM member_subscribe WHERE member_id = :mid");
    $stmt2->execute([':mid' => $member_id]);

    header('Location: mypage.php');
    exit();

} catch (PDOException $e) {
    // エラーハンドリング
    echo "エラーが発生しました: " . htmlspecialchars($e->getMessage());
}
?>
