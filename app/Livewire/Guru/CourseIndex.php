<?php

namespace App\Livewire\Guru;

use App\Models\Course;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

class CourseIndex extends Component
{
    use WithPagination;

    public $search = '';

    public function updatingSearch()
    {
        $this->resetPage();
    }

    #[Layout('layouts.guru')]
    public function render()
    {
        $courses = Course::with(['category', 'enrollments'])
            ->where('user_id', Auth::id()) // Only show courses assigned to this Guru
            ->when($this->search, function ($query) {
                $query->where('title', 'like', '%' . $this->search . '%')
                      ->orWhere('description', 'like', '%' . $this->search . '%');
            })
            ->latest()
            ->paginate(10);

        return view('livewire.guru.course-index', [
            'courses' => $courses,
        ]);
    }
}
