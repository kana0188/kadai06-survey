<?php
require_once "funcs.php";

// このページを直接開いたときは、入力画面に戻す
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

// 送られてきた値を1つ受け取る。無いときや文字でないときは空文字にする
function post($key)
{
    $value = $_POST[$key] ?? "";
    return is_string($value) ? trim($value) : "";
}

// 1. 受け取る（COLUMNS と同じ順番に並べる）
$data = ["date" => date("Y-m-d H:i:s")];
foreach (array_slice(COLUMNS, 1) as $key) {
    $data[$key] = post($key);
}

// 2. チェックする（ブラウザ側の required はすり抜けられるので、ここでも確かめる）
$errors = [];
$scores = ["1", "2", "3", "4", "5"];
if ($data["name"] === "" || mb_strlen($data["name"], "UTF-8") > 50) $errors[] = "名前を50文字以内で入力してください。";
if (strlen($data["email"]) > 200 || !filter_var($data["email"], FILTER_VALIDATE_EMAIL)) $errors[] = "Email を正しい形で入力してください。";
if ($data["seido"] === "" || mb_strlen($data["seido"], "UTF-8") > 100) $errors[] = "制度名を100文字以内で入力してください。";
if (!in_array($data["category"], CATEGORIES, true)) $errors[] = "分野を選んでください。";
if (!in_array($data["provider"], PROVIDERS, true)) $errors[] = "実施元を選んでください。";
if (!in_array($data["year"], array_map("strval", years()), true)) $errors[] = "利用した年を選んでください。";
if (!in_array($data["satisfaction"], $scores, true)) $errors[] = "満足度の★を選んでください。";
if (!in_array($data["ease"], $scores, true)) $errors[] = "申請のしやすさの★を選んでください。";
// 改行はブラウザから2文字で届くので、1文字に数えてから長さを調べる
$data["good"] = str_replace("\r\n", "\n", $data["good"]);
$data["tips"] = str_replace("\r\n", "\n", $data["tips"]);
if ($data["good"] === "" || mb_strlen($data["good"], "UTF-8") > 1000) $errors[] = "良かったことを1000文字以内で入力してください。";
if (mb_strlen($data["tips"], "UTF-8") > 1000) $errors[] = "コツは1000文字以内で入力してください。";

// 3. CSV に1行追記する
if (count($errors) === 0) {
    $saved = false;
    // data/.htaccess が無いと Email が外から見えてしまうので、そのときは保存しない
    if (is_file(DATA_DIR . "/.htaccess") && is_writable(DATA_DIR)) {
        $file = fopen(DATA_FILE, "a");
        if ($file !== false) {
            flock($file, LOCK_EX);   // 同時に投稿されても行が混ざらないように鍵をかける
            // fputcsv は、カンマや改行が入った文章も1件として正しく書いてくれる
            $saved = fputcsv($file, array_values($data), ",", '"', "") !== false;
            fclose($file);           // 閉じると鍵も外れる
        }
    }

    if ($saved) {
        // 表示ページへ移動する（再読み込みで二重に投稿されるのを防ぐ）
        header("Location: read.php?done=1");
        exit;
    }
    $errors[] = "保存できませんでした。data フォルダの .htaccess と書き込み権限を確認してください。";
}
?>
<!DOCTYPE html>
<html lang="ja">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>投稿できませんでした｜使ってよかった制度レビュー</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <main class="narrow">
        <h1>投稿できませんでした</h1>
        <ul class="errors">
            <?php foreach ($errors as $error): ?>
                <li><?= h($error) ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" onclick="history.back()">入力画面に戻って直す</button>
    </main>
</body>

</html>
