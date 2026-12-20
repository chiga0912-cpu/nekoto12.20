<?php
declare(strict_types=1);

const MAX_QUANTITY_PER_PRODUCT = 10;
const CATEGORIES = ['麺類', '調味料', '菓子', '地酒', '工芸', '詰め合わせ'];
const TAX_CLASSES = ['食品', 'お酒', '雑貨'];
const PHOTO_KEYS = ['dry', 'fresh', 'oil', 'soy', 'sugar', 'sake', 'fan', 'gloves', 'chopsticks'];
const SHIPPING_STATES = ['受付済み', '発送準備中', '発送済み'];

function product(int $id): ?array
{
    return query('SELECT * FROM products WHERE id = ?', [$id])->fetch() ?: null;
}

function catalogPage(string $search, string $category, string $sort, int $page, int $size = 12): array
{
    $clauses = [];
    $params = [];
    if ($search !== '') {
        $clauses[] = 'LOCATE(?, name) > 0';
        $params[] = $search;
    }
    if (in_array($category, CATEGORIES, true)) {
        $clauses[] = 'category = ?';
        $params[] = $category;
    }
    $where = $clauses ? ' WHERE ' . implode(' AND ', $clauses) : '';
    $count = (int) query('SELECT COUNT(*) FROM products' . $where, $params)->fetchColumn();
    $pages = max(1, (int) ceil($count / $size));
    $page = min($pages, max(1, $page));
    $offset = ($page - 1) * $size;
    if (in_array($sort, ['low', 'high'], true)) {
        $rows = query("SELECT * FROM products$where ORDER BY id", $params)->fetchAll();
        usort($rows, static function (array $a, array $b) use ($sort): int {
            $diff =
                unitPrice($a['base_price'], $a['tax_class']) <=>
                unitPrice($b['base_price'], $b['tax_class']);
            return $sort === 'high' ? -$diff : $diff;
        });
        $rows = array_slice($rows, $offset, $size);
    } else {
        $rows = query(
            "SELECT * FROM products$where ORDER BY id LIMIT $size OFFSET $offset",
            $params,
        )->fetchAll();
    }
    return [$rows, $count, $page, $pages];
}
