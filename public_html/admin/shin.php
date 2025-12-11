<?php
/*!
@file Login.php
@brief メインメニュー
@copyright Copyright (c) 2024 Yamanoi Yasushi.
*/

//ライブラリをインクルード
require_once("common/libs.php");

//--------------------------------------------------------------------------------------
///	本体ノード
//--------------------------------------------------------------------------------------
class cmain_node extends cnode {
//--------------------------------------------------------------------------------------
/*!
@brief	コンストラクタ
*/
//--------------------------------------------------------------------------------------
public function __construct() {
//親クラスのコンストラクタを呼ぶ
parent::__construct();
}
//--------------------------------------------------------------------------------------
/*!
@brief	構築時の処理(継承して使用)
@return	なし
*/
//--------------------------------------------------------------------------------------
public function create(){
}
//--------------------------------------------------------------------------------------
/*!
@brief  表示(継承して使用)
@return なし
*/
//--------------------------------------------------------------------------------------
public function display() {



$errors = []; // エラー格納用の配列を初期化

// フォームが送信されたかチェック
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
// 各入力値を受け取る
$real_name = trim($_POST['real_name'] ?? '');
$nickname = trim($_POST['nickname'] ?? '');
$email = trim($_POST['email'] ?? '');
$email_confirm = trim($_POST['email_confirm'] ?? '');
$password = $_POST['password'] ?? '';
$password_confirm = $_POST['password_confirm'] ?? '';
$checks = $_POST['check'] ?? [];

// バリデーションチェック
if ($nickname === '') {
    $errors[] = 'ニックネームを入力してください。';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = '有効なメールアドレスを入力してください。';
}
if ($email !== $email_confirm) {
    $errors[] = 'メールアドレスが一致しません。';
}
if (strlen($password) < 8) {
    $errors[] = 'パスワードは8文字以上で入力してください。';
}
if ($password !== $password_confirm) {
    $errors[] = 'パスワードが一致しません。';
}
if (!in_array('プライバシーポリシー', $checks)) {
    $errors[] = 'プライバシーポリシーに同意してください。';
}
if (!in_array('利用規約', $checks)) {
    $errors[] = '利用規約に同意してください。';
}

// エラーがなければ処理（例：DB登録）
if (empty($errors)) {
    // 登録処理などをここに記述
    // 例: header('Location: thanks.php'); exit;
        // データベース登録処理をここに追加
$dsn = 'mysql:host=localhost;dbname=j2025ddb;charset=utf8mb4';
$db_user = 'j2025ddb';
$db_pass = 'HGhAOGIIlKrOKklE!';

try {
    $pdo = new PDO($dsn, $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->prepare('INSERT INTO member (member_name, member_login, enc_password) VALUES (:name, :login, :password)');
    $stmt->bindValue(':name', $nickname, PDO::PARAM_STR);
    $stmt->bindValue(':login', $email, PDO::PARAM_STR);
    $stmt->bindValue(':password', password_hash($password, PASSWORD_DEFAULT), PDO::PARAM_STR);

    $stmt->execute();

    // 登録完了後にサンクスページなどにリダイレクト
    header('Location: thanks.php');
    exit;

} catch (PDOException $e) {
    $errors[] = 'データベースエラー: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
}
}

}

$echo_str = <<<END_BLOCK
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>新規登録</title>
<style>
* {
    box-sizing: border-box;
}
body {
    margin: 0;
    padding: 0;
    background-color: #fff;
    font-family: sans-serif;
}


.back-btn {
    text-decoration: none;
    color: white;
    margin-left: auto;
    font-size: 14px;
}

main {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 10px;
}

.form-box {
    background: #ccc;
    padding: 40px;
    text-align: center;
    width: 400px;
    border-radius: 10px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.2);
}

.user input {
    display: block;
    margin: 10px auto;
    padding: 10px;
    width: 90%;
    border: 1px solid #aaa;
    border-radius: 5px;
}

.doui {
    margin-top: 20px;
    text-align: left;
}

.doui label {
    display: block;
    margin-bottom: 10px;
}

.doui input[type="checkbox"] {
    margin-right: 5px;
}

.doui a {
    color: #007BFF;
    text-decoration: none;
}

.doui a:hover {
    text-decoration: underline;
}

.error {
    color: red;
    margin-bottom: 15px;
}

button {
    padding: 10px 30px;
    background-color: #333;
    color: white;
    border: none;
    border-radius: 5px;
    margin-top: 15px;
    cursor: pointer;
}
</style>
</head>
<body>

<main>
<div class="form-box">
    <h2>新規登録</h2>
    <form method="POST">
        <div class="user">
            <input type="text" name="nickname" placeholder="ニックネーム" required>
            <input type="email" name="email" placeholder="メールアドレス" required>
            <input type="email" name="email_confirm" placeholder="確認メールアドレス" required>
            <input type="password" name="password" placeholder="パスワード" required>
            <input type="password" name="password_confirm" placeholder="確認パスワード" required>
        </div>

        <div class="doui">
            <label><input type="checkbox" name="check[]" value="プライバシーポリシー"> <a href="policy.html">プライバシーポリシーに同意する</a></label>
            <label><input type="checkbox" name="check[]" value="利用規約"> <a href="kiyaku.html">利用規約に同意する</a></label>
        </div>
        <button type="submit">登録</button>
    </form>
</div>
</main>

</body>
</html>

END_BLOCK;

echo $echo_str;
}


//--------------------------------------------------------------------------------------
/*!
@brief	デストラクタ
*/
//--------------------------------------------------------------------------------------
public function __destruct(){
//親クラスのデストラクタを呼ぶ
parent::__destruct();

}
}

//ページを作成
$page_obj = new cnode();
//ヘッダ追加
$page_obj->add_child(cutil::create('cheader'));
//本体追加
$page_obj->add_child(cutil::create('cmain_node'));
//構築時処理
$page_obj->create();
//ページ全体を表示
$page_obj->display();
?>
