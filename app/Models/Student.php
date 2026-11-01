<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\RelatedProduct;

class Student extends Model
{
    protected $table = 'students'; // Menghubungkan ke tabel fisik 'students' di database
    protected $primaryKey = 'id'; // Sesuai dengan kolom primary key di tabel database
    public $incrementing = false; // Ubah ke true jika ID berupa angka auto-increment
    protected $keyType = 'string';

    protected $fillable = ['id', 'name', 'prodi', 'jurusan'];

    // Relasi One-to-One ke Profil Detail
    public function profile(): HasOne
    {
        return $this->hasOne(StudentProfile::class, 'id', 'id');
    }

    public function certifications(): HasMany
    {
        return $this->hasMany(Certification::class, 'id', 'id');
    }

    public function academics(): HasMany
    {
        return $this->hasMany(Academic::class, 'id', 'id');
    }

    public function achievements(): HasMany
    {
        return $this->hasMany(Achievement::class, 'id', 'id');
    }

    public function educations(): HasMany
    {
        return $this->hasMany(Education::class, 'id', 'id');
    }

    public function experiences(): HasMany
    {
        return $this->hasMany(JobExperience::class, 'id', 'id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(
            RelatedProduct::class,
            'id',
            'id'
        );
    }
}