{{-- Broj na izvještaju: $vrijednost (tekst), $natpis, opcionalno $link i $ton (zuta | crvena | nula). --}}
@php($klasa = 'plo' . (($ton ?? null) ? ' plo-' . $ton : ''))
@if($link ?? null)<a class="{{ $klasa }}" href="{{ $link }}"><b>{{ $vrijednost }}</b><span>{{ $natpis }}</span></a>
@else<div class="{{ $klasa }}"><b>{{ $vrijednost }}</b><span>{{ $natpis }}</span></div>@endif
