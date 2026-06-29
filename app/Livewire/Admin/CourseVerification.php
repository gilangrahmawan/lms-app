<?php

namespace App\Livewire\Admin;

use App\Models\Course;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

class CourseVerification extends Component
{
    use WithPagination;

    public function approve(Course $course)
    {
        $course->update(['is_published' => true]);
        
        session()->flash('success', 'Kursus "' . $course->title . '" berhasil disetujui dan dipublikasikan.');
    }

    public function reject(Course $course)
    {
        $title = $course->title;
        $course->delete();
        
        session()->flash('success', 'Kursus "' . $title . '" telah ditolak dan dihapus.');
    }

    #[Layout('layouts.admin')]
    public function render()
    {
        $courses = Course::with(['category', 'instructor'])
            ->where('is_published', false)
            ->latest()
            ->paginate(10);

        return view('livewire.admin.course-verification', [
            'courses' => $courses
        ]);
    }
}
