<x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <!-- Quick Demo Login Panel -->
    <div class="mb-6 p-4 bg-indigo-50/70 border border-indigo-100 rounded-2xl space-y-2">
        <h3 class="text-xs font-bold text-indigo-900 uppercase tracking-wide text-center">Akses Cepat Demo (One-Click Login)</h3>
        <p class="text-[10px] text-indigo-600 text-center">Pilih salah satu akun demo untuk masuk secara otomatis:</p>
        <div class="grid grid-cols-3 gap-2 pt-1">
            <a href="{{ route('quick-login', 'admin') }}" class="inline-flex items-center justify-center py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-[10px] font-bold rounded-lg shadow-sm transition">
                Admin
            </a>
            <a href="{{ route('quick-login', 'guru') }}" class="inline-flex items-center justify-center py-2 bg-violet-600 hover:bg-violet-700 text-white text-[10px] font-bold rounded-lg shadow-sm transition">
                Guru Budi
            </a>
            <a href="{{ route('quick-login', 'murid') }}" class="inline-flex items-center justify-center py-2 bg-sky-650 hover:bg-sky-750 text-white text-[10px] font-bold rounded-lg shadow-sm transition">
                Murid Satu
            </a>
        </div>
    </div>

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" name="remember">
                <span class="ms-2 text-sm text-gray-600">{{ __('Remember me') }}</span>
            </label>
        </div>

        <div class="flex items-center justify-between mt-4">
            @if (Route::has('register'))
                <a class="underline text-sm text-indigo-600 hover:text-indigo-850 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 font-semibold" href="{{ route('register') }}">
                    Daftar Akun Baru
                </a>
            @endif

            <div class="flex items-center">
                @if (Route::has('password.request'))
                    <a class="underline text-xs text-gray-500 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 me-4" href="{{ route('password.request') }}">
                        Lupa password?
                    </a>
                @endif

                <x-primary-button>
                    {{ __('Log in') }}
                </x-primary-button>
            </div>
        </div>
    </form>
</x-guest-layout>
