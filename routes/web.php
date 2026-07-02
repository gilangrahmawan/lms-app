<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/quick-login/{role}', function ($role) {
    $email = match ($role) {
        'admin' => 'admin@lms.com',
        'guru' => 'guru@lms.com',
        'murid' => 'murid@lms.com',
        default => null,
    };
    
    if ($email) {
        $user = \App\Models\User::where('email', $email)->first();
        if ($user) {
            auth()->login($user);
        }
    }
    
    return redirect('/dashboard');
})->name('quick-login');

Route::get('/logout', function () {
    auth()->logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect()->route('login');
})->name('get-logout');

Route::get('/dashboard', function () {
    $user = auth()->user();
    if ($user->hasRole('admin')) {
        return redirect()->route('admin.dashboard');
    } elseif ($user->hasRole('guru')) {
        return redirect()->route('guru.dashboard');
    } elseif ($user->hasRole('murid')) {
        return redirect()->route('student.dashboard');
    }
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    
    // User / Student Routes (Available for all authenticated users to view catalog)
    \Livewire\Volt\Volt::route('/courses', 'student.katalog-kursus')->name('student.courses.catalog');
    
    // Course Details and Enrollment
    Route::get('/courses/{course}', [App\Http\Controllers\Student\CourseController::class, 'show'])->name('student.courses.show');
    Route::post('/courses/{course}/enroll', [App\Http\Controllers\Student\CourseController::class, 'enroll'])->name('student.courses.enroll');
    
    // Course Learn Page (Accessible for Murid, Admin, and Instructor)
    \Livewire\Volt\Volt::route('/courses/{course}/learn', 'student.course-learn')->name('student.courses.learn');
});

// Murid specific routes (like enrolled courses)
Route::middleware(['auth', 'role:murid'])->group(function () {
    \Livewire\Volt\Volt::route('/student/dashboard', 'student.dashboard')->name('student.dashboard');
    \Livewire\Volt\Volt::route('/my-courses', 'student.my-courses')->name('student.courses.my');
});

// Halaman khusus yang HANYA bisa diakses oleh role 'guru'
Route::middleware(['auth', 'role:guru'])->group(function () {
    \Livewire\Volt\Volt::route('/guru/dashboard', 'guru.dashboard')->name('guru.dashboard');
    \Livewire\Volt\Volt::route('/guru/courses', 'guru.course-index')->name('guru.courses.index');
    \Livewire\Volt\Volt::route('/guru/courses/{course}/manage', 'guru.course-manage')->name('guru.courses.manage');
    \Livewire\Volt\Volt::route('/guru/submissions/{submission}/grade', 'guru.grade-submission')->name('guru.submissions.grade');
});

// Halaman khusus yang HANYA bisa diakses oleh role 'admin'
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/dashboard', [UserController::class, 'dashboard'])->name('admin.dashboard');
    Route::get('/admin/users', [UserController::class, 'index'])->name('admin.users.index');
    Route::get('/admin/users/{user}/edit', [UserController::class, 'edit'])->name('admin.users.edit');
    Route::patch('/admin/users/{user}', [UserController::class, 'update'])->name('admin.users.update');
    Route::patch('/admin/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('admin.users.toggleActive');
    Route::delete('/admin/users/{user}', [UserController::class, 'destroy'])->name('admin.users.destroy');
    
    \Livewire\Volt\Volt::route('/admin/courses', 'admin.course-index')->name('admin.courses.index');
    \Livewire\Volt\Volt::route('/admin/payments', 'admin.payment-index')->name('admin.payments.index');
});

require __DIR__.'/auth.php';
