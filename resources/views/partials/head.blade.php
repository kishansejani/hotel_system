<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="currency" content="{{ \App\Models\Setting::get('currency') }}">
<meta name="theme-color" content="#1f6f43">
<title>{{ isset($title) ? $title.' · ' : '' }}{{ \App\Models\Setting::get('restaurant_name') }}</title>
<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=outfit:400,500,600,700|fraunces:600,700&display=swap" rel="stylesheet" />
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🍽️</text></svg>">
@vite(['resources/css/app.css', 'resources/js/app.js'])
