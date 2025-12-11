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

    // memberテーブルのsubscribeを1に更新
    $stmt = $pdo->prepare("UPDATE member SET subscribe = 1 WHERE member_id = :mid");
    $stmt->execute([':mid' => $member_id]);

    // member_subscribeテーブルに新規追加（期限は1ヶ月後と仮定）
    $now = new DateTime();
    $expire = (clone $now)->modify('+1 month');

    $stmt2 = $pdo->prepare("INSERT INTO member_subscribe (member_id, subscribe_date, expire_date) VALUES (:mid, NOW(), :expire)");
    $stmt2->execute([
        ':mid' => $member_id,
        ':expire' => $expire->format('Y-m-d H:i:s')
    ]);

    header('Location: mypage.php');
    exit();

} catch (PDOException $e) {
    // エラーハンドリング
    echo "エラーが発生しました: " . htmlspecialchars($e->getMessage());
}
?>
