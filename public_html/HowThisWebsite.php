<?php
/*!
@file HowThisWebsite.php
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


  $echo_str = <<< END_BLOCK

<!-- コンテンツ　-->

<body>

$carousel_html

<div class="PageText">
	<h5>このサイトについて</h5>
</div>
<div class="HowWebsite">

<!-- ここに大きい画像を中央表示 -->
  <div style="text-align: center; margin: 40px 0;">
    <img src="images/place/Sample1.png" alt="紹介画像" style="max-width: 90%; max-height: 600px; border-radius: 10px; box-shadow: 0 0 15px rgba(0,0,0,0.3);">
  </div>

<h4>「アニメの聖地を色んな人に訪れてほしい」</h4>
<h2>
そんな代表の想いを込めて当サイトは創立されました。作品の題材となった舞台の経済・知名度に貢献できると思っています。
</h2>
</div>

<!-- Bootstrap JS 読み込み（headの下かbodyの末尾に） -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
<!-- /コンテンツ　-->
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
//フッタ追加
$page_obj->add_child(cutil::create('cfooter'));
//構築時処理
$page_obj->create();
//ページ全体を表示
$page_obj->display();


?>
