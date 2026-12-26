<?php
require_once "funcs.php";
page_header("index.php", "使ってよかった制度レビュー", "国や自治体の制度を使った体験を、次に使う人へ。");
?>

    <main class="narrow">
        <p class="caution">投稿は誰でも読めます。病歴や収入、住所など、個人が特定される内容は書かないでください。</p>

        <!-- 入力した内容を write.php に POST で送る。受け取る側は name 属性を使う -->
        <form class="post" action="write.php" method="post">
            <h2>あなたについて</h2>
            <label>名前（ニックネーム可）
                <input type="text" name="name" required maxlength="50">
            </label>
            <label>Email
                <input type="email" name="email" required maxlength="200" aria-describedby="email-note">
            </label>
            <p class="note" id="email-note">Email は保存しますが、画面には表示しません。</p>

            <h2>使った制度</h2>
            <label>制度名
                <input type="text" name="seido" required maxlength="100" placeholder="例：ふるさと納税">
            </label>
            <div class="columns">
                <label>分野
                    <select name="category" required>
                        <option value="">選んでください</option>
                        <?php foreach (CATEGORIES as $item): ?>
                            <option><?= h($item) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>実施元
                    <select name="provider" required>
                        <option value="">選んでください</option>
                        <?php foreach (PROVIDERS as $item): ?>
                            <option><?= h($item) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>使った地域
                    <select name="pref" required>
                        <option value="">選んでください</option>
                        <option><?= h(PREF_NONE) ?></option>
                        <?php foreach (REGIONS as $region => $list): ?>
                            <optgroup label="<?= h($region) ?>">
                                <?php foreach ($list as $name => $position): ?>
                                    <option><?= h($name) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>利用した年
                    <select name="year" required>
                        <option value="">選んでください</option>
                        <?php foreach (years() as $year): ?>
                            <option value="<?= $year ?>"><?= $year ?>年</option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>

            <h2>評価</h2>
            <?php foreach (["satisfaction" => "満足度", "ease" => "申請のしやすさ"] as $key => $title): ?>
                <fieldset>
                    <legend><?= $title ?></legend>
                    <div class="star-input">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <label title="<?= $i ?>点"><input type="radio" name="<?= $key ?>" value="<?= $i ?>" aria-label="<?= $i ?>点" required><span aria-hidden="true">★</span></label>
                        <?php endfor; ?>
                    </div>
                </fieldset>
            <?php endforeach; ?>

            <label>良かったこと
                <textarea name="good" rows="5" required maxlength="1000"></textarea>
            </label>
            <label>これから使う人へのコツ（任意）
                <textarea name="tips" rows="3" maxlength="1000"></textarea>
            </label>

            <button type="submit">レビューを投稿する</button>
        </form>
    </main>
</body>

</html>
