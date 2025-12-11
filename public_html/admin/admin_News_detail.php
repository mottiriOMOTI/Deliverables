<?php
/*!
@file admin_News_detail.php
@brief ニュース詳細
@copyright Copyright (c) 2024 Yamanoi Yasushi.
*/

//ライブラリをインクルード
require_once("../common/libs.php");
require_once("../common/auth_adm.php");

$err_array = array();
$err_flag = 0;
$page_obj = null;
$News_id = 0;


function get_admin_id(){
    return $_SESSION['tmD2025_adm']['admin_master_id'] ?? 0;
}


//--------------------------------------------------------------------------------------
///	本体ノード
//--------------------------------------------------------------------------------------
class cmain_node extends cnode {

	public function __construct() {
		parent::__construct();

		global $News_id;

		if(isset($_GET['nid']) && cutil::is_number($_GET['nid']) && $_GET['nid'] > 0){
			$News_id = $_GET['nid'];
		}

		if(isset($_POST['News_id']) && cutil::is_number($_POST['News_id']) && $_POST['News_id'] > 0){
			$News_id = $_POST['News_id'];
		}
	}

	public function post_default(){
		cutil::post_default("News_header",'');
		cutil::post_default("News_content",'');
		cutil::post_default("News_data", date("Y-m-d"));
	}

	public function execute(){
		global $err_array;
		global $err_flag;
		global $page_obj;
		global $News_id;

		if(is_null($page_obj)){
			echo 'ページが無効です';
			exit();
		}

		if(isset($_POST['func'])){
			switch($_POST['func']){
				case 'set':
					$page_obj->paramchk();
					if($err_flag != 0){
						$_POST['func'] = 'edit';
					}else{
						$this->regist();
					}
				break;
				case 'conf':
					$page_obj->paramchk();
					if($err_flag != 0){
						$_POST['func'] = 'edit';
					}
				break;
				case 'edit':
					// 戻るボタン
				break;
				default:
					echo '原因不明のエラーです。';
					exit;
				break;
			}
		}else{
			if($News_id > 0){
				$news_obj = new cnews();
				$_POST = $news_obj->get_tgt(false, $News_id);
				if(cutil::array_chk($_POST)){
					$_POST['func'] = 'edit';
				}else{
					$_POST['func'] = 'new';
				}
			}else{
				$_POST['func'] = 'new';
			}
		}
	}

	public function paramchk(){
		global $err_array;
		global $err_flag;

		if(cutil_ex::chkset_err_field($err_array,'News_header','見出し','isset_nl')){
			$err_flag = 1;
		}
		if(cutil_ex::chkset_err_field($err_array,'News_content','本文','isset_nl')){
			$err_flag = 1;
		}
		if(cutil_ex::chkset_err_field($err_array,'News_data','日付','isset_nl')){
			$err_flag = 1;
		}
	}

	public function regist(){
    global $News_id;

    $change_obj = new crecord();
    $dataarr = array();
    $dataarr['News_header'] = (string)$_POST['News_header'];
    $dataarr['News_content'] = (string)$_POST['News_content'];

    // News_dataから時刻を除去（日付部分だけ）
    $date_only = '';
    if (!empty($_POST['News_data'])) {
        $date_only = substr($_POST['News_data'], 0, 10); // 例: "2025-07-16 12:34:56" → "2025-07-16"
    }
    $dataarr['News_data'] = $date_only;

    $dataarr['News_admin_id'] = get_admin_id();

    if($News_id > 0){
        $where = 'News_id = :News_id';
        $wherearr[':News_id'] = (int)$News_id;
        $change_obj->update_core(false, 'News', $dataarr, $where, $wherearr, false);
        cutil::redirect_exit($_SERVER['PHP_SELF'].'?nid='.$News_id);
    }else{
        $new_id = $change_obj->insert_core(false,'News',$dataarr,false);
        cutil::redirect_exit($_SERVER['PHP_SELF'].'?nid='.$new_id);
    }
}


	public function get_err_flag(){
		global $err_flag;

		if($err_flag == 1){
			return '<p class="text-danger">入力エラーがあります。各項目のエラーを確認してください。</p>';
		}
		return '';
	}

	public function get_News_id_txt(){
		global $News_id;
		return $News_id > 0 ? $News_id : '新規';
	}

	public function get_News_header(){
		global $err_array;
		$tgt = new ctextbox('News_header', $_POST['News_header'], 'size="70"');
		$ret_str = $tgt->get($_POST['func'] == 'conf');
		if(isset($err_array['News_header'])){
			$ret_str .= '<br /><span class="text-danger">'.cutil::ret2br($err_array['News_header']).'</span>';
		}
		return $ret_str;
	}

	public function get_News_content(){
    global $err_array;
    $val = htmlspecialchars($_POST['News_content'] ?? '', ENT_QUOTES);
    $readonly = ($_POST['func'] == 'conf') ? 'readonly' : '';
    $ret_str = "<textarea name='News_content' rows='5' cols='70' $readonly>$val</textarea>";
    if(isset($err_array['News_content'])){
        $ret_str .= '<br /><span class="text-danger">'.cutil::ret2br($err_array['News_content']).'</span>';
    }
    return $ret_str;
}


	public function get_News_data(){
		global $err_array;
		$tgt = new ctextbox('News_data', $_POST['News_data'], 'type="date" size="20"');
		$ret_str = $tgt->get($_POST['func'] == 'conf');
		if(isset($err_array['News_data'])){
			$ret_str .= '<br /><span class="text-danger">'.cutil::ret2br($err_array['News_data']).'</span>';
		}
		return $ret_str;
	}

	public function get_switch(){
		global $News_id;
		$ret_str = '';
		if($_POST['func'] == 'conf'){
			$button = $News_id > 0 ? '更新' : '追加';
			$ret_str = '<input type="button" value="戻る" onClick="set_func_form(\'edit\',\'\')"/>&nbsp;';
			$ret_str .= '<input type="button" value="'.$button.'" onClick="set_func_form(\'set\',\'\')"/>';
		}else{
			$ret_str = '<input type="button" value="確認" onClick="set_func_form(\'conf\',\'\')"/>';
		}
		return $ret_str;
	}

	public function display(){
		global $News_id;
?>

<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>ニュース詳細</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
<link rel="stylesheet" type="text/css" href="../css/style.css">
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
      <div class="container mt-4">
<h5 class="mb-4">ニュース詳細</h5>
<?= $this->get_err_flag(); ?>

<form name="form1" action="<?= $_SERVER['PHP_SELF']; ?>" method="post">
<a href="admin_News_list.php">一覧に戻る</a>
<table class="table table-bordered">
<tr>
<th>ID</th>
<td><?= $this->get_News_id_txt(); ?></td>
</tr>
<tr>
<th>見出し</th>
<td><?= $this->get_News_header(); ?></td>
</tr>
<tr>
<th>本文</th>
<td><?= $this->get_News_content(); ?></td>
</tr>
<tr>
<th>日付</th>
<td><?= $this->get_News_data(); ?></td>
</tr>
</table>

<input type="hidden" name="func" value="" />
<input type="hidden" name="param" value="" />
<input type="hidden" name="News_id" value="<?= $News_id; ?>" />

<p class="text-center"><?= $this->get_switch(); ?></p>
</form>

<script>
function set_func_form(func_value, param_value){
	var form = document.forms['form1'];
	form.func.value = func_value;
	form.param.value = param_value;
	form.submit();
}
</script>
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
