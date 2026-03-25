</main>
<?php
$appJsPath = __DIR__ . '/../assets/js/app.js';
$appJsVersion = is_file($appJsPath) ? (string)filemtime($appJsPath) : '1';
$relatoriosJsPath = __DIR__ . '/../assets/js/relatorios-module.js';
$relatoriosJsVersion = is_file($relatoriosJsPath) ? (string)filemtime($relatoriosJsPath) : '1';
?>
<script src="https://unpkg.com/xlsx-populate/browser/xlsx-populate.min.js"></script>
<script src="assets/js/app.js?v=<?= htmlspecialchars($appJsVersion) ?>"></script>
<?php if (($activeTab ?? '') === 'relatorios'): ?>
<script src="assets/js/relatorios-module.js?v=<?= htmlspecialchars($relatoriosJsVersion) ?>"></script>
<?php endif; ?>
</body>
</html>



