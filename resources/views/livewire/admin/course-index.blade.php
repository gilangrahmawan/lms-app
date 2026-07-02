<?php

use App\Models\Category;
use App\Models\Course;
use App\Models\User;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('layouts.admin')] class extends Component
{
    use WithPagination;

    public $search = '';
    public $showCreateModal = false;
    public $editCourseId = null;

    // Course Form Fields
    public $title = '';
    public $description = '';
    public $price = 0;
    public $categoryId = '';
    public $instructorId = '';
    public $isPublished = false;

    protected $rules = [
        'title' => 'required|string|max:255',
        'description' => 'nullable|string',
        'price' => 'required|numeric|min:0',
        'categoryId' => 'required|exists:categories,id',
        'instructorId' => 'required|exists:users,id',
        'isPublished' => 'boolean',
    ];

    protected $messages = [
        'title.required' => 'Judul kursus wajib diisi.',
        'categoryId.required' => 'Kategori wajib dipilih.',
        'instructorId.required' => 'Guru pengampu wajib dipilih.',
        'price.required' => 'Harga wajib diisi.',
        'price.min' => 'Harga minimal adalah 0.',
    ];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function openCreateModal($id = null)
    {
        $this->resetForm();
        if ($id) {
            $this->editCourseId = $id;
            $course = Course::findOrFail($id);
            $this->title = $course->title;
            $this->description = $course->description;
            $this->price = $course->price;
            $this->categoryId = $course->category_id;
            $this->instructorId = $course->user_id;
            $this->isPublished = $course->is_published;
        }
        $this->showCreateModal = true;
    }

    public function closeCreateModal()
    {
        $this->showCreateModal = false;
        $this->resetForm();
    }

    private function resetForm()
    {
        $this->editCourseId = null;
        $this->title = '';
        $this->description = '';
        $this->price = 0;
        $this->categoryId = '';
        $this->instructorId = '';
        $this->isPublished = false;
        $this->resetErrorBag();
    }

    public function saveCourse()
    {
        $this->validate();

        if ($this->editCourseId) {
            // Edit Course
            $course = Course::findOrFail($this->editCourseId);
            
            $slug = $course->slug;
            if ($course->title !== $this->title) {
                $slug = Str::slug($this->title);
                $originalSlug = $slug;
                $count = 1;
                while (Course::where('slug', $slug)->where('id', '!=', $course->id)->exists()) {
                    $slug = $originalSlug . '-' . $count;
                    $count++;
                }
            }

            $course->update([
                'user_id' => $this->instructorId, // Assigned guru
                'category_id' => $this->categoryId,
                'title' => $this->title,
                'slug' => $slug,
                'description' => $this->description,
                'price' => $this->price,
                'is_published' => $this->isPublished,
            ]);

            session()->flash('success', 'Kursus "' . $this->title . '" berhasil diperbarui.');
        } else {
            // Create Course
            $slug = Str::slug($this->title);
            $originalSlug = $slug;
            $count = 1;
            while (Course::where('slug', $slug)->exists()) {
                $slug = $originalSlug . '-' . $count;
                $count++;
            }

            Course::create([
                'user_id' => $this->instructorId, // Assigned guru
                'category_id' => $this->categoryId,
                'title' => $this->title,
                'slug' => $slug,
                'description' => $this->description,
                'price' => $this->price,
                'is_published' => $this->isPublished,
            ]);

            session()->flash('success', 'Kursus baru "' . $this->title . '" berhasil dibuat dan ditugaskan.');
        }

        $this->closeCreateModal();
    }

    public function deleteCourse(Course $course)
    {
        $title = $course->title;
        $course->delete();
        session()->flash('success', 'Kursus "' . $title . '" berhasil dihapus dari sistem.');
    }

    public function with(): array
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        
        // Load all users with role 'guru'
        $gurus = User::role('guru')->orderBy('name')->get();

        $courses = Course::with(['category', 'instructor'])
            ->when($this->search, function ($query) {
                $query->where('title', 'like', '%' . $this->search . '%')
                      ->orWhere('description', 'like', '%' . $this->search . '%')
                      ->orWhereHas('instructor', function ($q) {
                          $q->where('name', 'like', '%' . $this->search . '%');
                      });
            })
            ->latest()
            ->paginate(10);

        return [
            'courses' => $courses,
            'categories' => $categories,
            'gurus' => $gurus,
        ];
    }
}
?>

<x-slot name="header">
    <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        Manajemen Kursus & Penugasan Guru
    </h2>
</x-slot>

<div class="py-6 bg-gray-50 min-h-screen">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        @if(session('success'))
            <div class="p-4 rounded-lg bg-green-50 border border-green-200 text-green-800 flex items-center shadow-sm">
                <svg class="w-5 h-5 mr-2 text-green-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                <span class="text-sm font-medium">{{ session('success') }}</span>
            </div>
        @endif

        <!-- Filter & Search Section -->
        <div class="bg-white p-4 rounded-lg shadow-sm border border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="w-full sm:w-80 relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                </div>
                <input wire:model.live.debounce.300ms="search" type="text" class="pl-9 block w-full text-sm rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" placeholder="Cari nama, deskripsi, atau guru...">
            </div>

            <button wire:click="openCreateModal" class="inline-flex items-center justify-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition w-full sm:w-auto">
                <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                Buat Kursus Baru
            </button>
        </div>

        <!-- Course List (Grid/Table) -->
        <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm">
            @if($courses->isEmpty())
                <div class="p-12 text-center text-gray-500 space-y-4">
                    <svg class="mx-auto h-12 w-12 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                    <div>
                        <h3 class="text-gray-800 font-semibold text-base">Belum Ada Kursus</h3>
                        <p class="text-gray-500 text-xs mt-1">Belum ada kursus yang terdaftar di sistem. Klik "Buat Kursus Baru" untuk memulai.</p>
                    </div>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-gray-500">
                        <thead class="bg-gray-50 text-xs font-semibold uppercase text-gray-700">
                            <tr>
                                <th class="px-6 py-3.5">Kursus</th>
                                <th class="px-6 py-3.5">Guru Pengampu</th>
                                <th class="px-6 py-3.5">Kategori</th>
                                <th class="px-6 py-3.5">Harga</th>
                                <th class="px-6 py-3.5">Status</th>
                                <th class="px-6 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($courses as $course)
                                <tr class="hover:bg-gray-50/50 transition">
                                    <td class="px-6 py-4">
                                        <div class="font-semibold text-gray-900 text-sm leading-snug">{{ $course->title }}</div>
                                        <div class="text-xs text-gray-400 mt-0.5 line-clamp-1 max-w-sm">{{ $course->description }}</div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center">
                                            <div class="h-6 w-6 rounded-full bg-indigo-50 border border-indigo-100 flex items-center justify-center text-indigo-700 text-xs font-bold mr-2 shadow-sm">
                                                {{ substr($course->instructor->name ?? 'G', 0, 1) }}
                                            </div>
                                            <span class="text-xs font-semibold text-gray-700">{{ $course->instructor->name ?? 'Tidak Ada Guru' }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-xs font-medium text-gray-700">
                                        {{ $course->category->name ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-xs font-semibold text-gray-950">
                                        Rp {{ number_format($course->price, 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4">
                                        @if($course->is_published)
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-green-50 text-green-700 border border-green-200">
                                                Published
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                                Draft
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-right space-x-2">
                                        <a href="{{ route('student.courses.learn', $course) }}" target="_blank" class="inline-flex items-center px-2.5 py-1 bg-indigo-50 hover:bg-indigo-100 border border-indigo-100 text-indigo-700 text-xs font-semibold rounded-lg shadow-sm transition">
                                            Lihat Kursus
                                        </a>
                                        <button wire:click="openCreateModal({{ $course->id }})" class="inline-flex items-center px-2.5 py-1 bg-white hover:bg-slate-50 border border-gray-200 text-gray-700 text-xs font-semibold rounded-lg shadow-sm transition">
                                            Edit
                                        </button>
                                        <button onclick="confirm('Apakah Anda yakin ingin menghapus kursus ini beserta seluruh silabus (modul/materi/tugas) dan pendaftaran siswa di dalamnya?') || event.stopImmediatePropagation()" wire:click="deleteCourse({{ $course->id }})" class="inline-flex items-center px-2.5 py-1 bg-rose-50 hover:bg-rose-100 border border-rose-100 text-rose-700 text-xs font-semibold rounded-lg transition">
                                            Hapus
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-4 border-t border-gray-100">
                    {{ $courses->links() }}
                </div>
            @endif
        </div>

        <!-- Create/Edit Course Modal -->
        @if($showCreateModal)
            <div class="fixed inset-0 bg-slate-900/50 flex items-center justify-center z-50 p-4">
                <div class="bg-white rounded-xl shadow-xl w-full max-w-lg border border-gray-200 overflow-hidden animate-in fade-in zoom-in duration-200">
                    
                    <!-- Modal Header -->
                    <div class="px-6 py-4 border-b border-gray-100 bg-indigo-600 text-white flex items-center justify-between">
                        <h3 class="font-bold text-base">{{ $editCourseId ? 'Edit Kursus' : 'Buat Kursus Baru' }}</h3>
                        <button wire:click="closeCreateModal" class="text-white hover:text-indigo-100 focus:outline-none">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>

                    <!-- Modal Form -->
                    <form wire:submit.prevent="saveCourse" class="p-6 space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">Judul Kursus:</label>
                            <input wire:model="title" type="text" class="w-full text-sm rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm" placeholder="Contoh: Belajar Vue.js 3 dari Nol">
                            @error('title') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">Kategori:</label>
                                <select wire:model="categoryId" class="w-full text-sm rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm">
                                    <option value="">Pilih Kategori</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                                    @endforeach
                                </select>
                                @error('categoryId') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">Harga Kursus (Rp):</label>
                                <input wire:model="price" type="number" class="w-full text-sm rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm" placeholder="Contoh: 120000">
                                @error('price') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">Pilih Guru Pengampu:</label>
                            <select wire:model="instructorId" class="w-full text-sm rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm">
                                <option value="">Pilih Guru Pengampu</option>
                                @foreach($gurus as $guru)
                                    <option value="{{ $guru->id }}">{{ $guru->name }} ({{ $guru->email }})</option>
                                @endforeach
                            </select>
                            @error('instructorId') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">Deskripsi Singkat:</label>
                            <textarea wire:model="description" rows="4" class="w-full text-sm rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm" placeholder="Tuliskan gambaran singkat tentang kursus ini..."></textarea>
                            @error('description') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="flex items-center space-x-2 pt-2">
                            <input wire:model="isPublished" type="checkbox" id="is_published" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 shadow-sm">
                            <label for="is_published" class="text-xs font-semibold text-gray-700 cursor-pointer select-none">Publish langsung (supaya dapat diakses oleh Siswa)</label>
                        </div>

                        <!-- Form Actions -->
                        <div class="flex items-center justify-end space-x-3 pt-4 border-t border-gray-100">
                            <button type="button" wire:click="closeCreateModal" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-gray-700 text-xs font-semibold rounded-lg shadow-sm transition">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                                Simpan Kursus
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        @endif

    </div>
</div>
