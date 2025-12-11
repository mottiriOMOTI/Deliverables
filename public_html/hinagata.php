<?php
/*!
@file hinagata.php
@brief ページ作成の雛形ファイル
@copyright Copyright (c) 2024 Yamanoi Yasushi.
*/

//ライブラリをインクルード
require_once("common/libs.php");

//以下はセッション管理用のインクルード
require_once("common/auth_member.php");
$err_array = array();
$err_flag = 0;
$page_obj = null;


//--------------------------------------------------------------------------------------
///	本体ノード
//--------------------------------------------------------------------------------------
class cmain_node extends cnode {
    private $Login_name;

    public function __construct() {
        parent::__construct();
        // ログイン中なら名前を取得、そうでなければ「ゲスト」
        if (function_exists('get_member_name')) {
            $name = get_member_name();
            $this->Login_name = htmlspecialchars($name ?: 'ゲスト');
        } else {
            $this->Login_name = 'ゲスト';
        }
    }

    public function execute() {}
    public function create() {}

    public function display() {
?>
<!-- コンテンツ　-->
<div class="contents">
    <h5><strong>雛形ファイル</strong></h5>
    ※このファイルは雛形ファイルです。

    <p>ようこそ <?= $this->Login_name ?> さん</p>

    <?php if (is_member_logged_in()): ?>
        <a class="nav-link" href="Logout.php">ログアウト</a>
    <?php else: ?>
        <a class="nav-link" href="Login.php">ログイン</a>
    <?php endif; ?>
</div>
<!-- /コンテンツ　-->
<?php
    }

    public function __destruct(){
        parent::__destruct();
    }
}


//ページを作成
$page_obj = new cnode();
//ヘッダ追加
$page_obj->add_child(cutil::create('cheader'));
//本体追加
$page_obj->add_child($main_obj = cutil::create('cmain_node'));
//フッタ追加
$page_obj->add_child(cutil::create('cfooter'));
//構築時処理
$page_obj->create();
//本体実行（表示前処理）
$main_obj->execute();
//ページ全体を表示
$page_obj->display();

?>
