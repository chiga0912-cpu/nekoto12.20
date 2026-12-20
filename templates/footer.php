</main>
<footer>
    <div class="wrap foot"><span class="brand">さぬきセレクト</span>
        <nav aria-label="フッター">
            <a href="/guide.php">ご利用ガイド</a>
            <a href="/admin/index.php">店舗管理</a>
            <?php if (isset($_SESSION['member_id'])): ?>
            <form method="post" action="/account/logout.php"><?= csrfField() ?>
                <button class="link">ログアウト</button>
            </form>
            <?php endif; ?>
        </nav>
    </div>
</footer>
</body>
</html>
