{{-- HW-39 · Periode akademik (FR-50, BR-35). Figma 3048:2445.
     Data: SuperAdmin\PeriodeController::akademik. Jatuh tempo tagihan semester = tanggal mulai − H (otomatis, BR-35).
     Tidak dapat diubah setelah rollover-nya dijalankan. --}}
@extends('layouts.portal')
@section('judul', 'Periode akademik')
@section('konten')
    <x-pv.page-header breadcrumb="Portal Super Admin / Periode / Akademik" judul="Periode akademik"
        :deskripsi="'Jatuh tempo tagihan semester ditetapkan otomatis H-'.$hariJatuhTempo.' sebelum tanggal mulai.'" />
    @include('admin.superadmin.periode-pendaftaran.tab', ['aktif' => 'akademik'])

    @if (session('status'))<x-pv.alert nada="success" :judul="session('status')" class="mb-5" />@endif

    <div class="grid gap-5 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <x-pv.tabel :kolom="['Periode akademik', 'Mulai', 'Selesai', 'Jatuh tempo', 'Rollover', 'Aksi']" class="xl:self-start">
            @forelse ($baris as $b)
                <tr @class(['bg-interactive/40' => ($ubah['id'] ?? null) === $b['id']])>
                    <td class="px-6 py-4 text-body-sm font-semibold text-ink">{{ $b['nama'] }}</td>
                    <td class="px-6 py-4 text-body-sm whitespace-nowrap text-ink">{{ $b['mulai'] }}</td>
                    <td class="px-6 py-4 text-body-sm whitespace-nowrap text-ink">{{ $b['selesai'] }}</td>
                    <td class="px-6 py-4 text-body-sm whitespace-nowrap text-ink">{{ $b['jatuh_tempo'] }}</td>
                    <td class="px-6 py-4"><x-pv.badge :nada="$b['bisa_ubah'] ? 'warning' : 'success'">{{ $b['rollover'] }}</x-pv.badge></td>
                    <td class="px-6 py-4 text-body-sm">
                        @if ($b['bisa_ubah'])
                            <a href="{{ route('admin.periode-akademik.index', ['ubah' => $b['id']]) }}" class="font-bold text-link hover:underline">Ubah<span class="sr-only"> {{ $b['nama'] }}</span></a>
                        @else
                            <a href="{{ route('admin.rollover.index', ['periode' => $b['id']]) }}" class="font-bold text-link hover:underline">Lihat<span class="sr-only"> rollover {{ $b['nama'] }}</span></a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-6 py-10"><x-pv.empty-state judul="Belum ada periode akademik" /></td></tr>
            @endforelse
        </x-pv.tabel>

        <x-pv.panel :judul="$ubah ? 'Ubah '.$ubah['nama'] : 'Tambah periode akademik'" class="xl:self-start"
            x-data="{ mulai: {{ Js::from(old('tanggal_mulai', $ubah['mulai'] ?? '')) }}, hari: {{ $hariJatuhTempo }},
                      get jatuhTempo() { if (!this.mulai) return '—'; const d = new Date(this.mulai + 'T00:00:00'); d.setDate(d.getDate() - this.hari);
                          return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }) } }">
            <form method="POST" action="{{ $ubah ? route('admin.periode-akademik.update', $ubah['id']) : route('admin.periode-akademik.store') }}" class="flex flex-col gap-4" novalidate>
                @csrf
                @if ($ubah) @method('PUT') @endif
                <x-pv.field label="Nama" name="nama" :value="old('nama', $ubah['nama'] ?? '')" wajib maxlength="100" placeholder="mis. Ganjil 2027/2028" />
                <x-pv.field label="Tanggal mulai" name="tanggal_mulai" type="date" :value="old('tanggal_mulai', $ubah['mulai'] ?? '')" wajib x-model="mulai" />
                <x-pv.field label="Tanggal selesai" name="tanggal_selesai" type="date" :value="old('tanggal_selesai', $ubah['selesai'] ?? '')" wajib />
                <div class="flex flex-col gap-1.5">
                    <span class="text-body-sm font-medium text-ink">Jatuh tempo (otomatis)</span>
                    <p class="flex h-control items-center rounded-control border border-control bg-canvas px-3.5 text-body-sm text-ink" x-text="jatuhTempo" aria-live="polite">—</p>
                </div>
                <div class="flex flex-wrap justify-end gap-3 border-t border-line pt-4">
                    @if ($ubah)<x-pv.button variant="secondary" :href="route('admin.periode-akademik.index')">Batal</x-pv.button>@endif
                    <x-pv.button type="submit">Simpan</x-pv.button>
                </div>
            </form>
        </x-pv.panel>
    </div>
@endsection
