<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Landing\WelcomeController;
use App\Http\Controllers\Student\AchievementController;
use App\Http\Controllers\Student\CertificationController;
use App\Http\Controllers\Student\EducationController;
use App\Http\Controllers\Student\JobExperienceController;
use App\Http\Controllers\Student\LanguageController;
use App\Http\Controllers\Student\ReferenceController;
use App\Http\Controllers\Student\RelatedProductController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentProfileController;
use App\Http\Controllers\WalDos\WaldosController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\PartnerManagementController;
use App\Http\Controllers\JobVerificationController;
use Illuminate\Support\Facades\Route;

// Landing Page
Route::get('/', [WelcomeController::class, 'index'])->name('landing');
Route::post('/contact-send', [WelcomeController::class, 'sendContact'])->name('contact.send');

// Otentikasi Mahasiswa
Route::get('/login/student', [AuthController::class, 'showStudentLogin'])->name('login.student');
Route::post('/login/student', [AuthController::class, 'attemptStudentLogin'])->name('login.attempt');

// Otentikasi Industri / Perusahaan
Route::get('/login/industry', [AuthController::class, 'showIndustryLogin'])->name('login.industry');
Route::post('/login/industry', [AuthController::class, 'attemptIndustryLogin'])->name('login.industry.attempt');

// Registrasi Industri
Route::get('/register-industry', [AuthController::class, 'showIndustryRegister'])->name('register.industry');
Route::post('/register-industry', [AuthController::class, 'registerIndustry']);

// Logout
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Portal Pencarian & Eksplorasi Mahasiswa
Route::get('/students', [StudentController::class, 'index'])->name('students.index');
Route::get('/students/{id_mhs}', [StudentProfileController::class, 'show'])->name('students.show');

// Dashboard Mahasiswa
Route::prefix('dashboard/student')->group(function () {
    Route::get('/', [StudentProfileController::class, 'index'])->name('dashboard');

    Route::post('/profile', [StudentProfileController::class, 'updateProfile'])->name('profile.update');
    Route::delete('/profile/picture', [StudentProfileController::class, 'destroyProfilePicture'])->name('profile.picture.destroy');

    Route::post('/verification/submit', [StudentProfileController::class, 'submitVerification'])
        ->name('verification.submit');

    Route::get('/education', [EducationController::class, 'index'])->name('education.index');
    Route::post('/education', [EducationController::class, 'store'])->name('education.store');
    Route::put('/education/{id}', [EducationController::class, 'update'])->name('education.update');
    Route::delete('/education/{id}', [EducationController::class, 'destroy'])->name('education.destroy');

    Route::get('/achievement', [AchievementController::class, 'index'])->name('achievement.index');
    Route::post('/achievement', [AchievementController::class, 'store'])->name('achievement.store');
    Route::put('/achievement/{id}', [AchievementController::class, 'update'])->name('achievement.update');
    Route::delete('/achievement/{id}', [AchievementController::class, 'destroy'])->name('achievement.destroy');

    Route::get('/languages', [LanguageController::class, 'index'])->name('languages.index');
    Route::post('/languages', [LanguageController::class, 'store'])->name('languages.store');
    Route::put('/languages/{id}', [LanguageController::class, 'update'])->name('languages.update');
    Route::delete('/languages/{id}', [LanguageController::class, 'destroy'])->name('languages.destroy');

    Route::get('/career/references', [ReferenceController::class, 'index'])->name('references.index');
    Route::post('/career/references', [ReferenceController::class, 'store'])->name('references.store');
    Route::put('/career/references/{id}', [ReferenceController::class, 'update'])->name('references.update');
    Route::delete('/career/references/{id}', [ReferenceController::class, 'destroy'])->name('references.destroy');

    Route::get('/career/experiences', [JobExperienceController::class, 'index'])->name('experiences.index');
    Route::post('/career/experiences', [JobExperienceController::class, 'store'])->name('experiences.store');
    Route::put('/career/experiences/{id}', [JobExperienceController::class, 'update'])->name('experiences.update');
    Route::delete('/career/experiences/{id}', [JobExperienceController::class, 'destroy'])->name('experiences.destroy');

    Route::get('/career/certifications', [CertificationController::class, 'index'])->name('certifications.index');
    Route::post('/career/certifications', [CertificationController::class, 'store'])->name('certifications.store');
    Route::put('/career/certifications/{id}', [CertificationController::class, 'update'])->name('certifications.update');
    Route::delete('/career/certifications/{id}', [CertificationController::class, 'destroy'])->name('certifications.destroy');

    Route::get('/artifacts/products', [RelatedProductController::class, 'index'])->name('products.index');
    Route::post('/artifacts/products', [RelatedProductController::class, 'store'])->name('products.store');
    Route::put('/artifacts/products/{id}', [RelatedProductController::class, 'update'])->name('products.update');
    Route::delete('/artifacts/products/{id}', [RelatedProductController::class, 'destroy'])->name('products.destroy');
});

// Wali Dosen (WalDos)
Route::get('/login/waldos', [WaldosController::class, 'showLogin'])->name('waldos.login');
Route::post('/login/waldos', [WaldosController::class, 'login'])->name('waldos.login.submit');
Route::post('/logout/waldos', [WaldosController::class, 'logout'])->name('waldos.logout');

Route::prefix('dashboard/waldos')->name('waldos.')->group(function () {
    Route::get('/verifications', [WaldosController::class, 'verificationIndex'])->name('verifications.index');
    Route::put('/verifications/{id}', [WaldosController::class, 'updateVerification'])->name('verifications.update');
    Route::post('/verifications/{id}/sync', [WaldosController::class, 'syncStudent'])->name('verifications.sync');
    Route::get('/verifications/{id}/detail', [WaldosController::class, 'studentDetail'])->name('verifications.detail');
});

// Admin / Mitra & Lowongan
Route::middleware(['tu.auth'])->group(function () {
    Route::get('/dashboard/tu/overview', [AdminDashboardController::class, 'index'])->name('tu.overview');
    Route::get('/dashboard/tu/partners', [PartnerManagementController::class, 'index'])->name('tu.partners');
    Route::get('/dashboard/tu/partners/{id}/manage', [PartnerManagementController::class, 'manage'])->name('tu.partners.manage');
    Route::get('/dashboard/tu/job-vacancies', [JobVerificationController::class, 'index'])->name('tu.job.vacancies');
    Route::put('/dashboard/tu/job-vacancies/{id}/status', [JobVerificationController::class, 'updateStatus'])->name('tu.job.vacancies.status');
});