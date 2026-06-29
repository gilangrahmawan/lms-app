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
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Siswa Terdaftar</p>
                    <p class="mt-1 text-2xl font-bold text-slate-900">{{ $totalStudents }} Siswa</p>
                </div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm flex items-center space-x-4">
                <div class="p-3.5 bg-amber-50 text-amber-600 rounded-xl">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                </div>
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Tugas Perlu Dinilai</p>
                    <p class="mt-1 text-2xl font-bold text-slate-900">{{ $pendingGrading }} Tugas</p>
                </div>
            </div>
        </div>

        <!-- SECTION: DAFTAR KELAS (COURSES LIST) -->
        <div class="space-y-3">
            <h2 class="text-lg font-bold text-slate-900">Daftar Kelas (Buku Nilai)</h2>
            <p class="text-xs text-slate-500">Pilih salah satu kelas Anda di bawah ini untuk mengelola nilai murid.</p>
            
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($courses as $c)
                    <div wire:click="selectCourse({{ $c->id }})" class="cursor-pointer rounded-2xl border bg-white p-5 shadow-sm transition hover:shadow-md hover:border-violet-300 flex flex-col justify-between space-y-4 {{ $selectedCourseId === $c->id ? 'ring-2 ring-violet-500 border-violet-500 bg-violet-50/10' : 'border-slate-200' }}">
                        <div>
                            <span class="px-2.5 py-1 text-[10px] font-semibold rounded-full bg-violet-50 text-violet-700 uppercase tracking-wider">
                                {{ $c->category->name }}
                            </span>
                            <h3 class="mt-2 font-bold text-slate-900 text-sm leading-snug line-clamp-2">
                                {{ $c->title }}
                            </h3>
                        </div>
                        <div class="flex items-center justify-between text-xs text-slate-500 border-t border-slate-100 pt-3">
                            <span class="flex items-center">
                                <svg class="w-4 h-4 mr-1 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                                {{ $c->enrollments()->count() }} Siswa
                            </span>
                            <span class="font-semibold text-violet-600 flex items-center">
                                Pilih Kelas
                                <svg class="w-3.5 h-3.5 ml-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- SECTION: DETAIL KELAS & PENILAIAN -->
        @if($selectedCourseId)
            @php 
                $selectedCourse = $courses->firstWhere('id', $selectedCourseId);
            @endphp
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-6 animate-in fade-in duration-200">
                <div class="border-b border-slate-100 pb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Detail & Rekapitulasi Nilai: {{ $selectedCourse->title }}</h2>
                        <p class="text-xs text-slate-500 mt-1">Daftar tugas yang diterbitkan beserta lembar rekap nilai siswa kelas ini.</p>
                    </div>
                    <span class="px-3 py-1 text-xs font-bold rounded-xl bg-violet-100 text-violet-800">
                        {{ $assignments->count() }} Tugas Diterbitkan
                    </span>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
                    <!-- Kolom Kiri: Daftar Tugas Kelas -->
                    <div class="lg:col-span-1 bg-slate-50 rounded-xl p-4 border border-slate-200/50 space-y-3.5">
                        <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Tugas di Kelas Ini</h3>
                        @if($assignments->isEmpty())
                            <p class="text-xs text-slate-500 italic">Belum ada tugas latihan di kelas ini.</p>
                        @else
                            <ul class="space-y-2.5">
                                @foreach($assignments as $assignment)
                                    <li class="p-2.5 bg-white rounded-lg border border-slate-200 shadow-sm text-xs">
                                        <span class="font-bold text-slate-900 block truncate" title="{{ $assignment->title }}">{{ $assignment->title }}</span>
                                        <span class="text-[10px] text-slate-400 block mt-0.5">Maks Skor: {{ $assignment->max_score }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <!-- Kolom Kanan: Daftar Murid & Nilai -->
                    <div class="lg:col-span-3 space-y-3">
                        <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Daftar Murid & Status Penilaian</h3>
                        
                        @if($enrollments->isEmpty())
                            <div class="rounded-xl border border-dashed border-slate-200 p-8 text-center text-xs text-slate-500 italic">
                                Belum ada siswa yang mendaftar di kelas ini.
                            </div>
                        @else
                            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                                <table class="w-full text-left text-sm text-slate-500">
                                    <thead class="bg-slate-50 text-[11px] font-bold uppercase text-slate-700 border-b border-slate-200">
                                        <tr>
                                            <th class="px-5 py-3.5">Nama Siswa (Klik untuk Rapor)</th>
                                            <th class="px-5 py-3.5">Progress</th>
                                            <th class="px-5 py-3.5 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-150">
                                        @foreach($enrollments as $enrollment)
                                            @php 
                                                $student = $enrollment->user;
                                                $prog = $enrollment->getProgressPercent();
                                            @endphp
                                            <tr class="hover:bg-slate-50/50 transition">
                                                <td class="px-5 py-4">
                                                    <button wire:click="selectStudent({{ $student->id }})" class="text-left group focus:outline-none">
                                                        <span class="font-bold text-indigo-650 group-hover:text-indigo-800 group-hover:underline block leading-snug">
                                                            {{ $student->name }}
                                                        </span>
                                                        <span class="text-[10px] text-slate-500 block font-normal mt-0.5">{{ $student->email }}</span>
                                                    </button>
                                                </td>
                                                <td class="px-5 py-4">
                                                    <div class="flex items-center space-x-2">
                                                        <div class="w-20 bg-slate-100 h-1.5 rounded-full overflow-hidden">
                                                            <div class="h-full bg-green-500 rounded-full" style="width: {{ $prog }}%"></div>
                                                        </div>
                                                        <span class="text-xs font-bold text-slate-700">{{ $prog }}%</span>
                                                    </div>
                                                </td>
                                                <td class="px-5 py-4 text-right">
                                                    @if($assignments->isEmpty())
                                                        <span class="text-xs text-slate-400 italic">Tidak ada tugas</span>
                                                    @else
                                                        <button wire:click="openGradingModal({{ $assignments->first()->id }}, {{ $student->id }})" class="inline-flex items-center px-3 py-1.5 bg-violet-600 hover:bg-violet-700 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                                                            <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                                            Tambahkan Nilai
                                                        </button>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        <!-- ================================================================= -->
        <!-- MODALS -->
        <!-- ================================================================= -->

        <!-- MODAL 1: STUDENT REPORT CARD (RAPOR NILAI) -->
        @if($showStudentModal && $selectedStudent)
            <div class="fixed inset-0 bg-slate-900/50 flex items-center justify-center z-50 p-4">
                <div class="bg-white rounded-2xl shadow-xl w-full max-w-2xl border border-slate-200 overflow-hidden animate-in fade-in zoom-in duration-200">
                    <div class="px-6 py-4 border-b border-slate-100 bg-indigo-650 text-white flex items-center justify-between">
                        <div>
                            <h3 class="font-bold text-base">Rapor Nilai Siswa</h3>
                            <p class="text-xs text-indigo-100 mt-0.5">{{ $selectedStudent->name }} ({{ $selectedStudent->email }})</p>
                        </div>
                        <button wire:click="closeModals" class="text-white hover:text-indigo-100 focus:outline-none">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>

                    <div class="p-6 space-y-4 max-h-[70vh] overflow-y-auto">
                        <h4 class="font-semibold text-xs text-slate-500 uppercase tracking-wider">Histori Pengerjaan Tugas</h4>
                        
                        @if($assignments->isEmpty())
                            <p class="text-xs text-slate-500 italic text-center py-6">Belum ada tugas latihan di kelas ini.</p>
                        @else
                            <div class="space-y-3">
                                @foreach($assignments as $assignment)
                                    @php 
                                        $sub = $studentSubmissions[$assignment->id] ?? null;
                                    @endphp
                                    <div class="p-4 bg-slate-50 rounded-xl border border-slate-200 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                                        <div class="space-y-1.5 flex-1">
                                            <span class="font-bold text-slate-900 text-xs block leading-snug">{{ $assignment->title }}</span>
                                            
                                            <!-- Status and Score Info -->
                                            <div class="flex items-center space-x-2 flex-wrap">
                                                @if(!$sub)
                                                    <span class="px-2 py-0.5 rounded text-[9px] font-bold bg-slate-100 text-slate-500">Belum Kumpul</span>
                                                @elseif($sub->status === 'submitted')
                                                    <span class="px-2 py-0.5 rounded text-[9px] font-bold bg-amber-100 text-amber-800 animate-pulse">Menunggu Penilaian</span>
                                                @elseif($sub->status === 'graded')
                                                    <span class="px-2 py-0.5 rounded text-[9px] font-bold bg-green-100 text-green-800">Sudah Dinilai</span>
                                                    <span class="text-xs font-bold text-slate-700">Skor: {{ $sub->score }} / {{ $assignment->max_score }}</span>
                                                @endif
                                            </div>

                                            @if($sub && $sub->feedback)
                                                <div class="mt-2 p-2.5 bg-violet-50 rounded-lg border border-violet-100 text-[11px] text-slate-600">
                                                    <span class="font-bold text-slate-700 block mb-0.5">Catatan Guru:</span>
                                                    {{ $sub->feedback }}
                                                </div>
                                            @endif
                                        </div>

                                        <div class="flex-shrink-0">
                                            <button wire:click="openGradingModal({{ $assignment->id }}, {{ $selectedStudent->id }})" class="w-full md:w-auto inline-flex items-center justify-center px-2.5 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold rounded-lg border border-indigo-200 transition">
                                                {{ $sub ? 'Koreksi Nilai' : 'Beri Nilai' }}
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex justify-end">
                        <button type="button" wire:click="closeModals" class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-semibold rounded-xl shadow-sm transition">
                            Tutup Rapor
                        </button>
                    </div>
                </div>
            </div>
        @endif

        <!-- MODAL 2: GRADE INPUT (TAMBAHKAN/EDIT NILAI CEPAT) -->
        @if($showGradingModal)
            @php 
                $activeGradingAssignment = $assignments->firstWhere('id', $gradingAssignmentId);
                $activeGradingStudent = \App\Models\User::find($gradingStudentId);
                $submission = $activeGradingAssignment 
                    ? \App\Models\Submission::where('assignment_id', $activeGradingAssignment->id)
                        ->where('user_id', $gradingStudentId)
                        ->first()
                    : null;
            @endphp
            <div class="fixed inset-0 bg-slate-900/50 flex items-center justify-center z-50 p-4">
                <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg border border-slate-200 overflow-hidden animate-in fade-in zoom-in duration-200">
                    <div class="px-6 py-4 border-b border-slate-100 bg-violet-600 text-white flex items-center justify-between">
                        <div>
                            <h3 class="font-bold text-base">Input Nilai Tugas</h3>
                            <p class="text-xs text-violet-100 mt-0.5">Siswa: {{ $activeGradingStudent->name ?? '' }}</p>
                        </div>
                        <button wire:click="closeModals" class="text-white hover:text-violet-100 focus:outline-none">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>

                    <form wire:submit.prevent="saveGrade" class="p-6 space-y-4 max-h-[85vh] overflow-y-auto">
                        @if($submission)
                            <!-- Question Info -->
                            <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1 text-xs">
                                <span class="font-bold text-slate-800 block">Petunjuk Tugas (Soal):</span>
                                <div class="text-slate-600 max-h-24 overflow-y-auto leading-relaxed">
                                    {!! nl2br(e($activeGradingAssignment->description)) !!}
                                </div>
                            </div>

                            <!-- Student's Answer -->
                            <div class="p-3 bg-violet-50/50 border border-violet-100 rounded-xl space-y-1.5 text-xs">
                                <span class="font-bold text-violet-800 block">Jawaban Siswa:</span>
                                <div class="text-slate-700 leading-relaxed max-h-36 overflow-y-auto">
                                    {!! nl2br(e($submission->content)) !!}
                                </div>
                                @if($submission->file_path)
                                    <div class="pt-2 border-t border-violet-150 flex items-center justify-between">
                                        <span class="text-[10px] text-slate-500">Lampiran:</span>
                                        <a href="{{ asset('storage/' . $submission->file_path) }}" target="_blank" class="text-[10px] font-bold text-violet-700 hover:underline flex items-center">
                                            <svg class="w-3.5 h-3.5 mr-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                            Unduh Lampiran
                                        </a>
                                    </div>
                                @endif
                            </div>

                            <div class="text-right">
                                <a href="{{ route('guru.submissions.grade', $submission->id) }}" class="text-[11px] text-violet-700 hover:text-violet-900 font-semibold hover:underline">
                                    Lihat & Nilai di Halaman Penuh &rarr;
                                </a>
                            </div>
                        @else
                            <div class="p-3 bg-amber-50 border border-amber-200 rounded-xl text-xs text-amber-800">
                                Siswa belum mengumpulkan jawaban untuk tugas ini.
                            </div>
                        @endif

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Tugas Latihan:</label>
                            <select wire:model.live="gradingAssignmentId" class="w-full text-sm rounded-xl border-slate-300 focus:ring-violet-500 focus:border-violet-500 shadow-sm">
                                @foreach($assignments as $assignment)
                                    <option value="{{ $assignment->id }}">{{ $assignment->title }} (Maks: {{ $assignment->max_score }})</option>
                                @endforeach
                            </select>
                            @error('gradingAssignmentId') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Skor Nilai (Maks: {{ $activeGradingAssignment->max_score ?? 100 }}):</label>
                            <input wire:model="gradingScore" type="number" class="w-full text-sm rounded-xl border-slate-300 focus:ring-violet-500 focus:border-violet-500 shadow-sm" placeholder="Masukkan angka skor nilai...">
                            @error('gradingScore') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan / Umpan Balik Guru:</label>
                            <textarea wire:model="gradingFeedback" rows="4" class="w-full text-sm rounded-xl border-slate-300 focus:ring-violet-500 focus:border-violet-500 shadow-sm" placeholder="Tuliskan saran, pujian, atau evaluasi koreksi Anda..."></textarea>
                            @error('gradingFeedback') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="flex items-center justify-end space-x-3 pt-4 border-t border-slate-100">
                            <button type="button" wire:click="closeModals" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg shadow-sm transition">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-2 bg-violet-600 hover:bg-violet-700 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                                Simpan Nilai
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

    </div>
</div>
