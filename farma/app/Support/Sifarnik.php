<?php

namespace App\Support;

use App\Models\Klasifikacija;
use App\Models\Spol;
use App\Models\Status;

/**
 * ID-evi iz šifarnika po nazivu (spol M/Ž, klasifikacija i status "Janje"),
 * da se ne oslanjamo na to da su ID-evi isti u svakoj bazi.
 */
final class Sifarnik
{
    private static array $kes = [];

    /** @param string $oznaka 'M' ili 'Z' */
    public static function spolId(string $oznaka): ?int
    {
        $trazi = $oznaka === 'M' ? ['M', 'MUŠKO', 'MUSKO'] : ['Ž', 'Z', 'ŽENSKO', 'ZENSKO'];

        return self::$kes['spol'][$oznaka] ??= Spol::all()
            ->first(fn ($s) => in_array(mb_strtoupper(trim((string) $s->naziv)), $trazi, true))
            ?->id_spol;
    }

    public static function klasifikacijaJanjeId(): ?int
    {
        return self::$kes['klasifikacija'] ??= Klasifikacija::where('naziv', 'Janje')->value('id_klasifikacija');
    }

    public static function statusJanjeId(): ?int
    {
        return self::$kes['status'] ??= Status::where('naziv', 'Janje')->value('id_status');
    }
}
