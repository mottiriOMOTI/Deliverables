<?php
/*!
@file Ranking.php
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

public function get_ranking_data() {
    global $DB_PDO;

    $sql = "
        SELECT 
            p.prefecture_name,
            h.Holyland_id,
            h.Holyland_name,
            h.Holyland_picture_path,
            c.Creation_name,
            COUNT(r.member_id) AS like_count
        FROM Holyland h
        JOIN prefecture p ON h.Holyland_prefecture = p.prefecture_id
        LEFT JOIN Rank_match_Holyland r ON h.Holyland_id = r.Holyland_id
        LEFT JOIN Creation c ON h.Holyland_Creation_id = c.Creation_id
        GROUP BY p.prefecture_id, h.Holyland_id
        ORDER BY p.prefecture_id, like_count DESC
    ";

    $stmt = $DB_PDO->prepare($sql);
    $stmt->execute();

    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $rankings = [];
    foreach ($result as $row) {
        $pref_name = $row['prefecture_name'];
        if (!isset($rankings[$pref_name])) {
            $rankings[$pref_name] = [];
        }
        $rankings[$pref_name][] = $row;
    }

    return $rankings;
}


//--------------------------------------------------------------------------------------
/*!
@brief  表示(継承して使用)
@return なし
*/
//--------------------------------------------------------------------------------------
public function display() {
    global $DB_PDO;

    $ranking_data = $this->get_ranking_data();

    echo <<<HTML
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>聖地ランキング</title>
<link rel="stylesheet" href="css/haga_style.css">
<link rel="stylesheet" href="css/style.css">
<style>
.ranking-section-sacred {
    padding: 20px;
    max-width: 1100px;
    margin: 0 auto;
}
.prefecture-title {
    margin-top: 30px;
    font-size: 1.5rem;
    font-weight: bold;
    border-left: 5px solid #ff9900;
    padding-left: 10px;
}
.ranking-group {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    margin-top: 15px;
}
.ranking-item-sacred {
    flex: 1 1 calc(33.333% - 10px);
    min-width: 250px;
    max-width: 350px;
    height: 150px;
    border-radius: 12px;
    overflow: hidden;
    text-decoration: none;
    color: #333; /* 通常の文字色は黒寄り */
    background: #d9f0d9;  /* 淡い黄緑（薄いグリーン） */
    transition: transform 0.3s, box-shadow 0.3s, color 0.3s;
    display: flex;
    box-shadow: 0 4px 8px rgba(0,0,0,0.1); /* 柔らかい影 */
}
.ranking-item-sacred:hover {
    transform: scale(1.03);
    box-shadow: 0 5px 15px rgb(201, 255, 202);
    text-decoration: none;
    color: #333 !important; /* ホバー時も文字色黒 */
}
.left-img {
    width: 50%;
    height: 100%;
    background: #222;
    display: flex;
    align-items: center;
    justify-content: center;
}
.left-img img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
}
.right-content {
    width: 50%;
    padding: 10px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}
.rank-number-sacred {
    font-size: 1.2rem;
    font-weight: bold;
    color: #ffcc00;
    -webkit-text-stroke: 1px black;
    text-stroke: 1px black;
}
.anime-title-sacred {
    font-size: 1rem;
    font-weight: bold;
    color: #000 !important; /* 作品名は常に黒 */
}
.like-info {
    font-size: 14px;
    color: #F6DA26 !important; /* いいね数は黄色系 */
    -webkit-text-stroke: 1px black;
    text-stroke: 1px black;
    margin-top: 3px;
}
.creation-name {
    font-size: 12px;
    color: #333 !important; /* 作品名補助も黒 */
    margin-top: 2px;
}
@media (max-width: 768px) {
    .ranking-item-sacred {
        flex: 1 1 100%;
    }
}

</style>
</head>
<body class="sacred-place">

<div class="ranking-section-sacred">
<h2 class="ranking-section-sacred-line">聖地ランキング</h2>
HTML;

    foreach ($ranking_data as $prefecture => $places) {
        echo "<h3 class='prefecture-title'>{$prefecture}</h3>";
        echo "<div class='ranking-group'>";

        $rank = 1;
        foreach ($places as $place) {
            $img = !empty($place['Holyland_picture_path']) 
                ? '/~j2025d/admin/' . htmlspecialchars($place['Holyland_picture_path']) 
                : 'images/place/Sample1.png';

            $name = htmlspecialchars($place['Holyland_name']);
            $like_count = (int)$place['like_count'];
            $creation_name = htmlspecialchars($place['Creation_name'] ?? '（作品不明）');

            $link = "Holyland_Page.php?hid=" . $place['Holyland_id'];

            echo <<<HTML
<a href="{$link}" class="ranking-item-sacred">
    <div class="left-img">
        <img src="{$img}" alt="{$name}">
    </div>
    <div class="right-content">
        <div class="rank-number-sacred">{$rank}位</div>
        <div class="anime-title-sacred">{$name}</div>
        <div class="like-info">★{$like_count}</div>
        <div class="creation-name">（{$creation_name}）</div>
    </div>
</a>
HTML;
            $rank++;
        }

        echo "</div>";
    }

    echo <<<HTML
</div>
</body>
</html>
HTML;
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
