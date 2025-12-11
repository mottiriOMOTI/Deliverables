<?php
/*!
@file Creation_Page_View.php
@brief 作品ビュー
@copyright Copyright (c) 2024 Yamanoi Yasushi.
*/

//ライブラリをインクルード
require_once("../common/libs.php");

$err_array = array();
$err_flag = 0;
$page_obj = null;
//プライマリキー
$prefecture_id = 0;
$Creation_id = 0;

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
		global $Creation_id;
		if(isset($_GET['cid']) 
		//cutilクラスのメンバ関数をスタティック呼出
			&& cutil::is_number($_GET['cid'])
			&& $_GET['cid'] > 0){
			$Creation_id = $_GET['cid'];
		}
		//$_POST優先
		if(isset($_POST['Creation_id']) 
		//cutilクラスのメンバ関数をスタティック呼出
			&& cutil::is_number($_POST['Creation_id'])
			&& $_POST['Creation_id'] > 0){
			$Creation_id = $_POST['Creation_id'];
		}
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief  POST変数のデフォルト値をセット
	@return なし
	*/
	//--------------------------------------------------------------------------------------
	public function post_default(){
		cutil::post_default("prefecture_name",'');
		
		cutil::post_default("Creation_name",''); //作品名
		
		cutil::post_default("Creation_genre_id",0); //ジャンルid
		cutil::post_default("Creation_Header", '');//見出し
		cutil::post_default("Creation_comment", '');//説明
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
		global $Creation_id;
		if(is_null(value: $page_obj)){
			echo 'ページが無効です';
			exit();
		}
		if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['func']) && $_POST['func'] === 'conf') {
    $image_fields = ['Creation_MainPicture', 'Creation_Sub1Picture', 'Creation_Sub2Picture', 'Creation_Sub3Picture'];

    foreach ($image_fields as $field) {
        if (isset($_FILES[$field]) && $_FILES[$field]['error'] === UPLOAD_ERR_OK) {
            $tmp_name = $_FILES[$field]['tmp_name'];
            $ext = pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION);
            $new_name = uniqid($field.'_') . '.' . $ext;
            $dest_path = '../uploads/tmp/' . $new_name;

            if (!is_dir('../uploads/tmp')) {
                mkdir('../uploads/tmp', 0777, true);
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
			if($Creation_id > 0){
				$prefecture_obj = new cCreation();
				//$_POSTにデータを読み込む
				$_POST = $prefecture_obj->get_tgt(false,$Creation_id);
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
		if(cutil_ex::chkset_err_field($err_array,'Creation_name','作品名','isset_nl')){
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
    global $Creation_id;
    $change_obj = new crecord();
    $dataarr = array();

    $dataarr['Creation_name'] = (string)$_POST['Creation_name'];
    $dataarr['Creation_genre_id'] = (int)$_POST['Creation_genre_id'];
    $dataarr['Creation_Header'] = (string)$_POST['Creation_Header'];
    $dataarr['Creation_comment'] = (string)$_POST['Creation_comment'];

    $image_fields = ['Creation_MainPicture', 'Creation_Sub1Picture', 'Creation_Sub2Picture', 'Creation_Sub3Picture'];

    foreach ($image_fields as $field) {
        if (!empty($_SESSION['tmp_images'][$field]) && file_exists($_SESSION['tmp_images'][$field])) {
            $tmp_path = $_SESSION['tmp_images'][$field]; // 一時保存先のファイルパス
			$final_dir = __DIR__ . "..//uploads/final/";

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
			$dataarr["{$field}_path"] = '../uploads/final/' . $filename;

// セッションから削除
			unset($_SESSION['tmp_images'][$field]);

		}
    }

    if($Creation_id > 0){
        $where = 'Creation_id = :Creation_id';
        $wherearr[':Creation_id'] = (int)$Creation_id;
        $change_obj->update_core(false, 'Creation', $dataarr, $where, $wherearr, false);
        cutil::redirect_exit($_SERVER['PHP_SELF'] . '?cid=' . $Creation_id);
    } else {
        $cid = $change_obj->insert_core(false, 'Creation', $dataarr, false);
        cutil::redirect_exit($_SERVER['PHP_SELF'] . '?cid=' . $cid);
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
	@brief	作品名コントロールの取得
	@return	作品名コントロール
	*/
	//--------------------------------------------------------------------------------------
	function get_Creation_name(){
    return '<p>' . htmlspecialchars($_POST['Creation_name'], ENT_QUOTES, 'UTF-8') . '</p>';
}


	function get_Creation_Header(){
    return '<p>' . nl2br(htmlspecialchars($_POST['Creation_Header'], ENT_QUOTES, 'UTF-8')) . '</p>';
}

function get_Creation_comment(){
    return '<p>' . nl2br(htmlspecialchars($_POST['Creation_comment'], ENT_QUOTES, 'UTF-8')) . '</p>';
}
function get_Creation_id_txt(){
		global $Creation_id;
		if($Creation_id <= 0){
			return '新規';
		}
		else{
			return $Creation_id;
		}
	}
	function get_Creation_genre_id_radio(){
    $genre_names = ['アニメ', '映画', 'ドラマ'];
    $id = (int)$_POST['Creation_genre_id'];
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
		global $Creation_id;
//PHPブロック終了
?>
<!DOCTYPE html>
<html >
<head>
  <meta charset="UTF-8">
  <title>管理画面</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
  <link href="https://fonts.googleapis.com/css2?family=Noto+Serif+JP&display=swap" rel="stylesheet">

  <link rel="stylesheet" type="text/css" href="../css/style.css">
  <!-- デザイン用 -->
  <link rel="stylesheet" type="text/css" href="../css/Ishikawa_style.css">
  
  <style>
:root {
    --bg-color: <?= htmlspecialchars($_POST['bg_color'] ?? '#ffffff') ?>;
    --title-color: <?= htmlspecialchars($_POST['title_color'] ?? '#000000') ?>;
    --text-color: <?= htmlspecialchars($_POST['text_color'] ?? '#000000') ?>;
}

body {
    background-color: var(--bg-color);
    color: var(--text-color);
	font-family: 'Noto Serif JP', 'Hiragino Mincho ProN', 'MS PMincho', serif !important;
}

.Creation_Content{
	color: var(--text_color);
}

.Creation_Content .title h2 {
    color: var(--title-color);
}

</style>


</head>
<body>
    <!-- コンテンツ　-->
<div class="contents">
<?= $this->get_err_flag(); ?>
<div class="Creation_Content">

 <div class="mb-3 text-center">
<?php if (!empty($_POST['Creation_MainPicture_path'])): ?>
    <img src="<?php echo htmlspecialchars($_POST['Creation_MainPicture_path']); ?>"
         class="img-fluid mb-2 rounded shadow"
         style="max-height: 500px; object-fit: contain;">
<?php endif; ?>
</div>

<div class="sub-images-container">
  <?php
    $sub_fields = ['Creation_Sub1Picture_path', 'Creation_Sub2Picture_path', 'Creation_Sub3Picture_path'];
    foreach ($sub_fields as $field) {
        if (!empty($_POST[$field])) {
            $img_path = htmlspecialchars($_POST[$field]);
            echo '<div class="sub-image-wrapper" style="background-image: url(\'' . $img_path . '\');"></div>';
        }
        // 空なら何も出力しない
    }
  ?>
</div>

<div class="title">
  <h2><?php echo htmlspecialchars($_POST['Creation_name']); ?></h2>
</div>

  <div class="Header">
    <p><?php echo nl2br(htmlspecialchars($_POST['Creation_Header'])); ?></p>
  </div>

  <div class="Comment">
    <p><?php echo nl2br(htmlspecialchars($_POST['Creation_comment'])); ?></p>
  </div>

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
$page_obj->add_child(cutil::create('Viewfooter'));
//構築時処理
$page_obj->create();
//本体実行（表示前処理）
$main_obj->execute();
//ページ全体を表示
$page_obj->display();

?>
