<?php
/*!
@file admin_News_list.php
@brief ニュース一覧
@copyright Copyright (c) 2024 Yamanoi Yasushi.
*/

//ライブラリをインクルード
require_once("../common/libs.php");
require_once("../common/auth_adm.php");

$err_array = array();
$err_flag = 0;
$page_obj = null;

$news_rows = array();

//--------------------------------------------------------------------------------------
/// 本体ノード
//--------------------------------------------------------------------------------------
class cmain_node extends cnode {

	public function __construct() {
		parent::__construct();
	}

	function readdata(){
		global $news_rows;
		$obj = new cnews();
		$news_rows = $obj->get_all(false);
	}

	function deljob(){
		if(isset($_POST['param']) && $_POST['param'] > 0){
			$where = 'News_id = :News_id';
			$wherearr[':News_id'] = (int)$_POST['param'];
			$change_obj = new crecord();
			$change_obj->delete_core(false,'News',$where,$wherearr,false);
		}
	}

	public function execute(){
		global $page_obj;
		if(is_null($page_obj)) return;

		if(isset($_POST['func'])){
			switch($_POST['func']){
				case "del":
					$this->deljob();
					cutil::redirect_exit($_SERVER['PHP_SELF']);
				break;
				default:
					echo 'エラー';
					exit();
				break;
			}
		}
		$this->readdata();
	}

	public function get_news_rows(){
		global $news_rows;
		$retstr = '';
		if(count($news_rows) > 0){
			foreach($news_rows as $value){
				$javamsg = '【' . htmlspecialchars($value['News_header']) . '】';
				$str =<<<END_BLOCK
<tr>
<td width="10%" class="text-center">{$value['News_data']}</td>
<td width="60%" class="text-center">
<a href="admin_News_detail.php?nid={$value['News_id']}">{$value['News_header']}</a>
</td>
<td width="10%" class="text-center">
<input type="button" value="削除確認" onClick="del_func_form({$value['News_id']},'{$javamsg}');" />
</td>
</tr>
END_BLOCK;
				$retstr .= $str;
			}
		}else{
			$retstr = '<tr><td colspan="4" class="text-center">ニュースが見つかりません</td></tr>';
		}
		return $retstr;
	}

	public function display(){
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <title>ニュース一覧</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
<link rel="stylesheet" type="text/css" href="../css/style.css">
  <script>
function del_func_form(param, msg) {
    if (confirm(msg + " を削除しますか？")) {
        var form = document.forms['form1'];
        form.func.value = 'del';
        form.param.value = param;
        form.submit();
    }
}
  </script>
</head>
<body>
<div class="layout d-flex">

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

	  ようこそ<?= get_admin_name(); ?>さん
    </ul>
  </aside>

  <div class="manegement_main">
    <h5 class="section-title">ニュース一覧</h5>
    <main class="p-4 flex-fill">
      <div class="contents">
<form name="form1" action="<?= $_SERVER['PHP_SELF']; ?>" method="post">
<p><a href="admin_News_detail.php">新規作成</a></p>
<table class="table table-bordered">
<tr>
<th class="text-center">日付</th>
<th class="text-center">見出し</th>
<th class="text-center">操作</th>
</tr>
<?= $this->get_news_rows(); ?>
</table>
<input type="hidden" name="func" value="">
<input type="hidden" name="param" value="">
</form>
      </div>
    </main>
  </div>
</div>
</body>
</html>
<?php
	}
}

$page_obj = new cnode();
$page_obj->add_child($cmain_obj = cutil::create('cmain_node'));
$page_obj->create();
$cmain_obj->execute();
$page_obj->display();
?>
