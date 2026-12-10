{{-- Halaman Daftar Semua Pengumpulan Tugas pada Mata Kuliah (Khusus Dosen / Admin) --}}
<x-layout title="Pengumpulan: {{ $course->name }} - KampusLMS"
    :backUrl="route('courses.show', $course)"
    :breadcrumbs="[
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Mata Kuliah', 'url' => route('courses.index')],
        ['label' => $course->name, 'url' => route('courses.show', $course)],
        ['label' => 'Pengumpulan']
    ]">

    {{-- 1. Header Ringkas Mata Kuliah & Metrik --}}
    <div class="card-modern" style="margin-bottom: 0.85rem; padding: 1rem 1.25rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.4rem; margin-bottom: 0.25rem;">
                    <span class="badge-code-modern" style="font-size: 0.72rem; padding: 0.1rem 0.45rem;">{{ $course->code }}</span>
                    <span style="font-size: 0.75rem; color: #64748b; font-weight: 600;">{{ $course->sks }} SKS</span>
                </div>
                <h1 style="font-size: 1.35rem; font-weight: 800; color: #0f172a; margin: 0;">
                    Pengumpulan Tugas: {{ $course->name }}
                </h1>
            </div>

            {{-- Metrik Ringkas --}}
            <div style="display: flex; gap: 0.45rem; flex-wrap: wrap;">
                <span class="badge" style="background: #f1f5f9; color: #334155; font-size: 0.75rem; font-weight: 700; padding: 0.35rem 0.65rem; border-radius: 8px;">
                    {{ $totalSubmissions }} Total
                </span>
                <span class="badge" style="background: #fffbeb; color: #b45309; border: 1px solid #fde68a; font-size: 0.75rem; font-weight: 700; padding: 0.35rem 0.65rem; border-radius: 8px;">
                    {{ $ungradedCount }} Belum Dinilai
                </span>
                <span class="badge" style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-size: 0.75rem; font-weight: 700; padding: 0.35rem 0.65rem; border-radius: 8px;">
                    {{ $gradedCount }} Dinilai
                </span>
            </div>
        </div>
    </div>

    {{-- 2. Filter Bar Ramping --}}
    <div class="card-modern" style="margin-bottom: 0.75rem; padding: 0.7rem 0.9rem;">
        <form action="{{ route('courses.submissions', $course) }}" method="GET" class="course-submissions-filter-form">
            <select name="assignment_id" class="per-page-select course-sub-select-assignment">
                <option value="">Semua Tugas ({{ $assignments->count() }})</option>
                @foreach ($assignments as $asg)
                    <option value="{{ $asg->id }}" {{ request('assignment_id') == $asg->id ? 'selected' : '' }}>
                        {{ $asg->title }}
                    </option>
                @endforeach
            </select>

            <select name="status" class="per-page-select course-sub-select-status">
                <option value="">Semua Status</option>
                <option value="ungraded" {{ request('status') === 'ungraded' ? 'selected' : '' }}>Belum Dinilai</option>
                <option value="graded" {{ request('status') === 'graded' ? 'selected' : '' }}>Sudah Dinilai</option>
            </select>

            <button type="submit" class="btn btn-primary btn-sm" style="font-weight: 600;">
                Filter
            </button>
            @if (request()->hasAny(['assignment_id', 'status']))
                <a href="{{ route('courses.submissions', $course) }}" class="btn btn-secondary btn-sm" title="Reset filter">
                    ✕
                </a>
            @endif
        </form>
    </div>

    {{-- 3A. Mobile View (<= 767px): Tabel Ringkas (Nama, NIM, Status -> Klik langsung ke halaman beri nilai) --}}
    <div class="submission-mobile-cards mobile-table-wrapper">
        @if ($submissions->isNotEmpty())
            <div class="card mobile-sub-table-card">
                <table class="table mobile-sub-table">
                    <thead>
                        <tr>
                            <th>Nama Mahasiswa</th>
                            <th class="col-msub-nim">NIM</th>
                            <th class="col-msub-status">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($submissions as $submission)
                            @php
                                $hasGrade = $submission->grade !== null;
                                $score = $submission->grade?->score;
                            @endphp
                            <tr class="msub-summary-row" onclick="window.location='{{ route('submissions.show', $submission) }}'">
                                <td class="col-msub-name">
                                    <div>{{ $submission->student?->name ?? 'Mahasiswa' }}</div>
                                    <div class="msub-sub-assignment" title="{{ $submission->assignment?->title ?? '-' }}">{{ $submission->assignment?->short_title ?? '-' }}</div>
                                </td>
                                <td class="col-msub-nim">{{ $submission->student?->nim_nip ?? '-' }}</td>
                                <td class="col-msub-status">
                                    <div class="msub-status-stack">
                                        @if ($hasGrade)
                                            <span class="badge msub-badge-graded">Nilai: {{ $score }}</span>
                                        @elseif ($submission->is_late)
                                            <span class="badge msub-badge-late">Terlambat</span>
                                        @else
                                            <span class="badge msub-badge-pending">Belum Dinilai</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="card-modern empty-state-card" style="text-align: center; padding: 2rem 1rem; color: #64748b; font-size: 0.85rem;">
                @if (request()->hasAny(['assignment_id', 'status']))
                    <p class="empty-state-text" style="margin-bottom: 0.75rem;">Tidak ada pengumpulan yang sesuai dengan filter.</p>
                    <a href="{{ route('courses.submissions', $course) }}" class="btn btn-secondary btn-sm">Atur Ulang Filter</a>
                @else
                    <p class="empty-state-text" style="margin-bottom: 0.75rem;">Belum ada pengumpulan tugas dari mahasiswa di mata kuliah ini.</p>
                    <a href="{{ route('courses.show', $course) }}" class="btn btn-secondary btn-sm">Kembali ke Detail Mata Kuliah</a>
                @endif
            </div>
        @endif
    </div>

    {{-- 3B. Desktop View (> 767px): Tabel Rapi dan Bersih --}}
    <div class="submission-desktop-table card-modern" style="padding: 0; overflow: hidden;">
        <div style="overflow-x: auto;">
            <table class="grade-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: left;">
                        <th style="padding: 0.75rem 1rem; font-size: 0.78rem; font-weight: 700; color: #475569; text-transform: uppercase;">Mahasiswa</th>
                        <th style="padding: 0.75rem 1rem; font-size: 0.78rem; font-weight: 700; color: #475569; text-transform: uppercase;">Tugas</th>
                        <th style="padding: 0.75rem 1rem; font-size: 0.78rem; font-weight: 700; color: #475569; text-transform: uppercase;">Dikumpulkan</th>
                        <th style="padding: 0.75rem 1rem; font-size: 0.78rem; font-weight: 700; color: #475569; text-transform: uppercase;">Status</th>
                        <th style="padding: 0.75rem 1rem; font-size: 0.78rem; font-weight: 700; color: #475569; text-transform: uppercase; text-align: center;">Nilai</th>
                        <th style="padding: 0.75rem 1rem; font-size: 0.78rem; font-weight: 700; color: #475569; text-transform: uppercase; text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($submissions as $submission)
                        @php
                            $hasGrade = $submission->grade !== null;
                            $score = $submission->grade?->score;
                            $maxScore = $submission->assignment?->max_score ?? 100;
                        @endphp
                        <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.15s ease;">
                            {{-- Mahasiswa --}}
                            <td style="padding: 0.75rem 1rem;">
                                <div style="font-weight: 700; color: #0f172a; font-size: 0.875rem;">
                                    {{ $submission->student?->name ?? 'Mahasiswa' }}
                                </div>
                                <div style="font-size: 0.72rem; color: #64748b;">
                                    {{ $submission->student?->nim_nip ?? $submission->student?->email }}
                                </div>
                            </td>

                            {{-- Tugas --}}
                            <td style="padding: 0.75rem 1rem;">
                                <div style="font-weight: 600; color: #1e293b; font-size: 0.85rem;" title="{{ $submission->assignment?->title ?? '-' }}">
                                    {{ $submission->assignment?->short_title ?? '-' }}
                                </div>
                            </td>

                            {{-- Tanggal Kumpul --}}
                            <td style="padding: 0.75rem 1rem;">
                                <div style="font-size: 0.8rem; color: #334155;">
                                    {{ $submission->submitted_at ? $submission->submitted_at->translatedFormat('d M Y, H:i') . ' WITA' : '-' }}
                                </div>
                                @if ($submission->is_late)
                                    <span class="badge" style="background: #fef2f2; color: #dc2626; font-size: 0.65rem; padding: 0.05rem 0.35rem; border-radius: 4px; font-weight: 600;">
                                        Terlambat
                                    </span>
                                @else
                                    <span class="badge" style="background: #ecfdf5; color: #059669; font-size: 0.65rem; padding: 0.05rem 0.35rem; border-radius: 4px; font-weight: 600;">
                                        Tepat Waktu
                                    </span>
                                @endif
                            </td>

                            {{-- Status Penilaian --}}
                            <td style="padding: 0.75rem 1rem;">
                                @if ($hasGrade)
                                    <span class="badge" style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-size: 0.72rem; padding: 0.15rem 0.5rem; border-radius: 6px; font-weight: 700;">
                                        Dinilai
                                    </span>
                                @elseif ($submission->is_late)
                                    <span class="badge" style="background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; font-size: 0.72rem; padding: 0.15rem 0.5rem; border-radius: 6px; font-weight: 700;">
                                        Terlambat
                                    </span>
                                @else
                                    <span class="badge" style="background: #fffbeb; color: #b45309; border: 1px solid #fde68a; font-size: 0.72rem; padding: 0.15rem 0.5rem; border-radius: 6px; font-weight: 700;">
                                        Belum Dinilai
                                    </span>
                                @endif
                            </td>

                            {{-- Nilai --}}
                            <td style="padding: 0.75rem 1rem; text-align: center;">
                                @if ($hasGrade)
                                    <span style="font-size: 0.95rem; font-weight: 800; color: #0f172a;">{{ $score }}</span>
                                    <span style="font-size: 0.72rem; color: #64748b;">/{{ $maxScore }}</span>
                                @else
                                    <span style="font-size: 0.85rem; color: #94a3b8;">&mdash;</span>
                                @endif
                            </td>

                            {{-- Aksi --}}
                            <td style="padding: 0.75rem 1rem; text-align: right;">
                                @php
                                    $isAdmin = auth()->user()?->role === 'admin';
                                @endphp
                                <a href="{{ route('submissions.show', $submission) }}"
                                   class="btn {{ ($isAdmin || $hasGrade) ? 'btn-secondary' : 'btn-primary' }} btn-sm"
                                   style="font-size: 0.78rem; padding: 0.3rem 0.65rem; text-decoration: none;"
                                   title="{{ $isAdmin ? 'Lihat Detail Pengumpulan' : ($hasGrade ? 'Lihat / Edit Nilai' : 'Beri Nilai') }}">
                                    {{ ($isAdmin || $hasGrade) ? 'Lihat' : 'Beri Nilai' }} &rarr;
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 2.5rem 1rem; color: #64748b; font-size: 0.875rem;">
                                @if (request()->hasAny(['assignment_id', 'status']))
                                    <div style="margin-bottom: 0.65rem;">Tidak ada pengumpulan yang sesuai dengan filter.</div>
                                    <a href="{{ route('courses.submissions', $course) }}" class="btn btn-secondary btn-sm">Atur Ulang Filter</a>
                                @else
                                    <div style="margin-bottom: 0.65rem;">Belum ada pengumpulan tugas dari mahasiswa di mata kuliah ini.</div>
                                    <a href="{{ route('courses.show', $course) }}" class="btn btn-secondary btn-sm">Kembali ke Detail Mata Kuliah</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- 4. Paginasi --}}
    @if ($submissions->hasPages())
        <div style="margin-top: 0.75rem;">
            {{ $submissions->links() }}
        </div>
    @endif

</x-layout>
