<?php
/*!
@file mailcontact.php
@brief お問い合わせページ（DB保存のみ、管理者返信時のみメール送信）
@copyright Copyright (c) 2024 Yamanoi Yasushi.
*/

// ライブラリをインクルード
require_once("common/libs.php");

/**
 * お問い合わせDBクラス
 */
class ccontact extends crecord {

    public function __construct() {
        parent::__construct();
    }

    /**
     * お問い合わせを登録
     */
    public function insert_contact($debug, $data) {
        $query = <<< END_BLOCK
INSERT INTO contact_messages
(inquiry_type, name, email, subject, message, created_at)
VALUES (:inquiry_type, :name, :email, :subject, :message, NOW())
END_BLOCK;

        $prep_arr = array(
            ':inquiry_type' => $data['inquiry_type'],
            ':name'         => $data['name'],
            ':email'        => $data['email'],
            ':subject'      => $data['subject'],
            ':message'      => $data['message']
        );

        return $this->change_query($debug, $query, $prep_arr);

    }

    public function __destruct() {
        parent::__destruct();
    }
}

/**
 * お問い合わせページクラス
 */
class ccontact_node extends cnode {

    public function __construct() {
        parent::__construct();

        $this->form_data = [];
        $this->message = '';
        $this->message_type = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contact_submit'])) {
            $this->form_data = $_POST;

            $contact = new ccontact();

            $insert_result = $contact->insert_contact(0, $this->form_data);

            if ($insert_result) {
                $this->message = 'お問い合わせを受け付けました。ありがとうございます。';
                $this->message_type = 'success';
                $this->form_data = [];
            } else {
                $this->message = '送信に失敗しました。しばらくしてからもう一度お試しください。';
                $this->message_type = 'error';
            }

            unset($contact);
        }
    }

    public function create() {}

    public function display() {
        $echo_str = <<< END_BLOCK
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>お問い合わせ - 聖地巡礼サイト</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="css/koba_style.css">

<style>
    .contact-container {
      max-width: 800px;
      margin: 50px auto;
      padding: 30px;
      background-color: #fff;
      border-radius: 15px;
      box-shadow: 0 0 20px rgba(0,0,0,0.1);
    }
    
    .contact-header {
      text-align: center;
      margin-bottom: 40px;
    }
    
    .contact-header h1 {
      font-size: 2.5rem;
      color: #333;
      margin-bottom: 10px;
      font-weight: bold;
    }
    
    .contact-header p {
      color: #666;
      font-size: 1.1rem;
    }
    
    .form-group {
      margin-bottom: 25px;
    }
    
    .form-label {
      font-weight: 600;
      color: #333;
      margin-bottom: 8px;
      display: block;
    }
    
    .required {
      color: #dc3545;
      margin-left: 3px;
    }
    
    .form-control {
      border: 2px solid #e9ecef;
      border-radius: 8px;
      padding: 12px 15px;
      font-size: 16px;
      transition: border-color 0.3s;
    }
    
    .form-control:focus {
      border-color: #007bff;
      box-shadow: 0 0 0 0.2rem rgba(0,123,255,0.25);
    }
    
    .form-select {
      border: 2px solid #e9ecef;
      border-radius: 8px;
      padding: 12px 15px;
      font-size: 16px;
    }
    
    .btn-submit {
      background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
      color: white;
      border: none;
      padding: 15px 40px;
      border-radius: 8px;
      font-size: 18px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s;
      width: 100%;
    }
    
    .btn-submit:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(0,123,255,0.3);
    }
    
    .btn-back {
      background-color: #6c757d;
      color: white;
      border: none;
      padding: 10px 20px;
      border-radius: 8px;
      text-decoration: none;
      display: inline-block;
      margin-bottom: 20px;
      transition: background-color 0.3s;
    }
    
    .btn-back:hover {
      background-color: #545b62;
      color: white;
      text-decoration: none;
    }
    
    .alert {
      border-radius: 8px;
      padding: 15px;
      margin-bottom: 20px;
      border: none;
    }
    
    .alert-success {
      background-color: #d4edda;
      color: #155724;
      border-left: 4px solid #28a745;
    }
    
    .alert-danger {
      background-color: #f8d7da;
      color: #721c24;
      border-left: 4px solid #dc3545;
    }
    
    .contact-info {
      background-color: #f8f9fa;
      padding: 20px;
      border-radius: 8px;
      margin-bottom: 30px;
    }
    
    .contact-info h3 {
      color: #333;
      margin-bottom: 15px;
    }
    
    .contact-info p {
      color: #666;
      margin-bottom: 10px;
    }
    
    .inquiry-types {
      display: flex;
      gap: 15px;
      flex-wrap: wrap;
    }
    
    .inquiry-type {
      flex: 1;
      min-width: 150px;
    }
    
    .inquiry-type input[type="radio"] {
      margin-right: 8px;
    }
    
    .inquiry-type label {
      display: flex;
      align-items: center;
      padding: 10px 15px;
      background-color: #f8f9fa;
      border: 2px solid #e9ecef;
      border-radius: 8px;
      cursor: pointer;
      transition: all 0.3s;
    }
    
    .inquiry-type input[type="radio"]:checked + label {
      background-color: #007bff;
      color: white;
      border-color: #007bff;
    }
    
    @media (max-width: 768px) {
      .contact-container {
        margin: 20px;
        padding: 20px;
      }
      
      .contact-header h1 {
        font-size: 2rem;
      }
      
      .inquiry-types {
        flex-direction: column;
      }
    }
  </style>

</head>
<body>
<div class="contact-container">
    <div style="margin-bottom: 20px;">
      <a href="index.php" class="btn-back">← トップページに戻る</a>
    </div>

    <div class="contact-header">
      <h1>お問い合わせ</h1>
      <p>ご質問やご意見がございましたら、お気軽にお問い合わせください。</p>
    </div>

    <div class="contact-info">
      <h3>お問い合わせについて</h3>
      <p>・お問い合わせの回答には2-3営業日いただく場合がございます。</p>
      <p>・お急ぎの場合は、電話でのお問い合わせをお願いいたします。</p>
      <p>・営業時間：平日 9:00-18:00（土日祝除く）</p>
    </div>

    {$this->getMessageHtml()}

    <form method="POST" id="contactForm">
      <div class="form-group">
        <label class="form-label" for="inquiry_type">お問い合わせの種類</label>
        <div class="inquiry-types">
          <div class="inquiry-type">
            <input type="radio" id="general" name="inquiry_type" value="general" {$this->getChecked('inquiry_type', 'general')} required>
            <label for="general">一般的なお問い合わせ</label>
          </div>
          <div class="inquiry-type">
            <input type="radio" id="technical" name="inquiry_type" value="technical" {$this->getChecked('inquiry_type', 'technical')}>
            <label for="technical">技術的なお問い合わせ</label>
          </div>
          <div class="inquiry-type">
            <input type="radio" id="suggestion" name="inquiry_type" value="suggestion" {$this->getChecked('inquiry_type', 'suggestion')}>
            <label for="suggestion">ご提案・改善要望</label>
          </div>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="name">お名前<span class="required">*</span></label>
        <input type="text" id="name" name="name" class="form-control" value="{$this->getValue('name')}" required>
      </div>

      <div class="form-group">
        <label class="form-label" for="email">メールアドレス<span class="required">*</span></label>
        <input type="email" id="email" name="email" class="form-control" value="{$this->getValue('email')}" required>
      </div>

      <div class="form-group">
        <label class="form-label" for="subject">件名<span class="required">*</span></label>
        <input type="text" id="subject" name="subject" class="form-control" value="{$this->getValue('subject')}" required>
      </div>

      <div class="form-group">
        <label class="form-label" for="message">お問い合わせ内容<span class="required">*</span></label>
        <textarea id="message" name="message" class="form-control" rows="8" required>{$this->getValue('message')}</textarea>
      </div>

      <button type="submit" name="contact_submit" class="btn-submit">送信する</button>
    </form>
</div>
</body>
</html>
END_BLOCK;

        echo $echo_str;
    }

    private function getMessageHtml() {
        if (empty($this->message)) {
            return '';
        }

        $alertClass = $this->message_type === 'success' ? 'alert-success' : 'alert-danger';
        return '<div class="alert ' . $alertClass . '">' . htmlspecialchars($this->message) . '</div>';
    }

    private function getValue($key) {
        return htmlspecialchars($this->form_data[$key] ?? '');
    }

    private function getChecked($key, $value) {
        return (isset($this->form_data[$key]) && $this->form_data[$key] === $value) ? 'checked' : '';
    }

    public function __destruct() {
        parent::__destruct();
    }
}

// メイン処理
$page_obj = new cnode();
$page_obj->add_child(cutil::create('cheader'));
$page_obj->add_child(cutil::create('ccontact_node'));
$page_obj->add_child(cutil::create('cfooter'));
$page_obj->create();
$page_obj->display();
?>
