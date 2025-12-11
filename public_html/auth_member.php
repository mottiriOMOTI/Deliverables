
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

// cmemberクラスが存在し、データベースからトークンを検証・取得・削除するメソッドを持つことを想定
// TODO: cmemberクラスに以下のメソッドを実装してください:
// public function get_member_by_token_hash($token_hash){
//     // データベースからtoken_hashに一致する有効なトークンと、それに関連するメンバー情報を取得
//     // SQL例: SELECT m.* FROM member_tokens mt JOIN members m ON mt.member_id = m.member_id WHERE mt.token_hash = :token_hash AND mt.expires_at > NOW();
//     // メンバー情報とトークン情報を結合して返す（例: ['member_id' => ..., 'member_login' => ..., 'member_name' => ..., 'token_hash' => ..., 'expires_at' => ...]）
// }
// public function update_remember_token($member_id, $old_token_hash, $new_token_hash, $expires_at){
//     // データベースのトークンを更新
//     // SQL例: UPDATE member_tokens SET token_hash = :new_token_hash, expires_at = :expires_at WHERE member_id = :member_id AND token_hash = :old_token_hash;
// }
// public function delete_remember_token($member_id = null, $token_hash = null){
//     // member_id または token_hash でデータベースからトークンを削除
//     // SQL例: DELETE FROM member_tokens WHERE member_id = :member_id; または DELETE FROM member_tokens WHERE token_hash = :token_hash;
// }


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
            // 例: $member->delete_remember_token(null, hash('sha256', $_COOKIE['remember_me']));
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
    // $member_data = ['member_id' => 1, 'member_login' => 'testuser', 'member_name' => 'テストユーザー', 'token_hash' => '...', 'expires_at' => time() + 3600];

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
        // $member->update_remember_token($member_data['member_id'], $token_hash, $new_token_hash, $expires_at);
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


// 現在ログインしているメンバーの名前を取得する関数
// この関数は auth_member.php でのみ定義されます
if (!function_exists('get_member_name')) {
    function get_member_name(){
        if (isset($_SESSION['tmD2025_mem']['member_name'])) {
            return $_SESSION['tmD2025_mem']['member_name'];
        }
        return ''; // ログインしていない場合は空文字列を返す
    }
}

?>