<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Enrollment of a student into a class (and optionally a section), carrying the
 * roll number and academic session. The student's `education_class_id` column
 * is kept in sync as the denormalized "current class" for the existing web
 * module and Phase 1 filters.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('education_class_id')->constrained('education_classes')->cascadeOnDelete();
            $table->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete();
            $table->string('roll_no')->nullable();
            $table->string('session')->nullable();
            $table->string('status')->default('enrolled'); // enrolled | transferred | left
            $table->date('enrolled_at')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'education_class_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_students');
    }
};
