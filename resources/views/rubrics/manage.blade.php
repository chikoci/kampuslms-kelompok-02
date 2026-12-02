<x-layout :title="'Kelola Rubrik - ' . $assignment->title . ' - KampusLMS'"
    :backUrl="route('assignments.show', $assignment)"
    :backLabel="'Kembali ke Tugas'"
    :breadcrumbs="[
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Mata Kuliah', 'url' => route('courses.index')],
        ['label' => $assignment->course->name, 'url' => route('courses.show', $assignment->course)],
        ['label' => $assignment->title, 'url' => route('assignments.show', $assignment)],
        ['label' => 'Kelola Rubrik']
    ]">

    <div class="card-modern rubric-manage-card">
        {{-- Header Halaman --}}
        <div class="rubric-manage-header">
            <div>
                <h1 class="rubric-manage-title">
                    Rubrik Penilaian Bertingkat
                </h1>
                <p class="rubric-manage-subtitle">
                    Tugas: <strong>{{ $assignment->title }}</strong> &bull; Nilai Maks: <strong style="color: #2563eb;">{{ $assignment->max_score }}</strong>
                </p>
            </div>

            @if($rubric)
                <form action="{{ route('assignments.rubric.destroy', $assignment) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus rubrik ini?');" style="margin: 0;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-icon-action delete" title="Hapus Rubrik">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 6h18"/>
                            <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/>
                            <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                        </svg>
                    </button>
                </form>
            @endif
        </div>

        @if($isAssessed)
            <div class="rubric-warning-alert">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;">
                    <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/>
                    <line x1="12" y1="9" x2="12" y2="13"/>
                    <line x1="12" y1="17" x2="12.01" y2="17"/>
                </svg>
                <div><strong>Perhatian:</strong> Rubrik ini sudah dipakai menilai pengumpulan mahasiswa.</div>
            </div>
        @endif

        @if($errors->any())
            <div class="rubric-error-alert">
                <p style="color: #dc2626; font-weight: 700; margin: 0 0 0.35rem 0; font-size: 0.85rem;">Terdapat kendala pada form rubrik:</p>
                <ul style="margin: 0; padding-left: 1.15rem; color: #b91c1c; font-size: 0.8rem;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('assignments.rubric.store', $assignment) }}" method="POST" id="rubricForm">
            @csrf

            {{-- 1. Informasi Umum Rubrik --}}
            <div class="rubric-general-box">
                <div style="margin-bottom: 0.75rem;">
                    <label for="rubric_title" class="rubric-field-label">
                        Judul Rubrik <span style="color: #dc2626;">*</span>
                    </label>
                    <input type="text" id="rubric_title" name="title" value="{{ old('title', $rubric->title ?? 'Rubrik Penilaian - ' . $assignment->title) }}" required
                           class="rubric-input" placeholder="Contoh: Rubrik Penilaian Proyek Web">
                </div>

                <div>
                    <label for="rubric_description" class="rubric-field-label">
                        Deskripsi
                    </label>
                    <textarea id="rubric_description" name="description" rows="2"
                              class="rubric-input rubric-textarea"
                              placeholder="Deskripsi singkat atau panduan penilaian (opsional)...">{{ old('description', $rubric->description ?? '') }}</textarea>
                </div>
            </div>

            {{-- 2. Ringkasan Status Total Bobot --}}
            <div class="rubric-weight-banner">
                <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <span class="rubric-weight-title">Status Total Bobot Kriteria:</span>
                    <span id="weightSummary" class="rubric-weight-value">0% / 100%</span>
                </div>
                <div id="weightBadge" class="rubric-weight-badge" style="background: #fee2e2; color: #dc2626;">
                    Wajib Tepat 100%
                </div>
            </div>

            {{-- 3. Daftar Kriteria Penilaian --}}
            <div id="criteriaContainer">
                {{-- Data kriteria dirender di sini via Blade & JavaScript --}}
            </div>

            {{-- Tombol Tambah Kriteria --}}
            <div style="margin-bottom: 1.15rem;">
                <button type="button" id="btnAddCriterion" class="btn-add-criterion-dashed">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="12" y1="5" x2="12" y2="19"/>
                        <line x1="5" y1="12" x2="19" y2="12"/>
                    </svg>
                    <span>Tambah Kriteria</span>
                </button>
            </div>

            {{-- Action Submit --}}
            <div class="form-actions-row" style="border-top: 1px solid #e2e8f0; padding-top: 1rem;">
                <a href="{{ route('assignments.show', $assignment) }}" class="btn btn-secondary">
                    Batal
                </a>
                <button type="submit" id="btnSubmitRubric" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 0.4rem;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                        <polyline points="17 21 17 13 7 13 7 21"/>
                        <polyline points="7 3 7 8 15 8"/>
                    </svg>
                    <span>Simpan Rubrik</span>
                </button>
            </div>
        </form>
    </div>

    {{-- Script Interaktif Penambahan/Penghapusan Kriteria & Level --}}
    <script>
        const initialCriteria = @json(old('criteria', $initialCriteria));

        const criteriaContainer = document.getElementById('criteriaContainer');
        const btnAddCriterion = document.getElementById('btnAddCriterion');
        const weightSummary = document.getElementById('weightSummary');
        const weightBadge = document.getElementById('weightBadge');
        const btnSubmitRubric = document.getElementById('btnSubmitRubric');

        let criterionCount = 0;

        function updateWeightSummary() {
            let total = 0;
            const weightInputs = document.querySelectorAll('.criterion-weight-input');
            weightInputs.forEach(input => {
                const val = parseFloat(input.value) || 0;
                total += val;
            });

            total = Math.round(total * 100) / 100;
            weightSummary.textContent = `${total}% / 100%`;

            if (Math.abs(total - 100.0) <= 0.05) {
                weightBadge.textContent = 'Bobot Tepat 100% (Valid)';
                weightBadge.style.background = '#dcfce7';
                weightBadge.style.color = '#15803d';
                btnSubmitRubric.disabled = false;
                btnSubmitRubric.style.opacity = '1';
                btnSubmitRubric.style.cursor = 'pointer';
            } else {
                weightBadge.textContent = `Total bobot ${total}% (Harus 100%)`;
                weightBadge.style.background = '#fee2e2';
                weightBadge.style.color = '#dc2626';
            }
        }

        function createLevelRow(cIdx, lIdx, level = {}) {
            const row = document.createElement('div');
            row.className = 'level-row-item';

            row.innerHTML = `
                <input type="hidden" name="criteria[${cIdx}][levels][${lIdx}][id]" value="${level.id || ''}">
                <div class="level-title-col">
                    <input type="text" name="criteria[${cIdx}][levels][${lIdx}][title]" value="${level.title || ''}" required
                           placeholder="Tingkatan (e.g. Sangat Baik)" class="rubric-input rubric-input-sm" style="font-weight: 600;">
                </div>
                <div class="level-desc-col">
                    <input type="text" name="criteria[${cIdx}][levels][${lIdx}][description]" value="${level.description || ''}"
                           placeholder="Indikator capaian..." class="rubric-input rubric-input-sm">
                </div>
                <div class="level-score-col">
                    <div class="level-score-wrap">
                        <input type="number" step="0.01" min="0" max="100" name="criteria[${cIdx}][levels][${lIdx}][score_percentage]" value="${level.score_percentage !== undefined ? level.score_percentage : 100}" required
                               class="rubric-input rubric-input-sm rubric-score-input">
                        <span style="font-size: 0.78rem; font-weight: 800; color: #64748b;">%</span>
                    </div>
                </div>
                <div class="level-action-col">
                    <button type="button" class="btn-icon-action delete btn-remove-level" title="Hapus Tingkat">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 6h18"/>
                            <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/>
                            <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                        </svg>
                    </button>
                </div>
            `;

            row.querySelector('.btn-remove-level').addEventListener('click', () => {
                const parent = row.parentElement;
                if (parent.querySelectorAll('.level-row-item').length <= 1) {
                    alert('Setiap kriteria harus memiliki minimal 1 tingkatan (level).');
                    return;
                }
                row.remove();
            });

            return row;
        }

        function createCriterionCard(cIdx, data = {}) {
            const card = document.createElement('div');
            card.className = 'criterion-card-modern';
            const currentPosition = document.querySelectorAll('.criterion-card-modern').length + 1;

            card.innerHTML = `
                <input type="hidden" name="criteria[${cIdx}][id]" value="${data.id || ''}">
                <div class="criterion-card-topbar">
                    <span class="badge criterion-badge-label" style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; padding: 0.2rem 0.55rem; border-radius: 6px; font-weight: 800; font-size: 0.76rem;">
                        Kriteria #${currentPosition}
                    </span>
                    <button type="button" class="btn-icon-action delete btn-remove-criterion" title="Hapus Kriteria">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 6h18"/>
                            <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/>
                            <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                        </svg>
                    </button>
                </div>

                <div class="criterion-header-grid">
                    <div>
                        <label class="rubric-field-label">
                            Judul Kriteria <span style="color: #dc2626;">*</span>
                        </label>
                        <input type="text" name="criteria[${cIdx}][title]" value="${data.title || ''}" required
                               class="rubric-input" placeholder="Contoh: Kualitas Kode & Arsitektur">
                    </div>
                    <div>
                        <label class="rubric-field-label">
                            Bobot (%) <span style="color: #dc2626;">*</span>
                        </label>
                        <div style="display: flex; align-items: center; gap: 0.35rem;">
                            <input type="number" step="0.01" min="1" max="100" name="criteria[${cIdx}][weight]" value="${data.weight !== undefined ? data.weight : 50}" required
                                   class="rubric-input criterion-weight-input" style="font-weight: 800; text-align: right; color: #2563eb;">
                            <span style="font-weight: 800; color: #64748b; font-size: 0.85rem;">%</span>
                        </div>
                    </div>
                </div>

                <div style="margin-bottom: 0.85rem;">
                    <label class="rubric-field-label">
                        Deskripsi Kriteria
                    </label>
                    <input type="text" name="criteria[${cIdx}][description]" value="${data.description || ''}"
                           class="rubric-input" placeholder="Penjelasan singkat aspek yang dinilai...">
                </div>

                {{-- Bagian Tingkatan / Levels --}}
                <div class="levels-container-box">
                    <div class="levels-topbar">
                        <h5 class="levels-topbar-title">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 20v-6M6 20V10M18 20V4"/>
                            </svg>
                            <span>Tingkatan Nilai</span>
                        </h5>
                        <button type="button" class="btn-add-level-pill">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="12" y1="5" x2="12" y2="19"/>
                                <line x1="5" y1="12" x2="19" y2="12"/>
                            </svg>
                            <span>Tambah Tingkat</span>
                        </button>
                    </div>

                    <div class="levels-header-grid">
                        <span>Tingkatan</span>
                        <span>Deskripsi</span>
                        <span style="text-align: right; padding-right: 0.35rem;">Skor (%)</span>
                        <span></span>
                    </div>

                    <div class="levels-container"></div>
                </div>
            `;

            const levelsContainer = card.querySelector('.levels-container');
            const levels = data.levels && data.levels.length > 0 ? data.levels : [
                { title: 'Sangat Baik', description: 'Memenuhi seluruh ekspektasi', score_percentage: 100 },
                { title: 'Cukup', description: 'Memenuhi sebagian kriteria', score_percentage: 60 }
            ];

            levels.forEach((lvl, lIdx) => {
                levelsContainer.appendChild(createLevelRow(cIdx, lIdx, lvl));
            });

            card.querySelector('.btn-add-level-pill').addEventListener('click', () => {
                const nextLIdx = levelsContainer.querySelectorAll('.level-row-item').length;
                levelsContainer.appendChild(createLevelRow(cIdx, nextLIdx, { title: 'Baru', score_percentage: 50 }));
            });

            card.querySelector('.btn-remove-criterion').addEventListener('click', () => {
                if (document.querySelectorAll('.criterion-card-modern').length <= 1) {
                    alert('Rubrik harus memiliki minimal 1 kriteria.');
                    return;
                }
                card.remove();
                document.querySelectorAll('.criterion-card-modern').forEach((cCard, idx) => {
                    const badge = cCard.querySelector('.criterion-badge-label');
                    if (badge) {
                        badge.textContent = `Kriteria #${idx + 1}`;
                    }
                });
                updateWeightSummary();
            });

            const weightInput = card.querySelector('.criterion-weight-input');
            weightInput.addEventListener('input', updateWeightSummary);

            return card;
        }

        // Render kriteria awal
        initialCriteria.forEach((crit, idx) => {
            criteriaContainer.appendChild(createCriterionCard(idx, crit));
            criterionCount++;
        });

        btnAddCriterion.addEventListener('click', () => {
            const newCard = createCriterionCard(criterionCount, {
                title: '',
                description: '',
                weight: 0,
                levels: [
                    { title: 'Sangat Baik', description: 'Memenuhi kriteria secara sempurna', score_percentage: 100 },
                    { title: 'Baik', description: 'Memenuhi kriteria dengan sedikit kekurangan', score_percentage: 80 },
                    { title: 'Cukup', description: 'Cukup memenuhi kriteria dasar', score_percentage: 60 },
                    { title: 'Kurang', description: 'Belum memenuhi kriteria', score_percentage: 40 }
                ]
            });
            criteriaContainer.appendChild(newCard);
            criterionCount++;
            updateWeightSummary();
        });

        // Inisialisasi hitung total
        updateWeightSummary();
    </script>
</x-layout>


