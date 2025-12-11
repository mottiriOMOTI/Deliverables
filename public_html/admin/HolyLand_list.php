<?php
/*!
@file HolyLand_list.php
@brief メンバー一覧
@copyright Copyright (c) 2024 Yamanoi Yasushi.
*/

//ライブラリをインクルード
require_once("../common/libs.php");

//以下はセッション管理用のインクルード
require_once("../common/auth_adm.php");

$err_array = array();
$err_flag = 0;
$page_obj = null;

//ページの設定
//デフォルトは1
$page = 1;
//もしページが指定されていたら
if(isset($_GET['page']) 
    //なおかつ、数字だったら
    && cutil::is_number($_GET['page'])
    //なおかつ、0より大きかったら
    && $_GET['page'] > 0){
    //パラメータを設定
    $page = $_GET['page'];
}

//1ページのリミット
$limit = 20;
$Holyland_rows = array();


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
	@brief	データ読み込み
	@return	なし
	*/
	//--------------------------------------------------------------------------------------
	function readdata() {
    global $limit, $Holyland_rows, $page;
    $obj = new cHolyland();
    $from = ($page - 1) * $limit;

    $search = $_POST['search'] ?? '';

    $prefecture = isset($_POST['Holyland_prefecture']) ? (int)$_POST['Holyland_prefecture'] : 0;
    $creation_id = isset($_POST['Holyland_Creation_id']) ? (int)$_POST['Holyland_Creation_id'] : 0;
    $there = isset($_POST['Holyland_there']) ? (int)$_POST['Holyland_there'] : -1;

    $Holyland_rows = $obj->get_all(false, $from, $limit, $search, $prefecture, $creation_id, $there);
}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	削除
	@return	なし
	*/
	//--------------------------------------------------------------------------------------
	function deljob(){
		if(isset($_POST['param']) && $_POST['param'] > 0){
			$where = 'Holyland_id = :Holyland_id';
			$wherearr[':Holyland_id'] = (int)$_POST['param'];
			$change_obj = new crecord();
			$change_obj->delete_core(false,'Holyland',$where,$wherearr,false);
		}
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief  本体実行（表示前処理）
	@return なし
	*/
	//--------------------------------------------------------------------------------------
	public function execute(){
		global $err_array;
		global $err_flag;
		global $page_obj;
		if(is_null($page_obj)){
			return;
		}
		if(isset($_POST['func'])){
			switch($_POST['func']){
				case "del":
					//削除操作
					$this->deljob();
					//再読み込みのためにリダイレクト
					cutil::redirect_exit($_SERVER['PHP_SELF']);
				break;
				default:
					echo 'エラー';
					exit();
				break;
			}
		}
		//データの読み込み
		$this->readdata();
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
	@brief	メンバーのリストを得る
	@return	メンバーリストの文字列
	*/
	//--------------------------------------------------------------------------------------
	public function get_Holyland_rows(){
		global $Holyland_rows;
		global $page;
		$retstr = '';
		$urlparam = '&page=' . $page;
		$rowscount = 1;
		if(count($Holyland_rows) > 0){
			foreach($Holyland_rows as $key => $value){
				$javamsg =  '【' . $value['Holyland_name'] . '】';
				$str =<<<END_BLOCK
<tr>
<td width="20%" class="text-center">
{$value['Holyland_id']}
</td>
<td width="65%" class="text-center">
<a href="HolyLand_detail.php?hid={$value['Holyland_id']}{$urlparam}">{$value['Holyland_name']}</a>
</td>
<td width="15%" class="text-center">
	<a href="Holyland_Page_View.php?hid={$value['Holyland_id']}{$urlparam}" class="btn-blue">ページビュー</a>
  <input type="button" value="削除確認" onClick="del_func_form({$value['Holyland_id']},'{$javamsg}');" />
</td>
</tr>
END_BLOCK;
			$retstr .= $str;
			$rowscount++;
			}
		}
		else{
			$retstr =<<<END_BLOCK
<tr><td colspan="3" class="nobottom">メンバーが見つかりません</td></tr>
END_BLOCK;
		}
		return $retstr;
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	ページャーを得る
	@return	ページャー文字列
	*/
	//--------------------------------------------------------------------------------------
	function get_page_block(){
	global $limit, $page;
	$search = $_POST['search'] ?? '';
	$obj = new cHolyland();
	$allcount = $obj->get_all_count(false, $search);
	$ctl = new cpager($_SERVER['PHP_SELF'], $allcount, $limit);
	return $ctl->get('page', $page);
}

	//--------------------------------------------------------------------------------------
	/*!
	@brief	POSTするURLを得る
	@return	POSTするURL
	*/
	//--------------------------------------------------------------------------------------
	function get_tgt_uri(){
		global $page;
		return $_SERVER['PHP_SELF'] 
		. '?page=' . $page;
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief  表示(継承して使用)
	@return なし
	*/
	//--------------------------------------------------------------------------------------
	public function display(){
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <title>管理画面</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
  <link rel="stylesheet" type="text/css" href="../css/style.css">
  <script>
function del_func_form(param, msg) {
    if (confirm(msg + " を削除しますか？")) {
        // form1 の func と param をセットして submit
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

	  ようこそ<?= get_admin_name(); ?>さん
    </ul>
  </aside>

  <!-- 右側：メイン内容 -->
   
  <div class="manegement_main">
	<h5 class="section-title">聖地一覧</h5>

  <main class="p-4 flex-fill">

  <form method="post" action="<?= $this->get_tgt_uri(); ?>" class="mb-3 d-flex flex-wrap gap-2 align-items-center">

  <input type="text" name="search" class="form-control me-2" placeholder="名前で検索"
    value="<?= htmlspecialchars($_POST['search'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

  <!-- 都道府県プルダウン -->
  <select name="Holyland_prefecture" class="form-select me-2" style="width: 150px;">
    <option value="0">都道府県</option>
    <?php
    $pref_obj = new cprefecture();
    $prefs = $pref_obj->get_all(false, 0, $pref_obj->get_all_count(false));
    $sel_pref = $_POST['Holyland_prefecture'] ?? 0;
    foreach ($prefs as $pref) {
        $selected = ($sel_pref == $pref['prefecture_id']) ? 'selected' : '';
        echo "<option value='{$pref['prefecture_id']}' {$selected}>{$pref['prefecture_name']}</option>";
    }
    ?>
  </select>

  <!-- 作品プルダウン -->
  <select name="Holyland_Creation_id" class="form-select me-2" style="width: 150px;">
    <option value="0">作品</option>
    <?php
    $creation_obj = new cCreation();
    $creations = $creation_obj->get_all(false, 0, $creation_obj->get_all_count(false));
    $sel_creation = $_POST['Holyland_Creation_id'] ?? 0;
    foreach ($creations as $creation) {
        $selected = ($sel_creation == $creation['Creation_id']) ? 'selected' : '';
        echo "<option value='{$creation['Creation_id']}' {$selected}>{$creation['Creation_name']}</option>";
    }
    ?>
  </select>

  <!-- 現在実在するかどうか -->
  <select name="Holyland_there" class="form-select me-2" style="width: 120px;">
    <option value="-1" <?= (!isset($_POST['Holyland_there']) || $_POST['Holyland_there'] == -1) ? 'selected' : ''; ?>>実在状況</option>
    <option value="1" <?= (isset($_POST['Holyland_there']) && $_POST['Holyland_there'] == 1) ? 'selected' : ''; ?>>実在する</option>
    <option value="0" <?= (isset($_POST['Holyland_there']) && $_POST['Holyland_there'] == 0) ? 'selected' : ''; ?>>もう無い</option>
  </select>

  <button type="submit" class="btn btn-primary">検索</button>
</form>

    <form name="form1" action="<?= $this->get_tgt_uri(); ?>" method="post">
      <p><a href="HolyLand_detail.php">新規</a></p>
      <p><?= $this->get_page_block(); ?></p>
      <table class="table table-bordered">
        <tr>
          <th class="text-center">メンバーID</th>
          <th class="text-center">メンバー名</th>
          <th class="text-center">操作</th>
        </tr>
        <?= $this->get_Holyland_rows(); ?>
      </table>
      <input type="hidden" name="func" value="">
      <input type="hidden" name="param" value="">
    </form>
  </main>
	</div>
</div>
</body>
</html>
<?php 
}

}

//ページを作成
$page_obj = new cnode();
//本体追加
$page_obj->add_child($cmain_obj = cutil::create('cmain_node'));
//構築時処理
$page_obj->create();
//本体実行（表示前処理）
$cmain_obj->execute();
//ページ全体を表示
$page_obj->display();

?>
