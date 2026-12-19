{{-- Zaglavlje izvještaja: naslov + Excel + Štampa --}}
<div class="d-flex justify-content-between align-items-end mb-3 flex-wrap gap-2">
    <div>
        <a href="{{ route('izvjestaji.index') }}" class="small text-decoration-none no-print">
            <i class="bi bi-arrow-left me-1"></i>Svi izvještaji
        </a>
        <h3 class="mb-0 mt-1"><i class="bi {{ $ikona }} me-2 text-success"></i>{{ $naslov }}</h3>
        @isset($podnaslov)<div class="text-muted">{{ $podnaslov }}</div>@endisset
        <div class="d-none d-print-block small text-muted">Štampano: {{ now()->format('d.m.Y H:i') }}</div>
    </div>
    <div class="no-print d-flex gap-2 flex-wrap">
        @foreach(($izvozi ?? ['Excel' => []]) as $natpis => $dodatno)
            <a href="{{ request()->fullUrlWithQuery(array_merge(['format' => 'csv'], $dodatno)) }}" class="btn btn-success">
                <i class="bi bi-file-earmark-excel me-1"></i>{{ $natpis }}
            </a>
        @endforeach
        <button type="button" onclick="window.print()" class="btn btn-outline-secondary">
            <i class="bi bi-printer me-1"></i>Štampaj / PDF
        </button>
    </div>
</div>
