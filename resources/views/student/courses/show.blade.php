<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $course->title }}
        </h2>
    </x-slot>

    <div class="py-12 bg-gray-50 min-h-screen">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-6 rounded-lg bg-green-50 p-4 text-sm text-green-700 flex items-center shadow-sm border border-green-100">
                    <svg class="w-5 h-5 mr-2 text-green-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="mb-6 rounded-lg bg-red-50 p-4 text-sm text-red-700 flex items-center shadow-sm border border-red-100">
                    <svg class="w-5 h-5 mr-2 text-red-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" /></svg>
                    {{ session('error') }}
                </div>
            @endif

            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <div class="flex flex-col md:flex-row gap-8">
                    <div class="w-full md:w-2/3">
                        <div class="h-64 w-full bg-indigo-50 rounded-lg flex items-center justify-center mb-6">
                            <svg class="w-20 h-20 text-indigo-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                        </div>
                        
                        <h3 class="text-2xl font-bold text-gray-900 mb-4">Tentang Kursus Ini</h3>
                        <div class="prose max-w-none text-gray-600 mb-8">
                            {{ $course->description }}
                        </div>
                        
                        <h3 class="text-xl font-bold text-gray-900 mb-4">Kurikulum</h3>
                        <div class="space-y-4">
                            @forelse($course->modules as $index => $module)
                                <div class="border border-gray-200 rounded-lg overflow-hidden">
                                    <div class="bg-gray-50 px-4 py-3 border-b border-gray-200 flex justify-between items-center">
                                        <h4 class="font-medium text-gray-800">Modul {{ $index + 1 }}: {{ $module->title }}</h4>
                                    </div>
                                    <div class="p-4 bg-white">
                                        <p class="text-sm text-gray-600 mb-3">{{ $module->description }}</p>
                                        <ul class="space-y-2">
                                            @forelse($module->materials as $material)
                                                <li class="flex items-center text-sm text-gray-600">
                                                    <svg class="w-4 h-4 mr-2 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                                    {{ $material->title }}
                                                </li>
                                            @empty
                                                <li class="text-sm text-gray-500 italic">Belum ada materi.</li>
                                            @endforelse
                                        </ul>
                                    </div>
                                </div>
                            @empty
                                <div class="p-4 bg-gray-50 rounded-lg text-center text-gray-500 text-sm">
                                    Kurikulum belum tersedia.
                                </div>
                            @endforelse
                        </div>

                        <!-- Ulasan Siswa Section -->
                        <h3 class="text-xl font-bold text-gray-900 mt-8 mb-4">Ulasan Siswa ({{ $course->reviews_count }})</h3>
                        <div class="space-y-4">
                            @forelse($course->reviews as $review)
                                <div class="bg-white p-4 rounded-lg border border-gray-150 shadow-sm flex items-start space-x-3">
                                    <div class="h-8 w-8 rounded-full bg-indigo-50 border border-indigo-100 flex items-center justify-center text-indigo-700 text-xs font-bold shadow-sm">
                                        {{ substr($review->user->name ?? 'M', 0, 1) }}
                                    </div>
                                    <div class="flex-1">
                                        <div class="flex items-center justify-between">
                                            <span class="text-xs font-bold text-gray-800">{{ $review->user->name ?? 'Murid' }}</span>
                                            <span class="text-[10px] text-gray-400">{{ $review->created_at->format('d M Y') }}</span>
                                        </div>
                                        <div class="flex items-center text-amber-500 my-1">
                                            @for($i = 1; $i <= 5; $i++)
                                                @if($i <= $review->rating)
                                                    <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                                @else
                                                    <svg class="w-3.5 h-3.5 text-gray-200 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                                @endif
                                            @endfor
                                        </div>
                                        <p class="text-xs text-gray-600 mt-1 leading-relaxed">{{ $review->comment ?? 'Tidak ada komentar.' }}</p>
                                    </div>
                                </div>
                            @empty
                                <p class="text-xs text-gray-400 italic">Belum ada ulasan untuk kursus ini.</p>
                            @endforelse
                        </div>
                    </div>
                    
                    <div class="w-full md:w-1/3">
                        <div class="bg-white p-6 rounded-xl shadow-md border border-gray-100 sticky top-6">
                            <div class="text-3xl font-bold text-indigo-700 mb-6">
                                Rp {{ number_format($course->price, 0, ',', '.') }}
                            </div>
                            
                            @if($isEnrolled)
                                <a href="{{ route('student.courses.learn', $course) }}" class="w-full flex justify-center py-3 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 mb-4 transition-colors">
                                    Lanjutkan Belajar
                                </a>
                                <p class="text-xs text-center text-gray-500 mb-4">Anda sudah terdaftar di kursus ini.</p>
                            @else
                                <form action="{{ route('student.courses.enroll', $course) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full flex justify-center py-3 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 mb-4 transition-colors">
                                        Daftar Sekarang
                                    </button>
                                </form>
                            @endif
                            
                            <hr class="my-4 border-gray-200">
                            
                            <div class="space-y-3">
                                <div class="flex items-center text-sm text-gray-600">
                                    <svg class="w-5 h-5 mr-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                                    Instruktur: <span class="font-medium text-gray-900 ml-1">{{ $course->instructor->name ?? 'Guru Tidak Ditemukan' }}</span>
                                </div>
                                <div class="flex items-center text-sm text-gray-600">
                                    <svg class="w-5 h-5 mr-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path></svg>
                                    Kategori: <span class="font-medium text-gray-900 ml-1">{{ $course->category->name ?? '-' }}</span>
                                </div>
                                <div class="flex items-center text-sm text-gray-600">
                                    <svg class="w-5 h-5 mr-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                                    Modul: <span class="font-medium text-gray-900 ml-1">{{ $course->modules->count() }} Modul</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
