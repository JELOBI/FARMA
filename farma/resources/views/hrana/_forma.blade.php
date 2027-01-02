{{-- Zajednički izgled i skripta formi za hranu: preračun u kg i zaštita od dvostrukog slanja --}}
@include('stala._stil')
@push('styles')
<style>
    .hrana-red { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.25fr); align-items: center; gap: 2px 12px; padding: 12px 0; border-bottom: 1px solid #e6ebe8; }
    .hrana-red:first-of-type { padding-top: 0; }
    .hrana-red:last-of-type { border-bottom: 0; }
    .hrana-kg { grid-column: 2; }
    .hrana-kg:empty { display: none; }
    .hrana-jedinica { max-width: 7rem; }
    .hrana-ukupno { display: flex; justify-content: space-between; font-size: 1.15rem; font-weight: 800; border-top: 2px solid #2d6a4f; padding-top: 12px; }
</style>
@endpush
@push('scripts')
<script>
(function () {
    const forma = document.querySelector('form.hrana-forma');
    const dugme = forma.querySelector('.btn-sacuvaj');

    // Isto pravilo kao na serveru: "1.500" je dvosmisleno
    function procitaj(s) {
        s = s.replace(/[\s\u00a0]/g, '');
        if (/^\d{1,3}(\.\d{3})+,\d+$/.test(s)) s = s.replace(/\./g, '');
        else if (/^\d{1,3}(\.\d{3})+$/.test(s)) return null;
        s = s.replace(',', '.');
        return /^\d{1,9}(\.\d+)?$/.test(s) ? Number(s) : null;
    }
    const tekst = kg => kg.toLocaleString('de-DE', { maximumFractionDigits: 2 }) + ' kg';

    function izracunaj() {
        let ukupno = 0;
        forma.querySelectorAll('.hrana-red').forEach(red => {
            const unos = red.querySelector('input').value.trim(), izbor = red.querySelector('.hrana-jedinica');
            const broj = procitaj(unos), jedinica = izbor.selectedOptions[0];
            const kg = broj === null || !jedinica ? 0 : broj * Number(jedinica.dataset.kg);
            ukupno += kg;
            red.querySelector('.hrana-kg').textContent = !unos ? ''
                : broj === null ? 'Upiši npr. 1500 ili 1,5'
                : izbor.value === 'kg' ? '' : '= ' + tekst(kg);
        });
        const zbir = document.getElementById('ukupno');
        if (zbir) zbir.textContent = tekst(ukupno);
    }
    window.hranaIzracunaj = izracunaj;

    forma.addEventListener('input', izracunaj);
    forma.addEventListener('change', izracunaj);
    forma.addEventListener('submit', () => { dugme.disabled = true; });
    // Enter na telefonu ne smije sačuvati nedovršen unos
    forma.addEventListener('keydown', e => {
        if (e.key === 'Enter' && e.target.tagName === 'INPUT') { e.preventDefault(); e.target.blur(); }
    });
    window.addEventListener('pageshow', () => { dugme.disabled = false; izracunaj(); });
    izracunaj();
})();
</script>
@endpush
