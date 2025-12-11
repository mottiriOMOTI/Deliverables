<?php
require_once("common/libs.php");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

class cmain_node extends cnode {
    private $member_id;
    private $member_name;
    private $firstChar;
    private $subscribe_info = '';

    public function __construct() {
    parent::__construct();
    if (session_status() === PHP_SESSION_NONE) session_start();

    $this->member_id = $_SESSION['tmD2025_mem']['member_id'] ?? null;
    $this->member_name = $_SESSION['tmD2025_mem']['member_name'] ?? 'ゲスト';

    try {
        $pdo = new PDO('mysql:host=localhost;dbname=j2025ddb;charset=utf8mb4', 'j2025ddb', 'HGhAOGIIlKrOKklE!', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        
        // アイコン取得
        $stmt = $pdo->prepare('SELECT main_image FROM member WHERE member_id = :id');
        $stmt->execute([':id' => $this->member_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $img = $row && !empty($row['main_image']) ? $row['main_image'] : 'images/yuta_icon.png';
        $this->firstChar = '<img src="/~j2025d/' . htmlspecialchars($img, ENT_QUOTES) . '" style="width:80px; height:80px; border-radius:80%;">';

        // サブスク情報取得
        $stmt2 = $pdo->prepare('SELECT subscribe_date, expire_date FROM member_subscribe WHERE member_id = :id');
        $stmt2->execute([':id' => $this->member_id]);
        $sub = $stmt2->fetch(PDO::FETCH_ASSOC);

        if ($sub) {
            $sub_date = htmlspecialchars($sub['subscribe_date']);
            $exp_date = htmlspecialchars($sub['expire_date']);
            $this->subscribe_info = "<p>サブスク開始日：{$sub_date}</p><p>有効期限：{$exp_date}</p>";
        } else {
            $this->subscribe_info = "<p>現在サブスクに登録していません。</p>";
        }

    } catch (PDOException $e) {
        $this->firstChar = '<img src="/~j2025d/images/yuta_icon.png" style="width:80px; height:80px; border-radius:80%;">';
        $this->subscribe_info = '<p>サブスク情報の取得に失敗しました。</p>';
    }
}

    public function execute() {
        global $DB_PDO;
        // Ajaxメッセージ送信
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'send_message') {
            $message_text = trim($_POST['message_text'] ?? '');
            if ($message_text !== '' && $this->member_id !== null) {
                // 会話スレッドを取得または新規作成
                $sql = "SELECT conversation_id FROM conversations WHERE member_id = :mid";
                $stmt = $DB_PDO->prepare($sql);
                $stmt->execute([':mid' => $this->member_id]);
                $conversation = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($conversation) {
                    $conversation_id = $conversation['conversation_id'];
                } else {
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
                // AjaxなのでJSON応答だけしてexit
                header('Content-Type: application/json');
                echo json_encode(['status' => 'ok']);
                exit();
            } else {
                header('HTTP/1.1 400 Bad Request');
                echo json_encode(['status' => 'error', 'message' => 'Invalid input']);
                exit();
            }
        }

        // Ajaxでメッセージ取得
        if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['ajax']) && $_GET['ajax'] === 'get_messages') {
            if ($this->member_id === null) {
                header('HTTP/1.1 401 Unauthorized');
                echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
                exit();
            }
            $sql = "SELECT conversation_id FROM conversations WHERE member_id = :mid";
            $stmt = $DB_PDO->prepare($sql);
            $stmt->execute([':mid' => $this->member_id]);
            $conversation = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$conversation) {
                // 会話なしなら空配列返す
                header('Content-Type: application/json');
                echo json_encode(['messages' => []]);
                exit();
            }

            $conversation_id = $conversation['conversation_id'];
            $sql = "SELECT sender_type, message_text, created_at FROM messages WHERE conversation_id = :cid ORDER BY created_at ASC";
            $stmt = $DB_PDO->prepare($sql);
            $stmt->execute([':cid' => $conversation_id]);
            $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

            header('Content-Type: application/json');
            echo json_encode(['messages' => $messages]);
            exit();
        }

        // 履歴消去処理（必要ならここに）
        if ($this->member_id !== null && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_history'])) {
            $stmt = $DB_PDO->prepare("DELETE FROM Member_Creation_log WHERE member_id = :mid");
            $stmt->execute([':mid' => $this->member_id]);
            header("Location: " . $_SERVER['REQUEST_URI']);
            exit();
        }
    }

    public function create() {}

    public function display() {
        global $DB_PDO;
        $isLoggedIn = ($this->member_id !== null);


        
         // ここでサブスク状態取得・ボタン生成
$subscribe_html = '';
if ($this->member_id !== null) {
    try {
        $stmt = $DB_PDO->prepare("SELECT subscribe FROM member WHERE member_id = :mid");
        $stmt->execute([':mid' => $this->member_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $subscribe = ($row && isset($row['subscribe'])) ? (int)$row['subscribe'] : 0;

        if ($subscribe === 1) {
            $subscribe_html = <<<HTML
<form method="post" action="unsubscribe.php" onsubmit="return confirm('サブスクを解除してもよろしいですか？');">
  <button type="submit" name="unsubscribe" class="btn btn-warning">サブスクを解除する</button>
</form>
HTML;
        } else {
            $subscribe_html = <<<HTML
<form method="post" action="subscribe.php">
  <button type="submit" name="subscribe" class="btn btn-primary">サブスクに登録する</button>
</form>
HTML;
        }
    } catch (Exception $e) {
        $subscribe_html = '<p>サブスク状態の取得に失敗しました。</p>';
    }
} else {
    $subscribe_html = '<p>ログインしてください。</p>';
}

        if (empty($_SESSION['tmD2025_mem']['member_id'])) {
            header('Location: Login.php');
            exit;
        }

        $member_id = (int)$_SESSION['tmD2025_mem']['member_id'];

        $dsn  = 'mysql:host=localhost;dbname=j2025ddb;charset=utf8mb4';
        $user = 'j2025ddb';
        $pass = 'HGhAOGIIlKrOKklE!';

        try {
            $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        } catch (PDOException $e) {
            die('DB接続エラー: ' . $e->getMessage());
        }

        $stmt = $pdo->prepare('SELECT member_name, member_login, main_image FROM member WHERE member_id = :id');
        $stmt->execute([':id' => $member_id]);
        $current = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$current) {
            die('ユーザが存在しません');
        }

        $member_name = $current['member_name'];
        $member_login = $current['member_login'];
        $main_image = $current['main_image'] ?: 'images/yuta_icon.png';

        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['message_text'])) {
            $member_name = trim($_POST['member_name'] ?? '');
            $member_login = trim($_POST['member_login'] ?? '');
            $pass_raw = $_POST['password'] ?? '';
            $pass_c = $_POST['password_confirm'] ?? '';

            if ($pass_raw !== $pass_c) {
                $errors[] = 'パスワードが一致しません。';
            }

            // 画像アップロード（任意）
            $new_main_image = $main_image;
            if (!empty($_FILES['icon']['name']) && $_FILES['icon']['error'] === UPLOAD_ERR_OK) {
                $tmp_name = $_FILES['icon']['tmp_name'];
                $ext = pathinfo($_FILES['icon']['name'], PATHINFO_EXTENSION);
                $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

                if (in_array(strtolower($ext), $allowed, true)) {
                    $tmp_dir = __DIR__ . '/admin/uploads/tmp/';
                    $final_dir = __DIR__ . '/admin/uploads/final_Usericon/';

                    $new_name = uniqid('icon_', true) . '.' . $ext;
                    $tmp_path = $tmp_dir . $new_name;
                    $final_path = $final_dir . $new_name;

                    // move_uploaded_file → 一時保存
                    if (move_uploaded_file($tmp_name, $tmp_path)) {
                        // 一時ファイルを最終保存場所に移動
                        if (rename($tmp_path, $final_path)) {
                            // DB用パスは相対パスで保存
                            $new_main_image = 'admin/uploads/final_Usericon/' . $new_name;
                        } else {
                            $errors[] = '最終保存に失敗しました。パスや権限を確認してください。';
                        }
                    } else {
                        $errors[] = '画像のアップロードに失敗しました。';
                    }
                } else {
                    $errors[] = '許可されていない画像形式です。';
                }
            }

            if (empty($errors)) {
                $pdo->beginTransaction();
                try {
                    $params = [
                        ':nick' => $member_name,
                        ':mail' => $member_login,
                        ':icon' => $new_main_image,
                        ':id'   => $member_id,
                    ];

                    $sql = 'UPDATE member SET member_name = :nick, member_login = :mail, main_image = :icon';

                    if ($pass_raw !== '') {
                        $sql .= ', enc_password = :pass';
                        $params[':pass'] = cutil::pw_encode($pass_raw);
                    }

                    $sql .= ' WHERE member_id = :id';

                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    $pdo->commit();

                    $main_image = $new_main_image;
                    
                    // セッション情報も更新
                    $_SESSION['tmD2025_mem']['member_name'] = $member_name;
                    
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $errors[] = '更新に失敗しました: ' . $e->getMessage();
                }
            }
        }

        // ニュース取得
        $news_html = '';
        try {
            $news_obj = new cnews();
            $news_list = $news_obj->get_all(false, 0, 10); // debug=false、最新10件取得

            if (!empty($news_list)) {
                $news_html .= '<div class="news-section" style="max-width:800px; margin-top:20px;">';
                $news_html .= '<div class="news-title" style="font-size:2rem; font-weight:bold; color:#333; margin-bottom:20px;"><span>N</span>EWS</div>';
                $news_html .= '<div class="news-container" style="max-height:400px; overflow-y:auto; padding:15px; background:#f8f9fa; border-radius:10px;">';
                
                foreach ($news_list as $news) {
                    $date = htmlspecialchars($news['News_data']);
                    $header = htmlspecialchars($news['News_header']);
                    $id = (int)$news['News_id'];

                    $news_html .= '<div class="news-item" style="margin-bottom:15px; padding:15px; background:white; border-radius:8px; box-shadow:0 2px 4px rgba(0,0,0,0.1);">';
                    $news_html .= '<span class="news-date" style="color:#666; font-size:0.9rem; display:block; margin-bottom:5px;">' . $date . '</span>';
                    $news_html .= '<span class="news-content">';
                    $news_html .= '<a href="News_Page.php?nid=' . $id . '" class="custom-link" target="_blank" rel="noopener noreferrer" style="color:#007bff; text-decoration:none; font-weight:500;">';
                    $news_html .= $header;
                    $news_html .= '</a>';
                    $news_html .= '</span>';
                    $news_html .= '</div>';
                }
                
                $news_html .= '</div>';
                $news_html .= '</div>';
            } else {
                $news_html = '<div class="news-section"><p>現在、表示できるニュースがありません。</p></div>';
            }
        } catch (Exception $e) {
            $news_html = '<div class="news-section"><p>ニュースの取得に失敗しました。しばらく時間をおいて再度お試しください。</p></div>';
        }

        
        // Ajax + JavaScriptで動的チャット表示
        $chat_html = '';
        if ($isLoggedIn) {
            $chat_html = <<<HTML
<div class="chat-container" style="max-width:800px; background:#f6f9f6; padding:20px; border-radius:10px; margin-top:20px;">
  <h3>お問い合わせチャット</h3>
  <div id="chat-history" class="chat-history" style="max-height:300px; overflow-y:auto; margin-bottom:10px;">
    <p>読み込み中...</p>
  </div>
  <form id="chat-form" class="chat-input" style="display:flex; gap:10px;">
    <textarea name="message_text" rows="3" placeholder="メッセージを入力してください" style="flex:1; resize:none;"></textarea>
    <button type="submit" style="width:100px;">送信</button>
  </form>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
function escapeHtml(text) {
  return text.replace(/[&<>"']/g, function(m) {
    return {'&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'}[m];
  });
}



function loadMessages() {
  $.get('?ajax=get_messages', function(data) {
    var history = $('#chat-history');
    history.empty();
    if(data.messages.length === 0){
      history.append('<p>お問い合わせ内容がありません。メッセージを送信してください。</p>');
    } else {
      data.messages.forEach(function(msg){
        var isMember = (msg.sender_type === 'member');
        var safeText = escapeHtml(msg.message_text).replace(/\\n/g, '<br>');
        var time = escapeHtml(msg.created_at);
        var div = $('<div></div>').addClass('chat-message').addClass(isMember ? 'member-message' : 'admin-message');
        div.css({
          'margin-bottom':'15px',
          'padding':'10px 15px',
          'border-radius':'12px',
          'max-width':'70%',
          'clear':'both',
          'background': isMember ? '#d1ffd1' : '#fff',
          'float': isMember ? 'right' : 'left',
          'text-align': isMember ? 'right' : 'left',
          'border': isMember ? 'none' : '1px solid #ccc'
        });
        div.html(safeText + '<div class="message-meta" style="font-size:0.8em; color:#666; margin-top:5px;">' + time + '</div>');
        history.append(div);
      });
      history.scrollTop(history[0].scrollHeight);
    }
  });
}

$(function(){
  loadMessages();
  setInterval(loadMessages, 3000);

  $('#chat-form').on('submit', function(e){
    e.preventDefault();
    var msg = $(this).find('textarea[name="message_text"]').val().trim();
    if(msg.length === 0) return;
    $.post('', {ajax: 'send_message', message_text: msg}, function(res){
      $('#chat-form textarea[name="message_text"]').val('');
      loadMessages();
    }).fail(function(){
      alert('メッセージ送信に失敗しました。');
    });
  });
});
</script>
HTML;
        } else {
            $chat_html = '<p>ログインしていません。チャットをご利用になるにはログインしてください。</p>';
        }

        $error_html = '';
        if ($errors) {
            $error_html .= '<div class="error_change">';
            foreach ($errors as $e) {
                $error_html .= '<p>' . htmlspecialchars($e, ENT_QUOTES, 'UTF-8') . '</p>';
            }
            $error_html .= '</div>';
        }

        $member_name_h = htmlspecialchars($member_name, ENT_QUOTES, 'UTF-8');
        $member_login_h = htmlspecialchars($member_login, ENT_QUOTES, 'UTF-8');
        $icon_h = htmlspecialchars($main_image, ENT_QUOTES, 'UTF-8');
        $safeName = htmlspecialchars($this->member_name, ENT_QUOTES, 'UTF-8');

        $echo_str = <<<"END_BLOCK"
        
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
<link rel="stylesheet" href="css/yuta_style.css">
<link rel="stylesheet" href="css/haga_style.css">

<main class="layout">
<!-- サイドバー -->
<aside class="sidebar">
  <h2>マイページ</h2>
  <div class="sub-text">あなたの画面</div>
  <a href="http://150.95.36.201/~j2025d/mypage.php" class="menu-link" data-content="mypage">マイページ</a>
  <a href="#" class="menu-link active" data-content="account">アカウントの管理</a>
  <a href="#" class="menu-link" data-content="news">NEWs</a>
  <a href="#" class="menu-link" data-content="subsc">サブスクライズ</a>
  <a href="#" class="menu-link" data-content="help">ヘルプ/お問い合わせ</a>
</aside>

<!-- メインコンテンツ -->
<section class="main-content">
  <div class="avatar">
    {$this->firstChar}
  </div>
  <div class="username">{$safeName}</div>

  <!-- アカウント情報 -->
  <div id="account" class="content-box active">
    <div class="form-box_change">
      <h2>アカウント情報</h2>
      {$error_html}
      <form method="POST" enctype="multipart/form-data">
        <input class="input_change" type="text" name="member_name" value="{$member_name_h}" placeholder="ニックネーム" required>
        <input class="input_change" type="email" name="member_login" value="{$member_login_h}" placeholder="メールアドレス" required>
        <input class="input_change" type="password" name="password" placeholder="password (変更する場合のみ)">
        <input class="input_change" type="password" name="password_confirm" placeholder="確認password">

        <label>アイコン変更</label>
        <p><img src="{$icon_h}" alt="現在のアイコン" width="100" height="100" style="border-radius:50%;"></p>
        <input type="file" name="icon" accept="image/*">
        <br>
        <button type="submit">変更</button>
        <a class="nav-link" href="Logout.php">ログアウト</a>
      </form>
    </div>
  </div>

  <!-- マイページ -->
  <div id="mypage" class="content-box">
    <h3>マイページ</h3>
    <p>マイページに戻ります。</p>
  </div>
  
  <!-- ニュース -->
  <div id="news" class="content-box">
    <h3>最新のお知らせ</h3>
    {$news_html}
  </div>
  
<div id="subsc" class="content-box">
  <h3>サブスクライズ</h3>
  {$this->subscribe_info}
  {$subscribe_html}
</div>


  <!-- ヘルプ -->
  <div id="help" class="content-box">
    <h3>ヘルプ/お問い合わせ</h3>
    {$chat_html}
  </div>
</section>
</main>

<!-- JavaScript -->
<script>
// サイドバーのメニューリンク処理
const links = document.querySelectorAll('.menu-link');
const contents = document.querySelectorAll('.content-box');

links.forEach(link => {
  link.addEventListener('click', e => {
    e.preventDefault();
    
    // 外部リンクの場合は通常の遷移を行う
    if (link.href && link.href.includes('mypage.php')) {
      window.location.href = link.href;
      return;
    }
    
    // サイドバーのアクティブ状態を更新
    links.forEach(l => l.classList.remove('active'));
    link.classList.add('active');
    
    // コンテンツの表示切り替え
    const targetId = link.getAttribute('data-content');
    if (targetId) {
      contents.forEach(c => c.classList.remove('active'));
      const targetContent = document.getElementById(targetId);
      if (targetContent) {
        targetContent.classList.add('active');
      }
    }
  });
});
</script>



END_BLOCK;

        echo $echo_str;
    }

    public function __destruct() {
        parent::__destruct();
    }
}

$page_obj = new cnode();
$page_obj->add_child(cutil::create('cheader'));
$main_obj = cutil::create('cmain_node');
$page_obj->add_child($main_obj);
$page_obj->add_child(cutil::create('cfooter'));
$page_obj->create();
$main_obj->execute();
$page_obj->display();
?>