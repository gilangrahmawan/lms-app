<?php

use App\Models\Category;
use App\Models\Course;
use App\Models\Module;
use App\Models\Material;
use App\Models\Assignment;
use App\Models\Enrollment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts.guru')] class extends Component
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

    public function with(): array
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

        return [
            'categories' => $categories,
            'enrollments' => $enrollments,
            'announcements' => $this->course->announcements()->latest()->get(),
            'assignments' => $assignments,
            'submissionsMatrix' => $submissionsMatrix,
        ];
    }
}
?>

<x-slot name="header">
    <div class="flex items-center space-x-3">
        <a href="{{ route('guru.courses.index') }}" class="inline-flex items-center text-slate-500 hover:text-slate-700 transition">
            <svg class="w-5 h-5 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Kembali
        </a>
        <span class="text-slate-300">|</span>
        <h2 class="font-semibold text-xl text-slate-800 leading-tight">
            Kelola Kursus: {{ $course->title }}
        </h2>
    </div>
</x-slot>

<div class="py-6 bg-slate-50 min-h-screen px-4 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-7xl space-y-6">

        @if(session('success'))
            <div class="p-4 rounded-xl bg-green-50 border border-green-200 text-green-800 flex items-center shadow-sm">
                <svg class="w-5 h-5 mr-2 text-green-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                <span class="text-sm font-medium">{{ session('success') }}</span>
            </div>
        @endif

        <!-- Tab Navigation -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-1.5 flex space-x-2">
            <button wire:click="setTab('curriculum')" class="flex-1 py-2.5 text-xs font-semibold rounded-lg transition {{ $activeTab === 'curriculum' ? 'bg-violet-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-800 hover:bg-slate-50' }}">
                Silabus & Kurikulum
            </button>
            <button wire:click="setTab('announcements')" class="flex-1 py-2.5 text-xs font-semibold rounded-lg transition {{ $activeTab === 'announcements' ? 'bg-violet-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-800 hover:bg-slate-50' }}">
                Pengumuman Kelas ({{ $announcements->count() }})
            </button>
            <button wire:click="setTab('details')" class="flex-1 py-2.5 text-xs font-semibold rounded-lg transition {{ $activeTab === 'details' ? 'bg-violet-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-800 hover:bg-slate-50' }}">
                Pengaturan Kursus
            </button>
            <button wire:click="setTab('students')" class="flex-1 py-2.5 text-xs font-semibold rounded-lg transition {{ $activeTab === 'students' ? 'bg-violet-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-800 hover:bg-slate-50' }}">
                Siswa Terdaftar ({{ $enrollments->count() }})
            </button>
        </div>

        <!-- ----------------------------------------------------------------- -->
        <!-- CURRICULUM TAB -->
        <!-- ----------------------------------------------------------------- -->
        @if($activeTab === 'curriculum')
            <div class="space-y-6">
                <!-- Add Module Button Bar -->
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Kurikulum Silabus</h3>
                        <p class="text-xs text-slate-500">Susun modul, materi video/artikel, dan tugas latihan untuk siswa Anda.</p>
                    </div>
                    <button wire:click="openModuleModal" class="inline-flex items-center px-4 py-2 bg-violet-600 hover:bg-violet-700 text-white text-xs font-semibold rounded-xl shadow-sm transition">
                        <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                        Tambah Modul Baru
                    </button>
                </div>

                <!-- Modules List Accordion (Alpine.js controlled) -->
                <div class="space-y-4" x-data="{ openModuleId: {{ $course->modules->first()->id ?? 'null' }} }">
                    @forelse($course->modules->sortBy('order') as $module)
                        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
                            
                            <!-- Module Header -->
                            <div class="px-6 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-slate-50/50">
                                <button @click="openModuleId = (openModuleId === {{ $module->id }} ? null : {{ $module->id }})" class="flex-1 text-left flex items-start">
                                    <div class="mr-3 mt-1 text-slate-400">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                                    </div>
                                    <div>
                                        <h4 class="font-bold text-slate-900 text-sm leading-snug">Modul {{ $module->order }}: {{ $module->title }}</h4>
                                        <span class="text-[11px] text-slate-500 block mt-0.5">{{ $module->description ?? 'Tidak ada deskripsi.' }}</span>
                                    </div>
                                </button>
                                
                                <div class="flex items-center space-x-2 flex-wrap">
                                    <button wire:click="openMaterialModal({{ $module->id }})" class="px-2.5 py-1 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-[11px] font-semibold rounded-lg shadow-sm transition">
                                        + Materi
                                    </button>
                                    <button wire:click="openAssignmentModal({{ $module->id }})" class="px-2.5 py-1 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-[11px] font-semibold rounded-lg shadow-sm transition">
                                        + Tugas
                                    </button>
                                    <button wire:click="openModuleModal({{ $module->id }})" class="p-1.5 bg-white hover:bg-slate-50 text-slate-500 rounded-lg border border-slate-200 transition" title="Edit Modul">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                    </button>
                                    <button onclick="confirm('Apakah Anda yakin ingin menghapus modul ini beserta seluruh materi di dalamnya?') || event.stopImmediatePropagation()" wire:click="deleteModule({{ $module->id }})" class="p-1.5 bg-white hover:bg-rose-50 text-rose-500 rounded-lg border border-slate-200 transition" title="Hapus Modul">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </div>
                            </div>

                            <!-- Module Contents (Materials & Assignments) -->
                            <div x-show="openModuleId === {{ $module->id }}" x-collapse class="border-t border-slate-100 p-5 space-y-4 bg-slate-50/10">
                                
                                <!-- Materials Section -->
                                <div>
                                    <h5 class="text-xs font-semibold uppercase text-slate-400 tracking-wider mb-2">Materi Pembelajaran</h5>
                                    @if($module->materials->isEmpty())
                                        <p class="text-xs text-slate-400 italic">Belum ada materi pembelajaran dalam modul ini.</p>
                                    @else
                                        <ul class="divide-y divide-slate-100 border border-slate-200 rounded-xl bg-white overflow-hidden shadow-sm">
                                            @foreach($module->materials->sortBy('order') as $material)
                                                <li class="px-4 py-3 flex items-center justify-between hover:bg-slate-50/50 transition">
                                                    <div class="flex items-center space-x-3 pr-4">
                                                        <span class="text-slate-400">
                                                            @if($material->type === 'video')
                                                                <svg class="w-4 h-4 text-violet-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                                            @elseif($material->type === 'document')
                                                                <svg class="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                                            @else
                                                                <svg class="w-4 h-4 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                                            @endif
                                                        </span>
                                                        <div>
                                                            <span class="text-xs font-bold text-slate-800 block">{{ $material->order }}. {{ $material->title }}</span>
                                                            <span class="text-[10px] text-slate-500 uppercase">{{ $material->type }}</span>
                                                        </div>
                                                    </div>
                                                    <div class="flex items-center space-x-2">
                                                        <button wire:click="openMaterialModal({{ $module->id }}, {{ $material->id }})" class="p-1 text-slate-400 hover:text-slate-600 transition" title="Edit Materi">
                                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                                        </button>
                                                        <button onclick="confirm('Hapus materi ini?') || event.stopImmediatePropagation()" wire:click="deleteMaterial({{ $material->id }})" class="p-1 text-rose-400 hover:text-rose-600 transition" title="Hapus Materi">
                                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                        </button>
                                                    </div>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>

                                <!-- Assignments Section -->
                                <div class="pt-2">
                                    <h5 class="text-xs font-semibold uppercase text-slate-400 tracking-wider mb-2">Tugas Latihan</h5>
                                    @if($module->assignments->isEmpty())
                                        <p class="text-xs text-slate-400 italic">Belum ada tugas latihan dalam modul ini.</p>
                                    @else
                                        <ul class="divide-y divide-slate-100 border border-slate-200 rounded-xl bg-white overflow-hidden shadow-sm">
                                            @foreach($module->assignments as $assignment)
                                                <li class="px-4 py-3 flex items-center justify-between hover:bg-slate-50/50 transition">
                                                    <div class="flex items-center space-x-3 pr-4">
                                                        <span class="text-amber-500">
                                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                                        </span>
                                                        <div>
                                                            <span class="text-xs font-bold text-slate-800 block">{{ $assignment->title }}</span>
                                                            <span class="text-[10px] text-slate-500">Skor Maks: {{ $assignment->max_score }} Poin • Batas: {{ $assignment->due_date ? $assignment->due_date->format('d M Y') : 'Tanpa batas waktu' }}</span>
                                                        </div>
                                                    </div>
                                                    <div class="flex items-center space-x-2">
                                                        <button wire:click="openAssignmentModal({{ $module->id }}, {{ $assignment->id }})" class="p-1 text-slate-400 hover:text-slate-600 transition" title="Edit Tugas">
                                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                                        </button>
                                                        <button onclick="confirm('Hapus tugas ini beserta seluruh kiriman jawaban siswa?') || event.stopImmediatePropagation()" wire:click="deleteAssignment({{ $assignment->id }})" class="p-1 text-rose-400 hover:text-rose-600 transition" title="Hapus Tugas">
                                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                        </button>
                                                    </div>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>

                            </div>
                        </div>
                    @empty
                        <div class="bg-white rounded-2xl p-12 text-center border border-slate-200 text-slate-500">
                            Belum ada modul silabus. Klik tombol "Tambah Modul Baru" untuk memulai menyusun.
                        </div>
                    @endforelse
                </div>
            </div>
        @endif

        <!-- ----------------------------------------------------------------- -->
        <!-- ANNOUNCEMENTS TAB -->
        <!-- ----------------------------------------------------------------- -->
        @if($activeTab === 'announcements')
            <div class="space-y-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Pengumuman Kelas</h3>
                        <p class="text-xs text-slate-500">Kirim pemberitahuan, info live zoom, atau sambutan hangat untuk siswa kelas ini.</p>
                    </div>
                    <button wire:click="openAnnouncementModal" class="inline-flex items-center px-4 py-2 bg-violet-600 hover:bg-violet-700 text-white text-xs font-semibold rounded-xl shadow-sm transition">
                        <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                        Buat Pengumuman Baru
                    </button>
                </div>

                <div class="space-y-4">
                    @forelse($announcements as $announcement)
                        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm flex flex-col md:flex-row md:items-start justify-between gap-4 hover:border-slate-300 transition">
                            <div class="space-y-2 flex-1">
                                <div class="flex items-center space-x-2">
                                    <h4 class="font-bold text-slate-900 text-sm">{{ $announcement->title }}</h4>
                                    <span class="text-[10px] text-slate-400 font-medium">{{ $announcement->created_at->format('d M Y - H:i') }}</span>
                                </div>
                                <p class="text-xs text-slate-600 leading-relaxed">{!! nl2br(e($announcement->content)) !!}</p>
                            </div>
                            <div class="flex items-center space-x-2">
                                <button wire:click="openAnnouncementModal({{ $announcement->id }})" class="p-1.5 bg-white hover:bg-slate-50 text-slate-500 rounded-lg border border-slate-200 transition" title="Edit Pengumuman">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                </button>
                                <button onclick="confirm('Apakah Anda yakin ingin menghapus pengumuman ini?') || event.stopImmediatePropagation()" wire:click="deleteAnnouncement({{ $announcement->id }})" class="p-1.5 bg-white hover:bg-rose-50 text-rose-500 rounded-lg border border-slate-200 transition" title="Hapus Pengumuman">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="bg-white rounded-2xl p-12 text-center border border-slate-200 text-slate-500 italic">
                            Belum ada pengumuman kelas yang diterbitkan.
                        </div>
                    @endforelse
                </div>
            </div>
        @endif



        <!-- ----------------------------------------------------------------- -->
        <!-- DETAILS TAB -->
        <!-- ----------------------------------------------------------------- -->
        @if($activeTab === 'details')
            <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm max-w-2xl">
                <h3 class="text-base font-bold text-slate-900 mb-6">Detail & Informasi Kursus</h3>
                
                <form wire:submit.prevent="updateCourseDetails" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Judul Kursus:</label>
                        <input wire:model="courseTitle" type="text" class="w-full text-sm rounded-xl border-slate-300 focus:ring-violet-500 focus:border-violet-500 shadow-sm">
                        @error('courseTitle') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kategori:</label>
                        <select wire:model="courseCategoryId" class="w-full text-sm rounded-xl border-slate-300 focus:ring-violet-500 focus:border-violet-500 shadow-sm">
                            <option value="">Pilih Kategori</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                        @error('courseCategoryId') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Harga Kursus (Rp):</label>
                        <input wire:model="coursePrice" type="number" class="w-full text-sm rounded-xl border-slate-300 focus:ring-violet-500 focus:border-violet-500 shadow-sm">
                        @error('coursePrice') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Deskripsi Lengkap Kursus:</label>
                        <textarea wire:model="courseDescription" rows="6" class="w-full text-sm rounded-xl border-slate-300 focus:ring-violet-500 focus:border-violet-500 shadow-sm"></textarea>
                        @error('courseDescription') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex justify-end">
                        <button type="submit" class="px-5 py-2.5 bg-violet-600 hover:bg-violet-700 text-white text-xs font-bold rounded-xl shadow-sm transition">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        @endif

        <!-- ----------------------------------------------------------------- -->
        <!-- STUDENTS TAB -->
        <!-- ----------------------------------------------------------------- -->
        @if($activeTab === 'students')
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
                <div class="px-6 py-4 bg-slate-50/50 border-b border-slate-100">
                    <h3 class="text-sm font-bold text-slate-800">Daftar Murid Terdaftar</h3>
                    <p class="text-xs text-slate-500">Melihat data siswa yang sedang mempelajari kursus ini.</p>
                </div>

                @if($enrollments->isEmpty())
                    <div class="p-12 text-center text-slate-500 italic">
                        Belum ada siswa yang mendaftar ke kursus ini.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm text-slate-500">
                            <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-700">
                                <tr>
                                    <th class="px-6 py-3">Nama Siswa</th>
                                    <th class="px-6 py-3">Email</th>
                                    <th class="px-6 py-3">Tanggal Terdaftar</th>
                                    <th class="px-6 py-3">Progres Belajar</th>
                                    <th class="px-6 py-3 text-right">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($enrollments as $enrollment)
                                    <tr class="hover:bg-slate-50/50 transition">
                                        <td class="px-6 py-4 font-semibold text-slate-900">{{ $enrollment->user->name }}</td>
                                        <td class="px-6 py-4 text-xs">{{ $enrollment->user->email }}</td>
                                        <td class="px-6 py-4 text-xs">
                                            {{ $enrollment->enrolled_at ? $enrollment->enrolled_at->format('d M Y - H:i') : '-' }}
                                        </td>
                                        <td class="px-6 py-4">
                                            @php $prog = $enrollment->getProgressPercent(); @endphp
                                            <div class="flex items-center space-x-2">
                                                <div class="w-24 bg-slate-100 h-1.5 rounded-full overflow-hidden">
                                                    <div class="h-full bg-green-500 rounded-full" style="width: {{ $prog }}%"></div>
                                                </div>
                                                <span class="text-xs font-bold text-slate-700">{{ $prog }}%</span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $enrollment->status === 'completed' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800' }}">
                                                {{ $enrollment->status === 'completed' ? 'Selesai' : 'Aktif Belajar' }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif

        <!-- ================================================================= -->
        <!-- MODALS -->
        <!-- ================================================================= -->

        <!-- MODULE MODAL -->
        @if($showModuleModal)
            <div class="fixed inset-0 bg-slate-900/50 flex items-center justify-center z-50 p-4">
                <div class="bg-white rounded-2xl shadow-xl w-full max-w-md border border-slate-200 overflow-hidden animate-in fade-in zoom-in duration-200">
                    <div class="px-6 py-4 border-b border-slate-100 bg-violet-600 text-white flex items-center justify-between">
                        <h3 class="font-bold text-base">{{ $editModuleId ? 'Edit Modul' : 'Tambah Modul Baru' }}</h3>
                        <button wire:click="closeModuleModal" class="text-white hover:text-violet-100 focus:outline-none">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>

                    <form wire:submit.prevent="saveModule" class="p-6 space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Judul Modul:</label>
                            <input wire:model="moduleTitle" type="text" class="w-full text-sm rounded-xl border-slate-300 focus:ring-violet-500 focus:border-violet-500 shadow-sm" placeholder="Contoh: Bab 1: Dasar Database">
                            @error('moduleTitle') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Urutan Tampil (Order):</label>
                            <input wire:model="moduleOrder" type="number" class="w-full text-sm rounded-xl border-slate-300 focus:ring-violet-500 focus:border-violet-500 shadow-sm">
                            @error('moduleOrder') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Deskripsi Modul:</label>
                            <textarea wire:model="moduleDescription" rows="3" class="w-full text-sm rounded-xl border-slate-300 focus:ring-violet-500 focus:border-violet-500 shadow-sm" placeholder="Jelaskan secara singkat apa saja yang dipelajari di modul ini..."></textarea>
                            @error('moduleDescription') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="flex items-center justify-end space-x-3 pt-4 border-t border-slate-100">
                            <button type="button" wire:click="closeModuleModal" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg shadow-sm transition">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-2 bg-violet-600 hover:bg-violet-700 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                                Simpan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        <!-- MATERIAL MODAL -->
        @if($showMaterialModal)
            <div class="fixed inset-0 bg-slate-900/50 flex items-center justify-center z-50 p-4">
                <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg border border-slate-200 overflow-hidden animate-in fade-in zoom-in duration-200">
                    <div class="px-6 py-4 border-b border-slate-100 bg-violet-600 text-white flex items-center justify-between">
                        <h3 class="font-bold text-base">{{ $editMaterialId ? 'Edit Materi' : 'Tambah Materi Baru' }}</h3>
                        <button wire:click="closeMaterialModal" class="text-white hover:text-violet-100 focus:outline-none">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>

                    <form wire:submit.prevent="saveMaterial" class="p-6 space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Judul Materi:</label>
                            <input wire:model="materialTitle" type="text" class="w-full text-sm rounded-xl border-slate-300 focus:ring-violet-500 focus:border-violet-500 shadow-sm" placeholder="Contoh: Mengenal Select Query">
                            @error('materialTitle') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tipe Materi:</label>
                                <select wire:model.live="materialType" class="w-full text-sm rounded-xl border-slate-300 focus:ring-violet-500 focus:border-violet-500 shadow-sm">
                                    <option value="text">Artikel / Teks</option>
                                    <option value="video">Video</option>
                                    <option value="document">Dokumen / PDF</option>
                                </select>
                                @error('materialType') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Urutan (Order):</label>
                                <input wire:model="materialOrder" type="number" class="w-full text-sm rounded-xl border-slate-300 focus:ring-violet-500 focus:border-violet-500 shadow-sm">
                                @error('materialOrder') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Isi Konten / Artikel (Teks):</label>
                            <textarea wire:model="materialContent" rows="5" class="w-full text-sm rounded-xl border-slate-300 focus:ring-violet-500 focus:border-violet-500 shadow-sm" placeholder="Tulis artikel atau keterangan video/dokumen di sini..."></textarea>
                            @error('materialContent') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                @if($materialType === 'video') File Video atau Link Video (YouTube): @else File Lampiran (PDF/Dokumen): @endif
                            </label>
                            <input type="file" wire:model="materialFile" class="block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-violet-50 file:text-violet-700 hover:file:bg-violet-100 cursor-pointer">
                            <div wire:loading wire:target="materialFile" class="text-[10px] text-slate-500 mt-1.5">Mengunggah file...</div>
                            @if($existingFilePath)
                                <span class="text-[10px] text-slate-500 mt-1.5 block">File saat ini: {{ basename($existingFilePath) }}</span>
                            @endif
                            @error('materialFile') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="flex items-center justify-end space-x-3 pt-4 border-t border-slate-100">
                            <button type="button" wire:click="closeMaterialModal" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg shadow-sm transition">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-2 bg-violet-600 hover:bg-violet-700 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                                Simpan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        <!-- ASSIGNMENT MODAL -->
        @if($showAssignmentModal)
            <div class="fixed inset-0 bg-slate-900/50 flex items-center justify-center z-50 p-4">
                <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg border border-slate-200 overflow-hidden animate-in fade-in zoom-in duration-200">
                    <div class="px-6 py-4 border-b border-slate-100 bg-violet-600 text-white flex items-center justify-between">
                        <h3 class="font-bold text-base">{{ $editAssignmentId ? 'Edit Tugas' : 'Tambah Tugas Latihan' }}</h3>
                        <button wire:click="closeAssignmentModal" class="text-white hover:text-violet-100 focus:outline-none">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>

                    <form wire:submit.prevent="saveAssignment" class="p-6 space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Judul Tugas:</label>
                            <input wire:model="assignmentTitle" type="text" class="w-full text-sm rounded-xl border-slate-300 focus:ring-violet-500 focus:border-violet-500 shadow-sm" placeholder="Contoh: Praktik Menggunakan WHERE Clause">
                            @error('assignmentTitle') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nilai Maksimal:</label>
                                <input wire:model="assignmentMaxScore" type="number" class="w-full text-sm rounded-xl border-slate-300 focus:ring-violet-500 focus:border-violet-500 shadow-sm">
                                @error('assignmentMaxScore') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Batas Pengumpulan (Deadline):</label>
                                <input wire:model="assignmentDueDate" type="datetime-local" class="w-full text-sm rounded-xl border-slate-300 focus:ring-violet-500 focus:border-violet-500 shadow-sm">
                                @error('assignmentDueDate') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Deskripsi / Petunjuk Pengerjaan Tugas:</label>
                            <textarea wire:model="assignmentDescription" rows="5" class="w-full text-sm rounded-xl border-slate-300 focus:ring-violet-500 focus:border-violet-500 shadow-sm" placeholder="Tuliskan petunjuk tugas secara rinci bagi murid..."></textarea>
                            @error('assignmentDescription') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="flex items-center justify-end space-x-3 pt-4 border-t border-slate-100">
                            <button type="button" wire:click="closeAssignmentModal" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg shadow-sm transition">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-2 bg-violet-600 hover:bg-violet-700 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                                Simpan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        <!-- ANNOUNCEMENT MODAL -->
        @if($showAnnouncementModal)
            <div class="fixed inset-0 bg-slate-900/50 flex items-center justify-center z-50 p-4">
                <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg border border-slate-200 overflow-hidden animate-in fade-in zoom-in duration-200">
                    <div class="px-6 py-4 border-b border-slate-100 bg-violet-600 text-white flex items-center justify-between">
                        <h3 class="font-bold text-base">{{ $editAnnouncementId ? 'Edit Pengumuman' : 'Buat Pengumuman Baru' }}</h3>
                        <button wire:click="closeAnnouncementModal" class="text-white hover:text-violet-100 focus:outline-none">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>

                    <form wire:submit.prevent="saveAnnouncement" class="p-6 space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Judul Pengumuman:</label>
                            <input wire:model="announcementTitle" type="text" class="w-full text-sm rounded-xl border-slate-300 focus:ring-violet-500 focus:border-violet-500 shadow-sm" placeholder="Contoh: Pengingat: Tugas Modul 2">
                            @error('announcementTitle') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Isi / Konten Pengumuman:</label>
                            <textarea wire:model="announcementContent" rows="6" class="w-full text-sm rounded-xl border-slate-300 focus:ring-violet-500 focus:border-violet-500 shadow-sm" placeholder="Tuliskan detail informasi pengumuman di sini..."></textarea>
                            @error('announcementContent') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="flex items-center justify-end space-x-3 pt-4 border-t border-slate-100">
                            <button type="button" wire:click="closeAnnouncementModal" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg shadow-sm transition">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-2 bg-violet-600 hover:bg-violet-700 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                                Terbitkan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

    </div>
</div>
