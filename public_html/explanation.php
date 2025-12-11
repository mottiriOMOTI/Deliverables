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

<!-- コンテンツ -->
<link rel="stylesheet" href="css/yuta_style.css">
<main class = "main_explanation">

<h2 class="h2-1_explanation">サイト概要</h2>

<p class="p-1_explanation">
このサイトはアニメ、映画、ドラマなど感動を与えた口コミや名場面を知りたい人に向け作成されました。<br>
コロナ禍やインフルエンザの影響で劇場で作品を楽しむ機会が減る中、どこで視聴体験を得たかという情報共有が難しいと感じた背景があります。<br>
作品の紹介だけでなく、思い出したような場面・感動したセリフなどを共有することで、地域の人のおすすめが誰かにとって心に刺さる情報を提供します。<br>
作品の感想や名言を探す過程で偶然、より深く楽しむための第一歩として、ぜひサイトをご活用いただければ幸いです。
</p>

<h2 class="h2-2_explanation">当サイトの使い方</h2>

<section class="section_explanation" >
<h3 class="h3_explanation">会員登録</h3>
<div class="div_explanation">
	<img src="https://img.icons8.com/ios-filled/50/000000/add-user-group-man-man.png" alt="会員登録アイコン" style="width: 48px; margin-right: 16px;">
	<p style="font-size: 16px;">初めてご利用の方はこちらから会員登録を行ってください。<br>
	会員登録をされるとマイページを管理できて、〇〇〇の利用ができます。</p>
</div>
</section>

<section class="section_explanation >style="font-size: 20px;">作品検索、マイページ</h3>
<div class="div_explanation">
	<img src="https://img.icons8.com/ios-filled/50/000000/search--v1.png" alt="検索アイコン" style="width: 48px; margin-right: 16px;">
	<p style="font-size: 16px;">検索バーにキーワードを入力して、お好みの作品を見つけてください。<br>
	詳しくセレクトしたい場合はさらに多彩な項目を選べる「マイページ」をご活用ください。<br>
	検索したお気に入り作品をマイページに保存して後で見返す際に便利です。</p>
</div>
</section>

<section class="section_explanation" >
<h3 class="h3_explanation">作品登録</h3>
<div class="div_explanation">
	<img src="https://img.icons8.com/ios-filled/50/000000/add-file.png" alt="作品登録アイコン" style="width: 48px; margin-right: 16px;">
	<p style="font-size: 16px;">好きな作品がない場合、ユーザーが登録することができます。<br>
	審査は必要ですが、サイト運営側に通知され追加されていきます。</p>
</div>
</section>

</main>
<!-- コンテンツ -->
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
