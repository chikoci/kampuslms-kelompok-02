@props([
    'title' => 'KampusLMS',
    'breadcrumbs' => [],
    'backUrl' => null,
    'backLabel' => 'Kembali',
])
@php
    $errors = $errors ?? new \Illuminate\Support\ViewErrorBag();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'KampusLMS' }}</title>

    {{-- Memuat font Inter dari Google Fonts untuk tipografi yang bersih --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- Memuat stylesheet aplikasi konsisten dan rapi (dengan cache busting) --}}
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ file_exists(public_path('css/style.css')) ? filemtime(public_path('css/style.css')) : time() }}">
</head>
<body class="lms-modern">

@php
    $flashToasts = [];
    foreach ([
        'success' => ['type' => 'success', 'icon' => '&#10003;'],
        'info' => ['type' => 'info', 'icon' => '&#8505;'],
        'warning' => ['type' => 'warning', 'icon' => '&#9888;'],
        'error' => ['type' => 'danger', 'icon' => '&#9888;'],
    ] as $flashKey => $flashMeta) {
        if (session($flashKey)) {
            $flashToasts[] = [
                'type' => $flashMeta['type'],
                'icon' => $flashMeta['icon'],
                'message' => session($flashKey),
            ];
        }
    }
@endphp

@if (!empty($flashToasts))
    <div class="flash-toast-stack" id="flashToastStack" role="status" aria-live="polite">
        @foreach ($flashToasts as $toast)
            <div class="flash-toast flash-toast-{{ $toast['type'] }}" data-flash-toast>
                <span class="flash-toast-icon" aria-hidden="true">{!! $toast['icon'] !!}</span>
                <span class="flash-toast-msg">{{ $toast['message'] }}</span>
                <button type="button" class="flash-toast-close" aria-label="Tutup notifikasi" onclick="dismissFlashToast(this.closest('[data-flash-toast]'))">&times;</button>
            </div>
        @endforeach
    </div>
@endif

@auth
    <div class="app-shell">
        {{-- BACKDROP OVERLAY UNTUK MOBILE DRAWER --}}
        <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

        {{-- SIDEBAR KIRI (DESKTOP) / DRAWER OFF-CANVAS (MOBILE) --}}
        <aside class="app-sidebar" id="appSidebar">
            <div class="sidebar-top">
                {{-- Mobile Close Header --}}
                <div class="sidebar-mobile-header">
                    <span class="sidebar-mobile-title">Menu Navigasi</span>
                    <button type="button" class="sidebar-close-btn" id="sidebarCloseBtn" aria-label="Tutup Menu">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="6" x2="6" y2="18"/>
                            <line x1="6" y1="6" x2="18" y2="18"/>
                        </svg>
                    </button>
                </div>

                {{-- 1. Logo / Nama Kampus LMS --}}
                <a href="{{ route('dashboard') }}" class="sidebar-brand" title="Kampus LMS">
                    <div class="sidebar-brand-icon">
                        <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                            <path d="M6 12v5c0 2 2 3 6 3s6-1 6-3v-5"/>
                        </svg>
                    </div>
                    <span class="sidebar-brand-title">Kampus<br>LMS</span>
                </a>

                {{-- 2. Menu Navigasi --}}
                <ul class="sidebar-menu">
                    {{-- Dashboard --}}
                    <li>
                        <a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" title="Dashboard">
                            <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                                <polyline points="9 22 9 12 15 12 15 22"/>
                            </svg>
                            <span>Dashboard</span>
                        </a>
                    </li>

                    {{-- Mata Kuliah --}}
                    <li>
                        <a href="{{ route('courses.index') }}" class="sidebar-link {{ (request()->routeIs('courses.*') || request()->routeIs('materials.*') || request()->routeIs('assignments.*') || request()->routeIs('submissions.*')) && !request()->routeIs('courses.grades') ? 'active' : '' }}" title="Mata Kuliah">
                            <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z"/>
                                <path d="M6 6h10"/>
                                <path d="M6 10h10"/>
                            </svg>
                            <span>Mata Kuliah</span>
                        </a>
                    </li>

                    {{-- Nilai Saya (Khusus Mahasiswa) --}}
                    @if (auth()->user()->role === 'mahasiswa')
                        <li>
                            <a href="{{ route('grades.student') }}" class="sidebar-link {{ request()->routeIs('grades.*') ? 'active' : '' }}" title="Nilai Saya">
                                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="18" y1="20" x2="18" y2="10"/>
                                    <line x1="12" y1="20" x2="12" y2="4"/>
                                    <line x1="6" y1="20" x2="6" y2="14"/>
                                </svg>
                                <span>Nilai Saya</span>
                            </a>
                        </li>
                    @endif

                    {{-- Menu Pengguna (Khusus Admin) --}}
                    @can('viewAny', \App\Models\User::class)
                        <li>
                            <a href="{{ route('users.index') }}" class="sidebar-link {{ request()->routeIs('users.*') || request()->routeIs('register*') ? 'active' : '' }}" title="Pengguna">
                                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                    <circle cx="9" cy="7" r="4"/>
                                    <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                                </svg>
                                <span>Pengguna</span>
                            </a>
                        </li>
                    @endcan
                </ul>
            </div>
        </aside>

        {{-- AREA UTAMA --}}
        <div class="app-main">
            {{-- STICKY HEADER AREA (Header + Tombol Back + Breadcrumb tetap stay saat scroll - Sesuai Gambar 3) --}}
            <div class="sticky-app-header-area" id="stickyAppHeaderArea">
                {{-- HEADER ATAS RESPONSIVE --}}
                <header class="app-header">
                    {{-- Hamburger Toggle Button (Khusus Mobile) --}}
                    <button type="button" class="mobile-hamburger-btn" id="sidebarToggleBtn" aria-label="Buka Menu Navigasi" title="Buka Menu">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="3" y1="12" x2="21" y2="12"/>
                            <line x1="3" y1="6" x2="21" y2="6"/>
                            <line x1="3" y1="18" x2="21" y2="18"/>
                        </svg>
                    </button>

                    <div class="header-actions-right">
                        <x-notification-bell />

                        {{-- Profil Mahasiswa Dinamis & Dropdown --}}
                        <div class="header-user-profile" id="userProfileBtn" title="Menu Pengguna">
                            @php
                                $userNames = explode(' ', auth()->user()->name);
                                $initials = strtoupper(substr($userNames[0] ?? 'U', 0, 1) . (isset($userNames[1]) ? substr($userNames[1], 0, 1) : ''));
                            @endphp
                            <div class="header-avatar">{{ $initials }}</div>
                            <span class="header-user-name">{{ auth()->user()->name }}</span>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m6 9 6 6 6-6"/>
                            </svg>

                            {{-- Dropdown Profile --}}
                            <div class="header-dropdown-menu" id="userProfileDropdown">
                                <div class="dropdown-user-info">
                                    <div class="name">{{ auth()->user()->name }}</div>
                                    <div class="role" style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap; margin-top: 0.2rem;">
                                        <span class="badge {{ auth()->user()->role === 'admin' ? 'badge-danger' : (auth()->user()->role === 'dosen' ? 'badge-primary' : 'badge-secondary') }}" style="font-size: 0.7rem; padding: 0.12rem 0.48rem; font-weight: 700;">
                                            {{ match(auth()->user()->role) { 'admin' => 'Administrator', 'dosen' => 'Dosen', 'mahasiswa' => 'Mahasiswa', default => ucfirst(auth()->user()->role) } }}
                                        </span>
                                        @if (auth()->user()->nim_nip)
                                            <span style="font-size: 0.75rem; color: #64748b; font-family: monospace; font-weight: 600;">
                                                {{ auth()->user()->nim_nip }}
                                            </span>
                                        @endif
                                    </div>
                                    <div style="font-size: 0.75rem; color: #94a3b8; margin-top: 0.25rem; word-break: break-all;">{{ auth()->user()->email }}</div>
                                </div>

                                <a href="{{ route('tentang') }}" class="dropdown-item-link">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="12" r="10"/>
                                        <line x1="12" y1="16" x2="12" y2="12"/>
                                        <line x1="12" y1="8" x2="12.01" y2="8"/>
                                    </svg>
                                    Tentang Aplikasi
                                </a>

                                <div style="border-top: 1px solid #f1f5f9; margin-top: 0.35rem; padding-top: 0.35rem;">
                                    <form action="{{ route('logout') }}" method="POST" style="margin: 0;">
                                        @csrf
                                        <button type="submit" class="dropdown-logout-btn">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                                <polyline points="16 17 21 12 16 7"/>
                                                <line x1="21" y1="12" x2="9" y2="12"/>
                                            </svg>
                                            Keluar
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </header>

                {{-- Header Navigasi Halaman: Tombol Back & Breadcrumb Terpisah Jelas (Sesuai Panduan UI/UX) --}}
                @if (!empty($backUrl) || !empty($breadcrumbs))
                    <div class="page-navigation-header">
                        @if (!empty($backUrl))
                            <div class="nav-back-row">
                                <a href="{{ $backUrl }}"
                                   class="btn-back-action"
                                   title="Kembali ke halaman sebelumnya">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="m15 18-6-6 6-6"/>
                                    </svg>
                                    <span>{{ $backLabel ?? 'Kembali' }}</span>
                                </a>
                            </div>
                        @endif

                        @if (!empty($breadcrumbs))
                            <div class="nav-breadcrumb-row">
                                <x-breadcrumb :items="$breadcrumbs" />
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            @if (isset($errors) && $errors->any())
                <div class="alert alert-danger flash-form-errors">
                    <div class="flash-form-errors-body">
                        <p class="flash-form-errors-title">Terjadi kesalahan pengisian formulir:</p>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <button type="button" class="flash-toast-close" aria-label="Tutup pesan kesalahan" onclick="this.parentElement.remove()">&times;</button>
                </div>
            @endif

            {{-- Slot Konten Halaman --}}
            <main>
                {{ $slot }}
            </main>
        </div>
    </div>
@else
    {{-- Tampilan Tamu (Login, Register, Forgot Password, dll) --}}
    <div class="guest-layout-wrapper">
        <div style="width: 100%; max-width: 1020px; margin: 0 auto; display: flex; flex-direction: column; align-items: center;">
            {{ $slot }}
        </div>
    </div>
@endauth

@auth
{{-- Script Polling Notifikasi & Dropdown Menu --}}
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Polling notifikasi berkala 30 detik
        const badge = document.getElementById('notificationBadge');
        if (badge) {
            setInterval(function () {
                fetch('{{ route('notifications.unreadCount') }}', {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(res => res.json())
                .then(data => {
                    if (data && typeof data.unread_count !== 'undefined') {
                        if (data.unread_count > 0) {
                            badge.textContent = data.unread_count;
                            badge.style.display = 'inline-flex';
                        } else {
                            badge.style.display = 'none';
                        }
                    }
                })
                .catch(() => {});
            }, 30000);
        }

        // Toggle dropdown profile
        const profileBtn = document.getElementById('userProfileBtn');
        const dropdown = document.getElementById('userProfileDropdown');
        if (profileBtn && dropdown) {
            profileBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                dropdown.classList.toggle('show');
            });

            document.addEventListener('click', function(e) {
                if (!profileBtn.contains(e.target)) {
                    dropdown.classList.remove('show');
                }
            });
        }

        // Mobile Sidebar Drawer Toggle & Interactions
        const sidebar = document.getElementById('appSidebar');
        const sidebarToggle = document.getElementById('sidebarToggleBtn');
        const sidebarClose = document.getElementById('sidebarCloseBtn');
        const sidebarBackdrop = document.getElementById('sidebarBackdrop');

        function openSidebar() {
            if (sidebar) sidebar.classList.add('show');
            if (sidebarBackdrop) sidebarBackdrop.classList.add('show');
            document.body.classList.add('drawer-open');
        }

        function closeSidebar() {
            if (sidebar) sidebar.classList.remove('show');
            if (sidebarBackdrop) sidebarBackdrop.classList.remove('show');
            document.body.classList.remove('drawer-open');
        }

        if (sidebarToggle) sidebarToggle.addEventListener('click', openSidebar);
        if (sidebarClose) sidebarClose.addEventListener('click', closeSidebar);
        if (sidebarBackdrop) sidebarBackdrop.addEventListener('click', closeSidebar);

        // Tutup drawer saat link diklik (khusus mobile)
        document.querySelectorAll('.sidebar-link').forEach(function (link) {
            link.addEventListener('click', function () {
                if (window.innerWidth < 768) {
                    closeSidebar();
                }
            });
        });

        // Tutup drawer saat menekan tombol Escape di keyboard
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && sidebar && sidebar.classList.contains('show')) {
                closeSidebar();
            }
        });
    });
</script>
@endauth

<script>
    function clearTransientBanners() {
        const stack = document.getElementById('flashToastStack');
        if (stack) {
            stack.remove();
        }
        document.querySelectorAll('.flash-form-errors').forEach(function (el) {
            el.remove();
        });
    }

    function dismissFlashToast(el) {
        if (!el || el.classList.contains('is-hiding')) return;
        el.classList.add('is-hiding');
        setTimeout(function () {
            if (el.parentElement) el.remove();
            const stack = document.getElementById('flashToastStack');
            if (stack && stack.children.length === 0) {
                stack.remove();
            }
        }, 220);
    }

    function resetSubmittedFormState(form, shouldResetValues) {
        if (!form) return;
        delete form.dataset.submitting;

        form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (btn) {
            btn.disabled = false;
            if (btn.tagName === 'BUTTON' && typeof btn.dataset.originalHtml === 'string') {
                btn.innerHTML = btn.dataset.originalHtml;
                delete btn.dataset.originalHtml;
            }
        });

        if (shouldResetValues && form.dataset.hasErrors !== '1') {
            form.reset();
            form.dispatchEvent(new CustomEvent('lms:form-reset'));
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-flash-toast]').forEach(function (toast, index) {
            let timer = setTimeout(function () {
                dismissFlashToast(toast);
            }, 3800 + index * 450);

            toast.addEventListener('mouseenter', function () {
                clearTimeout(timer);
            });

            toast.addEventListener('mouseleave', function () {
                timer = setTimeout(function () {
                    dismissFlashToast(toast);
                }, 2000);
            });
        });

        document.querySelectorAll('form[data-prevent-resubmit="1"]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (form.dataset.submitting === 'true') {
                    event.preventDefault();
                    return;
                }
                form.dataset.submitting = 'true';
                form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (btn) {
                    if (btn.tagName === 'BUTTON') {
                        btn.dataset.originalHtml = btn.innerHTML;
                        btn.textContent = 'Menyimpan...';
                    }
                    btn.disabled = true;
                });
            });
        });
    });

    function resetPasswordVisibility() {
        document.querySelectorAll('.password-field-wrap').forEach(function (wrap) {
            const input = wrap.querySelector('input');
            const toggleBtn = wrap.querySelector('.password-toggle-btn');
            if (input) {
                input.type = 'password';
            }
            if (toggleBtn) {
                toggleBtn.setAttribute('aria-pressed', 'false');
                toggleBtn.setAttribute('aria-label', 'Tampilkan kata sandi');
                toggleBtn.setAttribute('title', 'Tampilkan kata sandi');
            }
        });
    }

    document.addEventListener('click', function (event) {
        const toggleBtn = event.target.closest('.password-toggle-btn');
        if (!toggleBtn) return;

        const wrap = toggleBtn.closest('.password-field-wrap');
        const input = wrap ? wrap.querySelector('input') : null;
        if (!input) return;

        const showPassword = input.type === 'password';
        input.type = showPassword ? 'text' : 'password';
        toggleBtn.setAttribute('aria-pressed', showPassword ? 'true' : 'false');
        const label = showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi';
        toggleBtn.setAttribute('aria-label', label);
        toggleBtn.setAttribute('title', label);
    });

    window.addEventListener('pagehide', function () {
        clearTransientBanners();
        resetPasswordVisibility();
    });

    window.addEventListener('pageshow', function (event) {
        const navEntries = (window.performance && window.performance.getEntriesByType)
            ? window.performance.getEntriesByType('navigation')
            : [];
        const isBackForward = Boolean(event.persisted)
            || (navEntries.length > 0 && navEntries[0].type === 'back_forward');

        if (isBackForward) {
            clearTransientBanners();
            resetPasswordVisibility();
        }

        document.querySelectorAll('form[data-prevent-resubmit="1"]').forEach(function (form) {
            resetSubmittedFormState(form, isBackForward);
        });
    });
</script>

</body>
</html>
