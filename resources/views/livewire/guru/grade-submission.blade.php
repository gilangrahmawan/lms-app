<?php

use App\Models\Submission;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guru')] class extends Component
{
    public Submission $submission;

    // Form Fields
    public $score;
    public $feedback;

    protected function rules()
    {
        $maxScore = $this->submission->assignment->max_score;
        return [
            'score' => "required|integer|min:0|max:{$maxScore}",
            'feedback' => 'nullable|string',
        ];
    }

    protected $messages = [
        'score.required' => 'Skor wajib diisi.',
        'score.integer' => 'Skor harus berupa angka bulat.',
        'score.min' => 'Skor minimal adalah 0.',
        'score.max' => 'Skor tidak boleh melebihi nilai maksimal tugas.',
    ];

    public function mount(Submission $submission)
    {
        $this->submission = $submission;

        // Verify that the guru owns the course this assignment belongs to
        $guruId = Auth::id();
        $courseOwnerId = $submission->assignment->course->user_id;

        if ($guruId !== $courseOwnerId) {
            abort(403, 'Anda tidak memiliki hak akses untuk menilai tugas ini.');
        }

        $this->score = $submission->score;
        $this->feedback = $submission->feedback;
    }

    public function saveGrade()
    {
        $this->validate();

        $this->submission->update([
            'score' => $this->score,
            'feedback' => $this->feedback,
            'status' => 'graded',
        ]);

        session()->flash('success', 'Tugas atas nama "' . $this->submission->user->name . '" berhasil dinilai dengan skor ' . $this->score . '!');
        return redirect()->route('guru.dashboard');
    }

    public function with(): array
    {
        $this->submission->load(['assignment', 'user', 'assignment.course']);

        return [];
    }
}
?>

<x-slot name="header">
    <div class="flex items-center space-x-3">
        <a href="{{ route('guru.dashboard') }}" class="inline-flex items-center text-slate-500 hover:text-slate-700 transition">
            <svg class="w-5 h-5 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Kembali
        </a>
        <span class="text-slate-300">|</span>
        <h2 class="font-semibold text-xl text-slate-800 leading-tight">
            Penilaian Tugas: {{ $submission->assignment->title }}
        </h2>
    </div>
</x-slot>

<div class="py-6 bg-slate-50 min-h-screen px-4 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-7xl">
        <div class="flex flex-col lg:flex-row gap-6">
            
            <!-- LEFT PANEL: Student Submission Content (70% width) -->
            <div class="w-full lg:w-2/3 space-y-6">
                <!-- Assignment Info -->
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-3">
                    <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-violet-50 text-violet-700">Tugas Praktik</span>
                    <h3 class="text-lg font-bold text-slate-900">{{ $submission->assignment->title }}</h3>
                    <p class="text-xs text-slate-500">Kursus: <span class="font-medium text-slate-700">{{ $submission->assignment->course->title }}</span></p>
                    <div class="prose max-w-none text-xs text-slate-600 bg-slate-50 p-4 rounded-xl border border-slate-200 mt-2">
                        <h4 class="font-semibold text-slate-800 mb-1">Petunjuk Tugas:</h4>
                        {!! nl2br(e($submission->assignment->description)) !!}
                    </div>
                </div>

                <!-- Student Answer Details -->
                <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm space-y-6">
                    <div class="border-b border-slate-100 pb-4 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Jawaban Siswa</h3>
                            <p class="text-xs text-slate-500">Dikirim oleh: <span class="font-semibold text-slate-800">{{ $submission->user->name }}</span> ({{ $submission->user->email }})</p>
                        </div>
                        <span class="text-xs text-slate-500">
                            Dikirim: {{ $submission->submitted_at ? $submission->submitted_at->format('d M Y - H:i') : '-' }}
                        </span>
                    </div>

                    <!-- Submission text content -->
                    <div class="prose max-w-none text-slate-700 leading-relaxed bg-slate-50 p-5 rounded-xl border border-slate-100">
                        {!! nl2br(e($submission->content)) !!}
                    </div>

                    <!-- File attachment -->
                    @if($submission->file_path)
                        <div class="p-4 rounded-xl bg-violet-50/50 border border-violet-100 flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <svg class="w-8 h-8 text-violet-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path></svg>
                                <div>
                                    <span class="text-xs font-semibold text-slate-800 block">Berkas Lampiran Jawaban</span>
                                    <span class="text-[10px] text-slate-500">Unduh dokumen tugas yang diunggah siswa.</span>
                                </div>
                            </div>
                            <a href="{{ asset('storage/' . $submission->file_path) }}" target="_blank" class="px-3.5 py-2 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-semibold rounded-lg shadow-sm transition">
                                Unduh Lampiran
                            </a>
                        </div>
                    @endif
                </div>
            </div>

            <!-- RIGHT PANEL: Grading Form (30% width) -->
            <div class="w-full lg:w-1/3">
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-6 sticky top-6">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Form Penilaian</h3>
                        <p class="text-xs text-slate-500">Berikan evaluasi nilai dan catatan perbaikan bagi siswa.</p>
                    </div>

                    <form wire:submit.prevent="saveGrade" class="space-y-4">
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="block text-xs font-semibold text-slate-700">Skor / Nilai Siswa:</label>
                                <span class="text-xs text-slate-500 font-semibold">Maksimal: {{ $submission->assignment->max_score }}</span>
                            </div>
                            <input wire:model="score" type="number" class="w-full text-sm rounded-xl border-slate-300 focus:ring-violet-500 focus:border-violet-500 shadow-sm" placeholder="Contoh: 90">
                            @error('score') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan Perbaikan / Masukan Guru:</label>
                            <textarea wire:model="feedback" rows="6" class="w-full text-sm rounded-xl border-slate-300 focus:ring-violet-500 focus:border-violet-500 shadow-sm" placeholder="Tulis masukan di sini untuk membantu siswa memahami bagian yang perlu diperbaiki..."></textarea>
                            @error('feedback') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="pt-4 border-t border-slate-100">
                            <button type="submit" class="w-full flex justify-center py-2.5 px-4 bg-violet-600 hover:bg-violet-700 text-white text-xs font-bold rounded-xl shadow-sm transition">
                                Simpan Penilaian
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>
