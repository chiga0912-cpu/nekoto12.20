<?php
declare(strict_types=1);
require __DIR__ . '/../../src/web.php';
requireMember(true);
$id = isset($_GET['id']) ? integer(input($_GET, 'id')) : 0;
$item = $id ? product($id) : null;
if ($id === null || ($id && !$item)) {
    failPage(404, '商品が見つかりません。');
}
$values = $item ?: [
    'name' => '',
    'category' => '麺類',
    'tax_class' => '食品',
    'base_price' => '',
    'stock' => 0,
    'chilled' => 0,
    'photo' => 'dry',
    'description' => '',
];
$error = '';
$revision = $item['revision'] ?? 0;
if (isPost()) {
    $revision = integer(input($_POST, 'revision')) ?? 0;
    foreach (
        ['name', 'category', 'tax_class', 'base_price', 'stock', 'photo', 'description']
        as $field
    ) {
        $values[$field] = input($_POST, $field);
    }
    $values['chilled'] = isset($_POST['chilled']) ? 1 : 0;
    $price = integer($values['base_price'], 1, 10000000);
    $stock = integer($values['stock'], 0, 1000000);
    if (
        $values['name'] === '' ||
        mb_strlen($values['name']) > 100 ||
        mb_strlen($values['description']) > 500 ||
        !in_array($values['category'], CATEGORIES, true) ||
        !in_array($values['tax_class'], TAX_CLASSES, true) ||
        !in_array($values['photo'], PHOTO_KEYS, true) ||
        $price === null ||
        $stock === null
    ) {
        $error = '入力内容を確認してください。価格は1〜1,000万円、在庫は0〜100万点です。';
    } else {
        $params = [
            $values['name'],
            $values['category'],
            $values['tax_class'],
            $price,
            $stock,
            $values['chilled'],
            $values['photo'],
            $values['description'],
        ];
        if ($id) {
            $params[] = $id;
            $params[] = $revision;
            $updated = query(
                'UPDATE products SET name=?,category=?,tax_class=?,base_price=?,stock=?,chilled=?,photo=?,description=?,revision=revision+1 WHERE id=? AND revision=?',
                $params,
            );
            if (!$updated->rowCount()) {
                failPage(409, '在庫または商品情報が変更されました。商品管理から開き直してください。');
            }
        } else {
            query(
                'INSERT INTO products (name,category,tax_class,base_price,stock,chilled,photo,description) VALUES (?,?,?,?,?,?,?,?)',
                $params,
            );
        }
        redirect('/admin/index.php');
    }
}
$title = $id ? '商品を編集' : '商品を登録';
pageStart($title);
?>
<a class="back" href="/admin/index.php">← 商品管理</a>
<h1><?= h($title) ?></h1>
<form method="post" class="panel form wide"><?= csrfField() ?>
    <?php if ($id): ?>
    <input name="revision" type="hidden" value="<?= $revision ?>">
    <?php endif; ?>
    <?php if ($error): ?>
    <p role="alert" class="error"><?= h($error) ?></p>
    <?php endif; ?>
    <label>商品名
        <input name="name" value="<?= h($values['name']) ?>" maxlength="100" required>
    </label>
    <?php foreach (['category'=>['カテゴリ', CATEGORIES], 'tax_class'=>['税区分', TAX_CLASSES]] as $field=>[$label,$options]): ?>
    <label><?= $label ?><select name="<?= $field ?>"><?php foreach ($options as $v): ?>
            <option <?= $v === $values[$field] ? 'selected' : '' ?>><?= h($v) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <?php endforeach; ?>
    <label>税抜価格（円）
        <input name="base_price" type="number" min="1" max="10000000" value="<?= h($values['base_price']) ?>" required>
    </label>
    <label>在庫
        <input name="stock" type="number" min="0" max="1000000" value="<?= h($values['stock']) ?>" required>
    </label>
    <label class="check">
        <input name="chilled" type="checkbox" <?= $values['chilled'] ? 'checked' : '' ?>> 冷蔵商品
    </label>
    <label>商品写真<select name="photo">
            <?php foreach (array_combine(PHOTO_KEYS, ['乾麺','生麺','オイル','醤油','干菓子','地酒','うちわ','手袋','箸']) as $key=>$label): ?>
            <option value="<?= $key ?>" <?= $key === $values['photo'] ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>商品説明<textarea name="description" maxlength="500"><?= h($values['description']) ?></textarea>
    </label>
    <button>保存する</button>
</form><?php pageEnd(); ?>
