<x-layout title="419 - Sesi Kedaluwarsa">
    <div style="max-width: 600px; margin: 4rem auto; text-align: center; padding: 2.5rem; background: #ffffff; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.08); border: 1px solid #e5e7eb;">
        <div style="display: inline-flex; align-items: center; justify-content: center; width: 64px; height: 64px; border-radius: 50%; background-color: #fef3c7; color: #d97706; margin-bottom: 1.5rem;">
            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"/>
                <polyline points="12 6 12 12 16 14"/>
            </svg>
        </div>

        <h1 style="font-size: 1.875rem; font-weight: 700; color: #111827; margin-bottom: 0.75rem;">
            419 - Sesi Halaman Kedaluwarsa
        </h1>

        <p style="font-size: 1rem; color: #4b5563; line-height: 1.5; margin-bottom: 2rem;">
            Sesi formulir Anda telah habis demi keamanan. Silakan muat ulang halaman dan coba kirim kembali.
        </p>

        <div style="display: flex; justify-content: center; gap: 1rem; flex-wrap: wrap;">
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('home') }}"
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

