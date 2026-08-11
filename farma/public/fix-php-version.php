<?php
/**
 * HITNO POPRAVI - Obriši platform_check.php
 * Nakon pokretanja, obriši ovaj fajl!
 */

$platformCheck = __DIR__ . '/../vendor/composer/platform_check.php';

if (file_exists($platformCheck)) {
    if (unlink($platformCheck)) {
        echo "✅ SUCCESS! platform_check.php je obrisan.<br><br>";
        echo "🔄 Sada ODMAH:<br>";
        echo "1. Obriši ovaj fajl (fix-php-version.php)<br>";
        echo "2. Osvježi aplikaciju: <a href='./'>Klikni ovdje</a><br>";
    } else {
        echo "❌ GREŠKA: Nije moguće obrisati fajl. Proveri dozvole (permissions).<br>";
        echo "File path: $platformCheck";
    }
} else {
    echo "⚠️ platform_check.php ne postoji ili je već obrisan.<br>";
    echo "Pokušaj da otvoriš aplikaciju: <a href='./'>Klikni ovdje</a>";
}
