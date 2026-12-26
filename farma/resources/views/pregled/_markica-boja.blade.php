{{-- Kružić u boji markice, ako je boja upisana kao u ponudi ("17 ZELENA"). Očekuje $markica. --}}
@php($boja = collect(config('farma.boje_markica'))->first(fn ($hex, $naziv) => str_ends_with(mb_strtoupper((string) $markica), $naziv)))
@if($boja)<span class="tacka" style="background: {{ $boja }}" aria-hidden="true"></span>@endif
