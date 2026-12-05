<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <title>Entrar — Cuidador Digital</title>
</head>
<body>
    <h1>Entrar</h1>
    <form method="POST" action="{{ route('login.store') }}">
        @csrf
        <input type="email" name="email" value="{{ old('email') }}" required>
        <input type="password" name="password" required>
        <button type="submit">Entrar</button>
    </form>
</body>
</html>
