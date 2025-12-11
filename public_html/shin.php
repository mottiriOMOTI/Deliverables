<?php
/*!
@file Login.php
@brief 新規登録画面
@copyright Copyright (c) 2024 Yamanoi Yasushi.
*/

require_once("common/libs.php");

class cmain_node extends cnode {

    private $errors = [];

    public function __construct() {
        parent::__construct();
    }

    public function create() {
        $this->handle_post();
    }

    public function display() {
        echo <<<HTML
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">

    <link rel="stylesheet" href="css/yuta_style.css">
    
<title>新規登録</title>

</head>
<body class="body_shin">
<div class="form-box_shin">
    <h2>新規登録</h2>
HTML;

        // エラー表示
        if (!empty($this->errors)) {
            echo '<div class="error">';
            foreach ($this->errors as $e) {
                echo htmlspecialchars($e) . "<br>";
            }
            echo '</div>';
        }

        echo <<<FORM
    <form method="POST">
        <div class="user_shin">
            <input type="text" name="nickname" placeholder="ニックネーム" required>
            <input type="email" name="email" placeholder="メールアドレス" required>
            <input type="email" name="email_confirm" placeholder="確認メールアドレス" required>
            <input type="password" name="password" placeholder="パスワード" required>
            <input type="password" name="password_confirm" placeholder="確認パスワード" required>
        </div>
        <div class="doui_shin">
            <label><input type="checkbox" name="check[]" value="プライバシーポリシー"> <a href="policy.html">プライバシーポリシーに同意する</a></label>
            <label><input type="checkbox" name="check[]" value="利用規約"> <a href="kiyaku.html">利用規約に同意する</a></label>
        </div>
        <button class = "button_shin"type="submit">登録</button>
    </form>
</div>
</body>
</html>
FORM;
    }

    private function handle_post() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

        $nickname = trim($_POST['nickname'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $email_confirm = trim($_POST['email_confirm'] ?? '');
        $password = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';
        $checks = $_POST['check'] ?? [];

        $this->errors = [];

        // バリデーション
        if ($nickname === '') {
            $this->errors[] = 'ニックネームを入力してください。';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->errors[] = '有効なメールアドレスを入力してください。';
        }
        if ($email !== $email_confirm) {
            $this->errors[] = 'メールアドレスが一致しません。';
        }
        if (strlen($password) < 8) {
            $this->errors[] = 'パスワードは8文字以上で入力してください。';
        }
        if ($password !== $password_confirm) {
            $this->errors[] = 'パスワードが一致しません。';
        }
        if (!in_array('プライバシーポリシー', $checks)) {
            $this->errors[] = 'プライバシーポリシーに同意してください。';
        }
        if (!in_array('利用規約', $checks)) {
            $this->errors[] = '利用規約に同意してください。';
        }

        // 登録処理
        if (empty($this->errors)) {
            try {
                $pdo = new PDO('mysql:host=localhost;dbname=j2025ddb;charset=utf8mb4', 'j2025ddb', 'HGhAOGIIlKrOKklE!');
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

                $stmt = $pdo->prepare('INSERT INTO member (member_name, member_login, enc_password) VALUES (:name, :login, :password)');
                $stmt->bindValue(':name', $nickname, PDO::PARAM_STR);
                $stmt->bindValue(':login', $email, PDO::PARAM_STR);
                $stmt->bindValue(':password', cutil::pw_encode($password), PDO::PARAM_STR); // ← 統一！
                $stmt->execute();

                header('Location: Login.php');
                exit;
            } catch (PDOException $e) {
                $this->errors[] = 'データベースエラー: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            }
        }
    }

    public function __destruct() {
        parent::__destruct();
    }
}

// ページ生成処理
$page_obj = new cnode();
$page_obj->add_child(cutil::create('cheader'));
$page_obj->add_child(cutil::create('cmain_node'));
$page_obj->create();
$page_obj->display();
