<?php
/*!
@file Creation_list.php
@brief 作品一覧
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
$Creation_rows = array();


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
	function readdata(){
		global $limit;
		global $Creation_rows;
		global $page;
		$obj = new cCreation();
		$from = ($page - 1) * $limit;
		$search = $_POST['search'] ?? '';
		$tug_ids = $_POST['Tug_id'] ?? [];
		$Creation_Year = isset($_POST['Creation_Year']) ? (int)$_POST['Creation_Year'] : -1;
		$Creation_genre_id = isset($_POST['Creation_genre_id']) ? (int)$_POST['Creation_genre_id'] : -1;

		$Creation_rows = $obj->get_all(
			false,
			$from,
			$limit,
			$search,
			$tug_ids,
			$Creation_Year,
			$Creation_genre_id
);

	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	削除
	@return	なし
	*/
	//--------------------------------------------------------------------------------------
	function deljob(){
		if(isset($_POST['param']) && $_POST['param'] > 0){
			$where = 'Creation_id = :Creation_id';
			$wherearr[':Creation_id'] = (int)$_POST['param'];
			$change_obj = new crecord();
			$change_obj->delete_core(false,'Creation',$where,$wherearr,false);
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
	@brief	作品のリストを得る
	@return	作品の文字列
	*/
	//--------------------------------------------------------------------------------------
	public function get_Creation_rows(){
		global $Creation_rows;
		global $page;
		$retstr = '';
		$urlparam = '&page=' . $page;
		$rowscount = 1;
		if(count($Creation_rows) > 0){
			foreach($Creation_rows as $key => $value){
				$javamsg =  '【' . $value['Creation_name'] . '】';
				$str =<<<END_BLOCK
<tr>
<td width="15%" class="text-center">
{$value['Creation_id']}
</td>
<td width="40%" class="text-center">
<a href="Creation_detail.php?cid={$value['Creation_id']}{$urlparam}">{$value['Creation_name']}</a>
</td>
<td width="30%" class="text-center">
{$value['Creation_genre_id']}
</td>
<td width="15%" class="text-center">
	<a href="Creation_Page_View.php?cid={$value['Creation_id']}{$urlparam}" class="btn-blue">ページビュー</a>
  <input type="button" value="削除確認" onClick="del_func_form({$value['Creation_id']},'{$javamsg}');" />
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
	global $limit;
	global $page;

	$obj = new cCreation();
	$search = $_POST['search'] ?? '';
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
//PHPブロック終了
?>

<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <title>管理画面</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
  <link rel="stylesheet" type="text/css" href="../css/style.css">
</head>
<body>
<div class="layout">

  <!-- 左メニュー -->
  <aside class="manegement_left border-end">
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
    <h5 class="section-title">アプリ名 管理画面</h5>
<form method="post" action="<?= $this->get_tgt_uri(); ?>" class="mb-3 d-flex flex-wrap gap-2 align-items-center">

  <!-- ここに検索フォーム全体を入れる -->
  <!-- 検索バー -->
<input type="text" name="search" class="form-control me-2" placeholder="名前で検索"
    value="<?= htmlspecialchars($_POST['search'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

<!-- ▽ 詳細ソートトグル -->
<button type="button" class="btn btn-outline-secondary btn-sm" id="toggle-details">
  ▽ 詳細ソート
</button>

<!-- 詳細ソート部分：最初は非表示 -->
<div id="detail-sort" style="display: none; margin-top: 10px;">
  <!-- タグID チェックボックス -->
  <div class="mb-2">
    <label>タグ：</label><br>
    <?php
    $tug_obj = new cTugs(); // タグ用クラス
    $tugs = $tug_obj->get_all(false, 0, 100);
    $selected_tags = $_POST['Tug_id'] ?? [];
    foreach ($tugs as $tug):
      if (!isset($tug['Tug_id'], $tug['Tug_name'])) continue;
      $tid = htmlspecialchars($tug['Tug_id']);
      $tname = htmlspecialchars($tug['Tug_name']);
      $checked = in_array($tid, $selected_tags) ? 'checked' : '';
    ?>
      <label class="me-2">
        <input type="checkbox" name="Tug_id[]" value="<?= $tid ?>" <?= $checked ?>>
        <?= $tname ?>
      </label>
    <?php endforeach; ?>
  </div>

  <!-- 年代 ラジオ -->
  <div class="mb-2">
    <label>年代：</label><br>
    <?php
      $years = [-1 => 'すべて', 0 => '1999~', 1 => '2005~2000', 2 => '2010~2006', 3 => '2015~2011', 4 => '2020~2016', 5 => '2025~2021'];
      foreach ($years as $val => $label):
    ?>
      <label class="me-2">
        <input type="radio" name="Creation_Year" value="<?= $val ?>"
          <?= (isset($_POST['Creation_Year']) && $_POST['Creation_Year'] == $val) ? 'checked' : '' ?>>
        <?= $label ?>
      </label>
    <?php endforeach; ?>
  </div>

  <!-- ジャンル ラジオ -->
  <div class="mb-2">
    <label>ジャンル：</label><br>
    <?php
      $genres = [-1 => 'すべて', 0 => 'アニメ', 1 => '映画', 2 => 'ドラマ'];
      foreach ($genres as $val => $label):
    ?>
      <label class="me-2">
        <input type="radio" name="Creation_genre_id" value="<?= $val ?>"
          <?= (isset($_POST['Creation_genre_id']) && $_POST['Creation_genre_id'] == $val) ? 'checked' : '' ?>>
        <?= $label ?>
      </label>
    <?php endforeach; ?>
  </div>
</div>

<!-- 検索ボタン -->
<button type="submit" class="btn btn-primary">検索</button>

</form>

    <!-- コンテンツ　-->
<div class="contents">
<h5><strong>作品一覧</strong></h5>
<form name="form1" action="<?= $this->get_tgt_uri(); ?>" method="post" >
<p><a href="Creation_detail.php">新規</a></p>
<p><?= $this->get_page_block(); ?></p>
<table class="table table-bordered">
<tr>
<th class="text-center">作品ID</th>
<th class="text-center">作品名</th>
<th class="text-center">ジャンルID</th>
<th class="text-center">操作</th>
</tr>
<?= $this->get_Creation_rows(); ?>
</table>
<input type="hidden" name="func" value="" >
<input type="hidden" name="param" value="" >
</form>
</div>
<!-- /コンテンツ　-->


  </div>
</div>

<script>
document.getElementById('toggle-details').addEventListener('click', function () {
  const detailBox = document.getElementById('detail-sort');
  if (detailBox.style.display === 'none') {
    detailBox.style.display = 'block';
    this.textContent = '▲ 詳細ソートを閉じる';
  } else {
    detailBox.style.display = 'none';
    this.textContent = '▽ 詳細ソート';
  }
});

function del_func_form(id, name) {
  if (confirm(name + "を削除してよろしいですか？")) {
    // フォームのhidden要素に値をセット
    const form = document.forms['form1'];
    form.func.value = 'del';
    form.param.value = id;
    form.submit();
  }
}
</script>

<script src="js/scripts.js"></script>
</body>
</html>


<?php 
//PHPブロック再開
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
//本体追加
$page_obj->add_child($main_obj = cutil::create('cmain_node'));
//構築時処理
$page_obj->create();
//本体実行（表示前処理）
$main_obj->execute();
//ページ全体を表示
$page_obj->display();

?>
