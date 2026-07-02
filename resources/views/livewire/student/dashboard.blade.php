<?php

use App\Models\Enrollment;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    public function with(): array
    {
        $user = Auth::user();

        $enrollments = Enrollment::with(['course'])
            ->where('user_id', $user?->id)
            ->latest('enrolled_at')
            ->take(3)
            ->get();

        $totalCourses = Enrollment::where('user_id', $user?->id)->count();

        // Calculate pending tasks (assignments not yet submitted in enrolled courses)
        $enrolledCourseIds = Enrollment::where('user_id', $user?->id)->pluck('course_id');
        $submittedAssignmentIds = \App\Models\Submission::where('user_id', $user?->id)->pluck('assignment_id');

        $pendingTasks = \App\Models\Assignment::whereIn('course_id', $enrolledCourseIds)
            ->where('is_published', true)
            ->whereNotIn('id', $submittedAssignmentIds)
            ->count();

        $completedCourses = Enrollment::where('user_id', $user?->id)
            ->where('status', 'completed')
            ->count();

        return [
            'user' => $user,
            'enrollments' => $enrollments,
            'totalCourses' => $totalCourses,
            'pendingTasks' => $pendingTasks,
            'completedCourses' => $completedCourses,
        ];
    }
}
?>

<x-slot name="header">
    <h2 class="font-semibold text-xl text-slate-800 leading-tight">
        Dashboard
    </h2>
</x-slot>

<div class="py-6 bg-slate-50 min-h-screen px-4 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-7xl space-y-6">
        <div class="rounded-2xl bg-gradient-to-r from-indigo-600 to-violet-600 p-6 text-white shadow-lg">
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div>
                    <p class="text-sm font-medium uppercase tracking-[0.2em] text-indigo-100">Selamat datang</p>
                    <h1 class="mt-2 text-2xl font-semibold">Halo, {{ auth()->user()?->name ?? 'Murid' }} 👋</h1>
                    <p class="mt-2 max-w-2xl text-sm text-indigo-100">Lanjutkan pembelajaran Anda dan pantau progres kursus secara praktis.</p>
                </div>
                <a href="{{ route('student.courses.catalog') }}" class="inline-flex items-center justify-center rounded-full bg-white px-4 py-2 text-sm font-semibold text-indigo-700 transition hover:bg-indigo-50">
                    Jelajahi Kursus
                </a>
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-500">Total Kursus Diikuti</p>
                <p class="mt-3 text-3xl font-semibold text-slate-900">{{ $totalCourses }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-500">Tugas Menunggu</p>
                <p class="mt-3 text-3xl font-semibold text-slate-900">{{ $pendingTasks }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-500">Kursus Selesai</p>
                <p class="mt-3 text-3xl font-semibold text-slate-900">{{ $completedCourses }}</p>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-semibold text-slate-900">Kursus Terbaru</h2>
                    <p class="text-sm text-slate-500">Lanjutkan kursus yang baru saja Anda ikuti.</p>
                </div>
                <a href="{{ route('student.courses.my') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">Lihat Semua</a>
            </div>

            @if($enrollments->isEmpty())
                <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-sm text-slate-500">
                    Anda belum mengikuti kursus apapun. Mulai dengan menjelajahi katalog kursus.
                </div>
            @else
                <div class="grid gap-6 md:grid-cols-3">
                    @foreach($enrollments as $enrollment)
                        @php
                            $progress = $enrollment->getProgressPercent();
                        @endphp
                        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-slate-50 flex flex-col justify-between h-full group hover:shadow-md transition">
                            <div>
                                <div class="flex h-32 items-center justify-center bg-gradient-to-br from-indigo-100 to-violet-100 relative">
                                    <svg class="h-12 w-12 text-indigo-500 group-hover:scale-110 transition duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                                    </svg>
                                </div>
                                <div class="p-4">
                                    <h3 class="text-base font-semibold text-slate-900 line-clamp-1">{{ $enrollment->course?->title ?? 'Kursus' }}</h3>
                                    <p class="mt-1 text-xs text-slate-500 line-clamp-2">{{ $enrollment->course?->description ? Str::limit($enrollment->course->description, 80) : 'Belum ada deskripsi.' }}</p>
                                    
                                    <div class="mt-4">
                                        <div class="flex items-center justify-between text-[11px] text-slate-500 mb-1">
                                            <span>Progres Belajar</span>
                                            <span class="font-semibold text-indigo-600">{{ $progress }}%</span>
                                        </div>
                                        <div class="h-2 w-full rounded-full bg-slate-200 overflow-hidden">
                                            <div class="h-full bg-indigo-600 rounded-full transition-all duration-500" style="width: {{ $progress }}%"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="px-4 pb-4 pt-2 border-t border-slate-100 flex justify-end">
                                <a href="{{ route('student.courses.learn', $enrollment->course) }}" class="inline-flex items-center rounded-full bg-indigo-600 px-3 py-1.5 text-xs font-medium text-white transition hover:bg-indigo-700">
                                    Mulai Belajar
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
