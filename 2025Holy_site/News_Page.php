<?php
/*!
@file News_Page.php
@brief ニュース表示（見出し・本文・日付のみ）- 改善版
*/

require_once("common/libs.php");

$News_id = 0;
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

class cmain_node extends cnode {

    public function __construct() {
        parent::__construct();
        global $News_id;

        if (isset($_GET['nid']) && cutil::is_number($_GET['nid']) && $_GET['nid'] > 0) {
            $News_id = $_GET['nid'];
        }
    }

    public function execute() {
        global $News_id;

        if ($News_id > 0) {
            $news_obj = new cnews();
            $_POST = $news_obj->get_tgt(false, $News_id);

            if (!cutil::array_chk($_POST)) {
                echo "該当するニュースが存在しません。";
                exit();
            }
        } else {
            echo "ニュースIDが指定されていません。";
            exit();
        }
    }

    public function display() {
        $header = htmlspecialchars($_POST['News_header'] ?? '');
        $content = nl2br(htmlspecialchars($_POST['News_content'] ?? ''));
        $date = htmlspecialchars($_POST['News_data'] ?? '');
?>
<style>
    .news-container {
        max-width: 800px;
        margin: 0 auto;
        padding: 20px;
        background: #ffffff;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        margin-top: 30px;
        margin-bottom: 30px;
    }

    .news-header {
        text-align: center;
        margin-bottom: 30px;
        padding-bottom: 20px;
        border-bottom: 2px solid #e9ecef;
    }

    .news-title {
        font-size: 2.2rem;
        font-weight: 700;
        color: #2c3e50;
        margin-bottom: 15px;
        line-height: 1.3;
    }

    .news-date {
        color: #6c757d;
        font-size: 1rem;
        font-weight: 500;
        padding: 8px 16px;
        background: #f8f9fa;
        border-radius: 20px;
        display: inline-block;
    }

    .news-content {
        font-size: 1.1rem;
        line-height: 1.8;
        color: #495057;
        margin-bottom: 40px;
        text-align: justify;
        padding: 20px 0;
    }

    .news-content p {
        margin-bottom: 1.5rem;
    }

    .back-button-container {
        text-align: center;
        padding-top: 20px;
        border-top: 1px solid #e9ecef;
    }

    .back-button {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border: none;
        color: white;
        padding: 12px 30px;
        font-size: 1rem;
        font-weight: 600;
        border-radius: 25px;
        text-decoration: none;
        display: inline-block;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
    }

    .back-button:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 25px rgba(102, 126, 234, 0.4);
        color: white;
        text-decoration: none;
    }

    .back-button:active {
        transform: translateY(0);
    }

    /* レスポンシブデザイン */
    @media (max-width: 768px) {
        .news-container {
            margin: 15px;
            padding: 15px;
            border-radius: 8px;
        }

        .news-title {
            font-size: 1.8rem;
        }

        .news-content {
            font-size: 1rem;
            line-height: 1.7;
        }

        .back-button {
            padding: 10px 25px;
            font-size: 0.9rem;
        }
    }

    @media (max-width: 480px) {
        .news-title {
            font-size: 1.5rem;
        }

        .news-content {
            font-size: 0.95rem;
        }
    }

    /* アニメーション効果 */
    .news-container {
        animation: fadeInUp 0.6s ease-out;
    }

    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* 読みやすさの向上 */
    .news-content {
        word-wrap: break-word;
        hyphens: auto;
    }

    /* プリント用スタイル */
    @media print {
        .back-button-container {
            display: none;
        }
        
        .news-container {
            box-shadow: none;
            border: 1px solid #ddd;
        }
    }
</style>

<div class="news-container">
    <div class="news-header">
        <h1 class="news-title"><?= $header ?></h1>
        <span class="news-date">
            <i class="fas fa-calendar-alt"></i> <?= $date ?>
        </span>
    </div>

    <div class="news-content">
        <?= $content ?>
    </div>

    <div class="back-button-container">
        <a href="index.php" class="back-button">
            <i class="fas fa-arrow-left"></i> ニュース一覧に戻る
        </a>
    </div>
</div>

<!-- Font Awesomeアイコン -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<?php
    }
}

$page_obj = new cnode();

$page_obj->add_child(cutil::create('cheader'));

$main_obj = cutil::create('cmain_node');
$page_obj->add_child($main_obj);

$page_obj->add_child(cutil::create('cfooter'));

$page_obj->create();

$main_obj->execute();
$page_obj->display();

?>