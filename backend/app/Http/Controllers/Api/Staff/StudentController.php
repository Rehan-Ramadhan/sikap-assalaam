<?php

namespace App\Http\Controllers\Api\Staff;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function filterOptions(Request $request)
    {
        $validated = $request->validate([
            'jurusan' => [
                'required',
                Rule::in(['RPL', 'TSM', 'TKR']),
            ],
            'tingkat' => [
                'nullable',
                Rule::in(['10', '11', '12']),
            ],
        ]);

        $query = Student::query()
            ->where('status', '!=', 'lulus')
            ->where('jurusan', $validated['jurusan']);

        $tingkat = (clone $query)
            ->select('tingkat')
            ->distinct()
            ->orderBy('tingkat')
            ->pluck('tingkat');

        $nomorKelas = collect();

        if (!empty($validated['tingkat'])) {
            $nomorKelas = (clone $query)
                ->where('tingkat', $validated['tingkat'])
                ->whereNotNull('nomor_kelas')
                ->select('nomor_kelas')
                ->distinct()
                ->orderBy('nomor_kelas')
                ->pluck('nomor_kelas');
        }

        return response()->json([
            'success' => true,
            'message' => 'Opsi filter siswa berhasil diambil.',
            'data' => [
                'tingkat' => $tingkat,
                'nomor_kelas' => $nomorKelas,
            ],
        ]);
    }

    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],

            'tingkat' => [
                'nullable',
                Rule::in(['10', '11', '12']),
            ],

            'jurusan' => [
                'nullable',
                Rule::in(['RPL', 'TSM', 'TKR']),
            ],

            'nomor_kelas' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'status' => [
                'nullable',
                Rule::in(['aktif', 'nonaktif', 'lulus']),
            ],

            'belum_lulus' => [
                'nullable',
                'boolean',
            ],

            'sort_by' => [
                'nullable',
                Rule::in([
                    'nama',
                    'nis',
                    'tingkat',
                    'jurusan',
                    'nomor_kelas',
                    'tahun_masuk',
                    'status',
                ]),
            ],

            'sort_order' => [
                'nullable',
                Rule::in(['asc', 'desc']),
            ],

            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],

            'page' => [
                'nullable',
                'integer',
                'min:1',
            ],
        ]);

        $query = Student::with('user');

        if (!empty($validated['search'])) {
            $search = $validated['search'];

            $query->where(function ($q) use ($search) {
                $q->where('nis', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if (!empty($validated['tingkat'])) {
            $query->where('tingkat', $validated['tingkat']);
        }

        if (!empty($validated['jurusan'])) {
            $query->where('jurusan', $validated['jurusan']);
        }

        if (!empty($validated['nomor_kelas'])) {
            $query->where('nomor_kelas', $validated['nomor_kelas']);
        }

        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (!empty($validated['belum_lulus'])) {
            $query->where('status', '!=', 'lulus');
        }

        $sortBy = $validated['sort_by'] ?? 'nama';
        $sortOrder = $validated['sort_order'] ?? 'asc';

        if ($sortBy === 'nama') {
            $query->orderBy(
                User::select('name')
                    ->whereColumn('users.id', 'students.user_id'),
                $sortOrder
            );
        } else {
            $query->orderBy('students.' . $sortBy, $sortOrder);
        }

        $students = $query
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Data siswa berhasil diambil.',
            'data' => $students,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'nis' => [
                'required',
                'string',
                'max:20',
                'unique:students,nis',
            ],
            'tingkat' => [
                'required',
                Rule::in(['10', '11', '12']),
            ],
            'jurusan' => [
                'required',
                Rule::in(['RPL', 'TSM', 'TKR']),
            ],
            'nomor_kelas' => [
                'required',
                'integer',
                'min:1',
            ],
            'tahun_masuk' => [
                'required',
                'integer',
                'digits:4',
            ],
            'status' => [
                'required',
                Rule::in(['aktif', 'nonaktif', 'lulus']),
            ],
            'email' => [
                'required',
                'email',
                'unique:users,email',
            ],
            'password' => [
                'required',
                'string',
                'min:6',
            ],
        ]);

        $student = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'student',
            ]);

            return Student::create([
                'user_id' => $user->id,
                'nis' => $validated['nis'],
                'tingkat' => $validated['tingkat'],
                'jurusan' => $validated['jurusan'],
                'nomor_kelas' => $validated['nomor_kelas'],
                'tahun_masuk' => $validated['tahun_masuk'],
                'status' => $validated['status'],
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Data siswa berhasil ditambahkan.',
            'data' => $student->load('user'),
        ], 201);
    }

    public function show(Student $student)
    {
        return response()->json([
            'success' => true,
            'message' => 'Data siswa berhasil diambil.',
            'data' => $student->load('user'),
        ]);
    }

    public function update(Request $request, Student $student)
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'jenis_kelamin' => [
                'sometimes',
                'required',
                Rule::in(['L', 'P']),
            ],
            'nis' => [
                'sometimes',
                'required',
                'string',
                'max:20',
                Rule::unique('students', 'nis')
                    ->ignore($student->id),
            ],
            'tingkat' => [
                'sometimes',
                'required',
                Rule::in(['10', '11', '12']),
            ],
            'jurusan' => [
                'sometimes',
                'required',
                Rule::in(['RPL', 'TSM', 'TKR']),
            ],
            'nomor_kelas' => [
                'sometimes',
                'required',
                'integer',
                'min:1',
            ],
            'tahun_masuk' => [
                'sometimes',
                'required',
                'integer',
                'digits:4',
            ],
            'status' => [
                'sometimes',
                'required',
                Rule::in(['aktif', 'nonaktif', 'lulus']),
            ],
            'email' => [
                'sometimes',
                'required',
                'email',
                Rule::unique('users', 'email')
                    ->ignore($student->user_id),
            ],
            'password' => [
                'sometimes',
                'nullable',
                'string',
                'min:6',
            ],
        ]);

        DB::transaction(function () use ($validated, $student) {
            $studentData = collect($validated)
                ->only([
                    'nis',
                    'tingkat',
                    'jurusan',
                    'nomor_kelas',
                    'tahun_masuk',
                    'status',
                ])
                ->toArray();

            if ($studentData) {
                $student->update($studentData);
            }

            $userData = collect($validated)
                ->only([
                    'name',
                    'jenis_kelamin',
                    'email',
                ])
                ->toArray();

            if (!empty($validated['password'])) {
                $userData['password'] = Hash::make(
                    $validated['password']
                );
            }

            if ($userData) {
                $student->user->update($userData);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Data siswa berhasil diperbarui.',
            'data' => $student->fresh()->load('user'),
        ]);
    }

    public function destroy(Student $student)
    {
        DB::transaction(function () use ($student) {
            $user = $student->user;

            $student->delete();

            if ($user) {
                $user->delete();
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Data siswa berhasil dihapus.',
            'data' => null,
        ]);
    }
}
