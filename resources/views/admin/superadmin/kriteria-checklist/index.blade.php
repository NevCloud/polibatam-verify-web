{{-- HW-48 · Kriteria checklist dokumen (K-39, A-64). Figma 3048:2750. Data: SuperAdmin\PengaturanController::kriteria.
     Tab per jenis dokumen; tanpa hapus — dinonaktifkan agar riwayat verifikasi lama tetap terbaca. --}}
@extends('layouts.portal')
@section('judul', 'Kriteria checklist dokumen')
@section('konten')
    <x-pv.page-header breadcrumb="Portal Super Admin / Kriteria Checklist" judul="Kriteria checklist dokumen"
        deskripsi="Kriteria aktif tampil di formulir verifikasi Admin SILAU. Kriteria lama tetap tersimpan pada riwayat verifikasi yang sudah ada." />

    @if (session('status'))<x-pv.alert nada="success" :judul="session('status')" class="mb-5" />@endif

    <nav class="mb-5 flex flex-wrap gap-1 self-start rounded-card bg-interactive p-1.5" aria-label="Jenis dokumen">
        @foreach ($jenisTersedia as $kode => $label)
            <x-pv.tab :aktif="$jenis === $kode" :href="route('admin.kriteria-checklist.index', ['jenis' => $kode])">{{ $label }}</x-pv.tab>
        @endforeach
    </nav>

    <div class="grid gap-5 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <x-pv.tabel :kolom="['Urut', 'Kriteria', 'Status', 'Aksi']" class="xl:self-start">
            @forelse ($baris as $b)
                <tr @class(['bg-interactive/40' => ($ubah['id'] ?? null) === $b['id']])>
                    <td class="px-6 py-4 text-body-sm text-ink">{{ $b['urutan'] }}</td>
                    <td class="px-6 py-4 text-body-sm text-ink">{{ $b['teks'] }}</td>
                    <td class="px-6 py-4"><x-pv.badge :nada="$b['aktif'] ? 'success' : 'neutral'">{{ $b['aktif'] ? 'Aktif' : 'Nonaktif' }}</x-pv.badge></td>
                    <td class="px-6 py-4 text-body-sm">
                        <div class="flex flex-wrap gap-3">
                            <a href="{{ route('admin.kriteria-checklist.index', ['jenis' => $jenis, 'ubah' => $b['id']]) }}" class="font-bold text-link hover:underline">Ubah<span class="sr-only"> {{ $b['teks'] }}</span></a>
                            <form method="POST" action="{{ route('admin.kriteria-checklist.status', $b['id']) }}">@csrf @method('PUT')
                                <button type="submit" class="font-bold text-link hover:underline">{{ $b['aktif'] ? 'Nonaktifkan' : 'Aktifkan' }}<span class="sr-only"> {{ $b['teks'] }}</span></button></form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-6 py-10"><x-pv.empty-state judul="Belum ada kriteria" deskripsi="Tambahkan kriteria pertama untuk dokumen ini." /></td></tr>
            @endforelse
        </x-pv.tabel>

        <x-pv.panel :judul="$ubah ? 'Ubah kriteria' : 'Tambah kriteria'" class="xl:self-start">
            <form method="POST" action="{{ $ubah ? route('admin.kriteria-checklist.update', $ubah['id']) : route('admin.kriteria-checklist.store') }}" class="flex flex-col gap-4" novalidate>
                @csrf
                @if ($ubah) @method('PUT') @else <input type="hidden" name="jenis_dokumen" value="{{ $jenis }}"> @endif
                <x-pv.field label="Teks kriteria" name="teks" :value="old('teks', $ubah['teks'] ?? '')" wajib maxlength="255" placeholder="mis. Tanggal terbit tercantum" />
                <x-pv.field label="Urutan" name="urutan" type="number" :value="old('urutan', $ubah['urutan'] ?? $urutanBerikut)" wajib min="1" max="99" />
                <div class="flex justify-end gap-3 border-t border-line pt-4">
                    @if ($ubah)<x-pv.button variant="secondary" :href="route('admin.kriteria-checklist.index', ['jenis' => $jenis])">Batal</x-pv.button>@endif
                    <x-pv.button type="submit">Simpan</x-pv.button>
                </div>
            </form>
        </x-pv.panel>
    </div>
@endsection
