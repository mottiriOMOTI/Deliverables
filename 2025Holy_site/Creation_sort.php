<?php
/*!
@file Creation_sort.php
@brief 作品一覧
@copyright Copyright (c) 2024 Yamanoi Yasushi.
*/

//ライブラリをインクルード
require_once("common/libs.php");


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
	function readdata() {
    global $limit, $Creation_rows, $page;
    $obj = new cCreation();
    $from = ($page - 1) * $limit;

    $search = $_POST['search'] ?? '';

	$tug_id_arr = isset($_POST['tug_id']) && is_array($_POST['tug_id']) ? array_map('intval', $_POST['tug_id']) : [];

	$Creation_Year = isset($_POST['Creation_Year']) ? (int)$_POST['Creation_Year'] : -1;
	$Creation_genre_id = isset($_POST['Creation_genre_id']) ? (int)$_POST['Creation_genre_id'] : -1;

	$Creation_rows = $obj->get_all(false, $from, $limit, $search, $tug_id_arr, $Creation_Year, $Creation_genre_id);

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
<a href="Creation_Page.php?cid={$value['Creation_id']}{$urlparam}">{$value['Creation_name']}</a>
<td width="15%" class="text-center">
	<a href="Creation_Page_View.php?cid={$value['Creation_id']}{$urlparam}" class="btn-blue">ページビュー</a>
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
	$obj = new cCreation();
	$allcount = $obj->get_all_count(false, $search);
	$ctl = new cpager($_SERVER['PHP_SELF'], $allcount, $limit);
	return $ctl->get('page', $page);
	}

	public function get_like_count($Creation_id){
    	global $DB_PDO;

    	$sql = "SELECT COUNT(*) FROM Rank_match WHERE Creation_id = :cid";
    	$stmt = $DB_PDO->prepare($sql);
    	$stmt->execute([':cid' => $Creation_id]);

	    return (int)$stmt->fetchColumn();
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
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
  <link rel="stylesheet" type="text/css" href="css/style.css">
<style>
.card:hover {
  transform: scale(1.03);
  box-shadow: 0 10px 25px rgba(255, 183, 77, 0.4);
}
.card-img-top {
  border-top-left-radius: 1.5rem;
  border-top-right-radius: 1.5rem;
}
.hover-scale {
  transition: transform 0.3s, box-shadow 0.3s;
}
a.text-decoration-none:hover .card-title {
  text-decoration: underline;
}

.pagination-container > a {
  display: inline-block;
  padding: 10px 16px;
  margin: 4px;
  border-radius: 12px;
  background: linear-gradient(135deg, #fff16eff, #fab62eff);
  color: #fff !important;
  text-decoration: none;
  font-weight: bold;
  box-shadow: 0 4px 8px rgba(0,0,0,0.15);
  transition: transform 0.2s, box-shadow 0.2s;
}

.pagination-container > a:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 12px rgba(0,0,0,0.25);
}

.pagination-container > strong {
  display: inline-block;
  padding: 10px 16px;
  margin: 4px;
  border-radius: 12px;
  background: linear-gradient(135deg, #ff9a9e, #fad0c4);
  color: #fff;
  font-weight: bold;
  box-shadow: 0 4px 12px rgba(0,0,0,0.3);
}
</style>



</head>
<body>
<!-- 右側：メイン内容 -->
  <div class="manegement_main">
    <h5 class="section-title">作品一覧</h5>
<main class="p-4 flex-fill">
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

<div class="pagination-container" style="margin-top:20px;">
<div class="pagination-container">
  <?= $this->get_page_block(); ?>
</div>

</div>

</form>


    <!-- コンテンツ -->
<div class="contents">
  <h5><strong>作品一覧</strong></h5>

  <form name="form1" action="<?= $this->get_tgt_uri(); ?>" method="post" >

    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-3">
      <?php
        global $Creation_rows;
        if(count($Creation_rows) > 0){
          foreach($Creation_rows as $value):
            $id = htmlspecialchars($value['Creation_id']);
            $name = htmlspecialchars($value['Creation_name']);
            $img_path = !empty($value['Creation_MainPicture_path']) ? '/~j2025d/admin/' . htmlspecialchars($value['Creation_MainPicture_path']) : null;
            $urlparam = '&page=' . $GLOBALS['page'];
            $link = "Creation_Page.php?cid={$id}{$urlparam}";
      ?>

        <div class="col">
  <a href="<?= $link ?>" class="text-decoration-none text-dark">
    <div class="card shadow-sm rounded-4 border-0 h-100 hover-scale" style="background: linear-gradient(135deg,rgb(255, 242, 213),rgb(253, 222, 162));">
      <?php if ($img_path): ?>
        <img src="<?= $img_path ?>" class="card-img-top rounded-top" style="object-fit: cover; height: 200px;">
      <?php endif; ?>
      <div class="card-body text-center">
        <h5 class="card-title text-primary fw-bold">
            <?= htmlspecialchars($value['Creation_name']) ?>
            <span style="font-size:16px; color:#ff5555; margin-left:8px;">
                ♥ <?= $this->get_like_count($value['Creation_id']) ?>
            </span>
        </h5>
      </div>
    </div>
  </a>
</div>


      <?php
          endforeach;
        } else {
          echo '<p>作品が見つかりません。</p>';
        }
      ?>
    </div>

    <input type="hidden" name="func" value="" >
    <input type="hidden" name="param" value="" >
  </form>

  </main>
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
</script>

  </div>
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

// ページを作成
$page_obj = new cnode();
// ヘッダ追加
$page_obj->add_child(cutil::create('cheader'));
// 本体追加
$page_obj->add_child($cmain_obj = cutil::create('cmain_node'));
// フッタ追加
$page_obj->add_child(cutil::create('cfooter'));
// 構築時処理
$page_obj->create();
//本体実行（表示前処理）
$cmain_obj->execute();
// ページ全体を表示
$page_obj->display();
?>
