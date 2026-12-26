<?php
require_once "funcs.php";

// サーバーやブラウザに古い画面を保存させず、いつも最新の投稿を表示する
header("Cache-Control: no-store, no-cache, must-revalidate, private, max-age=0");
header("Expires: Thu, 01 Jan 1970 00:00:00 GMT");

// 1. CSV を1行ずつ読んで、配列 $rows に入れる
$rows = [];
if (is_file(DATA_FILE)) {                 // まだ投稿が無いときはファイルも無い
    $file = fopen(DATA_FILE, "r");
    flock($file, LOCK_SH);
    while (($row = fgetcsv($file, 0, ",", '"', "")) !== false) {
        if (count($row) !== count(COLUMNS)) continue;    // 空行や壊れた行は飛ばす
        $rows[] = array_combine(COLUMNS, $row);          // $row["name"] のように使えるようにする
    }
    fclose($file);
}
$rows  = array_reverse($rows);            // 新しい投稿を上にする
$total = count($rows);

// 平均を出す（0件のときは 0）
function average($rows, $key)
{
    return count($rows) > 0 ? array_sum(array_column($rows, $key)) / count($rows) : 0;
}

// 2. 満足度の★ごとの件数
$starCounts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
foreach ($rows as $row) {
    $starCounts[(int)$row["satisfaction"]]++;
}

// 3. 分野ごとにまとめる
$groups = array_fill_keys(CATEGORIES, []);
foreach ($rows as $row) {
    $groups[$row["category"]][] = $row;
}
$categoryCounts = array_map("count", $groups);
arsort($categoryCounts);                  // 件数が多い順
$maxCount = max(1, max($categoryCounts)); // 棒の長さの基準

// 4. ランキング：分野ごとの平均点を高い順に並べる。同点なら件数が多いほうを上にする
function ranking($groups, $key)
{
    $result = [];
    foreach ($groups as $name => $items) {
        if (count($items) === 0) continue;               // 投稿が無い分野は出さない
        $result[] = ["name" => $name, "score" => round(average($items, $key), 1), "count" => count($items)];
    }
    usort($result, function ($a, $b) {
        return [$b["score"], $b["count"]] <=> [$a["score"], $a["count"]];
    });
    return $result;
}
$rankings = [
    "満足度が高い分野"   => ranking($groups, "satisfaction"),
    "申請しやすい分野" => ranking($groups, "ease"),
];

// 5. 表の絞り込みと並べ替え（URL の ?category=...&sort=... を見る）
$category = $_GET["category"] ?? "";
if (!in_array($category, CATEGORIES, true)) $category = "";
$sorts = ["new" => "新しい順", "satisfaction" => "満足度が高い順", "ease" => "申請しやすい順"];
$sort  = $_GET["sort"] ?? "new";
if (!is_string($sort) || !isset($sorts[$sort])) $sort = "new";

$list = $category === "" ? $rows : $groups[$category];
if ($sort !== "new") {
    usort($list, function ($a, $b) use ($sort) {
        return [$b[$sort], $b["date"]] <=> [$a[$sort], $a["date"]];
    });
}
?>
<!DOCTYPE html>
<html lang="ja">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>みんなのレビュー｜使ってよかった制度レビュー</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <header>
        <div class="inner">
            <h1>みんなのレビュー</h1>
            <p>使ってよかった制度を、★と体験談で探せます。</p>
            <nav><a href="index.php">投稿する</a><a href="read.php" aria-current="page">みんなのレビュー</a></nav>
        </div>
    </header>

    <main>
        <?php if (isset($_GET["done"])): ?>
            <p class="notice" role="status">投稿しました。ありがとうございます。</p>
        <?php endif; ?>

        <?php if ($total === 0): ?>
            <section class="empty">
                <h2>まだレビューがありません</h2>
                <p>最初の1件を投稿すると、ここにグラフとランキングが表示されます。</p>
                <a class="button" href="index.php">レビューを投稿する</a>
            </section>
        <?php else: ?>
            <div class="grid">
                <section>
                    <h2>満足度</h2>
                    <p class="score">
                        <strong><?= number_format(average($rows, "satisfaction"), 1) ?></strong>
                        <?= stars(average($rows, "satisfaction")) ?>
                        <span><?= $total ?>件のレビュー</span>
                    </p>
                    <?php foreach ($starCounts as $star => $count): ?>
                        <?= bar("★" . $star, $count / $total * 100, round($count / $total * 100) . "%（" . $count . "件）") ?>
                    <?php endforeach; ?>
                    <p class="sub">申請のしやすさの平均 <?= stars(average($rows, "ease")) ?> <?= number_format(average($rows, "ease"), 1) ?></p>
                </section>

                <section>
                    <h2>分野別のレビュー数</h2>
                    <?php foreach ($categoryCounts as $name => $count): ?>
                        <?= bar($name, $count / $maxCount * 100, $count . "件") ?>
                    <?php endforeach; ?>
                </section>

                <?php foreach ($rankings as $title => $ranking): ?>
                    <section>
                        <h2><?= h($title) ?></h2>
                        <ol class="ranking">
                            <?php foreach ($ranking as $item): ?>
                                <li>
                                    <span class="rank-name"><?= h($item["name"]) ?></span>
                                    <?= stars($item["score"]) ?>
                                    <span class="rank-score"><?= number_format($item["score"], 1) ?></span>
                                    <span class="rank-count"><?= $item["count"] ?>件</span>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    </section>
                <?php endforeach; ?>
            </div>

            <section id="list">
                <h2>レビュー一覧（<?= count($list) ?>件）</h2>

                <form class="filter" action="read.php#list" method="get">
                    <label>分野
                        <select name="category">
                            <option value="">すべて</option>
                            <?php foreach (CATEGORIES as $item): ?>
                                <option <?= $item === $category ? "selected" : "" ?>><?= h($item) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>並び順
                        <select name="sort">
                            <?php foreach ($sorts as $key => $label): ?>
                                <option value="<?= $key ?>" <?= $key === $sort ? "selected" : "" ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <button type="submit">表示する</button>
                </form>

                <?php if (count($list) === 0): ?>
                    <p>この分野のレビューはまだありません。</p>
                <?php else: ?>
                    <div class="table-wrap" tabindex="0" role="region" aria-label="レビュー一覧の表">
                        <table>
                            <thead>
                                <tr>
                                    <th>制度名</th>
                                    <th>満足度</th>
                                    <th>申請のしやすさ</th>
                                    <th>良かったこと</th>
                                    <th>コツ</th>
                                    <th>分野</th>
                                    <th>実施元</th>
                                    <th>利用年</th>
                                    <th>名前</th>
                                    <th>Email</th>
                                    <th>投稿日</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($list as $row): ?>
                                    <tr>
                                        <th scope="row"><?= h($row["seido"]) ?></th>
                                        <td><?= stars((int)$row["satisfaction"]) ?></td>
                                        <td><?= stars((int)$row["ease"]) ?></td>
                                        <td class="long"><?= nl2br(h($row["good"])) ?></td>
                                        <td class="long"><?= $row["tips"] === "" ? "なし" : nl2br(h($row["tips"])) ?></td>
                                        <td><?= h($row["category"]) ?></td>
                                        <td><?= h($row["provider"]) ?></td>
                                        <td><?= h($row["year"]) ?>年</td>
                                        <td><?= h($row["name"]) ?></td>
                                        <td>非公開</td>
                                        <td><?= h(substr($row["date"], 0, 10)) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <p class="note">投稿者の体験談です。制度の内容や条件は変わることがあるので、最新の情報は国や自治体の公式サイトで確認してください。</p>
    </main>
</body>

</html>
