<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ config('app.name', 'Laravel') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-screen bg-slate-100 font-sans text-slate-800">
        <div class="flex min-h-screen flex-col lg:flex-row">
            <aside class="w-full border-b border-slate-200 bg-white/95 shadow-sm backdrop-blur lg:sticky lg:top-0 lg:h-screen lg:w-72 lg:border-b-0 lg:border-r">
                <div class="flex items-center justify-between px-5 py-5">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.3em] text-indigo-500">LMS</p>
                        <h2 class="text-lg font-semibold text-slate-900">Student Panel</h2>
                    </div>
                    <button class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden" onclick="document.getElementById('student-sidebar').classList.toggle('hidden')">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7" /></svg>
                    </button>
                </div>

                <nav id="student-sidebar" class="hidden px-3 pb-5 lg:block">
                    <div class="space-y-1">
                        <a href="{{ route('student.dashboard') }}" class="flex items-center rounded-xl px-4 py-3 text-sm font-medium text-slate-700 transition hover:bg-indigo-50 hover:text-indigo-700 {{ request()->routeIs('student.dashboard') ? 'bg-indigo-50 text-indigo-700' : '' }}">
                            <span class="mr-3">📊</span> Dashboard
                        </a>
                        <a href="{{ route('student.courses.my') }}" class="flex items-center rounded-xl px-4 py-3 text-sm font-medium text-slate-700 transition hover:bg-indigo-50 hover:text-indigo-700 {{ request()->routeIs('student.courses.my') ? 'bg-indigo-50 text-indigo-700' : '' }}">
                            <span class="mr-3">📚</span> Kursus Saya
                        </a>
                        <a href="#" class="flex items-center rounded-xl px-4 py-3 text-sm font-medium text-slate-700 transition hover:bg-indigo-50 hover:text-indigo-700">
                            <span class="mr-3">📝</span> Tugas
                        </a>
                        <a href="{{ route('profile.edit') }}" class="flex items-center rounded-xl px-4 py-3 text-sm font-medium text-slate-700 transition hover:bg-indigo-50 hover:text-indigo-700 {{ request()->routeIs('profile.edit') ? 'bg-indigo-50 text-indigo-700' : '' }}">
                            <span class="mr-3">👤</span> Profil
                        </a>
                    </div>

                    <div class="mt-8 border-t border-slate-200 pt-4">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex w-full items-center rounded-xl px-4 py-3 text-sm font-medium text-red-600 transition hover:bg-red-50">
                                <span class="mr-3">🚪</span> Logout
                            </button>
                        </form>
                    </div>
                </nav>
            </aside>

            <main class="flex-1">
                {{ $slot }}
            </main>
        </div>
        @livewireScripts
    </body>
</html>
