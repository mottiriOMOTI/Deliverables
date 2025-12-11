<?php
/*!
@file Login.php
@brief メインメニュー
@copyright Copyright (c) 2024 Yamanoi Yasushi.
*/

//ライブラリをインクルード
require_once("common/libs.php");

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

$echo_str = <<<"END_BLOCK"
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>聖地登録</title>

<style>
/* 全体設定 ------------- */
body{
	margin:0;
	font-family:"Helvetica Neue", Arial,
					"Hiragino Kaku Gothic ProN", Meiryo, sans-serif;
	background:#cce2ff;            /* ヘッダーと同系色 */
}

/* ヘッダー分の余白を考慮した中央寄せ */
.main{
	min-height:100vh;
	display:flex;
	justify-content:center;
	align-items:flex-start;
}

/* フォーム枠 ------------- */
.form-wrapper{
	width:480px;
	background:#dedede;
	padding:40px 60px;
	box-sizing:border-box;
	border-radius:4px;
	box-shadow:0 0 8px rgba(0,0,0,.1);
	text-align:center;
}
.form-wrapper h1{
	font-size:24px;
	margin:0 0 4px;
}
.form-wrapper .note{
	font-size:12px;
	margin-bottom:24px;
	color:#333;
}

/* インプット共通 ---------- */
.form-wrapper input[type="text"],
.form-wrapper input[type="file"],
.form-wrapper textarea{
	width:100%;
	padding:10px;
	font-size:14px;
	border:1px solid #ccc;
	border-radius:2px;
	box-sizing:border-box;
	margin-bottom:16px;
}
.form-wrapper input[type="file"]{
	background:#c8fff0;            /* 画像と同じ薄緑 */
}
.form-wrapper textarea{
	resize:vertical;
	height:80px;
}

/* ラベル＆チェック ----------- */
.form-wrapper label{
	display:block;
	text-align:left;
	font-size:14px;
	margin-bottom:6px;
}
.form-wrapper .terms{
	display:flex;
	align-items:center;
	gap:6px;
	margin-bottom:24px;
	font-size:14px;
	justify-content:flex-start;
}
.form-wrapper .terms span{
	color:#f00;
}

/* ボタン ------------------- */
.form-wrapper button{
	width:96px;
	padding:10px 0;
	font-size:14px;
	border:none;
	border-radius:2px;
	background:#fff;
	cursor:pointer;
	transition:background .2s;
}
.form-wrapper button:hover{
	background:#f0f0f0;
}
</style>
</head>

<body>
<main class="main">
<div class="form-wrapper">
<h1>聖地登録</h1>
<p class="note">※確認次第、聖地を追加させていただきます</p>

<form action="confirm.php" method="post" enctype="multipart/form-data">
	<label for="work">作品名</label>
	<input type="text" id="work" name="work" placeholder="作品名" required>

	<label for="location">場所</label>
	<input type="text" id="location" name="location" placeholder="場所" required>

	<label for="address">住所</label>
	<input type="text" id="address" name="address" placeholder="住所" required>

	<label for="photo">写真を添付する場合</label>
	<input type="file" id="photo" name="photo">

	<label for="description">簡単な説明 <span style="font-size:12px;">※教えてください</span></label>
	<textarea id="description" name="description"
				placeholder="簡単な説明を入力してください"></textarea>

	<div class="terms">
		<input type="checkbox" id="agree" name="agree" required>
		<label for="agree"><a href="policy.html">利用規約<span>※</span></label>
	</div>

	<button type="submit">確認</button>
</form>
</div>
</main>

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

//ページを作成
$page_obj = new cnode();
//ヘッダ追加
$page_obj->add_child(cutil::create('cheader'));
//本体追加
$page_obj->add_child(cutil::create('cmain_node'));
//構築時処理
$page_obj->create();
//ページ全体を表示
$page_obj->display();
?>
