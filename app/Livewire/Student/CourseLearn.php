<?php

namespace App\Livewire\Student;

use App\Models\Course;
use App\Models\Module;
use App\Models\Material;
use App\Models\Assignment;
use App\Models\Submission;
use App\Models\CompletedMaterial;
use App\Models\Enrollment;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

class CourseLearn extends Component
{
    use WithFileUploads;

    public Course $course;
    public $activeType = 'material'; // 'material' or 'assignment'
    public $activeId = null;

    // Form inputs for submissions
    public $submissionContent = '';
    public $submissionFile;

    // Feedback messages
    public $message = '';
    public $messageType = 'success';

    // Review Form Fields
    public $reviewRating = 5;
    public $reviewComment = '';
    public $userReview = null;
    public $announcements = [];

    public function mount(Course $course)
    {
        $this->course = $course;

        // Verify access (enrolled murid, or instructor of the course, or admin)
        $user = Auth::user();
        $isEnrolled = Enrollment::where('user_id', $user?->id)
            ->where('course_id', $course->id)
            ->exists();
        $isInstructor = $course->user_id === $user?->id;
        $isAdmin = $user?->hasRole('admin') ?? false;

        if (!$isEnrolled && !$isInstructor && !$isAdmin) {
            abort(403, 'Anda belum terdaftar di kursus ini.');
        }

        // Load existing review if any
        $this->userReview = \App\Models\Review::where('course_id', $course->id)
            ->where('user_id', $user->id)
            ->first();
        if ($this->userReview) {
            $this->reviewRating = $this->userReview->rating;
            $this->reviewComment = $this->userReview->comment;
        }

        // Load announcements
        $this->announcements = \App\Models\Announcement::where('course_id', $course->id)->latest()->get();

        // Set default active material (first material of first module)
        $firstModule = $course->modules()->orderBy('order')->first();
        if ($firstModule) {
            $firstMaterial = $firstModule->materials()->orderBy('order')->first();
            if ($firstMaterial) {
                $this->activeType = 'material';
                $this->activeId = $firstMaterial->id;
            } else {
                $firstAssignment = $firstModule->assignments()->first();
                if ($firstAssignment) {
                    $this->activeType = 'assignment';
                    $this->activeId = $firstAssignment->id;
                }
            }
        }
    }

    public function submitReview()
    {
        $user = Auth::user();
        if ($user->hasRole('admin') || $user->hasRole('guru')) {
            $this->message = 'Admin dan Guru tidak dapat mengirimkan ulasan.';
            $this->messageType = 'error';
            return;
        }

        $this->validate([
            'reviewRating' => 'required|integer|min:1|max:5',
            'reviewComment' => 'nullable|string',
        ]);

        $this->userReview = \App\Models\Review::updateOrCreate(
            [
                'course_id' => $this->course->id,
                'user_id' => Auth::id(),
            ],
            [
                'rating' => $this->reviewRating,
                'comment' => $this->reviewComment,
            ]
        );

        $this->message = 'Ulasan Anda berhasil disimpan!';
        $this->messageType = 'success';
    }

    public function getActiveMaterialProperty()
    {
        if ($this->activeType === 'material' && $this->activeId) {
            return Material::find($this->activeId);
        }
        return null;
    }

    public function getActiveAssignmentProperty()
    {
        if ($this->activeType === 'assignment' && $this->activeId) {
            return Assignment::find($this->activeId);
        }
        return null;
    }

    public function getCompletedMaterialIdsProperty()
    {
        return CompletedMaterial::where('user_id', Auth::id())
            ->whereIn('material_id', Material::whereHas('module', function ($q) {
                $q->where('course_id', $this->course->id);
            })->pluck('id'))
            ->pluck('material_id')
            ->toArray();
    }

    public function getSubmissionProperty()
    {
        if ($this->activeType === 'assignment' && $this->activeId) {
            $enrollment = Enrollment::where('user_id', Auth::id())
                ->where('course_id', $this->course->id)
                ->first();
            if ($enrollment) {
                return Submission::where('user_id', Auth::id())
                    ->where('assignment_id', $this->activeId)
                    ->where('enrollment_id', $enrollment->id)
                    ->first();
            }
        }
        return null;
    }

    public function selectMaterial($id)
    {
        $this->activeType = 'material';
        $this->activeId = $id;
        $this->resetSubmissionForm();
    }

    public function selectAssignment($id)
    {
        $this->activeType = 'assignment';
        $this->activeId = $id;
        $this->resetSubmissionForm();

        // Prepopulate form if submission exists
        $submission = $this->submission;
        if ($submission) {
            $this->submissionContent = $submission->content;
        }
    }

    private function resetSubmissionForm()
    {
        $this->submissionContent = '';
        $this->submissionFile = null;
        $this->message = '';
    }

    public function toggleCompleteMaterial($materialId)
    {
        $user = Auth::user();
        if ($user->hasRole('admin') || $user->hasRole('guru')) {
            $this->message = 'Admin dan Guru tidak dapat menandai materi selesai.';
            $this->messageType = 'error';
            return;
        }

        $userId = Auth::id();
        $completed = CompletedMaterial::where('user_id', $userId)
            ->where('material_id', $materialId)
            ->first();

        if ($completed) {
            $completed->delete();
        } else {
            CompletedMaterial::create([
                'user_id' => $userId,
                'material_id' => $materialId,
                'completed_at' => now(),
            ]);
        }

        // Recalculate progress to update enrollment status if it hits 100%
        $enrollment = Enrollment::where('user_id', $userId)
            ->where('course_id', $this->course->id)
            ->first();

        if ($enrollment) {
            $progress = $enrollment->getProgressPercent();
            if ($progress >= 100) {
                $enrollment->update(['status' => 'completed']);
            } else {
                $enrollment->update(['status' => 'active']);
            }
        }
    }

    public function submitAssignment()
    {
        if ($this->activeType !== 'assignment') {
            return;
        }

        $user = Auth::user();
        if ($user->hasRole('admin') || $user->hasRole('guru')) {
            $this->message = 'Admin dan Guru tidak dapat mengumpulkan tugas.';
            $this->messageType = 'error';
            return;
        }

        $this->validate([
            'submissionContent' => 'required|string|min:10',
            'submissionFile' => 'nullable|file|max:10240', // 10MB max
        ], [
            'submissionContent.required' => 'Konten jawaban wajib diisi.',
            'submissionContent.min' => 'Jawaban minimal 10 karakter.',
            'submissionFile.max' => 'File tidak boleh lebih dari 10MB.',
        ]);

        $enrollment = Enrollment::where('user_id', Auth::id())
            ->where('course_id', $this->course->id)
            ->first();

        if (!$enrollment) {
            $this->message = 'Pendaftaran tidak ditemukan.';
            $this->messageType = 'error';
            return;
        }

        $filePath = null;
        if ($this->submissionFile) {
            $filePath = $this->submissionFile->store('submissions', 'public');
        }

        // Check if submission already exists
        $submission = Submission::where('user_id', Auth::id())
            ->where('assignment_id', $this->activeId)
            ->where('enrollment_id', $enrollment->id)
            ->first();

        if ($submission) {
            $submission->update([
                'content' => $this->submissionContent,
                'file_path' => $filePath ?? $submission->file_path,
                'submitted_at' => now(),
                'status' => 'submitted',
            ]);
            $this->message = 'Tugas berhasil diperbarui!';
        } else {
            Submission::create([
                'assignment_id' => $this->activeId,
                'enrollment_id' => $enrollment->id,
                'user_id' => Auth::id(),
                'content' => $this->submissionContent,
                'file_path' => $filePath,
                'submitted_at' => now(),
                'status' => 'submitted',
            ]);
            $this->message = 'Tugas berhasil dikumpulkan!';
        }

        $this->messageType = 'success';
    }

    public function render()
    {
        $this->course->load(['modules.materials', 'modules.assignments']);

        $enrollment = Enrollment::where('user_id', Auth::id())
            ->where('course_id', $this->course->id)
            ->first();
        $progressPercent = $enrollment ? $enrollment->getProgressPercent() : 0;

        $user = Auth::user();
        if ($user && $user->hasRole('admin')) {
            $layout = 'layouts.admin';
        } elseif ($user && $user->hasRole('guru')) {
            $layout = 'layouts.guru';
        } else {
            $layout = 'layouts.app';
        }

        return view('livewire.student.course-learn', [
            'activeMaterial' => $this->activeMaterial,
            'activeAssignment' => $this->activeAssignment,
            'completedMaterialIds' => $this->completedMaterialIds,
            'submission' => $this->submission,
            'progressPercent' => $progressPercent,
        ])->layout($layout);
    }
}
