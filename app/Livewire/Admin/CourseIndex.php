<?php

namespace App\Livewire\Admin;

use App\Models\Category;
use App\Models\Course;
use App\Models\User;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

class CourseIndex extends Component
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

    #[Layout('layouts.admin')]
    public function render()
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

        return view('livewire.admin.course-index', [
            'courses' => $courses,
            'categories' => $categories,
            'gurus' => $gurus,
        ]);
    }
}
