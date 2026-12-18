<x-guest-layout>
    <div class="mb-5">
        <h1 class="text-xl font-extrabold tracking-tight text-brand-ink">Masuk ke Sistem</h1>
        <p class="mt-1 text-sm text-slate-500">Gunakan akun yang diberikan oleh Pemilik Toko.</p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="nama@toko.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4" x-data="{ showPw: false }">
            <x-input-label for="password" value="Kata Sandi" />

            <div class="relative mt-1">
                <input id="password"
                       class="block w-full rounded-md border-gray-300 pr-10 shadow-sm focus:border-brand-teal focus:ring-brand-teal sm:text-sm"
                       :type="showPw ? 'text' : 'password'"
                       name="password"
                       required
                       autocomplete="current-password"
                       placeholder="••••••••" />
                <button type="button"
                        @click="showPw = !showPw"
                        :aria-label="showPw ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                        class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-700 focus:outline-none">
                    <svg x-show="!showPw" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    <svg x-cloak x-show="showPw" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                </button>
            </div>

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-slate-300 text-brand-teal shadow-sm focus:ring-brand-teal" name="remember">
                <span class="ms-2 text-sm text-slate-600">Ingat saya di perangkat ini</span>
            </label>
        </div>

        <x-primary-button class="mt-6 w-full">
            Masuk
        </x-primary-button>

        <p class="mt-4 text-center text-xs text-slate-500">
            Lupa kata sandi? Hubungi Pemilik Toko untuk mengatur ulang akun Anda.
        </p>
    </form>
</x-guest-layout>
