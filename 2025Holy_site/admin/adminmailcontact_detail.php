<?php
/*! 
@file adminmailcontact_detail.php
@brief お問い合わせ返信ページ
@copyright Copyright (c) 2024 Yamanoi Yasushi.
*/

// ライブラリをインクルード
require_once("../common/libs.php");
require_once("../common/auth_adm.php");

// PHPMailer読み込み（パスは環境に合わせて修正）
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';


/**
 * 管理者から問い合わせ者への返信メール送信関数（Gmail SMTP, PHPMailer使用）
 * 
 * @param string $name 返信先の名前
 * @param string $email 返信先メールアドレス
 * @param string $subject メール件名
 * @param string $message メール本文（HTML形式）
 * @return bool 成功ならtrue、失敗ならfalse
 */
function sendContactEmail($name, $email, $subject, $message) {
    $mail = new PHPMailer(true);

    try {
        // SMTP設定
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;

        // Gmailのメールアドレス・アプリパスワードに置き換えてください
        $mail->Username = 'kamameeee1212@gmail.com';   
        $mail->Password = 'ynnpqwwywqwlkqjq';   

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; // TLS暗号化
        $mail->Port = 587;

        // 送信元と送信先
        $mail->setFrom('kamameeee1212@gmail.com', '聖地巡礼サイト管理者');
        $mail->addAddress($email, $name);

        // コンテンツ設定
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';
        $mail->Subject = "[聖地巡礼サイト] " . $subject;

        $htmlBody = <<<EOD
<html>
<head>
<meta charset="UTF-8">
<title>{$subject}</title>
</head>
<body>
<p>{$name} 様</p>
<hr>
<div>{$message}</div>
<hr>
<p>------------------------------------</p>
<p>このメールは聖地巡礼サイトの管理者から送信されています。</p>
</body>
</html>
EOD;

        $mail->Body = $htmlBody;

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("メール送信エラー: {$mail->ErrorInfo}");
        return false;
    }
}

class ccontact_detail_node extends cnode {
    private $message = '';
    private $message_type = '';
    private $form_data = [];
    private $contact_id = null;

    public function __construct() {
        parent::__construct();

        $this->contact_id = isset($_GET['id']) ? intval($_GET['id']) : null;
        if (!$this->contact_id) {
            $this->message = 'お問い合わせIDが指定されていません。';
            $this->message_type = 'error';
            return;
        }

        global $DB_PDO;

        $sql = "SELECT * FROM contact_messages WHERE id = :id";
        $stmt = $DB_PDO->prepare($sql);
        $stmt->execute([':id' => $this->contact_id]);
        $contact = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$contact) {
            $this->message = '指定されたお問い合わせは存在しません。';
            $this->message_type = 'error';
            return;
        }

        $this->form_data = [
            'name' => $contact['name'],
            'email' => $contact['email'],
            'subject' => 'Re: ' . $contact['subject'],
            'message' => "\n\n---- 元のお問い合わせ内容 ----\n" . $contact['message'],
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contact_submit'])) {
            $reply_subject = trim($_POST['subject'] ?? '');
            $reply_message_raw = trim($_POST['message'] ?? '');
            $reply_email = $contact['email'];
            $reply_name = $contact['name'];

            if (empty($reply_subject) || empty($reply_message_raw)) {
                $this->message = '件名とメッセージは必須です。';
                $this->message_type = 'error';
            } else {
                $reply_message = nl2br(htmlspecialchars($reply_message_raw));

                if (sendContactEmail($reply_name, $reply_email, $reply_subject, $reply_message)) {
                    $update_sql = "
        UPDATE contact_messages 
        SET is_replied = 1, reply_message = :reply_message, replied_at = NOW() 
        WHERE id = :id
    ";
    $update_stmt = $DB_PDO->prepare($update_sql);
    $update_stmt->execute([
        ':reply_message' => $reply_message_raw, // 生テキストで保存（HTMLエスケープは表示時に）
        ':id' => $this->contact_id,
    ]);

                    $this->message = '返信メールを送信しました。';
                    $this->message_type = 'success';
                } else {
                    $this->message = 'メール送信に失敗しました。';
                    $this->message_type = 'error';
                }
            }

            $this->form_data['subject'] = $reply_subject;
            $this->form_data['message'] = $reply_message_raw;
        }
    }

    public function create() {}

    public function display() {
        $msg_html = '';
        if (!empty($this->message)) {
            $class = $this->message_type === 'success' ? 'alert alert-success' : 'alert alert-danger';
            $msg_html = "<div class=\"{$class}\">" . htmlspecialchars($this->message) . "</div>";
        }

        $name = htmlspecialchars($this->form_data['name'] ?? '');
        $email = htmlspecialchars($this->form_data['email'] ?? '');
        $subject = htmlspecialchars($this->form_data['subject'] ?? '');
        $message = htmlspecialchars($this->form_data['message'] ?? '');

        $original_message = nl2br(htmlspecialchars(str_replace("\n\n---- 元のお問い合わせ内容 ----\n", '', $message)));

        echo <<<HTML
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>お問い合わせ返信 - 管理画面</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
<style>
body { background-color: #f8f9fa; }
.container { max-width: 800px; margin: 40px auto; background: #fff; padding: 20px; border-radius: 12px; box-shadow: 0 0 20px rgba(0,0,0,0.1); }
h1 { font-weight: bold; margin-bottom: 30px; }
label { font-weight: 600; margin-top: 10px; }
textarea.form-control { height: 150px; }
.original-message { white-space: pre-wrap; background: #f0f0f0; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #ccc; }
</style>
</head>
<body>
<div class="container">
<h1>お問い合わせ返信</h1>
<a href="adminmailcontact_list.php" class="btn btn-secondary mb-3">← お問い合わせ一覧に戻る</a>
$msg_html

<!-- 元のお問い合わせ内容 -->
<h3>元のお問い合わせ内容</h3>
<div class="original-message">{$original_message}</div>

<form method="post">
  <div class="mb-3">
    <label>お名前（返信先）</label>
    <input type="text" class="form-control" value="$name" readonly />
  </div>
  <div class="mb-3">
    <label>メールアドレス（返信先）</label>
    <input type="email" class="form-control" value="$email" readonly />
  </div>
  <div class="mb-3">
    <label for="subject">件名</label>
    <input type="text" name="subject" id="subject" class="form-control" value="$subject" required />
  </div>
  <div class="mb-3">
    <label for="message">返信メッセージ</label>
    <textarea name="message" id="message" class="form-control" required>$message</textarea>
  </div>
  <button type="submit" name="contact_submit" class="btn btn-primary">返信メールを送信</button>
</form>
</div>
</body>
</html>
HTML;
    }

    public function __destruct() {
        parent::__destruct();
    }
}

// メイン処理
$page_obj = new cnode();
$page_obj->add_child(cutil::create('ccontact_detail_node'));
$page_obj->create();
$page_obj->display();
