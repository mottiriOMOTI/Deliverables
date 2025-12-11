<?php
/********************************

auth_member.php (整理後)

ログインしてなくても続行
ログインしている場合のみ情報も取得

*********************************/
session_start();

if (isset($_SESSION['member_login']) && isset($_SESSION['member_id'])) {
    $member = new cmember();
    $row = $member->get_tgt_login(false, $_SESSION['member_login']);
    if ($row &&
        $row['member_id'] == $_SESSION['member_id'] &&
        $row['member_login'] == $_SESSION['member_login']) {
        // ログインOK
    } else {
        unset($_SESSION['member_id'], $_SESSION['member_login']);
    }
}

function get_member_name() {
    return $_SESSION['member_name'] ?? '';
}


?>
