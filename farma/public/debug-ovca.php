<?php
/**
 * DEBUG HELPER - Prikazuje detaljnu grešku za ovca/detalji
 * OBRIŠI NAKON ŠTO OTKRIJEŠ PROBLEM!
 */

// Uključi prikaz svih grešaka
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h2>Debug: Ovca Detalji</h2>";
echo "<pre>";

try {
    // Učitaj Composer autoload (obavezno prije bootstrap/app.php)
    require_once __DIR__ . '/../vendor/autoload.php';

    // Učitaj Laravel aplikaciju
    $app = require_once __DIR__ . '/../bootstrap/app.php';
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    $kernel->bootstrap();

    // Simuliraj prijavljenog korisnika za tačniji test view-a
    $debugUser = App\Models\User::whereIn('role', ['admin', 'farmer', 'worker'])->first();
    if ($debugUser) {
        Illuminate\Support\Facades\Auth::login($debugUser);
        echo "👤 Debug login: {$debugUser->name} ({$debugUser->role})\n\n";
    }
    
    echo "✅ Laravel učitan\n\n";
    
    // Test CIPS
    $cips = '108CRVENA';
    echo "🔍 Tražim ovcu: $cips\n\n";
    
    // Pronađi ovcu
    $ovca = App\Models\Ovca::find($cips);
    
    if (!$ovca) {
        echo "❌ Ovca nije pronađena\n";
        exit;
    }
    
    echo "✅ Ovca pronađena: {$ovca->cips}\n\n";
    
    // Test relacije jednu po jednu
    echo "📊 Test relacija:\n";
    
    try {
        $spol = $ovca->spolRel;
        echo "  ✅ spolRel: " . ($spol ? $spol->naziv : 'null') . "\n";
    } catch (Exception $e) {
        echo "  ❌ spolRel: " . $e->getMessage() . "\n";
    }
    
    try {
        $vrsta = $ovca->vrstaRel;
        echo "  ✅ vrstaRel: " . ($vrsta ? $vrsta->naziv : 'null') . "\n";
    } catch (Exception $e) {
        echo "  ❌ vrstaRel: " . $e->getMessage() . "\n";
    }
    
    try {
        $grupa = $ovca->grupaRel;
        echo "  ✅ grupaRel: " . ($grupa ? $grupa->naziv : 'null') . "\n";
    } catch (Exception $e) {
        echo "  ❌ grupaRel: " . $e->getMessage() . "\n";
    }
    
    try {
        $status = $ovca->statusRel;
        echo "  ✅ statusRel: " . ($status ? $status->naziv : 'null') . "\n";
    } catch (Exception $e) {
        echo "  ❌ statusRel: " . $e->getMessage() . "\n";
    }
    
    try {
        $porijeklo = $ovca->porijekloRel;
        echo "  ✅ porijekloRel: " . ($porijeklo ? $porijeklo->naziv : 'null') . "\n";
    } catch (Exception $e) {
        echo "  ❌ porijekloRel: " . $e->getMessage() . "\n";
    }
    
    try {
        $klasifikacija = $ovca->klasifikacijaRel;
        echo "  ✅ klasifikacijaRel: " . ($klasifikacija ? $klasifikacija->naziv : 'null') . "\n";
    } catch (Exception $e) {
        echo "  ❌ klasifikacijaRel: " . $e->getMessage() . "\n";
    }
    
    try {
        $stala = $ovca->stalaRel;
        echo "  ✅ stalaRel: " . ($stala ? $stala->naziv : 'null') . "\n";
    } catch (Exception $e) {
        echo "  ❌ stalaRel: " . $e->getMessage() . "\n";
    }
    
    try {
        $tor = $ovca->torRel;
        echo "  ✅ torRel: " . ($tor ? $tor->naziv : 'null') . "\n";
    } catch (Exception $e) {
        echo "  ❌ torRel: " . $e->getMessage() . "\n";
    }
    
    echo "\n📋 Ostali podaci:\n";
    
    try {
        $lijekovi = App\Models\LijekPrimjena::where('id_ovca', $cips)->count();
        echo "  ✅ Lijekovi: $lijekovi\n";
    } catch (Exception $e) {
        echo "  ❌ Lijekovi: " . $e->getMessage() . "\n";
    }
    
    try {
        $mjerenja = App\Models\MjerenjeTeZine::where('id_ovca', $cips)->count();
        echo "  ✅ Mjerenja: $mjerenja\n";
    } catch (Exception $e) {
        echo "  ❌ Mjerenja: " . $e->getMessage() . "\n";
    }
    
    try {
        $janjenja = App\Models\Janjenje::where('id_majka', $cips)->count();
        echo "  ✅ Janjenja: $janjenja\n";
    } catch (Exception $e) {
        echo "  ❌ Janjenja: " . $e->getMessage() . "\n";
    }
    
    try {
        $premjestanja = App\Models\Premjestanje::where('id_ovca', $cips)->count();
        echo "  ✅ Premještanja: $premjestanja\n";
    } catch (Exception $e) {
        echo "  ❌ Premještanja: " . $e->getMessage() . "\n";
    }
    
    try {
        $potomci = App\Models\Ovca::where('broj_oca', $cips)->orWhere('broj_majke', $cips)->count();
        echo "  ✅ Potomci: $potomci\n";
    } catch (Exception $e) {
        echo "  ❌ Potomci: " . $e->getMessage() . "\n";
    }
    
    try {
        $parenja = App\Models\Parenje::where('id_ovca', $cips)->count();
        echo "  ✅ Parenja: $parenja\n";
    } catch (Exception $e) {
        echo "  ❌ Parenja: " . $e->getMessage() . "\n";
    }
    
    echo "\n🧪 Test kontrolera + render view-a (isto kao ruta /ovca/{cips})\n";
    try {
        $controller = new App\Http\Controllers\OvcaController();
        $response = $controller->detalji($cips);
        if ($response instanceof Illuminate\View\View) {
            $response->render();
            echo "  ✅ Kontroler i view render prošli bez greške\n";
        } else {
            echo "  ✅ Kontroler vratio response tip: " . get_class($response) . "\n";
        }
    } catch (Throwable $e) {
        echo "  ❌ Greška u kontroleru/view-u:\n";
        echo "     Message: " . $e->getMessage() . "\n";
        echo "     File: " . $e->getFile() . ":" . $e->getLine() . "\n";
    }

    echo "\n✨ Sve provjere završene!\n";
    
} catch (Throwable $e) {
    echo "\n❌ GREŠKA:\n";
    echo "Message: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . ":" . $e->getLine() . "\n";
    echo "\nStack trace:\n" . $e->getTraceAsString();
}

echo "</pre>";
echo "<hr>";
echo "<p><strong>⚠️ OBRIŠI ovaj fajl (debug-ovca.php) nakon što otkriješ problem!</strong></p>";
