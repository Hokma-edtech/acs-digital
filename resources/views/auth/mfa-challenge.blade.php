<x-guest-layout title="Vérification en deux étapes">
    <form method="POST" action="{{ route('mfa.challenge') }}" class="space-y-4">
        @csrf
        <div><label class="label" for="code">Code de votre application d'authentification</label><input class="input" id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus autocomplete="one-time-code"></div>
        <button class="btn-primary w-full justify-center">Vérifier</button>
    </form>
    <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">@csrf<button class="text-sm text-slate-500 underline">Se déconnecter</button></form>
</x-guest-layout>
