<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <title>Recuperar palavra-passe — Cuidador Digital</title>
</head>
<body>
    <h1>Recuperar palavra-passe</h1>
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <input type="email" name="email" value="{{ old('email') }}" required>
        <button type="submit">Enviar link</button>
    </form>
</body>
</html>
