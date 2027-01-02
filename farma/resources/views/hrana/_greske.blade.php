@if($errors->any())
    <div class="alert alert-danger" role="alert">
        <strong>Nije sačuvano:</strong>
        <ul class="mb-0 ps-3">@foreach($errors->all() as $g)<li>{{ $g }}</li>@endforeach</ul>
    </div>
@endif
