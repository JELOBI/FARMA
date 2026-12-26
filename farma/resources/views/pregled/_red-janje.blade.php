<tr>
    @php($dan = $o->datum_rodjenja ?? $o->created_at)
    <td class="glavna">
        <a href="{{ route('ovca.detalji', $o->cips) }}" class="veza-zelena">@include('pregled._markica-boja', ['markica' => $o->interni_broj]) {{ $o->interni_broj ?: $o->cips }}</a>
        @unless($o->jeUStadu())<span class="oznaka oznaka-crvena ms-1">{{ $o->razlog_izlaska_naziv }}</span>@endunless
        @if($o->interni_broj)<div class="small text-muted">{{ $o->cips }}</div>@endif
    </td>
    <td class="text-nowrap">
        @if($dan)
            {{ $dan->isToday() ? 'danas' : ($dan->isYesterday() ? 'jučer' : $dan->format('d.m.Y')) }}
            @if($o->created_at && $o->created_at->isSameDay($dan))<span class="small text-muted">{{ $o->created_at->format('H:i') }}</span>@endif
            @unless($o->datum_rodjenja)<div><span class="oznaka oznaka-zuta" title="Datum rođenja nije upisan — prikazan je datum unosa">bez datuma rođenja</span></div>@endunless
        @else
            —
        @endif
    </td>
    <td data-naziv="Spol">{{ $o->spolRel->naziv ?? '—' }}</td>
    <td class="text-nowrap" data-naziv="Težina">{{ $o->tezina_rodjenja_tekst ?? '—' }}</td>
    <td data-naziv="Majka">{{ $o->broj_majke ?: 'nepoznata' }}</td>
    <td data-naziv="Otac">{{ $o->broj_oca ?: '—' }}</td>
    <td class="text-nowrap">@if($o->smjestaj){{ $o->smjestaj }}@else<span class="oznaka oznaka-zuta">bez štale</span>@endif</td>
    <td data-naziv="Unio">{{ $o->unio->name ?? '—' }}</td>
</tr>
