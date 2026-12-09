<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PreventsDuplicateFormSubmission;
use App\Http\Requests\StoreCourseRequest;
use App\Http\Requests\UpdateCourseRequest;
use App\Models\Course;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CourseController extends Controller
{
    use PreventsDuplicateFormSubmission;

    /**
     * Menampilkan daftar mata kuliah dengan penyaringan di level query.
     * Mahasiswa hanya melihat mata kuliah yang diikutinya.
     * Dosen hanya melihat mata kuliah yang diampunya.
     * Admin melihat seluruh mata kuliah.
     */
    public function index(Request $request)
    {
        $user = auth()->user();

        $query = match ($user?->role) {
            'admin' => Course::query(),
            'dosen' => $user->taughtCourses(),
            'mahasiswa' => $user->courses(),
            default => Course::where('status', 'active'),
        };

        $courses = $query
            ->with('lecturer')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($sub) => $sub->where('name', 'like', '%'.$request->q.'%')
                ->orWhere('code', 'like', '%'.$request->q.'%')
            ))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('courses.index', compact('courses'));
    }

    /**
     * Menampilkan formulir penambahan mata kuliah baru.
     */
    public function create(Request $request)
    {
        Gate::authorize('create', Course::class);

        $lecturers = User::where('role', 'dosen')->orderBy('name')->get();
        $createToken = $this->issueCreateFormToken($request, 'courses.create');

        return view('courses.create', compact('lecturers', 'createToken'));
    }

    /**
     * Menyimpan data mata kuliah baru ke database.
     */
    public function store(StoreCourseRequest $request)
    {
        Gate::authorize('create', Course::class);

        if ($this->isDuplicateCreateFormSubmission($request, 'courses.create')) {
            return redirect()->route('courses.index')
                ->with('info', 'Mata kuliah tersebut sudah tersimpan sebelumnya.');
        }

        Course::create($request->validated());

        return redirect()->route('courses.index')->with('success', 'Mata kuliah berhasil ditambahkan.');
    }

    /**
     * Menampilkan detail satu mata kuliah beserta relasinya.
     */
    public function show(Course $course)
    {
        Gate::authorize('view', $course);

        $user = auth()->user();

        $course->load([
            'lecturer',
            'materials.course',
            'assignments' => function ($query) use ($user) {
                if ($user?->role === 'mahasiswa') {
                    $query->where('status', '!=', 'draft')
                        ->with(['submissions' => fn ($subQ) => $subQ->where('user_id', $user->id)]);
                }
                $query->withCount('submissions')->latest();
            },
            'assignments.course',
        ])->loadCount('students');

        $pesertaStudents = $course->students()
            ->select(['users.id', 'users.name', 'users.nim_nip'])
            ->orderBy('name')
            ->get();

        $availableStudents = collect();
        if ($user && $user->can('enroll', $course)) {
            $enrolledIds = $pesertaStudents->pluck('id');
            $availableStudents = User::where('role', 'mahasiswa')
                ->select(['id', 'name', 'nim_nip'])
                ->whereNotIn('id', $enrolledIds)
                ->orderBy('name')
                ->limit(200)
                ->get();
        }

        $enrolledStudents = $course->students()->orderBy('name')->paginate(10, ['*'], 'students_page')->withQueryString();

        return view('courses.show', compact('course', 'availableStudents', 'enrolledStudents', 'pesertaStudents'));
    }

    /**
     * Menampilkan formulir edit mata kuliah.
     */
    public function edit(Course $course)
    {
        Gate::authorize('update', $course);

        $lecturers = User::where('role', 'dosen')->orderBy('name')->get();

        return view('courses.edit', compact('course', 'lecturers'));
    }

    /**
     * Memperbarui data mata kuliah di database.
     */
    public function update(UpdateCourseRequest $request, Course $course)
    {
        Gate::authorize('update', $course);

        $data = $request->validated();
        if (auth()->user()?->role !== 'admin') {
            $data['lecturer_id'] = $course->lecturer_id;
        }

        $course->update($data);

        return redirect()->route('courses.index')->with('success', 'Mata kuliah berhasil diperbarui.');
    }

    /**
     * Menghapus data mata kuliah dari database.
     */
    public function destroy(Course $course)
    {
        Gate::authorize('delete', $course);

        $course->delete();

        return redirect()->route('courses.index')->with('success', 'Mata kuliah berhasil dihapus.');
    }

    /**
     * Mendaftarkan satu atau banyak mahasiswa ke mata kuliah (Admin atau Dosen Pengampu).
     */
    public function enroll(Request $request, Course $course)
    {
        Gate::authorize('enroll', $course);

        $validated = $request->validate([
            'student_id' => ['required_without:student_ids', 'nullable', 'integer', 'exists:users,id'],
            'student_ids' => ['required_without:student_id', 'array', 'min:1'],
            'student_ids.*' => ['required', 'integer', 'exists:users,id'],
        ], [
            'student_id.required_without' => 'Silakan pilih minimal satu mahasiswa yang ingin didaftarkan.',
            'student_ids.required_without' => 'Silakan pilih minimal satu mahasiswa yang ingin didaftarkan.',
            'student_ids.min' => 'Silakan pilih minimal satu mahasiswa yang ingin didaftarkan.',
            'student_id.exists' => 'Mahasiswa yang dipilih tidak valid.',
            'student_ids.*.exists' => 'Terdapat mahasiswa yang dipilih tidak valid.',
        ]);

        // Kompatibilitas pendaftaran satuan lewat parameter student_id
        if (! empty($validated['student_id']) && empty($validated['student_ids'])) {
            $student = User::where('id', $validated['student_id'])->where('role', 'mahasiswa')->firstOrFail();

            if ($course->students()->where('user_id', $student->id)->exists()) {
                return back()->with('info', "Mahasiswa {$student->name} sudah terdaftar pada kelas ini.");
            }

            $course->students()->attach($student->id, ['enrolled_at' => now()]);

            return back()->with('success', "Mahasiswa {$student->name} ({$student->nim_nip}) berhasil didaftarkan ke kelas ini.");
        }

        // Pendaftaran banyak mahasiswa sekaligus (multi-select / select all)
        $requestedIds = collect($validated['student_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $students = User::whereIn('id', $requestedIds)
            ->where('role', 'mahasiswa')
            ->get(['id', 'name', 'nim_nip']);

        if ($students->isEmpty() || $students->count() !== $requestedIds->count()) {
            abort(404);
        }

        $alreadyEnrolledIds = $course->students()
            ->whereIn('users.id', $students->pluck('id'))
            ->pluck('users.id')
            ->all();

        $newStudents = $students->reject(fn ($s) => in_array($s->id, $alreadyEnrolledIds, true));

        if ($newStudents->isEmpty()) {
            return redirect()->to(route('courses.show', $course).'#peserta-mahasiswa')
                ->with('info', 'Seluruh mahasiswa yang dipilih sudah terdaftar pada kelas ini.');
        }

        $now = now();
        $attachPayload = $newStudents
            ->mapWithKeys(fn ($s) => [$s->id => ['enrolled_at' => $now]])
            ->all();

        $course->students()->attach($attachPayload);

        $count = $newStudents->count();
        $skippedCount = count($alreadyEnrolledIds);

        if ($count === 1) {
            $only = $newStudents->first();
            $message = "Mahasiswa {$only->name} ({$only->nim_nip}) berhasil didaftarkan ke kelas ini.";
        } else {
            $message = "{$count} mahasiswa berhasil didaftarkan ke kelas ini.";
        }

        if ($skippedCount > 0) {
            $message .= " ({$skippedCount} mahasiswa sudah terdaftar sebelumnya.)";
        }

        return redirect()->to(route('courses.show', $course).'#peserta-mahasiswa')
            ->with('success', $message);
    }

    /**
     * Mengeluarkan mahasiswa dari mata kuliah (Admin atau Dosen Pengampu).
     */
    public function unenroll(Course $course, User $student)
    {
        Gate::authorize('unenroll', $course);

        $course->students()->detach($student->id);

        return back()->with('success', "Mahasiswa {$student->name} ({$student->nim_nip}) berhasil dikeluarkan dari kelas ini.");
    }
}
