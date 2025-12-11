<?php
/*!
@file User_top.php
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

$animeList = [
["title" => "アバカトン", "image" => "https://via.placeholder.com/100"],
["title" => "アバカトン これはあかん武道", "image" => "https://via.placeholder.com/100"],
["title" => "トラもん", "image" => "https://via.placeholder.com/100"],
["title" => "はなマル", "image" => "https://via.placeholder.com/100"],
["title" => "エビくしゅん", "image" => "https://via.placeholder.com/100"],
["title" => "しんくんとしろ", "image" => "https://via.placeholder.com/100"],
["title" => "アバカとんの大冒険", "image" => "https://via.placeholder.com/100"],
["title" => "運命のアニメ", "image" => "https://via.placeholder.com/100"],
["title" => "赤ずきん番長", "image" => "https://via.placeholder.com/100"],
["title" => "アバカトン戦隊", "image" => "https://via.placeholder.com/100"],
["title" => "お笑いアニメ大全集", "image" => "https://via.placeholder.com/100"],
["title" => "勇者とバロックの神話", "image" => "https://via.placeholder.com/100"],
["title" => "アバカトンギャラクシー", "image" => "https://via.placeholder.com/100"]
];

$echo_str = <<< END_BLOCK


<!-- コンテンツ　-->

<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>検索結果 - アニメ検索</title>
<style>
body {

font-family: sans-serif;
background-color: #fff8e1;
}
.logo {
height: 40px;
margin-right: 20px;
}

.user-icon {
width: 32px;
height: 32px;
border-radius: 50%;
overflow: hidden;
border: 2px solid red;
}

.user-icon img {
width: 100%;
height: 100%;
object-fit: cover;
}

h1 {
text-align: center;
margin-top: 20px;
}
.count {
text-align: center;
margin-bottom: 20px;
}
.anime-list {
display: grid;
grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
gap: 20px;
padding: 0 20px 40px;
justify-items: center;
}

.anime-item {
display: flex;
flex-direction: column;
align-items: flex-start;
background-color: white;
padding: 10px;
border: 1px solid #ccc;
border-radius: 12px;
box-shadow: 2px 2px 5px rgba(0, 0, 0, 0.1);
width: 100%;
max-width: 400px;
}

.anime-item img {
width: 100%;
height: auto;
border-radius: 8px;
margin-bottom: 10px;
}

.anime-title {
font-weight: bold;
font-size: 16px;
margin-left: 5px;
}

footer {
bottom: 0;
width: 100%;
text-align: center;
padding: 15px;
background-color: #a7d3f5;
}

</style>
</head>
<body>

<!-- 検索結果 -->

<!-- メインコンテンツ -->
<main>
<h1>検索結果</h1>
<div class="count">ヒット数：<?= count($animeList) ?>件</div>
<div class="anime-list">
<?php foreach ($animeList as $anime): ?>
<?php endforeach; ?>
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
//フッタ追加
$page_obj->add_child(cutil::create('cfooter'));
//構築時処理
$page_obj->create();
//ページ全体を表示
$page_obj->display();
?>

