<?php
/*!
@file Creation_Page.php
@brief 作品ビュー
@copyright Copyright (c) 2024 Yamanoi Yasushi.
*/

//ライブラリをインクルード
require_once("common/libs.php");

$err_array = array();
$err_flag = 0;
$page_obj = null;
//プライマリキー
$prefecture_id = 0;
$Creation_id = 0;
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


//--------------------------------------------------------------------------------------
///	本体ノード
//--------------------------------------------------------------------------------------
class cmain_node extends cnode {

	private $Creation_id = 0;

	//--------------------------------------------------------------------------------------
	/*!
	@brief	コンストラクタ
	*/
	//--------------------------------------------------------------------------------------
	public function __construct() {
		//親クラスのコンストラクタを呼ぶ
		parent::__construct();
		//プライマリキー
		global $Creation_id;
		if(isset($_GET['cid']) 
		//cutilクラスのメンバ関数をスタティック呼出
			&& cutil::is_number($_GET['cid'])
			&& $_GET['cid'] > 0){
			$Creation_id = $_GET['cid'];
		}
		//$_POST優先
		if(isset($_POST['Creation_id']) 
		//cutilクラスのメンバ関数をスタティック呼出
			&& cutil::is_number($_POST['Creation_id'])
			&& $_POST['Creation_id'] > 0){
			$Creation_id = $_POST['Creation_id'];
		}


	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief  POST変数のデフォルト値をセット
	@return なし
	*/
	//--------------------------------------------------------------------------------------
	public function post_default(){
		cutil::post_default("prefecture_name",'');
		
		cutil::post_default("Creation_name",''); //作品名
		
		cutil::post_default("Creation_genre_id",0); //ジャンルid
		cutil::post_default("Creation_Header", '');//見出し
		cutil::post_default("Creation_comment", '');//説明
		if (!isset($_SESSION['tmp_images'])) {
		    $_SESSION['tmp_images'] = array();
		}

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
	@brief  本体実行（表示前処理）
	@return なし
	*/
	//--------------------------------------------------------------------------------------
	public function execute(){
    global $err_array;
    global $err_flag;
    global $page_obj;
    global $Creation_id;

    // Ajaxのいいね処理
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['like_action'], $_POST['Creation_id'])) {
        header('Content-Type: application/json; charset=utf-8');

        if (!isset($_SESSION['tmD2025_mem']['member_id'])) {
            echo json_encode(['success' => false, 'message' => 'ログインしてください']);
            exit();
        }

        $member_id = (int)$_SESSION['tmD2025_mem']['member_id'];
        $cid = (int)$_POST['Creation_id'];
        $action = $_POST['like_action'];

        global $DB_PDO;

        try {
            if ($action === 'like') {
                $sql = "SELECT COUNT(*) FROM Rank_match WHERE member_id = :mid AND Creation_id = :cid";
                $stmt = $DB_PDO->prepare($sql);
                $stmt->execute([':mid' => $member_id, ':cid' => $cid]);
                if ($stmt->fetchColumn() == 0) {
                    $insert_sql = "INSERT INTO Rank_match (member_id, Creation_id) VALUES (:mid, :cid)";
                    $insert_stmt = $DB_PDO->prepare($insert_sql);
                    $insert_stmt->execute([':mid' => $member_id, ':cid' => $cid]);
                }
            } elseif ($action === 'unlike') {
                $delete_sql = "DELETE FROM Rank_match WHERE member_id = :mid AND Creation_id = :cid";
                $delete_stmt = $DB_PDO->prepare($delete_sql);
                $delete_stmt->execute([':mid' => $member_id, ':cid' => $cid]);
            } else {
                echo json_encode(['success' => false, 'message' => '不正な操作です']);
                exit();
            }

            // 全体のいいね数再取得
            $count_stmt = $DB_PDO->prepare("SELECT COUNT(*) FROM Rank_match WHERE Creation_id = :cid");
            $count_stmt->execute([':cid' => $cid]);
            $like_count = (int)$count_stmt->fetchColumn();

            echo json_encode([
                'success' => true,
                'liked' => ($action === 'like'),
                'like_count' => $like_count
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'データベースエラー']);
        }
        exit();
    }

    // 以下は元のexecute() の既存処理

    if(is_null($page_obj)){
        echo 'ページが無効です';
        exit();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['func']) && $_POST['func'] === 'conf') {
        $image_fields = ['Creation_MainPicture', 'Creation_Sub1Picture', 'Creation_Sub2Picture', 'Creation_Sub3Picture'];

        foreach ($image_fields as $field) {
            if (isset($_FILES[$field]) && $_FILES[$field]['error'] === UPLOAD_ERR_OK) {
                $tmp_name = $_FILES[$field]['tmp_name'];
                $ext = pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION);
                $new_name = uniqid($field.'_') . '.' . $ext;
                $dest_path = 'uploads/tmp/' . $new_name;

                if (!is_dir('uploads/tmp')) {
                    mkdir('uploads/tmp', 0777, true);
                }

                move_uploaded_file($tmp_name, $dest_path);
                $_SESSION['tmp_images'][$field] = $dest_path;
            }
        }
    }

    if(isset($_POST['func'])){
        switch($_POST['func']){
            case 'set':
                $page_obj->paramchk();
                if($err_flag != 0){
                    $_POST['func'] = 'edit';
                }
                else{
                    $this->regist();
                }
            case 'conf':
                $page_obj->paramchk();
                if($err_flag != 0){
                    $_POST['func'] = 'edit';
                }
                break;
            case 'edit':
                break;
            default:
                echo '原因不明のエラーです。';
                exit;
                break;
        }
    }
    else{
        if($Creation_id > 0){
            $prefecture_obj = new cCreation();
            $_POST = $prefecture_obj->get_tgt(false,$Creation_id);
            if(cutil::array_chk($_POST)){
                $_POST['func'] = 'edit';
            }
            else{
                cutil::redirect_exit($_SERVER['PHP_SELF']);
            }
        }
        else{
            $_POST['func'] = 'edit';
        }
    }

    //履歴
global $DB_PDO;
global $Creation_id;

if (isset($_SESSION['tmD2025_mem']['member_id']) && $Creation_id > 0) {
    $member_id = (int)$_SESSION['tmD2025_mem']['member_id'];
    $cid = (int)$Creation_id;

    try {
        // ① 同じmember_id, Creation_idのデータがあれば削除
        $delete_same_sql = "DELETE FROM Member_Creation_log 
                            WHERE member_id = :mid AND Creation_id = :cid";
        $delete_same_stmt = $DB_PDO->prepare($delete_same_sql);
        $delete_same_stmt->execute([':mid' => $member_id, ':cid' => $cid]);

        // ② 既存データのNumberをすべて +1（昇順でせり上げ）
        $update_sql = "UPDATE Member_Creation_log 
                       SET Number = Number + 1 
                       WHERE member_id = :mid";
        $update_stmt = $DB_PDO->prepare($update_sql);
        $update_stmt->execute([':mid' => $member_id]);

        // ③ 新しく今回のCreation_idをNumber=1でINSERT
        $insert_sql = "INSERT INTO Member_Creation_log (member_id, Creation_id, Number)
                       VALUES (:mid, :cid, 1)";
        $insert_stmt = $DB_PDO->prepare($insert_sql);
        $insert_stmt->execute([':mid' => $member_id, ':cid' => $cid]);

        // ④ Number > 10 を削除（履歴制限）
        $delete_over_sql = "DELETE FROM Member_Creation_log 
                            WHERE member_id = :mid AND Number > 10";
        $delete_over_stmt = $DB_PDO->prepare($delete_over_sql);
        $delete_over_stmt->execute([':mid' => $member_id]);

    } catch (Exception $e) {
        error_log("Member_Creation_logエラー: " . $e->getMessage());
    }
}

    
}


	//--------------------------------------------------------------------------------------
	/*!
	@brief	パラメータのチェック
	@return	エラーの場合はfalseを返す
	*/
	//--------------------------------------------------------------------------------------
	function paramchk(){
		global $err_array;
		global $err_flag;
		
		/// メンバー名の存在と空白チェック
		if(cutil_ex::chkset_err_field($err_array,'Creation_name','作品名','isset_nl')){
			$err_flag = 1;
		}
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	作品名の追加／更新。保存後自分自身を再読み込みする。
	@return	なし
	*/
	//--------------------------------------------------------------------------------------
	function regist(){
    global $Creation_id;
    $change_obj = new crecord();
    $dataarr = array();

    $dataarr['Creation_name'] = (string)$_POST['Creation_name'];
    $dataarr['Creation_genre_id'] = (int)$_POST['Creation_genre_id'];
    $dataarr['Creation_Header'] = (string)$_POST['Creation_Header'];
    $dataarr['Creation_comment'] = (string)$_POST['Creation_comment'];

    $image_fields = ['Creation_MainPicture', 'Creation_Sub1Picture', 'Creation_Sub2Picture', 'Creation_Sub3Picture'];

    foreach ($image_fields as $field) {
        if (!empty($_SESSION['tmp_images'][$field]) && file_exists($_SESSION['tmp_images'][$field])) {
            $tmp_path = $_SESSION['tmp_images'][$field]; // 一時保存先のファイルパス
			$final_dir = __DIR__ . "/admin/uploads/final/";


// ディレクトリがなければ作成
				if (!file_exists($final_dir)) {
    				mkdir($final_dir, 0755, true);
				}

// ファイル名を取得
			$filename = basename($tmp_path);

// 移動先パス
			$final_path = $final_dir . $filename;

// ファイルを移動
			rename($tmp_path, $final_path);

// DB登録用に相対パスをセット（例：uploads/final/filename.png）
			$dataarr["{$field}_path"] = 'admin/uploads/final/' . $filename;


// セッションから削除
			unset($_SESSION['tmp_images'][$field]);

		}
    }

    if($Creation_id > 0){
        $where = 'Creation_id = :Creation_id';
        $wherearr[':Creation_id'] = (int)$Creation_id;
        $change_obj->update_core(false, 'Creation', $dataarr, $where, $wherearr, false);
        cutil::redirect_exit($_SERVER['PHP_SELF'] . '?cid=' . $Creation_id);
    } else {
        $cid = $change_obj->insert_core(false, 'Creation', $dataarr, false);
        cutil::redirect_exit($_SERVER['PHP_SELF'] . '?cid=' . $cid);
    }
}

	//--------------------------------------------------------------------------------------
	/*!
	@brief	エラー存在文字列の取得
	@return	なし
	*/
	//--------------------------------------------------------------------------------------
	function get_err_flag(){
		global $err_flag;
		switch($err_flag){
			case 1:
			$str =<<<END_BLOCK

<p class="text-danger">入力エラーがあります。各項目のエラーを確認してください。</p>
END_BLOCK;
			return $str;
			break;
			case 2:
			$str =<<<END_BLOCK

<p class="text-danger">更新に失敗しました。サポートを確認下さい。</p>
END_BLOCK;
			return $str;
			break;
		}
		return '';
	}

	//--------------------------------------------------------------------------------------
	/*!
	@brief	作品名コントロールの取得
	@return	作品名コントロール
	*/
	//--------------------------------------------------------------------------------------
	function get_Creation_name(){
    return '<p>' . htmlspecialchars($_POST['Creation_name'], ENT_QUOTES, 'UTF-8') . '</p>';
}


	function get_Creation_Header(){
    return '<p>' . nl2br(htmlspecialchars($_POST['Creation_Header'], ENT_QUOTES, 'UTF-8')) . '</p>';
}

function get_Creation_comment(){
    return '<p>' . nl2br(htmlspecialchars($_POST['Creation_comment'], ENT_QUOTES, 'UTF-8')) . '</p>';
}
function get_Creation_id_txt(){
		global $Creation_id;
		if($Creation_id <= 0){
			return '新規';
		}
		else{
			return $Creation_id;
		}
	}
	function get_Creation_genre_id_radio(){
    $genre_names = ['アニメ', '映画', 'ドラマ'];
    $id = (int)$_POST['Creation_genre_id'];
    $name = isset($genre_names[$id]) ? $genre_names[$id] : '不明';
    return '<p>' . $name . '</p>';
}	

// cmain_node 内に追加
public function isLiked($member_id, $Creation_id) {
    global $DB_PDO;
    $sql = "SELECT COUNT(*) FROM Rank_match WHERE member_id = :mid AND Creation_id = :cid";
    $stmt = $DB_PDO->prepare($sql);
    $stmt->execute([':mid' => $member_id, ':cid' => $Creation_id]);
    return ($stmt->fetchColumn() > 0);
}

	//--------------------------------------------------------------------------------------
	/*!
	@brief	操作ボタンの取得
	@return	なし
	*/
	//--------------------------------------------------------------------------------------
	function get_switch(){
    return ''; // 表示専用ページなのでボタンなし
}



	//--------------------------------------------------------------------------------------
	/*!
	@brief  表示(継承して使用)
	@return なし
	*/
	//--------------------------------------------------------------------------------------
	public function display(){
		global $prefecture_id;
		global $Creation_id;
		

    // ここで $is_logged_in を使ってボタンの制御を行う
//PHPブロック終了
?>
<!DOCTYPE html>
<html >
<head>
  <meta charset="UTF-8">
  <title>管理画面</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
  <link href="https://fonts.googleapis.com/css2?family=Noto+Serif+JP&display=swap" rel="stylesheet">

  <link rel="stylesheet" type="text/css" href="css/style.css">
  <!-- デザイン用 -->
  <link rel="stylesheet" type="text/css" href="css/Ishikawa_style.css">
  
  <style>

    .Creation_Content .title h2 {
    color: var(--title-color);
    font-weight: bold;   /* これを追加 */
}

  .Header,
  .titleHoly {
    padding-bottom: 10px;
    position: relative;
	text-align: center;  /* これを追加 */
  }

.contents{
  padding: 0px;
}

  .Header::after,
  .titleHoly::after {
    content: "";
    display: block;
    height: 4px;
    width: 100%;
    margin-top: 10px;
    border-radius: 2px;
    background: var(--title-color);
  }

:root {
    --bg-color: <?= htmlspecialchars($_POST['bg_color'] ?? '#ffffff') ?>;
    --title-color: <?= htmlspecialchars($_POST['title_color'] ?? '#000000') ?>;
    --text-color: <?= htmlspecialchars($_POST['text_color'] ?? '#000000') ?>;
}

body {
    background-color: var(--bg-color);
    color: var(--text-color);
	font-family: 'Noto Serif JP', 'Hiragino Mincho ProN', 'MS PMincho', serif !important;
}

.Creation_Content{
	color: var(--text_color);
    padding: 50px;
}
/* いいね文字色を指定 */
#like-button {
    color: var(--text-color) !important;
    text-decoration: none; /* 下線も消したい場合 */
}

.like-count{
	
}

.Creation_Content .title h2 {
    color: var(--title-color);
}

</style>


</head>
<body>
    <!-- コンテンツ　-->
<div class="contents">
<?= $this->get_err_flag(); ?>
<div class="Creation_Content">

 <div class="mb-3 text-center">
<?php if (!empty($_POST['Creation_MainPicture_path'])): ?>
    <img src="/~j2025d/admin/<?php echo htmlspecialchars($_POST['Creation_MainPicture_path']); ?>"


         class="img-fluid mb-2 rounded shadow"
         style="max-height: 500px; object-fit: contain;">
<?php endif; ?>
</div>

<div class="sub-images-container">
  <?php
    $sub_fields = ['Creation_Sub1Picture_path', 'Creation_Sub2Picture_path', 'Creation_Sub3Picture_path'];
    foreach ($sub_fields as $field) {
        if (!empty($_POST[$field])) {
        	$img_path = '/~j2025d/admin/' . htmlspecialchars($_POST[$field]);
			echo '<div class="sub-image-wrapper" style="background-image: url(\'' . $img_path . '\');"></div>';

        }
        // 空なら何も出力しない
    }
  ?>
</div>

<div class="title">
  <h2><?php echo htmlspecialchars($_POST['Creation_name']); ?></h2>
</div>



<!-- ここにいいねボタン -->
<?php
$member_id = $_SESSION['tmD2025_mem']['member_id'] ?? 0;
$is_liked = false;
$like_count = 0;

if ($Creation_id > 0) {
    global $DB_PDO;

    // 全体のいいね数取得（全会員対象）
    $stmt = $DB_PDO->prepare("SELECT COUNT(*) FROM Rank_match WHERE Creation_id = :cid");
    $stmt->execute([':cid' => $Creation_id]);
    $like_count = (int)$stmt->fetchColumn();
}

if ($member_id > 0 && $Creation_id > 0) {
    $is_liked = $this->isLiked($member_id, $Creation_id);
}
?>

<div id="like-container" style="text-align:center; margin-bottom:15px;">
	<span id="like-count" style="font-size:32px; font-weight:bold; margin-right:8px;"><?= $like_count ?></span>
    <button id="like-button" class="btn btn-link" style="font-size: 40px; border:none; background:none; cursor:pointer;" aria-label="いいねボタン">
        <span id="like-heart" style="color: <?= $is_liked ? 'red' : 'gray' ?>;">
            <?= $is_liked ? '♥' : '♡' ?>
        </span>
        <span id="like-text" style="font-size:16px; vertical-align: middle;">
            いいね 
        </span>
    </button>
</div>


<!-- いいねボタン -->


  <div class="Header">
    <p><?php echo nl2br(htmlspecialchars($_POST['Creation_Header'])); ?></p>
  </div>

  <div class="Comment">
    <p><?php echo nl2br(htmlspecialchars($_POST['Creation_comment'])); ?></p>
  </div>

<div class="titleHoly">
    <p><h2>この作品の聖地</h2></p>
  </div>


<?php
try {
    require_once("common/libs.php");
    $holyland_obj = new cHolyland();
    $holylands = $holyland_obj->get_all(false, 0, 100, '', 0, $Creation_id); // 対象Creationの聖地を取得

    if (!empty($holylands)) {
        echo '<div class="container"><div class="row row-cols-1 row-cols-md-3 g-4">';
        foreach ($holylands as $spot) {
            if (!empty($spot['Holyland_picture_path'])) {
                $img_url = '/~j2025d/admin/' . htmlspecialchars($spot['Holyland_picture_path'], ENT_QUOTES, 'UTF-8');
                $name = htmlspecialchars($spot['Holyland_name'], ENT_QUOTES, 'UTF-8');
                $comment = isset($spot['Holyland_comment']) ? nl2br(htmlspecialchars($spot['Holyland_comment'], ENT_QUOTES, 'UTF-8')) : '';

                $href = "Holyland_Page.php?hid=" . urlencode($spot['Holyland_id']);

                echo <<<HTML
  <div class="col">
    <div class="card h-100 shadow-sm">
      <a href="{$href}">
        <img src="{$img_url}" class="card-img-top" alt="{$name}" style="object-fit:cover; height: 200px;">
      </a>
      <div class="card-body">
        <h5 class="card-title"><a href="{$href}" style="text-decoration:none; color:inherit;">{$name}</a></h5>
        <p class="card-text">{$comment}</p>
      </div>
    </div>
  </div>
HTML;
            }
        }
        echo '</div></div>';
    } else {
        echo '<p>関連する聖地情報は見つかりませんでした。</p>';
    }
} catch (Exception $e) {
    echo '<p class="text-danger">Holyland画像の取得中にエラーが発生しました。</p>';
}
?>



  <?php
$link = $_POST['official_link'] ?? '';
if (filter_var($link, FILTER_VALIDATE_URL)):
?>
  <div class="official-link mb-3">
    <a href="<?= htmlspecialchars($link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
      公式サイトへ
    </a>
  </div>
<?php endif; ?>

</div>
<!-- /コンテンツ　-->
<script>
function set_func_form(func_value, param_value){
    var form = document.forms['form1'];
    form.func.value = func_value;
    form.param.value = param_value;
    form.submit();
}

document.addEventListener('DOMContentLoaded', function() {
    const likeButton = document.getElementById('like-button');
    const likeHeart = document.getElementById('like-heart');
    const likeCountElem = document.getElementById('like-count');

    likeButton.addEventListener('click', function() {
        const isLiked = likeHeart.textContent === '♥';
        const action = isLiked ? 'unlike' : 'like';
        const Creation_id = <?= json_encode($Creation_id) ?>;

        fetch(location.href, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'
            },
            body: new URLSearchParams({
                like_action: action,
                Creation_id: Creation_id
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (data.liked) {
                    likeHeart.textContent = '♥';
                    likeHeart.style.color = 'red';
                } else {
                    likeHeart.textContent = '♡';
                    likeHeart.style.color = 'gray';
                }

                // いいね数更新
                if (likeCountElem) {
                    likeCountElem.textContent = data.like_count;
                }
            } else {
                alert(data.message || 'エラーが発生しました');
            }
        })
        .catch(() => {
            alert('通信エラーが発生しました');
        });
    });
});

</script>
</body>
</html>


<?php 
//PHPブロック再開
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	デストラクタ
	*/
	//--------------------------------------------------------------------------------------
	public function __destruct(){
    parent::__destruct();

    global $DB_PDO;

    // いいね保存
    if (isset($_SESSION['like_buffer']) && isset($_SESSION['tmD2025_mem']['member_id'])) {
        $member_id = (int)$_SESSION['tmD2025_mem']['member_id'];
        foreach ($_SESSION['like_buffer'] as $cid) {
            $cid = (int)$cid;

            // 重複チェック
            $sql = "SELECT COUNT(*) FROM Rank_match WHERE member_id = :mid AND Creation_id = :cid";
            $stmt = $DB_PDO->prepare($sql);
            $stmt->execute([':mid' => $member_id, ':cid' => $cid]);
            if ($stmt->fetchColumn() == 0) {
                // 登録
                $insert_sql = "INSERT INTO Rank_match (member_id, Creation_id) VALUES (:mid, :cid)";
                $insert_stmt = $DB_PDO->prepare($insert_sql);
                $insert_stmt->execute([':mid' => $member_id, ':cid' => $cid]);
            }
        }
        unset($_SESSION['like_buffer']); // 保存後は初期化
    }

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
