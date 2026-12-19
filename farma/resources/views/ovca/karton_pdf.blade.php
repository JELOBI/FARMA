<!DOCTYPE html>
<html lang="bs">
<head>
    <meta charset="UTF-8">
    <title>Karton ovce — {{ $ovca->cips }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222; background: #fff; }
        h1, h2, h3 { margin: 0; }

        /* Header */
        .header { background: #2d6a4f; color: #fff; padding: 12px 16px; border-radius: 4px; margin-bottom: 14px; }
        .header h1 { font-size: 16px; }
        .header .sub { font-size: 10px; opacity: 0.8; margin-top: 3px; }

        /* Section title */
        .section-title {
            background: #40916c; color: #fff; padding: 4px 10px;
            font-size: 11px; font-weight: bold; margin: 12px 0 6px 0; border-radius: 3px;
        }

        /* Two-column info grid */
        .info-grid { width: 100%; border-collapse: collapse; }
        .info-grid td { padding: 3px 6px; vertical-align: top; border-bottom: 1px solid #e8e8e8; }
        .info-grid td:first-child { width: 38%; color: #555; font-size: 10px; }
        .info-grid td:last-child { font-weight: 600; }

        /* Tables */
        .data-table { width: 100%; border-collapse: collapse; margin-top: 2px; font-size: 10px; }
        .data-table th { background: #f0f4f0; padding: 4px 6px; text-align: left; font-size: 10px; border-bottom: 1px solid #ccc; }
        .data-table td { padding: 3px 6px; border-bottom: 1px solid #eee; vertical-align: top; }
        .data-table tr:nth-child(even) td { background: #fafafa; }

        /* Status badges (text-based for PDF) */
        .badge-success { color: #155724; font-weight: bold; }
        .badge-danger  { color: #721c24; font-weight: bold; }

        /* Footer */
        .footer { margin-top: 20px; border-top: 1px solid #ccc; padding-top: 6px; font-size: 9px; color: #888; }
        .footer .right { float: right; }

        .no-data { color: #888; font-style: italic; padding: 4px 6px; }
    </style>
</head>
<body>

    <div class="header">
        <h1>Karton ovce — CIPS: {{ $ovca->cips }}</h1>
        <div class="sub">Datum ispisa: {{ now()->format('d.m.Y H:i') }}</div>
    </div>

    {{-- Osnovni podaci --}}
    <div class="section-title">Osnovni podaci</div>
    <table class="info-grid">
        <tr>
            <td>CIPS broj:</td>
            <td>{{ $ovca->cips }}</td>
        </tr>
        <tr>
            <td>Spol:</td>
            <td>{{ $ovca->spolRel->naziv ?? '—' }}</td>
        </tr>
        <tr>
            <td>Vrsta / Pasmina:</td>
            <td>{{ $ovca->vrstaRel->naziv ?? '—' }}</td>
        </tr>
        <tr>
            <td>Datum rođenja:</td>
            <td>{{ $ovca->datum_rodjenja ? \Carbon\Carbon::parse($ovca->datum_rodjenja)->format('d.m.Y') : '—' }}</td>
        </tr>
        <tr>
            <td>CIPS oca / majke:</td>
            <td>{{ $ovca->broj_oca ?? '—' }} / {{ $ovca->broj_majke ?? '—' }}</td>
        </tr>
        <tr>
            <td>Štala / Tor:</td>
            <td>{{ $ovca->stalaRel->naziv ?? '—' }}{{ $ovca->torRel ? ' / ' . $ovca->torRel->naziv : '' }}</td>
        </tr>
        <tr>
            <td>Grupa:</td>
            <td>{{ $ovca->grupaRel->naziv ?? '—' }}</td>
        </tr>
        <tr>
            <td>Status:</td>
            <td>
                @if($ovca->uginuce)
                    <span class="badge-danger">{{ $ovca->razlog_izlaska_naziv }}</span>
                @else
                    <span class="badge-success">Aktivna</span>
                @endif
            </td>
        </tr>
        @if($ovca->uginuce && $ovca->datum_izlaska)
        <tr>
            <td>Datum izlaska:</td>
            <td>{{ $ovca->datum_izlaska->format('d.m.Y') }}@if($ovca->napomena_izlaska) — {{ $ovca->napomena_izlaska }}@endif</td>
        </tr>
        @endif
        @if($ovca->RFID)
        <tr>
            <td>RFID:</td>
            <td>{{ $ovca->rfid_formatiran }}</td>
        </tr>
        @endif
    </table>

    {{-- Klasifikacija --}}
    <div class="section-title">Klasifikacija</div>
    <table class="info-grid">
        <tr>
            <td>Klasifikacija:</td>
            <td>{{ $ovca->klasifikacijaRel->naziv ?? '—' }}</td>
        </tr>
        <tr>
            <td>Porijeklo:</td>
            <td>{{ $ovca->porijekloRel->naziv ?? '—' }}</td>
        </tr>
        <tr>
            <td>Broj janjenja:</td>
            <td>{{ $ovca->broj_janjenja ?? 0 }}</td>
        </tr>
    </table>

    {{-- Evidencija lijekova --}}
    <div class="section-title">Evidencija lijekova</div>
    @if($lijekovi_primjena->isNotEmpty())
    <table class="data-table">
        <thead>
            <tr>
                <th>Lijek</th>
                <th>Datum</th>
                <th>Doza</th>
                <th>Napomena</th>
            </tr>
        </thead>
        <tbody>
            @foreach($lijekovi_primjena as $lp)
            <tr>
                <td>{{ $lp->lijek->naziv ?? '—' }}</td>
                <td>{{ $lp->datum ? \Carbon\Carbon::parse($lp->datum)->format('d.m.Y') : '—' }}</td>
                <td>{{ $lp->doza ?? '—' }}</td>
                <td>{{ $lp->napomena ?? '—' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @else
        <div class="no-data">Nema evidencije lijekova.</div>
    @endif

    {{-- Mjerenja težine --}}
    <div class="section-title">Mjerenja težine</div>
    @if($mjerenja->isNotEmpty())
    <table class="data-table">
        <thead>
            <tr>
                <th>Datum</th>
                <th>Težina (kg)</th>
                <th>Napomena</th>
            </tr>
        </thead>
        <tbody>
            @foreach($mjerenja as $m)
            <tr>
                <td>{{ $m->datum ? \Carbon\Carbon::parse($m->datum)->format('d.m.Y') : '—' }}</td>
                <td>{{ number_format($m->tezina, 1, ',', '.') }}</td>
                <td>{{ $m->napomena ?? '—' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @else
        <div class="no-data">Nema zabilježenih mjerenja težine.</div>
    @endif

    {{-- Evidencija janjenja --}}
    @if($ovca->spolRel && strtolower($ovca->spolRel->naziv) !== 'muško' && strtolower($ovca->spolRel->naziv) !== 'ovan')
    <div class="section-title">Evidencija janjenja</div>
    @if($janjenja->isNotEmpty())
    <table class="data-table">
        <thead>
            <tr>
                <th>Datum</th>
                <th>Janjadi</th>
                <th>Mrtvorođenih</th>
                <th>Napomena</th>
            </tr>
        </thead>
        <tbody>
            @foreach($janjenja as $j)
            <tr>
                <td>{{ $j->datum ? \Carbon\Carbon::parse($j->datum)->format('d.m.Y') : '—' }}</td>
                <td>{{ $j->broj_janjadi }}</td>
                <td>{{ $j->broj_mrtvih ?? 0 }}</td>
                <td>{{ $j->napomena ?? '—' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @else
        <div class="no-data">Nema evidencije janjenja.</div>
    @endif
    @endif

    {{-- Historija premještanja --}}
    <div class="section-title">Historija premještanja</div>
    @if($premjestanja->isNotEmpty())
    <table class="data-table">
        <thead>
            <tr>
                <th>Datum</th>
                <th>Iz</th>
                <th>U</th>
                <th>Napomena</th>
            </tr>
        </thead>
        <tbody>
            @foreach($premjestanja as $pr)
            <tr>
                <td>{{ $pr->datum ? \Carbon\Carbon::parse($pr->datum)->format('d.m.Y') : '—' }}</td>
                <td>
                    {{ $pr->staraStala->naziv ?? '—' }}
                    @if($pr->stariTor) / {{ $pr->stariTor->naziv }} @endif
                </td>
                <td>
                    {{ $pr->novaStala->naziv ?? '—' }}
                    @if($pr->noviTor) / {{ $pr->noviTor->naziv }} @endif
                </td>
                <td>{{ $pr->napomena ?? '—' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @else
        <div class="no-data">Nema historije premještanja.</div>
    @endif

    <div class="footer">
        <span class="right">CIPS: {{ $ovca->cips }}</span>
        Generirano iz FARMA sustava &mdash; {{ now()->format('d.m.Y') }}
    </div>

</body>
</html>
