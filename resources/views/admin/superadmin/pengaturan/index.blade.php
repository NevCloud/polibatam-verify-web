{{-- HW-47 · Pengaturan sistem (NFR-40, AE-14, BR-41). Figma 1562:7446. Data: SuperAdmin\PengaturanController::index.
     Parameter berlaku langsung tanpa ubah kode; setiap perubahan tercatat `ubah_pengaturan`. Rentang kode unik dikunci (T-33). --}}
@extends('layouts.portal')
@section('judul', 'Pengaturan sistem')
@section('konten')
    <x-pv.page-header breadcrumb="Portal Super Admin / Pengaturan Sistem" judul="Pengaturan sistem"
        deskripsi="Parameter bisnis yang dipakai sistem. Perubahan berlaku langsung tanpa mengubah kode dan dicatat di audit log." />

    @if (session('status'))<x-pv.alert nada="success" :judul="session('status')" class="mb-5" />@endif
    @if ($errors->any())<x-pv.alert nada="error" judul="Periksa isian" class="mb-5">{{ $errors->first() }}</x-pv.alert>@endif

    <form method="POST" action="{{ route('admin.pengaturan.simpan') }}" class="flex max-w-3xl flex-col gap-5" novalidate>
        @csrf
        @method('PUT')
        <x-pv.panel judul="Format Nomor Peserta Didik (NPD)">
            <p class="-mt-3 text-compact text-muted">NPD terbit otomatis saat tagihan formulir dinyatakan Lunas (BR-41). Format sementara sampai Polibatam menetapkan format resmi.</p>
            @foreach ($parameter as $p)
                @if ($p['jenis'] === 'npd')
                    <x-pv.field :label="$p['label']" name="nilai[{{ $p['kunci'] }}]" :value="old('nilai.'.$p['kunci'], $p['nilai'])" maxlength="40"
                        :galat="$errors->first('nilai.'.$p['kunci']) ?: null" bantuan="Penanda: {KODE_PEMINATAN}, {TAHUN}, {URUT4} (wajib). NPD yang sudah terbit tidak berubah." />
                @endif
            @endforeach
            <p class="text-compact text-ink">Contoh hasil: <code class="rounded bg-interactive px-2 py-1">{{ $contohNpd }}</code></p>
        </x-pv.panel>

        <x-pv.panel judul="Parameter sistem lainnya (NFR-40)">
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ($parameter as $p)
                    @continue($p['jenis'] === 'npd')
                    <x-pv.field :label="$p['label']" name="nilai[{{ $p['kunci'] }}]" :value="old('nilai.'.$p['kunci'], $p['nilai'])" inputmode="numeric"
                        :galat="$errors->first('nilai.'.$p['kunci']) ?: null" :bantuan="($p['jenis'] === 'daftar' ? 'Contoh: 7, 1 · ' : '').$p['satuan'].' ('.$p['min'].'–'.$p['maks'].')'" />
                @endforeach
            </div>
            <x-pv.daftar-info :baris="['Rentang kode unik pembayaran' => $kodeUnik.' (tetap, keputusan T-33)', 'Format berkas unggahan' => 'PDF / JPG / PNG']" />
        </x-pv.panel>

        <div class="flex justify-end gap-3">
            <x-pv.button variant="secondary" :href="route('admin.pengaturan.index')">Batalkan</x-pv.button>
            <x-pv.button type="submit">Simpan pengaturan</x-pv.button>
        </div>
    </form>
@endsection
