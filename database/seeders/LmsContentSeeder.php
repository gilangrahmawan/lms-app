<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Course;
use App\Models\Module;
use App\Models\Material;
use App\Models\Assignment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class LmsContentSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Get Guru Budi
        $guru = User::where('email', 'guru@lms.com')->first();
        if (!$guru) {
            $this->command->error('User guru@lms.com tidak ditemukan. Jalankan UserSeeder terlebih dahulu.');
            return;
        }

        // 2. Create Categories
        $catWeb = Category::firstOrCreate(
            ['slug' => 'web-development'],
            ['name' => 'Web Development', 'description' => 'Belajar pemrograman web modern dengan Laravel, React, Vue, dll.', 'is_active' => true]
        );

        $catData = Category::firstOrCreate(
            ['slug' => 'data-science'],
            ['name' => 'Data Science & AI', 'description' => 'Eksplorasi data, machine learning, dan kecerdasan buatan.', 'is_active' => true]
        );

        // 3. Create Course
        $course = Course::firstOrCreate(
            ['slug' => 'kuasai-laravel-11-dari-nol'],
            [
                'user_id' => $guru->id,
                'category_id' => $catWeb->id,
                'title' => 'Kuasai Laravel 11 dari Nol',
                'description' => 'Kursus komprehensif ini dirancang untuk membimbing Anda dari pemula mutlak hingga mampu membangun aplikasi web dinamis berskala produksi menggunakan Laravel 11. Anda akan belajar tentang routing, MVC architecture, migrations, Eloquent ORM, authentication, dan deployment.',
                'price' => 150000,
                'is_published' => true
            ]
        );

        // 4. Create Modules
        $module1 = Module::firstOrCreate(
            ['course_id' => $course->id, 'title' => 'Pendahuluan & Instalasi'],
            ['description' => 'Mempersiapkan lingkungan pengembangan dan memahami struktur dasar Laravel.', 'order' => 1, 'is_published' => true]
        );

        $module2 = Module::firstOrCreate(
            ['course_id' => $course->id, 'title' => 'Routing & Controller'],
            ['description' => 'Mempelajari cara mengatur rute web dan mengelola respons menggunakan Controller.', 'order' => 2, 'is_published' => true]
        );

        $module3 = Module::firstOrCreate(
            ['course_id' => $course->id, 'title' => 'Database & Eloquent ORM'],
            ['description' => 'Menghubungkan aplikasi dengan database, menulis migrasi, dan mengelola data secara elegan.', 'order' => 3, 'is_published' => true]
        );

        // 5. Create Materials for Module 1
        Material::firstOrCreate(
            ['module_id' => $module1->id, 'title' => 'Selamat Datang di Kursus Laravel 11'],
            [
                'type' => 'video',
                'content' => "Selamat datang di kursus Kuasai Laravel 11! \n\nDi video pendahuluan ini, kami akan memperkenalkan roadmap pembelajaran, target akhir kursus, serta demo aplikasi web proyek e-commerce yang akan kita bangun bersama dari awal hingga akhir.\n\nSelamat belajar dan semoga sukses!",
                'file_path' => 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerEscapes.mp4',
                'is_published' => true,
                'order' => 1
            ]
        );

        Material::firstOrCreate(
            ['module_id' => $module1->id, 'title' => 'Persiapan Lingkungan Kerja (PHP, Composer & Node.js)'],
            [
                'type' => 'text',
                'content' => "Sebelum memulai, kita harus menginstal perangkat lunak berikut:\n\n1. PHP (versi >= 8.2). Unduh dari php.net.\n2. Composer (Dependency Manager untuk PHP). Unduh dari getcomposer.org.\n3. Node.js & NPM (untuk aset frontend). Unduh dari nodejs.org.\n\nUntuk sistem operasi Windows, Anda bisa menggunakan Laragon atau XAMPP sebagai server lokal terintegrasi yang sudah menyertakan PHP, Apache/Nginx, dan MySQL database sekaligus.",
                'file_path' => null,
                'is_published' => true,
                'order' => 2
            ]
        );

        // 6. Create Materials for Module 2
        Material::firstOrCreate(
            ['module_id' => $module2->id, 'title' => 'Memahami Web Routing di Laravel'],
            [
                'type' => 'video',
                'content' => "Routing adalah mekanisme utama Laravel untuk mengarahkan URL request ke script tertentu. Rute didefinisikan dalam file routes/web.php.\n\nSimak video ini untuk memahami:\n- Route::get, Route::post, Route::put, Route::delete\n- Named Routes\n- Route Parameters (Required & Optional)",
                'file_path' => 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerFun.mp4',
                'is_published' => true,
                'order' => 1
            ]
        );

        Material::firstOrCreate(
            ['module_id' => $module2->id, 'title' => 'Controller & Request Handling'],
            [
                'type' => 'text',
                'content' => "Controller digunakan untuk mengelompokkan logika penanganan request ke dalam sebuah class. Anda dapat membuatnya dengan perintah:\n\nphp artisan make:controller HomeController\n\nDi dalam Controller, Anda dapat memanggil data dari Model dan mengembalikannya ke View, menjaga agar file routes/web.php tetap ringkas.",
                'file_path' => null,
                'is_published' => true,
                'order' => 2
            ]
        );

        // 7. Create Materials for Module 3
        Material::firstOrCreate(
            ['module_id' => $module3->id, 'title' => 'Koneksi Database & Migrasi Tabel'],
            [
                'type' => 'video',
                'content' => "Konfigurasi database Laravel berada di file .env (DB_CONNECTION, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD).\n\nMigration bertindak seperti version control untuk database Anda, memungkinkan tim untuk membagikan dan mengubah skema tabel database secara konsisten.",
                'file_path' => 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerJoyrides.mp4',
                'is_published' => true,
                'order' => 1
            ]
        );

        Material::firstOrCreate(
            ['module_id' => $module3->id, 'title' => 'Cheat Sheet Perintah Eloquent ORM'],
            [
                'type' => 'document',
                'content' => "Unduh cheat sheet ringkasan perintah Eloquent ORM untuk referensi cepat Anda saat menulis query database. Rangkuman ini mencakup:\n- Mengambil seluruh data: Model::all()\n- Filter data: Model::where('status', 'active')->get()\n- Membuat data baru: Model::create([...])\n- Menghapus data: Model::destroy(\$id)",
                'file_path' => 'materials/cheatsheet_eloquent.pdf', // Dummy file path
                'is_published' => true,
                'order' => 2
            ]
        );

        // 8. Create Assignments
        Assignment::firstOrCreate(
            ['course_id' => $course->id, 'title' => 'Tugas: Instalasi & Konfigurasi Laravel'],
            [
                'module_id' => $module1->id,
                'description' => "Instruksi Tugas:\n1. Instal PHP, Composer, dan Node.js di komputer Anda.\n2. Jalankan perintah 'composer create-project laravel/laravel belajar-laravel' untuk membuat project baru.\n3. Jalankan server lokal dengan 'php artisan serve' dan buka di browser.\n4. Kumpulkan screenshot halaman utama Laravel yang berhasil berjalan atau ceritakan kendala yang Anda hadapi.",
                'due_date' => now()->addDays(3),
                'max_score' => 100,
                'is_published' => true
            ]
        );

        Assignment::firstOrCreate(
            ['course_id' => $course->id, 'title' => 'Tugas: Membuat Route & Controller'],
            [
                'module_id' => $module2->id,
                'description' => "Instruksi Tugas:\n1. Buatlah controller baru bernama HomeController.\n2. Tambahkan method bernama index() di dalamnya yang mengembalikan view welcome.\n3. Buat rute baru '/' di routes/web.php yang memanggil HomeController::class, method 'index'.\n4. Kumpulkan tangkapan layar (screenshot) kode routes/web.php Anda dan controller Anda dalam format gambar atau ZIP, atau ketikkan kode Anda di area jawaban text.",
                'due_date' => now()->addDays(7),
                'max_score' => 100,
                'is_published' => true
            ]
        );

        Assignment::firstOrCreate(
            ['course_id' => $course->id, 'title' => 'Tugas: Membuat Migration & Model Buku'],
            [
                'module_id' => $module3->id,
                'description' => "Instruksi Tugas:\n1. Buatlah model baru bernama Book beserta file migrasinya menggunakan artisan command.\n2. Pada file migrasi, tambahkan kolom: 'title' (string) dan 'stock' (integer).\n3. Jalankan migrasi tersebut agar tabel books terbuat di database.\n4. Kumpulkan baris kode migrasi bagian function up() Anda pada form jawaban di bawah.",
                'due_date' => now()->addDays(14),
                'max_score' => 100,
                'is_published' => true
            ]
        );
    }
}
