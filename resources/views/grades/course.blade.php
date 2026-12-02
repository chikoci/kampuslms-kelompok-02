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
            <div style="display: flex; gap: 0.75rem;">
                <div class="card" style="padding: 0.75rem 1.25rem; text-align: center; background: #ffffff; border-radius: 8px; border: 1px solid #e2e8f0; min-width: 110px;">
                    <div style="font-size: 0.75rem; color: #64748b; font-weight: 600;">TOTAL MAHASISWA</div>
                    <div style="font-size: 1.4rem; font-weight: 700; color: #0f172a;">{{ $students->total() }}</div>
                </div>
                <div class="card" style="padding: 0.75rem 1.25rem; text-align: center; background: #ffffff; border-radius: 8px; border: 1px solid #e2e8f0; min-width: 110px;">
                    <div style="font-size: 0.75rem; color: #64748b; font-weight: 600;">TOTAL TUGAS</div>
                    <div style="font-size: 1.4rem; font-weight: 700; color: #0284c7;">{{ $assignments->count() }}</div>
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
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 0.75rem;">
            <div style="font-size: 0.85rem; color: #64748b;">
                Menampilkan <strong>{{ $students->firstItem() }}–{{ $students->lastItem() }}</strong> dari <strong>{{ $students->total() }}</strong> mahasiswa
            </div>
            <form method="GET" action="{{ route('courses.grades', $course) }}" style="display: flex; align-items: center; gap: 0.5rem; margin: 0;">
                <label for="per_page" style="font-size: 0.82rem; color: #475569; font-weight: 600; margin: 0;">Tampilkan:</label>
                <select id="per_page" name="per_page" onchange="this.form.submit()" class="form-control" style="width: auto; padding: 0.3rem 0.65rem; font-size: 0.82rem; border-radius: 8px; border: 1px solid #cbd5e1; background: #ffffff;">
                    @foreach ($allowedPerPage as $option)
                        <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }} / halaman</option>
                    @endforeach
                </select>
            </form>
        </div>

        {{-- 1. Tampilan Desktop: Matriks Tabel Lengkap (Tidak Berubah di Desktop) --}}
        <div class="card desktop-grades-table" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; overflow-x: auto; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
            <table class="table" style="width: 100%; border-collapse: collapse; min-width: 750px;">
                <thead>
                    <tr style="background: #f8fafc; border-bottom: 2px solid #e2e8f0; text-align: left;">
                        <th style="padding: 0.85rem 1rem; font-size: 0.8rem; font-weight: 700; color: #475569; width: 45px;">No</th>
                        <th style="padding: 0.85rem 1rem; font-size: 0.8rem; font-weight: 700; color: #475569; min-width: 180px;">Nama Mahasiswa</th>
                        <th style="padding: 0.85rem 1rem; font-size: 0.8rem; font-weight: 700; color: #475569; width: 110px;">NIM</th>
                        @foreach ($assignments as $assignment)
                            <th style="padding: 0.85rem 1rem; font-size: 0.8rem; font-weight: 700; color: #0f172a; text-align: center; min-width: 120px;">
                                <div style="font-weight: 700;">{{ $assignment->title }}</div>
                                <div style="font-size: 0.7rem; color: #64748b; font-weight: normal;">Maks: {{ $assignment->max_score }}</div>
                            </th>
                        @endforeach
                        <th style="padding: 0.85rem 1rem; font-size: 0.8rem; font-weight: 700; color: #047857; text-align: center; width: 90px; background: #f0fdf4;">Rata-rata</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($matrix as $index => $row)
                        <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.15s ease;">
                            <td style="padding: 0.85rem 1rem; font-size: 0.85rem; color: #64748b; font-weight: 600;">{{ $students->firstItem() + $index }}</td>
                            <td style="padding: 0.85rem 1rem; font-size: 0.9rem; font-weight: 600; color: #1e293b;">
                                {{ $row->student->name }}
                            </td>
                            <td style="padding: 0.85rem 1rem; font-size: 0.85rem; color: #64748b; font-family: monospace;">
                                {{ $row->student->nim_nip ?? '-' }}
                            </td>

                            @foreach ($assignments as $assignment)
                                <td style="padding: 0.85rem 1rem; font-size: 0.85rem; text-align: center;">
                                    @if ($row->cells[$assignment->id]->has_grade)
                                        <a href="{{ route('submissions.show', $row->cells[$assignment->id]->submission) }}" style="text-decoration: none;">
                                            <span class="badge" style="background: {{ $row->cells[$assignment->id]->badge_bg }}; color: {{ $row->cells[$assignment->id]->badge_color }}; font-weight: 700; padding: 0.25rem 0.55rem;">
                                                {{ $row->cells[$assignment->id]->formatted_score }}
                                            </span>
                                        </a>
                                    @elseif ($row->cells[$assignment->id]->submission)
                                        <a href="{{ route('submissions.show', $row->cells[$assignment->id]->submission) }}" style="text-decoration: none;">
                                            <span class="badge badge-warning" style="font-size: 0.7rem; padding: 0.2rem 0.45rem;">
                                                Belum Dinilai
                                            </span>
                                        </a>
                                    @else
                                        <span style="color: #cbd5e1; font-size: 0.85rem;">-</span>
                                    @endif
                                </td>
                            @endforeach

                            <td style="padding: 0.85rem 1rem; font-size: 0.9rem; text-align: center; font-weight: 700; color: #047857; background: #f0fdf4;">
                                @if ($row->average !== null)
                                    {{ $row->average }}
                                @else
                                    <span style="color: #94a3b8; font-weight: normal;">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- 2. Tampilan Mobile: Accordion Ringkas (No, Nama, NIM, Rata-rata -> Klik untuk Detail Nilai) --}}
        <div class="mobile-grades-accordion">
            @foreach ($matrix as $index => $row)
                @php
                    $rowNum = $students->firstItem() + $index;
                    $sId = $row->student->id;
                @endphp
                <div class="grade-accordion-card" id="student-grade-card-{{ $sId }}" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; transition: all 0.15s ease;">
                    {{-- Header Ringkas: No, Nama, NIM, Rata-rata --}}
                    <div onclick="toggleCourseStudentGrade('{{ $sId }}')" style="cursor: pointer; padding: 0.7rem 0.8rem; display: flex; align-items: center; justify-content: space-between; gap: 0.6rem; user-select: none;">
                        <div style="display: flex; align-items: center; gap: 0.55rem; flex: 1; min-width: 0;">
                            <span style="display: inline-flex; align-items: center; justify-content: center; min-width: 24px; height: 24px; padding: 0 0.3rem; border-radius: 6px; background: #f1f5f9; color: #475569; font-size: 0.72rem; font-weight: 700; flex-shrink: 0;">
                                {{ $rowNum }}
                            </span>
                            <div style="flex: 1; min-width: 0;">
                                <div style="font-size: 0.84rem; font-weight: 700; color: #0f172a; line-height: 1.25; word-break: break-word;">
                                    {{ $row->student->name }}
                                </div>
                                <div style="font-size: 0.7rem; color: #64748b; font-family: monospace; margin-top: 0.1rem;">
                                    NIM: {{ $row->student->nim_nip ?? '-' }}
                                </div>
                            </div>
                        </div>

                        <div style="display: flex; align-items: center; gap: 0.45rem; flex-shrink: 0;">
                            <div style="text-align: right;">
                                <div style="font-size: 0.6rem; color: #64748b; font-weight: 600; line-height: 1;">Rata-rata</div>
                                @if ($row->average !== null)
                                    <span class="badge" style="background: #dcfce7; color: #047857; font-size: 0.78rem; font-weight: 800; padding: 0.12rem 0.45rem; border-radius: 6px; margin-top: 0.15rem; display: inline-block;">
                                        {{ $row->average }}
                                    </span>
                                @else
                                    <span style="font-size: 0.78rem; color: #94a3b8; font-weight: 600;">-</span>
                                @endif
                            </div>
                            <span id="student-chevron-box-{{ $sId }}" style="width: 24px; height: 24px; border-radius: 6px; background: #f1f5f9; color: #64748b; display: inline-flex; align-items: center; justify-content: center; transition: all 0.2s ease;">
                                <svg id="student-chevron-icon-{{ $sId }}" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="transition: transform 0.2s ease;">
                                    <polyline points="6 9 12 15 18 9"/>
                                </svg>
                            </span>
                        </div>
                    </div>

                    {{-- Detail Lengkap Nilai Tugas Mahasiswa (Tersembunyi sampai diklik) --}}
                    <div id="student-grade-body-{{ $sId }}" class="student-grade-accordion-body" style="display: none; border-top: 1px solid #f1f5f9; background: #fafbfc; padding: 0.6rem 0.75rem;">
                        <div style="display: flex; flex-direction: column; gap: 0.35rem;">
                            @foreach ($assignments as $assignment)
                                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.5rem 0.65rem; display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                                    <div style="flex: 1; min-width: 0;">
                                        <div style="font-size: 0.78rem; font-weight: 600; color: #0f172a; line-height: 1.3; word-break: break-word;">
                                            {{ $assignment->title }}
                                        </div>
                                        <div style="font-size: 0.68rem; color: #64748b; margin-top: 0.1rem;">
                                            Maks: {{ $assignment->max_score }}
                                        </div>
                                    </div>
                                    <div style="flex-shrink: 0;">
                                        @if ($row->cells[$assignment->id]->has_grade)
                                            <a href="{{ route('submissions.show', $row->cells[$assignment->id]->submission) }}" style="text-decoration: none;">
                                                <span class="badge" style="background: {{ $row->cells[$assignment->id]->badge_bg }}; color: {{ $row->cells[$assignment->id]->badge_color }}; font-weight: 700; padding: 0.2rem 0.5rem;">
                                                    {{ $row->cells[$assignment->id]->formatted_score }}
                                                </span>
                                            </a>
                                        @elseif ($row->cells[$assignment->id]->submission)
                                            <a href="{{ route('submissions.show', $row->cells[$assignment->id]->submission) }}" style="text-decoration: none;">
                                                <span class="badge badge-warning" style="font-size: 0.68rem; padding: 0.18rem 0.45rem;">
                                                    Belum Dinilai
                                                </span>
                                            </a>
                                        @else
                                            <span style="color: #cbd5e1; font-size: 0.8rem;">-</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <script>
            function toggleCourseStudentGrade(studentId) {
                const targetBody = document.getElementById('student-grade-body-' + studentId);
                if (!targetBody) return;
                const isCurrentlyOpen = targetBody.style.display === 'block';

                document.querySelectorAll('.student-grade-accordion-body').forEach(function (el) {
                    el.style.display = 'none';
                });
                document.querySelectorAll('[id^="student-grade-card-"]').forEach(function (card) {
                    card.style.borderColor = '#e2e8f0';
                    card.style.boxShadow = 'none';
                });
                document.querySelectorAll('[id^="student-chevron-icon-"]').forEach(function (svg) {
                    svg.style.transform = 'rotate(0deg)';
                });
                document.querySelectorAll('[id^="student-chevron-box-"]').forEach(function (box) {
                    box.style.background = '#f1f5f9';
                    box.style.color = '#64748b';
                });

                if (!isCurrentlyOpen) {
                    targetBody.style.display = 'block';
                    const card = document.getElementById('student-grade-card-' + studentId);
                    const icon = document.getElementById('student-chevron-icon-' + studentId);
                    const box = document.getElementById('student-chevron-box-' + studentId);
                    if (card) {
                        card.style.borderColor = '#bfdbfe';
                        card.style.boxShadow = '0 4px 12px rgba(37, 99, 235, 0.06)';
                    }
                    if (icon) icon.style.transform = 'rotate(180deg)';
                    if (box) {
                        box.style.background = '#eff6ff';
                        box.style.color = '#2563eb';
                    }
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
