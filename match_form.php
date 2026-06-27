<?php
date_default_timezone_set('Asia/Tokyo');
require_once 'db.php';

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$countStmt = $pdo->query('SELECT COUNT(*) AS total FROM jobs');
$totalCount = $countStmt->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>求職者条件入力 | ハロワマッチャー PHP版</title>
  <link rel="stylesheet" href="style.css?v=<?= h(filemtime(__DIR__ . '/style.css')) ?>">
</head>
<body>
  <header class="app-header">
    <div class="container">
      <p class="eyebrow">MATCHING FORM</p>
      <h1>求職者条件入力 <span>PHP版</span></h1>
      <p>MySQLに保存された求人から、求職者に合う求人を探します。</p>
    </div>
  </header>

  <main class="container">
    <section class="card">
      <div class="results-header">
        <div>
          <h2>希望条件を入力</h2>
          <p>現在、求人データは <?= h($totalCount) ?> 件登録されています。</p>
        </div>
        <span class="count-badge"><?= h($totalCount) ?>件</span>
      </div>

      <?php if ((int)$totalCount === 0): ?>
        <div class="empty-state">
          まだ求人データがありません。先にCSVを取り込んでください。
        </div>

        <p style="margin-top: 24px;">
          <a class="button primary" href="csv_upload.php">求人CSVを取り込む</a>
          <a class="button secondary" href="index.php">トップへ戻る</a>
        </p>
      <?php else: ?>
        <form action="match_result.php" method="post">
          <div class="form-grid">
            <label>
              求職者名
              <input type="text" name="seeker_name" placeholder="例：山田 太郎">
            </label>

            <label>
              希望職種カテゴリ
              <select name="desired_job_category">
                <option value="">指定なし</option>
                <option value="機械設計">機械設計</option>
                <option value="電気設計">電気設計</option>
                <option value="CADオペレーター">CADオペレーター</option>
                <option value="施工管理">施工管理</option>
                <option value="製造">製造</option>
                <option value="事務">事務</option>
                <option value="営業">営業</option>
                <option value="IT・Web">IT・Web</option>
                <option value="介護">介護</option>
                <option value="その他">その他</option>
              </select>
            </label>

            <label>
              希望都道府県
              <select id="desiredPrefecture" name="desired_prefecture">
                <option value="">指定なし</option>
                <option value="滋賀県">滋賀県</option>
                <option value="京都府">京都府</option>
                <option value="大阪府">大阪府</option>
                <option value="兵庫県">兵庫県</option>
                <option value="奈良県">奈良県</option>
                <option value="和歌山県">和歌山県</option>
                <option value="三重県">三重県</option>
              </select>
            </label>

            <fieldset class="full-width location-city-fieldset">
              <legend>希望市区町村（複数選択可）</legend>
              <div id="desiredCities" class="city-check-grid">
                <p class="city-select-guide">都道府県を選択してください</p>
              </div>
            </fieldset>

            <label>
              勤務地補足キーワード
              <input type="text" id="locationNote" name="location_note" placeholder="例：転勤なし、駅近、車通勤可、播磨地域">
            </label>

            <input type="hidden" id="desiredLocation" name="desired_location" value="">

            <label>
              詳細職種キーワード
              <input type="text" name="desired_job" placeholder="例：AutoCAD, SolidWorks, 図面作成, 未経験可">
            </label>

            <label>
              希望雇用形態
              <select name="employment_type">
                <option value="">指定なし</option>
                <option value="正社員">正社員</option>
                <option value="契約社員">契約社員</option>
                <option value="パート">パート</option>
                <option value="アルバイト">アルバイト</option>
                <option value="派遣">派遣</option>
              </select>
            </label>

            <label>
              希望最低月給
              <input type="number" name="min_salary" min="0" step="1000" placeholder="例：250000">
            </label>

            <label>
              希望休日
              <input type="text" name="holidays" placeholder="例：土日祝">
            </label>

            <fieldset class="full-width skill-fieldset">
              <legend>よく使うスキル</legend>
              <div class="skill-check-grid">
                <label class="check-item"><input type="checkbox" name="skill_options[]" value="AutoCAD">AutoCAD</label>
                <label class="check-item"><input type="checkbox" name="skill_options[]" value="SolidWorks">SolidWorks</label>
                <label class="check-item"><input type="checkbox" name="skill_options[]" value="Inventor">Inventor</label>
                <label class="check-item"><input type="checkbox" name="skill_options[]" value="CATIA">CATIA</label>
                <label class="check-item"><input type="checkbox" name="skill_options[]" value="Jw_cad">Jw_cad</label>
                <label class="check-item"><input type="checkbox" name="skill_options[]" value="T-fas">T-fas</label>
                <label class="check-item"><input type="checkbox" name="skill_options[]" value="Excel">Excel</label>
                <label class="check-item"><input type="checkbox" name="skill_options[]" value="Word">Word</label>
                <label class="check-item"><input type="checkbox" name="skill_options[]" value="PowerPoint">PowerPoint</label>
                <label class="check-item"><input type="checkbox" name="skill_options[]" value="図面作成">図面作成</label>
                <label class="check-item"><input type="checkbox" name="skill_options[]" value="機械設計">機械設計</label>
                <label class="check-item"><input type="checkbox" name="skill_options[]" value="電気設計">電気設計</label>
                <label class="check-item"><input type="checkbox" name="skill_options[]" value="配管設計">配管設計</label>
                <label class="check-item"><input type="checkbox" name="skill_options[]" value="プラント設計">プラント設計</label>
                <label class="check-item"><input type="checkbox" name="skill_options[]" value="施工管理">施工管理</label>
                <label class="check-item"><input type="checkbox" name="skill_options[]" value="積算">積算</label>
                <label class="check-item"><input type="checkbox" name="skill_options[]" value="品質管理">品質管理</label>
                <label class="check-item"><input type="checkbox" name="skill_options[]" value="普通自動車免許">普通自動車免許</label>
                <label class="check-item"><input type="checkbox" name="skill_options[]" value="未経験可">未経験可</label>
              </div>
            </fieldset>

            <label class="full-width">
              その他スキル・補足キーワード
              <input type="text" name="skills" placeholder="例：iCAD, Rebro, ラダー図, 現場調整, 客先打合せ">
              <small>複数ある場合はカンマ区切りで入力</small>
            </label>

            <label class="full-width">
              メモ
              <textarea name="memo" rows="3" placeholder="本人の希望や補足情報"></textarea>
            </label>
          </div>

          <section class="weight-panel" aria-labelledby="weight-panel-title">
            <div class="weight-panel-header">
              <h3 id="weight-panel-title">マッチング重視度</h3>
              <div class="weight-panel-actions">
                <button type="button" class="weight-reset" id="weight-reset">初期値に戻す</button>
                <div class="weight-total">合計 <strong id="weight-total" aria-live="polite">100点</strong></div>
              </div>
            </div>
            <p>マッチングで重視したい項目の配点を調整してください。</p>

            <div class="weight-grid">
              <label class="weight-item">職種名を重視<div class="slider-row"><div class="slider-control"><input type="range" name="weight_job_title" min="0" max="50" step="5" value="30"><div class="slider-scale" aria-hidden="true"><span>0</span><span>10</span><span>20</span><span>30</span><span>40</span><span>50</span></div></div><span class="slider-value" aria-live="polite">30点</span></div></label>
              <label class="weight-item">仕事内容を重視<div class="slider-row"><div class="slider-control"><input type="range" name="weight_description" min="0" max="50" step="5" value="15"><div class="slider-scale" aria-hidden="true"><span>0</span><span>10</span><span>20</span><span>30</span><span>40</span><span>50</span></div></div><span class="slider-value" aria-live="polite">15点</span></div></label>
              <label class="weight-item">勤務地を重視<div class="slider-row"><div class="slider-control"><input type="range" name="weight_location" min="0" max="50" step="5" value="20"><div class="slider-scale" aria-hidden="true"><span>0</span><span>10</span><span>20</span><span>30</span><span>40</span><span>50</span></div></div><span class="slider-value" aria-live="polite">20点</span></div></label>
              <label class="weight-item">雇用形態を重視<div class="slider-row"><div class="slider-control"><input type="range" name="weight_employment_type" min="0" max="50" step="5" value="10"><div class="slider-scale" aria-hidden="true"><span>0</span><span>10</span><span>20</span><span>30</span><span>40</span><span>50</span></div></div><span class="slider-value" aria-live="polite">10点</span></div></label>
              <label class="weight-item">スキルを重視<div class="slider-row"><div class="slider-control"><input type="range" name="weight_skills" min="0" max="50" step="5" value="20"><div class="slider-scale" aria-hidden="true"><span>0</span><span>10</span><span>20</span><span>30</span><span>40</span><span>50</span></div></div><span class="slider-value" aria-live="polite">20点</span></div></label>
              <label class="weight-item">休日を重視<div class="slider-row"><div class="slider-control"><input type="range" name="weight_holidays" min="0" max="50" step="5" value="5"><div class="slider-scale" aria-hidden="true"><span>0</span><span>10</span><span>20</span><span>30</span><span>40</span><span>50</span></div></div><span class="slider-value" aria-live="polite">5点</span></div></label>
            </div>
          </section>

          <div class="action-row">
            <button type="submit" class="button primary">マッチング開始</button>
            <a class="button secondary" href="index.php">トップへ戻る</a>
          </div>
        </form>
      <?php endif; ?>
    </section>
  </main>

  <footer>
    <div class="container">ハロワマッチャー PHP版 — 学習用マッチング支援アプリ</div>
  </footer>
  <script>
    var locationCities = {
      '滋賀県': ['大津市', '彦根市', '長浜市', '近江八幡市', '草津市', '守山市', '栗東市', '甲賀市', '野洲市', '湖南市', '高島市', '東近江市', '米原市'],
      '京都府': ['京都市', '福知山市', '舞鶴市', '綾部市', '宇治市', '宮津市', '亀岡市', '城陽市', '向日市', '長岡京市', '八幡市', '京田辺市', '京丹後市', '南丹市', '木津川市'],
      '大阪府': ['大阪市', '堺市', '岸和田市', '豊中市', '池田市', '吹田市', '泉大津市', '高槻市', '貝塚市', '守口市', '枚方市', '茨木市', '八尾市', '泉佐野市', '富田林市', '寝屋川市', '河内長野市', '松原市', '大東市', '和泉市', '箕面市', '柏原市', '羽曳野市', '門真市', '摂津市', '高石市', '藤井寺市', '東大阪市', '泉南市', '四條畷市', '交野市', '大阪狭山市', '阪南市'],
      '兵庫県': ['神戸市', '姫路市', '尼崎市', '明石市', '西宮市', '洲本市', '芦屋市', '伊丹市', '相生市', '豊岡市', '加古川市', '赤穂市', '西脇市', '宝塚市', '三木市', '高砂市', '川西市', '小野市', '三田市', '加西市', '丹波篠山市', '養父市', '丹波市', '南あわじ市', '朝来市', '淡路市', '宍粟市', '加東市', 'たつの市'],
      '奈良県': ['奈良市', '大和高田市', '大和郡山市', '天理市', '橿原市', '桜井市', '五條市', '御所市', '生駒市', '香芝市', '葛城市', '宇陀市'],
      '和歌山県': ['和歌山市', '海南市', '橋本市', '有田市', '御坊市', '田辺市', '新宮市', '紀の川市', '岩出市'],
      '三重県': ['津市', '四日市市', '伊勢市', '松阪市', '桑名市', '鈴鹿市', '名張市', '尾鷲市', '亀山市', '鳥羽市', '熊野市', 'いなべ市', '志摩市', '伊賀市']
    };

    var prefectureSelect = document.getElementById('desiredPrefecture');
    var cityContainer = document.getElementById('desiredCities');
    var locationNote = document.getElementById('locationNote');
    var desiredLocation = document.getElementById('desiredLocation');
    var matchingForm = document.querySelector('form[action="match_result.php"]');

    function updateDesiredLocation() {
      var selectedCities = Array.from(
        cityContainer.querySelectorAll('input[name="desired_cities[]"]:checked')
      ).map(function (checkbox) {
        return checkbox.value;
      });

      desiredLocation.value = [prefectureSelect.value]
        .concat(selectedCities, [locationNote.value.trim()])
        .filter(function (value) { return value !== ''; })
        .join(' ');
    }

    function updateCityOptions() {
      var prefecture = prefectureSelect.value;
      cityContainer.innerHTML = '';

      if (prefecture === '') {
        var guide = document.createElement('p');
        guide.className = 'city-select-guide';
        guide.textContent = '都道府県を選択してください';
        cityContainer.appendChild(guide);
      }

      (locationCities[prefecture] || []).forEach(function (city) {
        var label = document.createElement('label');
        label.className = 'check-item';

        var checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        checkbox.name = 'desired_cities[]';
        checkbox.value = city;

        label.appendChild(checkbox);
        label.appendChild(document.createTextNode(city));
        cityContainer.appendChild(label);
      });

      updateDesiredLocation();
    }

    if (prefectureSelect && cityContainer && locationNote && desiredLocation && matchingForm) {
      prefectureSelect.addEventListener('change', updateCityOptions);
      cityContainer.addEventListener('change', updateDesiredLocation);
      locationNote.addEventListener('input', updateDesiredLocation);
      matchingForm.addEventListener('submit', updateDesiredLocation);
      updateCityOptions();
    }

    var weightSliders = document.querySelectorAll('.slider-row input[type="range"]');
    var totalLabel = document.getElementById('weight-total');
    var resetButton = document.getElementById('weight-reset');

    function updateWeightTotal() {
      var total = Array.from(weightSliders).reduce(function (sum, slider) {
        return sum + Number(slider.value);
      }, 0);
      totalLabel.textContent = total + '点';
    }

    weightSliders.forEach(function (slider) {
      var valueLabel = slider.closest('.slider-row').querySelector('.slider-value');
      slider.addEventListener('input', function () {
        valueLabel.textContent = slider.value + '点';
        updateWeightTotal();
      });
    });

    resetButton.addEventListener('click', function () {
      weightSliders.forEach(function (slider) {
        slider.value = slider.defaultValue;
        slider.closest('.slider-row').querySelector('.slider-value').textContent = slider.value + '点';
      });
      updateWeightTotal();
    });

    updateWeightTotal();
  </script>
</body>
</html>
