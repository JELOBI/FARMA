{{-- Mali broj na kartici: $broj, $natpis, $link (ili null), $ton (null | zuta | crvena). Nula je uvijek blijeda. --}}
@php($klasa = 'plo' . ($broj ? (($ton ?? null) ? ' plo-' . $ton : '') : ' plo-nula'))
@if($link ?? null)
    <a class="{{ $klasa }}" href="{{ $link }}"><b>{{ number_format($broj, 0, ',', '.') }}</b><span>{{ $natpis }}</span></a>
@else
    <div class="{{ $klasa }}"><b>{{ number_format($broj, 0, ',', '.') }}</b><span>{{ $natpis }}</span></div>
@endif
