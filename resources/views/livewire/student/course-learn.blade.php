<?php

use App\Models\Course;
use App\Models\Module;
use App\Models\Material;
use App\Models\Assignment;
use App\Models\Submission;
use App\Models\CompletedMaterial;
use App\Models\Enrollment;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public Course $course;
    public $activeType = 'material'; // 'material' or 'assignment'
    public $activeId = null;

    // Form inputs for submissions
    public $submissionContent = '';
    public $submissionFile;

    // Feedback messages
    public $message = '';
    public $messageType = 'success';

    // Review Form Fields
    public $reviewRating = 5;
    public $reviewComment = '';
    public $userReview = null;
    public $announcements = [];

    public function mount(Course $course)
    {
        $this->course = $course;

        // Verify access (enrolled murid, or instructor of the course, or admin)
        $user = Auth::user();
        $isEnrolled = Enrollment::where('user_id', $user?->id)
            ->where('course_id', $course->id)
            ->exists();
        $isInstructor = $course->user_id === $user?->id;
        $isAdmin = $user?->hasRole('admin') ?? false;

        if (!$isEnrolled && !$isInstructor && !$isAdmin) {
            abort(403, 'Anda belum terdaftar di kursus ini.');
        }

        // Load existing review if any
        $this->userReview = \App\Models\Review::where('course_id', $course->id)
            ->where('user_id', $user->id)
            ->first();
        if ($this->userReview) {
            $this->reviewRating = $this->userReview->rating;
            $this->reviewComment = $this->userReview->comment;
        }

        // Load announcements
        $this->announcements = \App\Models\Announcement::where('course_id', $course->id)->latest()->get();

        // Set default active material (first material of first module)
        $firstModule = $course->modules()->orderBy('order')->first();
        if ($firstModule) {
            $firstMaterial = $firstModule->materials()->orderBy('order')->first();
            if ($firstMaterial) {
                $this->activeType = 'material';
                $this->activeId = $firstMaterial->id;
            } else {
                $firstAssignment = $firstModule->assignments()->first();
                if ($firstAssignment) {
                    $this->activeType = 'assignment';
                    $this->activeId = $firstAssignment->id;
                }
            }
        }
    }

    public function submitReview()
    {
        $user = Auth::user();
        if ($user->hasRole('admin') || $user->hasRole('guru')) {
            $this->message = 'Admin dan Guru tidak dapat mengirimkan ulasan.';
            $this->messageType = 'error';
            return;
        }

        $this->validate([
            'reviewRating' => 'required|integer|min:1|max:5',
            'reviewComment' => 'nullable|string',
        ]);

        $this->userReview = \App\Models\Review::updateOrCreate(
            [
                'course_id' => $this->course->id,
                'user_id' => Auth::id(),
            ],
            [
                'rating' => $this->reviewRating,
                'comment' => $this->reviewComment,
            ]
        );

        $this->message = 'Ulasan Anda berhasil disimpan!';
        $this->messageType = 'success';
    }

    public function getSubmission()
    {
        if ($this->activeType === 'assignment' && $this->activeId) {
            $enrollment = Enrollment::where('user_id', Auth::id())
                ->where('course_id', $this->course->id)
                ->first();
            if ($enrollment) {
                return Submission::where('user_id', Auth::id())
                    ->where('assignment_id', $this->activeId)
                    ->where('enrollment_id', $enrollment->id)
                    ->first();
            }
        }
        return null;
    }

    public function selectMaterial($id)
    {
        $this->activeType = 'material';
        $this->activeId = $id;
        $this->resetSubmissionForm();
    }

    public function selectAssignment($id)
    {
        $this->activeType = 'assignment';
        $this->activeId = $id;
        $this->resetSubmissionForm();

        // Prepopulate form if submission exists
        $submission = $this->getSubmission();
        if ($submission) {
            $this->submissionContent = $submission->content;
        }
    }

    private function resetSubmissionForm()
    {
        $this->submissionContent = '';
        $this->submissionFile = null;
        $this->message = '';
    }

    public function toggleCompleteMaterial($materialId)
    {
        $user = Auth::user();
        if ($user->hasRole('admin') || $user->hasRole('guru')) {
            $this->message = 'Admin dan Guru tidak dapat menandai materi selesai.';
            $this->messageType = 'error';
            return;
        }

        $userId = Auth::id();
        $completed = CompletedMaterial::where('user_id', $userId)
            ->where('material_id', $materialId)
            ->first();

        if ($completed) {
            $completed->delete();
        } else {
            CompletedMaterial::create([
                'user_id' => $userId,
                'material_id' => $materialId,
                'completed_at' => now(),
            ]);
        }

        // Recalculate progress to update enrollment status if it hits 100%
        $enrollment = Enrollment::where('user_id', $userId)
            ->where('course_id', $this->course->id)
            ->first();

        if ($enrollment) {
            $progress = $enrollment->getProgressPercent();
            if ($progress >= 100) {
                $enrollment->update(['status' => 'completed']);
            } else {
                $enrollment->update(['status' => 'active']);
            }
        }
    }

    public function submitAssignment()
    {
        if ($this->activeType !== 'assignment') {
            return;
        }

        $user = Auth::user();
        if ($user->hasRole('admin') || $user->hasRole('guru')) {
            $this->message = 'Admin dan Guru tidak dapat mengumpulkan tugas.';
            $this->messageType = 'error';
            return;
        }

        $this->validate([
            'submissionContent' => 'required|string|min:10',
            'submissionFile' => 'nullable|file|max:10240', // 10MB max
        ], [
            'submissionContent.required' => 'Konten jawaban wajib diisi.',
            'submissionContent.min' => 'Jawaban minimal 10 karakter.',
            'submissionFile.max' => 'File tidak boleh lebih dari 10MB.',
        ]);

        $enrollment = Enrollment::where('user_id', Auth::id())
            ->where('course_id', $this->course->id)
            ->first();

        if (!$enrollment) {
            $this->message = 'Pendaftaran tidak ditemukan.';
            $this->messageType = 'error';
            return;
        }

        $filePath = null;
        if ($this->submissionFile) {
            $filePath = $this->submissionFile->store('submissions', 'public');
        }

        // Check if submission already exists
        $submission = Submission::where('user_id', Auth::id())
            ->where('assignment_id', $this->activeId)
            ->where('enrollment_id', $enrollment->id)
            ->first();

        if ($submission) {
            $submission->update([
                'content' => $this->submissionContent,
                'file_path' => $filePath ?? $submission->file_path,
                'submitted_at' => now(),
                'status' => 'submitted',
            ]);
            $this->message = 'Tugas berhasil diperbarui!';
        } else {
            Submission::create([
                'assignment_id' => $this->activeId,
                'enrollment_id' => $enrollment->id,
                'user_id' => Auth::id(),
                'content' => $this->submissionContent,
                'file_path' => $filePath,
                'submitted_at' => now(),
                'status' => 'submitted',
            ]);
            $this->message = 'Tugas berhasil dikumpulkan!';
        }

        $this->messageType = 'success';
    }

    public function with(): array
    {
        $this->course->load(['modules.materials', 'modules.assignments']);

        $enrollment = Enrollment::where('user_id', Auth::id())
            ->where('course_id', $this->course->id)
            ->first();
        $progressPercent = $enrollment ? $enrollment->getProgressPercent() : 0;

        $activeMaterial = null;
        if ($this->activeType === 'material' && $this->activeId) {
            $activeMaterial = Material::find($this->activeId);
        }

        $activeAssignment = null;
        if ($this->activeType === 'assignment' && $this->activeId) {
            $activeAssignment = Assignment::find($this->activeId);
        }

        $completedMaterialIds = CompletedMaterial::where('user_id', Auth::id())
            ->whereIn('material_id', Material::whereHas('module', function ($q) {
                $q->where('course_id', $this->course->id);
            })->pluck('id'))
            ->pluck('material_id')
            ->toArray();

        $submission = $this->getSubmission();

        return [
            'activeMaterial' => $activeMaterial,
            'activeAssignment' => $activeAssignment,
            'completedMaterialIds' => $completedMaterialIds,
            'submission' => $submission,
            'progressPercent' => $progressPercent,
        ];
    }

    public function render(): mixed
    {
        $user = Auth::user();
        if ($user && $user->hasRole('admin')) {
            $layout = 'layouts.admin';
        } elseif ($user && $user->hasRole('guru')) {
            $layout = 'layouts.guru';
        } else {
            $layout = 'layouts.app';
        }

        return view('livewire.student.course-learn', $this->with())->layout($layout);
    }
}
?>

<x-slot name="header">
    <div class="flex items-center space-x-3">
        <a href="{{ route('student.courses.my') }}" class="inline-flex items-center text-slate-500 hover:text-slate-700 transition">
            <svg class="w-5 h-5 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Kembali
        </a>
        <span class="text-slate-300">|</span>
        <h2 class="font-semibold text-xl text-slate-800 leading-tight">
            {{ $course->title }}
        </h2>
    </div>
</x-slot>

<div class="py-6 bg-slate-50 min-h-screen">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex flex-col lg:flex-row gap-6">
            
            <!-- LEFT PANEL: Main Content Area (70% width) -->
            <div class="w-full lg:w-2/3 flex flex-col space-y-6">
                
                <!-- Progress Bar Card -->
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5">
                    <div class="flex items-center justify-between text-xs text-slate-600 mb-2">
                        <span class="font-semibold">Progres Belajar Kursus</span>
                        <span class="font-bold text-indigo-650">{{ $progressPercent }}% Selesai</span>
                    </div>
                    <div class="h-2 w-full bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full bg-indigo-600 rounded-full transition-all duration-500" style="width: {{ $progressPercent }}%"></div>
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

                @if($activeType === 'material' && $activeMaterial)
                    <!-- Material Content Card -->
                    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                        
                        <!-- Video Player (If material is video) -->
                        @if($activeMaterial->type === 'video')
                            <div class="w-full bg-slate-900 aspect-video flex items-center justify-center relative overflow-hidden">
                                @if($activeMaterial->file_path)
                                    @if(str_starts_with($activeMaterial->file_path, 'http'))
                                        <!-- Embedded video (YouTube/Vimeo) -->
                                        <iframe class="w-full h-full" src="{{ $activeMaterial->file_path }}" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                                    @else
                                        <!-- HTML5 Local Video -->
                                        <video src="{{ asset('storage/' . $activeMaterial->file_path) }}" controls class="w-full h-full"></video>
                                    @endif
                                @else
                                    <!-- HTML5 Local Video (Fallback sample video if none uploaded) -->
                                    <video src="https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/BigBuckBunny.mp4" controls class="w-full h-full"></video>
                                @endif
                            </div>
                        @endif

                        <div class="p-6 sm:p-8 space-y-6">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                                <div>
                                    <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-indigo-50 text-indigo-700">
                                        @if($activeMaterial->type === 'video') Video @elseif($activeMaterial->type === 'document') Dokumen @else Artikel @endif
                                    </span>
                                    <h1 class="text-2xl font-bold text-slate-900 mt-2">{{ $activeMaterial->title }}</h1>
                                </div>

                                <!-- Checkbox Selesai -->
                                <button wire:click="toggleCompleteMaterial({{ $activeMaterial->id }})" class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl text-sm font-semibold transition duration-300 {{ in_array($activeMaterial->id, $completedMaterialIds) ? 'bg-green-600 hover:bg-green-700 text-white shadow-md shadow-green-200' : 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-md shadow-indigo-200' }}">
                                    @if(in_array($activeMaterial->id, $completedMaterialIds))
                                        <svg class="w-5 h-5 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                        Selesai Diikuti (Batal)
                                    @else
                                        Tandai Selesai
                                    @endif
                                </button>
                            </div>

                            <!-- Document Download -->
                            @if($activeMaterial->type === 'document' && $activeMaterial->file_path)
                                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
                                    <div class="flex items-center space-x-3">
                                        <svg class="w-8 h-8 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                                        <div>
                                            <span class="text-sm font-semibold text-slate-800 block">File Lampiran Belajar</span>
                                            <span class="text-xs text-slate-500">Unduh dokumen materi pendukung pembelajaran.</span>
                                        </div>
                                    </div>
                                    <a href="{{ asset('storage/' . $activeMaterial->file_path) }}" target="_blank" class="px-4 py-2 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-semibold rounded-lg shadow-sm transition">
                                        Download PDF
                                    </a>
                                </div>
                            @endif

                            <div class="prose max-w-none text-slate-600 leading-relaxed">
                                {!! nl2br(e($activeMaterial->content)) !!}
                            </div>
                        </div>
                    </div>
                @elseif($activeType === 'assignment' && $activeAssignment)
                    <!-- Assignment Content Card -->
                    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8 space-y-6">
                        <div class="border-b border-slate-100 pb-4">
                            <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-amber-50 text-amber-700">Tugas Praktik</span>
                            <h1 class="text-2xl font-bold text-slate-900 mt-2">{{ $activeAssignment->title }}</h1>
                            <div class="flex flex-wrap items-center gap-4 text-xs text-slate-500 mt-3">
                                <div class="flex items-center">
                                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                    Batas Pengumpulan: {{ $activeAssignment->due_date ? $activeAssignment->due_date->format('d M Y - H:i') : 'Tanpa batas waktu' }}
                                </div>
                                <div class="flex items-center">
                                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"></path></svg>
                                    Nilai Maksimal: {{ $activeAssignment->max_score }} Poin
                                </div>
                            </div>
                        </div>

                        <div class="prose max-w-none text-slate-600">
                            <h3 class="text-sm font-semibold text-slate-800">Petunjuk Tugas:</h3>
                            <p>{!! nl2br(e($activeAssignment->description)) !!}</p>
                        </div>

                        <!-- Submission Status Info -->
                        @if($submission)
                            <div class="p-4 rounded-xl border {{ $submission->status === 'graded' ? 'bg-indigo-50/50 border-indigo-100 text-indigo-900' : 'bg-slate-50 border-slate-200 text-slate-800' }}">
                                <h3 class="text-sm font-semibold mb-2">Status Pengumpulan Tugas Anda:</h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                                    <div>
                                        <span class="text-slate-500 block">Status:</span>
                                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold mt-1 inline-block {{ $submission->status === 'graded' ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800' }}">
                                            {{ $submission->status === 'graded' ? 'Sudah Dinilai' : 'Menunggu Penilaian' }}
                                        </span>
                                    </div>
                                    <div>
                                        <span class="text-slate-500 block">Dikirim Pada:</span>
                                        <span class="font-medium mt-1 inline-block text-slate-800">{{ $submission->submitted_at ? $submission->submitted_at->format('d M Y - H:i') : '-' }}</span>
                                    </div>
                                    @if($submission->status === 'graded')
                                        <div>
                                            <span class="text-slate-500 block">Nilai Tugas:</span>
                                            <span class="text-lg font-bold text-indigo-700 mt-1 inline-block">{{ $submission->score }} / {{ $activeAssignment->max_score }}</span>
                                        </div>
                                        @if($submission->feedback)
                                            <div class="col-span-1 md:col-span-2 mt-3 p-3 bg-violet-50 rounded-xl border border-violet-100">
                                                <span class="text-slate-700 font-bold block mb-1">Catatan / Feedback Guru:</span>
                                                <p class="text-slate-600 leading-relaxed">{{ $submission->feedback }}</p>
                                            </div>
                                        @endif
                                    @endif
                                </div>
                                @if($submission->file_path)
                                    <div class="mt-3 pt-3 border-t border-slate-200 flex items-center space-x-2 text-xs">
                                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path></svg>
                                        <a href="{{ asset('storage/' . $submission->file_path) }}" target="_blank" class="text-indigo-600 hover:underline">Download file lampiran jawaban Anda</a>
                                    </div>
                                @endif
                            </div>
                        @endif

                        <!-- Submission Form -->
                        <div class="border-t border-slate-100 pt-6">
                            <h3 class="text-sm font-semibold text-slate-800 mb-4">
                                {{ $submission ? 'Perbarui Jawaban Anda' : 'Kirim Jawaban Anda' }}
                            </h3>
                            
                            @if($submission && $submission->status === 'graded')
                                <p class="text-xs text-slate-500 italic mb-4">Tugas telah dinilai oleh guru dan tidak dapat diubah lagi.</p>
                            @else
                                <form wire:submit.prevent="submitAssignment" class="space-y-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">Isi Jawaban/Catatan:</label>
                                        <textarea wire:model="submissionContent" rows="5" class="w-full text-sm rounded-xl border-slate-300 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm" placeholder="Tuliskan jawaban Anda di sini atau penjelasan singkat tentang tugas Anda..."></textarea>
                                        @error('submissionContent') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">Unggah Lampiran (Opsional, PDF/ZIP/Image, Maks 10MB):</label>
                                        <input type="file" wire:model="submissionFile" class="block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer">
                                        <div wire:loading wire:target="submissionFile" class="text-xs text-slate-500 mt-1.5 flex items-center">
                                            <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-indigo-600" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                            Mengunggah file...
                                        </div>
                                        @error('submissionFile') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                                    </div>

                                    <div class="pt-2">
                                        <button type="submit" class="inline-flex items-center px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-xs rounded-xl shadow-md shadow-indigo-200 transition">
                                            {{ $submission ? 'Perbarui Jawaban' : 'Kirim Jawaban' }}
                                        </button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    </div>
                @else
                    <!-- Fallback: No lesson or assignment available -->
                    <div class="bg-white rounded-2xl p-12 shadow-sm border border-slate-200 text-center space-y-4">
                        <svg class="w-16 h-16 text-slate-300 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                        <div>
                            <h3 class="text-slate-800 font-semibold text-lg">Materi Pembelajaran Kosong</h3>
                            <p class="text-slate-500 text-sm mt-1">Belum ada materi atau tugas yang diterbitkan dalam kursus ini.</p>
                        </div>
                    </div>
                @endif

                <!-- Tabs for Announcements & Reviews -->
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 space-y-6" x-data="{ subTab: 'announcements' }">
                    <div class="border-b border-slate-100 flex space-x-4">
                        <button @click="subTab = 'announcements'" :class="subTab === 'announcements' ? 'border-indigo-600 text-indigo-600 font-bold' : 'border-transparent text-slate-500 hover:text-slate-700'" class="pb-3 border-b-2 text-xs font-semibold transition focus:outline-none">
                            Pengumuman Kelas ({{ count($announcements) }})
                        </button>
                        <button @click="subTab = 'reviews'" :class="subTab === 'reviews' ? 'border-indigo-600 text-indigo-600 font-bold' : 'border-transparent text-slate-500 hover:text-slate-700'" class="pb-3 border-b-2 text-xs font-semibold transition focus:outline-none">
                            Ulasan Kursus
                        </button>
                    </div>

                    <!-- Announcements Tab Content -->
                    <div x-show="subTab === 'announcements'" class="space-y-4">
                        @forelse($announcements as $announcement)
                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-100 space-y-2">
                                <div class="flex items-center justify-between">
                                    <h4 class="font-bold text-slate-800 text-sm">{{ $announcement->title }}</h4>
                                    <span class="text-[10px] text-slate-400 font-medium">{{ $announcement->created_at->format('d M Y - H:i') }}</span>
                                </div>
                                <p class="text-xs text-slate-600 leading-relaxed">{!! nl2br(e($announcement->content)) !!}</p>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 italic">Belum ada pengumuman dari Guru untuk kelas ini.</p>
                        @endforelse
                    </div>

                    <!-- Reviews Tab Content -->
                    <div x-show="subTab === 'reviews'" class="space-y-4">
                        @if($userReview)
                            <div class="p-4 rounded-xl bg-green-50/50 border border-green-100 text-xs text-green-800 flex items-start space-x-3 mb-2">
                                <svg class="w-4 h-4 text-green-500 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                <div>
                                    <span class="font-bold block">Ulasan Anda Telah Terkirim!</span>
                                    <p class="mt-0.5 text-green-700">Terima kasih atas masukan Anda. Anda dapat memperbaruinya kapan saja menggunakan form di bawah.</p>
                                </div>
                            </div>
                        @endif

                        <form wire:submit.prevent="submitReview" class="space-y-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Rating Bintang:</label>
                                <div class="flex items-center space-x-1.5">
                                    @for($ratingValue = 1; $ratingValue <= 5; $ratingValue++)
                                        <button type="button" wire:click="$set('reviewRating', {{ $ratingValue }})" class="focus:outline-none">
                                            @if($ratingValue <= $reviewRating)
                                                <svg class="w-6 h-6 text-amber-400 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                            @else
                                                <svg class="w-6 h-6 text-slate-200 fill-current hover:text-amber-300" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                            @endif
                                        </button>
                                    @endfor
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tulis Ulasan Anda:</label>
                                <textarea wire:model="reviewComment" rows="3" class="w-full text-xs rounded-xl border-slate-300 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm shadow-indigo-50/10" placeholder="Bagikan tanggapan Anda tentang materi atau gaya pengajaran kursus ini..."></textarea>
                            </div>

                            <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow-sm transition">
                                Simpan Ulasan
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- RIGHT PANEL: Curriculum / Syllabus Sidebar (30% width) -->
            <div class="w-full lg:w-1/3" x-data="{ activeModuleId: {{ $course->modules->first()->id ?? 'null' }} }">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden sticky top-6">
                    
                    <div class="p-4 bg-slate-50 border-b border-slate-200">
                        <h3 class="font-bold text-slate-800 text-sm">Daftar Modul & Materi</h3>
                        <p class="text-slate-500 text-xs mt-1">Silakan ikuti materi secara berurutan.</p>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @forelse($course->modules->sortBy('order') as $module)
                            <!-- Module Accordion Header -->
                            <div class="bg-white">
                                <button @click="activeModuleId = (activeModuleId === {{ $module->id }} ? null : {{ $module->id }})" class="w-full flex items-center justify-between px-4 py-3.5 hover:bg-slate-50 transition text-left">
                                    <div class="pr-2">
                                        <h4 class="font-semibold text-slate-800 text-xs leading-snug">{{ $module->title }}</h4>
                                        <span class="text-[10px] text-slate-500 mt-1 block">
                                            {{ $module->materials->count() }} Materi • {{ $module->assignments->count() }} Tugas
                                        </span>
                                    </div>
                                    <svg class="w-4 h-4 text-slate-400 transform transition-transform duration-300" :class="{'rotate-180': activeModuleId === {{ $module->id }}}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                </button>

                                <!-- Module Items (Materials & Assignments) -->
                                <div x-show="activeModuleId === {{ $module->id }}" x-collapse x-cloak class="bg-slate-50/50 border-t border-slate-100">
                                    <ul class="divide-y divide-slate-100/50">
                                        
                                        <!-- Materials List -->
                                        @foreach($module->materials->sortBy('order') as $material)
                                            <li class="hover:bg-slate-50 transition">
                                                <div class="w-full flex items-start px-4 py-3">
                                                    <!-- Completion Checkbox -->
                                                    <button wire:click="toggleCompleteMaterial({{ $material->id }})" class="mt-0.5 mr-3 flex-shrink-0 focus:outline-none">
                                                        @if(in_array($material->id, $completedMaterialIds))
                                                            <div class="w-4 h-4 bg-green-500 text-white rounded-full flex items-center justify-center">
                                                                 <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                                                            </div>
                                                        @else
                                                            <div class="w-4 h-4 border border-slate-300 rounded-full hover:border-indigo-500 transition"></div>
                                                        @endif
                                                    </button>

                                                    <!-- Material Details Link -->
                                                    <button wire:click="selectMaterial({{ $material->id }})" class="flex-1 text-left flex items-start focus:outline-none">
                                                        <span class="mr-2 mt-0.5 text-slate-400">
                                                            @if($material->type === 'video')
                                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                                            @elseif($material->type === 'document')
                                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                                            @else
                                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                                            @endif
                                                        </span>
                                                        <span class="text-xs leading-relaxed {{ $activeType === 'material' && $activeId === $material->id ? 'font-bold text-indigo-700' : 'text-slate-700' }} hover:text-indigo-600 transition">
                                                            {{ $material->title }}
                                                        </span>
                                                    </button>
                                                </div>
                                            </li>
                                        @endforeach

                                        <!-- Assignments List -->
                                        @foreach($module->assignments as $assignment)
                                            <li class="hover:bg-slate-50 transition border-t border-slate-100/50">
                                                <button wire:click="selectAssignment({{ $assignment->id }})" class="w-full flex items-start px-4 py-3 pl-11 text-left focus:outline-none">
                                                    <span class="mr-2 mt-0.5 text-slate-400">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                                    </span>
                                                    <div class="flex-1 flex items-center justify-between gap-2">
                                                        <span class="text-xs leading-relaxed {{ $activeType === 'assignment' && $activeId === $assignment->id ? 'font-bold text-indigo-700' : 'text-slate-700' }} hover:text-indigo-600 transition">
                                                            {{ $assignment->title }}
                                                        </span>
                                                        
                                                        <!-- Submission status indicator badge -->
                                                        @php
                                                            $sub = \App\Models\Submission::where('user_id', Auth::id())->where('assignment_id', $assignment->id)->first();
                                                        @endphp
                                                        @if($sub)
                                                            <span class="px-1.5 py-0.5 rounded text-[8px] font-semibold {{ $sub->status === 'graded' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' }}">
                                                                {{ $sub->status === 'graded' ? 'Nilai: ' . $sub->score : 'Terkirim' }}
                                                            </span>
                                                        @else
                                                            <span class="px-1.5 py-0.5 rounded text-[8px] font-medium bg-slate-100 text-slate-500">
                                                                Tugas
                                                            </span>
                                                        @endif
                                                    </div>
                                                </button>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        @empty
                            <div class="p-4 text-center text-slate-500 text-xs italic">
                                Belum ada modul belajar.
                            </div>
                        @endforelse
                    </div>

                </div>
            </div>

        </div>
    </div>
</div>
