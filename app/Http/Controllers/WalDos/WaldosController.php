<?php

namespace App\Http\Controllers\WalDos;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentVerification;
use App\Services\AcademicSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class WaldosController extends Controller
{
    public function showLogin(Request $request)
    {
        if ($request->session()->get('waldos_authenticated') === true) {
            return redirect()->route('waldos.verifications.index');
        }

        return Inertia::render('Waldos/Login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $demoUsername = (string) (config('talenthub.waldos_demo.username') ?: config('talenthub.tu_demo.username'));
        $demoPassword = (string) (config('talenthub.waldos_demo.password') ?: config('talenthub.tu_demo.password'));

        if (
            $demoUsername === '' ||
            $demoPassword === '' ||
            !hash_equals($demoUsername, $credentials['username']) ||
            !hash_equals($demoPassword, $credentials['password'])
        ) {
            return back()->withErrors([
                'username' => 'Invalid Academic Advisor username or password.',
            ]);
        }

        $request->session()->regenerate();

        $request->session()->put([
            'waldos_authenticated' => true,
            'waldos_username' => $credentials['username'],
            'waldos_last_activity' => time(),
        ]);

        return redirect()
            ->route('waldos.verifications.index')
            ->with('success', 'Academic Advisor login successful.');
    }

    public function logout(Request $request)
    {
        $request->session()->forget([
            'waldos_authenticated',
            'waldos_username',
            'waldos_last_activity',
        ]);

        $request->session()->regenerateToken();

        return redirect()
            ->route('waldos.login')
            ->with('success', 'You have been logged out.');
    }

    private function ensureWaldosAuthenticated(Request $request)
    {
        if ($request->session()->get('waldos_authenticated') !== true) {
            return redirect()->route('waldos.login');
        }

        return null;
    }

    public function verificationIndex(Request $request)
    {
        if ($response = $this->ensureWaldosAuthenticated($request)) {
            return $response;
        }

        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status', 'All');

        if (!in_array($status, ['All', 'Pending', 'Approved', 'Rejected'], true)) {
            $status = 'All';
        }

        $query = Student::query()
            ->leftJoin(
                'student_verifications',
                'student.id_mhs',
                '=',
                'student_verifications.id_mhs'
            )
            ->leftJoin(
                'student_profile',
                'student.id_mhs',
                '=',
                'student_profile.id_mhs'
            )
            ->select([
                'student.id_mhs',
                'student.name',
                'student.prodi',
                'student.jurusan',
                'student_verifications.id as verification_id',
                'student_verifications.status_verifikasi',
                'student_verifications.catatan',
                'student_verifications.verified_by',
                'student_verifications.created_at as verification_created_at',
                'student_verifications.updated_at as verification_updated_at',
                'student_profile.profile as profile_bio',
                'student_profile.gpa',
                'student_profile.personal_email',
                'student_profile.profile_picture',
                'student_profile.address',
                'student_profile.phone',
                'student_profile.skill',
                'student_profile.linkedin',
                'student_profile.instagram',
                'student_profile.twitter',
                'student_profile.facebook',
            ]);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('student.name', 'like', "%{$search}%")
                    ->orWhere('student.id_mhs', 'like', "%{$search}%");
            });
        }

        if ($status === 'Pending') {
            $query->where(function ($q) {
                $q->whereNull('student_verifications.id')
                    ->orWhere('student_verifications.status_verifikasi', 'Pending');
            });
        } elseif (in_array($status, ['Approved', 'Rejected'], true)) {
            $query->where('student_verifications.status_verifikasi', $status);
        }

        $query->orderByRaw(
            'CASE
                WHEN student_verifications.status_verifikasi = "Pending" THEN 0
                WHEN student_verifications.status_verifikasi = "Rejected" THEN 1
                WHEN student_verifications.status_verifikasi = "Approved" THEN 2
                ELSE 3
            END'
        );

        $query->orderByDesc('student_verifications.updated_at');
        $query->orderBy('student.name');

        $students = $query->paginate(15)->withQueryString();

        $students->getCollection()->transform(function ($student) {
            return [
                'id' => $student->id_mhs,
                'id_mhs' => $student->id_mhs,
                'name' => $student->name,
                'nim' => $student->id_mhs,
                'prodi' => $student->prodi,
                'jurusan' => $student->jurusan,
                'status_verifikasi' => $student->status_verifikasi ?: 'Not Submitted',
                'catatan' => $student->catatan,
                'verified_by' => $student->verified_by,
                'verification_created_at' => $student->verification_created_at,
                'verification_updated_at' => $student->verification_updated_at,
                'profile' => $student->profile_bio,
                'gpa' => $student->gpa,
                'ipk' => $student->gpa,
                'personal_email' => $student->personal_email,
                'profile_picture' => $student->profile_picture,
                'address' => $student->address,
                'phone' => $student->phone,
                'skill' => $student->skill,
                'linkedin' => $student->linkedin,
                'instagram' => $student->instagram,
                'twitter' => $student->twitter,
                'facebook' => $student->facebook,
            ];
        });

        $totalStudents = Student::count();
        $pending = DB::table('student_verifications')->where('status_verifikasi', 'Pending')->count();
        $approved = DB::table('student_verifications')->where('status_verifikasi', 'Approved')->count();
        $rejected = DB::table('student_verifications')->where('status_verifikasi', 'Rejected')->count();

        return Inertia::render('Waldos/VerificationIndex', [
            'students' => $students,
            'waldosUser' => $request->session()->get('waldos_username'),
            'stats' => [
                'pending' => $pending,
                'approved' => $approved,
                'rejected' => $rejected,
                'total' => $totalStudents,
            ],
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function updateVerification(Request $request, $id)
    {
        if ($response = $this->ensureWaldosAuthenticated($request)) {
            return $response;
        }

        $validated = $request->validate([
            'status_verifikasi' => 'required|in:Pending,Approved,Rejected',
            'catatan' => 'nullable|string|max:500',
        ]);

        $studentExists = Student::where('id_mhs', $id)->exists();
        if (!$studentExists) {
            return back()->with('error', 'Student record not found.');
        }

        $verifiedBy = (string) ($request->session()->get('waldos_username') ?: 'Academic Advisor');

        StudentVerification::updateOrCreate(
            ['id_mhs' => $id],
            [
                'status_verifikasi' => $validated['status_verifikasi'],
                'catatan' => $validated['catatan'] ?? null,
                'verified_by' => $verifiedBy,
            ]
        );

        $message = $validated['status_verifikasi'] === 'Approved'
            ? 'Student portfolio has been approved and endorsed.'
            : 'Advisory notes and revision status have been saved.';

        return back()->with('success', $message);
    }

    public function studentDetail(Request $request, $id)
    {
        if ($response = $this->ensureWaldosAuthenticated($request)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized Academic Advisor session.',
            ], 401);
        }

        $student = Student::query()
            ->leftJoin(
                'student_verifications',
                'student.id_mhs',
                '=',
                'student_verifications.id_mhs'
            )
            ->leftJoin(
                'student_profile',
                'student.id_mhs',
                '=',
                'student_profile.id_mhs'
            )
            ->where('student.id_mhs', $id)
            ->select([
                'student.id_mhs',
                'student.name',
                'student.prodi',
                'student.jurusan',
                'student_verifications.status_verifikasi',
                'student_verifications.catatan',
                'student_verifications.verified_by',
                'student_profile.profile as profile_bio',
                'student_profile.gpa',
                'student_profile.personal_email',
                'student_profile.skill',
            ])
            ->first();

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Student not found.',
            ], 404);
        }

        $pbl = $this->fetchSectionItems(
            ['student_pbl', 'pbl_projects', 'student_products', 'related_products'],
            $id,
            ['title', 'judul', 'project_name', 'nama_proyek', 'name']
        );

        $achievements = $this->fetchSectionItems(
            ['student_achievements', 'achievements', 'prestasi'],
            $id,
            ['title', 'judul', 'achievement_name', 'nama_prestasi', 'name']
        );

        $certifications = $this->fetchSectionItems(
            ['student_certifications', 'certifications', 'sertifikasi'],
            $id,
            ['title', 'judul', 'certification_name', 'nama_sertifikat', 'name']
        );

        $organizations = $this->fetchSectionItems(
            ['student_organizations', 'organizations', 'organisasi'],
            $id,
            ['organization_name', 'nama_organisasi', 'title', 'name']
        );

        return response()->json([
            'success' => true,
            'student' => [
                'id' => $student->id_mhs,
                'id_mhs' => $student->id_mhs,
                'nim' => $student->id_mhs,
                'name' => $student->name,
                'prodi' => $student->prodi,
                'jurusan' => $student->jurusan,
                'personal_email' => $student->personal_email,
                'status_verifikasi' => $student->status_verifikasi ?: 'Not Submitted',
                'catatan' => $student->catatan,
                'verified_by' => $student->verified_by,
                'profile' => $student->profile_bio,
                'gpa' => $student->gpa,
                'ipk' => $student->gpa,
                'skill' => $student->skill,
                'pbl' => $pbl,
                'achievements' => $achievements,
                'certifications' => $certifications,
                'organizations' => $organizations,
            ],
        ]);
    }

    public function syncStudent(Request $request, $id, AcademicSyncService $syncService)
    {
        if ($this->ensureWaldosAuthenticated($request)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 401);
        }

        $result = $syncService->syncStudent((string) $id);

        return response()->json($result);
    }

    private function fetchSectionItems(array $candidateTables, string $idMhs, array $labelColumns): array
    {
        foreach ($candidateTables as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            $fkColumn = Schema::hasColumn($table, 'id_mhs')
                ? 'id_mhs'
                : (Schema::hasColumn($table, 'student_id') ? 'student_id' : null);

            if (!$fkColumn) {
                continue;
            }

            $rows = DB::table($table)->where($fkColumn, $idMhs)->limit(20)->get();
            if ($rows->isEmpty()) {
                return [];
            }

            $items = [];
            foreach ($rows as $row) {
                $arr = (array) $row;
                $label = null;
                foreach ($labelColumns as $col) {
                    if (!empty($arr[$col])) {
                        $label = (string) $arr[$col];
                        break;
                    }
                }
                $items[] = $label ?: json_encode($arr);
            }

            return $items;
        }

        return [];
    }
}