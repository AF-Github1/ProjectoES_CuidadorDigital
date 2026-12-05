<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <title>Convite — Cuidador Digital</title>
</head>
<body>
    @if ($invite)
        <h1>Convite para {{ $invite->nucleus->name }}</h1>
        <p>Permissão: {{ $invite->permission->label() }}</p>
        @auth
            <form method="POST" action="{{ route('invites.accept', ['token' => $invite->token]) }}">
                @csrf
                <button type="submit">Aceitar convite</button>
            </form>
        @else
            <a href="{{ route('login', ['invite' => $invite->token]) }}">Entrar</a>
            <a href="{{ route('register', ['invite' => $invite->token]) }}">Criar conta</a>
        @endauth
    @else
        <h1>Convite inválido</h1>
        <p>{{ $errorMessage }}</p>
    @endif
</body>
</html>
