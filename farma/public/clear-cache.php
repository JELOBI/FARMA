<?php
/**
 * UPOZORENJE: Obriši ovaj fajl nakon upotrebe!
 * Privremeni helper za čišćenje cache-a i platform check fajla
 */

echo "<pre>";
echo "🔄 Čišćenje cache-a...\n\n";

$basePath = __DIR__ . '/..';
$deleted = [];
$errors = [];

// 1. Obriši platform_check.php (uzrok greške)
$platformCheck = $basePath . '/vendor/composer/platform_check.php';
if (file_exists($platformCheck)) {
    if (unlink($platformCheck)) {
        $deleted[] = "✅ vendor/composer/platform_check.php";
    } else {
        $errors[] = "❌ Nije moguće obrisati platform_check.php";
    }
}

// 2. Obriši route cache
$routeCache = $basePath . '/bootstrap/cache/routes-v7.php';
if (file_exists($routeCache)) {
    if (unlink($routeCache)) {
        $deleted[] = "✅ bootstrap/cache/routes-v7.php";
    }
}

// 3. Obriši config cache
$configCache = $basePath . '/bootstrap/cache/config.php';
if (file_exists($configCache)) {
    if (unlink($configCache)) {
        $deleted[] = "✅ bootstrap/cache/config.php";
    }
}

// 4. Očisti storage/framework/cache
$cacheDir = $basePath . '/storage/framework/cache/data';
if (is_dir($cacheDir)) {
    $count = 0;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($cacheDir, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
        if ($file->isFile() && unlink($file->getPathname())) {
            $count++;
        }
    }
    if ($count > 0) {
        $deleted[] = "✅ storage/framework/cache ($count fajlova)";
    }
}

// 5. Očisti view cache
$viewCache = $basePath . '/storage/framework/views';
if (is_dir($viewCache)) {
    $count = 0;
    foreach (glob($viewCache . '/*.php') as $file) {
        if (unlink($file)) {
            $count++;
        }
    }
    if ($count > 0) {
        $deleted[] = "✅ storage/framework/views ($count fajlova)";
    }
}

// Prikaz rezultata
if (!empty($deleted)) {
    echo "📦 Obrisani fajlovi:\n";
    foreach ($deleted as $msg) {
        echo "   $msg\n";
    }
}

if (!empty($errors)) {
    echo "\n⚠️  Greške:\n";
    foreach ($errors as $msg) {
        echo "   $msg\n";
    }
}

echo "\n✨ Završeno!\n";
echo "\n⚠️  VAŽNO: Obriši ovaj fajl (clear-cache.php) ODMAH!\n";
echo "\n🔄 Sada osvježi stranicu aplikacije.\n";
echo "</pre>";
