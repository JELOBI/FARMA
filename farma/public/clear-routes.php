<?php
/**
 * Očisti Laravel route cache
 * Nakon pokretanja, obriši ovaj fajl!
 */

echo "<pre>";
echo "🔄 Čišćenje route cache-a...\n\n";

$basePath = __DIR__ . '/..';
$deleted = [];

// Obriši sve moguće route cache fajlove
$routeCacheFiles = [
    'bootstrap/cache/routes-v7.php',
    'bootstrap/cache/routes.php',
    'storage/framework/cache/routes-v7.php',
    'storage/framework/cache/routes.php',
];

foreach ($routeCacheFiles as $file) {
    $fullPath = $basePath . '/' . $file;
    if (file_exists($fullPath)) {
        if (unlink($fullPath)) {
            $deleted[] = "✅ Obrisan: $file";
        } else {
            $deleted[] = "❌ Greška pri brisanju: $file";
        }
    }
}

// Obriši config cache
$configCache = $basePath . '/bootstrap/cache/config.php';
if (file_exists($configCache)) {
    if (unlink($configCache)) {
        $deleted[] = "✅ Obrisan: bootstrap/cache/config.php";
    }
}

// Obriši services cache
$servicesCache = $basePath . '/bootstrap/cache/services.php';
if (file_exists($servicesCache)) {
    if (unlink($servicesCache)) {
        $deleted[] = "✅ Obrisan: bootstrap/cache/services.php";
    }
}

if (empty($deleted)) {
    echo "ℹ️  Nema cache fajlova za brisanje.\n";
} else {
    foreach ($deleted as $msg) {
        echo "$msg\n";
    }
}

echo "\n✨ Gotovo!\n";
echo "\n🔄 Sada:\n";
echo "1. Obriši ovaj fajl (clear-routes.php)\n";
echo "2. Osvježi admin stranicu i probaj ponovo\n";
echo "</pre>";
