<?php
/*!
@file contents_node.php
@brief 共有するノード
@copyright Copyright (c) 2024 Yamanoi Yasushi.
*/

////////////////////////////////////

require_once 'auth_member.php'; 
//--------------------------------------------------------------------------------------
///	ヘッダノード
//--------------------------------------------------------------------------------------
class cheader extends cnode {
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
@brief	構築時の処理(継承して使用)
@return	なし
*/
//--------------------------------------------------------------------------------------
public function create(){
}
//--------------------------------------------------------------------------------------
/*!
@brief  表示(継承して使用)
@return なし
*/
//--------------------------------------------------------------------------------------
public function display(){
//ログインしているかどうかチェック
$img_file = "images/Guest_User.png";
$img_link = "User_top.php";
$link = "Login.php";

if (isset($_SESSION['tmD2025_mem']['member_id'])) {
$member_id = $_SESSION['tmD2025_mem']['member_id'];

$dsn  = 'mysql:host=localhost;dbname=j2025ddb;charset=utf8mb4';
$user = 'j2025ddb';
$pass = 'HGhAOGIIlKrOKklE!';

$pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

$stmt = $pdo->prepare('SELECT main_image FROM member WHERE member_id = :id');
$stmt->execute([':id' => $member_id]); // ← 必須$row = $stmt->fetch(PDO::FETCH_ASSOC);

$row = $stmt->fetch(PDO::FETCH_ASSOC);

if ($row && !empty($row['main_image'])) {
	$icon_path = '/~j2025d/' . htmlspecialchars($row['main_image'], ENT_QUOTES);
	$this->firstChar = '<img src="' . $icon_path . '" style="width:80px; height:80px; border-radius:80%;">';
} else {
	$this->firstChar = '<img src="/~j2025d/images/Guest_User.png" style="width:80px; height:80px; border-radius:80%;">';
}

$img_link = "Login_User.php";
$link = "mypage.php";
} else {
$this->firstChar = '<img src="/~j2025d/images/Guest_User.png" style="width:80px; height:80px; border-radius:80%;">';
$img_link = "User_top.php";
$link = "Login.php";
}

$echo_str = <<< END_BLOCK

<!doctype html>
<html lang="ja">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>聖地巡礼サイト</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
	<link rel="stylesheet" type="text/css" href="css/style.css">
	<link rel="icon" href="images/favicon.png" type="image/png" />

</head>
<body>
	<!-- 全体コンテナ -->
	<div class="container-fluid p-0 m-0">
		<header class= " border-dark border-bottom custom-header">
			<div class="MainHeader">
				<div class="SiteIcon">
					<a href="index.php"><img src="images/Logo.png" alt="サイトアイコン"></a>
				</div>
				<div class="Right_tume">
				<a href="$link">{$this->firstChar}</a>
					</form>
				</div>
			</div>
		</header>
	</div>
	<div class="HeaderButton">
			<li class="nav-item"><a href="Creation_sort.php" class="nav-link link-success">作品検索</a></li>
			<li class="nav-item"><a href="HolyLand_sort.php" class="nav-link link-success">聖地検索</a></li>
			<li class="nav-item"><a href="genre_Rank.php" class="nav-link link-success">人気の作品</a></li>
			<li class="nav-item"><a href="Ranking.php" class="nav-link link-success">人気の聖地</a></li>
	</div>
</body>
</html>

END_BLOCK;

echo $echo_str;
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

//--------------------------------------------------------------------------------------
///	メンバーログインヘッダノード
//--------------------------------------------------------------------------------------
class cmember_login_header extends cnode {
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
@brief	構築時の処理(継承して使用)
@return	なし
*/
//--------------------------------------------------------------------------------------
public function create(){
}
//--------------------------------------------------------------------------------------
/*!
@brief  表示(継承して使用)
@return なし
*/
//--------------------------------------------------------------------------------------
public function display(){
	$echo_str = <<< END_BLOCK

<!doctype html>
<html lang="ja">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>PHPBase2サンプル</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-9ndCyUaIbzAi2FUVXJi0CjmCapSmO7SnpJef0486qhLnuZ2cdeRhO02iuK6FUUVM" crossorigin="anonymous">
<link rel="stylesheet" type="text/css" href="css/style.css">
</head>
<body>
<!-- 全体コンテナ　-->
<div class="container">
<header class="d-flex justify-content-center py-3 border-dark border-bottom">
</header>
END_BLOCK;
	echo $echo_str;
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

//--------------------------------------------------------------------------------------
///	メンバーヘッダノード
//--------------------------------------------------------------------------------------
class cmember_header extends cnode {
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
@brief	構築時の処理(継承して使用)
@return	なし
*/
//--------------------------------------------------------------------------------------
public function create(){
}
//--------------------------------------------------------------------------------------
/*!
@brief  表示(継承して使用)
@return なし
*/
//--------------------------------------------------------------------------------------
public function display(){
	$echo_str = <<< END_BLOCK

<!doctype html>
<html lang="ja">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>PHPBase2サンプル</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-9ndCyUaIbzAi2FUVXJi0CjmCapSmO7SnpJef0486qhLnuZ2cdeRhO02iuK6FUUVM" crossorigin="anonymous">
<link rel="stylesheet" type="text/css" href="css/style.css">
</head>
<body>
<!-- 全体コンテナ　-->
<div class="container">
<header class="d-flex justify-content-center py-3 border-dark border-bottom">
<ul class="nav nav-pills">
<li class="nav-item"><a href="index.php" class="nav-link link-success">メインメニュー</a></li>
<li class="nav-item"><a href="login.php" class="nav-link link-success">ログアウト</a></li>
</ul>
</header>
END_BLOCK;
	echo $echo_str;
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

//--------------------------------------------------------------------------------------
///	ログインヘッダノード
//--------------------------------------------------------------------------------------
class clogin_header extends cnode {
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
@brief	構築時の処理(継承して使用)
@return	なし
*/
//--------------------------------------------------------------------------------------
public function create(){
}
//--------------------------------------------------------------------------------------
/*!
@brief  表示(継承して使用)
@return なし
*/
//--------------------------------------------------------------------------------------
public function display(){
	$echo_str = <<< END_BLOCK

<!doctype html>
<html lang="ja">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>PHPBase2サンプル</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-9ndCyUaIbzAi2FUVXJi0CjmCapSmO7SnpJef0486qhLnuZ2cdeRhO02iuK6FUUVM" crossorigin="anonymous">
<link rel="stylesheet" type="text/css" href="../css/style.css">
</head>
<body>
<!-- 全体コンテナ　-->
<div class="container">
<header class="d-flex justify-content-center py-3 border-dark border-bottom">
</header>
END_BLOCK;
	echo $echo_str;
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

//--------------------------------------------------------------------------------------
///	メンバーフッターノード
//--------------------------------------------------------------------------------------
class cmember_footer extends cnode {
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
@brief	構築時の処理(継承して使用)
@return	なし
*/
//--------------------------------------------------------------------------------------
public function create(){
}
//--------------------------------------------------------------------------------------
/*!
@brief  表示(継承して使用)
@return なし
*/
//--------------------------------------------------------------------------------------
public function display(){
	$echo_str = <<< END_BLOCK

<footer class="py-3 my-4 border-dark border-top">
<p class="text-center text-body-secondary">&copy; 2024 PHPBase2</p>
</footer>
</div>
<!-- /全体コンテナ　-->
<div class="b-divider"></div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" integrity="sha384-I7E8VVD/ismYTF4hNIPjVp/Zjvgyol6VFvRkX/vR+Vc4jQkC+hVqc2pM8ODewa9r" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.min.js" integrity="sha384-fbbOQedDUMZZ5KreZpsbe1LCZPVmfTnH7ois6mU1QK+m14rQ1l2bGBq41eYeM/fS" crossorigin="anonymous"></script>
<script src="js/scripts.js"></script>
</body>
</html>
END_BLOCK;
	echo $echo_str;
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



//--------------------------------------------------------------------------------------
///	サイドバー付きヘッダノード
//--------------------------------------------------------------------------------------
class cside_header extends cnode {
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
@brief	構築時の処理(継承して使用)
@return	なし
*/
//--------------------------------------------------------------------------------------
public function create(){
}
//--------------------------------------------------------------------------------------
/*!
@brief  表示(継承して使用)
@return なし
*/
//--------------------------------------------------------------------------------------
public function display(){
	$echo_str = <<< END_BLOCK

<!doctype html>
<html lang="ja">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>サンプルサイト</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-9ndCyUaIbzAi2FUVXJi0CjmCapSmO7SnpJef0486qhLnuZ2cdeRhO02iuK6FUUVM" crossorigin="anonymous">
<link rel="stylesheet" type="text/css" href="css/style.css">
</head>
<body>
<!-- 全体コンテナ　-->
<div class="container-fluid">
<header class="navbar sticky-top bg-secondary-subtle flex-md-nowrap p-0 shadow" >
<a class="navbar-brand col-md-3 col-lg-2 me-0 px-3 fs-6 text-dark" href="#">サイト名</a>
</header>
<!-- 行　-->
<div class="row">
	<div class="sidebar border col-md-3 col-lg-2 p-1 bg-body-tertiary">
		<ul class="nav flex-column">
			<li class="nav-item">
				<a class="nav-link d-flex align-items-center gap-2 active" aria-current="page" href="index.php">
					<span class="bi"></span>
					トップページ
				</a>
			</li>
			<li class="nav-item">
				<a class="nav-link d-flex align-items-center gap-2" href="User_top.php">
					<span class="bi"></span>
					ユーザー情報
				</a>
			</li>
			<li class="nav-item">
				<a class="nav-link d-flex align-items-center gap-2" href="member_list.php">
					<span class="bi"></span>
					メンバー管理
				</a>
			</li>
			<li class="nav-item">
				<a class="nav-link d-flex align-items-center gap-2" href="member_list_custom.php">
					<span class="bi"></span>
					メンバー管理（カスタムノード）
				</a>
			</li>
		</ul>
		<hr class="my-1">
		<ul class="nav flex-column mb-auto">
			<li class="nav-item">
				<a class="nav-link d-flex align-items-center gap-2" href="hinagata.php">
					<span class="bi"></span>
					雛形ファイル
				</a>
			</li>
			<li class="nav-item">
				<a class="nav-link d-flex align-items-center gap-2" href="hinagata2.php">
					<span class="bi"></span>
					雛形ファイル（サイドバー付き）
				</a>
			</li>
		</ul>
	</div>
END_BLOCK;
	echo $echo_str;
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


//--------------------------------------------------------------------------------------
///	フッターノード
//--------------------------------------------------------------------------------------
class cfooter extends cnode {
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
@brief	構築時の処理(継承して使用)
@return	なし
*/
//--------------------------------------------------------------------------------------
public function create(){
}
//--------------------------------------------------------------------------------------
/*!
@brief  表示(継承して使用)
@return なし
*/
//--------------------------------------------------------------------------------------
public function display(){
	$echo_str = <<< END_BLOCK

<footer class="py-3 border-dark border-top text-center">
<p class="mb-1">
<a href="index.php" class="text-decoration-none text-primary">トップページへ戻る</a>
</p>
<p class="text-body-secondary">&copy; LAMP開発</p>
<div class="footer-buttons">
<ul class="FooterButton">
<li><a href="index.php">トップ</a></li>
<li><a href="explanation.php">このサイトについて</a></li>
<li><a href="mailcontact.php">お問い合わせ</a></li>
</ul>
</div>
</footer>

</div>
<!-- /全体コンテナ　-->
<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" integrity="sha384-I7E8VVD/ismYTF4hNIPjVp/Zjvgyol6VFvRkX/vR+Vc4jQkC+hVqc2pM8ODewa9r" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.min.js" integrity="sha384-fbbOQedDUMZZ5KreZpsbe1LCZPVmfTnH7ois6mU1QK+m14rQ1l2bGBq41eYeM/fS" crossorigin="anonymous"></script>
<script src="js/scripts.js"></script>
</body>
</html>
END_BLOCK;
	echo $echo_str;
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


//--------------------------------------------------------------------------------------
///	サイドバー付きフッターノード
//--------------------------------------------------------------------------------------
class cside_footer extends cnode {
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
@brief	構築時の処理(継承して使用)
@return	なし
*/
//--------------------------------------------------------------------------------------
public function create(){
}
//--------------------------------------------------------------------------------------
/*!
@brief  表示(継承して使用)
@return なし
*/
//--------------------------------------------------------------------------------------
public function display(){
	$echo_str = <<< END_BLOCK

	<footer class="py-3 my-4 border-dark border-top">
		<p class="text-center text-body-secondary">&copy; 2024 サイト名</p>
	</footer>
</div>
<!--/ 行　-->
</div>
<!-- /全体コンテナ　-->
<div class="b-divider"></div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" integrity="sha384-I7E8VVD/ismYTF4hNIPjVp/Zjvgyol6VFvRkX/vR+Vc4jQkC+hVqc2pM8ODewa9r" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.min.js" integrity="sha384-fbbOQedDUMZZ5KreZpsbe1LCZPVmfTnH7ois6mU1QK+m14rQ1l2bGBq41eYeM/fS" crossorigin="anonymous"></script>
<script src="js/scripts.js"></script>
</body>
</html>
END_BLOCK;
	echo $echo_str;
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


//--------------------------------------------------------------------------------------
///	住所ノード
//--------------------------------------------------------------------------------------
class caddress extends cnode {
public $param_arr;
//--------------------------------------------------------------------------------------
/*!
@brief	コンストラクタ
*/
//--------------------------------------------------------------------------------------
public function __construct($param_arr) {
	$this->param_arr = $param_arr;
	//親クラスのコンストラクタを呼ぶ
	parent::__construct();
}
//--------------------------------------------------------------------------------------
/*!
@brief	パラメータのチェック
@return	なし（エラーの場合はエラーフラグを立てる）
*/
//--------------------------------------------------------------------------------------
public function paramchk(){
	global $err_array;
	global $err_flag;
	if($this->param_arr['cntl_header_name'] == 'par' && $_POST['member_minor'] == 0 ){
		//保護者は未成年の時だけ必須
		return;
	}
	/// 名前の存在と空白チェック
	if(cutil_ex::chkset_err_field($err_array,"{$this->param_arr['cntl_header_name']}_name","{$this->param_arr['head']}名",'isset_nl')){
		$err_flag = 1;
	}
	/// 都道府県チェック
	if(cutil_ex::chkset_err_field($err_array,"{$this->param_arr['cntl_header_name']}_prefecture_id","{$this->param_arr['head']}都道府県",'isset_num_range',1,47)){
		$err_flag = 1;
	}
	/// 住所の存在と空白チェック
	if(cutil_ex::chkset_err_field($err_array,"{$this->param_arr['cntl_header_name']}_address","{$this->param_arr['head']}市区郡町村以下",'isset_nl')){
		$err_flag = 1;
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
@brief  POST変数のデフォルト値をセット
@return なし
*/
//--------------------------------------------------------------------------------------
public function post_default(){
	cutil::post_default("{$this->param_arr['cntl_header_name']}_prefecture_id",0);
	cutil::post_default("{$this->param_arr['cntl_header_name']}_name",'');
	cutil::post_default("{$this->param_arr['cntl_header_name']}_address",'');
}
//--------------------------------------------------------------------------------------
/*!
@brief	名前コントロールの取得
@return	名前コントロール
*/
//--------------------------------------------------------------------------------------
function get_name(){
	global $err_array;
	$ret_str = '';
	$tgt = new ctextbox("{$this->param_arr['cntl_header_name']}_name",
			$_POST["{$this->param_arr['cntl_header_name']}_name"],'size="70"');
	$ret_str = $tgt->get($_POST['func'] == 'conf');
	if(isset($err_array["{$this->param_arr['cntl_header_name']}_name"])){
		$ret_str .=  '<br /><span class="text-danger">' 
		. cutil::ret2br($err_array["{$this->param_arr['cntl_header_name']}_name"]) 
		. '</span>';
	}
	return $ret_str;
}

//--------------------------------------------------------------------------------------
/*!
@brief	都道府県プルダウンの取得
@return	都道府県プルダウン文字列
*/
//--------------------------------------------------------------------------------------
function get_prefecture_select(){
	global $err_array;
	//都道府県の一覧を取得
	$prefecture_obj = new cprefecture();
	$allcount = $prefecture_obj->get_all_count(false);
	$prefecture_rows = $prefecture_obj->get_all(false,0,$allcount);
	$tgt = new cselect("{$this->param_arr['cntl_header_name']}_prefecture_id");
	$tgt->add(0,'選択してください',$_POST["{$this->param_arr['cntl_header_name']}_prefecture_id"] == 0);
	foreach($prefecture_rows as $key => $val){
		$tgt->add($val['prefecture_id'],$val['prefecture_name'],
		$val['prefecture_id'] == $_POST["{$this->param_arr['cntl_header_name']}_prefecture_id"]);
	}
	$ret_str = $tgt->get($_POST['func'] == 'conf');
	if(isset($err_array["{$this->param_arr['cntl_header_name']}_prefecture_id"])){
		$ret_str .=  '<br /><span class="text-danger">' 
		. cutil::ret2br($err_array["{$this->param_arr['cntl_header_name']}_prefecture_id"]) 
		. '</span>';
	}
	return $ret_str;
}
//--------------------------------------------------------------------------------------
/*!
@brief	住所の取得
@return	住所文字列
*/
//--------------------------------------------------------------------------------------
function get_address(){
	global $err_array;
	$tgt = new ctextbox("{$this->param_arr['cntl_header_name']}_address",
			$_POST["{$this->param_arr['cntl_header_name']}_address"],'size="80"');
	$ret_str = $tgt->get($_POST['func'] == 'conf');
	if(isset($err_array["{$this->param_arr['cntl_header_name']}_address"])){
		$ret_str .=  '<br /><span class="text-danger">' 
		. cutil::ret2br($err_array["{$this->param_arr['cntl_header_name']}_address"]) 
		. '</span>';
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
	$name_str = "{$this->param_arr['head']}名";
	$prefec_str = "{$this->param_arr['head']}都道府県";
	$address_str = "{$this->param_arr['head']}市区郡町村以下";
//PHPブロック終了
?>
<tr>
<th class="text-center"><?= $name_str ?></th>
<td width="70%"><?= $this->get_name(); ?></td>
</tr>
<tr>
<th class="text-center"><?= $prefec_str ?></th>
<td width="70%"><?= $this->get_prefecture_select(); ?></td>
</tr>
<tr>
<th class="text-center"><?= $address_str ?></th>
<td width="70%"><?= $this->get_address(); ?></td>
</tr>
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



//--------------------------------------------------------------------------------------
///	管理者ビュー用ヘッダー
//--------------------------------------------------------------------------------------
class Viewheader extends cnode {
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
@brief	構築時の処理(継承して使用)
@return	なし
*/
//--------------------------------------------------------------------------------------
public function create(){
}
//--------------------------------------------------------------------------------------
/*!
@brief  表示(継承して使用)
@return なし
*/
//--------------------------------------------------------------------------------------
public function display(){
	$echo_str = <<< END_BLOCK

<!doctype html>
<html lang="ja">
	<head>
		<meta charset="utf-8">
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<title>聖地巡礼サイト管理者用ビュー</title>
		<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-9ndCyUaIbzAi2FUVXJi0CjmCapSmO7SnpJef0486qhLnuZ2cdeRhO02iuK6FUUVM" crossorigin="anonymous">
		<link rel="stylesheet" type="text/css" href="css/style.css">
	</head>
	<bodさくひんさくひん
<!-- 全体コンテナ　-->
	<div class="container-fluid p-0 m-0">
		<header class="py-1 border-dark border-bottom custom-header">
			<div class="MainHeader">
<div class="SiteIcon">
	<img src="images/Logo.png" alt="サイトアイコン">
</div>
<span style="color: #000;">このページはページビュー用です。</span>
</div>

	</header>
	</div>
	<div class="HeaderButton">
<li class="nav-item nav-link text-success">今月の人気</li>
<li class="nav-item nav-link text-success">人気の聖地</li>
<li class="nav-item nav-link text-success">今話題のアニメ</li>
<li class="nav-item nav-link text-success">今年のアニメ</li>
</div>

</body>
END_BLOCK;
	echo $echo_str;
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

//--------------------------------------------------------------------------------------
///	管理者ビュー用フッターノード(作品)
//--------------------------------------------------------------------------------------
class Viewfooter extends cnode {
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
@brief	構築時の処理(継承して使用)
@return	なし
*/
//--------------------------------------------------------------------------------------
public function create(){
}
//--------------------------------------------------------------------------------------
/*!
@brief  表示(継承して使用)
@return なし
*/
//--------------------------------------------------------------------------------------
public function display(){
	$echo_str = <<< END_BLOCK

<footer class="py-3 border-dark border-top">
<a class="nav-link text-center text-body-secondary" href="Creation_list.php">戻る</a>
	</footer>

</div>
<body>
<!-- /全体コンテナ　-->
<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" integrity="sha384-I7E8VVD/ismYTF4hNIPjVp/Zjvgyol6VFvRkX/vR+Vc4jQkC+hVqc2pM8ODewa9r" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.min.js" integrity="sha384-fbbOQedDUMZZ5KreZpsbe1LCZPVmfTnH7ois6mU1QK+m14rQ1l2bGBq41eYeM/fS" crossorigin="anonymous"></script>
<script src="js/scripts.js"></script>
</body>
</html>
END_BLOCK;
	echo $echo_str;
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

//--------------------------------------------------------------------------------------
///	管理者ビュー用フッターノード(聖地
//--------------------------------------------------------------------------------------
class ViewfooterSeiti extends cnode {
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
@brief	構築時の処理(継承して使用)
@return	なし
*/
//--------------------------------------------------------------------------------------
public function create(){
}
//--------------------------------------------------------------------------------------
/*!
@brief  表示(継承して使用)
@return なし
*/
//--------------------------------------------------------------------------------------
public function display(){
	$echo_str = <<< END_BLOCK

<footer class="py-3 border-dark border-top">
<a class="nav-link text-center text-body-secondary" href="HolyLand_list.php">戻る</a>
	</footer>

</div>
<body>
<!-- /全体コンテナ　-->
<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" integrity="sha384-I7E8VVD/ismYTF4hNIPjVp/Zjvgyol6VFvRkX/vR+Vc4jQkC+hVqc2pM8ODewa9r" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.min.js" integrity="sha384-fbbOQedDUMZZ5KreZpsbe1LCZPVmfTnH7ois6mU1QK+m14rQ1l2bGBq41eYeM/fS" crossorigin="anonymous"></script>
<script src="js/scripts.js"></script>
</body>
</html>
END_BLOCK;
	echo $echo_str;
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

