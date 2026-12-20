{{-- Izbor perioda (24 sata / 7 dana / 30 dana / od–do) i štale. Očekuje $p, $stala, $stale. --}}
@php
    $osnova = array_filter(['stala' => $stala, 'vrsta' => request('vrsta')]);
@endphp
<div class="d-flex flex-wrap align-items-center gap-2 no-print">
    <div class="btn-group" role="group" aria-label="Period">
        @foreach(\App\Http\Controllers\PregledController::PERIODI as $kljuc => $natpis)
            <a href="{{ url()->current() . '?' . http_build_query($osnova + ['period' => $kljuc]) }}"
               class="btn {{ $p->kljuc === $kljuc ? 'btn-success' : 'btn-outline-success' }}"
               @if($p->kljuc === $kljuc) aria-current="true" @endif>{{ $natpis }}</a>
        @endforeach
        <button type="button" class="btn {{ $p->kljuc === 'od-do' ? 'btn-success' : 'btn-outline-success' }}"
                data-bs-toggle="collapse" data-bs-target="#periodOdDo" aria-expanded="{{ $p->kljuc === 'od-do' ? 'true' : 'false' }}">Od – do…</button>
    </div>

    <form method="GET" action="{{ url()->current() }}" class="d-flex gap-2 align-items-center">
        @if(request('period'))<input type="hidden" name="period" value="{{ request('period') }}">@endif
        @if($p->kljuc === 'od-do')
            <input type="hidden" name="od" value="{{ $p->od->toDateString() }}">
            <input type="hidden" name="do" value="{{ $p->do->toDateString() }}">
        @endif
        @if(request('vrsta'))<input type="hidden" name="vrsta" value="{{ request('vrsta') }}">@endif
        <label for="filterStala" class="visually-hidden">Štala</label>
        <select name="stala" id="filterStala" class="form-select" onchange="this.form.submit()">
            <option value="">Sve štale</option>
            @foreach($stale as $s)
                <option value="{{ $s->id_stala }}" @selected($stala === $s->id_stala)>{{ $s->naziv }}</option>
            @endforeach
        </select>
    </form>
</div>

<div class="collapse {{ $p->kljuc === 'od-do' ? 'show' : '' }} no-print" id="periodOdDo">
    <form method="GET" action="{{ url()->current() }}" class="d-flex flex-wrap gap-2 align-items-end mt-2">
        @if($stala)<input type="hidden" name="stala" value="{{ $stala }}">@endif
        @if(request('vrsta'))<input type="hidden" name="vrsta" value="{{ request('vrsta') }}">@endif
        <div>
            <label for="odDatum" class="form-label small mb-1">Od</label>
            <input type="date" name="od" id="odDatum" class="form-control" value="{{ $p->od->toDateString() }}">
        </div>
        <div>
            <label for="doDatum" class="form-label small mb-1">Do</label>
            <input type="date" name="do" id="doDatum" class="form-control" value="{{ $p->do->toDateString() }}">
        </div>
        <button class="btn btn-success">Prikaži</button>
    </form>
</div>
