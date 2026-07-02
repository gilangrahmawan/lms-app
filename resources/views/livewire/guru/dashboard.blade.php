<?php

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Submission;
use App\Models\Assignment;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guru')] class extends Component
{
    public $selectedCourseId = null;
    public $selectedStudentId = null;
    public $showGradingModal = false;
    public $showStudentModal = false;

    // Grading Form fields
    public $gradingAssignmentId = null;
    public $gradingStudentId = null;
    public $gradingScore = '';
    public $gradingFeedback = '';

    public $message = '';
    public $messageType = 'success';

    public function selectCourse($courseId)
    {
        $this->selectedCourseId = $courseId;
        $this->selectedStudentId = null;
        $this->showGradingModal = false;
        $this->showStudentModal = false;
        $this->message = '';
    }

    public function selectStudent($studentId)
    {
        $this->selectedStudentId = $studentId;
        $this->showStudentModal = true;
    }

    public function openGradingModal($assignmentId, $studentId)
    {
        $this->gradingAssignmentId = $assignmentId;
        $this->gradingStudentId = $studentId;
        
        $submission = Submission::where('assignment_id', $assignmentId)
            ->where('user_id', $studentId)
            ->first();
            
        if ($submission) {
            $this->gradingScore = $submission->score;
            $this->gradingFeedback = $submission->feedback;
        } else {
            $this->gradingScore = '';
            $this->gradingFeedback = '';
        }
        
        $this->showGradingModal = true;
    }

    public function saveGrade()
    {
        $assignment = Assignment::findOrFail($this->gradingAssignmentId);
        
        $this->validate([
            'gradingScore' => 'required|numeric|min:0|max:' . $assignment->max_score,
            'gradingFeedback' => 'nullable|string',
        ], [
            'gradingScore.required' => 'Skor nilai harus diisi.',
            'gradingScore.numeric' => 'Skor nilai harus berupa angka.',
            'gradingScore.min' => 'Skor minimal adalah 0.',
            'gradingScore.max' => 'Skor maksimal adalah ' . $assignment->max_score . '.',
        ]);
        
        $enrollment = Enrollment::where('user_id', $this->gradingStudentId)
            ->where('course_id', $this->selectedCourseId)
            ->first();
            
        if (!$enrollment) {
            $this->message = 'Siswa tidak terdaftar di kelas ini.';
            $this->messageType = 'error';
            return;
        }
        
        Submission::updateOrCreate(
            [
                'assignment_id' => $this->gradingAssignmentId,
                'user_id' => $this->gradingStudentId,
                'enrollment_id' => $enrollment->id,
            ],
            [
                'score' => $this->gradingScore,
                'feedback' => $this->gradingFeedback,
                'status' => 'graded',
                'submitted_at' => now(),
            ]
        );
        
        // Recalculate enrollment status if completed
        $progress = $enrollment->getProgressPercent();
        if ($progress >= 100) {
            $enrollment->update(['status' => 'completed']);
        } else {
            $enrollment->update(['status' => 'active']);
        }
        
        $this->message = 'Nilai berhasil disimpan!';
        $this->messageType = 'success';
        $this->showGradingModal = false;
        
        $this->gradingScore = '';
        $this->gradingFeedback = '';
    }

    public function closeModals()
    {
        $this->showGradingModal = false;
        $this->showStudentModal = false;
        $this->selectedStudentId = null;
        $this->message = '';
    }

    public function with(): array
    {
        $guruId = Auth::id();
        $guruCourseIds = Course::where('user_id', $guruId)->pluck('id');

        $courses = Course::where('user_id', $guruId)->get();

        $totalCourses = Course::where('user_id', $guruId)->count();
        
        $totalStudents = Enrollment::whereIn('course_id', $guruCourseIds)
            ->distinct('user_id')
            ->count();

        $pendingGrading = Submission::whereHas('assignment', function ($q) use ($guruCourseIds) {
                $q->whereIn('course_id', $guruCourseIds);
            })
            ->where('status', 'submitted')
            ->count();

        // Data for selected course/class
        $enrollments = [];
        $assignments = [];
        $submissionsMatrix = [];
        $selectedStudent = null;
        $studentSubmissions = [];

        if ($this->selectedCourseId) {
            $enrollments = Enrollment::with('user')
                ->where('course_id', $this->selectedCourseId)
                ->get();

            $assignments = Assignment::where('course_id', $this->selectedCourseId)
                ->orderBy('id')
                ->get();

            $submissions = Submission::whereIn('assignment_id', $assignments->pluck('id'))->get();
            
            foreach ($submissions as $sub) {
                $submissionsMatrix[$sub->user_id][$sub->assignment_id] = $sub;
            }
        }

        if ($this->selectedStudentId) {
            $selectedStudent = User::findOrFail($this->selectedStudentId);
            $studentSubmissions = Submission::where('user_id', $this->selectedStudentId)
                ->whereIn('assignment_id', $assignments->pluck('id'))
                ->get()
                ->keyBy('assignment_id');
        }

        return [
            'courses' => $courses,
            'totalCourses' => $totalCourses,
            'totalStudents' => $totalStudents,
            'pendingGrading' => $pendingGrading,
            'enrollments' => $enrollments,
            'assignments' => $assignments,
            'submissionsMatrix' => $submissionsMatrix,
            'selectedStudent' => $selectedStudent,
            'studentSubmissions' => $studentSubmissions,
        ];
    }
}
?>

<x-slot name="header">
    <h2 class="font-semibold text-xl text-slate-800 leading-tight">
        Dashboard Guru
    </h2>
</x-slot>

<div class="py-6 bg-slate-50 min-h-screen px-4 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-7xl space-y-6">
        
        <!-- Welcome banner -->
        <div class="rounded-2xl bg-gradient-to-r from-violet-600 to-indigo-600 p-6 text-white shadow-lg">
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div>
                    <p class="text-sm font-medium uppercase tracking-[0.2em] text-violet-100 font-semibold">Selamat datang</p>
                    <h1 class="mt-2 text-2xl font-bold">Halo, {{ auth()->user()->name }} 🎓</h1>
                    <p class="mt-2 max-w-2xl text-sm text-violet-100">Kelola silabus kelas, nilai pekerjaan murid, dan pantau perkembangan belajar secara langsung di dashboard Anda.</p>
                </div>
                <a href="{{ route('guru.courses.index') }}" class="inline-flex items-center justify-center rounded-full bg-white px-4 py-2 text-sm font-semibold text-violet-700 transition hover:bg-violet-50 shadow">
                    Kelola Kursus Saya
                </a>
            </div>
        </div>

        @if($message)
            <div class="p-4 rounded-xl shadow-sm border {{ $messageType === 'success' ? 'bg-green-50 border-green-200 text-green-800' : 'bg-red-50 border-red-200 text-red-800' }} flex items-center">
                @if($messageType === 'success')
                    <svg class="w-5 h-5 mr-2 text-green-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                @else
                    <svg class="w-5 h-5 mr-2 text-red-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                @endif
                <span class="text-sm font-medium">{{ $message }}</span>
            </div>
        @endif

        <!-- Stat Cards -->
        <div class="grid gap-4 md:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm flex items-center space-x-4">
                <div class="p-3.5 bg-violet-50 text-violet-600 rounded-xl">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                </div>
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Kursus Anda</p>
                    <p class="mt-1 text-2xl font-bold text-slate-900">{{ $totalCourses }} Kursus</p>
                </div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm flex items-center space-x-4">
                <div class="p-3.5 bg-sky-50 text-sky-600 rounded-xl">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                </div>
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Murid Anda</p>
                    <p class="mt-1 text-2xl font-bold text-slate-900">{{ $totalStudents }} Murid</p>
                </div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm flex items-center space-x-4">
                <div class="p-3.5 bg-amber-50 text-amber-600 rounded-xl">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                </div>
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Tugas Butuh Penilaian</p>
                    <p class="mt-1 text-2xl font-bold text-slate-900">{{ $pendingGrading }} Tugas</p>
                </div>
            </div>
        </div>

        <!-- Course Selector and Details -->
        <div class="grid gap-6 lg:grid-cols-3">
            
            <!-- Left: Course List -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-4">
                <h3 class="font-bold text-slate-800 text-sm">Pilih Kelas untuk Dipantau</h3>
                <div class="divide-y divide-slate-100 max-h-96 overflow-y-auto pr-2">
                    @forelse($courses as $course)
                        <button wire:click="selectCourse({{ $course->id }})" class="w-full text-left py-3 flex items-center justify-between hover:bg-slate-50 px-2 rounded-xl transition {{ $selectedCourseId === $course->id ? 'bg-violet-50 text-violet-700' : 'text-slate-650' }}">
                            <span class="text-xs font-semibold leading-snug line-clamp-2 pr-2">{{ $course->title }}</span>
                            <span class="text-[10px] bg-slate-150 px-1.5 py-0.5 rounded-full text-slate-500 font-bold flex-shrink-0">
                                {{ $course->enrollments()->count() }} Murid
                            </span>
                        </button>
                    @empty
                        <p class="text-xs text-slate-450 italic py-4">Belum ada kelas yang Anda buat.</p>
                    @endforelse
                </div>
            </div>

            <!-- Right (2 cols): Details and Grading Sheet -->
            <div class="lg:col-span-2 space-y-6">
                @if(!$selectedCourseId)
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center text-slate-500 text-sm">
                        <svg class="w-12 h-12 text-slate-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                        Pilih salah satu kelas di sebelah kiri untuk melihat rekapitulasi nilai tugas murid.
                    </div>
                @else
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm overflow-hidden">
                        <div class="mb-4 flex items-center justify-between">
                            <h3 class="font-bold text-slate-800 text-sm">Rekap Lembar Tugas Siswa</h3>
                            <span class="text-[10px] text-slate-400">Total: {{ count($enrollments) }} Siswa Terdaftar</span>
                        </div>
                        
                        @if($enrollments->isEmpty())
                            <p class="text-xs text-slate-450 italic py-6 text-center">Belum ada murid yang bergabung di kelas ini.</p>
                        @elseif($assignments->isEmpty())
                            <p class="text-xs text-slate-450 italic py-6 text-center">Belum ada tugas yang dibuat untuk kelas ini.</p>
                        @else
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-slate-100">
                                    <thead class="bg-slate-50">
                                        <tr>
                                            <th class="px-3 py-2.5 text-left text-[10px] font-semibold text-slate-500 uppercase tracking-wider">Nama Murid</th>
                                            @foreach($assignments as $assignment)
                                                <th class="px-3 py-2.5 text-center text-[10px] font-semibold text-slate-500 uppercase tracking-wider" title="{{ $assignment->title }}">
                                                    <span class="line-clamp-1 max-w-[100px]">{{ $assignment->title }}</span>
                                                </th>
                                            @endforeach
                                            <th class="px-3 py-2.5 text-right text-[10px] font-semibold text-slate-500 uppercase tracking-wider">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-slate-100 text-xs">
                                        @foreach($enrollments as $enrollment)
                                            <tr class="hover:bg-slate-50">
                                                <td class="px-3 py-3 whitespace-nowrap font-medium text-slate-900">
                                                    {{ $enrollment->user?->name }}
                                                </td>
                                                @foreach($assignments as $assignment)
                                                    @php
                                                        $sub = $submissionsMatrix[$enrollment->user_id][$assignment->id] ?? null;
                                                    @endphp
                                                    <td class="px-3 py-3 whitespace-nowrap text-center">
                                                        @if($sub)
                                                            @if($sub->status === 'graded')
                                                                <button wire:click="openGradingModal({{ $assignment->id }}, {{ $enrollment->user_id }})" class="font-bold text-green-600 hover:underline">
                                                                    {{ $sub->score }} / {{ $assignment->max_score }}
                                                                </button>
                                                            @else
                                                                <button wire:click="openGradingModal({{ $assignment->id }}, {{ $enrollment->user_id }})" class="px-2 py-0.5 bg-amber-100 text-amber-800 rounded-full font-semibold text-[10px] hover:bg-amber-200 transition">
                                                                    Butuh Nilai
                                                                </button>
                                                            @endif
                                                        @else
                                                            <span class="text-slate-350 italic text-[11px]">Kosong</span>
                                                        @endif
                                                    </td>
                                                @endforeach
                                                <td class="px-3 py-3 whitespace-nowrap text-right">
                                                    <button wire:click="selectStudent({{ $enrollment->user_id }})" class="text-xs font-semibold text-violet-600 hover:text-violet-850 hover:underline">
                                                        Detail Siswa
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

        </div>
    </div>

    <!-- Modal 1: Grading / Assessment Sheet -->
    @if($showGradingModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
            <div class="bg-white rounded-2xl w-full max-w-md p-6 shadow-xl border border-slate-100">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <h3 class="font-bold text-slate-800 text-base">Penilaian Tugas</h3>
                    <button wire:click="closeModals" class="text-slate-400 hover:text-slate-600 transition focus:outline-none">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                
                @php
                    $assignObj = \App\Models\Assignment::find($this->gradingAssignmentId);
                    $subObj = \App\Models\Submission::where('assignment_id', $this->gradingAssignmentId)->where('user_id', $this->gradingStudentId)->first();
                    $studentObj = \App\Models\User::find($this->gradingStudentId);
                @endphp

                <div class="space-y-4 text-xs text-slate-600">
                    <div>
                        <span class="text-slate-450 block">Nama Siswa:</span>
                        <span class="font-semibold text-slate-800 text-sm mt-0.5 inline-block">{{ $studentObj?->name }}</span>
                    </div>
                    <div>
                        <span class="text-slate-450 block">Nama Tugas:</span>
                        <span class="font-semibold text-slate-800 mt-0.5 inline-block">{{ $assignObj?->title }}</span>
                    </div>
                    
                    @if($subObj)
                        <div class="p-3 bg-slate-50 rounded-xl border border-slate-200">
                            <span class="text-slate-450 font-bold block mb-1">Jawaban Murid:</span>
                            <p class="text-slate-700 leading-relaxed max-h-40 overflow-y-auto">{!! nl2br(e($subObj->content)) !!}</p>
                            @if($subObj->file_path)
                                <div class="mt-2.5 pt-2.5 border-t border-slate-200 flex items-center space-x-2 text-indigo-650">
                                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path></svg>
                                    <a href="{{ asset('storage/' . $subObj->file_path) }}" target="_blank" class="hover:underline font-semibold">Buka File Lampiran Tugas</a>
                                </div>
                            @endif
                        </div>
                    @else
                        <p class="text-slate-400 italic">Siswa belum mengunggah jawaban secara resmi.</p>
                    @endif

                    <form wire:submit.prevent="saveGrade" class="space-y-4 pt-2">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Skor Nilai (Maksimal: {{ $assignObj?->max_score }}):</label>
                            <input type="number" step="1" wire:model="gradingScore" class="w-full text-sm rounded-xl border-slate-350 focus:ring-violet-500 focus:border-violet-500 shadow-sm" placeholder="Masukkan nilai angka...">
                            @error('gradingScore') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Catatan / Feedback Guru:</label>
                            <textarea wire:model="gradingFeedback" rows="3" class="w-full text-xs rounded-xl border-slate-350 focus:ring-violet-500 focus:border-violet-500 shadow-sm" placeholder="Tulis masukan, arahan, atau pujian untuk murid..."></textarea>
                            @error('gradingFeedback') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="pt-2 flex justify-end space-x-2">
                            <button type="button" wire:click="closeModals" class="px-4 py-2 border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold rounded-xl transition">Batal</button>
                            <button type="submit" class="px-5 py-2 bg-violet-600 hover:bg-violet-750 text-white font-semibold rounded-xl shadow-md shadow-violet-200 transition">Simpan Nilai</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal 2: Student Learning Profile Sheet -->
    @if($showStudentModal && $selectedStudent)
        @php
            $enrollObj = \App\Models\Enrollment::where('user_id', $this->selectedStudentId)->where('course_id', $this->selectedCourseId)->first();
            $progressPercent = $enrollObj ? $enrollObj->getProgressPercent() : 0;
            $completedMaterialsCount = \App\Models\CompletedMaterial::where('user_id', $this->selectedStudentId)
                ->whereIn('material_id', \App\Models\Material::whereHas('module', function($q) {
                    $q->where('course_id', $this->selectedCourseId);
                })->pluck('id'))
                ->count();
            $totalMaterialsCount = \App\Models\Material::whereHas('module', function($q) {
                $q->where('course_id', $this->selectedCourseId);
            })->count();
        @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
            <div class="bg-white rounded-2xl w-full max-w-lg p-6 shadow-xl border border-slate-100">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <h3 class="font-bold text-slate-800 text-base">Profil Belajar Siswa</h3>
                    <button wire:click="closeModals" class="text-slate-400 hover:text-slate-600 transition focus:outline-none">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <div class="space-y-4 text-xs">
                    <div class="flex items-center space-x-3">
                        <div class="h-10 w-10 rounded-full bg-violet-100 text-violet-700 flex items-center justify-center font-bold text-sm">
                            {{ strtoupper(substr($selectedStudent->name, 0, 1)) }}
                        </div>
                        <div>
                            <h4 class="font-bold text-slate-800 text-sm leading-snug">{{ $selectedStudent->name }}</h4>
                            <p class="text-slate-400 text-xs mt-0.5">{{ $selectedStudent->email }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4 border-t border-slate-100 pt-3">
                        <div>
                            <span class="text-slate-500 block">NIS (Nomor Induk Siswa):</span>
                            <span class="font-medium text-slate-800 mt-1 inline-block">{{ $selectedStudent->student_id_number ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-500 block">Asal Sekolah:</span>
                            <span class="font-medium text-slate-800 mt-1 inline-block">{{ $selectedStudent->school_name ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-500 block">Nama Orang Tua:</span>
                            <span class="font-medium text-slate-800 mt-1 inline-block">{{ $selectedStudent->parent_name ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-500 block">Kontak Orang Tua:</span>
                            <span class="font-medium text-slate-800 mt-1 inline-block">{{ $selectedStudent->parent_phone ?? '-' }}</span>
                        </div>
                    </div>

                    <div class="border-t border-slate-100 pt-3 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-700">Materi Selesai Dibaca:</span>
                            <span class="font-semibold text-slate-800">{{ $completedMaterialsCount }} / {{ $totalMaterialsCount }} Materi</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-700">Progres Belajar Kelas:</span>
                            <span class="font-bold text-violet-600">{{ $progressPercent }}%</span>
                        </div>
                        <div class="h-2 w-full bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full bg-violet-600 rounded-full transition-all duration-500" style="width: {{ $progressPercent }}%"></div>
                        </div>
                    </div>

                    <div class="pt-2 flex justify-end">
                        <button type="button" wire:click="closeModals" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-750 font-bold rounded-xl transition">Tutup Detail</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>
