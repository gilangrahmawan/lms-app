<?php

namespace App\Livewire\Guru;

use App\Models\Submission;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

class GradeSubmission extends Component
{
    public Submission $submission;

    // Form Fields
    public $score;
    public $feedback;

    protected function rules()
    {
        $maxScore = $this->submission->assignment->max_score;
        return [
            'score' => "required|integer|min:0|max:{$maxScore}",
            'feedback' => 'nullable|string',
        ];
    }

    protected $messages = [
        'score.required' => 'Skor wajib diisi.',
        'score.integer' => 'Skor harus berupa angka bulat.',
        'score.min' => 'Skor minimal adalah 0.',
        'score.max' => 'Skor tidak boleh melebihi nilai maksimal tugas.',
    ];

    #[Layout('layouts.guru')]
    public function mount(Submission $submission)
    {
        $this->submission = $submission;

        // Verify that the guru owns the course this assignment belongs to
        $guruId = Auth::id();
        $courseOwnerId = $submission->assignment->course->user_id;

        if ($guruId !== $courseOwnerId) {
            abort(403, 'Anda tidak memiliki hak akses untuk menilai tugas ini.');
        }

        $this->score = $submission->score;
        $this->feedback = $submission->feedback;
    }

    public function saveGrade()
    {
        $this->validate();

        $this->submission->update([
            'score' => $this->score,
            'feedback' => $this->feedback,
            'status' => 'graded',
        ]);

        session()->flash('success', 'Tugas atas nama "' . $this->submission->user->name . '" berhasil dinilai dengan skor ' . $this->score . '!');
        return redirect()->route('guru.dashboard');
    }

    public function render()
    {
        $this->submission->load(['assignment', 'user', 'assignment.course']);

        return view('livewire.guru.grade-submission');
    }
}
