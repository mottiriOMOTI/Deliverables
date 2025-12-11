
<?php
/*!
@file Creation_detail.php
@brief 作品詳細
@copyright Copyright (c) 2024 Yamanoi Yasushi.
*/

//ライブラリをインクルード
require_once("../common/libs.php");

//以下はセッション管理用のインクルード
require_once("../common/auth_adm.php");

$err_array = array();
$err_flag = 0;
$page_obj = null;
//プライマリキー
$prefecture_id = 0;
$Creation_id = 0;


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
						$_POST['func'] = 'edit';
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
				$Creation_obj = new cCreation();
				//$_POSTにデータを読み込む
				$_POST = $Creation_obj->get_tgt(false,$Creation_id);
				if(cutil::array_chk($_POST)){
					//データ取得成功
					$_POST['func'] = 'edit';
				}
				else{
					//データの取得に失敗したので
					//新規ページにリダイレクト
					cutil::redirect_exit($_SERVER['PHP_SELF']);
				}
			}
			else{
				//新規の入力フォーム
				$_POST['func'] = 'new';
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

    foreach ($image_fields as $field) {
        if (!empty($_SESSION['tmp_images'][$field]) && file_exists($_SESSION['tmp_images'][$field])) {
            $tmp_path = $_SESSION['tmp_images'][$field]; // 一時保存先のファイルパス
			$final_dir = __DIR__ . "uploads/final/";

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

    if($Creation_id > 0){
        $where = 'Creation_id = :Creation_id';
        $wherearr[':Creation_id'] = (int)$Creation_id;
        $change_obj->update_core(false, 'Creation', $dataarr, $where, $wherearr, false);
        $this->regist_Tugs($Creation_id);
        cutil::redirect_exit($_SERVER['PHP_SELF'] . '?cid=' . $Creation_id);
    } else {
        $cid = $change_obj->insert_core(false, 'Creation', $dataarr, false);
        $this->regist_Tugs($cid);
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
	@brief	操作ボタンの取得
	@return	なし
	*/
	//--------------------------------------------------------------------------------------
	function get_switch(){
		global $Creation_id;
		$ret_str = '';
		if($_POST['func'] == 'conf'){
			$button = '更新';
			if($Creation_id <= 0){
				$button = '追加';
			}
			$ret_str =<<<END_BLOCK

<input type="button"  value="戻る" onClick="set_func_form('edit','')"/>&nbsp;
<input type="button"  value="{$button}" onClick="set_func_form('set','')"/>
END_BLOCK;
		}
		else{
			$ret_str =<<<END_BLOCK

<input type="button"  value="確認" onClick="set_func_form('conf','')"/>
END_BLOCK;
		}
		return $ret_str;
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
<html>
<head>
  <meta charset="UTF-8">
  <title>管理画面</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
  <link rel="stylesheet" type="text/css" href="../css/style.css">

  <style>
    .tug-list {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.tug-list span {
  padding: 5px 10px;
  background: #edf5ff;
  border-radius: 5px;
}

    </style>
  
</head>
<body>
<div class="layout">


  <!-- 右側：メイン内容 -->
  <div class="manegement_main">
    <h5 class="section-title">アプリ名 管理画面</h5>

    <!-- コンテンツ　-->
<div class="contents">
<?= $this->get_err_flag(); ?>
<h5><strong>作品詳細</strong></h5>
<form name="form1" action="<?= $_SERVER['PHP_SELF']; ?>" method="post" enctype="multipart/form-data">
<?php if ($Creation_id > 0): ?>
  <input type="hidden" name="Creation_id" value="<?= htmlspecialchars($Creation_id); ?>" />
<?php endif; ?>

<a href="Creation_list.php">一覧に戻る</a>
<table class="table table-bordered">

<tr>
<th class="text-center">メイン画像</th>
<td>
    <?php
    // 現在の表示画像パスを取得（確認 or 編集画面で切り替え）
    $display_img = '';
    if ($_POST['func'] === 'conf') {
        // 確認画面では、アップロード済み一時ファイルを優先
        if (!empty($_SESSION['tmp_images']['Creation_MainPicture']) && file_exists($_SESSION['tmp_images']['Creation_MainPicture'])) {
            $display_img = $_SESSION['tmp_images']['Creation_MainPicture'];
        } elseif (!empty($_POST['Creation_MainPicture_path']) && file_exists(__DIR__ . '/' . $_POST['Creation_MainPicture_path'])) {
            $display_img = $_POST['Creation_MainPicture_path'];
        }
    } else {
        // 編集画面では、既存の画像を表示
        if (!empty($_POST['Creation_MainPicture_path']) && file_exists(__DIR__ . '/' . $_POST['Creation_MainPicture_path'])) {
            $display_img = $_POST['Creation_MainPicture_path'];
        }
    }

    // 表示処理
    if ($display_img !== '') {
        // 一時ファイルパスならそのまま、DB登録済みの相対パスならURLに変換
        $img_url = (strpos($display_img, 'uploads/tmp/') !== false) ? $display_img : htmlspecialchars($display_img);
        echo '<img src="' . $img_url . '" alt="メイン画像" width="200">';
        echo '<input type="hidden" name="Creation_MainPicture_path" value="' . htmlspecialchars($display_img) . '">';
    }
    ?>
    <br>
    <?php if ($_POST['func'] !== 'conf'): ?>
        <input type="file" name="Creation_MainPicture">
    <?php endif; ?>
</td>
</tr>


<tr>
<th class="text-center">サブ画像１</th>
<td>
    <?php
    // 現在の表示画像パスを取得（確認 or 編集画面で切り替え）
    $display_img = '';
    if ($_POST['func'] === 'conf') {
        // 確認画面では、アップロード済み一時ファイルを優先
        if (!empty($_SESSION['tmp_images']['Creation_Sub1Picture']) && file_exists($_SESSION['tmp_images']['Creation_Sub1Picture'])) {
            $display_img = $_SESSION['tmp_images']['Creation_Sub1Picture'];
        } elseif (!empty($_POST['Creation_Sub1Picture_path']) && file_exists(__DIR__ . '/' . $_POST['Creation_Sub1Picture_path'])) {
            $display_img = $_POST['Creation_Sub1Picture_path'];
        }
    } else {
        // 編集画面では、既存の画像を表示
        if (!empty($_POST['Creation_Sub1Picture_path']) && file_exists(__DIR__ . '/' . $_POST['Creation_Sub1Picture_path'])) {
            $display_img = $_POST['Creation_Sub1Picture_path'];
        }
    }

    // 表示処理
    if ($display_img !== '') {
        // 一時ファイルパスならそのまま、DB登録済みの相対パスならURLに変換
        $img_url = (strpos($display_img, 'uploads/tmp/') !== false) ? $display_img : htmlspecialchars($display_img);
        echo '<img src="' . $img_url . '" alt="サブ画像１" width="200">';
        echo '<input type="hidden" name="Creation_Sub1Picture_path" value="' . htmlspecialchars($display_img) . '">';
    }
    ?>
    <br>
    <?php if ($_POST['func'] !== 'conf'): ?>
        <input type="file" name="Creation_Sub1Picture">
    <?php endif; ?>
</td>
</tr>

<tr>
<th class="text-center">サブ画像２</th>
<td>
    <?php
    // 現在の表示画像パスを取得（確認 or 編集画面で切り替え）
    $display_img = '';
    if ($_POST['func'] === 'conf') {
        // 確認画面では、アップロード済み一時ファイルを優先
        if (!empty($_SESSION['tmp_images']['Creation_Sub2Picture']) && file_exists($_SESSION['tmp_images']['Creation_Sub2Picture'])) {
            $display_img = $_SESSION['tmp_images']['Creation_Sub2Picture'];
        } elseif (!empty($_POST['Creation_Sub2Picture_path']) && file_exists(__DIR__ . '/' . $_POST['Creation_Sub2Picture_path'])) {
            $display_img = $_POST['Creation_Sub2Picture_path'];
        }
    } else {
        // 編集画面では、既存の画像を表示
        if (!empty($_POST['Creation_Sub2Picture_path']) && file_exists(__DIR__ . '/' . $_POST['Creation_Sub2Picture_path'])) {
            $display_img = $_POST['Creation_Sub2Picture_path'];
        }
    }

    // 表示処理
    if ($display_img !== '') {
        // 一時ファイルパスならそのまま、DB登録済みの相対パスならURLに変換
        $img_url = (strpos($display_img, '../uploads/tmp/') !== false) ? $display_img : htmlspecialchars($display_img);
        echo '<img src="' . $img_url . '" alt="サブ画像２" width="200">';
        echo '<input type="hidden" name="Creation_Sub2Picture_path" value="' . htmlspecialchars($display_img) . '">';
    }
    ?>
    <br>
    <?php if ($_POST['func'] !== 'conf'): ?>
        <input type="file" name="Creation_Sub2Picture">
    <?php endif; ?>
</td>
</tr>

<tr>
<th class="text-center">サブ画像３</th>
<td>
    <?php
    // 現在の表示画像パスを取得（確認 or 編集画面で切り替え）
    $display_img = '';
    if ($_POST['func'] === 'conf') {
        // 確認画面では、アップロード済み一時ファイルを優先
        if (!empty($_SESSION['tmp_images']['Creation_Sub3Picture']) && file_exists($_SESSION['tmp_images']['Creation_Sub3Picture'])) {
            $display_img = $_SESSION['tmp_images']['Creation_Sub3Picture'];
        } elseif (!empty($_POST['Creation_Sub3Picture_path']) && file_exists(__DIR__ . '/' . $_POST['Creation_Sub3Picture_path'])) {
            $display_img = $_POST['Creation_Sub3Picture_path'];
        }
    } else {
        // 編集画面では、既存の画像を表示
        if (!empty($_POST['Creation_Sub3Picture_path']) && file_exists(__DIR__ . '/' . $_POST['Creation_Sub3Picture_path'])) {
            $display_img = $_POST['Creation_Sub3Picture_path'];
        }
    }

    // 表示処理
    if ($display_img !== '') {
        // 一時ファイルパスならそのまま、DB登録済みの相対パスならURLに変換
        $img_url = (strpos($display_img, 'uploads/tmp/') !== false) ? $display_img : htmlspecialchars($display_img);
        echo '<img src="' . $img_url . '" alt="サブ画像３" width="200">';
        echo '<input type="hidden" name="Creation_Sub3Picture_path" value="' . htmlspecialchars($display_img) . '">';
    }
    ?>
    <br>
    <?php if ($_POST['func'] !== 'conf'): ?>
        <input type="file" name="Creation_Sub3Picture">
    <?php endif; ?>
</td>
</tr>

</table>

<input type="hidden" name="func" value="" />
<input type="hidden" name="param" value="" />
<input type="hidden" name="Creation_id" value="<?= $Creation_id; ?>" />
<p class="text-center"><?= $this->get_switch(); ?></p>
</form>
</div>
<!-- /コンテンツ　-->


  </div>
</div>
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
//本体追加
$page_obj->add_child($main_obj = cutil::create('cmain_node'));
//構築時処理
$page_obj->create();
//本体実行（表示前処理）
$main_obj->execute();
//ページ全体を表示
$page_obj->display();

?>
