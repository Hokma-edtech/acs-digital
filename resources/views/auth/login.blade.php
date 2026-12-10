<x-guest-layout title="Connexion">
    <form method="POST" action="{{ url('/login') }}" class="space-y-4">
        @csrf
        <div><label class="label" for="email">Adresse e-mail</label><input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></div>
        <div><label class="label" for="password">Mot de passe</label><input class="input" id="password" type="password" name="password" required autocomplete="current-password"></div>
        <button class="btn-primary w-full justify-center">Se connecter</button>
    </form>
</x-guest-layout>
