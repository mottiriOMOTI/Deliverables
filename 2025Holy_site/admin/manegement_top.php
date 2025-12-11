<?php
/*!
@file manegement_top.php
@brief メインメニュー
@copyright Copyright (c) 2024 Yamanoi Yasushi.
*/

require_once("../common/libs.php");

//以下はセッション管理用のインクルード
require_once("../common/auth_adm.php");

class ManegementPage extends cnode {
	public function __construct() {
		parent::__construct();
	}

	public function create(){}

	public function display() {

   // Holyland件数取得
  $obj = new cholyland();  // ← Holylandテーブルに対応するクラス名に変更
  $holyland_count = $obj->get_all_count(false);
  $obj = new cmember();  // ← Holylandテーブルに対応するクラス名に変更
  $member_count = $obj->get_all_count(false);
  $obj = new cCreation();  // ← Creationテーブルに対応するクラス名に変更
  $Creation_count = $obj->get_all_count(false);

$admin_name = htmlspecialchars(get_admin_name() ?? "ゲスト");

global $DB_PDO;

// 未読お問い合わせ数（未読がある会話の数）
$sql = "
    SELECT COUNT(DISTINCT c.conversation_id) AS unread_conversation_count
    FROM conversations c
    JOIN messages m ON c.conversation_id = m.conversation_id
    WHERE m.is_read = 0 
      AND m.sender_type = 'member'
";
$stmt = $DB_PDO->prepare($sql);
$stmt->execute();
$row = $stmt->fetch(PDO::FETCH_ASSOC);
$unread_contact_count = (int)$row['unread_conversation_count'];

// 未読メッセージ（新着問い合わせ）取得
$sql = "
    SELECT m.message_text, m.created_at, c.conversation_id, mem.member_name
    FROM messages m
    JOIN conversations c ON m.conversation_id = c.conversation_id
    JOIN member mem ON c.member_id = mem.member_id
    WHERE m.is_read = 0
      AND m.sender_type = 'member'
    ORDER BY m.created_at DESC
    LIMIT 5
";

$stmt = $DB_PDO->prepare($sql);
$stmt->execute();
$new_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 【ここを追加】未返信メール数を取得
$sql = "SELECT COUNT(*) AS unreplied_mail_count FROM contact_messages WHERE is_replied = 0";
$stmt = $DB_PDO->prepare($sql);
$stmt->execute();
$row = $stmt->fetch(PDO::FETCH_ASSOC);
$unreplied_mail_count = (int)($row['unreplied_mail_count'] ?? 0);

$ul_html = '<ul class="nav flex-column list-with-border">';

// ▼ チャットのお問い合わせ（未読）
if (empty($new_messages)) {
    $ul_html .= '<li class="nav-item border-bottom py-2">未読のお問い合わせはありません。</li>';
} else {
    foreach ($new_messages as $msg) {
        $text = htmlspecialchars(mb_strimwidth($msg['message_text'], 0, 50, '...'));
        $date = date('Y-m-d', strtotime($msg['created_at']));
        $time = date('H:i:s', strtotime($msg['created_at']));
        $cid = (int)$msg['conversation_id'];
        $member_name = htmlspecialchars($msg['member_name']);

        $ul_html .= <<<HTML
<li class="nav-item border-bottom py-2">
  <a class="nav-link d-flex justify-content-between align-items-center" href="contact_admin_talk.php?cid={$cid}">
    <span>
      <span class="badge bg-primary me-1">チャット</span>
      <span class="date">{$date}</span>
      <span class="time">{$time}</span>
      <span class="member-name">{$member_name}</span>
    </span>
    <span class="item-text">{$text}</span>
  </a>
</li>
HTML;
    }
}

$ul_html = '<ul class="nav flex-column list-with-border">';

// ▼ チャットのお問い合わせ（未読）
if (empty($new_messages)) {
    $ul_html .= '<li class="nav-item border-bottom py-2">未読のお問い合わせはありません。</li>';
} else {
    foreach ($new_messages as $msg) {
        $text = htmlspecialchars(mb_strimwidth($msg['message_text'], 0, 50, '...'));
        $date = date('Y-m-d', strtotime($msg['created_at']));
        $time = date('H:i:s', strtotime($msg['created_at']));
        $cid = (int)$msg['conversation_id'];
        $member_name = htmlspecialchars($msg['member_name']);

        $ul_html .= <<<HTML
<li class="nav-item border-bottom py-2">
  <a class="nav-link d-flex justify-content-between align-items-center" href="contact_admin_talk.php?cid={$cid}">
    <span>
      <span class="badge bg-primary me-1">チャット</span>
      <span class="date">{$date}</span>
      <span class="time">{$time}</span>
      <span class="member-name">{$member_name}</span>
    </span>
    <span class="item-text">{$text}</span>
  </a>
</li>
HTML;
    }
}

// ▼ メールお問い合わせ（未返信）
$sql = "SELECT id, name, subject, created_at FROM contact_messages WHERE is_replied = 0 ORDER BY created_at DESC LIMIT 5";
$stmt = $DB_PDO->prepare($sql);
$stmt->execute();
$mail_contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($mail_contacts as $mail) {
    $text = htmlspecialchars(mb_strimwidth($mail['subject'], 0, 50, '...'));
    $date = date('Y-m-d', strtotime($mail['created_at']));
    $time = date('H:i:s', strtotime($mail['created_at']));
    $name = htmlspecialchars($mail['name']);
    $id = (int)$mail['id'];

    $ul_html .= <<<HTML
<li class="nav-item border-bottom py-2">
  <a class="nav-link d-flex justify-content-between align-items-center" href="adminmailcontact_detail.php?id={$id}">
    <span>
      <span class="badge bg-success me-1">メール</span>
      <span class="date">{$date}</span>
      <span class="time">{$time}</span>
      <span class="member-name">{$name}</span>
    </span>
    <span class="item-text">{$text}</span>
  </a>
</li>
HTML;
}

if (empty($new_messages) && count($mail_contacts) === 0) {
    $ul_html .= '<li class="nav-item border-bottom py-2">未読のお問い合わせはありません。</li>';
}

$ul_html .= '</ul>';


// 条件でクラス追加
$contact_class = ($unread_contact_count > 0) ? 'red' : '';
$mail_class = ($unreplied_mail_count > 0) ? 'red' : '';


$echo_str = <<<END_BLOCK
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <title>管理画面</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
  <link rel="stylesheet" type="text/css" href="../css/style.css">

  <style>
  .number-box.red {
    background-color: #ffcccc;
    border: 2px solid #ff6666;
    color: #990000;
    font-weight: bold;
}

</style>
</head>
<body>
<div class="layout">

  <!-- 左メニュー -->
  <aside class="manegement_left border-end">
    <h5><strong>メニュー</strong></h5>
    <ul class="nav flex-column">
      <li class="nav-item"><a class="nav-link" href="manegement_top.php">トップ画面</a></li>
      <li class="nav-item"><a class="nav-link" href="member_list.php">ユーザー管理</a></li>
      <li class="nav-item"><a class="nav-link" href="admin_master_list.php">管理者管理</a></li>
      <li class="nav-item"><a class="nav-link" href="contact_admin_talk.php">ユーザーお問い合わせ</a></li>
      <li class="nav-item"><a class="nav-link" href="adminmailcontact_list.php">メールお問い合わせ</a></li>
      <li class="nav-item"><a class="nav-link" href="Creation_list.php">作品</a></li>
      <li class="nav-item"><a class="nav-link" href="HolyLand_list.php">聖地</a></li>
      <li class="nav-item"><a class="nav-link" href="admin_News_list.php">ニュース</a></li>
      <li class="nav-item"><a class="nav-link" href="admin_logout.php">ログアウト</a></li>
    </ul>
    ようこそ{$admin_name}さん
  </aside>

  <!-- 右側：メイン内容 -->
  <div class="manegement_main">
    <h5 class="section-title">アプリ名 管理画面</h5>

    <div class="number-box-container">
      <div class="number-box">
        作品数/聖地数<br><span class="number">{$Creation_count} / {$holyland_count}</span>
      </div>
      <div class="number-box">
        ユーザー数<br><span class="number">{$member_count}</span>
      </div>
      <div class="number-box {$contact_class}">
        未確認お問い合わせ人数<br><span class="number">{$unread_contact_count}</span>
      </div>
      <div class="number-box {$mail_class}">
        未確認お問い合わせメール数<br><span class="number">{$unreplied_mail_count}</span>
      </div>

    </div>

    {$ul_html}

  </div>
</div>
</body>
</html>
END_BLOCK;

echo $echo_str;

}


	public function __destruct(){
		parent::__destruct();
	}
}

$page_obj = new cnode();
$page_obj->add_child(cutil::create('ManegementPage'));
$page_obj->create();
$page_obj->display();
?>
