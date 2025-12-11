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

<!-- コンテンツ　-->

<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ぼっち・ざ・ろっく！聖地巡礼まとめ</title>

<!-- ─── CSS ─────────────────────────────────────── -->
<style>
/* --- ベースリセット --- */
*, *::before, *::after{box-sizing:border-box;margin:0;padding:0;}

/* --- 全体背景・フォント --- */
body{
    font-family:'Yu Gothic','Hiragino Kaku Gothic ProN',Meiryo,sans-serif;
    line-height:1.7;
        margin:0 auto;    /* 左右中央寄せ     */
    background:#fff;
    color:#222;
}


/* --- 白いメインカード --- */
.wrapper{
    max-width:720px;
    margin:0 auto;
    background:#fff;
    padding:40px 40px 80px;
}

/* --- ヒーロー画像２枚並び --- */
.hero{
    display:flex;
    gap:8px;
    justify-content:center;
    margin-bottom:40px;
}
.hero img{
    width:48%;
    height:auto;
    object-fit:cover;
    border:1px solid #ddd;
}

/* --- セクション見出し（黒ブロック＋細線） --- */
.section-title{
    position:relative;
    font-size:1.4rem;
    font-weight:bold;
    text-align:center;
    margin:60px 0 30px;
}
.section-title::before{          /* 黒ブロック */
    content:'';
    position:absolute;
    left:0;top:50%;
    width:6px;height:24px;
    background:#000;
    transform:translateY(-50%);
}
.section-title::after{           /* 横線 */
    content:'';
    position:absolute;
    left:14px;right:0;
    top:50%;
    height:2px;
    background:#999;
    transform:translateY(-50%);
}
.section-title span{             /* 文字を横線の上に置く */
    position:relative;
    background:#fff;
    padding:0 16px;
    z-index:1;
}

/* --- タイムライン --- */
.timeline{
    list-style:none;
    border-left:2px solid #aaa;
    margin-left:40px;
    padding-left:30px;
}
.timeline li{
    position:relative;
    margin-bottom:54px;
}
.timeline li::before{            /* 横棒 */
    content:'';
    position:absolute;
    left:-32px;top:6px;
    width:12px;height:2px;
    background:#aaa;
}
.timeline .date{
    font-weight:bold;
    margin-bottom:4px;
}
.timeline .thumb{
    width:180px;
    height:auto;
    border:1px solid #ddd;
    display:block;
    margin-top:8px;
}

/* --- 写真３枚縦並び --- */
.photo-list{
    display:flex;
    flex-direction:column;
    gap:32px;
    margin:0 0 40px;
    align-items:center;
}
.photo-list img{
    width:100%;
    max-width:480px;
    height:auto;
    border:1px solid #ddd;
}

/* --- 水色枠のラベル／ボタン風 --- */
.box-label{
    display:inline-block;
    border:3px solid #84d8ff;
    padding:6px 12px;
    margin:10px 0 25px;
    font-weight:bold;
    font-size:0.9rem;
    background:#e1f7ff;
}

/* --- アクセス用アドレス枠 --- */
.address{
    border:2px solid #84d8ff;
    padding:12px;
    margin:20px 0 60px;
    text-align:center;
    font-weight:bold;
    font-size:0.95rem;
}

/* --- 汎用段落マージン --- */
p{margin-bottom:1em;}

/* --- レスポンシブ調整 --- */
@media(max-width:600px){
    .wrapper{padding:24px 18px;}
    .hero{flex-direction:column;}
    .hero img{width:100%;}
    .timeline{margin-left:20px;padding-left:20px;}
    .timeline .thumb{width:100%;}
}
</style>
<!-- ───────────────────────────────────────── -->
</head>
<body>

<main class="wrapper">

    <!-- ①　ヒーロー画像 -->
    <div class="hero">
        <img src="assets/bocchi_logo.jpg"    alt="ぼっち・ざ・ろっく！ロゴ">
        <img src="assets/bocchi_main.jpg"    alt="ぼっち・ざ・ろっく！メインビジュアル">
    </div>

    <!-- ②　作品紹介 -->
    <h2 class="section-title"><span>ぼっち・ざ・ろっく！とは</span></h2>
    <p>
        ここにアニメ『ぼっち・ざ・ろっく！』の概要やあらすじを記述します。<br>
        作品世界の魅力やファンの間で話題になったポイントなどを紹介してください。
    </p>

    <!-- ③　スポット一覧（タイムライン） -->
    <h2 class="section-title"><span>ぼっち・ざ・ろっくのスポット</span></h2>

    <ul class="timeline">
        <li>
            <div class="date">WK2021</div>
            <p>１話冒頭で登場する階段のシーン</p>
            <img class="thumb" src="assets/spot_stairs.jpg" alt="階段のシーン">
        </li>
        <li>
            <div class="date">WK2022</div>
            <p>ぼっちが学校帰りに立ち寄った公園</p>
            <img class="thumb" src="assets/spot_park.jpg" alt="公園のシーン">
        </li>
        <li>
            <div class="date">WK2023</div>
            <p>文化祭ライブ会場モデルになったライブハウス</p>
            <img class="thumb" src="assets/spot_livehouse.jpg" alt="ライブハウス">
        </li>
        <li>
            <div class="date">WK2025</div>
            <p>結束バンドが練習しているスタジオ</p>
            <img class="thumb" src="assets/spot_studio.jpg" alt="スタジオ">
        </li>
        <li>
            <div class="date">WK2026</div>
            <p>アニメ終盤に登場した商店街の入り口</p>
            <img class="thumb" src="assets/spot_shotengai.jpg" alt="商店街">
        </li>
    </ul>

    <!-- ④　WK2021 詳細セクション -->
    <h2 class="section-title"><span>WK2021</span></h2>

    <div class="photo-list">
        <img src="assets/wk2021_stairs_large.jpg"  alt="階段全景">
        <img src="assets/wk2021_vending.jpg"       alt="自動販売機">
        <img src="assets/wk2021_cafe.jpg"          alt="カフェ外観">
    </div>

    <h3 class="box-label">ぼっち喫茶シーン</h3>

    <p>
        こちらは８話、下北沢の喫茶店をモデルにしたシーンで、結束バンドのメンバーが<br>
        打ち合わせを行う場所として使われています。ロケ地巡礼の際は近隣の迷惑にならないようお願いします。
    </p>

    <p class="box-label">アクセス情報</p>
    <div class="address">東京都渋谷区代沢◯丁目◯−◯−◯</div>

    <!-- ⑤　WK2022（空見出しだけ設置。必要に応じて追記） -->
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
