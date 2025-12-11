<?php
/*!
@file HolyLand_sort.php
@brief 聖地一覧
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
	public function get_Holyland_rows() {
    global $Holyland_rows;
    global $page;

    $urlparam = '&page=' . $page;

    // 初期化を忘れずに！
    $retstr = '';

    $retstr .= '<div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-3">';

    if (count($Holyland_rows) > 0) {
        foreach ($Holyland_rows as $value) {
            $hid = htmlspecialchars($value['Holyland_id']);
            $name = htmlspecialchars($value['Holyland_name']);
            $img_path = !empty($value['Holyland_picture_path']) ? '/~j2025d/admin/' . htmlspecialchars($value['Holyland_picture_path']) : null;
            $link = "Holyland_Page.php?hid={$hid}{$urlparam}";

            $retstr .= <<<HTML
<div class="col">
  <a href="{$link}" class="text-decoration-none text-dark">
    <div class="card shadow-sm rounded-4 border-0 h-100 hover-scale d-flex flex-column"style="background: linear-gradient(135deg, rgb(222, 255, 222), rgb(176, 255, 196)); transition: transform 0.3s ease;">
HTML;
            if ($img_path) {
                $retstr .= <<<HTML
      <img src="{$img_path}" class="card-img-top rounded-top" style="object-fit: cover; height: 200px;">
HTML;
            }
            $retstr .= <<<HTML
      <div class="card-body text-center mt-auto">
       <h5 class="card-title text-primary fw-bold" style="display: flex; align-items: center; justify-content: center; gap: 6px;">
  <span>{$name}</span>
  <span style="font-size:16px; color:#F6DA26; -webkit-text-stroke: 1px black; text-stroke: 1px black;">
    ★ {$this->get_like_count($value['Holyland_id'])}
  </span>
</h5>

      </div>
    </div>
  </a>
</div>
HTML;
        }
    } else {
        $retstr .= '<p>聖地が見つかりませんでした。</p>';
    }

    $retstr .= '</div>';
    return $retstr;
}


public function get_like_count($Holyland_id){
    	global $DB_PDO;

    	$sql = "SELECT COUNT(*) FROM Rank_match_Holyland WHERE Holyland_id = :hid";
    	$stmt = $DB_PDO->prepare($sql);
    	$stmt->execute([':hid' => $Holyland_id]);

	    return (int)$stmt->fetchColumn();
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
  background: linear-gradient(135deg, #84fab0, #8fd3f4);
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
<div class="manegement_main">
	<h5 class="section-title">聖地一覧</h5>

  <main class="p-4 flex-fill">
	<form method="post" action="<?= $this->get_tgt_uri(); ?>" class="mb-3">

  <!-- 検索バー（常時表示） -->
  <div class="d-flex gap-2 flex-wrap align-items-center mb-2">
    <input type="text" name="search" class="form-control me-auto" placeholder="名前で検索"
      value="<?= htmlspecialchars($_POST['search'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

    <!-- 詳細検索開閉ボタン -->
    <button type="button" id="toggle-details" class="btn btn-outline-secondary btn-sm">
      ▽ 詳細検索
    </button>

    <button type="submit" class="btn btn-primary">
      検索
    </button>
    <div class="pagination-container">
  <?= $this->get_page_block(); ?>
</div>

  </div>

  <!-- 詳細検索折りたたみ部分 -->
  <div id="detail-search" class="collapse-box" style="overflow: hidden; max-height: 0; transition: max-height 0.5s ease;">
    
    <!-- 都道府県プルダウン -->
    <select name="Holyland_prefecture" class="form-select me-2 mb-2" style="width: 150px;">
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
    <select name="Holyland_Creation_id" class="form-select me-2 mb-2" style="width: 150px;">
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

    <!-- 実在状況プルダウン -->
    <select name="Holyland_there" class="form-select me-2 mb-2" style="width: 120px;">
      <option value="-1" <?= (!isset($_POST['Holyland_there']) || $_POST['Holyland_there'] == -1) ? 'selected' : ''; ?>>実在状況</option>
      <option value="1" <?= (isset($_POST['Holyland_there']) && $_POST['Holyland_there'] == 1) ? 'selected' : ''; ?>>実在する</option>
      <option value="0" <?= (isset($_POST['Holyland_there']) && $_POST['Holyland_there'] == 0) ? 'selected' : ''; ?>>もう無い</option>
    </select>
  </div>
</form>

<div class="pagination-container" style="margin-top:20px;">



<script>
  document.getElementById('toggle-details').addEventListener('click', function() {
    const detailBox = document.getElementById('detail-search');
    const isOpen = detailBox.style.maxHeight && detailBox.style.maxHeight !== '0px';

    if (isOpen) {
      // 閉じる
      detailBox.style.maxHeight = '0';
      this.textContent = '▽ 詳細検索';
    } else {
      // 開く
      detailBox.style.maxHeight = detailBox.scrollHeight + 'px';
      this.textContent = '▲ 詳細検索を閉じる';
    }
  });

  // ページ読み込み時に詳細検索を開いている場合に maxHeight を設定
  window.addEventListener('load', () => {
    const detailBox = document.getElementById('detail-search');
    if (detailBox.querySelector('select:checked') || detailBox.querySelector('input:checked')) {
      detailBox.style.maxHeight = detailBox.scrollHeight + 'px';
      document.getElementById('toggle-details').textContent = '▲ 詳細検索を閉じる';
    }
  });
</script>




    <!-- ここに ↓ 置き換え -->
<form name="form1" action="<?= $this->get_tgt_uri(); ?>" method="post">
  <?= $this->get_Holyland_rows(); ?>
  <input type="hidden" name="func" value="">
  <input type="hidden" name="param" value="">
</form>

  </main>
	</div>

</body>
</html>
<?php 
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
