<?php

use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;

new #[Layout('layouts.admin')] class extends Component
{
    #[Url]
    public string $role = 'admin';

    public string $search = '';

    // Form Fields
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';
    public string $phone = '';
    public string $gender = '';
    public string $address = '';
    public string $bio = '';

    // Guru-specific Fields
    public string $specialty = '';
    public string $experience_years = '';
    public string $education = '';
    public string $education_major = '';
    public string $education_institution = '';
    public string $salary = '';

    // Murid-specific Fields
    public string $student_id_number = '';
    public string $birth_place = '';
    public string $birth_date = '';
    public string $parent_name = '';
    public string $parent_phone = '';
    public string $school_name = '';

    // Modal State
    public bool $showModal = false;
    public bool $isEditMode = false;
    public ?int $editingUserId = null;

    /**
     * Reset search saat role berubah.
     */
    public function updatingRole(): void
    {
        $this->search = '';
        $this->closeModal();
    }

    /**
     * Buka modal untuk membuat user baru.
     */
    public function openCreateModal(): void
    {
        $this->resetFields();
        $this->isEditMode = false;
        $this->editingUserId = null;
        $this->showModal = true;
    }

    /**
     * Buka modal untuk mengedit user.
     */
    public function openEditModal(int $userId): void
    {
        $this->resetFields();
        $user = User::findOrFail($userId);
        $this->editingUserId = $user->id;
        $this->isEditMode = true;

        $this->name = $user->name ?? '';
        $this->email = $user->email ?? '';
        $this->phone = $user->phone ?? '';
        $this->gender = $user->gender ?? '';
        $this->address = $user->address ?? '';
        $this->bio = $user->bio ?? '';

        // Guru fields
        $this->specialty = $user->specialty ?? '';
        $this->experience_years = $user->experience_years !== null ? (string)$user->experience_years : '';
        $this->education = $user->education ?? '';
        $this->education_major = $user->education_major ?? '';
        $this->education_institution = $user->education_institution ?? '';
        $this->salary = $user->salary !== null ? (string)floatval($user->salary) : '';

        // Murid fields
        $this->student_id_number = $user->student_id_number ?? '';
        $this->birth_place = $user->birth_place ?? '';
        $this->birth_date = $user->birth_date ?? '';
        $this->parent_name = $user->parent_name ?? '';
        $this->parent_phone = $user->parent_phone ?? '';
        $this->school_name = $user->school_name ?? '';

        $this->showModal = true;
    }

    /**
     * Tutup modal dan reset form.
     */
    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetFields();
    }

    /**
     * Reset semua form input dan validasi.
     */
    public function resetFields(): void
    {
        $this->name = '';
        $this->email = '';
        $this->password = '';
        $this->password_confirmation = '';
        $this->phone = '';
        $this->gender = '';
        $this->address = '';
        $this->bio = '';

        $this->specialty = '';
        $this->experience_years = '';
        $this->education = '';
        $this->education_major = '';
        $this->education_institution = '';
        $this->salary = '';

        $this->student_id_number = '';
        $this->birth_place = '';
        $this->birth_date = '';
        $this->parent_name = '';
        $this->parent_phone = '';
        $this->school_name = '';

        $this->resetValidation();
    }

    /**
     * Simpan user (tambah atau edit).
     */
    public function saveUser(): void
    {
        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . ($this->editingUserId ?? 'NULL'),
            'phone' => 'nullable|string|max:20',
            'gender' => 'nullable|in:Laki-laki,Perempuan',
            'address' => 'nullable|string',
            'bio' => 'nullable|string',
        ];

        if ($this->isEditMode) {
            $rules['password'] = 'nullable|string|min:8|confirmed';
        } else {
            $rules['password'] = 'required|string|min:8|confirmed';
        }

        if ($this->role === 'guru') {
            $rules['specialty'] = 'nullable|string|max:255';
            $rules['experience_years'] = 'nullable|integer|min:0';
            $rules['education'] = 'nullable|string|max:255';
            $rules['education_major'] = 'nullable|string|max:255';
            $rules['education_institution'] = 'nullable|string|max:255';
            $rules['salary'] = 'nullable|numeric|min:0';
        } elseif ($this->role === 'murid') {
            $rules['student_id_number'] = 'nullable|string|max:50';
            $rules['birth_place'] = 'nullable|string|max:255';
            $rules['birth_date'] = 'nullable|date';
            $rules['parent_name'] = 'nullable|string|max:255';
            $rules['parent_phone'] = 'nullable|string|max:20';
            $rules['school_name'] = 'nullable|string|max:255';
        }

        $this->validate($rules);

        // Menyiapkan data untuk database
        $data = [
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone ?: null,
            'gender' => $this->gender ?: null,
            'address' => $this->address ?: null,
            'bio' => $this->bio ?: null,
        ];

        if ($this->password) {
            $data['password'] = bcrypt($this->password);
        }

        if ($this->role === 'guru') {
            $data['specialty'] = $this->specialty ?: null;
            $data['experience_years'] = $this->experience_years !== '' ? intval($this->experience_years) : null;
            $data['education'] = $this->education ?: null;
            $data['education_major'] = $this->education_major ?: null;
            $data['education_institution'] = $this->education_institution ?: null;
            $data['salary'] = $this->salary !== '' ? floatval($this->salary) : null;

            // Pastikan data murid kosong
            $data['student_id_number'] = null;
            $data['birth_place'] = null;
            $data['birth_date'] = null;
            $data['parent_name'] = null;
            $data['parent_phone'] = null;
            $data['school_name'] = null;
        } elseif ($this->role === 'murid') {
            $data['student_id_number'] = $this->student_id_number ?: null;
            $data['birth_place'] = $this->birth_place ?: null;
            $data['birth_date'] = $this->birth_date ?: null;
            $data['parent_name'] = $this->parent_name ?: null;
            $data['parent_phone'] = $this->parent_phone ?: null;
            $data['school_name'] = $this->school_name ?: null;

            // Pastikan data guru kosong
            $data['specialty'] = null;
            $data['experience_years'] = null;
            $data['education'] = null;
            $data['education_major'] = null;
            $data['education_institution'] = null;
            $data['salary'] = null;
        } else {
            // Admin role - kosongkan data guru & murid
            $data['specialty'] = null;
            $data['experience_years'] = null;
            $data['education'] = null;
            $data['education_major'] = null;
            $data['education_institution'] = null;
            $data['salary'] = null;
            $data['student_id_number'] = null;
            $data['birth_place'] = null;
            $data['birth_date'] = null;
            $data['parent_name'] = null;
            $data['parent_phone'] = null;
            $data['school_name'] = null;
        }

        if ($this->isEditMode && $this->editingUserId) {
            $user = User::findOrFail($this->editingUserId);
            $user->update($data);
            $user->syncRoles([$this->role]);
            session()->flash('success', 'Pengguna "' . $user->name . '" berhasil diperbarui.');
        } else {
            $data['active'] = true;
            $user = User::create($data);
            $user->syncRoles([$this->role]);
            session()->flash('success', 'Pengguna "' . $user->name . '" berhasil ditambahkan.');
        }

        $this->closeModal();
    }

    /**
     * Toggle status aktif/nonaktif pengguna.
     */
    public function toggleActive(int $userId): void
    {
        $user = User::findOrFail($userId);

        // Cegah admin menonaktifkan dirinya sendiri
        if ($user->id === auth()->id()) {
            session()->flash('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
            return;
        }

        $user->update(['active' => !$user->active]);

        $status = $user->active ? 'diaktifkan' : 'dinonaktifkan';
        session()->flash('success', 'Pengguna "' . $user->name . '" berhasil ' . $status . '.');
    }

    /**
     * Hapus pengguna berdasarkan ID.
     */
    public function deleteUser(int $userId): void
    {
        $user = User::findOrFail($userId);

        // Cegah admin menghapus dirinya sendiri
        if ($user->id === auth()->id()) {
            session()->flash('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
            return;
        }

        $userName = $user->name;
        $user->delete();
        session()->flash('success', 'Pengguna "' . $userName . '" berhasil dihapus.');
    }

    public function with(): array
    {
        $validRoles = ['admin', 'guru', 'murid'];

        if (!in_array($this->role, $validRoles)) {
            $this->role = 'admin';
        }

        $users = User::with('roles')
            ->role($this->role)
            ->when($this->search, fn ($q) =>
                $q->where(fn ($sub) =>
                    $sub->where('name', 'like', '%' . $this->search . '%')
                        ->orWhere('email', 'like', '%' . $this->search . '%')
                )
            )
            ->latest()
            ->get();

        $roleConfig = [
            'admin' => [
                'label'  => 'Admin',
                'color'  => 'purple',
                'icon'   => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
            ],
            'guru'  => [
                'label'  => 'Guru',
                'color'  => 'blue',
                'icon'   => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
            ],
            'murid' => [
                'label'  => 'Murid',
                'color'  => 'indigo',
                'icon'   => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
            ],
        ];

        return [
            'users'  => $users,
            'config' => $roleConfig[$this->role],
        ];
    }
}
?>

<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

        {{-- Flash Messages --}}
        @if (session()->has('success'))
            <div class="flex items-center gap-3 mb-6 p-4 rounded-lg bg-green-50 border border-green-200 text-green-800 text-sm">
                <svg class="w-5 h-5 flex-shrink-0 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                {{ session('success') }}
            </div>
        @endif
        @if (session()->has('error'))
            <div class="flex items-center gap-3 mb-6 p-4 rounded-lg bg-red-50 border border-red-200 text-red-800 text-sm">
                <svg class="w-5 h-5 flex-shrink-0 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                {{ session('error') }}
            </div>
        @endif

        @php
            $colorMap = [
                'purple' => [
                    'light'  => 'bg-purple-50',
                    'text'   => 'text-purple-700',
                    'ring'   => 'focus:ring-purple-500 focus:border-purple-500',
                    'badge'  => 'bg-purple-100 text-purple-700',
                    'avatar' => 'bg-purple-100 text-purple-700',
                ],
                'blue' => [
                    'light'  => 'bg-blue-50',
                    'text'   => 'text-blue-700',
                    'ring'   => 'focus:ring-blue-500 focus:border-blue-500',
                    'badge'  => 'bg-blue-100 text-blue-700',
                    'avatar' => 'bg-blue-100 text-blue-700',
                ],
                'indigo' => [
                    'light'  => 'bg-indigo-50',
                    'text'   => 'text-indigo-700',
                    'ring'   => 'focus:ring-indigo-500 focus:border-indigo-500',
                    'badge'  => 'bg-indigo-100 text-indigo-700',
                    'avatar' => 'bg-indigo-100 text-indigo-700',
                ],
            ];
            $col = $colorMap[$config['color']];
        @endphp

        <div class="bg-white overflow-hidden shadow-sm sm:rounded-xl border border-gray-100">

            {{-- Card Header --}}
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between p-5 border-b border-gray-100 gap-4">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-lg {{ $col['light'] }}">
                        <svg class="w-6 h-6 {{ $col['text'] }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $config['icon'] }}"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-gray-800">Daftar {{ $config['label'] }}</h2>
                        <p class="text-xs text-gray-500">
                            Total: <span class="font-medium {{ $col['text'] }}">{{ $users->count() }}</span> pengguna
                        </p>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row items-center gap-3 w-full sm:w-auto">
                    {{-- Search --}}
                    <div class="w-full sm:w-64 relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </div>
                        <input
                            wire:model.live.debounce.300ms="search"
                            type="text"
                            placeholder="Cari nama atau email..."
                            class="block w-full pl-9 pr-3 py-2 text-sm border border-gray-300 rounded-lg bg-white placeholder-gray-400 focus:outline-none {{ $col['ring'] }} transition duration-150"
                        >
                    </div>

                    {{-- Tambah Button --}}
                    <button
                        wire:click="openCreateModal"
                        title="Tambah {{ $config['label'] }}"
                        class="inline-flex items-center justify-center w-9 h-9 border border-transparent text-sm font-semibold rounded-lg text-white shadow-sm transition-colors duration-150 {{ $config['color'] === 'purple' ? 'bg-purple-600 hover:bg-purple-700 focus:ring-purple-500' : ($config['color'] === 'blue' ? 'bg-blue-600 hover:bg-blue-700 focus:ring-blue-500' : 'bg-indigo-600 hover:bg-indigo-700 focus:ring-indigo-500') }} focus:outline-none focus:ring-2 focus:ring-offset-1"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Table --}}
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider w-10">#</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Nama &amp; Email</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Role</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Terdaftar</th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100">
                        @forelse ($users as $index => $user)
                            <tr class="hover:bg-gray-50 transition-colors duration-150">

                                {{-- No --}}
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-400">
                                    {{ $index + 1 }}
                                </td>

                                {{-- Nama & Email --}}
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center gap-3">
                                        <div class="flex-shrink-0 h-9 w-9 rounded-full {{ $col['avatar'] }} flex items-center justify-center font-bold text-sm">
                                            {{ strtoupper(substr($user->name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <div class="text-sm font-medium text-gray-900">{{ $user->name }}</div>
                                            <div class="text-xs text-gray-500">{{ $user->email }}</div>
                                            
                                            @if ($role === 'guru')
                                                <div class="text-xs text-gray-400 mt-1 flex flex-col gap-0.5">
                                                    @if($user->specialty || $user->education || $user->education_major)
                                                        <div>
                                                            @if($user->specialty)
                                                                <span class="bg-blue-50 text-blue-700 px-1.5 py-0.5 rounded text-[10px] font-semibold border border-blue-100 mr-1">{{ $user->specialty }}</span>
                                                            @endif
                                                            <span>{{ $user->education }} {{ $user->education_major }} @if($user->education_institution) ({{ $user->education_institution }}) @endif</span>
                                                        </div>
                                                    @endif
                                                    @if($user->salary)
                                                        <span class="text-green-600 font-semibold text-[11px]">Gaji: Rp {{ number_format($user->salary, 0, ',', '.') }}</span>
                                                    @endif
                                                    @if($user->address)
                                                        <span class="text-[10px] text-gray-400 block max-w-xs truncate" title="{{ $user->address }}">Alamat: {{ $user->address }}</span>
                                                    @endif
                                                </div>
                                            @elseif ($role === 'murid')
                                                <div class="text-xs text-gray-400 mt-1 flex flex-col gap-0.5">
                                                    @if($user->student_id_number || $user->school_name)
                                                        <div>
                                                            @if($user->student_id_number)
                                                                <span class="bg-indigo-50 text-indigo-700 px-1.5 py-0.5 rounded text-[10px] font-semibold border border-indigo-100 mr-1">NIS: {{ $user->student_id_number }}</span>
                                                            @endif
                                                            @if($user->school_name)
                                                                <span>Asal: {{ $user->school_name }}</span>
                                                            @endif
                                                        </div>
                                                    @endif
                                                    @if($user->birth_place || $user->birth_date)
                                                        <span class="text-[10px] text-gray-400">Lahir: {{ $user->birth_place ?? '-' }}, {{ $user->birth_date ? \Carbon\Carbon::parse($user->birth_date)->format('d M Y') : '-' }}</span>
                                                    @endif
                                                    @if($user->parent_name)
                                                        <span class="text-[10px] text-gray-400">Orang Tua: {{ $user->parent_name }} @if($user->parent_phone) ({{ $user->parent_phone }}) @endif</span>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                {{-- Status --}}
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if ($user->active)
                                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium bg-green-100 text-green-800">
                                            <svg class="w-1.5 h-1.5 fill-green-500" viewBox="0 0 6 6"><circle cx="3" cy="3" r="3"/></svg>
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium bg-red-100 text-red-800">
                                            <svg class="w-1.5 h-1.5 fill-red-500" viewBox="0 0 6 6"><circle cx="3" cy="3" r="3"/></svg>
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>

                                {{-- Role Badge --}}
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $col['badge'] }}">
                                        {{ $config['label'] }}
                                    </span>
                                </td>

                                {{-- Terdaftar --}}
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ $user->created_at->format('d M Y') }}
                                </td>

                                {{-- Aksi --}}
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <div class="flex items-center justify-end gap-1.5">

                                        {{-- Edit --}}
                                        <button
                                            wire:click="openEditModal({{ $user->id }})"
                                            title="Edit pengguna"
                                            class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-white bg-indigo-500 hover:bg-indigo-600 focus:outline-none focus:ring-2 focus:ring-offset-1 focus:ring-indigo-400 transition-colors duration-150"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </button>

                                        {{-- Toggle Aktif / Nonaktif --}}
                                        <button
                                            wire:click="toggleActive({{ $user->id }})"
                                            wire:confirm="Yakin ingin {{ $user->active ? 'menonaktifkan' : 'mengaktifkan' }} pengguna '{{ addslashes($user->name) }}'?"
                                            title="{{ $user->active ? 'Nonaktifkan' : 'Aktifkan' }} pengguna"
                                            class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-white {{ $user->active ? 'bg-yellow-500 hover:bg-yellow-600 focus:ring-yellow-400' : 'bg-green-500 hover:bg-green-600 focus:ring-green-400' }} focus:outline-none focus:ring-2 focus:ring-offset-1 transition-colors duration-150"
                                        >
                                            @if ($user->active)
                                                {{-- Nonaktifkan: icon ban/slash circle --}}
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                                                </svg>
                                            @else
                                                {{-- Aktifkan: icon check circle --}}
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                </svg>
                                            @endif
                                        </button>

                                        {{-- Hapus --}}
                                        <button
                                            wire:click="deleteUser({{ $user->id }})"
                                            wire:confirm="Yakin ingin menghapus pengguna '{{ addslashes($user->name) }}'? Tindakan ini tidak dapat dibatalkan."
                                            title="Hapus pengguna"
                                            class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-white bg-red-600 hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-1 focus:ring-red-500 transition-colors duration-150"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </button>

                                    </div>
                                </td>
                            </tr>

                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-14 text-center">
                                    <div class="flex flex-col items-center gap-2 text-gray-400">
                                        <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="{{ $config['icon'] }}"/>
                                        </svg>
                                        <p class="text-sm">Tidak ada {{ strtolower($config['label']) }} yang ditemukan.</p>
                                        @if ($search)
                                            <p class="text-xs">Coba kata kunci lain.</p>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        </div>
    </div>

    {{-- Modal Tambah / Edit User --}}
    @if ($showModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <!-- Background backdrop -->
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" wire:click="closeModal"></div>

                <!-- Center elements -->
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <!-- Modal panel -->
                <div class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-4xl sm:w-full border border-gray-100">
                    <form wire:submit.prevent="saveUser">
                        <!-- Header -->
                        <div class="bg-gray-50 px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                            <h3 class="text-lg font-semibold text-gray-800" id="modal-title">
                                {{ $isEditMode ? 'Ubah' : 'Tambah' }} Data {{ $config['label'] }}
                            </h3>
                            <button type="button" wire:click="closeModal" class="text-gray-400 hover:text-gray-500 focus:outline-none p-1.5 hover:bg-gray-100 rounded-lg transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <!-- Body -->
                        <div class="bg-white px-6 py-6 space-y-6 max-h-[70vh] overflow-y-auto">
                            <!-- Alert error validation -->
                            @if ($errors->any())
                                <div class="p-4 rounded-lg bg-red-50 border border-red-200 text-red-800 text-sm">
                                    <div class="font-semibold mb-1">Terdapat kesalahan pengisian form:</div>
                                    <ul class="list-disc list-inside space-y-0.5">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <!-- Section 1: Informasi Login & Akun -->
                            <div>
                                <h4 class="text-xs font-bold uppercase tracking-wider text-gray-400 border-b border-gray-100 pb-1.5 mb-4">Informasi Akun Utama</h4>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">Nama Lengkap <span class="text-red-500">*</span></label>
                                        <input type="text" wire:model="name" class="w-full text-sm rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500" required placeholder="Nama Lengkap">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">Email <span class="text-red-500">*</span></label>
                                        <input type="email" wire:model="email" class="w-full text-sm rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500" required placeholder="email@contoh.com">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">Password @if(!$isEditMode)<span class="text-red-500">*</span>@endif</label>
                                        <input type="password" wire:model="password" class="w-full text-sm rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500" placeholder="{{ $isEditMode ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter' }}" @if(!$isEditMode) required @endif>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">Konfirmasi Password @if(!$isEditMode)<span class="text-red-500">*</span>@endif</label>
                                        <input type="password" wire:model="password_confirmation" class="w-full text-sm rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500" placeholder="Ketik ulang password" @if(!$isEditMode) required @endif>
                                    </div>
                                </div>
                            </div>

                            <!-- Section 2: Profil Umum -->
                            <div>
                                <h4 class="text-xs font-bold uppercase tracking-wider text-gray-400 border-b border-gray-100 pb-1.5 mb-4">Profil & Kontak</h4>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">No. Telepon / WhatsApp</label>
                                        <input type="text" wire:model="phone" class="w-full text-sm rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500" placeholder="Contoh: 08123456789">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">Jenis Kelamin</label>
                                        <select wire:model="gender" class="w-full text-sm rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500">
                                            <option value="">Pilih Jenis Kelamin</option>
                                            <option value="Laki-laki">Laki-laki</option>
                                            <option value="Perempuan">Perempuan</option>
                                        </select>
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">Alamat</label>
                                        <textarea wire:model="address" rows="2" class="w-full text-sm rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500" placeholder="Alamat lengkap tempat tinggal..."></textarea>
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">Bio Singkat</label>
                                        <textarea wire:model="bio" rows="2" class="w-full text-sm rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500" placeholder="Tulis bio singkat atau deskripsi profil..."></textarea>
                                    </div>
                                </div>
                            </div>

                            <!-- Section 3: Data Khusus GURU -->
                            @if ($role === 'guru')
                                <div>
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-blue-500 border-b border-blue-100 pb-1.5 mb-4">Informasi Akademis & Gaji Guru</h4>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-blue-50/30 p-4 rounded-xl border border-blue-100">
                                        <div>
                                            <label class="block text-xs font-semibold text-blue-900 mb-1">Spesialisasi / Bidang Studi</label>
                                            <input type="text" wire:model="specialty" class="w-full text-sm rounded-lg border-gray-300 focus:ring-blue-500 focus:border-blue-500" placeholder="Contoh: Matematika SMA, Web Development">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-blue-900 mb-1">Pengalaman Mengajar (Tahun)</label>
                                            <input type="number" wire:model="experience_years" class="w-full text-sm rounded-lg border-gray-300 focus:ring-blue-500 focus:border-blue-500" min="0" placeholder="Contoh: 5">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-blue-900 mb-1">Pendidikan Terakhir</label>
                                            <select wire:model="education" class="w-full text-sm rounded-lg border-gray-300 focus:ring-blue-500 focus:border-blue-500">
                                                <option value="">Pilih Pendidikan Terakhir</option>
                                                <option value="D3">Diploma (D3)</option>
                                                <option value="S1">Sarjana (S1)</option>
                                                <option value="S2">Magister (S2)</option>
                                                <option value="S3">Doktor (S3)</option>
                                                <option value="Lainnya">Lainnya</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-blue-900 mb-1">Gaji Pokok Bulanan (IDR)</label>
                                            <input type="number" wire:model="salary" class="w-full text-sm rounded-lg border-gray-300 focus:ring-blue-500 focus:border-blue-500" min="0" placeholder="Contoh: 5000000">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-blue-900 mb-1">Jurusan / Program Studi</label>
                                            <input type="text" wire:model="education_major" class="w-full text-sm rounded-lg border-gray-300 focus:ring-blue-500 focus:border-blue-500" placeholder="Contoh: Pendidikan Matematika, Sastra Inggris">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-blue-900 mb-1">Universitas / Institusi Pendidikan</label>
                                            <input type="text" wire:model="education_institution" class="w-full text-sm rounded-lg border-gray-300 focus:ring-blue-500 focus:border-blue-500" placeholder="Contoh: Universitas Indonesia">
                                        </div>
                                    </div>
                                </div>
                            @endif

                            <!-- Section 4: Data Khusus MURID -->
                            @if ($role === 'murid')
                                <div>
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-indigo-500 border-b border-indigo-100 pb-1.5 mb-4">Informasi Lengkap Murid & Orang Tua</h4>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-indigo-50/30 p-4 rounded-xl border border-indigo-100">
                                        <div>
                                            <label class="block text-xs font-semibold text-indigo-900 mb-1">Nomor Induk Murid (NIS/NISN)</label>
                                            <input type="text" wire:model="student_id_number" class="w-full text-sm rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500" placeholder="Contoh: 20260001">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-indigo-900 mb-1">Asal Sekolah / Instansi</label>
                                            <input type="text" wire:model="school_name" class="w-full text-sm rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500" placeholder="Contoh: SMA Negeri 1 Jakarta">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-indigo-900 mb-1">Tempat Lahir</label>
                                            <input type="text" wire:model="birth_place" class="w-full text-sm rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500" placeholder="Contoh: Jakarta">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-indigo-900 mb-1">Tanggal Lahir</label>
                                            <input type="date" wire:model="birth_date" class="w-full text-sm rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-indigo-900 mb-1">Nama Orang Tua / Wali</label>
                                            <input type="text" wire:model="parent_name" class="w-full text-sm rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500" placeholder="Nama ayah / ibu / wali">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-indigo-900 mb-1">No. Telp Orang Tua / Wali</label>
                                            <input type="text" wire:model="parent_phone" class="w-full text-sm rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500" placeholder="Contoh: 08129876543">
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- Footer -->
                        <div class="bg-gray-50 px-6 py-4 border-t border-gray-100 flex items-center justify-between">
                            <button type="button" wire:click="closeModal" class="inline-flex items-center px-4 py-2 border border-gray-300 bg-white text-sm font-medium rounded-lg text-gray-700 hover:bg-gray-50 transition-colors duration-150">
                                Batal
                            </button>
                            <button type="submit" class="inline-flex items-center px-4 py-2 text-sm font-semibold rounded-lg text-white shadow-sm transition-colors duration-150 {{ $config['color'] === 'purple' ? 'bg-purple-600 hover:bg-purple-700' : ($config['color'] === 'blue' ? 'bg-blue-600 hover:bg-blue-700' : 'bg-indigo-600 hover:bg-indigo-700') }}">
                                {{ $isEditMode ? 'Simpan Perubahan' : 'Simpan Pengguna' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
