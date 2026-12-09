<x-layout title="Buat Tugas: {{ $course->name }}"
    :backUrl="route('courses.show', $course)"
    :breadcrumbs="[
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Mata Kuliah', 'url' => route('courses.index')],
        ['label' => $course->name, 'url' => route('courses.show', $course)],
        ['label' => 'Tambah Tugas']
    ]">
    <div class="assignment-form-card">
        <div class="assignment-form-header">
            <h1>Buat Tugas Perkuliahan Baru</h1>
            <p>Mata Kuliah: <strong>{{ $course->name }} ({{ $course->code }})</strong></p>
        </div>

        <form action="{{ route('courses.assignments.store', $course) }}" method="POST" data-prevent-resubmit="1" data-has-errors="{{ $errors->any() ? '1' : '0' }}">
            @csrf
            @if (! empty($createToken))
                <input type="hidden" name="_create_token" value="{{ $createToken }}">
            @endif
            <div class="assignment-form-group">
                <label class="assignment-form-label">Judul Tugas <span>*</span></label>
                <input type="text" name="title" value="{{ old('title') }}" required class="form-control assignment-form-input" placeholder="Contoh: Tugas 2 - Implementasi Policy dan RBAC">
                @error('title')
                    <p class="assignment-form-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="assignment-form-grid">
                <div>
                    <label class="assignment-form-label">Batas Waktu <span>*</span></label>
                    <input type="datetime-local" name="due_at" value="{{ old('due_at') }}" required class="form-control assignment-form-input">
                    @error('due_at')
                        <p class="assignment-form-error">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="assignment-form-label">Nilai Maks <span>*</span></label>
                    <input type="number" name="max_score" min="1" max="100" value="{{ old('max_score', 100) }}" required class="form-control assignment-form-input">
                    @error('max_score')
                        <p class="assignment-form-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="assignment-form-grid">
                <div>
                    <label class="assignment-form-label">Status Tugas <span>*</span></label>
                    <select name="status" required class="form-control assignment-form-input">
                        <option value="published" {{ old('status', 'published') === 'published' ? 'selected' : '' }}>Diterbitkan</option>
                        <option value="draft" {{ old('status') === 'draft' ? 'selected' : '' }}>Draf</option>
                        <option value="closed" {{ old('status') === 'closed' ? 'selected' : '' }}>Ditutup</option>
                    </select>
                    @error('status')
                        <p class="assignment-form-error">{{ $message }}</p>
                    @enderror
                </div>
                <div class="assignment-form-checkbox-wrap">
                    <label class="assignment-form-checkbox">
                        <input type="hidden" name="allow_late" value="0">
                        <input type="checkbox" name="allow_late" value="1" {{ old('allow_late', '1') == '1' ? 'checked' : '' }}>
                        <span>Izinkan Pengumpulan Terlambat</span>
                    </label>
                </div>
            </div>

            <div class="assignment-form-group" style="margin-bottom: 1.25rem;">
                <label class="assignment-form-label">Petunjuk Pengerjaan</label>
                <textarea name="instructions" rows="4" class="form-control assignment-form-input" placeholder="Tuliskan petunjuk pengerjaan tugas, format berkas, dan kriteria penilaian...">{{ old('instructions') }}</textarea>
                @error('instructions')
                    <p class="assignment-form-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-actions-row">
                <a href="{{ route('courses.show', $course) }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Terbitkan Tugas</button>
            </div>
        </form>
    </div>
</x-layout>
