<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>福島県 空き家マップ（実データ対応）</title>
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css"/>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.css"/>
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.js"></script>
<style>
html, body, #map { height:100%; margin:0; }
.score-box{
  position:absolute; top:10px; left:10px; z-index:1000;
  background:white; padding:10px; border-radius:8px; box-shadow:0 2px 6px rgba(0,0,0,0.3);
  font-size:14px;
}
.legend{
  position:absolute; bottom:20px; left:10px; z-index:1000;
  background:white; padding:8px; border-radius:6px;
  box-shadow:0 2px 6px rgba(0,0,0,0.3); font-size:13px;
}
</style>
</head>
<body>
<div id="map"></div>
<div class="score-box">📊 円を描くとスコアが出ます</div>
<div class="legend">🏚️ 空き家（灰色）</div>

<script>
const map = L.map('map').setView([37.55, 140.47], 8);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{
  attribution:'&copy; OpenStreetMap contributors'
}).addTo(map);

const scoreBox = document.querySelector('.score-box');
const facilities = [];
const drawnItems = new L.FeatureGroup();
map.addLayer(drawnItems);

// --- 描画ツール ---
const drawControl = new L.Control.Draw({
  position:'topright',
  draw:{polygon:false, rectangle:false, polyline:false, marker:false,
    circle:{ shapeOptions:{ color:'blue', fillOpacity:0.2 } }, circlemarker:false},
  edit:{ featureGroup: drawnItems, remove:true }
});
map.addControl(drawControl);

// --- JSON ファイル読み込み ---
// fukushima_vacant.json はスクレイピング＆ジオコーディング済み
fetch("fukushima_vacant.json")
  .then(res => res.json())
  .then(data => {
    data.forEach(h=>{
      L.circleMarker([h.lat, h.lon], {color:"gray", radius:5, fillOpacity:0.8})
        .addTo(map)
        .bindPopup(`🏚️ <b>${h.name}</b><br>${h.address}`);
      facilities.push(h);
    });
    console.log(`空き家マーカー読み込み完了：${facilities.length}件`);
  });

// --- 円描画でスコア計算 ---
map.on(L.Draw.Event.CREATED, e=>{
  drawnItems.clearLayers();
  const layer = e.layer;
  drawnItems.addLayer(layer);
  calculateScore(layer);
});

map.on(L.Draw.Event.DELETED, ()=>{
  scoreBox.innerHTML = "📊 円を描くとスコアが出ます";
});

function calculateScore(circle){
  const center = circle.getLatLng();
  const radius = circle.getRadius();
  let score=0;
  let count={ 空き家:0 };

  facilities.forEach(f=>{
    const dist = map.distance(center,[f.lat,f.lon]);
    if(dist <= radius){
      count[f.type] = (count[f.type]||0)+1;
      if(f.type==="空き家") score -= 2;
    }
  });

  scoreBox.innerHTML = `📊 <b>スコア: ${score}</b><br>🏚️ 空き家: ${count["空き家"]||0}`;
}
</script>
</body>
</html>
