<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentProfile extends Model
{
    protected $table = 'student_profile';
    
    // Tentukan primary key tabel ini secara eksplisit
    protected $primaryKey = 'id';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'id_mhs',
        'profile',
        'gpa',
        'personal_email',
        'profile_picture',
        'address',
        'phone',
        'skill',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'id_mhs', 'id');
    }
}