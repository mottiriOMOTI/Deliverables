<?php
/*!
@file mypage.php
@brief メインメニュー
@copyright Copyright (c) 2024 Yamanoi Yasushi.
*/

//ライブラリをインクルード
require_once("common/libs.php");

//--------------------------------------------------------------------------------------
/// 本体ノード
//--------------------------------------------------------------------------------------
class cmain_node extends cnode {
    private $member_id;
    private $member_name;
    private $firstChar;
    private $subscribe_info = '';
    

    public function __construct() {
    parent::__construct();

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $this->member_id = $_SESSION['tmD2025_mem']['member_id'] ?? null;
    $this->member_name = $_SESSION['tmD2025_mem']['member_name'] ?? 'ゲスト';
    $this->firstChar = '';
    $this->subscribe_info = '';

    if ($this->member_id !== null) {
        try {
            $dsn  = 'mysql:host=localhost;dbname=j2025ddb;charset=utf8mb4';
            $user = 'j2025ddb';
            $pass = 'HGhAOGIIlKrOKklE!';

            $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

            // アイコン取得
            $stmt = $pdo->prepare('SELECT main_image FROM member WHERE member_id = :id');
            $stmt->execute([':id' => $this->member_id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($row && !empty($row['main_image'])) {
                $icon_path = '/~j2025d/' . htmlspecialchars($row['main_image'], ENT_QUOTES);
                $this->firstChar = '<img src="' . $icon_path . '" style="width:80px; height:80px; border-radius:80%;">';
            } else {
                // デフォルトアイコン
                $this->firstChar = '<img src="/~j2025d/images/yuta_icon.png" style="width:80px; height:80px; border-radius:80%;">';
            }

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
}


    public function execute() {
    global $DB_PDO;

    function jsonResponse($success, $html = '', $message = '', $extra = []) {
        header('Content-Type: application/json');
        echo json_encode(array_merge([
            'success' => $success,
            'html' => $html,
            'message' => $message
        ], $extra));
        exit();
    }

    // Ajaxリクエスト判定
    $is_ajax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';

    // GET: チャットメッセージ取得
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['ajax']) && $_GET['ajax'] === 'get_messages') {
        if ($this->member_id === null) {
            http_response_code(401);
            jsonResponse(false, '', 'ログインしてください');
        }

        $stmt = $DB_PDO->prepare("SELECT conversation_id FROM conversations WHERE member_id = :mid");
        $stmt->execute([':mid' => $this->member_id]);
        $conversation = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$conversation) {
            jsonResponse(true, '', '', ['messages' => []]);
        }

        $stmt = $DB_PDO->prepare("SELECT sender_type, message_text, created_at FROM messages WHERE conversation_id = :cid ORDER BY created_at ASC");
        $stmt->execute([':cid' => $conversation['conversation_id']]);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

        jsonResponse(true, '', '', ['messages' => $messages]);
    }

    // POSTリクエスト処理
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        // 履歴削除（フォームから直接送信時）
        if (isset($_POST['clear_history'])) {
            if ($this->member_id !== null) {
                $stmt = $DB_PDO->prepare("DELETE FROM Member_Creation_log WHERE member_id = :mid");
                $stmt->execute([':mid' => $this->member_id]);
                header("Location: " . $_SERVER['REQUEST_URI']);
                exit();
            }
        }

        // アカウント情報変更は display() に任せる（ここでは処理しない）
        if (isset($_POST['member_name'])) {
            return;
        }

        // Ajax処理開始（ajaxキー or actionキー）
        if ($is_ajax) {
            if ($this->member_id === null) {
                http_response_code(401);
                jsonResponse(false, '', 'ログインしてください');
            }

            try {
                if (isset($_POST['ajax'])) {
                    switch ($_POST['ajax']) {

                        case 'send_message':
                            $message_text = trim($_POST['message_text'] ?? '');
                            if ($message_text === '') throw new Exception('メッセージを入力してください');

                            // スレッド取得または作成
                            $stmt = $DB_PDO->prepare("SELECT conversation_id FROM conversations WHERE member_id = :mid");
                            $stmt->execute([':mid' => $this->member_id]);
                            $conversation = $stmt->fetch(PDO::FETCH_ASSOC);

                            if ($conversation) {
                                $conversation_id = $conversation['conversation_id'];
                            } else {
                                $stmt = $DB_PDO->prepare("INSERT INTO conversations (member_id) VALUES (:mid)");
                                $stmt->execute([':mid' => $this->member_id]);
                                $conversation_id = $DB_PDO->lastInsertId();
                            }

                            // メッセージ追加
                            $stmt = $DB_PDO->prepare("INSERT INTO messages (conversation_id, sender_type, sender_id, message_text, created_at) VALUES (:cid, 'member', :mid, :msg, NOW())");
                            $stmt->execute([
                                ':cid' => $conversation_id,
                                ':mid' => $this->member_id,
                                ':msg' => $message_text
                            ]);

                            jsonResponse(true, '', 'メッセージ送信完了');
                            break;

                        case 'create_folder':
                            $name = trim($_POST['new_folder_name'] ?? '');
                            if ($name === '') throw new Exception('フォルダ名を入力してください');

                            $stmt = $DB_PDO->prepare("INSERT INTO Holyland_folder (member_id, folder_name) VALUES (:mid, :name)");
                            $stmt->execute([':mid' => $this->member_id, ':name' => $name]);

                            $html = generateBookmarkHTML($this->member_id, $DB_PDO);
                            jsonResponse(true, $html, 'フォルダを作成しました');
                            break;

                        case 'rename_folder':
                            $fid = (int)($_POST['folder_id'] ?? 0);
                            $newName = trim($_POST['rename_folder_name'] ?? '');
                            if (!$fid || $newName === '') throw new Exception('不正な入力です');

                            $stmt = $DB_PDO->prepare("UPDATE Holyland_folder SET folder_name = :name WHERE folder_id = :fid AND member_id = :mid");
                            $stmt->execute([':name' => $newName, ':fid' => $fid, ':mid' => $this->member_id]);

                            $html = generateBookmarkHTML($this->member_id, $DB_PDO);
                            jsonResponse(true, $html, 'フォルダ名を変更しました');
                            break;

                        case 'delete_folder':
                            $fid = (int)($_POST['folder_id'] ?? 0);
                            if (!$fid) throw new Exception('不正な入力です');

                            $DB_PDO->prepare("DELETE FROM Holyland_folder_items WHERE folder_id = :fid")->execute([':fid' => $fid]);
                            $DB_PDO->prepare("DELETE FROM Holyland_folder WHERE folder_id = :fid AND member_id = :mid")->execute([':fid' => $fid, ':mid' => $this->member_id]);

                            $html = generateBookmarkHTML($this->member_id, $DB_PDO);
                            jsonResponse(true, $html, 'フォルダを削除しました');
                            break;

                        case 'add_to_folder':
                            $fid = (int)($_POST['move_to_folder'] ?? 0);
                            $hid = (int)($_POST['holyland_id'] ?? 0);
                            if (!$fid || !$hid) throw new Exception('不正な入力です');

                            $stmt = $DB_PDO->prepare("SELECT 1 FROM Holyland_folder_items WHERE folder_id = :fid AND holyland_id = :hid");
                            $stmt->execute([':fid' => $fid, ':hid' => $hid]);

                            if (!$stmt->fetch()) {
                                $DB_PDO->prepare("INSERT INTO Holyland_folder_items (folder_id, holyland_id) VALUES (:fid, :hid)")
                                       ->execute([':fid' => $fid, ':hid' => $hid]);
                            }

                            $html = generateBookmarkHTML($this->member_id, $DB_PDO);
                            jsonResponse(true, $html, 'フォルダに追加しました');
                            break;

                        case 'remove_from_folder':
                            $fid = (int)($_POST['folder_id'] ?? 0);
                            $hid = (int)($_POST['holyland_id'] ?? 0);
                            if (!$fid || !$hid) throw new Exception('不正な入力です');

                            $DB_PDO->prepare("DELETE FROM Holyland_folder_items WHERE folder_id = :fid AND holyland_id = :hid")
                                   ->execute([':fid' => $fid, ':hid' => $hid]);

                            $html = generateBookmarkHTML($this->member_id, $DB_PDO);
                            jsonResponse(true, $html, 'フォルダから削除しました');
                            break;

                        default:
                            throw new Exception('不明な操作です');
                    }
                }

                // actionパラメータにも対応可能（追加用途用）
                if (isset($_POST['action'])) {
                    // 今回は`action`は`ajax`と同じ機能なので特に処理なし
                    // 必要があれば拡張可能
                    throw new Exception('不正なリクエストです');
                }

            } catch (Exception $e) {
                http_response_code(400);
                jsonResponse(false, '', $e->getMessage());
            }
        }

        // AjaxじゃないPOSTは不正扱い（エラー表示）
        http_response_code(400);
        echo "不正なリクエストです";
        exit();
    }

    // ここまで来たら普通に表示（displayで処理）
}


    public function create() {}

    public function display() {
        global $DB_PDO;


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



        $isLoggedIn = ($this->member_id !== null);
        $safeName = htmlspecialchars($this->member_name);

        // いいね欄データ取得
        $likes_html = '';
        if ($isLoggedIn) {
            $sql = "
                SELECT c.creation_id, c.creation_name, c.creation_MainPicture_path
                FROM Rank_match rm
                JOIN Creation c ON rm.creation_id = c.creation_id
                WHERE rm.member_id = :mid
            ";
            $stmt = $DB_PDO->prepare($sql);
            $stmt->execute([':mid' => $this->member_id]);
            $liked_creations = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($liked_creations)) {
                $likes_html .= '<div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-3">';
                foreach ($liked_creations as $creation) {
                    $cid = (int)$creation['creation_id'];
                    $safe_creation_name = htmlspecialchars($creation['creation_name']);
                    $image_path = !empty($creation['creation_MainPicture_path']) ? '/~j2025d/admin/' . htmlspecialchars($creation['creation_MainPicture_path']) : '';
                    $link = "Creation_Page.php?cid={$cid}";

                    $likes_html .= <<<HTML
<div class="col" style="max-width: 150px; margin: 5px;">
  <a href="{$link}" class="text-decoration-none text-dark">
    <div class="card shadow-sm rounded-4 border-0 h-100 hover-scale d-flex flex-column" style="background: linear-gradient(135deg, rgb(222, 255, 222), rgb(176, 255, 196)); transition: transform 0.3s ease; width: 150px;">
HTML;
                    if ($image_path) {
                        $likes_html .= <<<HTML
      <img src="{$image_path}" class="card-img-top rounded-top" style="object-fit: cover; height: 150px;">
HTML;
                    }
                    $likes_html .= <<<HTML
      <div class="card-body text-center mt-auto" style="padding: 0.5rem;">
        <h5 class="card-title text-primary fw-bold" style="font-size: 0.9rem; margin-bottom: 0;">
          <span>{$safe_creation_name}</span>
        </h5>
      </div>
    </div>
  </a>
</div>
HTML;
                }
                $likes_html .= '</div>';
            } else {
                $likes_html = '<p>まだいいねした作品がありません。</p>';
            }
        } else {
            $likes_html = '<p>ログインしていません。</p>';
        }

        // 聖地ブックマークリスト取得
        // 聖地ブックマークリスト取得（フォルダ操作付き）
$bookmark_html = '';

if ($isLoggedIn) {
    // サブスク状態取得
    $stmt = $DB_PDO->prepare("SELECT subscribe FROM member WHERE member_id = :mid");
    $stmt->execute([':mid' => $this->member_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $subscribe = ($row && isset($row['subscribe'])) ? (int)$row['subscribe'] : 0;

    if ($subscribe === 1) {
        // フォルダ作成フォーム
        $bookmark_html .= <<<HTML
<form id="create-folder-form" class="ajax-form" data-action="create-folder" style="margin-bottom: 20px;">
    <input type="text" name="new_folder_name" placeholder="新しいフォルダ名" required>
    <button type="submit" class="btn btn-success btn-sm">フォルダ作成</button>
</form>

HTML;

        // フォルダ表示
        $stmt = $DB_PDO->prepare("SELECT * FROM Holyland_folder WHERE member_id = :mid");
        $stmt->execute([':mid' => $this->member_id]);
        $folders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($folders)) {
            foreach ($folders as $folder) {
                $fid = (int)$folder['folder_id'];
                $fname = htmlspecialchars($folder['folder_name']);

                $bookmark_html .= <<<HTML
<div style="margin-bottom:10px; border:1px solid #ccc; padding:10px; border-radius:8px;">
    <h5>{$fname}</h5>

    <div style="margin-bottom:10px;">
      <form method="post" class="rename-folder-form ajax-form" data-action="rename-folder" style="margin-bottom:5px;">
          <input type="hidden" name="folder_id" value="{$fid}">
          <input type="text" name="rename_folder_name" placeholder="新しい名前" class="form-control form-control-sm mb-2" required>
          <button type="submit" name="rename_folder" class="btn btn-warning btn-sm">名前変更</button>
      </form>

      <form method="post"class="delete-folder-form ajax-form" data-action="delete-folder">
          <input type="hidden" name="folder_id" value="{$fid}">
          <button type="submit" name="delete_folder" class="btn btn-danger btn-sm" onclick="return confirm('本当に削除しますか？')">フォルダ削除</button>
      </form>
    </div>

    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-3">
HTML;

                // フォルダ内聖地取得
                $stmt2 = $DB_PDO->prepare("
                    SELECT h.Holyland_id, h.Holyland_name, h.Holyland_picture_path
                    FROM Holyland_folder_items fi
                    JOIN Holyland h ON fi.holyland_id = h.Holyland_id
                    WHERE fi.folder_id = :fid
                ");
                $stmt2->execute([':fid' => $fid]);
                $items = $stmt2->fetchAll(PDO::FETCH_ASSOC);

                foreach ($items as $holyland) {
                    $hid = (int)$holyland['Holyland_id'];
                    $safe_name = htmlspecialchars($holyland['Holyland_name']);
                    $image = !empty($holyland['Holyland_picture_path']) ? '/~j2025d/admin/' . htmlspecialchars($holyland['Holyland_picture_path']) : '';

                    $bookmark_html .= '<div class="col" style="margin: 10px; max-width: 160px;">';
                    $bookmark_html .= '<div class="card shadow-sm rounded-4 border-0 h-100 hover-scale d-flex flex-column justify-content-between" style="background: linear-gradient(135deg, #e0f7fa, #b2ebf2); width: 160px;">';

                    // 画像があればリンク内に画像＋テキスト
                    $bookmark_html .= "<a href=\"Holyland_Page.php?hid={$hid}\" class=\"text-decoration-none text-dark\">";
                    if ($image) {
                        $bookmark_html .= "<img src=\"{$image}\" class=\"card-img-top rounded-top\" style=\"object-fit: cover; height: 130px; width: 100%;\">";
                    }
                    $bookmark_html .= <<<HTML
            <div class="card-body text-center px-2 py-1" style="padding: 0.5rem;">
                <h5 class="card-title text-primary fw-bold" 
                    style="font-size: 0.9rem; margin-bottom: 5px; word-break: break-word; 
                           overflow: hidden; text-overflow: ellipsis; display: -webkit-box; 
                           -webkit-line-clamp: 2; -webkit-box-orient: vertical;">
                    {$safe_name}
                </h5>
            </div>
        </a>
HTML;

                    // フォルダから外すフォームはリンク外
                    $bookmark_html .= <<<HTML
        <form method="post" style="padding: 0 0.5rem 0.5rem; margin:0;" class="remove-from-folder-form ajax-form" data-action="remove-from-folder">
            <input type="hidden" name="folder_id" value="{$fid}">
            <input type="hidden" name="holyland_id" value="{$hid}">
            <button type="submit" name="remove_from_folder" class="btn btn-outline-danger btn-sm w-100">フォルダの外に出す</button>
        </form>
    </div>
</div>
HTML;
                }
                $bookmark_html .= '</div></div>';
            }
        } else {
            $bookmark_html .= '<p>フォルダがまだ作成されていません。</p>';
        }

        // フォルダに未分類の聖地表示（移動用）
        $sql = "
            SELECT h.Holyland_id, h.Holyland_name, h.Holyland_picture_path
            FROM Rank_match_Holyland rmh
            JOIN Holyland h ON rmh.Holyland_id = h.Holyland_id
            WHERE rmh.member_id = :mid
            AND NOT EXISTS (
                SELECT 1 FROM Holyland_folder_items fi
                WHERE fi.holyland_id = h.Holyland_id
            )
        ";
        $stmt = $DB_PDO->prepare($sql);
        $stmt->execute([':mid' => $this->member_id]);
        $unfoldered = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($unfoldered)) {
            $bookmark_html .= '<h4 style="margin-top:20px;">未分類の聖地</h4>';
            $bookmark_html .= '<div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-3">';

            foreach ($unfoldered as $holyland) {
                $hid = (int)$holyland['Holyland_id'];
                $safe_name = htmlspecialchars($holyland['Holyland_name']);
                $image = !empty($holyland['Holyland_picture_path']) ? '/~j2025d/admin/' . htmlspecialchars($holyland['Holyland_picture_path']) : '';

                $bookmark_html .= '<div class="col" style="max-width: 160px; margin: 10px;">';
                $bookmark_html .= '<div class="card shadow-sm rounded-4 border-0 h-100 hover-scale d-flex flex-column justify-content-between" style="background: linear-gradient(135deg, #fffde7, #fff9c4); width: 150px;">';

                $bookmark_html .= "<a href=\"Holyland_Page.php?hid={$hid}\" class=\"text-decoration-none text-dark\">";
                if ($image) {
                    $bookmark_html .= "<img src=\"{$image}\" class=\"card-img-top rounded-top\" style=\"object-fit: cover; height: 150px;\">";
                }

                $bookmark_html .= <<<HTML
                <div class="card-body text-center px-2 py-1" style="padding: 0.5rem;">
                    <h5 class="card-title text-dark fw-bold" 
                        style="font-size: 0.9rem; margin-bottom: 5px; word-break: break-word; 
                               overflow: hidden; text-overflow: ellipsis; display: -webkit-box; 
                               -webkit-line-clamp: 2; -webkit-box-orient: vertical;">
                        {$safe_name}
                    </h5>
                </div>
            </a>
HTML;

                // 移動用フォームはリンクの外に
                $bookmark_html .= '<form method="post" class="add-to-folder-form ajax-form" data-action="add-to-folder" style="margin-top:5px;">';
                $bookmark_html .= "<input type=\"hidden\" name=\"holyland_id\" value=\"{$hid}\">";
                $bookmark_html .= '<select name="move_to_folder" class="form-select form-select-sm mb-1" required>';

                foreach ($folders as $folder) {
                    $fid = (int)$folder['folder_id'];
                    $fname = htmlspecialchars($folder['folder_name']);
                    $bookmark_html .= "<option value=\"{$fid}\">{$fname}</option>";
                }

                $bookmark_html .= '</select>';
                $bookmark_html .= '<button type="submit" name="add_to_folder" class="btn btn-outline-primary btn-sm w-100">移動</button>';
                $bookmark_html .= '</form>';

                $bookmark_html .= '</div></div>';
            }

            $bookmark_html .= '</div>';
        }
    } else {
        // サブスクなし：通常一覧
        $sql = "
            SELECT h.Holyland_id, h.Holyland_name, h.Holyland_picture_path
            FROM Rank_match_Holyland rmh
            JOIN Holyland h ON rmh.Holyland_id = h.Holyland_id
            WHERE rmh.member_id = :mid
        ";
        $stmt = $DB_PDO->prepare($sql);
        $stmt->execute([':mid' => $this->member_id]);
        $bookmarks = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($bookmarks)) {
            $bookmark_html .= '<div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-3">';
            foreach ($bookmarks as $holyland) {
                $hid = (int)$holyland['Holyland_id'];
                $safe_name = htmlspecialchars($holyland['Holyland_name']);
                $image = !empty($holyland['Holyland_picture_path']) ? '/~j2025d/admin/' . htmlspecialchars($holyland['Holyland_picture_path']) : '';

                $bookmark_html .= '<div class="col" style="margin: 10px; max-width: 160px;">';
                $bookmark_html .= '<div class="card shadow-sm rounded-4 border-0 h-100 hover-scale d-flex flex-column justify-content-between" style="background: linear-gradient(135deg, #e0f7fa, #b2ebf2); width: 160px;">';

                $bookmark_html .= "<a href=\"Holyland_Page.php?hid={$hid}\" class=\"text-decoration-none text-dark\">";
                if ($image) {
                    $bookmark_html .= "<img src=\"{$image}\" class=\"card-img-top rounded-top\" style=\"object-fit: cover; height: 130px; width: 100%;\">";
                }

                $bookmark_html .= <<<HTML
                    <div class="card-body text-center px-2 py-1" style="padding: 0.5rem;">
                        <h5 class="card-title text-primary fw-bold" 
                            style="font-size: 0.9rem; margin-bottom: 5px; word-break: break-word; 
                                   overflow: hidden; text-overflow: ellipsis; display: -webkit-box; 
                                   -webkit-line-clamp: 2; -webkit-box-orient: vertical;">
                            {$safe_name}
                        </h5>
                    </div>
                </a>
HTML;
                $bookmark_html .= '</div></div>';
            }
            $bookmark_html .= '</div>';
        } else {
            $bookmark_html .= '<p>まだ聖地をブックマークしていません。</p>';
        }
    }
}


// 作品履歴取得（Number昇順）
$history_html = '';

if ($isLoggedIn) {
    // サブスク状態を取得
    $stmt = $DB_PDO->prepare("SELECT subscribe FROM member WHERE member_id = :mid");
    $stmt->execute([':mid' => $this->member_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $subscribe = ($row && isset($row['subscribe'])) ? (int)$row['subscribe'] : 0;

    // 取得件数をサブスクで切り替え
    $limit = ($subscribe === 1) ? 10 : 3;

    $sql = "
        SELECT c.creation_id, c.creation_name, c.creation_MainPicture_path
        FROM Member_Creation_log mcl
        JOIN Creation c ON mcl.Creation_id = c.creation_id
        WHERE mcl.member_id = :mid
        ORDER BY mcl.Number ASC
        LIMIT :limit
    ";
    $stmt = $DB_PDO->prepare($sql);
    $stmt->bindValue(':mid', $this->member_id, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    $histories = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($histories)) {
        // フォームはリンクの外に配置する
        $history_html .= '<form method="post" onsubmit="return confirm(\'本当に履歴を消去しますか？\');">';
        $history_html .= '<button type="submit" name="clear_history" class="btn btn-danger mb-3">履歴を消去する</button>';
        $history_html .= '</form>';

        $history_html .= '<div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-2">';
        foreach ($histories as $creation) {
            $cid = (int)$creation['creation_id'];
            $safe_creation_name = htmlspecialchars($creation['creation_name']);
            $image_path = !empty($creation['creation_MainPicture_path']) ? '/~j2025d/admin/' . htmlspecialchars($creation['creation_MainPicture_path']) : '';
            $link = "Creation_Page.php?cid={$cid}";

            $history_html .= <<<HTML
<div class="col" style="max-width: 150px; margin: 5px;">
  <a href="{$link}" class="text-decoration-none text-dark">
    <div class="card shadow-sm rounded-4 border-0 h-100 hover-scale d-flex flex-column" style="background: linear-gradient(135deg, rgb(222, 255, 222), rgb(176, 255, 196)); transition: transform 0.3s ease; width: 150px;">
HTML;
            if ($image_path) {
                $history_html .= <<<HTML
      <img src="{$image_path}" class="card-img-top rounded-top" style="object-fit: cover; height: 150px;">
HTML;
            }
            $history_html .= <<<HTML
      <div class="card-body text-center mt-auto" style="padding: 0.5rem;">
        <h5 class="card-title text-primary fw-bold" style="font-size: 0.9rem; margin-bottom: 0;">
          <span>{$safe_creation_name}</span>
        </h5>
      </div>
    </div>
  </a>
</div>
HTML;
        }
        $history_html .= '</div>';
    } else {
        $history_html = '<p>履歴がありません。</p>';
    }
} else {
    $history_html = '<p>ログインしていません。</p>';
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
  <form id="chat-form" class="chat-input" method="post" action="" style="display:flex; gap:10px;">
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


$(function(){

  function bindBookmarkForms() {
  $('#create-folder-form').off('submit').on('submit', createFolderHandler);
  $('.rename-folder-form').off('submit').on('submit', renameFolderHandler);
  $('.delete-folder-form').off('submit').on('submit', deleteFolderHandler);
  $('.add-to-folder-form').off('submit').on('submit', addToFolderHandler);
  $('.remove-from-folder-form').off('submit').on('submit', removeFromFolderHandler);
}

  function renameFolderHandler(e){
    e.preventDefault();
    var form = $(this);
    var folderId = form.find('input[name="folder_id"]').val();
    var newName = form.find('input[name="rename_folder_name"]').val();

    $.post('', {
      ajax: 'rename_folder',
      folder_id: folderId,
      rename_folder_name: newName
    }, function(res){
      location.reload(); // ← これだけでOK
    }).fail(function(){
      alert('エラーが発生しました');
    });
  }

function createFolderHandler(e){
  e.preventDefault();
  var form = $(this);
  var newName = form.find('input[name="new_folder_name"]').val();

  $.post('', {
    ajax: 'create_folder',
    new_folder_name: newName
  }, function(res){
    location.reload(); // または部分更新したい場合は $('#list').html(res.html); など
  }).fail(function(){
    alert('エラーが発生しました');
  });
}

  function deleteFolderHandler(e){
    e.preventDefault();
    if (!confirm('本当に削除しますか？')) return;
    var form = $(this);
    var folderId = form.find('input[name="folder_id"]').val();

    $.post('', {
      ajax: 'delete_folder',
      folder_id: folderId
    }, function(res){
      location.reload(); // ← これだけでOK
    }).fail(function(){
      alert('エラーが発生しました');
    });
  }

  function addToFolderHandler(e){
    e.preventDefault();
    var form = $(this);
    var holylandId = form.find('input[name="holyland_id"]').val();
    var moveTo = form.find('select[name="move_to_folder"]').val();

    $.post('', {
      ajax: 'add_to_folder',
      holyland_id: holylandId,
      move_to_folder: moveTo
    }, function(res){
      location.reload(); // ← これだけでOK
    }).fail(function(){
      alert('エラーが発生しました');
    });
  }

  function removeFromFolderHandler(e){
    e.preventDefault();
    var form = $(this);
    var holylandId = form.find('input[name="holyland_id"]').val();
    var folderId = form.find('input[name="folder_id"]').val();

    $.post('', {
      ajax: 'remove_from_folder',
      holyland_id: holylandId,
      folder_id: folderId
    }, function(res){
      location.reload(); // ← これだけでOK
    }).fail(function(){
      alert('エラーが発生しました');
    });
  }

  // 初回バインド
  bindBookmarkForms();

});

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

    $.post('mypage.php', {ajax: 'send_message', message_text: msg}, function(res){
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

        // HTML出力
        echo <<< END_BLOCK

<!-- コンテンツ -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
<link rel="stylesheet" href="css/haga_style.css">


<main class="layout">
<!-- サイドバー -->
<aside class="sidebar">
  <h2>マイページ</h2>
  <div class="sub-text">あなたの画面</div>
  <a href="#" class="menu-link active" data-content="mypage">マイページ</a>
  <a href="http://150.95.36.201/~j2025d/change.php" >アカウントの管理</a>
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

  <!-- マイページ -->
  <div id="mypage" class="content-box active">
    <h3>マイページ情報</h3>
    <div class="tabs">
      <div class="tab" data-tab="likes">いいね欄</div>
      <div class="tab" data-tab="list">聖地ブックマークリスト</div>
      <div class="tab active" data-tab="history">作品履歴</div>
    </div>

    <div class="tab-content" id="list">
      {$bookmark_html}
    </div>

    <div class="tab-content active" id="history">
      {$history_html}
    </div>

    <div class="tab-content" id="likes">
      {$likes_html}
    </div>
  </div>

  <!-- その他のコンテンツ -->
  <div id="account" class="content-box">
    <h3>アカウント情報変更</h3>
    <p>アカウント情報の編集や設定ができます。</p>
  </div>
  <div id="news" class="content-box">
    <h3>最新のお知らせ</h3>
    <p>新機能や重要なお知らせを表示します。</p>
        {$news_html}
  </div>
<div id="subsc" class="content-box">
  <h3>サブスクライズ</h3>
  {$this->subscribe_info}
  {$subscribe_html}
</div>

  <div id="help" class="content-box">
    <h3>お問い合わせ</h3>
    {$chat_html}
  </div>
</section>
</main>

<!-- JavaScript -->
<script>
const links = document.querySelectorAll('.menu-link');
const contents = document.querySelectorAll('.content-box');

links.forEach(link => {
  link.addEventListener('click', e => {
    e.preventDefault();
    links.forEach(l => l.classList.remove('active'));
    link.classList.add('active');
    const targetId = link.getAttribute('data-content');
    contents.forEach(c => c.classList.remove('active'));
    document.getElementById(targetId)?.classList.add('active');
  });
});

// マイページ内タブ切り替え
const tabButtons = document.querySelectorAll('.tab');
const tabContents = document.querySelectorAll('.tab-content');

tabButtons.forEach(tab => {
  tab.addEventListener('click', () => {
    tabButtons.forEach(t => t.classList.remove('active'));
    tabContents.forEach(c => c.classList.remove('active'));
    tab.classList.add('active');
    const targetId = tab.getAttribute('data-tab');
    document.getElementById(targetId)?.classList.add('active');
  });
});


</script>

<style>
*,
*::before,
*::after {
  box-sizing: border-box;
}
/* 聖地ブックマークリストカードの調整 */
.card {
  border-radius: 1rem;
  box-shadow: 0 4px 8px rgba(0,0,0,0.1);
  transition: transform 0.25s ease, box-shadow 0.25s ease;
  cursor: pointer;
  width: 160px !important;
}

.card:hover {
  transform: scale(1.05);
  box-shadow: 0 8px 20px rgba(0,0,0,0.15);
}

.card-img-top {
  border-top-left-radius: 1rem;
  border-top-right-radius: 1rem;
  width: 100%;
  height: 130px;
  object-fit: cover;
}

.card-title {
  font-size: 0.9rem;
  font-weight: 700;
  word-break: break-word;
  overflow: hidden;
  text-overflow: ellipsis;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
}

form {
  margin-top: 0.5rem;
}

.btn-sm {
  font-size: 0.8rem;
  padding: 0.25rem 0.5rem;
}

.col {
  position: relative;
}

.card {
  overflow: hidden;
}

form {
  display: block;
  margin-top: 5px;
  width: 100%;
  box-sizing: border-box;
}

button.btn-outline-danger.btn-sm.w-100 {
  max-width: 100%;
  box-sizing: border-box;
}

.card-title {
    word-break: break-word;
}
.card-body {
    padding: 0.5rem;
}
.form-control-sm {
    width: 100%;
}

.card:hover {
  transform: scale(1.03);
  box-shadow: 0 10px 25px rgba(255, 183, 77, 0.4);
}
.card-img-top {
  border-top-left-radius: 1.5rem;
  border-top-right-radius: 1.5rem;
}
.hover-scale {
  transition: transform 0.3s, box-shadow 0.3s;
}
a.text-decoration-none:hover .card-title {
  text-decoration: underline;
}

/* チャット用スタイル */
.chat-message.member-message {
  background: #d1ffd1;
  float: right;
  text-align: right;
}
.chat-message.admin-message {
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
</style>

<!-- /コンテンツ -->
END_BLOCK;
    }

    public function __destruct() {
        parent::__destruct();
    }
}

// ページを作成
$page_obj = new cnode();
// ヘッダ追加
$page_obj->add_child(cutil::create('cheader'));
// 本体追加
$main_obj = cutil::create('cmain_node');
$page_obj->add_child($main_obj);
// フッタ追加
$page_obj->add_child(cutil::create('cfooter'));
// 構築時処理
$page_obj->create();
// 実行処理（POST処理など）
$main_obj->execute();
// ページ表示
$page_obj->display();
?>
