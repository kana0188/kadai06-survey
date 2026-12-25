<?php
// どのページでも使う共通の設定と関数

date_default_timezone_set("Asia/Tokyo");

// 保存先（CSV ファイル）
const DATA_DIR  = __DIR__ . "/data";
const DATA_FILE = DATA_DIR . "/data.csv";

// 選択肢（入力フォームと集計で同じものを使う）
const CATEGORIES = ["子育て", "医療・介護", "住まい", "仕事・学び", "起業・事業", "税金", "その他"];
const PROVIDERS  = ["国", "都道府県", "市区町村", "わからない"];

// CSV の列の順番。保存と読み込みの両方で使う
const COLUMNS = ["date", "name", "email", "seido", "category", "provider", "year", "satisfaction", "ease", "good", "tips"];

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
