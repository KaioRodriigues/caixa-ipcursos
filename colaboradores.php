<?php
declare(strict_types=1);

$appRoot = is_dir(__DIR__ . '/libs') ? __DIR__ : dirname(__DIR__);
require_once $appRoot . '/libs/PageAuth.php';

requirePageLogin(true);

header('Location: configuracoes.php?aba=colaboradores');
exit;
