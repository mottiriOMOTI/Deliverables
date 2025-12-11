<?php
/*!
@file User_top.php
@brief メインメニュー
@copyright Copyright (c) 2024 Yamanoi Yasushi.
*/

// ライブラリをインクルード
require_once("common/libs.php");

class cmain_node extends cnode {
    public function __construct() {
        parent::__construct();
    }

    public function create() {
    }

    // ジャンルごとのランキング取得（Tug_id指定・件数指定）
    private function getGenreRanking($tug_id, $limit = 5) {
        global $DB_PDO;

        $result = [];
        try {
            $sql = "
                SELECT 
                    c.Creation_id,
                    c.Creation_name AS title, 
                    c.Creation_MainPicture_path AS image, 
                    COUNT(r.member_id) AS like_count
                FROM 
                    Creation_Tug_match t
                INNER JOIN 
                    Creation c ON t.Creation_id = c.Creation_id
                LEFT JOIN 
                    Rank_match r ON t.Creation_id = r.Creation_id
                WHERE 
                    t.Tug_id = :tug_id
                GROUP BY 
                    c.Creation_id
                ORDER BY 
                    like_count DESC
                LIMIT :limit
            ";
            $stmt = $DB_PDO->prepare($sql);
            $stmt->bindValue(':tug_id', $tug_id, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $rank = 1;
            foreach ($rows as $row) {
                $image_path = $row['image'] ? '/~j2025d/admin/' . $row['image'] : 'img/noimage.jpg';
                $result[] = [
                    "id" => $row['Creation_id'],
                    "title" => $row['title'],
                    "image" => $image_path,
                    "like_count" => $row['like_count'],
                    "rank" => $rank++
                ];
            }
        } catch (Exception $e) {
            echo '<p class="text-danger">データベースエラーが発生しました。</p>';
        }

        return $result;
    }

    public function display() {
        // 必要ならここで追加URLパラメータを定義
        $urlparam = ''; // 例: '&foo=bar' のように付けたい場合にセット

        // それぞれのジャンルデータを関数で取得
        $fantasy_data = $this->getGenreRanking(1);
        $action_data = $this->getGenreRanking(6);
        $sports_data = $this->getGenreRanking(8);

        // ----------------------
        // ジャンル別データ
        // ----------------------
        $data = [
            "ファンタジー" => $fantasy_data,
            "アクション" => $action_data,
            "スポーツ" => $sports_data
        ];

       
        // ----------------------
        // HTML表示
        // ----------------------
        echo <<<HTML
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>アニメジャンルの人気ランキング</title>
<style>
body {
    font-family: "Arial", sans-serif;
    background: #eee;
}
h2 {
    background: white;
    padding: 5px;
    border-left: 5px solid red;
    font-size: 20px;
    color: #d00;
    margin-bottom: 20px;
}
section.genre-section {
    margin-bottom: 40px;
}
.cards {
    display: flex;
    gap: 10px;
    overflow-x: auto;
    padding-bottom: 10px;
}
.card {
    width: 140px; /* 幅を少し広げてもOK */
    background: white;
    border-radius: 10px;
    overflow: hidden;
    text-align: center;
    font-size: 14px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.card a {
    display: block;
    color: inherit;
    text-decoration: none;
}

.card img {
    width: 100%;
    height: 140px; /* 正方形に固定 */
    object-fit: cover; /* トリミングして中央表示 */
    display: block;
    background: #ddd; /* 画像がない時の背景色 */
}

.card p {
    margin: 5px 0;
}
</style>

</head>
<body>
<main>
<h2>ジャンル別ランキング</h2>
HTML;

        // ジャンル別の出力
        foreach ($data as $genre => $animes) {
            echo "<section class='genre-section'>";
            echo "<h3 style='margin-left: 10px; font-size: 16px; color: #333;'>{$genre}</h3>";
            echo "<div class='cards'>";
            foreach ($animes as $anime) {
                $link = "Creation_Page.php?cid=" . urlencode($anime['id']) . $urlparam;
                echo "<div class='card'>";
                echo "<a href='{$link}'>";
                echo "<img src='{$anime['image']}' alt='{$anime['title']}'>";
                echo "<p>{$anime['rank']}位</p>";
                echo "<p>{$anime['title']} <span style='color:#ff5555;'>♥ {$anime['like_count']}</span></p>";
                echo "</a>";
                echo "</div>";
            }
            echo "</div>";
            echo "</section>";
        }

        echo "</main></body></html>";

                // ----------------------
        // Tug選択フォーム表示
        // ----------------------
        global $DB_PDO;

        try {
            $sql = "SELECT Tug_id, Tug_name FROM Tug";
            $stmt = $DB_PDO->query($sql);
            $tugs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            echo '<p class="text-danger">Tugデータの取得に失敗しました。</p>';
            $tugs = [];
        }

        echo "<hr>";
        echo "<h2>タグ別ランキングを表示</h2>";
        echo "<form method='GET'>";
        echo "<select name='tug_id'>";
        foreach ($tugs as $tug) {
            $selected = (isset($_GET['tug_id']) && $_GET['tug_id'] == $tug['Tug_id']) ? "selected" : "";
            echo "<option value='{$tug['Tug_id']}' {$selected}>{$tug['Tug_name']}</option>";
        }
        echo "</select>";
        echo "<input type='submit' value='表示'>";
        echo "</form>";

        // ----------------------
        // 選択されたTug_idでランキング表示
        // ----------------------
        if (isset($_GET['tug_id'])) {
            $selected_tug_id = intval($_GET['tug_id']);
            $rank_data = $this->getGenreRanking($selected_tug_id, 5);

            if (count($rank_data) === 0) {
                echo "<p>選択されたタグの作品はありません。</p>";
            } else {
                echo "<h3 style='margin-top:20px;'>「{$tugs[array_search($selected_tug_id, array_column($tugs, 'Tug_id'))]['Tug_name']}」のランキング</h3>";
                echo "<div class='cards'>";
                foreach ($rank_data as $anime) {
                    $link = "Creation_Page.php?cid=" . urlencode($anime['id']);
                    echo "<div class='card'>";
                    echo "<a href='{$link}'>";
                    echo "<img src='{$anime['image']}' alt='{$anime['title']}'>";
                    echo "<p>{$anime['rank']}位</p>";
                    echo "<p>{$anime['title']} <span style='color:#ff5555;'>♥ {$anime['like_count']}</span></p>";
                    echo "</a>";
                    echo "</div>";
                }
                echo "</div>";
            }
        }
        echo "<div style='margin-bottom:100px;'></div>";

    }

    public function __destruct() {
        parent::__destruct();
    }
}

// ページ生成
$page_obj = new cnode();
$page_obj->add_child(cutil::create('cheader'));
$page_obj->add_child(cutil::create('cmain_node'));
$page_obj->add_child(cutil::create('cfooter'));
$page_obj->create();
$page_obj->display();
?>
