<?php

namespace App\Livewire\Guru;

use App\Models\Category;
use App\Models\Course;
use App\Models\Module;
use App\Models\Material;
use App\Models\Assignment;
use App\Models\Enrollment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

class CourseManage extends Component
{
    use WithFileUploads;

    public Course $course;
    public $activeTab = 'curriculum'; // 'curriculum', 'details', 'students'

    // Details Tab Form Fields
    public $courseTitle;
    public $courseDescription;
    public $coursePrice;
    public $courseCategoryId;

    // Module Modal Fields
    public $showModuleModal = false;
    public $editModuleId = null;
    public $moduleTitle = '';
    public $moduleDescription = '';
    public $moduleOrder = 1;

    // Material Modal Fields
    public $showMaterialModal = false;
    public $editMaterialId = null;
    public $materialModuleId;
    public $materialTitle = '';
    public $materialType = 'text'; // 'text', 'video', 'document'
    public $materialContent = '';
    public $materialFile;
    public $existingFilePath = null;
    public $materialOrder = 1;

    // Assignment Modal Fields
    public $showAssignmentModal = false;
    public $editAssignmentId = null;
    public $assignmentModuleId;
    public $assignmentTitle = '';
    public $assignmentDescription = '';
    public $assignmentDueDate = '';
    public $assignmentMaxScore = 100;

    // Announcement Tab/Modal Fields
    public $showAnnouncementModal = false;
    public $editAnnouncementId = null;
    public $announcementTitle = '';
    public $announcementContent = '';

    #[Layout('layouts.guru')]
    public function mount(Course $course)
    {
        $this->course = $course;

        // Verify ownership
        if ($course->user_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola kursus ini.');
        }

        // Initialize details tab form
        $this->courseTitle = $course->title;
        $this->courseDescription = $course->description;
        $this->coursePrice = $course->price;
        $this->courseCategoryId = $course->category_id;
    }

    public function setTab($tab)
    {
        $this->activeTab = $tab;
    }

    // -------------------------------------------------------------
    // DETAILS TAB METHODS
    // -------------------------------------------------------------
    public function updateCourseDetails()
    {
        $this->validate([
            'courseTitle' => 'required|string|max:255',
            'courseDescription' => 'nullable|string',
            'coursePrice' => 'required|numeric|min:0',
            'courseCategoryId' => 'required|exists:categories,id',
        ]);

        $slug = Str::slug($this->courseTitle);
        // Ensure slug is unique, excluding current course
        $originalSlug = $slug;
        $count = 1;
        while (Course::where('slug', $slug)->where('id', '!=', $this->course->id)->exists()) {
            $slug = $originalSlug . '-' . $count;
            $count++;
        }

        $this->course->update([
            'title' => $this->courseTitle,
            'slug' => $slug,
            'description' => $this->courseDescription,
            'price' => $this->coursePrice,
            'category_id' => $this->courseCategoryId,
        ]);

        session()->flash('success', 'Detail kursus berhasil diperbarui!');
    }

    // -------------------------------------------------------------
    // MODULE METHODS
    // -------------------------------------------------------------
    public function openModuleModal($id = null)
    {
        $this->resetModuleForm();
        if ($id) {
            $this->editModuleId = $id;
            $module = Module::findOrFail($id);
            $this->moduleTitle = $module->title;
            $this->moduleDescription = $module->description;
            $this->moduleOrder = $module->order;
        } else {
            // Suggest next order
            $this->moduleOrder = ($this->course->modules()->max('order') ?? 0) + 1;
        }
        $this->showModuleModal = true;
    }

    public function closeModuleModal()
    {
        $this->showModuleModal = false;
        $this->resetModuleForm();
    }

    private function resetModuleForm()
    {
        $this->editModuleId = null;
        $this->moduleTitle = '';
        $this->moduleDescription = '';
        $this->moduleOrder = 1;
        $this->resetErrorBag();
    }

    public function saveModule()
    {
        $this->validate([
            'moduleTitle' => 'required|string|max:255',
            'moduleDescription' => 'nullable|string',
            'moduleOrder' => 'required|integer|min:1',
        ]);

        if ($this->editModuleId) {
            $module = Module::findOrFail($this->editModuleId);
            $module->update([
                'title' => $this->moduleTitle,
                'description' => $this->moduleDescription,
                'order' => $this->moduleOrder,
            ]);
            session()->flash('success', 'Modul berhasil diperbarui!');
        } else {
            Module::create([
                'course_id' => $this->course->id,
                'title' => $this->moduleTitle,
                'description' => $this->moduleDescription,
                'order' => $this->moduleOrder,
                'is_published' => true,
            ]);
            session()->flash('success', 'Modul baru berhasil ditambahkan!');
        }

        $this->closeModuleModal();
    }

    public function deleteModule($id)
    {
        $module = Module::findOrFail($id);
        $module->delete();
        session()->flash('success', 'Modul berhasil dihapus.');
    }

    // -------------------------------------------------------------
    // MATERIAL METHODS
    // -------------------------------------------------------------
    public function openMaterialModal($moduleId, $id = null)
    {
        $this->resetMaterialForm();
        $this->materialModuleId = $moduleId;

        if ($id) {
            $this->editMaterialId = $id;
            $material = Material::findOrFail($id);
            $this->materialTitle = $material->title;
            $this->materialType = $material->type;
            $this->materialContent = $material->content;
            $this->existingFilePath = $material->file_path;
            $this->materialOrder = $material->order;
        } else {
            $this->materialOrder = (Material::where('module_id', $moduleId)->max('order') ?? 0) + 1;
        }
        $this->showMaterialModal = true;
    }

    public function closeMaterialModal()
    {
        $this->showMaterialModal = false;
        $this->resetMaterialForm();
    }

    private function resetMaterialForm()
    {
        $this->editMaterialId = null;
        $this->materialModuleId = null;
        $this->materialTitle = '';
        $this->materialType = 'text';
        $this->materialContent = '';
        $this->materialFile = null;
        $this->existingFilePath = null;
        $this->materialOrder = 1;
        $this->resetErrorBag();
    }

    public function saveMaterial()
    {
        $this->validate([
            'materialTitle' => 'required|string|max:255',
            'materialType' => 'required|in:text,video,document',
            'materialContent' => 'nullable|string',
            'materialFile' => 'nullable|file|max:10240', // 10MB
            'materialOrder' => 'required|integer|min:1',
        ]);

        $filePath = $this->existingFilePath;
        if ($this->materialFile) {
            $filePath = $this->materialFile->store('materials', 'public');
        }

        if ($this->editMaterialId) {
            $material = Material::findOrFail($this->editMaterialId);
            $material->update([
                'title' => $this->materialTitle,
                'type' => $this->materialType,
                'content' => $this->materialContent,
                'file_path' => $filePath,
                'order' => $this->materialOrder,
            ]);
            session()->flash('success', 'Materi berhasil diperbarui!');
        } else {
            Material::create([
                'module_id' => $this->materialModuleId,
                'title' => $this->materialTitle,
                'type' => $this->materialType,
                'content' => $this->materialContent,
                'file_path' => $filePath,
                'order' => $this->materialOrder,
                'is_published' => true,
            ]);
            session()->flash('success', 'Materi baru berhasil ditambahkan!');
        }

        $this->closeMaterialModal();
    }

    public function deleteMaterial($id)
    {
        $material = Material::findOrFail($id);
        $material->delete();
        session()->flash('success', 'Materi berhasil dihapus.');
    }

    // -------------------------------------------------------------
    // ASSIGNMENT METHODS
    // -------------------------------------------------------------
    public function openAssignmentModal($moduleId, $id = null)
    {
        $this->resetAssignmentForm();
        $this->assignmentModuleId = $moduleId;

        if ($id) {
            $this->editAssignmentId = $id;
            $assignment = Assignment::findOrFail($id);
            $this->assignmentTitle = $assignment->title;
            $this->assignmentDescription = $assignment->description;
            $this->assignmentDueDate = $assignment->due_date ? $assignment->due_date->format('Y-m-d\TH:i') : '';
            $this->assignmentMaxScore = $assignment->max_score;
        }
        $this->showAssignmentModal = true;
    }

    public function closeAssignmentModal()
    {
        $this->showAssignmentModal = false;
        $this->resetAssignmentForm();
    }

    private function resetAssignmentForm()
    {
        $this->editAssignmentId = null;
        $this->assignmentModuleId = null;
        $this->assignmentTitle = '';
        $this->assignmentDescription = '';
        $this->assignmentDueDate = '';
        $this->assignmentMaxScore = 100;
        $this->resetErrorBag();
    }

    public function saveAssignment()
    {
        $this->validate([
            'assignmentTitle' => 'required|string|max:255',
            'assignmentDescription' => 'required|string',
            'assignmentDueDate' => 'nullable|date',
            'assignmentMaxScore' => 'required|integer|min:1',
        ]);

        $dueDate = $this->assignmentDueDate ? \Carbon\Carbon::parse($this->assignmentDueDate) : null;

        if ($this->editAssignmentId) {
            $assignment = Assignment::findOrFail($this->editAssignmentId);
            $assignment->update([
                'title' => $this->assignmentTitle,
                'description' => $this->assignmentDescription,
                'due_date' => $dueDate,
                'max_score' => $this->assignmentMaxScore,
            ]);
            session()->flash('success', 'Tugas berhasil diperbarui!');
        } else {
            Assignment::create([
                'course_id' => $this->course->id,
                'module_id' => $this->assignmentModuleId,
                'title' => $this->assignmentTitle,
                'description' => $this->assignmentDescription,
                'due_date' => $dueDate,
                'max_score' => $this->assignmentMaxScore,
                'is_published' => true,
            ]);
            session()->flash('success', 'Tugas baru berhasil ditambahkan!');
        }

        $this->closeAssignmentModal();
    }

    public function deleteAssignment($id)
    {
        $assignment = Assignment::findOrFail($id);
        $assignment->delete();
        session()->flash('success', 'Tugas berhasil dihapus.');
    }

    public function openAnnouncementModal($id = null)
    {
        $this->resetAnnouncementForm();
        if ($id) {
            $this->editAnnouncementId = $id;
            $ann = \App\Models\Announcement::findOrFail($id);
            $this->announcementTitle = $ann->title;
            $this->announcementContent = $ann->content;
        }
        $this->showAnnouncementModal = true;
    }

    public function closeAnnouncementModal()
    {
        $this->showAnnouncementModal = false;
        $this->resetAnnouncementForm();
    }

    private function resetAnnouncementForm()
    {
        $this->editAnnouncementId = null;
        $this->announcementTitle = '';
        $this->announcementContent = '';
        $this->resetErrorBag();
    }

    public function saveAnnouncement()
    {
        $this->validate([
            'announcementTitle' => 'required|string|max:255',
            'announcementContent' => 'required|string',
        ], [
            'announcementTitle.required' => 'Judul pengumuman wajib diisi.',
            'announcementContent.required' => 'Konten pengumuman wajib diisi.',
        ]);

        \App\Models\Announcement::updateOrCreate(
            ['id' => $this->editAnnouncementId],
            [
                'course_id' => $this->course->id,
                'title' => $this->announcementTitle,
                'content' => $this->announcementContent,
            ]
        );

        session()->flash('success', $this->editAnnouncementId ? 'Pengumuman berhasil diperbarui!' : 'Pengumuman baru berhasil diterbitkan!');
        $this->closeAnnouncementModal();
    }

    public function deleteAnnouncement($id)
    {
        $ann = \App\Models\Announcement::findOrFail($id);
        $ann->delete();
        session()->flash('success', 'Pengumuman berhasil dihapus.');
    }

    public function render()
    {
        $this->course->load(['modules.materials', 'modules.assignments', 'announcements']);
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        
        $enrollments = Enrollment::with('user')
            ->where('course_id', $this->course->id)
            ->latest()
            ->get();

        $assignments = $this->course->assignments()->orderBy('id')->get();
        $submissions = \App\Models\Submission::whereIn('assignment_id', $assignments->pluck('id'))->get();
        
        $submissionsMatrix = [];
        foreach ($submissions as $sub) {
            $submissionsMatrix[$sub->user_id][$sub->assignment_id] = $sub;
        }

        return view('livewire.guru.course-manage', [
            'categories' => $categories,
            'enrollments' => $enrollments,
            'announcements' => $this->course->announcements()->latest()->get(),
            'assignments' => $assignments,
            'submissionsMatrix' => $submissionsMatrix,
        ]);
    }
}
