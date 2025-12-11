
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
		
		cutil::post_default("Creation_name",''); //作品名
		
		cutil::post_default("Creation_genre_id",0); //ジャンルid
		cutil::post_default("Creation_Year",0); //年代id

		cutil::post_default("Creation_Header", '');//見出し
		cutil::post_default("Creation_comment", '');//説明

		// 新規追加：3つのカラーの初期値をセット（空文字）
    	cutil::post_default("bg_color", '');
    	cutil::post_default("text_color", '');
    	cutil::post_default("title_color", '');

		if(!isset($_POST['Tug']))$_POST['Tug'] = array();

		// 公式リンク追加
	    cutil::post_default("official_link", '');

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
					//タグを読み込む
					$_POST['Tug'] = $Creation_obj->get_all_tugs_match(false,$Creation_id);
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
		if(cutil_ex::chkset_err_field($err_array,'Creation_name','作品名','isset_nl')){
			$err_flag = 1;
		}


		// 公式リンクURLチェック
    if (isset($_POST['official_link']) && $_POST['official_link'] !== '') {
        if (!filter_var($_POST['official_link'], FILTER_VALIDATE_URL)) {
            $err_array['official_link'] = '有効なURLを入力してください。';
            $err_flag = 1;
        }
    }

		// 既存の色チェック（Creation_color）を参考に3色分追加
    $color_fields = ['bg_color', 'text_color', 'title_color'];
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
    $dataarr['Creation_Year'] = (int)$_POST['Creation_Year'];
    $dataarr['Creation_Header'] = (string)$_POST['Creation_Header'];
    $dataarr['Creation_comment'] = (string)$_POST['Creation_comment'];

    $image_fields = ['Creation_MainPicture', 'Creation_Sub1Picture', 'Creation_Sub2Picture', 'Creation_Sub3Picture'];

	// 色データを追加
    $dataarr['bg_color'] = (string)$_POST['bg_color'];
    $dataarr['text_color'] = (string)$_POST['text_color'];
    $dataarr['title_color'] = (string)$_POST['title_color'];

	// 公式リンク追加
    $dataarr['official_link'] = (string)$_POST['official_link'];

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
	@brief	タグデータの追加／更新
	@return	なし
	*/
	//--------------------------------------------------------------------------------------
	function regist_Tugs($Creation_id){
		$where = 'Creation_id = :Creation_id';
		$wherearr[':Creation_id'] = (int)$Creation_id;
		$change_obj = new crecord();
		$change_obj->delete_core(false,'Creation_Tug_match',$where,$wherearr,false);
		foreach($_POST['Tug'] as $key => $val){
			$dataarr = array();
			$dataarr['Creation_id'] = (int)$Creation_id;
			$dataarr['Tug_id'] = (int)$val;
			$change_obj->insert_core(false,'Creation_Tug_match',$dataarr,false);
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
		global $err_array;
		$ret_str = '';
		$tgt = new ctextbox('Creation_name',$_POST['Creation_name'],'size="70"');
		$ret_str = $tgt->get($_POST['func'] == 'conf');
		if(isset($err_array['Creation_name'])){
			$ret_str .=  '<br /><span class="text-danger">' 
			. cutil::ret2br($err_array['Creation_name']) 
			. '</span>';
		}
		return $ret_str;
	}

	function get_Creation_Header(){
    global $err_array;
    $ret_str = '';
    $tgt = new ctextarea('Creation_Header', $_POST['Creation_Header'], 'cols="70" rows="3"');
    $ret_str = $tgt->get($_POST['func'] == 'conf');
    if(isset($err_array['Creation_Header'])){
        $ret_str .= '<br /><span class="text-danger">' 
        . cutil::ret2br($err_array['Creation_Header']) 
        . '</span>';
    }
    return $ret_str;
}

function get_Creation_comment(){
    global $err_array;
    $ret_str = '';
    $tgt = new ctextarea('Creation_comment', $_POST['Creation_comment'], 'cols="70" rows="5"');
    $ret_str = $tgt->get($_POST['func'] == 'conf');
    if(isset($err_array['Creation_comment'])){
        $ret_str .= '<br /><span class="text-danger">' 
        . cutil::ret2br($err_array['Creation_comment']) 
        . '</span>';
    }
    return $ret_str;
}

function get_bg_color(){
    global $err_array;
    $ret_str = '';
    $value = isset($_POST['bg_color']) ? htmlspecialchars($_POST['bg_color']) : '#ffffff';
    $disabled = (isset($_POST['func']) && $_POST['func'] == 'conf') ? 'disabled' : '';
    $ret_str .= "<input type='color' name='bg_color' value='{$value}' {$disabled} />";
    if(isset($err_array['bg_color'])){
        $ret_str .=  '<br /><span class="text-danger">' 
        . cutil::ret2br($err_array['bg_color']) 
        . '</span>';
    }
    return $ret_str;
}

function get_text_color(){
    global $err_array;
    $ret_str = '';
    $value = isset($_POST['text_color']) ? htmlspecialchars($_POST['text_color']) : '#000000';
    $disabled = (isset($_POST['func']) && $_POST['func'] == 'conf') ? 'disabled' : '';
    $ret_str .= "<input type='color' name='text_color' value='{$value}' {$disabled} />";
    if(isset($err_array['text_color'])){
        $ret_str .=  '<br /><span class="text-danger">' 
        . cutil::ret2br($err_array['text_color']) 
        . '</span>';
    }
    return $ret_str;
}

function get_title_color(){
    global $err_array;
    $ret_str = '';
    $value = isset($_POST['title_color']) ? htmlspecialchars($_POST['title_color']) : '#000000';
    $disabled = (isset($_POST['func']) && $_POST['func'] == 'conf') ? 'disabled' : '';
    $ret_str .= "<input type='color' name='title_color' value='{$value}' {$disabled} />";
    if(isset($err_array['title_color'])){
        $ret_str .=  '<br /><span class="text-danger">' 
        . cutil::ret2br($err_array['title_color']) 
        . '</span>';
    }
    return $ret_str;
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
		global $err_array;
		//ジャンルidのラジオボタンを作成
		$tgt = new cradio('Creation_genre_id');
		$tgt->add(0,'アニメ',$_POST['Creation_genre_id'] == 0);
		$tgt->add(1,'映画',$_POST['Creation_genre_id'] == 1);
		$tgt->add(2,'ドラマ',$_POST['Creation_genre_id'] == 2);
		$ret_str = $tgt->get($_POST['func'] == 'conf','&nbsp;');
		if(isset($err_array['Creation_genre_id'])){
			$ret_str .=  '<br /><span class="text-danger">' 
			. cutil::ret2br($err_array['Creation_genre_id']) 
			. '</span>';
		}
		return $ret_str;
	}

    function get_Creation_Year_radio(){
		global $err_array;
		//ジャンルidのラジオボタンを作成
		$tgt = new cradio('Creation_Year');

		$tgt->add(0,'1999~',$_POST['Creation_Year'] == 0);
		$tgt->add(1,'2005~2000',$_POST['Creation_Year'] == 1);
		$tgt->add(2,'2010~2006',$_POST['Creation_Year'] == 2);
		$tgt->add(3,'2015~2011',$_POST['Creation_Year'] == 3);
		$tgt->add(4,'2020~2016',$_POST['Creation_Year'] == 4);
		$tgt->add(5,'2025~2021',$_POST['Creation_Year'] == 5);
		$ret_str = $tgt->get($_POST['func'] == 'conf','&nbsp;');
		if(isset($err_array['Creation_Year'])){
			$ret_str .=  '<br /><span class="text-danger">' 
			. cutil::ret2br($err_array['Creation_Year']) 
			. '</span>';
		}
		return $ret_str;
	}
	
	function get_official_link(){
    global $err_array;
    $ret_str = '';
    $value = isset($_POST['official_link']) ? htmlspecialchars($_POST['official_link']) : '';
    $readonly = (isset($_POST['func']) && $_POST['func'] == 'conf') ? 'readonly' : '';
    $ret_str .= '<input type="url" name="official_link" value="'.$value.'" class="form-control" placeholder="https://example.com" '.$readonly.' />';
    if(isset($err_array['official_link'])){
        $ret_str .= '<br /><span class="text-danger">'.cutil::ret2br($err_array['official_link']).'</span>';
    }
    return $ret_str;
}

    //--------------------------------------------------------------------------------------
	/*!
	@brief	タグチェックボックスの取得
	@return	タグチェックボックス文字列
	*/
	//--------------------------------------------------------------------------------------
	function get_Tugs_match_check(){
    global $err_array;
    global $Creation_id;

    $Tugs_obj = new cTugs();
    $Tugs_rows = $Tugs_obj->get_all(false);

    $tgt = new cchkbox('Tug[]');
    if(!isset($_POST['Tug'])) $_POST['Tug'] = array();

    foreach($Tugs_rows as $key => $val){
        $check = false;
        if(array_search($val['Tug_id'], $_POST['Tug']) !== false){
            $check = true;
        }
        $tgt->add($val['Tug_id'], $val['Tug_name'], $check);
    }

    // 前後にdiv を付加してflex-wrap
    $ret_str = "<div class='tug-list'>{$tgt->get($_POST['func'] == 'conf', '</span>')}</div>";

    return $ret_str;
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
<h5><strong>作品詳細</strong></h5>
<form name="form1" action="<?= $_SERVER['PHP_SELF']; ?>" method="post" enctype="multipart/form-data">
<?php if ($Creation_id > 0): ?>
  <input type="hidden" name="Creation_id" value="<?= htmlspecialchars($Creation_id); ?>" />
<?php endif; ?>

<a href="Creation_list.php">一覧に戻る</a>
<table class="table table-bordered">
<tr>
<th class="text-center">作品名/歴史名</th>
<td width="70%"><?= $this->get_Creation_name(); ?></td>
</tr>

<tr>
<th class="text-center">分類</th>
<td width="70%"><?= $this->get_Creation_genre_id_radio(); ?></td>
</tr>

<tr>
<th class="text-center">年代</th>
<td width="70%"><?= $this->get_Creation_Year_radio(); ?></td>
</tr>


<tr>
<th class="text-center">タグ</th>
<td width="70%"><?= $this->get_Tugs_match_check(); ?></td>
</tr>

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
        $img_url = (strpos($display_img, 'uploads/tmp/') !== false) ? $display_img : htmlspecialchars($display_img);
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

<tr>
  <th class="text-center">見出し</th>
  <td><?= $this->get_Creation_Header(); ?></td>
</tr>

<tr>
  <th class="text-center">コメント</th>
  <td><?= $this->get_Creation_comment(); ?></td>
</tr>

<tr>
  <th class="text-center">公式リンク</th>
  <td>
    <?php
      $value = htmlspecialchars($_POST['official_link'] ?? '');
      $readonly = (isset($_POST['func']) && $_POST['func'] == 'conf') ? 'readonly' : '';
    ?>
    <input type="url" name="official_link" value="<?= $value ?>" class="form-control" placeholder="https://example.com" <?= $readonly ?>>
  </td>
</tr>

<tr>
  <th class="text-center">背景色</th>
  <td>
    <?php
      $value = isset($_POST['bg_color']) && $_POST['bg_color'] !== '' ? htmlspecialchars($_POST['bg_color']) : '#ffffff';
      $readonly = (isset($_POST['func']) && $_POST['func'] == 'conf') ? 'readonly' : '';
    ?>
    <input type="color" name="bg_color" value="<?= $value ?>" <?= $readonly ?> required />
    <?php if(isset($err_array['bg_color'])): ?>
      <br /><span class="text-danger"><?= cutil::ret2br($err_array['bg_color']) ?></span>
    <?php endif; ?>
  </td>
</tr>
  
<tr>
  <th class="text-center">タイトル色</th>
  <td>
    <?php
      $value = isset($_POST['title_color']) && $_POST['title_color'] !== '' ? htmlspecialchars($_POST['title_color']) : '#000000';
      $readonly = (isset($_POST['func']) && $_POST['func'] == 'conf') ? 'readonly' : '';
    ?>
    <input type="color" name="title_color" value="<?= $value ?>" <?= $readonly ?> required />
    <?php if(isset($err_array['title_color'])): ?>
      <br /><span class="text-danger"><?= cutil::ret2br($err_array['title_color']) ?></span>
    <?php endif; ?>
  </td>
</tr>
  
<tr>
  <th class="text-center">文字色</th>
  <td>
    <?php
      $value = isset($_POST['text_color']) && $_POST['text_color'] !== '' ? htmlspecialchars($_POST['text_color']) : '#000000';
      $readonly = (isset($_POST['func']) && $_POST['func'] == 'conf') ? 'readonly' : '';
    ?>
    <input type="color" name="text_color" value="<?= $value ?>" <?= $readonly ?> required />
    <?php if(isset($err_array['text_color'])): ?>
      <br /><span class="text-danger"><?= cutil::ret2br($err_array['text_color']) ?></span>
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
