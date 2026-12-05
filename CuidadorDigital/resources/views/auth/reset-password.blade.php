<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <title>Redefinir palavra-passe — Cuidador Digital</title>
</head>
<body>
    <h1>Redefinir palavra-passe</h1>
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <input type="email" name="email" value="{{ old('email', $email) }}" required>
        <input type="password" name="password" required>
        <input type="password" name="password_confirmation" required>
        <button type="submit">Redefinir</button>
    </form>
</body>
</html>
