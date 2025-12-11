
<?php
/*!
@file HolyLand_detail.php
@brief 聖地詳細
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
$Holyland_id = 0;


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
		cutil::post_default("Holyland_Creation_id",0);
		cutil::post_default("Holyland_place",'');
		cutil::post_default("Holyland_there",0);
		cutil::post_default("Holyland_Comment",'');
		
		cutil::post_default("Holyland_Google", '');

		// 新規追加：3つのカラーの初期値をセット（空文字）
    	cutil::post_default("Holy_bg_color", '');
    	cutil::post_default("Holy_text_color", '');
    	cutil::post_default("Holy_title_color", '');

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
		if(is_null(value: $page_obj)){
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

            if (move_uploaded_file($tmp_name, $dest_path)) {
		    $_SESSION['tmp_images'][$field] = $dest_path;
		} else {
		    error_log("アップロードファイルの移動に失敗しました: " . $tmp_name);
		    $err_flag = 2;
		}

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
			if($Holyland_id > 0){
				$Holyland_obj = new cHolyland();
				//$_POSTにデータを読み込む
				$_POST = $Holyland_obj->get_tgt(false,$Holyland_id);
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
		/// メンバー名の存在と空白チェック
		if(cutil_ex::chkset_err_field($err_array,'Holyland_name','聖地名','isset_nl')){
			$err_flag = 1;
		}
		/// メンバーの都道府県チェック
		if(cutil_ex::chkset_err_field($err_array,'Holyland_prefecture','都道府県','isset_num_range',1,47)){
			$err_flag = 1;
		}
		/// メンバー住所の存在と空白チェック
		if(cutil_ex::chkset_err_field($err_array,'Holyland_place','メンバー市区郡町村以下','isset_nl')){
			$err_flag = 1;
		}

		if(cutil_ex::chkset_err_field($err_array,'Holyland_Google','GoogleMap座標','isset_nl')) {
			$err_flag = 1;
		}

		// 既存の色チェック（Creation_color）を参考に3色分追加
    $color_fields = ['Holy_bg_color', 'Holy_text_color', 'Holy_title_color'];
    foreach ($color_fields as $field) {
        if (isset($_POST[$field]) && $_POST[$field] !== '') {
            if (!preg_match('/^#[0-9a-fA-F]{6}$/', $_POST[$field])) {
                $err_array[$field] = '色は#から始まる6桁の16進カラーコードで入力してください。';
                $err_flag = 1;
            }
        }
    }
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	メンバーの追加／更新。保存後自分自身を再読み込みする。
	@return	なし
	*/
	//--------------------------------------------------------------------------------------
	function regist(){
	global $Holyland_id;
	$change_obj = new crecord();
	$dataarr = array();

	$dataarr['Holyland_name'] = (string)$_POST['Holyland_name'];
	$dataarr['Holyland_prefecture'] = (int)$_POST['Holyland_prefecture'];
	$dataarr['Holyland_Creation_id'] = (int)$_POST['Holyland_Creation_id'];
	$dataarr['Holyland_place'] = (string)$_POST['Holyland_place'];
	$dataarr['Holyland_there'] = (int)$_POST['Holyland_there'];
	$dataarr['Holyland_Comment'] = (string)$_POST['Holyland_Comment'];
	
	$dataarr['Holyland_Google'] = (string)$_POST['Holyland_Google'];

	// 色データを追加
    $dataarr['Holy_bg_color'] = (string)$_POST['Holy_bg_color'];
    $dataarr['Holy_text_color'] = (string)$_POST['Holy_text_color'];
    $dataarr['Holy_title_color'] = (string)$_POST['Holy_title_color'];

	$image_fields = ['Holyland_Picture'];

$image_fields = ['Holyland_Picture'];
$final_dir = __DIR__ . '/uploads/final_Holy/';

if (!file_exists($final_dir)) {
    mkdir($final_dir, 0755, true);
}

foreach ($image_fields as $field) {
    if (isset($_SESSION['tmp_images'][$field])) {
        $tmp_path = __DIR__ . '/' . $_SESSION['tmp_images'][$field];
        if (file_exists($tmp_path)) {
            $filename = basename($tmp_path);
            $final_path = $final_dir . $filename;

            if (rename($tmp_path, $final_path)) {
                $dataarr['Holyland_picture_path'] = 'uploads/final_Holy/' . $filename;
                unset($_SESSION['tmp_images'][$field]);
            } else {
                error_log("ファイルの移動に失敗しました: $tmp_path → $final_path");
                global $err_flag;
                $err_flag = 2;
            }
        } else {
            error_log("一時ファイルが存在しません: $tmp_path");
            global $err_flag;
            $err_flag = 2;
        }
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
	@brief	メンバーIDの取得(新規の場合は「新規」)
	@return	メンバーID
	*/
	//--------------------------------------------------------------------------------------
	function get_Holyland_id_txt(){
		global $Holyland_id;
		if($Holyland_id <= 0){
			return '新規';
		}
		else{
			return $Holyland_id;
		}
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	メンバー名コントロールの取得
	@return	メンバー名コントロール
	*/
	//--------------------------------------------------------------------------------------
	function get_Holyland_name(){
		global $err_array;
		$ret_str = '';
		$tgt = new ctextbox('Holyland_name',$_POST['Holyland_name'],'size="70"');
		$ret_str = $tgt->get($_POST['func'] == 'conf');
		if(isset($err_array['Holyland_name'])){
			$ret_str .=  '<br /><span class="text-danger">' 
			. cutil::ret2br($err_array['Holyland_name']) 
			. '</span>';
		}
		return $ret_str;
	}

	//--------------------------------------------------------------------------------------
	/*!
	@brief	メンバー都道府県プルダウンの取得
	@return	都道府県プルダウン文字列
	*/
	//--------------------------------------------------------------------------------------
	function get_Holyland_prefecture_select(){
		global $err_array;
		//都道府県の一覧を取得
		$prefecture_obj = new cprefecture();
		$allcount = $prefecture_obj->get_all_count(false);
		$prefecture_rows = $prefecture_obj->get_all(false,0,$allcount);
		$tgt = new cselect('Holyland_prefecture');
		$tgt->add(0,'選択してください',$_POST['Holyland_prefecture'] == 0);
		foreach($prefecture_rows as $key => $val){
			$tgt->add($val['prefecture_id'],$val['prefecture_name'],$val['prefecture_id'] == $_POST['Holyland_prefecture']);
		}
		$ret_str = $tgt->get($_POST['func'] == 'conf');
		if(isset($err_array['Holyland_prefecture'])){
			$ret_str .=  '<br /><span class="text-danger">' 
			. cutil::ret2br($err_array['Holyland_prefecture']) 
			. '</span>';
		}
		return $ret_str;
	}

	function get_Holyland_address(){
		global $err_array;
		$tgt = new ctextbox('Holyland_place',$_POST['Holyland_place'],'size="80"');
		$ret_str = $tgt->get($_POST['func'] == 'conf');
		if(isset($err_array['Holyland_place'])){
			$ret_str .=  '<br /><span class="text-danger">' 
			. cutil::ret2br($err_array['Holyland_place']) 
			. '</span>';
		}
		return $ret_str;
	}
	
	function get_Holyland_Creation_id_select(){
		global $err_array;
		//都道府県の一覧を取得
		$Creation_obj = new cCreation();
		$allcount = $Creation_obj->get_all_count(false);
		$Creation_rows = $Creation_obj->get_all(false,0,$allcount);
		$tgt = new cselect('Holyland_Creation_id');
		$tgt->add(0,'選択してください',$_POST['Holyland_Creation_id'] == 0);
		foreach($Creation_rows as $key => $val){
			$tgt->add($val['Creation_id'],$val['Creation_name'],$val['Creation_id'] == $_POST['Holyland_Creation_id']);
		}
		$ret_str = $tgt->get($_POST['func'] == 'conf');
		if(isset($err_array['Holyland_Creation_id'])){
			$ret_str .=  '<br /><span class="text-danger">' 
			. cutil::ret2br($err_array['Holyland_Creation_id']) 
			. '</span>';
		}
		return $ret_str;
	}

	function get_Holyland_comment(){
		global $err_array;
		$tgt = new ctextarea('Holyland_Comment',$_POST['Holyland_Comment'],'cols="70" rows="5"');
		$ret_str = $tgt->get($_POST['func'] == 'conf');
		return $ret_str;
	}

	function get_Holyland_google(){
	global $err_array;
	$tgt = new ctextbox('Holyland_Google', $_POST['Holyland_Google'], 'size="60" placeholder="例: 35.6895,139.6917"');
	$ret_str = $tgt->get($_POST['func'] == 'conf');
	if(isset($err_array['Holyland_Google'])){
		$ret_str .=  '<br /><span class="text-danger">'
		. cutil::ret2br($err_array['Holyland_Google']) 
		. '</span>';
	}
	return $ret_str;
	}

	function get_bg_color(){
    global $err_array;
    $ret_str = '';
    $value = isset($_POST['Holy_bg_color']) ? htmlspecialchars($_POST['Holy_bg_color']) : '#ffffff';
    $disabled = (isset($_POST['func']) && $_POST['func'] == 'conf') ? 'disabled' : '';
    $ret_str .= "<input type='color' name='Holy_bg_color' value='{$value}' {$disabled} />";
    if(isset($err_array['Holy_bg_color'])){
        $ret_str .=  '<br /><span class="text-danger">' 
        . cutil::ret2br($err_array['Holy_bg_color']) 
        . '</span>';
    }
    return $ret_str;
}

function get_text_color(){
    global $err_array;
    $ret_str = '';
    $value = isset($_POST['Holy_text_color']) ? htmlspecialchars($_POST['Holy_text_color']) : '#000000';
    $disabled = (isset($_POST['func']) && $_POST['func'] == 'conf') ? 'disabled' : '';
    $ret_str .= "<input type='color' name='Holy_text_color' value='{$value}' {$disabled} />";
    if(isset($err_array['Holy_text_color'])){
        $ret_str .=  '<br /><span class="text-danger">' 
        . cutil::ret2br($err_array['Holy_text_color']) 
        . '</span>';
    }
    return $ret_str;
}

function get_title_color(){
    global $err_array;
    $ret_str = '';
    $value = isset($_POST['Holy_title_color']) ? htmlspecialchars($_POST['Holy_title_color']) : '#000000';
    $disabled = (isset($_POST['func']) && $_POST['func'] == 'conf') ? 'disabled' : '';
    $ret_str .= "<input type='color' name='Holy_title_color' value='{$value}' {$disabled} />";
    if(isset($err_array['Holy_title_color'])){
        $ret_str .=  '<br /><span class="text-danger">' 
        . cutil::ret2br($err_array['Holy_title_color']) 
        . '</span>';
    }
    return $ret_str;
}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	実在ラジオボタンの取得
	@return	実在ラジオボタン文字列
	*/
	//--------------------------------------------------------------------------------------
	function get_Holyland_radio(){
		global $err_array;
		//メンバー性別のラジオボタンを作成
		$tgt = new cradio('Holyland_there');
		$tgt->add(0,'もう無い',$_POST['Holyland_there'] == 0);
		$tgt->add(1,'実在する',$_POST['Holyland_there'] == 1);
		$ret_str = $tgt->get($_POST['func'] == 'conf','&nbsp;');
		if(isset($err_array['Holyland_there'])){
			$ret_str .=  '<br /><span class="text-danger">' 
			. cutil::ret2br($err_array['Holyland_there']) 
			. '</span>';
		}
		return $ret_str;
	}
	
	//--------------------------------------------------------------------------------------
	/*!
	@brief	操作ボタンの取得
	@return	なし
	*/
	//--------------------------------------------------------------------------------------
	function get_switch(){
		global $Holyland_id;
		$ret_str = '';
		if($_POST['func'] == 'conf'){
			$button = '更新';
			if($Holyland_id <= 0){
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
		global $Holyland_id;
//PHPブロック終了
?>
		<!DOCTYPE html>
<html >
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

    <!-- コンテンツ　-->
<div class="contents">
<?= $this->get_err_flag(); ?>
<h5><strong>聖地詳細</strong></h5>
<form name="form1" action="<?= $_SERVER['PHP_SELF']; ?>" method="post" enctype="multipart/form-data">

	<?php if ($Holyland_id > 0): ?>
  <input type="hidden" name="Holyland_id" value="<?= htmlspecialchars($Holyland_id); ?>" />
<?php endif; ?>

<a href="HolyLand_list.php">一覧に戻る</a>
<table class="table table-bordered">
<tr>
<th class="text-center">ID</th>
<td width="70%"><?= $this->get_Holyland_id_txt(); ?></td>
</tr>
<tr>
<th class="text-center">聖地名</th>
<td width="70%"><?= $this->get_Holyland_name(); ?></td>
</tr>

<tr>
<th class="text-center">画像</th>
<td>
    <?php
    // 現在の表示画像パスを取得（確認 or 編集画面で切り替え）
    $display_img = '';
    if ($_POST['func'] === 'conf') {
        // 確認画面では、アップロード済み一時ファイルを優先
        if (!empty($_SESSION['tmp_images']['Holyland_Picture']) && file_exists(__DIR__ . '/' . $_SESSION['tmp_images']['Holyland_Picture'])) {
    		$display_img = $_SESSION['tmp_images']['Holyland_Picture'];
		}elseif (!empty($_POST['Holyland_picture_path']) && file_exists(__DIR__ . '/' . $_POST['Holyland_picture_path'])) {
            $display_img = $_POST['Holyland_picture_path'];
        }
    } else {
        // 編集画面では、既存の画像を表示
        if (!empty($_POST['Holyland_picture_path']) && file_exists(__DIR__ . '/' . $_POST['Holyland_picture_path'])) {
            $display_img = $_POST['Holyland_picture_path'];
        }
    }

    // 表示処理
    if ($display_img !== '') {
        // 一時ファイルパスならそのまま、DB登録済みの相対パスならURLに変換
        $img_url = (strpos($display_img, 'uploads/tmp/') !== false) ? $display_img : htmlspecialchars($display_img);
        echo '<img src="' . $img_url . '" alt="メイン画像" width="200">';
        echo '<input type="hidden" name="Holyland_picture_path" value="' . htmlspecialchars($display_img) . '">';
    }
    ?>
    <br>
    <?php if ($_POST['func'] !== 'conf'): ?>
        <input type="file" name="Holyland_Picture">
    <?php endif; ?>
</td>
</tr>

<tr>
<th class="text-center">都道府県</th>
<td width="70%"><?= $this->get_Holyland_prefecture_select(); ?></td>
</tr>

<tr>
<th class="text-center">作品</th>
<td width="70%"><?= $this->get_Holyland_Creation_id_select(); ?></td>
</tr>

<tr>
<th class="text-center">現在実在するかどうか</th>
<td width="70%"><?= $this->get_Holyland_radio(); ?></td>
</tr>

<tr>
<th class="text-center">市区郡町村以下</th>
<td width="70%"><?= $this->get_Holyland_address(); ?></td>
</tr>

<tr>
<th class="text-center">コメント</th>
<td width="70%"><?= $this->get_Holyland_comment(); ?></td>
</tr>

<tr>
<th class="text-center">GoogleMap座標</th>
<td width="70%"><?= $this->get_Holyland_google(); ?></td>
</tr>

<tr>
  <th class="text-center">背景色</th>
  <td>
    <?php
      $value = isset($_POST['Holy_bg_color']) && $_POST['Holy_bg_color'] !== '' ? htmlspecialchars($_POST['Holy_bg_color']) : '#ffffff';
      $readonly = (isset($_POST['func']) && $_POST['func'] == 'conf') ? 'readonly' : '';
    ?>
    <input type="color" name="Holy_bg_color" value="<?= $value ?>" <?= $readonly ?> required />
    <?php if(isset($err_array['Holy_bg_color'])): ?>
      <br /><span class="text-danger"><?= cutil::ret2br($err_array['Holy_bg_color']) ?></span>
    <?php endif; ?>
  </td>
</tr>
  
<tr>
  <th class="text-center">タイトル色</th>
  <td>
    <?php
      $value = isset($_POST['Holy_title_color']) && $_POST['Holy_title_color'] !== '' ? htmlspecialchars($_POST['Holy_title_color']) : '#000000';
      $readonly = (isset($_POST['func']) && $_POST['func'] == 'conf') ? 'readonly' : '';
    ?>
    <input type="color" name="Holy_title_color" value="<?= $value ?>" <?= $readonly ?> required />
    <?php if(isset($err_array['Holy_title_color'])): ?>
      <br /><span class="text-danger"><?= cutil::ret2br($err_array['Holy_title_color']) ?></span>
    <?php endif; ?>
  </td>
</tr>
  
<tr>
  <th class="text-center">文字色</th>
  <td>
    <?php
      $value = isset($_POST['Holy_text_color']) && $_POST['Holy_text_color'] !== '' ? htmlspecialchars($_POST['Holy_text_color']) : '#000000';
      $readonly = (isset($_POST['func']) && $_POST['func'] == 'conf') ? 'readonly' : '';
    ?>
    <input type="color" name="Holy_text_color" value="<?= $value ?>" <?= $readonly ?> required />
    <?php if(isset($err_array['Holy_text_color'])): ?>
      <br /><span class="text-danger"><?= cutil::ret2br($err_array['Holy_text_color']) ?></span>
    <?php endif; ?>
  </td>
</tr>

</table>
<input type="hidden" name="func" value="" />
<input type="hidden" name="param" value="" />
<input type="hidden" name="Holyland_id" value="<?= $Holyland_id; ?>" />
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
