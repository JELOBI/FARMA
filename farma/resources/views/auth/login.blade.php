@extends('layouts.app')

@section('title', 'Prijava')

@include('partials._stil-panel')

@section('content')
<div class="container mt-4 mb-5" style="max-width: 460px;">

    <h1 class="h2 fw-bold mb-0">Prijava</h1>
    <p class="text-muted">Upiši email i lozinku svog naloga.</p>

    @if($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="panel">
        <form method="POST" action="{{ route('login.snimi') }}" class="panel-tijelo">
            @csrf
            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input type="email" name="email" id="email" class="form-control form-control-lg" value="{{ old('email') }}"
                       autocomplete="username" autocapitalize="none" required @if(!old('email')) autofocus @endif>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Lozinka</label>
                <div class="input-group input-group-lg">
                    <input type="password" name="password" id="password" class="form-control"
                           autocomplete="current-password" autocapitalize="none" required @if(old('email')) autofocus @endif>
                    <button type="button" class="btn btn-outline-secondary fs-6" id="prikaziLozinku" aria-controls="password">Prikaži</button>
                </div>
            </div>
            <div class="form-check mb-3">
                <input type="checkbox" name="remember" value="1" class="form-check-input" id="remember" @checked(old('remember'))>
                <label class="form-check-label" for="remember">Zapamti me na ovom uređaju</label>
            </div>
            <button type="submit" class="btn btn-success btn-lg w-100">Prijavi se</button>
        </form>
    </div>

    <p class="small text-muted mt-3 mb-0">Nemaš nalog ili ne znaš lozinku? Javi se administratoru.</p>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const polje = document.getElementById('password');
    const dugme = document.getElementById('prikaziLozinku');
    function postavi(vidi) {
        polje.type = vidi ? 'text' : 'password';
        dugme.textContent = vidi ? 'Sakrij' : 'Prikaži';
    }
    dugme.addEventListener('click', () => { postavi(polje.type === 'password'); polje.focus(); });
    polje.form.addEventListener('submit', () => postavi(false));
})();
</script>
@endpush
