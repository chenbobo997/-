<?php
/**
 * Agent Workshop - PHP Environment Setup
 * Fixes common PHP configuration issues
 */

$iniPath = 'D:/PHP/php.ini';

if (!file_exists($iniPath)) {
    echo "[ERROR] php.ini not found at: $iniPath\n";
    exit(1);
}

$content = file_get_contents($iniPath);
$changed = false;

// 1. Enable extension_dir
if (strpos($content, 'extension_dir = "ext"') === false) {
    $content = preg_replace('/^;extension_dir = "ext"/m', 'extension_dir = "ext"', $content);
    $changed = true;
    echo "  - Enabled extension_dir\n";
}

// 2. Enable pdo_sqlite
if (strpos($content, 'extension=pdo_sqlite') === false || strpos($content, ';extension=pdo_sqlite') !== false) {
    $content = preg_replace('/^;extension=pdo_sqlite/m', 'extension=pdo_sqlite', $content);
    $changed = true;
    echo "  - Enabled pdo_sqlite\n";
}

// 3. Enable sqlite3
if (strpos($content, 'extension=sqlite3') === false || strpos($content, ';extension=sqlite3') !== false) {
    $content = preg_replace('/^;extension=sqlite3/m', 'extension=sqlite3', $content);
    $changed = true;
    echo "  - Enabled sqlite3\n";
}

if ($changed) {
    @copy($iniPath, $iniPath . '.bak');
    file_put_contents($iniPath, $content);
    echo "  [OK] php.ini updated successfully\n";
    echo "  [OK] Backup saved as php.ini.bak\n";
} else {
    echo "  [OK] php.ini already configured correctly\n";
}

echo "\n[CHECK] Extension status:\n";
echo "  pdo_sqlite: " . (extension_loaded('pdo_sqlite') ? 'OK' : 'NOT LOADED (restart may be needed)') . "\n";
echo "  sqlite3:     " . (extension_loaded('sqlite3') ? 'OK' : 'NOT LOADED (restart may be needed)') . "\n";
echo "\nDone!\n";
