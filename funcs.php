<?php
// どのページでも使う共通の設定と関数

date_default_timezone_set("Asia/Tokyo");

// 保存先（CSV ファイル）
const DATA_DIR  = __DIR__ . "/data";
const DATA_FILE = DATA_DIR . "/data.csv";

// 選択肢（入力フォームと集計で同じものを使う）
const CATEGORIES = ["子育て", "医療・介護", "住まい", "仕事・学び", "起業・事業", "税金", "その他"];
const PROVIDERS  = ["国", "都道府県", "市区町村", "わからない"];

// 地域を選ばないとき（国の制度など）の値
const PREF_NONE = "全国・選ばない";

// 地方ごとの都道府県。数字は「地域でさがす」の地図での位置 [左から何列目, 上から何行目]
const REGIONS = [
    "北海道" => ["北海道" => [12, 1]],
    "東北"   => ["青森" => [12, 2], "秋田" => [11, 3], "岩手" => [12, 3], "山形" => [11, 4], "宮城" => [12, 4], "福島" => [12, 5]],
    "関東"   => ["群馬" => [11, 6], "栃木" => [12, 6], "茨城" => [13, 6], "埼玉" => [11, 7], "東京" => [12, 7], "千葉" => [13, 7], "神奈川" => [12, 8]],
    "中部"   => ["石川" => [9, 5], "富山" => [10, 5], "新潟" => [11, 5], "福井" => [8, 6], "岐阜" => [9, 6], "長野" => [10, 6], "愛知" => [9, 7], "山梨" => [10, 7], "静岡" => [10, 8]],
    "近畿"   => ["兵庫" => [6, 7], "京都" => [7, 7], "滋賀" => [8, 7], "大阪" => [6, 8], "奈良" => [7, 8], "三重" => [8, 8], "和歌山" => [7, 9]],
    "中国"   => ["島根" => [4, 7], "鳥取" => [5, 7], "山口" => [3, 8], "広島" => [4, 8], "岡山" => [5, 8]],
    "四国"   => ["愛媛" => [5, 10], "香川" => [6, 10], "高知" => [5, 11], "徳島" => [6, 11]],
    "九州・沖縄" => ["佐賀" => [1, 9], "福岡" => [2, 9], "大分" => [3, 9], "長崎" => [1, 10], "熊本" => [2, 10], "宮崎" => [3, 10], "鹿児島" => [2, 11], "沖縄" => [1, 12]],
];

// CSV の列の順番。後から増やした列は、前の投稿も読めるように最後に足す
// 保存と読み込みの両方で使う
const COLUMNS = ["date", "name", "email", "seido", "category", "provider", "year", "satisfaction", "ease", "good", "tips", "pref"];

// XSS 対策：画面に出す文字は必ずこれを通す
function h($str)
{
    return htmlspecialchars((string)$str, ENT_QUOTES, "UTF-8");
}

// 利用した年の選択肢（今年から10年前まで）
function years()
{
    $thisYear = (int)date("Y");
    return range($thisYear, $thisYear - 10);
}

// ★を表示する。4.3 のような平均点も、星の途中まで色を塗って表せる
function stars($score)
{
    $percent = round($score / 5 * 100);
    return '<span class="stars" role="img" aria-label="5点中' . number_format($score, 1) . '点"'
        . ' style="--score: ' . $percent . '%">★★★★★</span>';
}

// 横棒グラフの1行
function bar($label, $percent, $text)
{
    return '<div class="bar-row"><span class="bar-label">' . h($label) . '</span>'
        . '<span class="bar-track"><span class="bar" style="width: ' . round($percent) . '%"></span></span>'
        . '<span class="bar-value">' . h($text) . '</span></div>';
}

// 47都道府県の名前を1つの配列にする
function prefs()
{
    $names = [];
    foreach (REGIONS as $list) {
        $names = array_merge($names, array_keys($list));
    }
    return $names;
}

// CSV を読んで、新しい順の配列にする
function load_rows()
{
    if (!is_file(DATA_FILE)) return [];   // まだ投稿が無いときはファイルも無い

    $rows = [];
    $file = fopen(DATA_FILE, "r");
    flock($file, LOCK_SH);
    while (($row = fgetcsv($file, 0, ",", '"', "")) !== false) {
        // 地域の列が無いころの投稿は「選ばない」として扱う
        if (count($row) === count(COLUMNS) - 1) $row[] = PREF_NONE;
        if (count($row) !== count(COLUMNS)) continue;    // 空行や壊れた行は飛ばす
        $rows[] = array_combine(COLUMNS, $row);          // $row["name"] のように使えるようにする
    }
    fclose($file);
    return array_reverse($rows);
}

// サーバーやブラウザに古い画面を保存させず、いつも最新の投稿を表示する
function no_cache()
{
    header("Cache-Control: no-store, no-cache, must-revalidate, private, max-age=0");
    header("Expires: Thu, 01 Jan 1970 00:00:00 GMT");
}

// 全ページ共通の、画面の上の部分（<main> の手前まで）
function page_header($current, $title, $lead)
{
    no_cache();
    $tabs = ["index.php" => "投稿する", "read.php" => "みんなのレビュー", "area.php" => "地域でさがす"];
?>
<!DOCTYPE html>
<html lang="ja">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $current === "index.php" ? "" : h($title) . "｜" ?>使ってよかった制度レビュー</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=M+PLUS+Rounded+1c:wght@500;800&display=swap">
    <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . "/style.css") ?>">
</head>

<body>
    <header>
        <div class="inner">
            <div class="title">
                <svg class="mascot" viewBox="0 0 100 100" aria-hidden="true">
                    <path d="M50 8 62 35 91 38 69 58 76 88 50 72 24 88 31 58 9 38 38 35Z" fill="#fff" stroke="#2b2350" stroke-width="6" stroke-linejoin="round" />
                    <circle cx="41" cy="49" r="4" fill="#2b2350" />
                    <circle cx="59" cy="49" r="4" fill="#2b2350" />
                    <path d="M43 58q7 8 14 0" fill="none" stroke="#2b2350" stroke-width="4" stroke-linecap="round" />
                </svg>
                <div>
                    <h1><?= h($title) ?></h1>
                    <p><?= h($lead) ?></p>
                </div>
            </div>
            <nav>
                <?php foreach ($tabs as $url => $label): ?>
                    <a href="<?= $url ?>" <?= $url === $current ? 'aria-current="page"' : "" ?>><?= $label ?></a>
                <?php endforeach; ?>
            </nav>
        </div>
    </header>
<?php
}
