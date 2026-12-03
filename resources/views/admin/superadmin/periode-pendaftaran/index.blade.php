{{-- HW-38 · Periode pendaftaran (FR-50, BR-54, AC-25.1–25.3). Figma 3048:2379.
     Data: SuperAdmin\PeriodeController::pendaftaran. Tidak boleh tumpang-tindih → paling banyak satu periode Dibuka.
     Dibuka/ditutup otomatis (`periode:buka` / `periode:tutup`). `?ubah={id}`: Dijadwalkan = semua isian, Dibuka = nama & tanggal selesai. --}}
@extends('layouts.portal')
@section('judul', 'Periode pendaftaran')
@section('konten')
    <x-pv.page-header breadcrumb="Portal Super Admin / Periode / Pendaftaran" judul="Periode pendaftaran"
        deskripsi="Periode tidak boleh tumpang-tindih, sehingga hanya satu periode yang Dibuka pada satu waktu. Pendaftaran dibuka dan ditutup otomatis sesuai tanggal (WIB)." />
    @include('admin.superadmin.periode-pendaftaran.tab', ['aktif' => 'pendaftaran'])

    @if (session('status'))<x-pv.alert nada="success" :judul="session('status')" class="mb-5" />@endif

    <div class="grid gap-5 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <x-pv.tabel :kolom="['Nama periode', 'Mulai', 'Selesai', 'Status', 'Aksi']" class="xl:self-start">
            @forelse ($baris as $b)
                <tr @class(['bg-interactive/40' => ($ubah['id'] ?? null) === $b['id']])>
                    <td class="px-6 py-4 text-body-sm font-semibold text-ink">{{ $b['nama'] }}</td>
                    <td class="px-6 py-4 text-body-sm whitespace-nowrap text-ink">{{ $b['mulai'] }}</td>
                    <td class="px-6 py-4 text-body-sm whitespace-nowrap text-ink">{{ $b['selesai'] }}</td>
                    <td class="px-6 py-4"><x-pv.badge :nada="$b['nada']">{{ $b['status'] }}</x-pv.badge></td>
                    <td class="px-6 py-4 text-body-sm">
                        @if ($b['bisa_ubah'])
                            <a href="{{ route('admin.periode-pendaftaran.index', ['ubah' => $b['id']]) }}" class="font-bold text-link hover:underline">Ubah<span class="sr-only"> {{ $b['nama'] }}</span></a>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-6 py-10"><x-pv.empty-state judul="Belum ada periode pendaftaran" /></td></tr>
            @endforelse
        </x-pv.tabel>

        <x-pv.panel :judul="$ubah ? 'Ubah '.$ubah['nama'] : 'Tambah periode'" class="xl:self-start">
            <form method="POST" action="{{ $ubah ? route('admin.periode-pendaftaran.update', $ubah['id']) : route('admin.periode-pendaftaran.store') }}" class="flex flex-col gap-4" novalidate>
                @csrf
                @if ($ubah) @method('PUT') @endif
                <x-pv.field label="Nama periode" name="nama" :value="old('nama', $ubah['nama'] ?? '')" wajib maxlength="100" placeholder="mis. Gelombang 1 · 2027" />
                <x-pv.field label="Tanggal mulai" name="tanggal_mulai" type="date" :value="old('tanggal_mulai', $ubah['mulai'] ?? '')" :wajib="! ($ubah['dibuka'] ?? false)"
                    :readonly="$ubah['dibuka'] ?? false" :bantuan="($ubah['dibuka'] ?? false) ? 'Periode sudah Dibuka: tanggal mulai tidak dapat diubah.' : 'Dibuka pukul 00.00 WIB.'" />
                <x-pv.field label="Tanggal selesai" name="tanggal_selesai" type="date" :value="old('tanggal_selesai', $ubah['selesai'] ?? '')" wajib bantuan="Ditutup pukul 23.59 WIB." />
                <p class="text-caption text-muted">Saat periode ditutup: Draf otomatis Dibatalkan dan kuota minimum dievaluasi Super Admin.</p>
                <div class="flex flex-wrap justify-end gap-3 border-t border-line pt-4">
                    @if ($ubah)<x-pv.button variant="secondary" :href="route('admin.periode-pendaftaran.index')">Batal</x-pv.button>@endif
                    <x-pv.button type="submit">Simpan</x-pv.button>
                </div>
            </form>
        </x-pv.panel>
    </div>
@endsection
