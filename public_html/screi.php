<?php
// akiya.php

if (isset($_GET['download'])) {
    header("Content-Type: text/csv; charset=UTF-8");
    header("Content-Disposition: attachment; filename=fukushima_akiya.csv");

    $data = getAkiyaData();

    $out = fopen('php://output', 'w');
    fputcsv($out, ['物件名', '住所']);

    foreach ($data as $row) {
        fputcsv($out, $row);
    }

    fclose($out);
    exit;
}

// -------------------------------
// 空き家データ取得関数（cURL対応）
// -------------------------------
function getAkiyaData() {
    $url = "https://fukushima-akiyabank.jp/housesearch/";
    $html = fetchHtml($url);

    if (!$html) return [];

    $dom = new DOMDocument();
    libxml_use_internal_errors(true);
    $dom->loadHTML($html);
    libxml_clear_errors();

    $xpath = new DOMXPath($dom);
    $items = $xpath->query("//div[contains(@class, 'p-houseList__item')]");

    $data = [];
    foreach ($items as $item) {
        $titleNode = $xpath->query(".//h3[contains(@class, 'p-houseList__title')]", $item)->item(0);
        $addrNode = $xpath->query(".//p[contains(@class, 'p-houseList__address')]", $item)->item(0);

        $title = $titleNode ? trim($titleNode->textContent) : '';
        $addr  = $addrNode ? trim($addrNode->textContent) : '';

        if ($addr !== '') {
            $data[] = [$title, $addr];
        }
    }

    return $data;
}

// -------------------------------
// HTML取得関数（cURL使用）
// -------------------------------
function fetchHtml($url) {
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
        CURLOPT_TIMEOUT => 20,
    ]);
    $html = curl_exec($ch);
    curl_close($ch);
    return $html;
}
?>

<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>福島市 空き家データ取得</title>
<style>
body { font-family: sans-serif; text-align: center; padding: 40px; background: #fafafa; }
button {
  background: #0078D4; color: #fff; border: none; padding: 10px 20px;
  border-radius: 5px; cursor: pointer; font-size: 16px;
}
button:hover { background: #005ea2; }
table { margin: 30px auto; border-collapse: collapse; width: 80%; max-width: 800px; }
th, td { border: 1px solid #ccc; padding: 8px; }
th { background: #0078D4; color: #fff; }
</style>
</head>
<body>

<h1>福島市 空き家バンク データ取得</h1>
<p>下のボタンを押すと最新の空き家情報（住所付きCSV）を取得できます。</p>

<form method="get">
    <button type="submit" name="download" value="1">📄 CSVをダウンロード</button>
</form>

<?php
$data = getAkiyaData();
if ($data) {
    echo "<table><tr><th>物件名</th><th>住所</th></tr>";
    foreach ($data as $row) {
        echo "<tr><td>" . htmlspecialchars($row[0]) . "</td><td>" . htmlspecialchars($row[1]) . "</td></tr>";
    }
    echo "</table>";
} else {
    echo "<p>データを取得できませんでした。</p>";
}
?>

</body>
</html>
