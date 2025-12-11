<?php
/*!
@file index.php
@brief メインメニュー
@copyright Copyright (c) 2024 Yamanoi Yasushi.
*/

// ライブラリをインクルード
require_once("common/libs.php");

// 本体ノード定義
class cmain_node extends cnode {
  public function __construct() {
    parent::__construct();
  }

  public function create() {}

  public function display(){
    global $DB_PDO;

    // Creationテーブルからランダムに5件取得
    $sql = "SELECT Creation_id, Creation_MainPicture_path, Creation_name FROM Creation ORDER BY RAND() LIMIT 5";
    $stmt = $DB_PDO->prepare($sql);
    $stmt->execute();
    $creations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    ob_start();
    echo '<div id="topCarousel" class="carousel slide mb-4" data-bs-ride="carousel">';

    // インジケーター生成
    echo '<div class="carousel-indicators">';
    foreach ($creations as $index => $_) {
        $active = ($index === 0) ? 'class="active"' : '';
        echo '<button type="button" data-bs-target="#topCarousel" data-bs-slide-to="' . $index . '" ' . $active . ' aria-label="スライド' . ($index + 1) . '"></button>';
    }
    echo '</div>';

    // スライドアイテム生成
    echo '<div class="carousel-inner">';
    $active = 'active';
    foreach ($creations as $c) {
        $imgPath = 'admin/' . htmlspecialchars($c['Creation_MainPicture_path']);
        $name = htmlspecialchars($c['Creation_name']);
        $id = (int)$c['Creation_id'];

        echo '<div class="carousel-item ' . $active . '">';
        echo '<a href="Creation_Page.php?cid=' . $id . '">';
        echo '<img src="' . $imgPath . '" class="d-block w-100" alt="' . $name . '">';
        echo '</a>';
        echo '</div>';
        $active = '';
    }
    echo '</div>';

    // ナビゲーションボタン
    echo '<button class="carousel-control-prev" type="button" data-bs-target="#topCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">前へ</span>
          </button>';
    echo '<button class="carousel-control-next" type="button" data-bs-target="#topCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">次へ</span>
          </button>';

    echo '</div>';
    $carousel_html = ob_get_clean();

    // ニュース取得
    $news_obj = new cnews();
    $news_list = $news_obj->get_all(false, 0, 10); // debug=false、最新10件取得

    // ニュースHTML作成
    $news_html = '';
    foreach ($news_list as $news) {
      $date = htmlspecialchars($news['News_data']);
      $header = htmlspecialchars($news['News_header']);
      $id = (int)$news['News_id'];

      $news_html .= '<div class="news-item">';
      $news_html .= '<span class="news-date">' . $date . '</span>';
      $news_html .= '<span class="news-content">';
      $news_html .= '<a href="News_Page.php?nid=' . $id . '" class="custom-link" target="_blank" rel="noopener noreferrer">';
      $news_html .= $header;
      $news_html .= '</a>';
      $news_html .= '</span>';
      $news_html .= '</div>';
    }

    $echo_str = <<<END_BLOCK
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>聖地巡礼サイト</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css?v=20250715">
  <link rel="stylesheet" href="css/koba_style.css?v=20250715">
</head>
<body>

$carousel_html

<div class="news-section">
  <div class="news-title"><span>N</span>EWS</div>
  <div class="news-background">NEWS</div>
  <div class="news-container" id="newsContainer">
    $news_html
  </div>
</div>

<div class="sections-wrapper">
  <a href="explanation.php" class="content-area about-tab">
    <div class="content-inner">
      <img src="images/about.png" alt="説明アイコン" class="character-image">
      <div class="content-text">
        <p class="content-area_title">ABOUT</p>
        <p class="content-area_desc">「巡レポ」について</p>
        <div class="content-arrow"></div>
      </div>
    </div>
  </a>

  <a href="HolyLand_sort.php" class="content-area place-tab">
    <div class="content-inner">
      <img src="images/place.png" alt="聖地紹介ページ画像" class="character-image">
      <div class="content-text">
        <p class="content-area_title">PLACE</p>
        <p class="content-area_desc">聖地一覧</p>
        <div class="content-arrow"></div>
      </div>
    </div>
  </a>

  <a href="Ranking.php" class="content-area rank-tab">
    <div class="content-inner">
      <img src="images/rank.png"  alt="ランクページ画像" class="character-image">
      <div class="content-text">
        <p class="content-area_title">RANK</p>
        <p class="content-area_desc">ランキング</p>
        <div class="content-arrow"></div>
      </div>
    </div>
  </a>

  <a href="Creation_sort.php" class="content-area inplace-tab">
    <div class="content-inner">
      <img src="images/inplace.png" alt="作品詳細ページ画像" class="character-image">
      <div class="content-text">
        <p class="content-area_title">INPLACE</p>
        <p class="content-area_desc">作品一覧</p>
        <div class="content-arrow"></div>
      </div>
    </div>
  </a>

  <a href="mypage.php" class="content-area mypage-tab">
    <div class="content-inner">
      <img src="images/mypage.png" alt="マイページ画像" class="character-image">
      <div class="content-text">
        <p class="content-area_title">MYPAGE</p>
        <p class="content-area_desc">マイページ</p>
        <div class="content-arrow"></div>
      </div>
    </div>
  </a>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
  const newsContainer = document.getElementById('newsContainer');
  let isScrolling = false;
  newsContainer.addEventListener('scroll', function() {
    if (!isScrolling) {
      this.style.scrollBehavior = 'smooth';
      isScrolling = true;
      setTimeout(() => isScrolling = false, 150);
    }
  });
</script>

</body>
</html>
END_BLOCK;

    echo $echo_str;
  }

  public function __destruct() {
    parent::__destruct();
  }
}

$page_obj = new cnode();
$page_obj->add_child(cutil::create('cheader'));
$page_obj->add_child(cutil::create('cmain_node'));
$page_obj->add_child(cutil::create('cfooter'));
$page_obj->create();
$page_obj->display();
?>
