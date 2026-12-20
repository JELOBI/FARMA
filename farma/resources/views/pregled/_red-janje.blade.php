<tr class="{{ $o->jeUStadu() ? '' : 'text-muted' }}">
    @php($dan = $o->datum_rodjenja ?? $o->created_at)
    <td class="text-nowrap">
        @if($dan)
            {{ $dan->isToday() ? 'danas' : ($dan->isYesterday() ? 'jučer' : $dan->format('d.m.Y')) }}
            @if($o->created_at && $o->created_at->isSameDay($dan))<span class="small text-muted">{{ $o->created_at->format('H:i') }}</span>@endif
            @unless($o->datum_rodjenja)<div class="small text-warning-emphasis" title="Datum rođenja nije upisan — prikazan je datum unosa">bez datuma rođenja</div>@endunless
        @else
            —
        @endif
    </td>
    <td>
        <a href="{{ route('ovca.detalji', $o->cips) }}" class="text-decoration-none">
            @if($o->imaPrivremeniBroj())<span class="privremeni">{{ $o->cips }}</span>@else{{ $o->cips }}@endif
        </a>
        @unless($o->jeUStadu())<span class="badge text-bg-secondary ms-1">{{ $o->oznaka_izlaska }}</span>@endunless
    </td>
    <td>{{ $o->interni_broj ?: '—' }}@if($o->tezina_rodjenja_tekst)<div class="small text-muted text-nowrap">{{ $o->tezina_rodjenja_tekst }}</div>@endif</td>
    <td>{{ $o->spolRel->naziv ?? '—' }}</td>
    <td>{{ $o->broj_majke ?: 'nepoznata' }}</td>
    <td>{{ $o->broj_oca ?: '—' }}</td>
    <td class="text-nowrap">{{ $o->smjestaj ?? '—' }}</td>
    <td>{{ $o->unio->name ?? '—' }}</td>
</tr>
