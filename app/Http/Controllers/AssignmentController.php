<?php

namespace App\Http\Controllers;

use App\Events\AssignmentPublished;
use App\Http\Controllers\Concerns\PreventsDuplicateFormSubmission;
use App\Models\Assignment;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AssignmentController extends Controller
{
    use PreventsDuplicateFormSubmission;

    /**
     * Menampilkan daftar tugas untuk mata kuliah tertentu.
     */
    public function index(Course $course)
    {
        Gate::authorize('view', $course);

        $query = $course->assignments()
            ->with(['course', 'submissions'])
            ->withCount('submissions')
            ->latest();

        if (auth()->user()?->role === 'mahasiswa') {
            $query->where('status', '!=', 'draft');
        }

        $assignments = $query->paginate(10);

        return view('assignments.index', compact('course', 'assignments'));
    }

    /**
     * Menampilkan formulir penambahan tugas baru.
     */
    public function create(Request $request, Course $course)
    {
        Gate::authorize('create', [Assignment::class, $course]);

        $createToken = $this->issueCreateFormToken($request, "assignments.create.{$course->id}");

        return view('assignments.create', compact('course', 'createToken'));
    }

    /**
     * Menyimpan tugas baru ke database.
     */
    public function store(Request $request, Course $course)
    {
        Gate::authorize('create', [Assignment::class, $course]);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'instructions' => ['nullable', 'string'],
            'due_at' => ['required', 'date'],
            'max_score' => ['required', 'integer', 'between:1,100'],
            'allow_late' => ['boolean'],
            'status' => ['required', 'in:draft,published,closed'],
        ]);

        if ($this->isDuplicateCreateFormSubmission($request, "assignments.create.{$course->id}")) {
            return redirect()->route('courses.show', $course)
                ->with('info', 'Tugas tersebut sudah tersimpan sebelumnya.');
        }

        $validated['created_by'] = auth()->id() ?? $course->lecturer_id;
        $validated['instructions'] = $validated['instructions'] ?? '';
        $assignment = $course->assignments()->create($validated);

        if ($assignment->status === 'published') {
            AssignmentPublished::dispatch($assignment);
        }

        return redirect()->route('courses.show', $course)->with('success', 'Tugas perkuliahan berhasil dibuat.');
    }

    /**
     * Menampilkan detail satu tugas (shallow route).
     */
    public function show(Assignment $assignment)
    {
        Gate::authorize('view', $assignment);

        $assignment->load(['course', 'rubric.criteria.levels', 'submissions.assignment.course', 'submissions.student', 'submissions.grade']);

        return view('assignments.show', compact('assignment'));
    }

    /**
     * Menampilkan form edit tugas.
     */
    public function edit(Assignment $assignment)
    {
        Gate::authorize('update', $assignment);

        return view('assignments.edit', compact('assignment'));
    }

    /**
     * Memperbarui data tugas.
     */
    public function update(Request $request, Assignment $assignment)
    {
        Gate::authorize('update', $assignment);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'instructions' => ['nullable', 'string'],
            'due_at' => ['required', 'date'],
            'max_score' => ['required', 'integer', 'between:1,100'],
            'allow_late' => ['boolean'],
            'status' => ['required', 'in:draft,published,closed'],
        ]);

        if ($this->isDuplicateCreateFormSubmission($request, "assignments.create.{$course->id}")) {
            return redirect()->route('courses.show', $course)
                ->with('info', 'Tugas tersebut sudah tersimpan sebelumnya.');
        }

        $validated['instructions'] = $validated['instructions'] ?? '';
        $wasDraft = $assignment->status === 'draft';
        $assignment->update($validated);

        if ($assignment->status === 'published' && $wasDraft) {
            AssignmentPublished::dispatch($assignment);
        }

        return redirect()->route('assignments.show', $assignment)->with('success', 'Data tugas berhasil diperbarui.');
    }

    /**
     * Menghapus tugas.
     */
    public function destroy(Assignment $assignment)
    {
        Gate::authorize('delete', $assignment);

        $course = $assignment->course;
        $assignment->delete();

        return redirect()->route('courses.show', $course)->with('success', 'Tugas berhasil dihapus.');
    }
}
