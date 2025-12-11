<?php
/*!
@file adminmailcontact_list.php
@brief お問い合わせ一覧管理ページ
@copyright Copyright (c) 2024 Yamanoi Yasushi.
*/

require_once("../common/libs.php");

//以下はセッション管理用のインクルード
require_once("../common/auth_adm.php");



class cadmin_contact_list extends cnode {
    private $contacts = [];
    
    public function __construct() {
        parent::__construct();
         $this->admin_name = htmlspecialchars(get_admin_name() ?? "ゲスト");
        $this->load_contacts();
    }


    // DBからお問い合わせ一覧を取得
    private function load_contacts() {
        global $DB_PDO; // PDOインスタンスがここにある想定

        $sql = "SELECT id, inquiry_type, name, email, subject, message, created_at, is_replied FROM contact_messages ORDER BY created_at DESC";

        $stmt = $DB_PDO->prepare($sql);
        $stmt->execute();
        $this->contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create() {}

    public function display() {
        $admin_name = $this->admin_name;  // ローカル変数に代入

        $html = <<<"HTML"
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>お問い合わせ一覧 - 管理画面</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
<link rel="stylesheet" type="text/css" href="../css/style.css">
<style>
body {
    background-color: #f8f9fa;
}
.container {
    max-width: 1000px;
    margin: 40px auto;
    background: #fff;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 0 20px rgba(0,0,0,0.1);
}
h1 {
    margin-bottom: 30px;
    font-weight: bold;
}
.table-wrap {
    overflow-x: auto;
}
.table th, .table td {
    vertical-align: middle !important;
}
</style>
</head>


<body>
<div class="layout d-flex">

  <!-- 左メニュー -->
  <aside class="manegement_left border-end p-3" style="width: 250px;">
    <h5><strong>メニュー</strong></h5>
    <ul class="nav flex-column">
      <li class="nav-item"><a class="nav-link" href="manegement_top.php">トップ画面</a></li>
      <li class="nav-item"><a class="nav-link" href="member_list.php">ユーザー管理</a></li>
      <li class="nav-item"><a class="nav-link" href="admin_master_list.php">管理者管理</a></li>
      <li class="nav-item"><a class="nav-link" href="contact_admin_talk.php">ユーザーお問い合わせ</a></li>
      <li class="nav-item"><a class="nav-link" href="adminmailcontact_list.php">メールお問い合わせ</a></li>
      <li class="nav-item"><a class="nav-link" href="Creation_list.php">作品</a></li>
      <li class="nav-item"><a class="nav-link" href="HolyLand_list.php">聖地</a></li>
      <li class="nav-item"><a class="nav-link" href="admin_News_list.php">ニュース</a></li>
      <li class="nav-item"><a class="nav-link" href="admin_logout.php">ログアウト</a></li>

	  ようこそ{$admin_name}さん
    </ul>
  </aside>

  <!-- 右側：メイン内容 -->
   
  <div class="manegement_main">
	<h5 class="section-title">聖地一覧</h5>

  <main class="flex-fill">

  <div class="container">
    <h1>お問い合わせ一覧</h1>
    <div class="table-wrap">
    <table class="table table-striped table-bordered">
        <thead class="table-primary">
            <tr>
                <th>ID</th>
                <th>お問い合わせ種類</th>
                <th>お名前</th>
                <th>メールアドレス</th>
                <th>件名</th>
                <th>内容</th>
                <th>送信日時</th>
                <th>返信</th> <!-- ←追加 -->
            </tr>
        </thead>
        <tbody>
HTML;

        foreach ($this->contacts as $c) {
    $row_class = ($c['is_replied'] == 0) ? 'table-danger' : '';
    $html .= '<tr class="' . $row_class . '">';  // ここだけでOK
    
    $html .= '<td>' . (int)$c['id'] . '</td>';
    $html .= '<td>' . htmlspecialchars($c['inquiry_type']) . '</td>';
    $html .= '<td>' . htmlspecialchars($c['name']) . '</td>';
    $html .= '<td><a href="mailto:' . htmlspecialchars($c['email']) . '">' . htmlspecialchars($c['email']) . '</a></td>';
    $html .= '<td>' . htmlspecialchars($c['subject']) . '</td>';
    $html .= '<td style="max-width:300px; white-space: pre-wrap; word-break: break-word;">' . htmlspecialchars($c['message']) . '</td>';
    $html .= '<td>' . htmlspecialchars($c['created_at']) . '</td>';
    $html .= '<td><a href="adminmailcontact_detail.php?id=' . (int)$c['id'] . '" class="btn btn-sm btn-primary">返信</a></td>';
    
    $html .= '</tr>';
}


        if (count($this->contacts) === 0) {
            $html .= '<tr><td colspan="7" class="text-center">お問い合わせはまだありません。</td></tr>';
        }

        $html .= <<<HTML
        </tbody>
    </table>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  </main>
	</div>
</div>
</body>
</html>
HTML;

        echo $html;
    }

    public function __destruct() {
        parent::__destruct();
    }
}

// メイン処理
$page_obj = new cnode();
$page_obj->add_child(cutil::create('cadmin_contact_list'));
$page_obj->create();
$page_obj->display();
