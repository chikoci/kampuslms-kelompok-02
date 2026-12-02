<x-layout title="Rekap Nilai Kelas - {{ $course->name }} - KampusLMS"
    :backUrl="route('courses.show', $course)"
    :breadcrumbs="[
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Mata Kuliah', 'url' => route('courses.index')],
        ['label' => $course->name, 'url' => route('courses.show', $course)],
        ['label' => 'Rekap Nilai Kelas']
    ]">

    <div class="card-modern" style="margin-bottom: 2rem;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem;">
            <div>
                <span class="badge badge-primary" style="font-size: 0.8rem; margin-bottom: 0.5rem;">{{ $course->code }}</span>
                <h1 class="page-title" style="margin: 0.25rem 0 0.5rem 0;">Rekapitulasi Nilai Akademik Kelas</h1>
                <p class="text-muted" style="margin: 0;">
                    Mata Kuliah: <strong>{{ $course->name }}</strong> | Dosen Pengampu: <strong>{{ $course->lecturer->name }}</strong>
                </p>
            </div>
            <div class="grades-header-stats">
                <div class="card grades-stat-card">
                    <div class="grades-stat-lbl">TOTAL MAHASISWA</div>
                    <div class="grades-stat-val">{{ $students->total() }}</div>
                </div>
                <div class="card grades-stat-card">
                    <div class="grades-stat-lbl">TOTAL TUGAS</div>
                    <div class="grades-stat-val is-accent">{{ $assignments->count() }}</div>
                </div>
            </div>
        </div>
    </div>

    @if ($students->isEmpty())
        <div class="card" style="text-align: center; padding: 3rem 1.5rem; background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0;">
            <p class="text-muted" style="margin: 0 0 0.85rem 0;">Belum ada mahasiswa yang terdaftar di mata kuliah ini.</p>
            <a href="{{ route('courses.show', $course) }}#peserta-mahasiswa" class="btn btn-primary btn-sm">Kelola Peserta Kelas</a>
        </div>
    @elseif ($assignments->isEmpty())
        <div class="card" style="text-align: center; padding: 3rem 1.5rem; background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0;">
            <p class="text-muted" style="margin: 0 0 0.85rem 0;">Belum ada tugas yang dibuat pada mata kuliah ini.</p>
            @can('create', [\App\Models\Assignment::class, $course])
                <a href="{{ route('courses.assignments.create', $course) }}" class="btn btn-primary btn-sm">+ Buat Tugas Pertama</a>
            @endcan
        </div>
    @else
        <div class="submissions-toolbar-row">
            <div class="submissions-toolbar-count">
                Menampilkan <strong>{{ $students->firstItem() }}–{{ $students->lastItem() }}</strong> dari <strong>{{ $students->total() }}</strong> mahasiswa
            </div>
            <form method="GET" action="{{ route('courses.grades', $course) }}" class="submissions-toolbar-form">
                <label for="per_page">Tampilkan:</label>
                <select id="per_page" name="per_page" onchange="this.form.submit()" class="per-page-select">
                    @foreach ($allowedPerPage as $option)
                        <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }} / halaman</option>
                    @endforeach
                </select>
            </form>
        </div>

        {{-- Tabel Rekap Nilai Ringkas (No, Nama, NIM, Rata-rata -> Klik Baris untuk Detail Tugas) --}}
        <div class="card grades-summary-table-card">
            <table class="table grades-summary-table">
                <thead>
                    <tr>
                        <th class="col-grade-no">No</th>
                        <th>Nama Mahasiswa</th>
                        <th class="col-grade-nim">NIM</th>
                        <th class="col-grade-avg">Rata-rata</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($matrix as $index => $row)
                        @php
                            $rowNum = $students->firstItem() + $index;
                            $sId = $row->student->id;
                        @endphp
                        <tr class="grade-summary-row" id="grade-summary-row-{{ $sId }}" onclick="toggleCourseStudentGrade('{{ $sId }}')">
                            <td class="col-grade-no">{{ $rowNum }}</td>
                            <td class="col-grade-name">{{ $row->student->name }}</td>
                            <td class="col-grade-nim">{{ $row->student->nim_nip ?? '-' }}</td>
                            <td class="col-grade-avg">
                                <div class="grade-avg-cell">
                                    @if ($row->average !== null)
                                        <span class="badge grade-avg-badge">{{ $row->average }}</span>
                                    @else
                                        <span class="grade-avg-empty">-</span>
                                    @endif
                                    <span class="grade-row-chevron" id="student-chevron-box-{{ $sId }}" aria-hidden="true">
                                        <svg id="student-chevron-icon-{{ $sId }}" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="6 9 12 15 18 9"/>
                                        </svg>
                                    </span>
                                </div>
                            </td>
                        </tr>
                        <tr id="student-grade-body-{{ $sId }}" class="grade-detail-row" style="display: none;">
                            <td colspan="4" class="grade-detail-cell">
                                <div class="grade-detail-inner">
                                    <div class="grade-detail-heading">Rincian Nilai Tugas &mdash; {{ $row->student->name }}</div>
                                    <div class="grade-detail-list">
                                        @foreach ($assignments as $assignment)
                                            <div class="grade-detail-item">
                                                <div class="grade-detail-info">
                                                    <div class="grade-detail-title" title="{{ $assignment->title }}">{{ $assignment->short_title }}</div>
                                                </div>
                                                <div class="grade-detail-score">
                                                    @if ($row->cells[$assignment->id]->has_grade)
                                                        <a href="{{ route('submissions.show', $row->cells[$assignment->id]->submission) }}" class="grade-score-link">
                                                            <span class="badge grade-detail-score-badge" style="background: {{ $row->cells[$assignment->id]->badge_bg }}; color: {{ $row->cells[$assignment->id]->badge_color }};">
                                                                {{ $row->cells[$assignment->id]->formatted_score }}<span class="grade-detail-max-inline">/{{ $assignment->max_score }}</span>
                                                            </span>
                                                        </a>
                                                    @elseif ($row->cells[$assignment->id]->submission)
                                                        <a href="{{ route('submissions.show', $row->cells[$assignment->id]->submission) }}" class="grade-score-link">
                                                            <span class="badge badge-warning" style="font-size: 0.7rem; padding: 0.2rem 0.45rem;">
                                                                Belum Dinilai
                                                            </span>
                                                        </a>
                                                    @else
                                                        <span class="grade-score-empty">-</span>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <script>
            function toggleCourseStudentGrade(studentId) {
                const targetRow = document.getElementById('student-grade-body-' + studentId);
                if (!targetRow) return;
                const isOpen = targetRow.style.display === 'table-row';

                document.querySelectorAll('.grade-detail-row').forEach(function (el) {
                    el.style.display = 'none';
                });
                document.querySelectorAll('.grade-summary-row').forEach(function (row) {
                    row.classList.remove('is-open');
                });

                if (!isOpen) {
                    targetRow.style.display = 'table-row';
                    const summaryRow = document.getElementById('grade-summary-row-' + studentId);
                    if (summaryRow) summaryRow.classList.add('is-open');
                }
            }
        </script>

        @if ($students->hasPages())
            <div style="margin-top: 1rem;">
                {{ $students->links() }}
            </div>
        @endif
    @endif
</x-layout>
