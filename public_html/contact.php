<?php
/*!
@file contact.php
@brief お問い合わせチャットページ（会員側）
@copyright Copyright (c) 2024 Yamanoi Yasushi.
*/

// セッション開始（auth_member.php内でも開始している可能性あり、二重開始回避に注意）
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ライブラリをインクルード（require_onceで重複読み込み防止）
require_once("common/libs.php");

$err_array = array();
$err_flag = 0;
$page_obj = null;

//--------------------------------------------------------------------------------------
/// 本体ノード
//--------------------------------------------------------------------------------------
class cmain_node extends cnode {
    private $member_id;

    public function __construct() {
        parent::__construct();

        // セッション形式に合わせて会員ID取得
        $this->member_id = $_SESSION['tmD2025_mem']['member_id'] ?? null;

        if (!$this->member_id) {
            // ログインしていなければログインページへリダイレクト
            header("Location: login.php");
            exit;
        }
    }

    public function execute() {
    global $DB_PDO;

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message_text'])) {
        $message_text = trim($_POST['message_text']);
        if ($message_text === '') return;

        // 既存の会話スレッドを探す
        $sql = "SELECT conversation_id FROM conversations WHERE member_id = :mid";
        $stmt = $DB_PDO->prepare($sql);
        $stmt->execute([':mid' => $this->member_id]);
        $conversation = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($conversation) {
            $conversation_id = $conversation['conversation_id'];
        } else {
            // なければ新規作成
            $sql = "INSERT INTO conversations (member_id) VALUES (:mid)";
            $stmt = $DB_PDO->prepare($sql);
            $stmt->execute([':mid' => $this->member_id]);
            $conversation_id = $DB_PDO->lastInsertId();
        }

        // メッセージを追加
        $sql = "INSERT INTO messages (conversation_id, sender_type, sender_id, message_text, created_at) 
                VALUES (:cid, 'member', :mid, :msg, NOW())";
        $stmt = $DB_PDO->prepare($sql);
        $stmt->execute([
            ':cid' => $conversation_id,
            ':mid' => $this->member_id,
            ':msg' => $message_text
        ]);

        // ★ PRGパターン実装
        header("Location: contact.php");
        exit();
    }
}

    public function create() {}

    public function display() {
        global $DB_PDO;

        // 会話スレッド取得
        $sql = "SELECT conversation_id FROM conversations WHERE member_id = :mid";
        $stmt = $DB_PDO->prepare($sql);
        $stmt->execute([':mid' => $this->member_id]);
        $conversation = $stmt->fetch(PDO::FETCH_ASSOC);

        $messages = [];
        if ($conversation) {
            $conversation_id = $conversation['conversation_id'];

            // メッセージ取得（古い順）
            $sql = "SELECT * FROM messages WHERE conversation_id = :cid ORDER BY created_at ASC";
            $stmt = $DB_PDO->prepare($sql);
            $stmt->execute([':cid' => $conversation_id]);
            $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
?>

<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>お問い合わせチャット</title>
<link rel="stylesheet" href="css/style.css">
<style>
.chat-container {
    max-width: 800px;
    margin: 0 auto;
    background: #f6f9f6;
    padding: 20px;
    border-radius: 10px;
}
.chat-message {
    margin-bottom: 15px;
    padding: 10px 15px;
    border-radius: 12px;
    max-width: 70%;
    clear: both;
}
.member-message {
    background: #d1ffd1;
    float: right;
    text-align: right;
}
.admin-message {
    background: #fff;
    border: 1px solid #ccc;
    float: left;
    text-align: left;
}
.message-meta {
    font-size: 0.8em;
    color: #666;
    margin-top: 5px;
}
.chat-input {
    margin-top: 20px;
    display: flex;
    gap: 10px;
}
.chat-input textarea {
    flex: 1;
    resize: none;
}
.chat-input button {
    width: 100px;
}
</style>
</head>
<body>
<div class="chat-container">
    <h3>お問い合わせチャット</h3>

    <div class="chat-history">
<?php
    if (empty($messages)) {
        echo "<p>お問い合わせ内容がありません。メッセージを送信してください。</p>";
    } else {
        foreach ($messages as $msg) {
            $is_member = ($msg['sender_type'] === 'member');
            $class = $is_member ? 'member-message' : 'admin-message';
            $safe_text = nl2br(htmlspecialchars($msg['message_text'], ENT_QUOTES));
            $time = htmlspecialchars($msg['created_at']);
            echo "<div class='chat-message {$class}'>";
            echo $safe_text;
            echo "<div class='message-meta'>{$time}</div>";
            echo "</div>";
        }
    }
?>
    </div>

    <form method="post" class="chat-input">
        <textarea name="message_text" rows="3" placeholder="メッセージを入力してください"></textarea>
        <button type="submit">送信</button>
    </form>
</div>
</body>
</html>

<?php
    }

    public function __destruct(){
        parent::__destruct();
    }
}

// ページ作成
$page_obj = new cnode();
$page_obj->add_child(cutil::create('cheader'));
$page_obj->add_child($main_obj = cutil::create('cmain_node'));
$page_obj->add_child(cutil::create('cfooter'));
$page_obj->create();
$main_obj->execute();
$page_obj->display();
