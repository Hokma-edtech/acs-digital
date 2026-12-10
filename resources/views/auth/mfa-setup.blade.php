<x-guest-layout title="Activer la double authentification">
    <p class="mb-3 text-sm text-slate-600">Ajoutez ce compte dans votre application d'authentification (Google Authenticator, Microsoft Authenticator…) avec la clé ci-dessous, puis saisissez le code à 6 chiffres affiché.</p>
    <div class="mb-1 text-xs font-medium text-slate-500">Clé secrète</div>
    <code class="mb-3 block break-all rounded bg-slate-100 p-2 text-sm">{{ trim(chunk_split($secret, 4, ' ')) }}</code>
    <details class="mb-4 text-xs text-slate-500"><summary>Lien otpauth</summary><code class="break-all">{{ $otpauth }}</code></details>
    <form method="POST" action="{{ route('mfa.setup') }}" class="space-y-4">
        @csrf
        <div><label class="label" for="code">Code</label><input class="input" id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus autocomplete="one-time-code"></div>
        <button class="btn-primary w-full justify-center">Activer</button>
    </form>
</x-guest-layout>
