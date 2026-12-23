<?php
declare(strict_types=1);

// 예전 쪽지함 주소 → 새 쪽지함
$base = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
header('Location: ' . $base . '/index.php?act=memo', true, 302);
