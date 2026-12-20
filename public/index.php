<?php
declare(strict_types=1);
require __DIR__ . '/../src/web.php';
$search = input($_GET, 'q');
$category = input($_GET, 'category');
$sort = input($_GET, 'sort');
[$products, $total, $page, $pages] = catalogPage(
    $search,
    $category,
    $sort,
    integer(input($_GET, 'page')) ?? 1,
);
pageStart('香川の食と手しごと');
?>
<?php if (!$search && !$category && !$sort && $page === 1): ?>
<section class="hero">
    <div>
        <p class="kicker">さぬきセレクトのお取り寄せ</p>
        <h1>香川の食と
            <br>手しごと
        </h1>
        <p>讃岐の麺、小豆島の調味料、瀬戸内の工芸品。
            <br>香川の特産品を集めました。
        </p>
    </div>
    <div class="hero-still">
        <div class="photo oil"></div>
        <div class="caption">小豆島のオリーブオイル</div>
    </div>
</section>
<?php endif; ?>
<section aria-labelledby="catalog">
    <div class="heading">
        <h2 id="catalog">商品一覧</h2><span><?= $total ?>件</span>
    </div>
    <form class="filters" action="/" method="get">
        <label>商品名
            <input name="q" type="search" placeholder="うどん、醤油など" value="<?= h($search) ?>">
        </label>
        <label>カテゴリ<select name="category">
                <option value="">すべて</option><?php foreach (CATEGORIES as $c): ?>
                <option <?= $category === $c ? 'selected' : '' ?>><?= h($c) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>並べ替え<select name="sort"><?php foreach ([''=>'掲載順','low'=>'価格の安い順','high'=>'価格の高い順'] as $v=>$label): ?>
                <option value="<?= h($v) ?>" <?= $sort === $v ? 'selected' : '' ?>><?= h($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button>検索</button>
    </form>
    <div class="grid"><?php foreach ($products as $p): ?>
        <a class="card" href="/product.php?id=<?= $p['id'] ?>">
            <div class="photo <?= h($p['photo']) ?>"></div><small><?= h($p['category']) ?></small>
            <h3><?= h($p['name']) ?></h3>
            <p class="price"><?= yen(unitPrice((int)$p['base_price'], $p['tax_class'])) ?> <small>税込</small></p>
        </a>
        <?php endforeach; ?>
    </div>
    <?php if (!$products): ?><p>該当する商品がありません。検索条件を変えてお試しください。</p>
    <a href="/">すべての商品を見る</a>
    <?php endif; ?>
    <?php pageLinks('/', $page, $pages, ['q'=>$search,'category'=>$category,'sort'=>$sort]); ?>
</section>
<?php pageEnd(); ?>
