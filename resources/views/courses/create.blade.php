<x-layout title="Tambah Mata Kuliah - KampusLMS"
    :backUrl="route('courses.index')"
    :breadcrumbs="[
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Mata Kuliah', 'url' => route('courses.index')],
        ['label' => 'Tambah Mata Kuliah']
    ]">

    {{-- Header Judul di Luar Form Card (Sesuai Referensi Gambar 1) --}}
    <div style="margin-top: 1.25rem; margin-bottom: 1.5rem;">
        <h1 style="font-size: 1.85rem; font-weight: 800; color: #0f172a; margin: 0 0 0.35rem 0; letter-spacing: -0.02em;">
            Tambah Mata Kuliah Baru
        </h1>
        <p style="font-size: 0.95rem; color: #64748b; margin: 0; line-height: 1.4;">
            Lengkapi formulir di bawah ini untuk mendaftarkan mata kuliah baru ke sistem
        </p>
    </div>

    <div class="form-card" style="margin-top: 0;">
        <form action="{{ route('courses.store') }}" method="POST" data-prevent-resubmit="1" data-has-errors="{{ $errors->any() ? '1' : '0' }}">
            @csrf
            @if (! empty($createToken))
                <input type="hidden" name="_create_token" value="{{ $createToken }}">
            @endif

            <div class="form-group">
                <label for="code" class="form-label">Kode Mata Kuliah <span style="color: #dc2626;">*</span></label>
                <input type="text" name="code" id="code" class="form-control @error('code') is-invalid @enderror" value="{{ old('code') }}" placeholder="Contoh: SI206" required>
                <p class="form-hint">Kode unik mata kuliah (maksimal 20 karakter, contoh: SI101, SI206).</p>
                @error('code')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label for="name" class="form-label">Nama Mata Kuliah <span style="color: #dc2626;">*</span></label>
                <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" placeholder="Contoh: Pemrograman Berorientasi Objek" required>
                @error('name')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label for="description" class="form-label">Deskripsi Mata Kuliah</label>
                <textarea name="description" id="description" class="form-control @error('description') is-invalid @enderror" rows="3" placeholder="Ringkasan silabus dan capaian pembelajaran mata kuliah">{{ old('description') }}</textarea>
                @error('description')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="sks" class="form-label">Bobot SKS <span style="color: #dc2626;">*</span></label>
                    <input type="number" name="sks" id="sks" class="form-control @error('sks') is-invalid @enderror" value="{{ old('sks', 3) }}" min="1" max="6" required>
                    @error('sks')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="status" class="form-label">Status <span style="color: #dc2626;">*</span></label>
                    <select name="status" id="status" class="form-select @error('status') is-invalid @enderror" required>
                        <option value="draft" {{ old('status') === 'draft' ? 'selected' : '' }}>Draf</option>
                        <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Aktif</option>
                        <option value="archived" {{ old('status') === 'archived' ? 'selected' : '' }}>Diarsipkan</option>
                    </select>
                    @error('status')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="form-group">
                <label for="lecturer_id" class="form-label">Dosen Pengampu <span style="color: #dc2626;">*</span></label>
                <select name="lecturer_id" id="lecturer_id" class="form-select @error('lecturer_id') is-invalid @enderror" required>
                    <option value="">-- Pilih Dosen Pengampu --</option>
                    @foreach ($lecturers as $lecturer)
                        <option value="{{ $lecturer->id }}" {{ old('lecturer_id') == $lecturer->id ? 'selected' : '' }}>
                            {{ $lecturer->name }} ({{ $lecturer->nim_nip ?? 'NIP Belum Ada' }})
                        </option>
                    @endforeach
                </select>
                @error('lecturer_id')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-actions-row">
                <a href="{{ route('courses.index') }}" class="btn btn-secondary">
                    Batal
                </a>
                <button type="submit" class="btn btn-primary">
                    Simpan Mata Kuliah
                </button>
            </div>
        </form>
    </div>

</x-layout>
