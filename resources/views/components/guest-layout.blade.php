@props(['title' => null])
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Connexion' }} · ACS Digital</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-nuit font-sans antialiased">
<div class="w-full max-w-sm rounded-xl bg-white p-8 shadow-xl">
    <div class="mb-6 text-center">
        <div class="text-2xl font-bold text-nuit">ACS <span class="text-petrole">Digital</span></div>
        <div class="text-sm text-slate-500">{{ $title ?? 'Connexion' }}</div>
    </div>
    @if ($errors->any())
        <div class="mb-4 rounded-md bg-alerte/10 px-3 py-2 text-sm text-alerte" role="alert">{{ $errors->first() }}</div>
    @endif
    {{ $slot }}
</div>
</body>
</html>
