<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_profile', function (Blueprint $table) {
            $table->id();
            // Tipe data harus string dengan panjang 50 agar sama persis dengan students.id
            $table->string('id_mhs', 50); 
            $table->text('profile')->nullable();
            $table->decimal('gpa', 3, 2)->default(0.00);
            $table->string('personal_email')->nullable();
            $table->string('profile_picture')->default('default.jpg');
            $table->text('address')->nullable();
            $table->string('phone')->nullable();
            $table->text('skill')->nullable();
            $table->timestamps();

            // Tambahkan relasi foreign key ke tabel students
            $table->foreign('id_mhs')
                  ->references('id')
                  ->on('students')
                  ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_profile');
    }
};