<?php

namespace App\Services;

class FarmEntryParser
{
    /**
     * Šifrarnik statusa - mora odgovarati ID-evima iz klijentovog softvera.
     */
    public const STATUS_MAP = [
        'JANJE'    => ['id' => 6,  'naziv' => 'Janje',          'is_new_lamb' => true,  'requires_father' => true],
        'NAP'      => ['id' => 7,  'naziv' => 'Naparene',       'is_new_lamb' => false, 'requires_father' => true],
        'PLAN'     => ['id' => 8,  'naziv' => 'Plan parenja',   'is_new_lamb' => false, 'requires_father' => true],
        'SKART'    => ['id' => 9,  'naziv' => 'Škart ovce',     'is_new_lamb' => false, 'requires_father' => false],
        'AKIKE'    => ['id' => 10, 'naziv' => '3mth-akike',     'is_new_lamb' => false, 'requires_father' => false],
        'MESO'     => ['id' => 11, 'naziv' => '3mth-meso',      'is_new_lamb' => false, 'requires_father' => false],
        'KURBANI'  => ['id' => 12, 'naziv' => '3mth-kurbani',   'is_new_lamb' => false, 'requires_father' => false],
        'RASPLOD'  => ['id' => 13, 'naziv' => '3mth-rasplod',   'is_new_lamb' => false, 'requires_father' => false],
        'MRTVA'     => ['id' => 14, 'naziv' => 'Mrtva ovca',     'is_new_lamb' => false, 'requires_father' => false],
    ];

    /**
     * Parsira jednu poruku sa Telegrama.
     *
     * Format za novo janje:
     *   S<staja> JANJE <interni_broj> <boja> <R|E> [otac]
     *   npr: S1 JANJE 8 ZELENA R 068
     *
     * Format za postojeće ovce:
     *   S<staja> <STATUS> <zadnjih_5_brojeva> [otac - samo NAP/PLAN]
     *   npr: S1 NAP 56313 068
     *
     * @return array{success: bool, data?: array, error?: string}
     */
    public function parse(string $text): array
    {
        $text = trim($text);
        $tokens = preg_split('/\s+/', $text);

        if (count($tokens) < 3) {
            return $this->fail('Poruka ima premalo dijelova. Format: S<staja> STATUS ... (npr. S1 NAP 56313)');
        }

        // --- Staja ---
        $stajaToken = strtoupper(array_shift($tokens));
        if (!preg_match('/^S(\d{1,3})$/', $stajaToken, $m)) {
            return $this->fail("Nisam prepoznao broj staje u '{$stajaToken}'. Očekujem format npr. S1, S2, S12.");
        }
        $staja = (int) $m[1];

        // --- Status ---
        $statusToken = strtoupper(array_shift($tokens));
        if (!isset(self::STATUS_MAP[$statusToken])) {
            $validCodes = implode(', ', array_keys(self::STATUS_MAP));
            return $this->fail("Nepoznat status '{$statusToken}'. Dozvoljeno: {$validCodes}.");
        }
        $status = self::STATUS_MAP[$statusToken];

        $data = [
            'staja' => $staja,
            'status_id' => $status['id'],
            'status_naziv' => $status['naziv'],
            'status_kod' => $statusToken,
            'id_as_a_calve' => null,
            'gender' => null,
            'zadnjih_5_brojeva_id' => null,
            'fathers_id' => null,
            'napomena' => null,
        ];

        if ($status['is_new_lamb']) {
            return $this->parseNewLamb($tokens, $data);
        }

        return $this->parseExistingSheep($tokens, $data, $status['requires_father']);
    }

    private function parseNewLamb(array $tokens, array $data): array
    {
        // Očekujemo: <interni_broj> <boja> <R|E> [otac...]
        if (count($tokens) < 3) {
            return $this->fail('Za JANJE očekujem: interni broj, boju i pol (R/E). Npr: S1 JANJE 8 ZELENA R 068');
        }

        $interniBroj = array_shift($tokens);
        if (!preg_match('/^\d+$/', $interniBroj)) {
            return $this->fail("Interni broj janjeta mora biti broj, dobio sam '{$interniBroj}'.");
        }

        $boja = strtoupper(array_shift($tokens));
        if (!preg_match('/^[A-ZŠĐČĆŽ]+$/u', $boja)) {
            return $this->fail("Boja markice izgleda neispravno: '{$boja}'.");
        }

        $pol = strtoupper(array_shift($tokens));
        if (!in_array($pol, ['R', 'E'], true)) {
            return $this->fail("Pol mora biti R (žensko) ili E (mušlo/ovan), dobio sam '{$pol}'.");
        }

        // Ostatak tokena (ako ima) je otac - može sadržavati crtice (CIPS format)
        $otac = count($tokens) > 0 ? implode(' ', $tokens) : null;

        $data['id_as_a_calve'] = "{$interniBroj} {$boja}";
        $data['gender'] = $pol;
        $data['fathers_id'] = $otac;

        return ['success' => true, 'data' => $data];
    }

    private function parseExistingSheep(array $tokens, array $data, bool $requiresFather): array
    {
        if (count($tokens) < 1) {
            return $this->fail('Nedostaje broj ovce (zadnjih 5 cifara CIPS oznake).');
        }

        $zadnjih5 = array_shift($tokens);
        if (!preg_match('/^\d{1,5}$/', $zadnjih5)) {
            return $this->fail("Broj ovce mora biti do 5 cifara, dobio sam '{$zadnjih5}'.");
        }
        // Popuni nulama slijeva do 5 cifara radi konzistentnog formata (npr. 296 -> 00296)
        $zadnjih5 = str_pad($zadnjih5, 5, '0', STR_PAD_LEFT);

        $otac = count($tokens) > 0 ? implode(' ', $tokens) : null;

        if ($requiresFather && !$otac) {
            return $this->fail("Za status {$data['status_kod']} je potreban i broj oca (ovna). Npr: S1 {$data['status_kod']} {$zadnjih5} 068");
        }

        $data['zadnjih_5_brojeva_id'] = $zadnjih5;
        $data['fathers_id'] = $otac;

        // Ako ima još tekst nakon oca kod statusa koji ne traže oca, tretiraj kao napomenu
        if (!$requiresFather && $otac) {
            $data['napomena'] = $otac;
            $data['fathers_id'] = null;
        }

        return ['success' => true, 'data' => $data];
    }

    private function fail(string $message): array
    {
        return ['success' => false, 'error' => $message];
    }

    /**
     * Kratak čitljiv opis unosa za poruku potvrde koju bot šalje nazad.
     */
    public static function describe(array $data): string
    {
        $lines = [];
        $lines[] = "Staja: {$data['staja']}";
        $lines[] = "Status: {$data['status_naziv']}";

        if ($data['id_as_a_calve']) {
            $lines[] = "Oznaka (privremena): {$data['id_as_a_calve']}";
            $lines[] = "Pol: " . ($data['gender'] === 'R' ? 'Žensko' : 'Mušlo (ovan)');
        }
        if ($data['zadnjih_5_brojeva_id']) {
            $lines[] = "Broj ovce: {$data['zadnjih_5_brojeva_id']}";
        }
        if ($data['fathers_id']) {
            $lines[] = "Otac: {$data['fathers_id']}";
        }
        if ($data['napomena']) {
            $lines[] = "Napomena: {$data['napomena']}";
        }

        return implode("\n", $lines);
    }
}
