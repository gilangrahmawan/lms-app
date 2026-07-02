<?php

use App\Models\Course;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('layouts.guru')] class extends Component
{
    use WithPagination;

    public $search = '';

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function with(): array
    {
        $courses = Course::with(['category', 'enrollments'])
            ->where('user_id', Auth::id())
            ->when($this->search, function ($query) {
                $query->where('title', 'like', '%' . $this->search . '%')
                      ->orWhere('description', 'like', '%' . $this->search . '%');
            })
            ->latest()
            ->paginate(10);

        return [
            'courses' => $courses,
        ];
    }
}
?>

<x-slot name="header">
    <div class="flex items-center justify-between">
        <h2 class="font-semibold text-xl text-slate-800 leading-tight">
            Kelola Kursus Saya
        </h2>
    </div>
</x-slot>

<div class="py-6 bg-slate-50 min-h-screen px-4 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-7xl space-y-6">

        @if(session('success'))
            <div class="p-4 rounded-xl bg-green-50 border border-green-200 text-green-800 flex items-center shadow-sm">
                <svg class="w-5 h-5 mr-2 text-green-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                <span class="text-sm font-medium">{{ session('success') }}</span>
            </div>
        @endif

        <!-- Filter & Search Section -->
        <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="w-full md:w-80 relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                </div>
                <input wire:model.live.debounce.300ms="search" type="text" class="pl-9 block w-full text-sm rounded-xl border-slate-300 shadow-sm focus:ring-violet-500 focus:border-violet-500" placeholder="Cari nama atau deskripsi kursus...">
            </div>
        </div>

        <!-- Course List (Grid/Table) -->
        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
            @if($courses->isEmpty())
                <div class="p-12 text-center text-slate-500 space-y-4">
                    <svg class="mx-auto h-12 w-12 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                    <div>
                        <h3 class="text-slate-800 font-semibold text-base">Belum Ada Kursus</h3>
                        <p class="text-slate-500 text-xs mt-1">Belum ada kursus yang ditugaskan kepada Anda oleh Admin.</p>
                    </div>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-500">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-700">
                            <tr>
                                <th class="px-6 py-3.5">Kursus</th>
                                <th class="px-6 py-3.5">Kategori</th>
                                <th class="px-6 py-3.5">Harga</th>
                                <th class="px-6 py-3.5">Siswa Terdaftar</th>
                                <th class="px-6 py-3.5">Status</th>
                                <th class="px-6 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white text-xs font-medium text-slate-850">
                            @foreach($courses as $course)
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="px-6 py-4">
                                        <div class="font-bold text-slate-900 text-sm leading-snug">{{ $course->title }}</div>
                                        <div class="text-[10px] text-slate-400 line-clamp-1 mt-0.5">{{ Str::limit($course->description, 100) }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-slate-600">
                                        {{ $course->category?->name ?? 'Uncategorized' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap font-semibold text-slate-800">
                                        Rp {{ number_format($course->price, 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-slate-600">
                                        {{ $course->enrollments->count() }} Murid
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2.5 py-0.5 text-[9px] font-bold rounded-full {{ $course->is_published ? 'bg-green-105 text-green-800' : 'bg-amber-100 text-amber-800' }}">
                                            {{ $course->is_published ? 'Aktif / Rilis' : 'Draf / Pending' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right">
                                        <a href="{{ route('guru.courses.manage', $course) }}" class="inline-flex items-center justify-center px-4 py-2 border border-slate-200 hover:bg-slate-50 font-bold rounded-xl text-violet-650 hover:text-violet-850 transition">
                                            Kelola Silabus
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-4 border-t border-slate-100">
                    {{ $courses->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
