<x-layout title="Edit Tugas: {{ $assignment->title }}"
    :backUrl="route('assignments.show', $assignment)"
    :breadcrumbs="[
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Mata Kuliah', 'url' => route('courses.index')],
        ['label' => $assignment->course->name, 'url' => route('courses.show', $assignment->course)],
        ['label' => $assignment->title, 'url' => route('assignments.show', $assignment)],
        ['label' => 'Edit Tugas']
    ]">
    <div class="assignment-form-card">
        <div class="assignment-form-header">
            <h1>Edit Tugas Perkuliahan</h1>
            <p>Mata Kuliah: <strong>{{ $assignment->course->name }}</strong></p>
        </div>

        <form action="{{ route('assignments.update', $assignment) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="assignment-form-group">
                <label class="assignment-form-label">Judul Tugas <span>*</span></label>
                <input type="text" name="title" value="{{ old('title', $assignment->title) }}" required class="form-control assignment-form-input">
                @error('title')
                    <p class="assignment-form-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="assignment-form-grid">
                <div>
                    <label class="assignment-form-label">Batas Waktu <span>*</span></label>
                    <input type="datetime-local" name="due_at" value="{{ old('due_at', $assignment->due_at?->format('Y-m-d\TH:i')) }}" required class="form-control assignment-form-input">
                    @error('due_at')
                        <p class="assignment-form-error">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="assignment-form-label">Nilai Maks <span>*</span></label>
                    <input type="number" name="max_score" min="1" max="100" value="{{ old('max_score', $assignment->max_score) }}" required class="form-control assignment-form-input">
                    @error('max_score')
                        <p class="assignment-form-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="assignment-form-grid">
                <div>
                    <label class="assignment-form-label">Status Tugas <span>*</span></label>
                    <select name="status" required class="form-control assignment-form-input">
                        <option value="published" {{ old('status', $assignment->status) === 'published' ? 'selected' : '' }}>Diterbitkan</option>
                        <option value="draft" {{ old('status', $assignment->status) === 'draft' ? 'selected' : '' }}>Draf</option>
                        <option value="closed" {{ old('status', $assignment->status) === 'closed' ? 'selected' : '' }}>Ditutup</option>
                    </select>
                    @error('status')
                        <p class="assignment-form-error">{{ $message }}</p>
                    @enderror
                </div>
                <div class="assignment-form-checkbox-wrap">
                    <label class="assignment-form-checkbox">
                        <input type="hidden" name="allow_late" value="0">
                        <input type="checkbox" name="allow_late" value="1" {{ old('allow_late', $assignment->allow_late ? '1' : '0') == '1' ? 'checked' : '' }}>
                        <span>Izinkan Pengumpulan Terlambat</span>
                    </label>
                </div>
            </div>

            <div class="assignment-form-group" style="margin-bottom: 1.25rem;">
                <label class="assignment-form-label">Petunjuk Pengerjaan</label>
                <textarea name="instructions" rows="4" class="form-control assignment-form-input">{{ old('instructions', $assignment->instructions) }}</textarea>
                @error('instructions')
                    <p class="assignment-form-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-actions-row">
                <a href="{{ route('assignments.show', $assignment) }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</x-layout>
