<x-layout title="413 - Berkas Terlalu Besar">
    <div style="max-width: 600px; margin: 4rem auto; text-align: center; padding: 2.5rem; background: #ffffff; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.08); border: 1px solid #e5e7eb;">
        <div style="display: inline-flex; align-items: center; justify-content: center; width: 64px; height: 64px; border-radius: 50%; background-color: #fef3c7; color: #d97706; margin-bottom: 1.5rem;">
            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                <polyline points="17 8 12 3 7 8"/>
                <line x1="12" y1="3" x2="12" y2="15"/>
            </svg>
        </div>

        <h1 style="font-size: 1.875rem; font-weight: 700; color: #111827; margin-bottom: 0.75rem;">
            413 - Ukuran Berkas Terlalu Besar
        </h1>

        <p style="font-size: 1rem; color: #4b5563; line-height: 1.5; margin-bottom: 2rem;">
            Ukuran berkas yang Anda unggah melebihi batas maksimum server (maksimal <strong>20 MB</strong> untuk materi dan <strong>5 MB</strong> untuk pengumpulan tugas). Silakan perkecil ukuran berkas dan coba kembali.
        </p>

        <div style="display: flex; justify-content: center; gap: 1rem; flex-wrap: wrap;">
            @php
                $backTarget = request()->headers->get('referer');
                if (! $backTarget || $backTarget === url()->current()) {
                    $backTarget = route('home');
                }
            @endphp
            <a href="{{ $backTarget }}"
               style="display: inline-flex; align-items: center; padding: 0.625rem 1.25rem; font-size: 0.875rem; font-weight: 500; border-radius: 8px; background-color: #f3f4f6; color: #374151; text-decoration: none; border: 1px solid #d1d5db;">
                &larr; Kembali ke Halaman Sebelumnya
            </a>

            <a href="{{ route('home') }}"
               style="display: inline-flex; align-items: center; padding: 0.625rem 1.25rem; font-size: 0.875rem; font-weight: 500; border-radius: 8px; background-color: #2563eb; color: #ffffff; text-decoration: none;">
                Halaman Utama
            </a>
        </div>
    </div>
</x-layout>
