<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\StudentProfile;
use App\Models\StudentVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class StudentProfileController extends Controller
{
    /**
     * Remove the current custom profile picture
     * and fallback to default.jpg
     */
    public function destroyProfilePicture()
    {
        $nik = session('user_nik');

        if (!$nik) {
            return back();
        }

        try {
            $profile = StudentProfile::where('id_mhs', $nik)->first();

            if (
                $profile &&
                $profile->profile_picture &&
                $profile->profile_picture !== 'default.jpg' &&
                $profile->profile_picture !== '-'
            ) {

                // Hapus file fisik gambar
                if (
                    Storage::disk('public')->exists(
                        'profile_picture/' . $profile->profile_picture
                    )
                ) {
                    Storage::disk('public')->delete(
                        'profile_picture/' . $profile->profile_picture
                    );

                    Log::info(
                        "Custom profile picture safely unlinked from storage: "
                        . $profile->profile_picture
                    );
                }

                // Kembalikan database ke default.jpg
                $profile->update([
                    'profile_picture' => 'default.jpg'
                ]);

                return back()->with('flash_message', [
                    'display' => 'toast',
                    'type' => 'success',
                    'message' => 'Profile picture successfully restored to default.'
                ]);
            }

            return back();

        } catch (\Exception $e) {

            Log::error(
                "Destroy Profile Picture Failed: " . $e->getMessage()
            );

            return back()->with('flash_message', [
                'display' => 'modal',
                'type' => 'error',
                'title' => 'Removal Failure',
                'message' => 'Failed to discard custom avatar asset.'
            ]);
        }
    }


    /**
     * Process Biography, Contact,
     * and Profile Picture Changes
     */
    public function updateProfile(Request $request)
    {
        Log::info("=== UPDATE PROFILE START ===");

        Log::info(
            "Payload Request Details:",
            $request->except(['profile_picture'])
        );

        $nik = session('user_nik');

        Log::info(
            "Session user_nik tracking code: "
            . ($nik ?? 'NULL / EMPTY')
        );

        if (!$nik) {

            Log::warning(
                "Update canceled: Target Session NIK missing."
            );

            return back()->with('flash_message', [
                'display' => 'modal',
                'type' => 'error',
                'title' => 'Session Expired',
                'message' =>
                    'Your session context has terminated. Please re-authenticate your credentials.'
            ]);
        }

        try {

            Log::info(
                "Compiling authorization validation scripts..."
            );

            // Validasi data profil
            $validator = Validator::make(
                $request->all(),
                [
                    'profile'         => 'nullable|string|max:1000',
                    'personal_email'  => 'nullable|email|max:200',
                    'phone'           => 'nullable|string|max:50',
                    'address'         => 'nullable|string|max:255',
                    'skill'           => 'nullable|string|max:255',
                    'linkedin'        => 'nullable|url|max:200',
                    'instagram'       => 'nullable|url|max:200',
                    'twitter'         => 'nullable|url|max:200',
                    'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
                ],
                [
                    'personal_email.email' =>
                        'The email address format provided is invalid.',

                    'linkedin.url' =>
                        'LinkedIn anchors must start with a valid https:// structure.',

                    'instagram.url' =>
                        'Instagram links must start with a valid https:// structure.',

                    'twitter.url' =>
                        'Twitter (X) connections must start with a valid https:// structure.',

                    'profile_picture.image' =>
                        'The uploaded file must be an image.',

                    'profile_picture.mimes' =>
                        'Profile picture must be a file of type: jpeg, png, jpg.',

                    'profile_picture.max' =>
                        'Profile picture size may not be greater than 2MB.',
                ]
            );

            if ($validator->fails()) {

                Log::warning(
                    "Form request validation faulted!",
                    $validator->errors()->toArray()
                );

                throw new ValidationException($validator);
            }

            Log::info(
                "Validation passed successfully. Fetching active record for image synchronization tracking..."
            );

            // Cari profil mahasiswa saat ini
            $currentProfile = StudentProfile::where(
                'id_mhs',
                $nik
            )->first();

            $fileNameToStore =
                $currentProfile?->profile_picture ?? 'default.jpg';


            // Upload foto profil baru
            if ($request->hasFile('profile_picture')) {

                Log::info(
                    "New raw profile picture detected inside request boundary payload."
                );

                $file = $request->file('profile_picture');

                // Format:
                // NIM_timestamp.extension
                $fileNameToStore =
                    $nik
                    . '_'
                    . time()
                    . '.'
                    . $file->getClientOriginalExtension();

                // Simpan ke storage/app/public/profile_picture
                $file->storeAs(
                    'profile_picture',
                    $fileNameToStore,
                    'public'
                );

                Log::info(
                    "New image binary written securely into file system name: "
                    . $fileNameToStore
                );


                // Hapus foto lama jika bukan default
                if (
                    $currentProfile &&
                    $currentProfile->profile_picture &&
                    $currentProfile->profile_picture !== 'default.jpg' &&
                    $currentProfile->profile_picture !== '-'
                ) {

                    if (
                        Storage::disk('public')->exists(
                            'profile_picture/'
                            . $currentProfile->profile_picture
                        )
                    ) {

                        Storage::disk('public')->delete(
                            'profile_picture/'
                            . $currentProfile->profile_picture
                        );

                        Log::info(
                            "Obsolete outdated image file deleted cleanly from server storage path: "
                            . $currentProfile->profile_picture
                        );
                    }
                }
            }


            Log::info(
                "Proceeding with updateOrCreate pipeline database query..."
            );


            // Simpan data profil ke database
            StudentProfile::updateOrCreate(
                ['id_mhs' => $nik],
                [
                    'profile' =>
                        $request->profile ?? '-',

                    'personal_email' =>
                        $request->personal_email,

                    'phone' =>
                        $request->phone ?? '-',

                    'address' =>
                        $request->address ?? '-',

                    'skill' =>
                        $request->skill ?? '-',

                    'linkedin' =>
                        $request->linkedin,

                    'instagram' =>
                        $request->instagram,

                    'twitter' =>
                        $request->twitter,

                    'profile_picture' =>
                        $fileNameToStore,

                    'updated_at' =>
                        now(),
                ]
            );


            Log::info(
                "Database successfully synchronized for ID: "
                . $nik
            );

            Log::info(
                "=== UPDATE PROFILE END SUCCESS ==="
            );


            return back()->with('flash_message', [
                'display' => 'toast',
                'type' => 'success',
                'message' =>
                    'Your background profile information has been successfully updated!'
            ]);

        } catch (ValidationException $e) {

            Log::error(
                "ValidationException intercepted, bouncing error bag responses straight to Inertia fields."
            );

            throw $e;

        } catch (\Exception $e) {

            Log::error(
                "FATAL INTERNAL EXCEPTION within updateProfile processing module:",
                [
                    'id_mhs' =>
                        $nik,

                    'error_msg' =>
                        $e->getMessage(),

                    'line_error' =>
                        $e->getLine(),

                    'file_error' =>
                        $e->getFile()
                ]
            );

            return back()->with('flash_message', [
                'display' => 'modal',
                'type' => 'error',
                'title' => 'Save Failure',
                'message' =>
                    'An internal database save interception error occurred: '
                    . $e->getMessage()
            ]);
        }
    }


    /**
     * Submit student's portfolio
     * for TU verification
     */
    public function submitVerification(Request $request)
    {
        $nik = session('user_nik');

        if (!$nik) {
            return redirect()->route('login.student');
        }

        $verification = StudentVerification::where(
            'id_mhs',
            $nik
        )->first();


        // Jika masih Pending atau sudah Approved,
        // tidak perlu mengajukan lagi
        if (
            $verification &&
            in_array(
                $verification->status_verifikasi,
                ['Pending', 'Approved']
            )
        ) {

            return back()->with('flash_message', [
                'display' => 'toast',
                'type' => 'info',
                'message' =>
                    'Portofolio kamu sedang menunggu verifikasi atau sudah disetujui.'
            ]);
        }


        // Jika belum ada atau sebelumnya Rejected,
        // buat/update menjadi Pending
        StudentVerification::updateOrCreate(
            ['id_mhs' => $nik],
            [
                'status_verifikasi' => 'Pending',
                'catatan' => null,
                'verified_by' => null,
            ]
        );


        return back()->with('flash_message', [
            'display' => 'toast',
            'type' => 'success',
            'message' =>
                'Portofolio berhasil diajukan dan sedang menunggu verifikasi TU.'
        ]);
    }


    /**
     * Public Student CV
     */
    public function show($id_mhs)
    {
        // Mengambil data mahasiswa beserta profil
        $student = Student::with('profile')->find($id_mhs);

        if (!$student) {
            abort(404, 'Student profile record not found.');
        }


        // Hitung profile views hanya sekali per session
        $sessionKey = 'viewed_student_' . $id_mhs;

        if (!session()->has($sessionKey)) {

            if ($student->profile) {

                $student->profile()->increment(
                    'views_count'
                );

            } else {

                StudentProfile::create([
                    'id_mhs' =>
                        $id_mhs,

                    'profile' =>
                        '-',

                    'gpa' =>
                        '0.00',

                    'profile_picture' =>
                        'default.jpg',

                    'address' =>
                        '-',

                    'phone' =>
                        '-',

                    'skill' =>
                        '-',

                    'views_count' =>
                        1,
                ]);
            }


            session()->put(
                $sessionKey,
                true
            );

            $student->load('profile');
        }


        return Inertia::render(
            'Landing/StudentCV',
            [
                'student' =>
                    $student,

                'profile' =>
                    $student->profile,

                'certifications' =>
                    $student->certifications()
                        ->orderBy(
                            'start_date',
                            'desc'
                        )
                        ->get(),

                'achievements' =>
                    $student->achievements,

                'experiences' =>
                    $student->experiences()
                        ->orderBy(
                            'start_date',
                            'desc'
                        )
                        ->get(),

                'products' =>
                    $student->products,

                'academics' =>
                    collect([]),

                // Sementara dikosongkan karena
                // relasi competencies() belum tersedia
                'competencies' =>
                    collect([]),
            ]
        );
    }


    /**
     * Main Portfolio Workspace Console
     */
    public function index()
    {
        $nik = session('user_nik');

        if (!$nik) {

            return redirect()
                ->route('login.student')
                ->with('flash_message', [
                    'display' => 'modal',
                    'type' => 'error',
                    'title' => 'Session Expired',
                    'message' =>
                        'Your authentication session has expired. Please sign in again.'
                ]);
        }


        // Load data mahasiswa
        $student = Student::with([
            'profile',
            'certifications',
            'achievements',
            'educations',
            'experiences',
            'products',
        ])->find($nik);


        // Jika mahasiswa tidak ditemukan
        if (!$student) {
            abort(404, 'Student record not found.');
        }


        // Jika profil belum ada,
        // buat profil default
        if (!$student->profile) {

            $student->profile()->create([
                'profile' =>
                    '-',

                'gpa' =>
                    '0.00',

                'personal_email' =>
                    session('email', '-'),

                'profile_picture' =>
                    'default.jpg',

                'address' =>
                    '-',

                'phone' =>
                    '-',

                'skill' =>
                    '-'
            ]);

            $student->load('profile');
        }


        // ==========================================
        // AMBIL STATUS VERIFIKASI DARI DATABASE
        // ==========================================

        $verification = StudentVerification::where(
            'id_mhs',
            $nik
        )->first();


        // ==========================================
        // KIRIM DATA KE DASHBOARD MAHASISWA
        // ==========================================

        return Inertia::render(
    'Student/Dashboard',
    [
        'student' => $student,

        'profile' => $student->profile,

        'certifications' => $student->certifications,

        'achievements' => $student->achievements,

        'educations' => $student->educations,

        'experiences' => $student->experiences,

        'products' => $student->products,

        'languages' => $student->languages,

        'competencies' => $student->competencies,

        // STATUS VERIFIKASI MAHASISWA
        'verification' => StudentVerification::where(
            'id_mhs',
            $nik
        )->first(),
    ]
);
    }
}