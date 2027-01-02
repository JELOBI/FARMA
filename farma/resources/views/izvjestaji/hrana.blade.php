@extends('layouts.app')
@section('title', 'Potrošnja hrane')
@php use App\Support\Kolicina; @endphp

@section('content')
<div class="container mt-4 mb-5">
    @include('izvjestaji._zaglavlje', [
        'naslov' => 'Potrošnja hrane',
        'podnaslov' => $od->format('d.m.Y') . ' – ' . $do->format('d.m.Y'),
    ])

    @include('izvjestaji._period')

    @if($stala)
        <p class="small text-muted">Prikazana su samo mješanja upisana za ovu štalu. Zalihe su zajedničke, pa se vide kad izabereš sve štale.</p>
    @else
        <div class="panel mb-4">
            <div class="panel-naslov"><h2>Stanje i promet</h2></div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr><th>Hranivo</th><th class="text-end">Na početku</th><th class="text-end">Zaduženo</th><th class="text-end">U mixerici</th><th class="text-end">Otpis / izdavanje</th><th class="text-end">Korekcija</th><th class="text-end">Na kraju</th><th class="text-end">Nabavka (KM)</th></tr></thead>
                    <tbody>
                        @forelse($kartica as $k)
                            <tr>
                                <td class="fw-semibold">{{ $k->hranivo->naziv }}</td>
                                @foreach([$k->pocetak, $k->ulaz, $k->mjesanje, $k->otpis, $k->korekcija] as $kg)
                                    <td class="text-end text-nowrap">{{ Kolicina::tekst($kg) }}</td>
                                @endforeach
                                <td class="text-end text-nowrap fw-bold">{{ Kolicina::tekst($k->kraj) }}</td>
                                <td class="text-end">{{ $k->cijena ? number_format($k->cijena, 2, ',', '.') : '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">Nema unosa u ovom periodu.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @foreach(array_filter(['Mješanja po danima (kg)' => ['Datum', $dani], 'Mješanja po štalama (kg)' => $stala ? null : ['Štala', $poStali]]) as $naslovTabele => [$prvaKolona, $redovi])
        <div class="panel mb-4">
            <div class="panel-naslov"><h2>{{ $naslovTabele }}</h2></div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>{{ $prvaKolona }}</th><th class="text-end">Mješanja</th>
                            @foreach($kolone as $h)<th class="text-end">{{ $h->naziv }}</th>@endforeach
                            <th class="text-end">Ukupno</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($redovi as $naziv => $r)
                            <tr>
                                <td>{{ $naziv }}</td><td class="text-end">{{ $r->mjesanja }}</td>
                                @foreach($kolone as $h)<td class="text-end">{{ isset($r->po[$h->id]) ? Kolicina::broj($r->po[$h->id]) : '' }}</td>@endforeach
                                <td class="text-end fw-bold">{{ Kolicina::broj($r->ukupno) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ $kolone->count() + 3 }}" class="text-center text-muted py-4">Nema mješanja za ovaj izbor.</td></tr>
                        @endforelse
                    </tbody>
                    @if($redovi->isNotEmpty())
                        <tbody class="zbir">
                            <tr>
                                <td>Ukupno</td><td class="text-end">{{ $zbir->mjesanja }}</td>
                                @foreach($kolone as $h)<td class="text-end">{{ Kolicina::broj($zbir->po[$h->id] ?? 0) }}</td>@endforeach
                                <td class="text-end">{{ Kolicina::broj($zbir->ukupno) }}</td>
                            </tr>
                        </tbody>
                    @endif
                </table>
            </div>
        </div>
    @endforeach
</div>
@endsection
