<?php
/********************************

auth_member.php (整理後)

ログインしてなくても続行
ログインしている場合のみ情報も取得

*********************************/
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['tmD2025_mem']['member_login']) &&
    isset($_SESSION['tmD2025_mem']['member_id'])) {

    $member = new cmember();
    $row = $member->get_tgt_login(false, $_SESSION['tmD2025_mem']['member_login']);
    if ($row &&
        $row['member_id'] == $_SESSION['tmD2025_mem']['member_id'] &&
        $row['member_login'] == $_SESSION['tmD2025_mem']['member_login']) {

        //ログインしている場合も安心
    } else {
        //情報が変という場合もログアウトしておく
        unset($_SESSION['tmD2025_mem']);
    }
}

function get_member_name(){
    if (isset($_SESSION['tmD2025_mem']['member_name'])) {
        return $_SESSION['tmD2025_mem']['member_name'];
    }
    return '';
}

// auth_member.php の末尾あたりに追記
function is_member_logged_in() {
    return isset($_SESSION['tmD2025_mem']['member_id']);
}

?>
