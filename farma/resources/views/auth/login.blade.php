<!DOCTYPE html>
<html lang="bs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FARMA — Prijava</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #1b4332, #2d6a4f); min-height: 100vh; display:flex; align-items:center; }
        .login-card { border-radius: 16px; box-shadow: 0 8px 32px rgba(0,0,0,0.3); border: none; }
        .login-header { background: linear-gradient(135deg, #1b4332, #40916c); border-radius: 16px 16px 0 0; }
    </style>
</head>
<body>
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card login-card">
                <div class="login-header text-white text-center py-4">
                    <i class="bi bi-house-heart-fill" style="font-size: 2.5rem;"></i>
                    <h3 class="mt-2 mb-0 fw-bold">FARMA</h3>
                    <small class="opacity-75">Upravljanje farmom ovaca</small>
                </div>
                <div class="card-body p-4">
                    @if($errors->any())
                        <div class="alert alert-danger border-0 py-2">
                            <i class="bi bi-exclamation-circle me-2"></i>{{ $errors->first() }}
                        </div>
                    @endif
                    @if(session('error'))
                        <div class="alert alert-danger border-0 py-2">{{ session('error') }}</div>
                    @endif

                    <form method="POST" action="{{ route('login.snimi') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Email adresa</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                <input type="email" name="email" class="form-control"
                                       value="{{ old('email') }}" autofocus required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Lozinka</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" name="password" class="form-control" required>
                            </div>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" name="remember" class="form-check-input" id="remember">
                            <label class="form-check-label" for="remember">Zapamti me</label>
                        </div>
                        <button type="submit" class="btn btn-success w-100 py-2 fw-bold">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Prijava
                        </button>
                    </form>
                </div>
            </div>
            <p class="text-center text-white-50 mt-3 small">
                FARMA &copy; {{ date('Y') }}
            </p>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
