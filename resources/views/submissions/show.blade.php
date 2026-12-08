@php
    $isStaff = auth()->user()?->role === 'dosen' || auth()->user()?->role === 'admin';
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Mata Kuliah', 'url' => route('courses.index')],
        ['label' => $submission->assignment->course->name, 'url' => route('courses.show', $submission->assignment->course)],
        ['label' => $submission->assignment->title, 'url' => route('assignments.show', $submission->assignment)],
    ];
    if ($isStaff) {
        $breadcrumbs[] = ['label' => 'Penilaian Tugas', 'url' => route('assignments.submissions.index', $submission->assignment)];
        $breadcrumbs[] = ['label' => $submission->student->name];
    } else {
        $breadcrumbs[] = ['label' => 'Pengumpulan Saya'];
    }

    $maxScore = (float) ($submission->assignment->max_score ?? 100);
@endphp

<x-layout title="Detail Pengumpulan: {{ $submission->student->name }} - KampusLMS"
    :backUrl="$isStaff ? route('courses.submissions', $submission->assignment->course_id) : route('assignments.show', $submission->assignment_id)"
    :breadcrumbs="$breadcrumbs">

    <div class="submission-detail-container">
        <div class="card-modern sub-detail-shell">

            {{-- 1. Navigasi Cepat Mahasiswa (Previous / Next) untuk Dosen & Admin --}}
            @if($isStaff && isset($totalSubmissions) && $totalSubmissions > 0)
                <div class="submission-nav-bar">
                    <div class="submission-nav-info">
                        <span class="submission-nav-badge">Penilaian</span>
                        <span class="submission-nav-counter">
                            Mahasiswa <strong>{{ $currentIndex }}</strong> / <strong>{{ $totalSubmissions }}</strong>
                        </span>
                    </div>

                    <div class="submission-nav-buttons">
                        @if($prevSubmission)
                            <a href="{{ route('submissions.show', $prevSubmission) }}" class="btn btn-secondary btn-sm nav-track-link sub-nav-btn" title="Nilai Mahasiswa Sebelumnya: {{ $prevSubmission->student->name }}">
                                &larr; Sebelumnya
                            </a>
                        @else
                            <button type="button" class="btn btn-secondary btn-sm sub-nav-btn is-disabled" disabled>
                                &larr; Sebelumnya
                            </button>
                        @endif

                        @if($nextSubmission)
                            <a href="{{ route('submissions.show', $nextSubmission) }}" class="btn btn-primary btn-sm nav-track-link sub-nav-btn" title="Nilai Mahasiswa Berikutnya: {{ $nextSubmission->student->name }}">
                                Berikutnya &rarr;
                            </a>
                        @else
                            <button type="button" class="btn btn-secondary btn-sm sub-nav-btn is-disabled" disabled>
                                Berikutnya &rarr;
                            </button>
                        @endif
                    </div>
                </div>
            @endif

            {{-- 2. Header Informasi Tugas & Status Pengumpulan --}}
            <div class="sub-detail-header">
                <div class="sub-detail-meta-row">
                    <span class="sub-course-pill">
                        {{ $submission->assignment->course->code ?? 'KULIAH' }} &bull; {{ $submission->assignment->course->name }}
                    </span>
                    <span class="badge sub-timing-badge {{ $submission->is_late ? 'is-late' : 'is-ontime' }}">
                        @if($submission->is_late)
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"/>
                                <polyline points="12 6 12 12 16 14"/>
                            </svg>
                            <span>Terlambat</span>
                        @else
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                            <span>Tepat Waktu</span>
                        @endif
                    </span>
                </div>

                <h1 class="sub-detail-title">
                    {{ $submission->assignment->title }}
                </h1>
                <p class="sub-detail-due">
                    <svg width="13.5" height="13.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/>
                        <polyline points="12 6 12 12 16 14"/>
                    </svg>
                    <span>Tenggat: {{ $submission->assignment->due_at ? $submission->assignment->due_at->translatedFormat('d M Y, H:i') . ' WITA' : 'Tidak ditentukan' }}</span>
                </p>
            </div>

            {{-- 3. Identitas Mahasiswa (Hanya untuk Dosen / Admin saat menilai; dihilangkan di halaman Mahasiswa) --}}
            @if($isStaff)
                <div class="sub-student-strip">
                    <div class="sub-student-avatar" aria-hidden="true">
                        {{ strtoupper(substr($submission->student->name ?? 'M', 0, 2)) }}
                    </div>
                    <div class="sub-student-info">
                        <div class="sub-student-name">{{ $submission->student->name ?? 'Mahasiswa' }}</div>
                        <div class="sub-student-nim">NIM: {{ $submission->student->nim_nip ?? '-' }}</div>
                    </div>
                </div>
            @endif

            {{-- 4. Kartu Ringkas: Waktu Pengumpulan, Catatan Mahasiswa, & Berkas Lampiran --}}
            <div class="sub-summary-card">
                <div class="sub-summary-time-row">
                    <div class="sub-summary-time-left">
                        <span class="sub-summary-lbl">Dikumpulkan:</span>
                        <div class="sub-summary-val">
                            {{ $submission->submitted_at ? $submission->submitted_at->translatedFormat('d M Y, H:i') . ' WITA' : '-' }}
                        </div>
                    </div>
                    @if($submission->submitted_at)
                        <span class="sub-time-ago-pill">{{ $submission->submitted_at->diffForHumans() }}</span>
                    @endif
                </div>

                <div class="sub-summary-note-row">
                    <span class="sub-summary-note-icon" aria-hidden="true">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                        </svg>
                    </span>
                    <div class="sub-summary-note-text {{ $submission->note ? '' : 'is-empty' }}">
                        @if($submission->note)
                            &ldquo;{{ $submission->note }}&rdquo;
                        @else
                            Tidak ada catatan tambahan dari mahasiswa.
                        @endif
                    </div>
                </div>

                @if($submission->file_path)
                    <div class="sub-file-card sub-file-card-inline">
                        <div class="sub-file-info">
                            <div class="sub-file-icon" aria-hidden="true">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                    <polyline points="14 2 14 8 20 8"/>
                                    <line x1="16" y1="13" x2="8" y2="13"/>
                                    <line x1="16" y1="17" x2="8" y2="17"/>
                                </svg>
                            </div>
                            <div class="sub-file-text">
                                <span class="sub-file-name">{{ $submission->original_name ?: 'Berkas Pengumpulan Tugas' }}</span>
                                @if($submission->formatted_file_size)
                                    <span class="sub-file-size">({{ $submission->formatted_file_size }})</span>
                                @endif
                            </div>
                        </div>

                        <a href="{{ route('submissions.download', $submission) }}" class="btn btn-primary btn-sm sub-file-download-btn">
                            <svg width="13.5" height="13.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                <polyline points="7 10 12 15 17 10"/>
                                <line x1="12" y1="15" x2="12" y2="3"/>
                            </svg>
                            <span>Unduh</span>
                        </a>
                    </div>
                @endif
            </div>

            {{-- 5. Bagian Penilaian Dosen (Langsung Card Nilai / Form Tanpa Heading Evaluasi) --}}
            <div class="sub-eval-section">

                {{-- Status Nilai Tersimpan --}}
                @if($submission->grade)
                    <div class="sub-grade-summary-card">
                        <div class="sub-grade-top-row">
                            <span class="sub-grade-summary-label">Nilai Diberikan</span>
                            <div class="sub-grade-score-pill">
                                <span class="sub-grade-score-num">{{ number_format($submission->grade->score, 2) }}</span><span class="sub-grade-score-max">/{{ (int) $maxScore == $maxScore ? (int) $maxScore : $maxScore }}</span>
                            </div>
                        </div>

                        {{-- Rincian Penilaian Rubrik Bertingkat jika ada --}}
                        @if($submission->rubricAssessments->isNotEmpty())
                            <div class="sub-rubric-breakdown-wrap">
                                <button type="button" class="sub-rubric-toggle-btn is-open" onclick="toggleSubSection('subRubricBreakdownBody', this)" aria-expanded="true">
                                    <span>Rincian Rubrik Penilaian ({{ $submission->rubricAssessments->count() }} Kriteria)</span>
                                    <span class="sub-collapse-chevron" aria-hidden="true">&#9662;</span>
                                </button>
                                <div id="subRubricBreakdownBody" class="table-container sub-rubric-table-box">
                                    <table class="data-table sub-rubric-table">
                                        <thead>
                                            <tr>
                                                <th>Kriteria</th>
                                                <th style="text-align: center;">Bobot</th>
                                                <th>Capaian Level</th>
                                                <th style="text-align: right;">Skor</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($submission->rubricAssessments as $assessment)
                                                <tr>
                                                    <td data-label="Kriteria">
                                                        <strong class="sub-rb-title">{{ $assessment->criterion->title ?? 'Kriteria' }}</strong>
                                                        @if($assessment->feedback)
                                                            <div class="sub-rb-feedback">
                                                                <strong>Catatan:</strong> {{ $assessment->feedback }}
                                                            </div>
                                                        @endif
                                                    </td>
                                                    <td data-label="Bobot" class="sub-rb-weight-cell">
                                                        <span class="badge sub-rb-weight-badge">
                                                            {{ (float)($assessment->criterion->weight ?? 0) }}%
                                                        </span>
                                                    </td>
                                                    <td data-label="Capaian">
                                                        <span class="badge sub-rb-level-badge">
                                                            {{ $assessment->level->title ?? '-' }} ({{ (float)($assessment->level->score_percentage ?? 0) }}%)
                                                        </span>
                                                        @if($assessment->level?->description)
                                                            <div class="sub-rb-level-desc">
                                                                {{ $assessment->level->description }}
                                                            </div>
                                                        @endif
                                                    </td>
                                                    <td data-label="Skor" class="sub-rb-score-cell">
                                                        {{ number_format($assessment->score_awarded, 2) }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif

                        @if($submission->grade->feedback)
                            <div class="sub-grade-feedback-box">
                                <span class="sub-grade-feedback-lbl">Catatan Umpan Balik:</span>
                                <p class="sub-grade-feedback-txt">{{ $submission->grade->feedback }}</p>
                            </div>
                        @endif

                        <p class="sub-grade-meta-foot">
                            <strong>{{ $submission->grade->grader?->name ?? 'Dosen Pengampu' }}</strong>@if($submission->grade->graded_at) &bull; {{ $submission->grade->graded_at->translatedFormat('d M Y, H:i') }} WITA @endif
                        </p>
                    </div>
                @else
                    <div class="sub-ungraded-banner">
                        <span>Pengumpulan tugas ini belum diberikan penilaian.</span>
                        <span class="sub-ungraded-pill">Menunggu Nilai</span>
                    </div>
                @endif

                {{-- Form Penilaian Khusus Dosen Pengampu / Admin --}}
                @can('create', [\App\Models\Grade::class, $submission])
                    @php
                        $rubric = $submission->assignment->rubric;
                        $existingAssessments = $submission->rubricAssessments->keyBy('rubric_criterion_id');
                        $maxScoreInt = (int) $maxScore == $maxScore ? (int) $maxScore : $maxScore;
                    @endphp

                    <div class="sub-grade-form-card">
                        <div class="sub-grade-form-head">
                            <h4 class="sub-grade-form-title">
                                {{ $submission->grade ? 'Perbarui Nilai & Umpan Balik' : 'Beri Nilai Mahasiswa' }}
                            </h4>
                            @if($rubric && $rubric->criteria->isNotEmpty())
                                <span class="badge sub-form-mode-badge">Berbasis Rubrik</span>
                            @endif
                        </div>

                        <form id="gradeForm" action="{{ route('submissions.grades.store', $submission) }}" method="POST">
                            @csrf

                            @if($rubric && $rubric->criteria->isNotEmpty())
                                {{-- 1. Penilaian Interaktif Berbasis Rubrik Bertingkat --}}
                                <div class="sub-rubric-form-list">
                                    <p class="sub-rubric-helper-txt">
                                        Pilih capaian level per kriteria. Skor terhitung otomatis sesuai bobot.
                                    </p>

                                    @foreach($rubric->criteria as $criterion)
                                        @php
                                            $selectedLevelId = old("rubric_levels.{$criterion->id}", $existingAssessments[$criterion->id]->rubric_level_id ?? null);
                                            $criterionFeedback = old("rubric_criterion_feedback.{$criterion->id}", $existingAssessments[$criterion->id]->feedback ?? '');
                                        @endphp
                                        <div class="criterion-rubric-box sub-criterion-card">
                                            <div class="sub-criterion-head">
                                                <div class="sub-criterion-info">
                                                    <div class="sub-criterion-title">{{ $criterion->title }}</div>
                                                    @if($criterion->description)
                                                        <div class="sub-criterion-desc">{{ $criterion->description }}</div>
                                                    @endif
                                                </div>
                                                <span class="badge sub-criterion-weight">
                                                    Bobot {{ (float)$criterion->weight }}%
                                                </span>
                                            </div>

                                            <div class="rubric-radio-grid">
                                                @foreach($criterion->levels as $level)
                                                    <label class="rubric-level-radio-card sub-level-card {{ $selectedLevelId == $level->id ? 'active' : '' }}">
                                                        <div class="sub-level-card-top">
                                                            <div class="sub-level-card-left">
                                                                <input type="radio"
                                                                       name="rubric_levels[{{ $criterion->id }}]"
                                                                       value="{{ $level->id }}"
                                                                       data-weight="{{ (float)$criterion->weight }}"
                                                                       data-percentage="{{ (float)$level->score_percentage }}"
                                                                       class="rubric-radio"
                                                                       {{ $selectedLevelId == $level->id ? 'checked' : '' }}
                                                                       required
                                                                       onchange="calculateRubricScore(); updateRadioCards(this);">
                                                                <strong class="level-title">{{ $level->title }}</strong>
                                                            </div>
                                                            <span class="badge sub-level-pct">
                                                                {{ (float)$level->score_percentage }}%
                                                            </span>
                                                        </div>
                                                        @if($level->description)
                                                            <div class="sub-level-desc">
                                                                {{ $level->description }}
                                                            </div>
                                                        @endif
                                                    </label>
                                                @endforeach
                                            </div>

                                            <div class="sub-criterion-fb-wrap">
                                                <input type="text"
                                                       name="rubric_criterion_feedback[{{ $criterion->id }}]"
                                                       value="{{ $criterionFeedback }}"
                                                       placeholder="Catatan kriteria (opsional)..."
                                                       class="filter-search-input sub-criterion-fb-input">
                                            </div>
                                        </div>
                                    @endforeach

                                    {{-- Banner Hasil Kalkulasi Otomatis (Proporsional & Informatif) --}}
                                    <div class="rubric-score-preview-box sub-live-preview-bar">
                                        <div class="sub-live-preview-info">
                                            <div class="sub-live-preview-title">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                                                    <polyline points="22 4 12 14.01 9 11.01"/>
                                                </svg>
                                                <span>Estimasi Nilai Rubrik</span>
                                            </div>
                                            <div class="sub-live-preview-sub">
                                                <span id="rubricProgressText">0/{{ $rubric->criteria->count() }} kriteria dipilih</span>
                                            </div>
                                        </div>
                                        <div class="sub-live-score-wrap">
                                            <span id="calculatedScoreDisplay" class="sub-live-score-val">0.00</span><span class="sub-live-score-max">/{{ $maxScoreInt }}</span>
                                        </div>
                                    </div>
                                </div>
                            @else
                                {{-- 2. Form Penilaian Standar Jika Tidak Memakai Rubrik --}}
                                @php
                                    $initialScore = old('score', $submission->grade?->score);
                                @endphp
                                <div class="sub-manual-score-box">
                                    <label for="scoreInput" class="sub-field-label">
                                        Nilai Akhir (Skala 0 – {{ $maxScoreInt }}) <span style="color: #dc2626;">*</span>
                                    </label>
                                    <div class="sub-manual-score-row">
                                        <div class="sub-manual-input-wrap">
                                            <input type="number"
                                                   step="0.01"
                                                   id="scoreInput"
                                                   name="score"
                                                   min="0"
                                                   max="{{ $maxScore }}"
                                                   value="{{ $initialScore }}"
                                                   required
                                                   class="filter-search-input sub-manual-score-input"
                                                   placeholder="0 – {{ $maxScoreInt }}">
                                            <span class="sub-manual-score-max">/{{ $maxScoreInt }}</span>
                                        </div>
                                    </div>

                                    @error('score')
                                        <p class="sub-field-error">{{ $message }}</p>
                                    @enderror
                                </div>
                            @endif

                            <div class="sub-feedback-block">
                                <label for="feedbackInput" class="sub-field-label">
                                    Catatan Umpan Balik
                                </label>
                                <textarea id="feedbackInput"
                                          name="feedback"
                                          rows="3"
                                          class="filter-search-input sub-feedback-textarea"
                                          placeholder="Tuliskan evaluasi, saran perbaikan, atau apresiasi...">{{ old('feedback', $submission->grade?->feedback) }}</textarea>
                                @error('feedback')
                                    <p class="sub-field-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="sub-grade-actions">
                                <button type="submit" class="btn btn-primary sub-btn-submit">
                                    {{ $submission->grade ? 'Perbarui Nilai' : 'Simpan Penilaian' }}
                                </button>

                                @if($submission->grade)
                                    <button type="button"
                                            onclick="if(confirm('Apakah Anda yakin ingin menghapus penilaian ini?')) document.getElementById('delete-grade-form').submit();"
                                            class="btn btn-secondary sub-btn-delete">
                                        Hapus Nilai
                                    </button>
                                @endif
                            </div>
                        </form>

                        @if($submission->grade)
                            <form id="delete-grade-form" action="{{ route('submissions.grades.destroy', $submission) }}" method="POST" style="display: none;">
                                @csrf
                                @method('DELETE')
                            </form>
                        @endif
                    </div>

                    @if($rubric && $rubric->criteria->isNotEmpty())
                        <script>
                            function updateRadioCards(changedRadio) {
                                if (!changedRadio) return;
                                const criterionBox = changedRadio.closest('.criterion-rubric-box');
                                if (criterionBox) {
                                    criterionBox.querySelectorAll('.rubric-level-radio-card').forEach(lbl => {
                                        const radio = lbl.querySelector('.rubric-radio');
                                        lbl.classList.toggle('active', Boolean(radio && radio.checked));
                                    });
                                }
                            }

                            function calculateRubricScore() {
                                const maxScore = {{ $maxScore }};
                                const totalCriteria = {{ $rubric->criteria->count() }};
                                let totalScore = 0.0;
                                const checkedRadios = document.querySelectorAll('.rubric-radio:checked');

                                checkedRadios.forEach(radio => {
                                    const weight = parseFloat(radio.dataset.weight) || 0;
                                    const percentage = parseFloat(radio.dataset.percentage) || 0;
                                    totalScore += (weight / 100.0) * (percentage / 100.0) * maxScore;
                                });

                                totalScore = Math.min(maxScore, Math.round(totalScore * 100) / 100);
                                const display = document.getElementById('calculatedScoreDisplay');
                                if (display) {
                                    display.textContent = totalScore.toFixed(2);
                                }

                                const progress = document.getElementById('rubricProgressText');
                                if (progress) {
                                    progress.textContent = checkedRadios.length + '/' + totalCriteria + ' kriteria dipilih';
                                }
                            }

                            document.addEventListener('DOMContentLoaded', function() {
                                calculateRubricScore();
                                document.querySelectorAll('.rubric-radio:checked').forEach(radio => updateRadioCards(radio));
                            });
                        </script>
                    @endif
                @endcan
            </div>

        </div>
    </div>

    {{-- Script Interaksi Halaman Detail Pengumpulan & Perlindungan Perubahan --}}
    <script>
        let isSubmissionFormDirty = false;

        function toggleSubSection(targetId, triggerBtn) {
            const target = document.getElementById(targetId);
            if (!target) return;
            const willOpen = target.style.display === 'none';
            target.style.display = willOpen ? '' : 'none';
            if (triggerBtn) {
                triggerBtn.classList.toggle('is-open', willOpen);
                triggerBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('gradeForm');

            if (form) {
                form.addEventListener('input', function () {
                    isSubmissionFormDirty = true;
                });
                form.addEventListener('change', function () {
                    isSubmissionFormDirty = true;
                });
                form.addEventListener('submit', function () {
                    isSubmissionFormDirty = false;
                });
            }

            document.querySelectorAll('.nav-track-link').forEach(function (link) {
                link.addEventListener('click', function (e) {
                    if (isSubmissionFormDirty) {
                        const confirmed = confirm('Ada perubahan nilai atau feedback yang belum disimpan. Yakin ingin berpindah halaman tanpa menyimpan?');
                        if (!confirmed) {
                            e.preventDefault();
                        }
                    }
                });
            });

            window.addEventListener('beforeunload', function (e) {
                if (isSubmissionFormDirty) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });
        });
    </script>

</x-layout>