<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <title>Início — Cuidador Digital</title>
</head>
<body>
    <h1>Olá, {{ $user->name }}</h1>
    <p>{{ $activeNucleus?->name ?? 'Sem núcleo ativo' }}</p>
</body>
</html>
