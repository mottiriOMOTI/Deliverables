<?php
/*!
@file index.php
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

<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ぼっち・ざ・ろっく！聖地巡礼まとめ</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="css/detail_style.css?v=20250715">
</head>
<body>

<main class="wrapper">

    <!-- ① ヒーロー画像 -->
    <div class="hero">
        <img src="images/Logo.png"    alt="ぼっち・ざ・ろっく！ロゴ">
        <img src="images/place/images.jpg"    alt="ぼっち・ざ・ろっく！メインビジュアル">
    </div>

    <!-- ② 作品紹介 -->
    <h2 class="section-title"><span>ぼっち・ざ・ろっく！とは</span></h2>
    <p>
        ここにアニメ『ぼっち・ざ・ろっく！』の概要やあらすじを記述します。<br>
        作品世界の魅力やファンの間で話題になったポイントなどを紹介してください。
    </p>

    <!-- ③ スポット一覧（タイムライン） -->
    <h2 class="section-title"><span>ぼっち・ざ・ろっくのおすすめスポット5選</span></h2>

    <ul class="timeline">
        <li>
            <div class="date">WK2021</div>
            <p>１話冒頭で登場する階段のシーン</p>
            <img class="thumb" src="images/Guest_User.png" alt="階段のシーン">
        </li>
        <li>
            <div class="date">WK2022</div>
            <p>ぼっちが学校帰りに立ち寄った公園</p>
            <img class="thumb" src="images/Guest_User.png" alt="公園のシーン">
        </li>
        <li>
            <div class="date">WK2023</div>
            <p>文化祭ライブ会場モデルになったライブハウス</p>
            <img class="thumb" src="images/Guest_User.png" alt="ライブハウス">
        </li>
        <li>
            <div class="date">WK2025</div>
            <p>結束バンドが練習しているスタジオ</p>
            <img class="thumb" src="images/Guest_User.png" alt="スタジオ">
        </li>
        <li>
            <div class="date">WK2026</div>
            <p>アニメ終盤に登場した商店街の入り口</p>
            <img class="thumb" src="images/Guest_User.png" alt="商店街">
        </li>
    </ul>

    <!-- ④ WK2021 詳細セクション -->
    <h2 class="section-title"><span>WK2021</span></h2>

    <div class="photo-list">
        <img src="images/Guest_User.png"  alt="階段全景">
        <img src="images/Guest_User.png"       alt="自動販売機">
        <img src="images/Guest_User.png" alt="カフェ外観">
        <img src="images/Guest_User.png" alt="商店街入口">
        <img src="images/Guest_User.png" alt="ライブハウス外観">
        <img src="images/Guest_User.png" alt="スタジオ内部">
    </div>

    <h3 class="box-label">ぼっち喫茶シーン</h3>

    <p>
        こちらは８話、下北沢の喫茶店をモデルにしたシーンで、結束バンドのメンバーが<br>
        打ち合わせを行う場所として使われています。ロケ地巡礼の際は近隣の迷惑にならないようお願いします。
    </p>

    <p class="box-label">アクセス情報</p>
    <div class="address">東京都渋谷区代沢◯丁目◯−◯−◯</div>

    <!-- ⑤ WK2022（空見出しだけ設置。必要に応じて追記） -->
    <h2 class="section-title"><span>WK2022</span></h2>

</main><!-- /.wrapper -->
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
//フッタ追加
$page_obj->add_child(cutil::create('cfooter'));
//構築時処理
$page_obj->create();
//ページ全体を表示
$page_obj->display();


?>
