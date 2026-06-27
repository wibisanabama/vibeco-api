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
        // 1. Admins table
        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamps();
        });

        // 2. Teachers table
        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->string('nip')->unique();
            $table->string('name');
            $table->boolean('is_plh')->default(false);
            $table->timestamps();
        });

        // 3. School Classes table
        Schema::create('school_classes', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->foreignId('homeroom_teacher_id')
                ->nullable()
                ->constrained('teachers')
                ->nullOnDelete();
            $table->timestamps();
        });

        // 4. Students table
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('nis')->unique();
            $table->string('name');
            $table->foreignId('school_class_id')
                ->constrained('school_classes')
                ->cascadeOnDelete();
            $table->timestamps();
        });

        // 5. Polymorphic Users table
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->morphs('userable');
            $table->string('login_identifier')->unique();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        // 6. Piket Teams table
        Schema::create('piket_teams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_class_id')
                ->constrained('school_classes')
                ->cascadeOnDelete();
            $table->string('day_of_week');
            $table->foreignId('student_id')
                ->nullable()
                ->constrained('students')
                ->cascadeOnDelete();
            $table->timestamps();
        });

        // 7. Piket Submissions table
        Schema::create('piket_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')
                ->constrained('students')
                ->cascadeOnDelete();
            $table->foreignId('school_class_id')
                ->constrained('school_classes')
                ->cascadeOnDelete();
            $table->date('submission_date');
            $table->json('photos');
            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 11, 8);
            $table->integer('ai_score')->nullable();
            $table->json('ai_findings')->nullable();
            $table->string('status')->default('pending'); // pending, approved, rejected, adjusted
            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('teachers')
                ->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->integer('final_score')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('daily_class_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_class_id')
                ->constrained('school_classes')
                ->cascadeOnDelete();
            $table->foreignId('piket_submission_id')
                ->nullable()
                ->constrained('piket_submissions')
                ->nullOnDelete();
            $table->date('date');
            $table->integer('score');
            $table->string('kategori')->nullable();
            $table->json('aspek_penilaian')->nullable();
            $table->json('temuan_objek')->nullable();
            $table->json('saran_perbaikan')->nullable();
            $table->timestamps();

            $table->unique(['school_class_id', 'date']);
        });

        // 9. Monthly Class Scores table
        Schema::create('monthly_class_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_class_id')
                ->constrained('school_classes')
                ->cascadeOnDelete();
            $table->integer('year');
            $table->integer('month');
            $table->integer('score');
            $table->timestamps();

            $table->unique(['school_class_id', 'year', 'month']);
        });

        // 10. Holidays table
        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('name');
            $table->timestamps();
        });

        // 11. App Settings table
        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value');
            $table->timestamps();
        });

        // Default sessions & password reset tables
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('app_settings');
        Schema::dropIfExists('holidays');
        Schema::dropIfExists('monthly_class_scores');
        Schema::dropIfExists('daily_class_scores');
        Schema::dropIfExists('piket_submissions');
        Schema::dropIfExists('piket_teams');
        Schema::dropIfExists('users');
        Schema::dropIfExists('students');
        Schema::dropIfExists('school_classes');
        Schema::dropIfExists('teachers');
        Schema::dropIfExists('admins');
    }
};

