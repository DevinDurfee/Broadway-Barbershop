</main>
<footer class="site-footer">
    <div class="footer-grid">
        <div>
            <strong class="footer-brand">Broadway Barbershop</strong>
            <p><?= e($contact['Walk-in policy'] ?? 'Walk-ins welcome.') ?></p>
        </div>
        <div>
            <?php if (!empty($contact['Address'])): ?><p><?= e($contact['Address']) ?></p><?php endif; ?>
            <?php if (!empty($contact['Phone'])): ?>
                <p><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $contact['Phone'])) ?>"><?= e($contact['Phone']) ?></a></p>
            <?php endif; ?>
        </div>
        <div>
            <a href="admin/">Staff login</a>
        </div>
    </div>
</footer>
<script src="assets/js/main.js"></script>
</body>
</html>
