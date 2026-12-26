{{-- Zajednički izgled: Pregled, liste životinja i karton ovce --}}
@push('styles')
<style>
    .tema { background: #fff; border: 1px solid #d5dfd9; border-top: 4px solid #2f7a4f; border-radius: 12px; padding: 16px; height: 100%; }
    .tema-zuta { border-top-color: #e0b32e; }
    .tema-crvena { border-top-color: #b3261e; }
    .tema h2 { font-size: 1.05rem; font-weight: 700; margin: 0 0 4px; }
    .tema h2 i { color: #5b6660; }
    .tema .glavni { display: inline-flex; align-items: baseline; gap: 8px; color: inherit; text-decoration: none; }
    .tema .glavni b { font-size: 2.4rem; font-weight: 800; line-height: 1.15; }
    .tema a.glavni:hover span { text-decoration: underline; }
    .tema .glavni span, .tema .podnatpis { color: #5b6660; }
    .tema .podnatpis { font-size: .85rem; min-height: 1.3em; }
    .tema h3 { font-size: .75rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #5b6660; margin: 12px 0 6px; }
    .plocice-red { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
    .plo { display: block; background: #f1f5f3; border-left: 3px solid #2f7a4f; border-radius: 6px; padding: 6px 10px; color: #1b1f1d; text-decoration: none; }
    .plo b { display: block; font-size: 1.2rem; line-height: 1.25; }
    .plo span { display: block; font-size: .82rem; line-height: 1.25; }
    a.plo:hover { background: #e3ece7; color: #1b1f1d; }
    .plo-zuta, a.plo-zuta:hover { background: #fff7dc; border-left-color: #e0b32e; color: #5a4300; }
    .plo-crvena, a.plo-crvena:hover { background: #fbe9e7; border-left-color: #b3261e; color: #8c1d18; }
    .plo-nula, a.plo-nula:hover { background: #fafbfa; border-left-color: #cfdad4; color: #6b756f; }

    .panel { background: #fff; border: 1px solid #d5dfd9; border-radius: 12px; overflow: hidden; }
    .panel-naslov { display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; border-bottom: 1px solid #e6ebe8; }
    .panel-naslov h2 { font-size: 1.05rem; font-weight: 700; margin: 0; }
    .panel-naslov a { color: #2d6a4f; font-size: .9rem; }
    .panel th { font-size: .82rem; color: #5b6660; font-weight: 600; white-space: nowrap; }
    .panel td:first-child, .panel th:first-child { padding-left: 16px; }
    .panel td:last-child, .panel th:last-child { padding-right: 16px; }
    .panel tr:last-child > * { border-bottom: 0; }
    .leglo { padding: 12px 16px; border-bottom: 1px solid #e6ebe8; }
    .leglo:last-child { border-bottom: 0; }
    .janje-cip { display: inline-flex; align-items: center; gap: 6px; border: 1px solid #d5dfd9; border-radius: 8px; padding: 4px 10px; color: #1b1f1d; text-decoration: none; }
    .janje-cip:hover { background: #f1f5f3; color: #1b1f1d; }
    .tacka { display: inline-block; width: 12px; height: 12px; border-radius: 50%; border: 1px solid rgba(0,0,0,.3); flex: none; }
    .janje-cip small { color: #5b6660; }

    .panel-tijelo { padding: 14px 16px; }
    .panel-prazno { padding: 12px 16px; color: #5b6660; }
    .oznaka { display: inline-block; border-radius: 999px; padding: 2px 10px; font-size: .82rem; font-weight: 600; background: #eef1f0; color: #3a4540; }
    .oznaka-zelena { background: #e3f1e9; color: #1f5a39; }
    .oznaka-zuta { background: #fff7dc; color: #5a4300; }
    .oznaka-crvena { background: #fbe9e7; color: #8c1d18; }
    .veza-zelena { color: #2d6a4f; font-weight: 600; text-decoration: none; }
    .veza-zelena:hover { color: #1b4332; text-decoration: underline; }
    .brza { display: inline-flex; gap: 6px; border: 1px solid #d5dfd9; background: #fff; color: #1b1f1d; border-radius: 999px; padding: 5px 14px; font-size: .9rem; text-decoration: none; }
    .brza:hover { background: #f1f5f3; color: #1b1f1d; }
    .brza b { color: #5b6660; }
    .brza.izabrana, .brza.izabrana b { background: #2d6a4f; border-color: #2d6a4f; color: #fff; }

    /* Izvještaji */
    .brojke { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 10px; }
    a.panel-link { color: #1b1f1d; text-decoration: none; }
    a.panel-link:hover { border-color: #2d6a4f; background: #f8faf9; }
    .panel .grupa > * { background: #f1f5f3; font-weight: 700; }
    .panel .zbir > tr > * { background: #e3ece7; color: #1b1f1d; font-weight: 700; border-top: 2px solid #2d6a4f; }
    @media print {
        .panel { overflow: visible; border-color: #ccc; }
        .panel .table-responsive { overflow: visible; max-height: none !important; }
        .panel tr { break-inside: avoid; }
    }

    /* Lista životinja: tabela na računaru, kartice na telefonu */
    .lista-ovaca thead th { background: #f8faf9; }
    @media screen and (max-width: 767.98px) {
        .lista-ovaca, .lista-ovaca tbody { display: block; }
        .lista-ovaca thead { display: none; }
        .lista-ovaca tr { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 16px; padding: 12px 16px; border-bottom: 1px solid #e6ebe8; }
        .lista-ovaca td, .panel .lista-ovaca td:first-child, .panel .lista-ovaca td:last-child { display: block; border: 0; padding: 0; background: transparent; }
        .lista-ovaca td.glavna { flex: 1 0 60%; font-size: 1.05rem; }
        .lista-ovaca td[data-naziv]::before { content: attr(data-naziv) ": "; color: #5b6660; font-size: .85rem; }
    }
</style>
@endpush
