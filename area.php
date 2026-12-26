<?php
require_once "funcs.php";

$rows = load_rows();

// 1. 選ばれた地域（URL の ?pref=...）を見る。無い地域なら未選択にする
$pref = $_GET["pref"] ?? "";
if (!in_array($pref, prefs(), true)) $pref = "";

// 2. 地域ごとの件数（地図に出す数字）
$counts = array_count_values(array_column($rows, "pref"));

// 3. 地域が同じレビューだけを取り出す
function filter_pref($rows, $pref)
{
    return array_filter($rows, function ($row) use ($pref) {
        return $row["pref"] === $pref;
    });
}

// 4. レビューのカードを並べる
function review_cards($rows)
{
?>
    <div class="cards">
        <?php foreach ($rows as $row): ?>
            <article class="card">
                <p class="tags"><span><?= h($row["category"]) ?></span><span><?= h($row["provider"]) ?></span></p>
                <h3><?= h($row["seido"]) ?></h3>
                <p class="scores">満足度 <?= stars((int)$row["satisfaction"]) ?><br>申請のしやすさ <?= stars((int)$row["ease"]) ?></p>
                <p><?= nl2br(h($row["good"])) ?></p>
                <?php if ($row["tips"] !== ""): ?>
                    <p class="tip"><strong>コツ</strong><br><?= nl2br(h($row["tips"])) ?></p>
                <?php endif; ?>
                <p class="note"><?= h($row["name"]) ?>さん・<?= h($row["year"]) ?>年に利用</p>
            </article>
        <?php endforeach; ?>
    </div>
<?php
}

page_header("area.php", "地域でさがす", "気になる地域を選ぶと、そこで使われた制度のレビューが出ます。");
?>

    <main>
        <section>
            <h2>気になる地域はどこ？</h2>
            <div class="map">
                <?php $number = 0; ?>
                <?php foreach (REGIONS as $region => $list): ?>
                    <?php $number++; ?>
                    <div class="region region-<?= $number ?>">
                        <h3><?= h($region) ?></h3>
                        <?php foreach ($list as $name => $position): ?>
                            <a href="<?= h("area.php?pref=" . rawurlencode($name) . "#result") ?>"
                                style="--x: <?= $position[0] ?>; --y: <?= $position[1] ?>"
                                <?= $name === $pref ? 'aria-current="true"' : "" ?>><?= h($name) ?><?php if (isset($counts[$name])): ?><small><?= $counts[$name] ?>件</small><?php endif; ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <?php if ($pref !== ""): ?>
            <?php $list = filter_pref($rows, $pref); ?>
            <section id="result">
                <h2><?= h($pref) ?>のレビュー（<?= count($list) ?>件）</h2>
                <?php if (count($list) === 0): ?>
                    <p>まだレビューがありません。この地域で使った制度があれば、最初の1件を投稿してください。</p>
                    <a class="button" href="index.php">レビューを投稿する</a>
                <?php else: ?>
                    <?php review_cards($list); ?>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <?php $common = filter_pref($rows, PREF_NONE); ?>
        <?php if (count($common) > 0): ?>
            <section>
                <h2>地域を選ばないレビュー（<?= count($common) ?>件）</h2>
                <?php review_cards($common); ?>
            </section>
        <?php endif; ?>

        <p class="note">自治体の制度そのものを調べるときは、<a href="https://www.iju-join.jp/support_search/index.html" target="_blank" rel="noopener">全国自治体支援制度検索（ニッポン移住・交流ナビ JOIN）</a>が便利です。レビューは投稿者の体験談なので、最新の条件は公式サイトで確認してください。</p>
    </main>
</body>

</html>
