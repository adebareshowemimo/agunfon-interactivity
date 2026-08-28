<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>Client Demo Access | Agunfon</title>
    <link rel="icon" type="image/png" href="/images/Agunfon_Icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Sora:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <style>
        :root {
            --bs-body-font-family: "Inter", sans-serif;
            --bs-body-color: #16233a;
            --bs-primary-rgb: 30, 58, 138;
            --bs-link-color-rgb: 30, 58, 138;
            --bs-link-hover-color-rgb: 21, 42, 94;
            --bs-border-radius: .75rem;
        }
        body { background: #f5f7fb; }
        .demo-shell { min-height: 100vh; }
        .brand-mark { width: 2.75rem; height: 2.75rem; object-fit: contain; }
        .font-display { font-family: "Sora", sans-serif; }
        .access-card { max-width: 31rem; border: 0; border-radius: 1.25rem; box-shadow: 0 1.25rem 3.5rem rgba(22, 35, 58, .12); }
        .catalog-card { border-color: #dfe5ef; border-radius: 1rem; transition: transform .18s ease, box-shadow .18s ease; }
        .catalog-card:hover { transform: translateY(-2px); box-shadow: 0 .75rem 2rem rgba(22, 35, 58, .1); }
        .passcode-input { letter-spacing: .42em; font-size: 1.35rem; font-weight: 700; }
        .btn-primary {
            --bs-btn-bg: #1e3a8a; --bs-btn-border-color: #1e3a8a;
            --bs-btn-hover-bg: #152a5e; --bs-btn-hover-border-color: #152a5e;
            --bs-btn-active-bg: #152a5e; --bs-btn-active-border-color: #152a5e;
        }
        @media (prefers-reduced-motion: reduce) { .catalog-card { transition: none; } }
    </style>
</head>
<body>
<main class="demo-shell d-flex align-items-center py-5">
    <div class="container">
        <div class="d-flex justify-content-center align-items-center gap-3 mb-4">
            <img class="brand-mark" src="/images/Agunfon_Icon.png" alt="">
            <div>
                <div class="font-display fw-bold fs-4 lh-sm">Agunfon</div>
                <div class="small text-secondary">Client review portal</div>
            </div>
        </div>

        @if (! $unlocked)
            <section class="card access-card mx-auto" aria-labelledby="access-heading">
                <div class="card-body p-4 p-sm-5">
                    <span class="badge rounded-pill text-bg-warning mb-3">Private preview</span>
                    <h1 id="access-heading" class="font-display h3 mb-2">Enter your access code</h1>
                    <p class="text-secondary mb-4">Use the time-sensitive passcode supplied by your Agunfon contact.</p>

                    <form method="POST" action="{{ route('demo.unlock') }}">
                        @csrf
                        <label for="passcode" class="form-label fw-semibold">6-digit passcode</label>
                        <input
                            id="passcode"
                            name="passcode"
                            type="text"
                            class="form-control form-control-lg passcode-input text-center @error('passcode') is-invalid @enderror"
                            value="{{ old('passcode') }}"
                            inputmode="numeric"
                            pattern="[0-9]{6}"
                            maxlength="6"
                            autocomplete="one-time-code"
                            aria-describedby="passcode-help @error('passcode') passcode-error @enderror"
                            autofocus
                            required
                        >
                        <div id="passcode-help" class="form-text">Codes rotate automatically for added security.</div>
                        @error('passcode')
                            <div id="passcode-error" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <button class="btn btn-primary btn-lg w-100 mt-4 fw-semibold" type="submit">Open demo portal</button>
                    </form>
                </div>
            </section>
        @else
            <section class="mx-auto" style="max-width: 64rem" aria-labelledby="catalog-heading">
                <div class="d-sm-flex align-items-end justify-content-between gap-3 mb-4 text-center text-sm-start">
                    <div>
                        <span class="badge rounded-pill text-bg-success mb-2">Access granted</span>
                        <h1 id="catalog-heading" class="font-display h2 mb-1">E-learning demos</h1>
                        <p class="text-secondary mb-0">Choose a sample to open it in a new tab.</p>
                    </div>
                    <form method="POST" action="{{ route('demo.logout') }}" class="mt-3 mt-sm-0">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary">Lock portal</button>
                    </form>
                </div>

                @if (count($demos))
                    <div class="row g-3">
                        @foreach ($demos as $demo)
                            <div class="col-12 col-md-6">
                                <article class="card catalog-card h-100">
                                    <div class="card-body p-4 d-flex flex-column">
                                        <div class="d-flex align-items-center gap-3 mb-3">
                                            <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary fw-bold" style="width: 2.75rem; height: 2.75rem" aria-hidden="true">▶</span>
                                            <h2 class="font-display h5 mb-0">{{ $demo['title'] }}</h2>
                                        </div>
                                        <p class="text-secondary flex-grow-1">{{ $demo['description'] }}</p>
                                        <a class="btn btn-primary align-self-start" href="{{ route('demo.serve', ['demo' => $demo['slug'], 'path' => 'index.html']) }}" target="_blank" rel="noopener">Launch demo</a>
                                    </div>
                                </article>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="alert alert-light border" role="status">No demo packages are available yet.</div>
                @endif

                <p class="small text-secondary text-center mt-4 mb-0">Access expires at {{ date('g:i A', $expiresAt) }}.</p>
            </section>
        @endif
    </div>
</main>
</body>
</html>
