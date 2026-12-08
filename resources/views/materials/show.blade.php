{{-- Halaman Detail Materi Perkuliahan --}}
<x-layout title="Materi: {{ $material->title }} - KampusLMS"
    :backUrl="route('courses.show', $material->course_id)"
    :breadcrumbs="[
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Mata Kuliah', 'url' => route('courses.index')],
        ['label' => $material->course->name, 'url' => route('courses.show', $material->course)],
        ['label' => $material->title]
    ]">

    <div class="card-modern material-detail-card" style="max-width: 900px; margin: 0 auto;">
        {{-- Header Materi --}}
        <div class="material-detail-header">
            <div class="material-detail-head-main">
                <div class="material-detail-badges">
                    <span class="badge-code-modern" style="font-size: 0.75rem;">{{ $material->course->code ?? 'MATERI' }}</span>
                    <span class="badge" style="background: #eff6ff; color: #2563eb; font-size: 0.75rem; font-weight: 700; border-radius: 6px; padding: 0.2rem 0.5rem;">
                        Tipe: {{ match($material->type) { 'file' => 'Berkas', 'link' => 'Tautan', 'text' => 'Teks', default => ucfirst($material->type) } }}
                    </span>
                </div>
                <h1 class="material-detail-title">
                    {{ $material->title }}
                </h1>
                <p class="material-detail-meta">
                    Diunggah pada {{ $material->created_at?->translatedFormat('d M Y, H:i') }} WITA &bull; Mata Kuliah: <strong>{{ $material->course->name }}</strong>
                </p>
            </div>

            @canany(['update', 'delete'], $material)
                <div class="material-detail-actions">
                    @can('update', $material)
                        <a href="{{ route('materials.edit', $material) }}" class="btn-open-class" style="color: #d97706; border-color: #fde68a;">
                            Edit
                        </a>
                    @endcan
                    @can('delete', $material)
                        <form action="{{ route('materials.destroy', $material) }}" method="POST" onsubmit="return confirm('Hapus materi ini?');" style="display: inline-flex; margin: 0;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-open-class" style="color: #dc2626; border-color: #fecaca; background: #fef2f2;">
                                Hapus
                            </button>
                        </form>
                    @endcan
                </div>
            @endcanany
        </div>

        {{-- Deskripsi / Catatan Materi --}}
        <div class="material-desc-section {{ ($material->original_name || $material->file_path || ($material->type === 'link' && $material->external_url)) ? '' : 'is-last' }}">
            <h3 class="material-section-heading">Keterangan Materi:</h3>
            <div class="material-desc-box">{{ $material->description ?: 'Tidak ada keterangan tambahan yang dicantumkan.' }}</div>
        </div>

        {{-- Berkas Lampiran atau Tautan Eksternal --}}
        @if($material->original_name || $material->file_path)
            <div class="material-attachment-card">
                <div class="material-attachment-info">
                    <strong class="material-attachment-title">Berkas Materi Unduhan</strong>
                    <p class="material-attachment-meta">{{ $material->original_name ?? 'Berkas Perkuliahan' }}</p>
                </div>
                <a href="{{ route('materials.download', $material) }}" class="filter-btn-primary material-attachment-btn">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <polyline points="7 10 12 15 17 10"/>
                        <line x1="12" y1="15" x2="12" y2="3"/>
                    </svg>
                    Unduh Berkas
                </a>
            </div>
        @elseif($material->type === 'link' && $material->external_url)
            <div class="material-attachment-card">
                <div class="material-attachment-info">
                    <strong class="material-attachment-title">Tautan Eksternal Perkuliahan</strong>
                    <p class="material-attachment-meta">{{ $material->external_url }}</p>
                </div>
                <a href="{{ $material->external_url }}" target="_blank" rel="noopener noreferrer" class="filter-btn-primary material-attachment-btn">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/>
                        <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>
                    </svg>
                    Buka Tautan
                </a>
            </div>
        @endif
    </div>

</x-layout>
