<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <title>Criar conta — Cuidador Digital</title>
</head>
<body>
    <h1>Criar conta</h1>
    <form method="POST" action="{{ route('register.store') }}">
        @csrf
        <input type="hidden" name="invite_token" value="{{ old('invite_token', $inviteToken) }}">
        <input type="text" name="role" value="{{ old('role', 'patient') }}" required>
        <input type="text" name="name" value="{{ old('name') }}" required>
        <input type="email" name="email" value="{{ old('email') }}" required>
        <input type="text" name="phone" value="{{ old('phone') }}" required>
        <input type="password" name="password" required>
        <input type="password" name="password_confirmation" required>
        <button type="submit">Criar conta</button>
    </form>
</body>
</html>
