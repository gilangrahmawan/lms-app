<?php

use App\Models\Category;
use App\Models\Course;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app')] class extends Component
{
    use WithPagination;

    public $search = '';
    public $categoryId = '';

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingCategoryId()
    {
        $this->resetPage();
    }

    public function with(): array
    {
        $categories = Category::orderBy('name')->get();

        $courses = Course::with(['category', 'instructor', 'reviews'])
            ->where('is_published', true)
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('title', 'like', '%' . $this->search . '%')
                      ->orWhere('description', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->categoryId, function ($query) {
                $query->where('category_id', $this->categoryId);
            })
            ->latest()
            ->paginate(12);

        return [
            'courses' => $courses,
            'categories' => $categories,
        ];
    }
}
?>

<x-slot name="header">
    <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        Katalog Kursus
    </h2>
</x-slot>

<div class="py-12 bg-gray-50 min-h-screen">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        
        <!-- Filter & Search Section -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 mb-8">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="w-full md:w-1/2 relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    </div>
                    <input wire:model.live.debounce.300ms="search" type="text" class="pl-10 block w-full rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm" placeholder="Cari kursus (judul atau deskripsi)...">
                </div>
                
                <div class="w-full md:w-1/4">
                    <select wire:model.live="categoryId" class="block w-full rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <!-- Course Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
            @forelse($courses as $course)
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition-shadow duration-300 flex flex-col h-full group">
                    <!-- Placeholder Cover Image -->
                    <div class="h-48 w-full bg-indigo-50 relative overflow-hidden flex items-center justify-center">
                        <svg class="w-16 h-16 text-indigo-200 group-hover:scale-110 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                        
                        @if($course->category)
                            <div class="absolute top-4 right-4">
                                <span class="px-2 py-1 text-xs font-semibold bg-white text-indigo-700 rounded shadow-sm opacity-90">
                                    {{ $course->category->name }}
                                </span>
                            </div>
                        @endif
                    </div>
                    
                    <div class="p-5 flex-1 flex flex-col">
                        <h3 class="text-lg font-bold text-gray-900 mb-1 leading-snug">
                            {{ $course->title }}
                        </h3>

                        <div class="flex items-center space-x-1 mb-3">
                            <span class="text-amber-500">
                                <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                            </span>
                            <span class="text-xs font-bold text-gray-700">{{ $course->average_rating }}</span>
                            <span class="text-[10px] text-gray-400">({{ $course->reviews_count }})</span>
                        </div>
                        
                        <p class="text-sm text-gray-500 mb-4 line-clamp-2 flex-1">
                            {{ $course->description }}
                        </p>
                        
                        <div class="mt-auto">
                            <div class="flex items-center justify-between mb-4">
                                <div class="flex items-center">
                                    <div class="h-6 w-6 rounded-full bg-gray-200 flex items-center justify-center text-gray-600 text-xs font-bold mr-2">
                                        {{ substr($course->instructor->name ?? 'G', 0, 1) }}
                                    </div>
                                    <span class="text-xs font-medium text-gray-700">{{ $course->instructor->name ?? 'Instructor' }}</span>
                                </div>
                                <div class="text-lg font-bold text-indigo-700">
                                    Rp {{ number_format($course->price, 0, ',', '.') }}
                                </div>
                            </div>
                            
                            <a href="{{ route('student.courses.show', $course) }}" class="block w-full text-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                Lihat Detail
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center">
                    <svg class="mx-auto h-12 w-12 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <h3 class="mt-4 text-lg font-medium text-gray-900">Tidak ada kursus</h3>
                    <p class="mt-1 text-sm text-gray-500">Belum ada kursus yang diterbitkan atau cocok dengan pencarian Anda.</p>
                </div>
            @endforelse
        </div>
        
        <div class="mt-8">
            {{ $courses->links() }}
        </div>
    </div>
</div>
