{{-- Štala i tor; životinja bez štale dobija žutu oznaku i kad joj je upisan tor. Očekuje $o. --}}
@if($o->stalaRel){{ $o->smjestaj }}@else<span class="oznaka oznaka-zuta">bez štale</span>@if($o->torRel) {{ $o->torRel->naziv }}@endif @endif
