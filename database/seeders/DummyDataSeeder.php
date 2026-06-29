<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Category;
use App\Models\Course;
use App\Models\Module;
use App\Models\Material;
use App\Models\Assignment;
use App\Models\Enrollment;
use App\Models\Payment;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DummyDataSeeder extends Seeder
{
    public function run(): void
    {
        $faker = \Faker\Factory::create('id_ID');

        // 1. Create Categories
        $categories = [];
        $categoryNames = [
            'Web Development' => 'Belajar pemrograman web modern dengan PHP, Javascript, Laravel, React, dan lainnya.',
            'Mobile Development' => 'Membangun aplikasi mobile cross-platform menggunakan Flutter, React Native, atau Kotlin.',
            'Data Science & AI' => 'Eksplorasi data, analisis statistik, machine learning, dan kecerdasan buatan.',
            'Digital Marketing' => 'Strategi pemasaran digital, SEO, SEM, social media management, dan copywriting.',
            'UI/UX Design' => 'Desain antarmuka pengguna dan pengalaman pengguna menggunakan Figma, prototyping, dan user testing.'
        ];

        foreach ($categoryNames as $name => $desc) {
            $categories[] = Category::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'description' => $desc, 'is_active' => true]
            );
        }

        // 2. Create 50 Guru (Teachers)
        $gurus = [];
        $specialties = ['Matematika', 'Web Dev', 'Data Science', 'Figma Design', 'Digital Marketing', 'Mobile Flutter', 'Copywriting', 'SEO Expert', 'Cyber Security', 'Machine Learning'];
        $degrees = ['S1', 'S2', 'S3'];
        $institutions = ['Universitas Indonesia', 'Institut Teknologi Bandung', 'Universitas Gadjah Mada', 'Universitas Airlangga', 'Universitas Negeri Jakarta', 'Universitas Brawijaya', 'Binus University'];
        $majors = ['Teknik Informatika', 'Pendidikan Matematika', 'Sistem Informasi', 'Desain Komunikasi Visual', 'Manajemen Bisnis', 'Statistika', 'Ilmu Komputer'];

        for ($i = 1; $i <= 50; $i++) {
            $name = $faker->name;
            $email = 'guru' . $i . '@lms.com';
            $gender = $faker->randomElement(['Laki-laki', 'Perempuan']);
            
            $guru = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make('password'),
                    'phone' => '08' . $faker->numerify('#########'),
                    'gender' => $gender,
                    'address' => $faker->address,
                    'bio' => 'Dosen/Guru berpengalaman mengajar ' . $faker->randomElement($specialties) . '.',
                    'specialty' => $faker->randomElement($specialties),
                    'experience_years' => $faker->numberBetween(1, 15),
                    'education' => $faker->randomElement($degrees),
                    'education_major' => $faker->randomElement($majors),
                    'education_institution' => $faker->randomElement($institutions),
                    'salary' => $faker->numberBetween(4, 15) * 1000000,
                    'active' => true,
                ]
            );
            $guru->syncRoles(['guru']);
            $gurus[] = $guru;
        }

        // 3. Create 50 Murid (Students)
        $murids = [];
        $schools = ['SMA Negeri 1 Jakarta', 'SMA Negeri 3 Bandung', 'SMK Negeri 2 Surabaya', 'SMA Kristen 1 Jakarta', 'SMA Labschool Jakarta', 'MAN 2 Jakarta', 'SMA Al-Azhar'];
        
        for ($i = 1; $i <= 50; $i++) {
            $name = $faker->name;
            $email = 'murid' . $i . '@lms.com';
            $gender = $faker->randomElement(['Laki-laki', 'Perempuan']);
            
            $murid = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make('password'),
                    'phone' => '08' . $faker->numerify('#########'),
                    'gender' => $gender,
                    'address' => $faker->address,
                    'bio' => 'Siswa yang antusias belajar hal baru.',
                    'student_id_number' => $faker->numerify('2026####'),
                    'birth_place' => $faker->city,
                    'birth_date' => $faker->date('Y-m-d', '2012-12-31'),
                    'parent_name' => $faker->name('male'),
                    'parent_phone' => '08' . $faker->numerify('#########'),
                    'school_name' => $faker->randomElement($schools),
                    'active' => true,
                ]
            );
            $murid->syncRoles(['murid']);
            $murids[] = $murid;
        }

        // 4. Create 10 Courses (Kursus)
        $courses = [];
        $courseTitles = [
            'Dasar-Dasar HTML & CSS untuk Pemula',
            'Javascript Modern ES6 & OOP',
            'Membangun REST API dengan Laravel 11',
            'Dasar Desain UI/UX Menggunakan Figma',
            'Analisis Data Eksploratif Menggunakan Python',
            'Flutter & Dart: Membuat Aplikasi Mobile Android & iOS',
            'Pengantar Machine Learning dengan Scikit-Learn',
            'Copywriting A-Z: Cara Menulis Iklan Menjual',
            'Dasar SEO: Tingkatkan Traffic Website Anda',
            'Keamanan Siber Dasar untuk Pengguna Internet'
        ];

        $courseDescriptions = [
            'Belajar cara membuat struktur halaman web dengan HTML dan mempercantiknya dengan CSS dari nol.',
            'Kuasai bahasa pemrograman terpopuler di dunia. Mulai dari variabel, function, class, hingga asinkronus.',
            'Langkah demi langkah merancang, membuat database, mengamankan rute, dan menguji REST API menggunakan Laravel.',
            'Panduan lengkap merancang mockup aplikasi, riset pengguna, wireframing, dan membuat animasi prototype di Figma.',
            'Panduan praktis memuat, membersihkan, menganalisis, dan memvisualisasikan data menggunakan Pandas & Seaborn.',
            'Membangun aplikasi mobile tangguh dengan satu basis kode (Dart) menggunakan Flutter Framework.',
            'Belajar teori dasar Machine Learning dan praktik langsung membuat model prediksi klasifikasi dan regresi.',
            'Belajar formula menulis teks promosi yang menarik perhatian calon pembeli dan meningkatkan penjualan bisnis.',
            'Strategi optimasi halaman web agar masuk halaman pertama Google tanpa iklan berbayar.',
            'Memahami ancaman siber, mengenali serangan phishing, dan cara mengamankan data pribadi digital Anda.'
        ];

        for ($i = 0; $i < 10; $i++) {
            $title = $courseTitles[$i];
            $author = $faker->randomElement($gurus);
            $category = $faker->randomElement($categories);

            $course = Course::firstOrCreate(
                ['slug' => Str::slug($title)],
                [
                    'user_id' => $author->id,
                    'category_id' => $category->id,
                    'title' => $title,
                    'description' => $courseDescriptions[$i],
                    'price' => $faker->randomElement([50000, 100000, 150000, 200000, 250000]),
                    'is_published' => true
                ]
            );

            // Create modules for this course
            for ($m = 1; $m <= 3; $m++) {
                $module = Module::create([
                    'course_id' => $course->id,
                    'title' => 'Modul ' . $m . ': ' . $faker->sentence(3),
                    'description' => 'Penjelasan materi modul ' . $m . ' mencakup topik bahasan utama.',
                    'order' => $m,
                    'is_published' => true
                ]);

                // Create materials for module
                for ($mat = 1; $mat <= 2; $mat++) {
                    Material::create([
                        'module_id' => $module->id,
                        'title' => 'Materi ' . $mat . ': ' . $faker->sentence(4),
                        'type' => $faker->randomElement(['text', 'video', 'document']),
                        'content' => 'Ini adalah konten materi pelajaran yang menjelaskan secara detail mengenai submateri ke-' . $mat . '.',
                        'file_path' => $faker->randomElement([null, 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerEscapes.mp4']),
                        'is_published' => true,
                        'order' => $mat
                    ]);
                }

                // Create 1 assignment for module
                Assignment::create([
                    'course_id' => $course->id,
                    'module_id' => $module->id,
                    'title' => 'Tugas Modul ' . $m,
                    'description' => 'Silakan kerjakan tugas praktikum sesuai panduan modul ' . $m . ' ini dan kumpulkan tangkapan layar hasilnya.',
                    'due_date' => now()->addDays(7),
                    'max_score' => 100,
                    'is_published' => true
                ]);
            }

            $courses[] = $course;
        }

        // 5. Enroll murid to courses
        // Each murid joins 1 to 3 random courses
        foreach ($murids as $murid) {
            $joinedCourses = $faker->randomElements($courses, $faker->numberBetween(1, 3));
            
            foreach ($joinedCourses as $course) {
                // Check if already enrolled
                if (Enrollment::where('user_id', $murid->id)->where('course_id', $course->id)->exists()) {
                    continue;
                }

                // Determine enrollment status and payment status randomly
                // 70% Paid (completed), 20% Pending with Upload, 10% Pending without upload
                $rand = $faker->numberBetween(1, 10);
                
                if ($rand <= 7) {
                    // Paid
                    $enrollmentStatus = 'active';
                    $paymentStatus = 'completed';
                    $paymentState = 'completed';
                    $proofPath = 'proofs/receipt_sample_1782769315481.png';
                    $paidAt = now()->subDays($faker->numberBetween(1, 10));
                } elseif ($rand <= 9) {
                    // Pending with proof upload
                    $enrollmentStatus = 'active';
                    $paymentStatus = 'pending';
                    $paymentState = 'pending';
                    $proofPath = 'proofs/receipt_sample_1782769315481.png';
                    $paidAt = null;
                } else {
                    // Pending without proof
                    $enrollmentStatus = 'active';
                    $paymentStatus = 'pending';
                    $paymentState = 'pending';
                    $proofPath = null;
                    $paidAt = null;
                }

                $enrollment = Enrollment::create([
                    'user_id' => $murid->id,
                    'course_id' => $course->id,
                    'status' => $enrollmentStatus,
                    'payment_status' => $paymentStatus,
                    'price' => $course->price,
                    'enrolled_at' => now()->subDays($faker->numberBetween(1, 15)),
                ]);

                Payment::create([
                    'enrollment_id' => $enrollment->id,
                    'transaction_id' => 'TXN-' . strtoupper(Str::random(10)),
                    'amount' => $course->price,
                    'payment_method' => 'Manual Transfer',
                    'status' => $paymentState,
                    'proof_path' => $proofPath,
                    'paid_at' => $paidAt,
                ]);
            }
        }
    }
}
