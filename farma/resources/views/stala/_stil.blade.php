{{-- Zajednički izgled ekrana štale: velika dugmad, kartice, izbor boje markice --}}
@push('styles')
<style>
    .stala-wrap { max-width: 580px; margin: 0 auto; padding: 16px 14px 32px; }
    .stala-kartica { background: #fff; border-radius: 16px; padding: 16px; margin-bottom: 14px; box-shadow: 0 1px 4px rgba(0,0,0,.06); }
    .stala-kartica > h2 { font-size: 1.1rem; font-weight: 700; margin: 0 0 10px; display: flex; justify-content: space-between; align-items: baseline; gap: 8px; }
    .stala-kartica > h2 small { font-size: .8rem; font-weight: 500; color: #5b6660; }
    .stala-naslov { display: flex; align-items: center; gap: 8px; margin-bottom: 14px; }
    .stala-naslov h1 { font-size: 1.45rem; font-weight: 800; margin: 0; }
    .stala-naslov .nazad { width: 44px; height: 44px; display: inline-flex; align-items: center; justify-content: center; border-radius: 12px; background: #fff; color: #1b4332; font-size: 1.4rem; text-decoration: none; box-shadow: 0 1px 4px rgba(0,0,0,.08); }

    .btn-veliko { min-height: 52px; font-size: 1.05rem; font-weight: 700; border-radius: 12px; }
    .btn-sacuvaj { min-height: 60px; font-size: 1.2rem; font-weight: 800; border-radius: 14px; width: 100%; }

    /* Izbor jednim dodirom (radio kao veliko dugme) */
    .izbori { display: grid; gap: 8px; grid-template-columns: repeat(var(--kolona, 2), minmax(0, 1fr)); }
    .izbori .btn { min-height: 52px; font-size: 1.05rem; font-weight: 700; border-radius: 12px; display: flex; align-items: center; justify-content: center; }
    .izbori-red { display: flex; flex-wrap: wrap; gap: 8px; }
    .izbori-red .btn { min-height: 46px; font-weight: 600; border-radius: 10px; padding-inline: 14px; }
    .btn-check:checked + .btn-outline-success { background: #2f7a4f; border-color: #2f7a4f; }
    .btn-check:checked + .btn-outline-danger { background: #9b1c1c; border-color: #9b1c1c; }

    /* Boja markice */
    .boje { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
    .boja-krug { width: 46px; height: 46px; border-radius: 50%; border: 2px solid rgba(0,0,0,.25); cursor: pointer; display: inline-block; position: relative; }
    .btn-check:checked + .boja-krug { outline: 4px solid #1b1f1d; outline-offset: 2px; }
    .btn-check:focus-visible + .boja-krug { outline: 3px dashed #1b1f1d; outline-offset: 2px; }
    .broj-markice { width: 96px; height: 52px; text-align: center; font-size: 1.4rem; font-weight: 800; border-radius: 12px; }

    /* Pronađena ovca */
    .ovca-kartica { border: 2px solid #2f7a4f; background: #eef6f1; border-radius: 14px; padding: 12px 14px; display: flex; align-items: center; gap: 12px; }
    .ovca-kartica.crvena { border-color: #9b1c1c; background: #fdf3f3; }
    .ovca-kartica .ikona { font-size: 1.6rem; color: #2f7a4f; }
    .ovca-kartica.crvena .ikona { color: #9b1c1c; }
    .kandidat { width: 100%; text-align: left; border-radius: 12px; padding: 10px 12px; min-height: 52px; }
    .polje-veliko { height: 54px; font-size: 1.3rem; font-weight: 700; border-radius: 12px; }

    /* Početni ekran */
    .plocice { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    .plocica { height: 160px; border-radius: 18px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 10px; font-size: 1.35rem; font-weight: 800; text-decoration: none; }
    .plocica i { font-size: 3rem; line-height: 1; }
    .plocica-janje { background: #2f7a4f; color: #fff; }
    .plocica-janje:hover { background: #276843; color: #fff; }
    .plocica-uginuce { background: #fff; color: #9b1c1c; border: 2px solid #9b1c1c; }
    .plocica-uginuce:hover { background: #fdf3f3; color: #9b1c1c; }
    .unos-red { display: flex; align-items: center; gap: 10px; padding: 10px 0; border-bottom: 1px solid #e6ebe8; }
    .unos-red:last-child { border-bottom: 0; }
    .unos-tacka { width: 10px; height: 10px; border-radius: 50%; flex: none; }
    .unos-red.ponisten { opacity: .55; }
    .unos-red.ponisten .unos-tekst { text-decoration: line-through; }
</style>
@endpush
