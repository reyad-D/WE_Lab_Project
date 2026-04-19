<?php // includes/footer.php ?>
<footer class="footer">
  © <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.
</footer>

<div id="toast" class="toast"></div>
<script src="/realestate/app.js"></script>
<?php if (!empty($extraJs)) echo $extraJs; ?>
</body>
</html>
