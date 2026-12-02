<x-layout title="Detail: {{ $user->name }} - KampusLMS"
    :backUrl="route('users.index')"
    :breadcrumbs="[
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Pengguna', 'url' => route('users.index')],
        ['label' => $user->name]
    ]">

    {{-- Header Banner Profil Pengguna --}}
    <div class="card-modern user-detail-card">
        {{-- Toolbar Atas: Aksi Edit/Hapus Pengguna --}}
        <div class="user-detail-toolbar">
            <div class="user-detail-actions">
                @can('update', $user)
                    <a href="{{ route('users.edit', $user) }}" class="btn btn-secondary btn-sm user-action-edit">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                        </svg>
                        Edit Pengguna
                    </a>
                @endcan
                @can('delete', $user)
                    <form action="{{ route('users.destroy', $user) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun pengguna ini?');" style="margin: 0; display: inline;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-secondary btn-sm user-action-delete">
                            Hapus
                        </button>
                    </form>
                @endcan
            </div>
        </div>

        {{-- Info Profil Utama Pengguna --}}
        @php
            $names = preg_split('/\s+/', trim($user->name));
            $initials = count($names) >= 2
                ? strtoupper(substr($names[0], 0, 1) . substr($names[1], 0, 1))
                : strtoupper(substr($user->name, 0, 2));
            $roleColor = $user->role === 'admin' ? '#ef4444' : ($user->role === 'dosen' ? '#2563eb' : '#059669');
            $roleBg = $user->role === 'admin' ? '#fee2e2' : ($user->role === 'dosen' ? '#dbeafe' : '#d1fae5');
        @endphp

        <div class="user-profile-row">
            <div class="user-avatar-badge" style="background: {{ $roleBg }}; color: {{ $roleColor }};">
                {{ $initials }}
            </div>
            <div class="user-profile-body">
                <div class="user-profile-head">
                    <h1 class="user-profile-name">{{ $user->name }}</h1>
                    <span class="badge user-role-badge {{ $user->role === 'admin' ? 'badge-danger' : ($user->role === 'dosen' ? 'badge-primary' : 'badge-secondary') }}">
                        {{ match($user->role) { 'admin' => 'Administrator', 'dosen' => 'Dosen', 'mahasiswa' => 'Mahasiswa', default => ucfirst($user->role) } }}
                    </span>
                </div>
            </div>
        </div>

        <div class="user-meta-strip">
            <a href="mailto:{{ $user->email }}" class="user-meta-item is-link" title="Kirim email ke {{ $user->email }}">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="20" height="16" x="2" y="4" rx="2"/>
                    <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
                </svg>
                <span>{{ $user->email }}</span>
            </a>

            @if($user->nim_nip)
                <span class="user-meta-item is-mono">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="18" height="18" x="3" y="3" rx="2"/>
                        <path d="M7 7h10M7 12h10M7 17h10"/>
                    </svg>
                    <span>ID: <strong>{{ $user->nim_nip }}</strong></span>
                </span>
            @endif

            <span class="user-meta-item">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/>
                    <polyline points="12 6 12 12 16 14"/>
                </svg>
                <span>Terdaftar: {{ $user->created_at?->translatedFormat('d M Y') ?? '-' }}</span>
            </span>
        </div>
    </div>

    @if ($user->role === 'dosen')
        <div class="section-block">
            <div class="section-header">
                <h2 class="section-title">Mata Kuliah yang Diampu</h2>
                <span class="section-counter">Total: {{ $user->taughtCourses->count() }} Mata Kuliah</span>
            </div>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="col-code">Kode</th>
                            <th>Nama Mata Kuliah</th>
                            <th class="col-sks">SKS</th>
                            <th class="col-status">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($user->taughtCourses as $course)
                            <tr class="user-course-row" onclick="window.location='{{ route('courses.show', $course) }}'">
                                <td><span class="badge badge-code">{{ $course->code }}</span></td>
                                <td class="font-semibold text-body">
                                    <a href="{{ route('courses.show', $course) }}" class="table-link">
                                        {{ $course->name }}
                                    </a>
                                </td>
                                <td class="text-center font-semibold text-body">{{ $course->sks }}</td>
                                <td><span class="badge badge-{{ $course->status }}">{{ match($course->status) { 'active' => 'Aktif', 'draft' => 'Draf', 'archived' => 'Diarsipkan', default => ucfirst($course->status) } }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="empty-cell-sm">
                                    Dosen ini belum mengampu mata kuliah.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @elseif ($user->role === 'mahasiswa')
        <div class="section-block">
            <div class="section-header">
                <h2 class="section-title">Mata Kuliah yang Diikuti</h2>
                <span class="section-counter">Total: {{ $user->courses->count() }} Mata Kuliah</span>
            </div>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="col-code">Kode</th>
                            <th>Nama Mata Kuliah</th>
                            <th>Dosen Pengampu</th>
                            <th class="col-sks">SKS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($user->courses as $course)
                            <tr class="user-course-row" onclick="window.location='{{ route('courses.show', $course) }}'">
                                <td><span class="badge badge-code">{{ $course->code }}</span></td>
                                <td class="font-semibold text-body">
                                    <a href="{{ route('courses.show', $course) }}" class="table-link">
                                        {{ $course->name }}
                                    </a>
                                </td>
                                <td class="text-body font-medium">{{ $course->lecturer?->name ?? '-' }}</td>
                                <td class="text-center font-semibold text-body">{{ $course->sks }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="empty-cell-sm">
                                    Mahasiswa ini belum terdaftar di mata kuliah mana pun.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

</x-layout>
