<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'RUBIQ')</title>
    {{-- CSS Global --}}
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="icon" type="image/png" href="{{ asset('logo.png') }}">
    @stack('styles')
</head>
<body>
    <div class="page">
        <!-- HEADER -->
        <header class="header">
            <div class="brand" style="display:flex;align-items:center;gap:10px;">
                <img src="{{ asset('logo.png') }}" alt="RUBIQ Logo" style="height:28px;width:auto;">
                <span>RUBIQ</span>
            </div>
            <nav class="right">
                <a href="#" class="link">About Us</a>
                <a href="#" class="link">Contact Us</a>
                <button class="btn btn-secondary">Masuk</button>
            </nav>
        </header>

        <!-- MAIN CONTENT -->
        <main class="content">
            @yield('content')
        </main>
    </div>

    @stack('scripts')
</body>
</html>
