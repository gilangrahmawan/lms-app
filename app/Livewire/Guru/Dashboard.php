<?php

namespace App\Livewire\Guru;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Submission;
use App\Models\Assignment;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

class Dashboard extends Component
{
    public $selectedCourseId = null;
    public $selectedStudentId = null;
    public $showGradingModal = false;
    public $showStudentModal = false;

    // Grading Form fields
    public $gradingAssignmentId = null;
    public $gradingStudentId = null;
    public $gradingScore = '';
    public $gradingFeedback = '';

    public $message = '';
    public $messageType = 'success';

    public function selectCourse($courseId)
    {
        $this->selectedCourseId = $courseId;
        $this->selectedStudentId = null;
        $this->showGradingModal = false;
        $this->showStudentModal = false;
        $this->message = '';
    }

    public function selectStudent($studentId)
    {
        $this->selectedStudentId = $studentId;
        $this->showStudentModal = true;
    }

    public function openGradingModal($assignmentId, $studentId)
    {
        $this->gradingAssignmentId = $assignmentId;
        $this->gradingStudentId = $studentId;
        
        $submission = Submission::where('assignment_id', $assignmentId)
            ->where('user_id', $studentId)
            ->first();
            
        if ($submission) {
            $this->gradingScore = $submission->score;
            $this->gradingFeedback = $submission->feedback;
        } else {
            $this->gradingScore = '';
            $this->gradingFeedback = '';
        }
        
        $this->showGradingModal = true;
    }

    public function saveGrade()
    {
        $assignment = Assignment::findOrFail($this->gradingAssignmentId);
        
        $this->validate([
            'gradingScore' => 'required|numeric|min:0|max:' . $assignment->max_score,
            'gradingFeedback' => 'nullable|string',
        ], [
            'gradingScore.required' => 'Skor nilai harus diisi.',
            'gradingScore.numeric' => 'Skor nilai harus berupa angka.',
            'gradingScore.min' => 'Skor minimal adalah 0.',
            'gradingScore.max' => 'Skor maksimal adalah ' . $assignment->max_score . '.',
        ]);
        
        $enrollment = Enrollment::where('user_id', $this->gradingStudentId)
            ->where('course_id', $this->selectedCourseId)
            ->first();
            
        if (!$enrollment) {
            $this->message = 'Siswa tidak terdaftar di kelas ini.';
            $this->messageType = 'error';
            return;
        }
        
        Submission::updateOrCreate(
            [
                'assignment_id' => $this->gradingAssignmentId,
                'user_id' => $this->gradingStudentId,
                'enrollment_id' => $enrollment->id,
            ],
            [
                'score' => $this->gradingScore,
                'feedback' => $this->gradingFeedback,
                'status' => 'graded',
                'submitted_at' => now(),
            ]
        );
        
        // Recalculate enrollment status if completed
        $progress = $enrollment->getProgressPercent();
        if ($progress >= 100) {
            $enrollment->update(['status' => 'completed']);
        } else {
            $enrollment->update(['status' => 'active']);
        }
        
        $this->message = 'Nilai berhasil disimpan!';
        $this->messageType = 'success';
        $this->showGradingModal = false;
        
        $this->gradingScore = '';
        $this->gradingFeedback = '';
    }

    public function closeModals()
    {
        $this->showGradingModal = false;
        $this->showStudentModal = false;
        $this->selectedStudentId = null;
        $this->message = '';
    }

    #[Layout('layouts.guru')]
    public function render()
    {
        $guruId = Auth::id();
        $guruCourseIds = Course::where('user_id', $guruId)->pluck('id');

        $courses = Course::where('user_id', $guruId)->get();

        $totalCourses = Course::where('user_id', $guruId)->count();
        
        $totalStudents = Enrollment::whereIn('course_id', $guruCourseIds)
            ->distinct('user_id')
            ->count();

        $pendingGrading = Submission::whereHas('assignment', function ($q) use ($guruCourseIds) {
                $q->whereIn('course_id', $guruCourseIds);
            })
            ->where('status', 'submitted')
            ->count();

        // Data for selected course/class
        $enrollments = [];
        $assignments = [];
        $submissionsMatrix = [];
        $selectedStudent = null;
        $studentSubmissions = [];

        if ($this->selectedCourseId) {
            $enrollments = Enrollment::with('user')
                ->where('course_id', $this->selectedCourseId)
                ->get();

            $assignments = Assignment::where('course_id', $this->selectedCourseId)
                ->orderBy('id')
                ->get();

            $submissions = Submission::whereIn('assignment_id', $assignments->pluck('id'))->get();
            
            foreach ($submissions as $sub) {
                $submissionsMatrix[$sub->user_id][$sub->assignment_id] = $sub;
            }
        }

        if ($this->selectedStudentId) {
            $selectedStudent = User::findOrFail($this->selectedStudentId);
            $studentSubmissions = Submission::where('user_id', $this->selectedStudentId)
                ->whereIn('assignment_id', $assignments->pluck('id'))
                ->get()
                ->keyBy('assignment_id');
        }

        return view('livewire.guru.dashboard', [
            'courses' => $courses,
            'totalCourses' => $totalCourses,
            'totalStudents' => $totalStudents,
            'pendingGrading' => $pendingGrading,
            'enrollments' => $enrollments,
            'assignments' => $assignments,
            'submissionsMatrix' => $submissionsMatrix,
            'selectedStudent' => $selectedStudent,
            'studentSubmissions' => $studentSubmissions,
        ]);
    }
}
