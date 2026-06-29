<?php

use App\Models\Enrollment;
use App\Models\Payment;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;

new #[Layout('layouts.app')] class extends Component
{
    use WithPagination, WithFileUploads;

    public $search = '';

    // File Upload properties
    public $proofFile;
    public $uploadingPaymentId;
    public bool $showUploadModal = false;

    // Report & Certificate properties
    public bool $showReportModal = false;
    public bool $showCertificateModal = false;
    public ?int $activeEnrollmentId = null;

    public function openReportModal($enrollmentId)
    {
        $this->activeEnrollmentId = $enrollmentId;
        $this->showReportModal = true;
    }

    public function openCertificateModal($enrollmentId)
    {
        $this->activeEnrollmentId = $enrollmentId;
        $this->showCertificateModal = true;
    }

    public function closeReportModal()
    {
        $this->showReportModal = false;
        $this->activeEnrollmentId = null;
    }

    public function closeCertificateModal()
    {
        $this->showCertificateModal = false;
        $this->activeEnrollmentId = null;
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function openUploadModal($paymentId)
    {
        $this->resetValidation();
        $this->proofFile = null;
        $this->uploadingPaymentId = $paymentId;
        $this->showUploadModal = true;
    }

    public function closeUploadModal()
    {
        $this->showUploadModal = false;
        $this->proofFile = null;
        $this->uploadingPaymentId = null;
    }

    public function submitProof()
    {
        $this->validate([
            'proofFile' => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ], [
            'proofFile.required' => 'Bukti pembayaran wajib diunggah.',
            'proofFile.file' => 'Bukti pembayaran harus berupa file.',
            'proofFile.mimes' => 'Bukti pembayaran harus berupa gambar (JPG, JPEG, PNG) atau PDF.',
            'proofFile.max' => 'Ukuran bukti pembayaran maksimal adalah 2MB.',
        ]);

        $payment = Payment::findOrFail($this->uploadingPaymentId);

        // Store file in storage/app/public/proofs
        $path = $this->proofFile->store('proofs', 'public');

        $payment->update([
            'proof_path' => $path,
        ]);

        session()->flash('success', 'Bukti pembayaran berhasil diunggah! Silakan tunggu konfirmasi Admin.');
        $this->closeUploadModal();
    }

    public function with(): array
    {
        $user = Auth::user();

        $enrollments = Enrollment::with(['course', 'payment'])
            ->where('user_id', $user?->id)
            ->when($this->search, function ($query) {
                $query->whereHas('course', function ($courseQuery) {
                    $courseQuery->where('title', 'like', '%' . $this->search . '%');
                });
            })
            ->latest('enrolled_at')
            ->paginate(9);

        return [
            'enrollments' => $enrollments,
        ];
    }
}
?>

<x-slot name="header">
    <h2 class="font-semibold text-xl text-slate-800 leading-tight">
        Kursus Saya
    </h2>
</x-slot>

<div class="py-6 bg-slate-50 min-h-screen px-4 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-7xl space-y-6">
        @if(session()->has('success'))
            <div class="flex items-center gap-3 p-4 rounded-xl bg-green-50 border border-green-200 text-green-800 text-sm font-medium shadow-sm">
                <svg class="w-5 h-5 flex-shrink-0 text-green-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if(session()->has('error'))
            <div class="flex items-center gap-3 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium shadow-sm">
                <svg class="w-5 h-5 flex-shrink-0 text-red-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div>
                    <h2 class="text-2xl font-semibold text-slate-900">Kursus Saya</h2>
                    <p class="mt-1 text-sm text-slate-500">Daftar kursus yang sedang Anda ikuti saat ini.</p>
                </div>
                <div class="w-full md:w-80">
                    <input wire:model.live="search" type="text" placeholder="Cari nama kursus..." class="w-full rounded-xl border border-slate-300 px-4 py-2 text-sm outline-none ring-0 focus:border-indigo-500">
                </div>
            </div>
        </div>

        <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
            @forelse($enrollments as $enrollment)
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:shadow-md">
                    <div class="flex h-32 items-center justify-center bg-gradient-to-br from-indigo-100 to-violet-100">
                        <svg class="h-12 w-12 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                    </div>
                    <div class="p-5">
                        <h3 class="text-lg font-semibold text-slate-900">{{ $enrollment->course?->title ?? 'Kursus' }}</h3>
                        <p class="mt-2 text-sm text-slate-500">{{ $enrollment->course?->description ? Str::limit($enrollment->course->description, 90) : 'Belum ada deskripsi.' }}</p>
                        @php
                            $progress = $enrollment->getProgressPercent();
                        @endphp
                        <div class="mt-4">
                            <div class="flex items-center justify-between text-xs text-slate-500 mb-1">
                                <span>Progres Belajar</span>
                                <span class="font-semibold text-indigo-600">{{ $progress }}%</span>
                            </div>
                            <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full bg-indigo-600 rounded-full transition-all duration-500" style="width: {{ $progress }}%"></div>
                            </div>
                        </div>

                        <div class="mt-5 flex items-center justify-between border-t border-slate-100 pt-4" x-data="{ openInvoice: false }">
                            <div class="flex flex-col space-y-1">
                                <span class="text-[10px] text-slate-500">Terdaftar: {{ $enrollment->enrolled_at ? $enrollment->enrolled_at->format('d M Y') : '-' }}</span>
                                <button @click="openInvoice = true" class="text-[10px] text-left text-indigo-600 hover:text-indigo-800 font-semibold transition">
                                    Lihat Invoice
                                </button>
                            </div>
                            @if($enrollment->payment_status === 'pending')
                                @if($enrollment->payment && $enrollment->payment->proof_path)
                                    <span class="inline-flex items-center rounded-full bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-700 border border-amber-200 animate-pulse" title="Menunggu verifikasi admin">
                                        Menunggu Verifikasi
                                    </span>
                                @else
                                    <button
                                        wire:click="openUploadModal({{ $enrollment->payment->id }})"
                                        class="inline-flex items-center rounded-full bg-indigo-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-indigo-700 shadow-sm"
                                    >
                                        Kirim Bukti Pembayaran
                                    </button>
                                @endif
                            @else
                                <div class="flex items-center gap-2">
                                    @if($progress >= 100)
                                        <button
                                            wire:click="openReportModal({{ $enrollment->id }})"
                                            class="inline-flex items-center rounded-full bg-violet-50 hover:bg-violet-100 border border-violet-200 px-3 py-1.5 text-xs font-semibold text-violet-750 transition shadow-sm"
                                        >
                                            Rapor
                                        </button>
                                        <button
                                            wire:click="openCertificateModal({{ $enrollment->id }})"
                                            class="inline-flex items-center rounded-full bg-amber-50 hover:bg-amber-100 border border-amber-200 px-3 py-1.5 text-xs font-semibold text-amber-755 transition shadow-sm"
                                        >
                                            Sertifikat
                                        </button>
                                    @endif
                                    <a href="{{ route('student.courses.learn', $enrollment->course) }}" class="inline-flex items-center rounded-full bg-indigo-600 px-4 py-2 text-xs font-medium text-white transition hover:bg-indigo-700">
                                        {{ $progress >= 100 ? 'Review' : 'Lanjutkan Belajar' }}
                                    </a>
                                </div>
                            @endif

                            <!-- Invoice Modal Overlay -->
                            <template x-teleport="body">
                                <div x-show="openInvoice" class="fixed inset-0 bg-slate-900/50 flex items-center justify-center z-[100] p-4" x-transition x-cloak>
                                    <div @click.away="openInvoice = false" class="bg-white rounded-2xl shadow-xl w-full max-w-sm border border-slate-200 overflow-hidden animate-in fade-in zoom-in duration-200">
                                        <div class="px-6 py-4 bg-indigo-600 text-white flex items-center justify-between">
                                            <h3 class="font-bold text-sm">Bukti Pembayaran / Invoice</h3>
                                            <button @click="openInvoice = false" class="text-white hover:text-indigo-100">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                            </button>
                                        </div>
                                        <div class="p-6 space-y-4 text-xs text-slate-700">
                                            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                                                <span class="font-semibold text-slate-500">ID Transaksi:</span>
                                                <span class="font-bold text-slate-900">{{ $enrollment->payment->transaction_id ?? 'N/A' }}</span>
                                            </div>
                                            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                                                <span class="font-semibold text-slate-500">Kursus:</span>
                                                <span class="font-bold text-slate-900 text-right">{{ $enrollment->course->title }}</span>
                                            </div>
                                            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                                                <span class="font-semibold text-slate-500">Metode:</span>
                                                <span class="font-medium text-slate-900">{{ $enrollment->payment->payment_method ?? 'Manual Transfer' }}</span>
                                            </div>
                                            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                                                <span class="font-semibold text-slate-500">Tanggal Bayar:</span>
                                                <span class="font-medium text-slate-900">{{ $enrollment->payment->paid_at ? $enrollment->payment->paid_at->format('d M Y - H:i') : '-' }}</span>
                                            </div>
                                            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                                                <span class="font-semibold text-slate-500">Nominal:</span>
                                                <span class="font-bold text-indigo-700 text-sm">Rp {{ number_format($enrollment->payment->amount ?? $enrollment->price, 0, ',', '.') }}</span>
                                            </div>
                                            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                                                <span class="font-semibold text-slate-500">Bukti Transfer:</span>
                                                @if($enrollment->payment && $enrollment->payment->proof_path)
                                                    <a href="{{ asset('storage/' . $enrollment->payment->proof_path) }}" target="_blank" class="text-indigo-600 hover:text-indigo-800 font-bold underline">
                                                        Lihat Bukti
                                                    </a>
                                                @else
                                                    <span class="text-red-500 font-medium">Belum Diunggah</span>
                                                @endif
                                            </div>
                                            <div class="flex items-center justify-between pt-1">
                                                <span class="font-semibold text-slate-500">Status Pembayaran:</span>
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ ($enrollment->payment->status ?? 'completed') === 'completed' ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800' }}">
                                                    {{ $enrollment->payment->status ?? 'completed' }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                    Tidak ada kursus yang cocok dengan pencarian Anda.
                </div>
            @endforelse
        </div>

        <div class="mt-6">
            {{ $enrollments->links() }}
        </div>
    </div>

    {{-- Modal Upload Bukti Pembayaran --}}
    @if ($showUploadModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-slate-900 bg-opacity-50 transition-opacity" wire:click="closeUploadModal"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full border border-slate-100">
                    <form wire:submit.prevent="submitProof">
                        <div class="px-6 py-4 bg-indigo-600 text-white flex items-center justify-between">
                            <h3 class="font-bold text-sm" id="modal-title">Kirim Bukti Pembayaran</h3>
                            <button type="button" wire:click="closeUploadModal" class="text-white hover:text-indigo-100">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            </button>
                        </div>
                        
                        <div class="p-6 space-y-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-2">Pilih File Bukti Transfer <span class="text-red-500">*</span></label>
                                <input type="file" wire:model="proofFile" class="block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 border border-slate-300 rounded-xl p-2 focus:outline-none w-full" required>
                                <p class="mt-2 text-[10px] text-slate-400">Format yang diterima: JPG, JPEG, PNG, atau PDF. Ukuran maks: 2MB.</p>
                                @error('proofFile') <span class="text-red-500 text-[10px] block mt-1">{{ $message }}</span> @enderror
                            </div>

                            {{-- File Preview (if image) --}}
                            @if ($proofFile && in_array($proofFile->getClientOriginalExtension(), ['jpg', 'jpeg', 'png']))
                                <div class="mt-2">
                                    <span class="block text-[10px] text-slate-500 mb-1">Pratinjau File:</span>
                                    <div class="border border-slate-200 rounded-xl overflow-hidden max-h-40 flex items-center justify-center bg-slate-50">
                                        <img src="{{ $proofFile->temporaryUrl() }}" class="object-contain max-h-40 w-auto">
                                    </div>
                                </div>
                            @endif

                            {{-- Upload Progress --}}
                            <div wire:loading wire:target="proofFile" class="text-[11px] text-indigo-600 font-semibold mt-1">
                                Mengunggah berkas...
                            </div>
                        </div>

                        <div class="bg-slate-50 px-6 py-4 flex items-center justify-between border-t border-slate-100">
                            <button type="button" wire:click="closeUploadModal" class="px-4 py-2 border border-slate-300 bg-white text-xs font-semibold rounded-xl text-slate-700 hover:bg-slate-50 transition">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-2 bg-indigo-600 text-xs font-bold text-white rounded-xl hover:bg-indigo-700 transition shadow-sm" wire:loading.attr="disabled">
                                Kirim Bukti
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- REPORT CARD MODAL -->
    @if($showReportModal && $activeEnrollmentId)
        @php
            $activeEnrollment = \App\Models\Enrollment::with(['course.modules.assignments', 'course.instructor', 'user'])->find($activeEnrollmentId);
            $assignments = $activeEnrollment ? $activeEnrollment->course->modules->flatMap->assignments : collect();
            $submissions = $activeEnrollment 
                ? \App\Models\Submission::where('user_id', $activeEnrollment->user_id)
                    ->whereIn('assignment_id', $assignments->pluck('id'))
                    ->get()
                    ->keyBy('assignment_id')
                : collect();

            $totalScore = 0;
            $gradedCount = 0;
            foreach($assignments as $assignment) {
                $sub = $submissions[$assignment->id] ?? null;
                if($sub && $sub->status === 'graded') {
                    $totalScore += $sub->score;
                    $gradedCount++;
                }
            }
            $avgScore = $gradedCount > 0 ? round($totalScore / $gradedCount) : 0;
            
            // Predicate
            $predicate = 'Kurang (D)';
            if ($avgScore >= 85) {
                $predicate = 'Sangat Baik (A)';
            } elseif ($avgScore >= 70) {
                $predicate = 'Baik (B)';
            } elseif ($avgScore >= 60) {
                $predicate = 'Cukup (C)';
            }
        @endphp
        <div class="fixed inset-0 bg-slate-900/50 flex items-center justify-center z-[110] p-4">
            <div class="bg-white rounded-2xl shadow-xl w-full max-w-2xl border border-slate-200 overflow-hidden animate-in fade-in zoom-in duration-200">
                <div class="px-6 py-4 bg-violet-600 text-white flex items-center justify-between print:hidden">
                    <h3 class="font-bold text-sm">Rapor Hasil Belajar</h3>
                    <button wire:click="closeReportModal" class="text-white hover:text-indigo-100">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                
                <!-- Paper Content -->
                <div class="p-8 space-y-6 max-h-[75vh] overflow-y-auto print:max-h-none print:overflow-visible" id="print-area-report">
                    <!-- Header Rapor -->
                    <div class="text-center space-y-1.5 border-b-2 border-slate-900 pb-4">
                        <h2 class="text-xl font-black uppercase tracking-wider text-slate-900">Rapor Hasil Belajar Kursus</h2>
                        <h3 class="text-md font-bold text-indigo-600">{{ $activeEnrollment->course->title }}</h3>
                        <p class="text-xs text-slate-500">Pendidikan Berkelanjutan & Program Keahlian LMS</p>
                    </div>

                    <!-- Data Siswa & Kursus -->
                    <div class="grid grid-cols-2 gap-4 text-xs text-slate-700 bg-slate-50 p-4 rounded-xl border border-slate-200">
                        <div class="space-y-1.5">
                            <p><span class="font-bold text-slate-500">Nama Siswa:</span> <span class="font-semibold text-slate-900">{{ $activeEnrollment->user->name }}</span></p>
                            <p><span class="font-bold text-slate-500">NIS/Nomor Induk:</span> <span class="font-semibold text-slate-900">{{ $activeEnrollment->user->student_id_number ?? '-' }}</span></p>
                            <p><span class="font-bold text-slate-500">Asal Sekolah:</span> <span class="font-semibold text-slate-900">{{ $activeEnrollment->user->school_name ?? '-' }}</span></p>
                        </div>
                        <div class="space-y-1.5">
                            <p><span class="font-bold text-slate-500">Guru Pengampu:</span> <span class="font-semibold text-slate-900">{{ $activeEnrollment->course->instructor->name ?? '-' }}</span></p>
                            <p><span class="font-bold text-slate-500">Tanggal Mulai:</span> <span class="font-semibold text-slate-900">{{ $activeEnrollment->enrolled_at->format('d F Y') }}</span></p>
                            <p><span class="font-bold text-slate-500">Status Kelulusan:</span> <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-green-100 text-green-800 border border-green-200">LULUS</span></p>
                        </div>
                    </div>

                    <!-- Tabel Nilai -->
                    <div class="space-y-3">
                        <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Daftar Evaluasi Tugas & Latihan</h4>
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                            <table class="w-full text-left text-xs text-slate-700">
                                <thead class="bg-slate-50 font-bold uppercase text-[10px] text-slate-650 border-b border-slate-200">
                                    <tr>
                                        <th class="px-4 py-3">Nama Tugas / Latihan</th>
                                        <th class="px-4 py-3 text-center">Skor Maks</th>
                                        <th class="px-4 py-3 text-center">Nilai Diperoleh</th>
                                        <th class="px-4 py-3">Umpan Balik Guru</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-150">
                                    @foreach($assignments as $assignment)
                                        @php
                                            $sub = $submissions[$assignment->id] ?? null;
                                        @endphp
                                        <tr>
                                            <td class="px-4 py-3 font-semibold text-slate-900">{{ $assignment->title }}</td>
                                            <td class="px-4 py-3 text-center font-semibold text-slate-500">{{ $assignment->max_score }}</td>
                                            <td class="px-4 py-3 text-center font-bold text-slate-900">
                                                {{ $sub && $sub->status === 'graded' ? $sub->score : 'N/A' }}
                                            </td>
                                            <td class="px-4 py-3 text-slate-500 italic max-w-[200px] truncate" title="{{ $sub?->feedback ?? '-' }}">
                                                {{ $sub?->feedback ?? '-' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Ringkasan Hasil Akhir -->
                    <div class="p-4 bg-indigo-50 border border-indigo-100 rounded-xl flex items-center justify-between text-xs text-indigo-900">
                        <div>
                            <span class="font-bold block text-slate-600">Rata-Rata Nilai Akhir:</span>
                            <span class="text-2xl font-black text-indigo-750">{{ $avgScore }}</span>
                        </div>
                        <div class="text-right">
                            <span class="font-bold block text-slate-600">Predikat Kelulusan:</span>
                            <span class="text-sm font-black text-indigo-750 uppercase">{{ $predicate }}</span>
                        </div>
                    </div>

                    <!-- Tanda Tangan Virtual -->
                    <div class="pt-8 flex justify-between text-xs text-slate-700">
                        <div>
                            <p class="text-slate-400">Mengetahui Orang Tua/Wali,</p>
                            <div class="h-16"></div>
                            <p class="font-bold border-t border-slate-300 pt-1 w-40 text-center">{{ $activeEnrollment->user->parent_name ?? '(..........................)' }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-slate-400">Guru Pengampu Kelas,</p>
                            <div class="h-16 flex items-center justify-end">
                                <span class="text-[10px] font-serif italic text-slate-400 opacity-60 mr-4">[Tanda Tangan Digital]</span>
                            </div>
                            <p class="font-bold border-t border-slate-300 pt-1 w-48 text-center ml-auto">{{ $activeEnrollment->course->instructor->name }}</p>
                        </div>
                    </div>
                </div>

                <!-- Modal Actions -->
                <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex justify-end gap-3 print:hidden">
                    <button type="button" wire:click="closeReportModal" class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-semibold rounded-xl transition">
                        Tutup
                    </button>
                    <button type="button" onclick="window.print()" class="px-4 py-2 bg-violet-600 hover:bg-violet-700 text-white text-xs font-semibold rounded-xl transition flex items-center">
                        <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                        Cetak Rapor
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- E-CERTIFICATE MODAL -->
    @if($showCertificateModal && $activeEnrollmentId)
        @php
            $activeEnrollment = \App\Models\Enrollment::with(['course.instructor', 'user'])->find($activeEnrollmentId);
            $certCode = 'LMS-' . str_pad($activeEnrollment->id, 5, '0', STR_PAD_LEFT) . '-' . strtoupper(substr(md5($activeEnrollment->enrolled_at), 0, 6));
            $issueDate = $activeEnrollment->updated_at ? $activeEnrollment->updated_at->format('d F Y') : now()->format('d F Y');
        @endphp
        <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Playfair+Display:ital,wght@0,600;1,400&display=swap" rel="stylesheet">
        <style>
            .font-calligraphy {
                font-family: 'Great Vibes', cursive;
            }
            .font-serif-elegant {
                font-family: 'Playfair Display', Georgia, serif;
            }
            @media print {
                body * {
                    visibility: hidden;
                }
                #print-area-certificate, #print-area-certificate * {
                    visibility: visible;
                }
                #print-area-certificate {
                    position: absolute;
                    left: 0;
                    top: 0;
                    width: 100%;
                    height: 100%;
                    border: none !important;
                    box-shadow: none !important;
                    margin: 0 !important;
                    padding: 0 !important;
                }
            }
        </style>
        <div class="fixed inset-0 bg-slate-900/50 flex items-center justify-center z-[110] p-4">
            <div class="bg-white rounded-2xl shadow-xl w-full max-w-3xl border border-slate-200 overflow-hidden animate-in fade-in zoom-in duration-200">
                <div class="px-6 py-4 bg-violet-600 text-white flex items-center justify-between print:hidden">
                    <h3 class="font-bold text-sm">Sertifikat Kelulusan</h3>
                    <button wire:click="closeCertificateModal" class="text-white hover:text-indigo-100">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                
                <!-- Certificate Content (Landscape Style Ratio) -->
                <div class="p-8 max-h-[75vh] overflow-y-auto print:max-h-none print:overflow-visible print:p-0" id="print-area-certificate">
                    <div class="relative bg-amber-50/10 border-[16px] border-amber-900/10 rounded-xl p-8 sm:p-12 shadow-inner text-center space-y-6 border-double" style="background-image: radial-gradient(circle, #fcfaf2 0%, #f6f1df 100%);">
                        <!-- Elegant Border Corner Accents -->
                        <div class="absolute top-4 left-4 w-8 h-8 border-t-2 border-l-2 border-amber-800"></div>
                        <div class="absolute top-4 right-4 w-8 h-8 border-t-2 border-r-2 border-amber-800"></div>
                        <div class="absolute bottom-4 left-4 w-8 h-8 border-b-2 border-l-2 border-amber-800"></div>
                        <div class="absolute bottom-4 right-4 w-8 h-8 border-b-2 border-r-2 border-amber-800"></div>

                        <!-- Header -->
                        <div class="space-y-1.5">
                            <span class="text-xs font-bold uppercase tracking-[0.3em] text-amber-800">Sertifikat Kelulusan</span>
                            <h1 class="text-4xl font-serif-elegant font-bold text-slate-800 tracking-wide">CERTIFICATE OF COMPLETION</h1>
                            <p class="text-[10px] text-slate-400 italic">Diberikan secara elektronik atas pencapaian akademis luar biasa</p>
                        </div>

                        <!-- Certificate Body -->
                        <div class="space-y-4 pt-4">
                            <p class="text-xs text-slate-600">Sertifikat ini secara sah diberikan kepada:</p>
                            <h2 class="text-4xl font-calligraphy font-bold text-amber-900 my-2 tracking-wide">{{ $activeEnrollment->user->name }}</h2>
                            <div class="w-48 h-0.5 bg-gradient-to-r from-transparent via-amber-700 to-transparent mx-auto my-3"></div>
                            <p class="text-xs text-slate-650 max-w-xl mx-auto leading-relaxed">
                                Atas partisipasi aktif dan keberhasilannya menyelesaikan seluruh kurikulum pembelajaran pada kelas pelatihan online:<br>
                                <span class="font-bold text-slate-900 text-sm italic font-serif-elegant block mt-2">"{{ $activeEnrollment->course->title }}"</span>
                            </p>
                            <p class="text-[11px] text-slate-500">
                                Kursus diselenggarakan secara online dengan tingkat penyelesaian progres belajar mencapai <span class="font-bold text-green-600">100%</span>.
                            </p>
                        </div>

                        <!-- Signatures and Verification Details -->
                        <div class="grid grid-cols-3 gap-4 pt-8 text-center text-xs text-slate-700">
                            <div class="flex flex-col justify-end items-center">
                                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">No. Sertifikat:</span>
                                <span class="font-mono text-[9px] text-slate-800 font-bold block mt-1">{{ $certCode }}</span>
                            </div>
                            <div class="flex flex-col justify-end items-center">
                                <div class="w-20 h-10 flex items-center justify-center relative">
                                    <!-- Gold Seal Badge Design -->
                                    <div class="absolute w-10 h-10 rounded-full bg-amber-500/20 border-2 border-dashed border-amber-600 flex items-center justify-center">
                                        <div class="w-8 h-8 rounded-full bg-amber-500 border border-amber-600 shadow-sm"></div>
                                    </div>
                                </div>
                                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mt-1">LMS App Seal</span>
                            </div>
                            <div class="flex flex-col justify-end items-center">
                                <span class="text-[10px] text-slate-400 block mb-1">Diterbitkan Pada: {{ $issueDate }}</span>
                                <div class="h-8 flex items-center justify-center">
                                    <span class="text-[10px] font-serif italic text-slate-400 opacity-60">[Tertanda Digital]</span>
                                </div>
                                <span class="font-bold border-t border-slate-300 pt-1 w-36 block text-slate-800 text-[11px]">{{ $activeEnrollment->course->instructor->name }}</span>
                                <span class="text-[9px] text-slate-400 uppercase tracking-wider block mt-0.5">Guru Pengampu</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal Actions -->
                <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex justify-end gap-3 print:hidden">
                    <button type="button" wire:click="closeCertificateModal" class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-semibold rounded-xl transition">
                        Tutup
                    </button>
                    <button type="button" onclick="window.print()" class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded-xl transition flex items-center">
                        <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                        Cetak Sertifikat
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
