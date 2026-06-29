<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Guru-specific fields
            $table->decimal('salary', 15, 2)->nullable()->after('education');
            $table->string('education_major')->nullable()->after('salary');
            $table->string('education_institution')->nullable()->after('education_major');

            // Murid-specific fields
            $table->string('student_id_number')->nullable()->after('education_institution');
            $table->string('birth_place')->nullable()->after('student_id_number');
            $table->date('birth_date')->nullable()->after('birth_place');
            $table->string('parent_name')->nullable()->after('birth_date');
            $table->string('parent_phone')->nullable()->after('parent_name');
            $table->string('school_name')->nullable()->after('parent_phone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'salary',
                'education_major',
                'education_institution',
                'student_id_number',
                'birth_place',
                'birth_date',
                'parent_name',
                'parent_phone',
                'school_name',
            ]);
        });
    }
};
