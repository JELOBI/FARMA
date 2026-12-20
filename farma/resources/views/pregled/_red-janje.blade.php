<tr class="{{ $o->jeUStadu() ? '' : 'text-muted' }}">
    <td class="text-nowrap">
        {{ $o->datum_rodjenja->isToday() ? 'danas' : ($o->datum_rodjenja->isYesterday() ? 'jučer' : $o->datum_rodjenja->format('d.m.Y')) }}
        @if($o->created_at && $o->created_at->isSameDay($o->datum_rodjenja))<span class="small text-muted">{{ $o->created_at->format('H:i') }}</span>@endif
    </td>
    <td>
        <a href="{{ route('ovca.detalji', $o->cips) }}" class="text-decoration-none">
            @if($o->imaPrivremeniBroj())<span class="privremeni">{{ $o->cips }}</span>@else{{ $o->cips }}@endif
        </a>
        @unless($o->jeUStadu())<span class="badge text-bg-secondary ms-1">{{ $o->oznaka_izlaska }}</span>@endunless
    </td>
    <td>{{ $o->interni_broj ?: '—' }}</td>
    <td>{{ $o->spolRel->naziv ?? '—' }}</td>
    <td>{{ $o->broj_majke ?: 'nepoznata' }}</td>
    <td>{{ $o->broj_oca ?: '—' }}</td>
    <td class="text-nowrap">{{ $o->stalaRel->naziv ?? '—' }}</td>
    <td>{{ $o->unio->name ?? '—' }}</td>
</tr>
