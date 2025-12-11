<?php
/*!
@file contact_admin_talk.php
@brief 管理者用お問い合わせチャット
@copyright Copyright (c) 2024 Yamanoi Yasushi.
*/

require_once("../common/libs.php");
require_once("../common/auth_adm.php");

class cmain_node extends cnode {
    private $admin_id;

    public function __construct() {
        parent::__construct();

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->admin_id = $_SESSION['tmD2025_adm']['admin_master_id'];
    }

    public function execute() {
        global $DB_PDO;

        // POSTはAjax送信されるのでJSON返却へ変更
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['conversation_id']) && isset($_POST['message_text'])) {
            $conversation_id = (int)$_POST['conversation_id'];
            $message_text = trim($_POST['message_text']);
            if ($message_text === '') {
                http_response_code(400);
                echo json_encode(['error' => 'Empty message']);
                exit();
            }

            $sql = "INSERT INTO messages (conversation_id, sender_type, sender_id, message_text, created_at) 
                    VALUES (:cid, 'admin', :aid, :msg, NOW())";
            $stmt = $DB_PDO->prepare($sql);
            $stmt->execute([
                ':cid' => $conversation_id,
                ':aid' => $this->admin_id,
                ':msg' => $message_text
            ]);

            // 挿入後に既読化処理（未読メッセージの既読化は別途検討可能）

            // JSONで成功を返す
            echo json_encode(['success' => true]);
            exit();
        }
    }

    public function create() {}

    public function display() {
        global $DB_PDO;

        $selected_conversation_id = isset($_GET['cid']) ? (int)$_GET['cid'] : 0;
        $admin_name = htmlspecialchars(get_admin_name() ?? "ゲスト");

        // 会話リスト取得（未読数含む）
        $sql = "
            SELECT c.conversation_id, m.member_name,
            SUM(CASE WHEN ms.is_read = 0 AND ms.sender_type = 'member' THEN 1 ELSE 0 END) AS unread_count
            FROM conversations c
            JOIN member m ON c.member_id = m.member_id
            LEFT JOIN messages ms ON c.conversation_id = ms.conversation_id
            GROUP BY c.conversation_id, m.member_name
            ORDER BY c.updated_at DESC
        ";
        $stmt = $DB_PDO->prepare($sql);
        $stmt->execute();
        $conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>お問い合わせ管理</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
<link rel="stylesheet" type="text/css" href="../css/style.css">

<style>
.container { max-width: 1100px; margin: 0 auto; padding: 20px; display: flex; gap: 20px;}
.sidebar { width: 250px; background: #f3f3f3; padding: 10px; border-radius: 8px; height: 500px; overflow-y: auto; }
.chat-area { flex: 1; background: #fff; padding: 15px; border-radius: 8px; height: 500px; display: flex; flex-direction: column; }
.conversation-link { display: block; padding: 8px; margin-bottom: 5px; background: #fff; border-radius: 5px; text-decoration: none; color: #333; }
.conversation-link:hover { background: #d9f0d9; }
.chat-history { flex: 1; overflow-y: auto; margin-bottom: 10px; }
.chat-message { margin-bottom: 10px; padding: 8px 12px; border-radius: 10px; max-width: 70%; clear: both; }
.member-message { background: #e0f7fa; float: left; }
.admin-message { background: #ffe082; float: right; }
.message-meta { font-size: 0.75em; color: #666; margin-top: 3px; }
.chat-input { display: flex; gap: 10px; }
.chat-input textarea { flex: 1; resize: none; }
.chat-input button { width: 100px; }
.conversation-link.unread {
    background-color: #ffb3b3ff;
    font-weight: bold;
}
.conversation-link.active {
    font-weight: bold;
    background-color: #e0f0ff;
}
</style>

</head>

<body>
<div class="layout">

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
    ようこそ<?= $admin_name ?>さん
  </aside>

  <div class="manegement_main">
    <h5 class="section-title">お問い合わせチャット</h5>

    <div class="container">
      <div class="sidebar">
        <h4>会員一覧</h4>
<?php
    foreach ($conversations as $conv) {
        $class = 'conversation-link';
        if ($conv['conversation_id'] == $selected_conversation_id) {
            $class .= ' active';
        }
        if ($conv['unread_count'] > 0) {
            $class .= ' unread';
        }

        echo "<a class='$class' href='contact_admin_talk.php?cid={$conv['conversation_id']}'>{$conv['member_name']}</a>";
    }
?>
      </div>

      <div class="chat-area">
<?php
    if ($selected_conversation_id === 0) {
        echo "<p>左の一覧から会員を選択してください。</p>";
    } else {
        // 既読化はAjaxのget_messages.php側で行ってもよいですが、
        // 初回表示はここで既読化処理も入れておくとよいです
        $sql = "UPDATE messages 
                SET is_read = 1 
                WHERE conversation_id = :cid 
                  AND sender_type = 'member' 
                  AND is_read = 0";
        $stmt = $DB_PDO->prepare($sql);
        $stmt->execute([':cid' => $selected_conversation_id]);
?>
        <div id="chat-history" class="chat-history">
          <p>読み込み中...</p>
        </div>

        <form id="chat-form" class="chat-input">
            <textarea name="message_text" rows="3" placeholder="返信を入力"></textarea>
            <input type="hidden" name="conversation_id" value="<?= $selected_conversation_id ?>">
            <button type="submit">送信</button>
        </form>

<?php
    }
?>
      </div>
    </div>
  </div>
</div>

<script>
(() => {
    const conversationId = <?= $selected_conversation_id ?>;
    const chatHistory = document.getElementById('chat-history');
    const chatForm = document.getElementById('chat-form');
    const textarea = chatForm ? chatForm.querySelector('textarea[name="message_text"]') : null;

    // チャット履歴を取得して表示
    function fetchMessages() {
        if (conversationId === 0) return;

        fetch(`get_messages.php?cid=${conversationId}`)
            .then(res => res.json())
            .then(data => {
                if (!chatHistory) return;
                chatHistory.innerHTML = '';

                if (data.messages.length === 0) {
                    chatHistory.innerHTML = '<p>メッセージはまだありません。</p>';
                    return;
                }

                data.messages.forEach(msg => {
                    const div = document.createElement('div');
                    div.className = (msg.sender_type === 'member') ? 'member-message chat-message' : 'admin-message chat-message';
                    div.innerHTML = msg.message_text.replace(/\n/g, '<br>') +
                        `<div class="message-meta">${msg.created_at}</div>`;
                    chatHistory.appendChild(div);
                });

                // 一番下までスクロール
                chatHistory.scrollTop = chatHistory.scrollHeight;
            })
            .catch(console.error);
    }

    // 5秒ごとにメッセージ更新
    setInterval(fetchMessages, 5000);
    fetchMessages(); // 初回取得

    if (!chatForm) return;

    // フォームのAjax送信処理
    chatForm.addEventListener('submit', e => {
        e.preventDefault();

        const formData = new FormData(chatForm);
        fetch('contact_admin_talk.php', {
            method: 'POST',
            body: formData,
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                textarea.value = '';
                fetchMessages();
            } else {
                alert('送信に失敗しました');
            }
        })
        .catch(err => {
            alert('通信エラーが発生しました');
            console.error(err);
        });
    });

})();
</script>

</body>
</html>
<?php
    }

    public function __destruct(){
        parent::__destruct();
    }
}

// ページ作成
$page_obj = new cmain_node();
$page_obj->create();
$page_obj->execute();
$page_obj->display();
?>
