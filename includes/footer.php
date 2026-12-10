<footer class="site-footer">
    <div class="container">
        <div class="footer-top"><div><a class="footer-logo" href="/">clothify®</a><p>Good clothes. More stories.</p></div><div class="footer-links"><a href="/catalog.php">Jelajahi koleksi ↗</a><?php if ((user()['role'] ?? '') === 'admin'): ?><a href="/admin/orders.php">Kelola pesanan</a><?php else: ?><a href="/orders.php">Pesanan saya</a><?php endif; ?><a href="/login.php">Akun saya</a></div></div>
        <div class="footer-bottom"><span>© <?= date('Y') ?> Clothify Thrift</span><span>Curated with care. Worn with character.</span></div>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
