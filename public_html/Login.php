<?php
/*!
@file Login.php
@brief メンバーログイン
*/
// 共通認証ファイルとライブラリを読み込み
require_once("common/libs.php");

// セッションがまだ開始されていない場合のみ開始
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 「ログインを保持する」クッキーの有効期限を定義 (例: 30日後)
// 86400秒 = 1日
define('REMEMBER_ME_EXPIRY', time() + (86400 * 30));

// グローバル変数の初期化
$err_array = array();
$err_flag = 0;
$page_obj = null;
$ERR_STR = ""; // エラー情報
$member_login = "";
$member_password = "";

//--------------------------------------------------------------------------------------
// 本体ノードクラス
//--------------------------------------------------------------------------------------
class cmain_node extends cnode {
    //--------------------------------------------------------------------------------------
    // コンストラクタ
    //--------------------------------------------------------------------------------------
    public function __construct(){
        parent::__construct();
    }

    //--------------------------------------------------------------------------------------
    // 本体実行（POSTリクエスト後、または自動ログイン処理）
    //--------------------------------------------------------------------------------------
    public function execute(){
        global $ERR_STR; // グローバルエラー文字列への参照
        global $member_login; // グローバルメンバーログイン名への参照
        global $member_password; // グローバルメンバーパスワードへの参照

        // セッションに保存されたエラーメッセージがあれば取得し、セッションをクリア
        if(isset($_SESSION['tmD2025_mem']['err']) && $_SESSION['tmD2025_mem']['err'] != ""){
            $ERR_STR = $_SESSION['tmD2025_mem']['err'];
        }
        $_SESSION['tmD2025_mem'] = array(); // このセッション情報をクリア

        // ログインフォームからのPOSTデータ処理
        if(isset($_POST['member_login']) && isset($_POST['enc_password'])){
            // 入力値からHTMLタグを除去
            $login_input = strip_tags($_POST['member_login']);
            $password_input = strip_tags($_POST['enc_password']);
            // 「ログインを保持する」チェックボックスの状態を取得
            $remember_me = isset($_POST['remember_me']);

            // メンバー認証を実行
            $member_data = $this->authenticate_member($login_input, $password_input);

            if($member_data !== false){
                // ログイン成功時の処理
                $_SESSION['tmD2025_mem']['member_id'] = $member_data['member_id'];
                $_SESSION['tmD2025_mem']['member_login'] = $member_data['member_login'];
                $_SESSION['tmD2025_mem']['member_name'] = $member_data['member_name'];

                // セッションIDの再生成 (セッション固定攻撃対策)
                session_regenerate_id(true);

                if($remember_me){
                    // 「ログインを保持する」がチェックされている場合、クッキーを設定
                    $this->set_remember_me_cookie($member_data['member_id']);
                } else {
                    // チェックされていない場合は、既存のクッキーを削除
                    $this->clear_remember_me_cookie($member_data['member_id']);
                }
                // ログイン成功後、指定のページへリダイレクト
                cutil::redirect_exit("index.php");
            } else {
                // ログイン失敗時の処理
                $ERR_STR .= "ログイン名またはパスワードが正しくありません。\n";
            }
        }
    }

    //--------------------------------------------------------------------------------------
    // メンバー認証処理
    // @param string $member_login ユーザーが入力したログイン名
    // @param string $member_password ユーザーが入力したパスワード
    // @return array|false 認証成功時はメンバーデータ配列、失敗時はfalse
    //--------------------------------------------------------------------------------------
    private function authenticate_member($member_login, $member_password){
        $member = new cmember();
        // ログイン名でユーザー情報をデータベースから取得
        $row = $member->get_tgt_login(false, $member_login);

        if($row === false || !isset($row['member_id'])){
            // ログイン名が見つからない場合
            return false;
        }

        // パスワードの検証 (cutil::pw_check はハッシュ化されたパスワードを検証すると仮定)
        if(!cutil::pw_check($member_password, $row['enc_password'])){
            // パスワードが一致しない場合
            return false;
        }

        // 認証成功、メンバーデータを返す
        return $row;
    }

    //--------------------------------------------------------------------------------------
    // 「ログインを保持する」クッキーの設定
    // @param int $member_id ログインしたメンバーのID
    //--------------------------------------------------------------------------------------
    private function set_remember_me_cookie($member_id){
        // セキュアなランダムトークンを生成 (64文字の16進数文字列)
        $token = bin2hex(random_bytes(32));

        // トークンをハッシュ化してデータベースに保存する準備
        $token_hash = hash('sha256', $token);
        $expires_at = date('Y-m-d H:i:s', REMEMBER_ME_EXPIRY);

        // ここでデータベースにトークンを保存する処理を実装してください。
        // cmemberクラスに以下のメソッドを追加することを想定しています
        // 既存の同じmember_idのトークンを削除し、新しいトークンを挿入/更新する

        // 現状はデバッグ用のログ出力のみ
        error_log("Remember Me: member_id: {$member_id} のトークンを保存中。ハッシュ: {$token_hash}, 期限: {$expires_at}");

        // クッキーを設定 (HttpOnly, Secure, SameSite=Lax を推奨)
        // 'expires': クッキーの有効期限
        // 'path': クッキーが有効なパス (通常はサイト全体 '/')
        // 'domain': クッキーが有効なドメイン (空にすると現在のドメイン)
        // 'secure': HTTPS接続の場合のみtrue (本番環境ではtrueにしてください)
        // 'httponly': JavaScriptからのクッキーアクセスを禁止
        // 'samesite': CSRF対策 (LaxまたはStrict)
        setcookie('remember_me', $token, [
            'expires' => REMEMBER_ME_EXPIRY,
            'path' => '/',
            'domain' => '',
            'secure' => true, // 本番環境ではtrueに設定
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    }

    //--------------------------------------------------------------------------------------
    // 「ログインを保持する」クッキーのクリア
    // @param int|null $member_id クッキーをクリアするメンバーのID (nullの場合は全てのトークンを対象とする場合)
    //--------------------------------------------------------------------------------------
    private function clear_remember_me_cookie($member_id = null){
        // クッキーを削除 (有効期限を過去に設定することで即座に無効化)
        setcookie('remember_me', '', [
            'expires' => time() - 3600, // 過去の時刻
            'path' => '/',
            'domain' => '',
            'secure' => true, // 本番環境ではtrueに設定
            'httponly' => true,
            'samesite' => 'Lax'
        ]);

        // TODO: ここでデータベースからトークンを削除する処理を実装してください。
        // cmemberクラスに以下のメソッドを追加することを想定しています。
        // 現状はデバッグ用のログ出力のみ
        if ($member_id) {
            error_log("Remember Me: member_id: {$member_id} のトークンを削除中。");
        } else {
            error_log("Remember Me: 全てのトークンを削除中 (member_idが指定されていない場合)。");
        }
    }

    //--------------------------------------------------------------------------------------
    // 構築時のログインチェック (既存のロジックでは特に変更なし)
    //--------------------------------------------------------------------------------------
    public function create(){
        // このメソッドは、ページが作成される際に呼び出されます。
        // 既存のロジックでは、特にログインチェックは行っていません。
    }

    //--------------------------------------------------------------------------------------
    // 画面にログインパネルを表示
    //--------------------------------------------------------------------------------------
    public function display(){
        global $ERR_STR; // グローバルエラー文字列への参照

        // エラーメッセージを改行タグに変換
        $error = cutil::ret2br($ERR_STR);
        // 現在のスクリプト名を取得
        $self = $_SERVER['PHP_SELF'];

        // HTMLコンテンツをヒアドキュメントで出力
        $echo_str = <<<END_BLOCK

<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="css/yuta_style.css">
<title>ログイン画面</title>

</head>
<body class ="body_Login">

<!-- ログインフォーム -->
<div class="login-box_Login">
    <h5 class = h5_Login><strong>メンバーログイン</strong></h5>
    <p class="error_Login">{$error}</p>
    <form action="{$self}" method="post">
        <div class="mb-3_Login">
            <input type="text" id="member_login" name="member_login" placeholder="メールアドレス" required>
        </div>
        <div class="mb-3_Login">
            <input type="password" id="enc_password" name="enc_password" placeholder="password" required>
        </div>
        <div class="checkbox-container_Login">
            <input type="checkbox" id="remember_me" name="remember_me">
            <label for="remember_me">ログインを保持する</label>
        </div>
        <p class="text-center_Login"><input type="submit" value="ログイン" id="login_button"></p>
    </form>
    <p><a class= "a_Login" href="shin.php">新規登録はこちら</a></p>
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

// ページオブジェクトを作成
$page_obj = new cnode();
// ヘッダ部分を追加 (cheaderクラスが存在すると仮定)
$page_obj->add_child(cutil::create('cheader'));
// メインコンテンツ部分を追加
$page_obj->add_child($main_obj = cutil::create('cmain_node'));
// 構築時に必要な処理を実行
$page_obj->create();
// メインオブジェクトの実行 (POST処理や自動ログイン処理)
$main_obj->execute();
// ページのレンダリングと表示
$page_obj->display();

?>
<?php
/********************************

auth_member.php (整理後)

ログインしてなくても続行
ログインしている場合のみ情報も取得

*********************************/
// セッションがまだ開始されていない場合のみ開始
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


// 既にセッションがアクティブでログイン情報があるかチェック
if (isset($_SESSION['tmD2025_mem']['member_id'])) {
    // セッション情報がある場合、それが有効かデータベースと照合して再確認
    $member = new cmember();
    $row = $member->get_tgt_login(false, $_SESSION['tmD2025_mem']['member_login']);

    if ($row &&
        $row['member_id'] == $_SESSION['tmD2025_mem']['member_id'] &&
        $row['member_login'] == $_SESSION['tmD2025_mem']['member_login']) {
        // ログインセッションが有効な場合、最終活動時間を更新してセッションを維持
        $_SESSION['tmD2025_mem']['last_activity'] = time();
    } else {
        // セッション情報が不正な場合、ログアウト処理を実行
        unset($_SESSION['tmD2025_mem']); // セッション変数をクリア
        session_destroy(); // セッションを完全に破棄
        // 不正なセッションの場合、関連する「ログインを保持する」クッキーも削除
        if (isset($_COOKIE['remember_me'])) {
            setcookie('remember_me', '', [
                'expires' => time() - 3600, // 過去の時刻に設定して即座に無効化
                'path' => '/',
                'domain' => '',
                'secure' => true, // 本番環境ではtrueに設定
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
            // TODO: データベースからも関連するトークンを削除する
            error_log("auth_member: 不正なセッションのため、クッキーとDBトークンを削除。");
        }
    }
} else if (isset($_COOKIE['remember_me'])) {
    // セッションがないが、「ログインを保持する」クッキーがある場合
    $token_from_cookie = $_COOKIE['remember_me'];
    $token_hash = hash('sha256', $token_from_cookie); // クッキーのトークンをハッシュ化

    $member = new cmember();
    // TODO: ここでデータベースからトークンを検証し、メンバー情報を取得する処理を実装してください。
    // cmemberクラスの get_member_by_token_hash メソッドを使用することを想定
    $member_data = $member->get_member_by_token_hash($token_hash);

    // デモンストレーションのためのダミーロジック（実際は上記のget_member_by_token_hashを実装）
    // データベースから取得したトークンとユーザー情報をシミュレート
    // 実際にはDBからトークンとユーザー情報を取得し、有効期限もチェックします

    if ($member_data && isset($member_data['member_id'])) {
        // トークンが有効な場合、セッションを再構築
        $_SESSION['tmD2025_mem']['member_id'] = $member_data['member_id'];
        $_SESSION['tmD2025_mem']['member_login'] = $member_data['member_login'];
        $_SESSION['tmD2025_mem']['member_name'] = $member_data['member_name'];
        $_SESSION['tmD2025_mem']['last_activity'] = time();

        // セッションIDの再生成 (セキュリティ強化)
        session_regenerate_id(true);

        // セキュリティ強化のため、トークンを再生成してデータベースとクッキーを更新 (ワンタイムトークン)
        $new_token = bin2hex(random_bytes(32));
        $new_token_hash = hash('sha256', $new_token);
        $expires_at = date('Y-m-d H:i:s', REMEMBER_ME_EXPIRY);

        // TODO: ここでデータベースのトークンを新しいものに更新する処理を実装してください。
        // cmemberクラスの update_remember_token メソッドを使用することを想定
        error_log("auth_member: member_id: {$member_data['member_id']} のトークンを再生成中。");

        setcookie('remember_me', $new_token, [
            'expires' => REMEMBER_ME_EXPIRY,
            'path' => '/',
            'domain' => '',
            'secure' => true, // 本番環境ではtrueに設定
            'httponly' => true,
            'samesite' => 'Lax'
        ]);

    } else {
        // クッキーのトークンが無効または期限切れの場合、クッキーを削除
        setcookie('remember_me', '', [
            'expires' => time() - 3600, // 過去の時刻に設定して即座に無効化
            'path' => '/',
            'domain' => '',
            'secure' => true, // 本番環境ではtrueに設定
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        // TODO: データベースからも関連するトークンを削除する
        // 例: $member->delete_remember_token(null, $token_hash);
        error_log("auth_member: 無効または期限切れのトークン。クッキーとDBエントリを削除。");
    }
}



?>
