<?php
/*!
@file Login.php
@brief アカウント情報ページ（DB 連携 & アイコン変更対応）
*/
require_once ("common/auth_member.php"); 
require_once("common/libs.php");

class cmain_node extends cnode {
    public function __construct() {
        parent::__construct();
    }

    public function create() {}

    public function display() {
        //------------------------------------------------------------
        // 1. セッション & DB 接続
        //------------------------------------------------------------
        session_start();
        if (empty($_SESSION['member_id'])) {
            die('ログインが必要です');
        }
        $member_id = (int)$_SESSION['member_id'];

        // ★ DSN / USER / PASS は環境に合わせて変更
        $dsn  = 'mysql:host=localhost;dbname=app_db;charset=utf8mb4';
        $user = 'app_user';
        $pass = 'app_pass';

        try {
            $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        } catch (PDOException $e) {
            die('DB接続エラー: ' . $e->getMessage());
        }

        //------------------------------------------------------------
        // 2. 現在の会員情報取得（初期表示 & POST エラー時の再表示用）
        //------------------------------------------------------------
        $stmt = $pdo->prepare('SELECT nickname, email, icon_path FROM member WHERE member_id = :id');
        $stmt->execute([':id' => $member_id]);
        $current = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$current) {
            die('ユーザが存在しません');
        }

        // フォーム用初期値
        $nickname = $current['nickname'];
        $email    = $current['email'];
        $icon_path = $current['icon_path'] ?: 'images/default.png';

        //------------------------------------------------------------
        // 3. POST 処理
        //------------------------------------------------------------
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            //----------------------------------------------------------------
            // 3‑1. 入力値取得 & バリデーション
            //----------------------------------------------------------------
            $nickname = trim($_POST['nickname'] ?? '');
            $email    = trim($_POST['email'] ?? '');
            $email_c  = trim($_POST['email_confirm'] ?? '');
            $pass_raw = $_POST['password'] ?? '';
            $pass_c   = $_POST['password_confirm'] ?? '';

            if ($email !== $email_c) {
                $errors[] = 'メールアドレスが一致しません。';
            }
            if ($pass_raw !== $pass_c) {
                $errors[] = 'パスワードが一致しません。';
            }

            // 画像アップロード（任意）
            $new_icon_path = $icon_path; // 変更がなければ現状維持
            if (!empty($_FILES['icon']['name']) && $_FILES['icon']['error'] === UPLOAD_ERR_OK) {
                $tmp_name = $_FILES['icon']['tmp_name'];
                $ext      = pathinfo($_FILES['icon']['name'], PATHINFO_EXTENSION);
                $allowed  = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                if (in_array(strtolower($ext), $allowed, true)) {
                    // 保存先
                    $upload_dir = __DIR__ . '/uploads/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    $new_name = uniqid('icon_', true) . '.' . $ext;
                    $dest     = $upload_dir . $new_name;
                    if (move_uploaded_file($tmp_name, $dest)) {
                        $new_icon_path = 'uploads/' . $new_name; // DB 用パス
                    } else {
                        $errors[] = '画像の保存に失敗しました。';
                    }
                } else {
                    $errors[] = '許可されていない画像形式です。';
                }
            }

            //----------------------------------------------------------------
            // 3‑2. DB 更新（バリデーション OK の場合）
            //----------------------------------------------------------------
            if (empty($errors)) {
                $pdo->beginTransaction();
                try {
                    $params = [
                        ':nick' => $nickname,
                        ':mail' => $email,
                        ':icon' => $new_icon_path,
                        ':id'   => $member_id,
                    ];
                    $sql = 'UPDATE member SET nickname = :nick, email = :mail, icon_path = :icon';

                    if ($pass_raw !== '') { // パスワード変更があるときだけ
                        $sql .= ', password = :pass';
                        $params[':pass'] = password_hash($pass_raw, PASSWORD_DEFAULT);
                    }
                    $sql .= ' WHERE member_id = :id';

                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    $pdo->commit();

                    // 更新後の値を反映
                    $icon_path = $new_icon_path;
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $errors[] = '更新に失敗しました: ' . $e->getMessage();
                }
            }
        }

        //------------------------------------------------------------
        // 4. 画面生成
        //------------------------------------------------------------
        // エラーメッセージ
        $error_html = '';
        if ($errors) {
            $error_html .= '<div class="error">';
            foreach ($errors as $e) {
                $error_html .= '<p>' . htmlspecialchars($e, ENT_QUOTES, 'UTF-8') . '</p>';
            }
            $error_html .= '</div>';
        }

        // エスケープした値を用意
        $nickname_h = htmlspecialchars($nickname, ENT_QUOTES, 'UTF-8');
        $email_h    = htmlspecialchars($email,    ENT_QUOTES, 'UTF-8');
        $icon_h     = htmlspecialchars($icon_path,ENT_QUOTES, 'UTF-8');

        // HTML 出力
        $echo_str = <<<"END_BLOCK"
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>アカウント情報</title>
<style>
body {margin:0;padding:0;font-family:sans-serif;background:#fff;}
.form-box{background:#ccc;padding:40px;text-align:center;border-radius:10px;width:320px;margin:40px auto;}
input{display:block;margin:10px auto;padding:10px;width:80%;}
.error{color:red;margin-bottom:15px;}
</style>
</head>
<body>

<div class="form-box">
<h2>アカウント情報</h2>
{$error_html}
<form method="POST" enctype="multipart/form-data">
    <input type="text" name="nickname" value="{$nickname_h}" placeholder="ニックネーム" required>
    <input type="email" name="email" value="{$email_h}" placeholder="メールアドレス" required>
    <input type="email" name="email_confirm" placeholder="確認メールアドレス" required>
    <input type="password" name="password" placeholder="password (変更する場合のみ入力)">
    <input type="password" name="password_confirm" placeholder="確認password">

    <label>アイコン変更</label>
    <p><img src="{$icon_h}" alt="現在のアイコン" width="100" height="100" style="border-radius:50%;"></p>
    <input type="file" name="icon" accept="image/*">

    <button type="submit">変更</button>
</form>
</div>

</body>
</html>
END_BLOCK;
        echo $echo_str;
    }

    public function __destruct() {
        parent::__destruct();
    }
}

// ページ構築
$page_obj = new cnode();
$page_obj->add_child(cutil::create('cheader'));
$page_obj->add_child(cutil::create('cmain_node'));
$page_obj->create();
$page_obj->display();
?>
