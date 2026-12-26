{{-- Filter izvještaja: brzi periodi, od–do, štala i (ako je zadano $lijekovi) lijek. Očekuje $od, $do, $stala, $stale. --}}
@php
    $brzi = [
        '30 dana'       => [today()->subDays(29), today()],
        '90 dana'       => [today()->subDays(89), today()],
        '180 dana'      => [today()->subDays(179), today()],
        'Ova godina'    => [today()->startOfYear(), today()],
        'Prošla godina' => [today()->subYear()->startOfYear(), today()->subYear()->endOfYear()],
    ];
    $izabran = collect($brzi)->search(fn ($b) => $b[0]->isSameDay($od) && $b[1]->isSameDay($do));
    $razlog  = is_string(request('razlog')) ? request('razlog') : null;
@endphp
<div class="mb-4 no-print">
    <form method="GET" class="d-flex flex-wrap align-items-center gap-2">
        <div class="btn-group flex-wrap" role="group" aria-label="Period">
            @foreach($brzi as $natpis => [$bOd, $bDo])
                <a href="{{ request()->fullUrlWithQuery(['od' => $bOd->toDateString(), 'do' => $bDo->toDateString()]) }}"
                   class="btn {{ $izabran === $natpis ? 'btn-success' : 'btn-outline-success' }}" @if($izabran === $natpis) aria-current="true" @endif>{{ $natpis }}</a>
            @endforeach
            <button type="button" class="btn {{ $izabran === false ? 'btn-success' : 'btn-outline-success' }}" data-bs-toggle="collapse"
                    data-bs-target="#periodIzvjestaja" aria-expanded="{{ $izabran === false ? 'true' : 'false' }}">Od – do…</button>
        </div>
        @include('izvjestaji._stala')
        @isset($lijekovi)
            <select name="lijek" class="form-select" style="width: auto;" aria-label="Lijek" onchange="this.form.submit()">
                <option value="">Svi lijekovi</option>
                @foreach($lijekovi as $l)
                    <option value="{{ $l->id_lijek }}" @selected(request('lijek') == $l->id_lijek)>{{ $l->naziv }}</option>
                @endforeach
            </select>
        @endisset
        @if($razlog)<input type="hidden" name="razlog" value="{{ $razlog }}">@endif
        <div class="collapse w-100 {{ $izabran === false ? 'show' : '' }}" id="periodIzvjestaja">
            <div class="d-flex flex-wrap gap-2 align-items-end">
                <div><label for="odDatum" class="form-label small mb-1">Od</label><input type="date" name="od" id="odDatum" class="form-control" value="{{ $od->toDateString() }}"></div>
                <div><label for="doDatum" class="form-label small mb-1">Do</label><input type="date" name="do" id="doDatum" class="form-control" value="{{ $do->toDateString() }}"></div>
                <button class="btn btn-success">Prikaži</button>
            </div>
        </div>
    </form>
</div>
