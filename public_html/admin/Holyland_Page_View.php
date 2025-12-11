<?php
/*!
@file Holyland_Page_View.php
@brief 聖地ビュー
@copyright Copyright (c) 2024 Yamanoi Yasushi.
*/

//ライブラリをインクルード
require_once("../common/libs.php");

$err_array = array();
$err_flag = 0;
$page_obj = null;
//プライマリキー
$prefecture_id = 0;
$Holyland_id = 0;

session_start();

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
		//プライマリキー
		global $Holyland_id;
		if(isset($_GET['hid']) 
		//cutilクラスのメンバ関数をスタティック呼出
			&& cutil::is_number($_GET['hid'])
			&& $_GET['hid'] > 0){
			$Holyland_id = $_GET['hid'];
		}
		//$_POST優先
		if(isset($_POST['Holyland_id']) 
		//cutilクラスのメンバ関数をスタティック呼出
			&& cutil::is_number($_POST['Holyland_id'])
			&& $_POST['Holyland_id'] > 0){
			$Holyland_id = $_POST['Holyland_id'];
		}
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief  POST変数のデフォルト値をセット
	@return なし
	*/
	//--------------------------------------------------------------------------------------
	public function post_default(){
		cutil::post_default("Holyland_name",'');
		cutil::post_default("Holyland_prefecture",0);
		cutil::post_default("Holyland_place",'');
		cutil::post_default("Holyland_there",0);
		cutil::post_default("Holyland_Comment",'');
		cutil::post_default("Holyland_Google", '');


		if (!isset($_SESSION['tmp_images'])) {
		    $_SESSION['tmp_images'] = array();
		}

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
	@brief  本体実行（表示前処理）
	@return なし
	*/
	//--------------------------------------------------------------------------------------
	public function execute(){
		global $err_array;
		global $err_flag;
		global $page_obj;
		//プライマリキー
		global $Holyland_id;
		if(is_null($page_obj)){
			echo 'ページが無効です';
			exit();
		}
		if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['func']) && $_POST['func'] === 'conf') {
    $image_fields = ['Holyland_Picture'];

    foreach ($image_fields as $field) {
        if (isset($_FILES[$field]) && $_FILES[$field]['error'] === UPLOAD_ERR_OK) {
            $tmp_name = $_FILES[$field]['tmp_name'];
            $ext = pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION);
            $new_name = uniqid($field.'_') . '.' . $ext;
            $dest_path = 'uploads/tmp/' . $new_name;

            if (!is_dir('uploads/tmp')) {
                mkdir('uploads/tmp', 0777, true);
            }

            move_uploaded_file($tmp_name, $dest_path);
            $_SESSION['tmp_images'][$field] = $dest_path;
        }
    }
}
		if(isset($_POST['func'])){
			switch($_POST['func']){
				case 'set':
					//パラメータのチェック
					$page_obj->paramchk();
					if($err_flag != 0){
						$_POST['func'] = 'edit';
					}
					else{
						$this->regist();
					}
					


				case 'conf':
					//パラメータのチェック
					$page_obj->paramchk();
					if($err_flag != 0){
						$_POST['func'] = 'edit';  // 常に表示専用に固定

					}
				break;
				case 'edit':
					//戻るボタン。
				break;
				default:
					//通常はありえない
					echo '原因不明のエラーです。';
					exit;
				break;
			}
		}
		else{
			if($Holyland_id > 0){
				$prefecture_obj = new cHolyland();
				//$_POSTにデータを読み込む
				$_POST = $prefecture_obj->get_tgt(false,$Holyland_id);
				if(cutil::array_chk($_POST)){
					//データ取得成功
					$_POST['func'] = 'edit';  // 常に表示専用に固定

				}
				else{
					//データの取得に失敗したので
					//新規ページにリダイレクト
					cutil::redirect_exit($_SERVER['PHP_SELF']);
				}
			}
			else{
				//新規の入力フォーム
				$_POST['func'] = 'edit';  // 常に表示専用に固定

			}
		}
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	パラメータのチェック
	@return	エラーの場合はfalseを返す
	*/
	//--------------------------------------------------------------------------------------
	function paramchk(){
		global $err_array;
		global $err_flag;
		
		/// メンバー名の存在と空白チェック
		if(cutil_ex::chkset_err_field($err_array,'Holyland_name','聖地名','isset_nl')){
			$err_flag = 1;
		}

		
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	作品名の追加／更新。保存後自分自身を再読み込みする。
	@return	なし
	*/
	//--------------------------------------------------------------------------------------
	function regist(){
    global $Holyland_id;
    $change_obj = new crecord();
    $dataarr = array();

    $dataarr['Holyland_name'] = (string)$_POST['Holyland_name'];
    $dataarr['Holyland_prefecture'] = (int)$_POST['Holyland_prefecture'];
	$dataarr['Holyland_there'] = (int)$_POST['Holyland_there'];
    $dataarr['Holyland_place'] = (string)$_POST['Holyland_place'];
    $dataarr['Holyland_Comment'] = (string)$_POST['Holyland_Comment'];
	$dataarr['Holyland_Google'] = (string)$_POST['Holyland_Google'];

    $image_fields = ['Holyland_Picture'];

    foreach ($image_fields as $field) {
        if (!empty($_SESSION['tmp_images'][$field]) && file_exists($_SESSION['tmp_images'][$field])) {
            $tmp_path = $_SESSION['tmp_images'][$field]; // 一時保存先のファイルパス
			$final_dir = __DIR__ . "/uploads/final/";

// ディレクトリがなければ作成
				if (!file_exists($final_dir)) {
    				mkdir($final_dir, 0755, true);
				}

// ファイル名を取得
			$filename = basename($tmp_path);

// 移動先パス
			$final_path = $final_dir . $filename;

// ファイルを移動
			rename($tmp_path, $final_path);

// DB登録用に相対パスをセット（例：uploads/final/filename.png）
			$dataarr["{$field}_path"] = 'uploads/final/' . $filename;

// セッションから削除
			unset($_SESSION['tmp_images'][$field]);

		}
    }

    if($Holyland_id > 0){
        $where = 'Holyland_id = :Holyland_id';
        $wherearr[':Holyland_id'] = (int)$Holyland_id;
        $change_obj->update_core(false, 'Holyland', $dataarr, $where, $wherearr, false);
        cutil::redirect_exit($_SERVER['PHP_SELF'] . '?hid=' . $Holyland_id);
    } else {
        $hid = $change_obj->insert_core(false, 'Holyland', $dataarr, false);
        cutil::redirect_exit($_SERVER['PHP_SELF'] . '?hid=' . $hid);
    }
}

	//--------------------------------------------------------------------------------------
	/*!
	@brief	エラー存在文字列の取得
	@return	なし
	*/
	//--------------------------------------------------------------------------------------
	function get_err_flag(){
		global $err_flag;
		switch($err_flag){
			case 1:
			$str =<<<END_BLOCK

<p class="text-danger">入力エラーがあります。各項目のエラーを確認してください。</p>
END_BLOCK;
			return $str;
			break;
			case 2:
			$str =<<<END_BLOCK

<p class="text-danger">更新に失敗しました。サポートを確認下さい。</p>
END_BLOCK;
			return $str;
			break;
		}
		return '';
	}

//--------------------------------------------------------------------------------------
/*!
@brief  メンバー都道府県プルダウンの取得（引数で選択値を受け取る）
@param[in]  $selected_id 選択状態にしたい都道府県ID
@param[in]  $is_conf 確認画面かどうか（trueならselectを無効化）
@return 都道府県プルダウンHTML文字列
*/
//--------------------------------------------------------------------------------------
function get_member_prefecture_select($selected_id = 0, $is_conf = false){
	global $err_array;

	// 都道府県の一覧を取得
	$prefecture_obj = new cprefecture();
	$allcount = $prefecture_obj->get_all_count(false);
	$prefecture_rows = $prefecture_obj->get_all(false, 0, $allcount);

	$tgt = new cselect('Holyland_prefecture_id');
	$tgt->add(0, '選択してください', $selected_id == 0);

	foreach($prefecture_rows as $key => $val){
		$tgt->add($val['prefecture_id'], $val['prefecture_name'], $val['prefecture_id'] == $selected_id);
	}

	$ret_str = $tgt->get($is_conf);

	if(isset($err_array['Holyland_prefecture_id'])){
		$ret_str .= '<br /><span class="text-danger">'
			. cutil::ret2br($err_array['Holyland_prefecture_id']) 
			. '</span>';
	}

	return $ret_str;
}

function get_member_prefecture_name(){
    $prefecture_obj = new cprefecture();
    $row = $prefecture_obj->get_tgt(false, $_POST['Holyland_prefecture']);
    return isset($row['prefecture_name']) ? htmlspecialchars($row['prefecture_name']) : '不明';
}

	//--------------------------------------------------------------------------------------
	/*!
	@brief	作品名コントロールの取得
	@return	作品名コントロール
	*/
	//--------------------------------------------------------------------------------------
	function get_Holyland_name(){
    return '<p>' . htmlspecialchars($_POST['Holyland_name'], ENT_QUOTES, 'UTF-8') . '</p>';
}

	function get_Holyland_place(){
    return '<p>' . nl2br(htmlspecialchars($_POST['Holyland_place'], ENT_QUOTES, 'UTF-8')) . '</p>';
}

function get_Holyland_Comment(){
    return '<p>' . nl2br(htmlspecialchars($_POST['Holyland_Comment'], ENT_QUOTES, 'UTF-8')) . '</p>';
}
function get_Holyland_id_txt(){
		global $Holyland_id;
		if($Holyland_id <= 0){
			return '新規';
		}
		else{
			return $Holyland_id;
		}
	}
	function get_Holyland_genre_id_radio(){
    $genre_names = ['もう無い', '実在する'];
    $id = (int)$_POST['Holyland_there'];
    $name = isset($genre_names[$id]) ? $genre_names[$id] : '不明';
    return '<p>' . $name . '</p>';
	}	


	//--------------------------------------------------------------------------------------
	/*!
	@brief	操作ボタンの取得
	@return	なし
	*/
	//--------------------------------------------------------------------------------------
	function get_switch(){
    return ''; // 表示専用ページなのでボタンなし
}



	//--------------------------------------------------------------------------------------
	/*!
	@brief  表示(継承して使用)
	@return なし
	*/
	//--------------------------------------------------------------------------------------
	public function display(){
		global $prefecture_id;
		global $Holyland_id;
//PHPブロック終了
?>
<!DOCTYPE html>
<html >
<head>
  <meta charset="UTF-8">
  <title>管理画面/聖地ビュー</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
  <link href="https://fonts.googleapis.com/css2?family=Noto+Serif+JP&display=swap" rel="stylesheet">

  <link rel="stylesheet" type="text/css" href="../css/style.css">
  <!-- デザイン用 -->
  <link rel="stylesheet" type="text/css" href="../css/Ishikawa_style.css">
  
<style>
:root {
    --bg-color: <?= htmlspecialchars($_POST['Holy_bg_color'] ?? '#ffffff') ?>;
    --title-color: <?= htmlspecialchars($_POST['Holy_title_color'] ?? '#000000') ?>;
    --text-color: <?= htmlspecialchars($_POST['Holy_text_color'] ?? '#000000') ?>;
}

body {
    background-color: var(--bg-color);
    color: var(--text-color);
    font-family: 'Noto Serif JP', 'Hiragino Mincho ProN', 'MS PMincho', serif !important;
}
body, html {
  margin: 0;
  padding: 0;
}

.contents {
  padding: 0 !important;
  margin: 0 !important;
  max-width: 100% !important;
}
.Creation_Content {
    color: var(--text_color);
}

.Creation_Content .title h2 {
    color: var(--title-color);
}

/* ↓↓↓ この部分を追加 ↓↓↓ */
.Holyland_Content {
    text-align: center;
}
/* ↑↑↑ この部分を追加 ↑↑↑ */

.Holyland_pre {
    font-size: 80px;
}

.Holyland_place {
    font-size: 50px;
}

.title h2 {
    font-size: 120px;
}

</style>

</head>
<body>
    <!-- コンテンツ　-->
<div class="contents">
<?= $this->get_err_flag(); ?>
<div class="Holyland_Content">

	 <div class="mb-3 text-center">
	<?php if (!empty($_POST['Holyland_picture_path'])): ?>
	    <img src="<?php echo htmlspecialchars($_POST['Holyland_picture_path']); ?>"
	         class="img-fluid mb-2 rounded shadow"
	         style="max-height: 500px; object-fit: contain;">
	<?php endif; ?>
	</div>

	<div class="title">
	  <h2><?php echo htmlspecialchars($_POST['Holyland_name']); ?></h2>
	</div>

	<?php
		$there_status = (int)$_POST['Holyland_there'];
		$status_text = $there_status === 1 ? '実在する' : 'もう無い';
		$status_class = $there_status === 1 ? 'badge bg-success' : 'badge bg-secondary';
	?>

	<div class="mb-3">
		<span class="<?= $status_class ?>" style="font-size: 1rem; padding: 0.5em 1em;">
		<?= htmlspecialchars($status_text, ENT_QUOTES, 'UTF-8') ?>
	  </span>
	</div>

	<div class="Header">
			<div class="Holyland_pre">
				<?= $this->get_member_prefecture_name(); ?>
			</div>
			<div class="Holyland_place">
		 		 <?php echo $this->get_Holyland_place(); ?>
			</div>
	</div>


  <div class="Comment">
    <p><?php echo nl2br(htmlspecialchars($_POST['Holyland_Comment'])); ?></p>
  </div>


  <?php if (!empty($_POST['Holyland_Google'])): ?>
	<div class="GoogleMap mb-4">
    	<iframe
	        width="80%"
	        height="450"
	        style="border:0;"
	        loading="lazy"
	        allowfullscreen
	        referrerpolicy="no-referrer-when-downgrade"
	        src="https://www.google.com/maps/embed/v1/place?key=AIzaSyD3E4iW3UWlXoL66tiUPFZGvmpXYt4wsZY&q=<?= urlencode($_POST['Holyland_Google']) ?>">
	    </iframe>
	</div>
	<?php endif; ?>


  <?php
$link = $_POST['official_link'] ?? '';
if (filter_var($link, FILTER_VALIDATE_URL)):
?>
  <div class="official-link mb-3">
    <a href="<?= htmlspecialchars($link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
      公式サイトへ
    </a>
  </div>
<?php endif; ?>

</div>
<!-- /コンテンツ　-->
<script>
function set_func_form(func_value, param_value){
    var form = document.forms['form1'];
    form.func.value = func_value;
    form.param.value = param_value;
    form.submit();
}
</script>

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
//ヘッダ追加
$page_obj->add_child(cutil::create('Viewheader'));
//本体追加
$page_obj->add_child($main_obj = cutil::create('cmain_node'));
//フッタ追加
$page_obj->add_child(cutil::create('ViewfooterSeiti'));
//構築時処理
$page_obj->create();
//本体実行（表示前処理）
$main_obj->execute();
//ページ全体を表示
$page_obj->display();

?>
