<?php

namespace App\Livewire\Student;

use App\Models\Category;
use App\Models\Course;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class CourseCatalog extends Component
{
    use WithPagination;

    #[Url]
    public $search = '';

    #[Url]
    public $categoryId = '';

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingCategoryId()
    {
        $this->resetPage();
    }

    #[Layout('layouts.app')]
    public function render()
    {
        $categories = Category::orderBy('name')->get();

        $courses = Course::with(['category', 'instructor', 'reviews'])
            ->where('is_published', true)
            ->when($this->search, function ($query) {
                $query->where('title', 'like', '%' . $this->search . '%')
                      ->orWhere('description', 'like', '%' . $this->search . '%');
            })
            ->when($this->categoryId, function ($query) {
                $query->where('category_id', $this->categoryId);
            })
            ->latest()
            ->paginate(12);

        return view('livewire.student.course-catalog', [
            'courses' => $courses,
            'categories' => $categories,
        ]);
    }
}
