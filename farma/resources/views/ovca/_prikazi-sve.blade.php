{{-- Dugme koje u istom panelu otkriva skrivene redove (.visak). Očekuje $ukupno, opcionalno $prvih (zadano 5). --}}
@if($ukupno > ($prvih ?? 5))
    <div class="px-3 py-2 border-top no-print">
        <button type="button" class="btn btn-link btn-sm p-0 veza-zelena prikazi-sve">Prikaži svih {{ $ukupno }}</button>
    </div>
@endif
