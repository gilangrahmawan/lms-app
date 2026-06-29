<?php

namespace App\Livewire\Student;

use App\Models\Enrollment;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

class Dashboard extends Component
{
    #[Layout('layouts.app')]
    public function render()
    {
        $user = Auth::user();

        $enrollments = Enrollment::with(['course'])
            ->where('user_id', $user?->id)
            ->latest('enrolled_at')
            ->take(3)
            ->get();

        $totalCourses = Enrollment::where('user_id', $user?->id)->count();

        // Calculate pending tasks (assignments not yet submitted in enrolled courses)
        $enrolledCourseIds = Enrollment::where('user_id', $user?->id)->pluck('course_id');
        $submittedAssignmentIds = \App\Models\Submission::where('user_id', $user?->id)->pluck('assignment_id');

        $pendingTasks = \App\Models\Assignment::whereIn('course_id', $enrolledCourseIds)
            ->where('is_published', true)
            ->whereNotIn('id', $submittedAssignmentIds)
            ->count();

        $completedCourses = Enrollment::where('user_id', $user?->id)
            ->where('status', 'completed')
            ->count();

        return view('livewire.student.dashboard', [
            'user' => $user,
            'enrollments' => $enrollments,
            'totalCourses' => $totalCourses,
            'pendingTasks' => $pendingTasks,
            'completedCourses' => $completedCourses,
        ]);
    }
}
