<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\Request;

use Illuminate\Support\Str;

class CourseController extends Controller
{
    public function show(Course $course)
    {
        $course->load(['category', 'instructor', 'modules.materials', 'reviews.user']);
        
        $isEnrolled = false;
        if (auth()->check()) {
            $isEnrolled = \App\Models\Enrollment::where('user_id', auth()->id())
                ->where('course_id', $course->id)
                ->exists();
        }
        
        return view('student.courses.show', compact('course', 'isEnrolled'));
    }

    public function enroll(Request $request, Course $course)
    {
        $user = auth()->user();

        // Check if already enrolled
        if (\App\Models\Enrollment::where('user_id', $user->id)->where('course_id', $course->id)->exists()) {
            return back()->with('error', 'Anda sudah terdaftar di kursus ini.');
        }

        // Create enrollment
        $enrollment = \App\Models\Enrollment::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'status' => 'active',
            'payment_status' => 'pending',
            'price' => $course->price,
            'enrolled_at' => now(),
        ]);

        // Create Payment transaction record
        \App\Models\Payment::create([
            'enrollment_id' => $enrollment->id,
            'transaction_id' => 'TXN-' . strtoupper(Str::random(10)),
            'amount' => $course->price,
            'payment_method' => 'Manual Transfer',
            'status' => 'pending',
            'paid_at' => null,
        ]);

        return redirect()->route('student.courses.my')->with('success', 'Berhasil mendaftar di kursus ' . $course->title . '. Silakan lakukan pembayaran dan tunggu konfirmasi Admin.');
    }
}
