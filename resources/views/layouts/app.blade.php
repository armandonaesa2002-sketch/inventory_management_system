<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">

    <title>@yield('title', 'Inventory System')</title>
</head>

<body class="inventory-body">

    <div class="app-layout">

        @include('layouts.sidebar')

        <main class="main-content">

            @yield('content')

        </main>

    </div>

    <script src="{{ asset('js/modal.js') }}"></script>
    <script src="{{ asset('js/sidebar.js') }}"></script>

    @yield('scripts')

</body>

</html>