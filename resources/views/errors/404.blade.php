<x-layout title="404 - Halaman Tidak Ditemukan">
    <div style="max-width: 600px; margin: 4rem auto; text-align: center; padding: 2.5rem; background: #ffffff; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.08); border: 1px solid #e5e7eb;">
        <div style="display: inline-flex; align-items: center; justify-content: center; width: 64px; height: 64px; border-radius: 50%; background-color: #eff6ff; color: #2563eb; margin-bottom: 1.5rem;">
            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8"/>
                <line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
        </div>

        <h1 style="font-size: 1.875rem; font-weight: 700; color: #111827; margin-bottom: 0.75rem;">
            404 - Halaman Tidak Ditemukan
        </h1>

        <p style="font-size: 1rem; color: #4b5563; line-height: 1.5; margin-bottom: 2rem;">
            Maaf, halaman atau data yang Anda cari tidak ditemukan atau alamat URL yang dituju sudah dipindahkan.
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
