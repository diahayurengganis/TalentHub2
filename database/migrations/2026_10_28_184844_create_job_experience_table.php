
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_experience', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_mhs');
            $table->string('title', 150);
            $table->string('company', 150);
            $table->string('location', 250);
            $table->date('start_date');
            $table->date('end_date');
            $table->string('employment_type', 200);
            $table->timestamps();

            $table->foreign('id_mhs')
                ->references('id')
                ->on('students')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_experience');
    }
};
