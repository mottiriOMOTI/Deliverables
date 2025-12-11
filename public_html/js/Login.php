<?php
/*!
@file Login.php
@brief メンバーログイン
*/

require_once("common/libs.php");

session_start();

$err_array = array();
$err_flag = 0;
$page_obj = null;

$ERR_STR = ""; // エラー情報
$member_login = "";
$member_password = "";

//--------------------------------------------------------------------------------------
// 本体ノード
//--------------------------------------------------------------------------------------
class cmain_node extends cnode {
    //--------------------------------------------------------------------------------------
    public function __construct(){
        parent::__construct();
    }

    //--------------------------------------------------------------------------------------
    // 本体実行（POST後）
    //--------------------------------------------------------------------------------------
    public function execute(){
        global $ERR_STR;
        global $member_login;
        global $member_password;
        if(isset($_SESSION['tmD2025_mem']['err']) && $_SESSION['tmD2025_mem']['err'] != ""){
            $ERR_STR = $_SESSION['tmD2025_mem']['err'];
        }
        //このセッションをクリア
        $_SESSION['tmD2025_mem'] = array();

        if(isset($_POST['member_login']) && isset($_POST['member_password'])){
            // strip_tagsでタグ除去しつつチェック
            $login_input = strip_tags($_POST['member_login']);
            $password_input = strip_tags($_POST['member_password']);

            if($this->chk_member_login($login_input, $password_input)){
                $_SESSION['tmD2025_mem']['member_login'] = $login_input;
                $_SESSION['tmD2025_mem']['member_password'] = $member_password;
                cutil::redirect_exit("index.php");
            }
        }
    }

    //--------------------------------------------------------------------------------------
    // 構築時のログインチェック
    //--------------------------------------------------------------------------------------
    public function create(){
    }

    //--------------------------------------------------------------------------------------
    // ログインチェック関数（member_login + パスワードで認証）
    //--------------------------------------------------------------------------------------
    function chk_member_login($member_login_input, $password_input){
        global $ERR_STR;
        global $member_login;
        global $member_password;

        // DB接続情報
        $dsn = 'mysql:host=localhost;dbname=j2025ddb;charset=utf8mb4';
        $db_user = 'j2025ddb';
        $db_pass = 'HGhAOGIIlKrOKklE!';

        try {
            $pdo = new PDO($dsn, $db_user, $db_pass);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $stmt = $pdo->prepare("SELECT member_login, member_password,  FROM member WHERE member_name = :name");
            $stmt->bindValue(':name', $member_login_input, PDO::PARAM_STR);
            $stmt->execute();

            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if($row === false){
                $ERR_STR .= "ユーザー名が存在しません。\n";
                return false;
            }

            // パスワード検証 (password_hash + password_verify の想定)
            if(!password_verify($password_input, $row['mumber_password'])){
                $ERR_STR .= "パスワードが違います。\n";
                return false;
            }

            $member_login = $row['member_login'];
            $member_password = $row['member_password'];
            return true;

        } catch (PDOException $e) {
            $ERR_STR .= "データベースエラー: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . "\n";
            return false;
        }
    }

    //--------------------------------------------------------------------------------------
    // 画面にログインパネルを表示
    //--------------------------------------------------------------------------------------
    public function display(){
        global $ERR_STR;

        $error = cutil::ret2br($ERR_STR);
        $self = $_SERVER['PHP_SELF'];

        $echo_str = <<<END_BLOCK

<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <title>ログイン画面</title>
  <style>

    /* ログインボックス */
    .login-box {
      background: #ccc;
      padding: 40px;
      text-align: center;
      margin: 60px auto;
      width: 300px;
      border-radius: 10px;
    }

    input {
      display: block;
      margin: 10px auto;
      padding: 10px;
      width: 80%;
    }

    .error {
      color: red;
    }

  </style>
</head>
<body>

  <!-- ログインフォーム -->
  <div class="login-box">
    <h5><strong>メンバーログイン</strong></h5>
    <p class="error">{$error}</p>
    <form action="{$self}" method="post">
      <div class="mb-3">
        <label for="member_login" class="form-label">ユーザー名</label>
        <input type="text" id="member_login" name="member_login" required>
      </div>
      <div class="mb-3">
        <label for="member_password" class="form-label">パスワード</label>
        <input type="password" id="member_password" name="member_password" required>
      </div>
      <p class="text-center"><input type="submit" value="ログイン" id="login_button"></p>
    </form>
    <p><a href="shiki.php">新規登録はこちら</a></p>
  </div>

</body>
</html>

END_BLOCK;

        echo $echo_str;
    }

    //--------------------------------------------------------------------------------------
    // デストラクタ
    //--------------------------------------------------------------------------------------
    public function __destruct(){
        parent::__destruct();
    }
}

//--------------------------------------------------------------------------------------
// 実行部分
//--------------------------------------------------------------------------------------

// ページを作成
$page_obj = new cnode();
// ヘッダ追加
$page_obj->add_child(cutil::create('cheader'));
// 本体追加
$page_obj->add_child($main_obj = cutil::create('cmain_node'));
// 構築時にログインチェックも行います
$page_obj->create();
// 本体実行（表示前処理）
$main_obj->execute();
// レンダリング
$page_obj->display();

?>
