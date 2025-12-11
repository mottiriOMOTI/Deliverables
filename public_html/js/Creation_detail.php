<?php
/*!
@file Creation_detail.php
@brief 作品詳細
@copyright Copyright (c) 2024 Yamanoi Yasushi.
*/

//ライブラリをインクルード
require_once("common/libs.php");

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
		cutil::post_default("prefecture_name",'');
		
		cutil::post_default("Creation_name",''); //作品名
		
		cutil::post_default("Creation_genre_id",0); //ジャンルid
		cutil::post_default("Creation_Header", '');//見出し
		cutil::post_default("Creation_comment", '');//説明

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
				$prefecture_obj = new cCreation();
				//$_POSTにデータを読み込む
				$_POST = $prefecture_obj->get_tgt(false,$Creation_id);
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

	//--------------------------------------------------------------------------------------
	/*!
	@brief	都道府県IDの取得(新規の場合は「新規」)
	@return	都道府県ID
	*/
	//--------------------------------------------------------------------------------------
	function get_Creation_id_txt(){
		global $Creation_id;
		if($Creation_id <= 0){
			return '新規';
		}
		else{
			return $Creation_id;
		}
	}
	
	//--------------------------------------------------------------------------------------
	/*!
	@brief	ジャンルidラジオボタンの取得
	@return	ジャンルidラジオボタン文字列
	*/
	//--------------------------------------------------------------------------------------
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

	//--------------------------------------------------------------------------------------
	/*!
	@brief	都道府県IDの取得(新規の場合は「新規」)
	@return	都道府県ID
	*/
	//--------------------------------------------------------------------------------------
	function get_prefecture_id_txt(){
		global $prefecture_id;
		if($prefecture_id <= 0){
			return '新規';
		}
		else{
			return $prefecture_id;
		}
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	都道府県コントロールの取得
	@return	都道府県コントロール
	*/
	//--------------------------------------------------------------------------------------
	function get_prefecture_name(){
		global $err_array;
		$ret_str = '';
		$tgt = new ctextbox('prefecture_name',$_POST['prefecture_name'],'size="70"');
		$ret_str = $tgt->get($_POST['func'] == 'conf');
		if(isset($err_array['prefecture_name'])){
			$ret_str .=  '<br /><span class="text-danger">' 
			. cutil::ret2br($err_array['prefecture_name']) 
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
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <title>管理画面</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
  <link rel="stylesheet" type="text/css" href="css/style.css">
</head>
<body>
<div class="layout">

  <!-- 左メニュー -->
  <aside class="manegement_left border-end">
    <h5><strong>メニュー</strong></h5>
    <ul class="nav flex-column">
      <li class="nav-item"><a class="nav-link" href="manegement_top.php">トップ画面</a></li>
      <li class="nav-item"><a class="nav-link" href="member_list.php">ユーザー管理</a></li>
      <li class="nav-item"><a class="nav-link" href="member_list_custom.php">口コミ管理</a></li>
      <li class="nav-item"><a class="nav-link" href="Creation_list.php">作品</a></li>
      <li class="nav-item"><a class="nav-link" href="HolyLand_list.php">聖地</a></li>
      <li class="nav-item"><a class="nav-link" href="hinagata.php">利用者ページ確認</a></li>
      <li class="nav-item"><a class="nav-link" href="index.php">ログアウト</a></li>
    </ul>
  </aside>

  <!-- 右側：メイン内容 -->
  <div class="manegement_main">
    <h5 class="section-title">アプリ名 管理画面</h5>

    <!-- コンテンツ　-->
<div class="contents">
<?= $this->get_err_flag(); ?>
<h5><strong>作品詳細</strong></h5>
<form name="form1" action="<?= $_SERVER['PHP_SELF']; ?>" method="post" >
<a href="Creation_list.php">一覧に戻る</a>
<table class="table table-bordered">
<tr>
<th class="text-center">作品名</th>
<td width="70%"><?= $this->get_Creation_name(); ?></td>
</tr>
<th class="text-center">分類</th>
<td width="70%"><?= $this->get_Creation_genre_id_radio(); ?></td>
</tr>
<tr>
  <th class="text-center">見出し</th>
  <td><?= $this->get_Creation_Header(); ?></td>
</tr>
<tr>
  <th class="text-center">コメント</th>
  <td><?= $this->get_Creation_comment(); ?></td>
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
