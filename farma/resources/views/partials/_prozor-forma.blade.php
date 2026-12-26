{{--
    Jedan prozor za dodavanje i izmjenu. Dugme koje ga otvara nosi:
      id, data-akcija (URL), data-metoda (POST|PUT), data-naslov, data-polja (JSON vrijednosti),
      data-bez (polja koja se kriju, odvojena razmakom).
    Greška validacije ponovo otvara isti prozor s onim što je bilo upisano (osim lozinke).
--}}
@php
    $staro = (object) \Illuminate\Support\Arr::except(old() ?: [], ['_token', '_method', 'password']);
@endphp
<script>
(function () {
    const greska = @json($errors->first());
    const staro  = @json($staro);

    document.querySelectorAll('.prozor-forma').forEach(modal => {
        const forma = modal.querySelector('form');
        modal.addEventListener('show.bs.modal', e => {
            const b = e.relatedTarget, vrati = greska && staro._dugme === b.id;
            const polja = { ...JSON.parse(b.dataset.polja || '{}'), ...(vrati ? staro : {}) };
            const bez = (b.dataset.bez || '').split(' ');

            forma.reset();
            forma.action = b.dataset.akcija;
            forma.querySelector('[name=_method]').value = b.dataset.metoda || 'POST';
            forma.querySelector('[name=_dugme]').value = b.id;
            modal.querySelector('.modal-title').textContent = b.dataset.naslov;
            modal.querySelectorAll('[data-polje]').forEach(red => {
                const skriveno = bez.includes(red.dataset.polje), unos = red.querySelector('input, select');
                red.classList.toggle('d-none', skriveno);
                if (unos) {
                    unos.disabled = skriveno;
                    unos.value = polja[unos.name] ?? (unos.tagName === 'SELECT' ? unos.options[0].value : '');
                }
            });
            modal.querySelectorAll('[data-samo]').forEach(el => el.classList.toggle('d-none', el.dataset.samo !== (b.dataset.metoda || 'POST')));
            const poruka = modal.querySelector('.prozor-greska');
            poruka.textContent = vrati ? greska : '';
            poruka.classList.toggle('d-none', !vrati);
        });
        modal.addEventListener('shown.bs.modal', () => forma.querySelector('[data-polje]:not(.d-none) input, [data-polje]:not(.d-none) select')?.focus());
    });

    if (greska) {
        const dugme  = staro._dugme && document.getElementById(staro._dugme);
        const prozor = dugme && document.querySelector(dugme.dataset.bsTarget || null);
        if (prozor) bootstrap.Modal.getOrCreateInstance(prozor).show(dugme);
    }
})();
</script>
