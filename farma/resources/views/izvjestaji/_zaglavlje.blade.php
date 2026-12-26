{{-- Zaglavlje izvještaja: naslov + Excel + Štampa. Očekuje $naslov, opcionalno $podnaslov i $izvozi. --}}
@include('partials._stil-panel')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
    <div>
        <a href="{{ route('izvjestaji.index') }}" class="small text-secondary text-decoration-none no-print"><i class="bi bi-arrow-left me-1"></i>Izvještaji</a>
        <h1 class="h2 fw-bold mb-0">{{ $naslov }}</h1>
        @isset($podnaslov)<div class="text-muted">{{ $podnaslov }}{{ ($stala ?? null) ? ' · ' . ($stale->firstWhere('id_stala', $stala)->naziv ?? '') : '' }}</div>@endisset
        <div class="d-none d-print-block small text-muted">Štampano: {{ now()->format('d.m.Y H:i') }}</div>
    </div>
    <div class="no-print d-flex gap-2 flex-wrap">
        @foreach(($izvozi ?? ['Excel' => []]) as $natpis => $dodatno)
            <a href="{{ request()->fullUrlWithQuery(array_merge(['format' => 'csv'], $dodatno)) }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i>{{ $natpis }}</a>
        @endforeach
        <button type="button" onclick="window.print()" class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i>Štampaj / PDF</button>
    </div>
</div>
