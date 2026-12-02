{{-- HW-40 · Rollover semester: pilih periode → pratinjau → konfirmasi → proses (FR-51, FR-52, BR-44, BR-45, AC-26.1–26.6). Figma 3048:2499.
     Data: SuperAdmin\RolloverController. $tahap: pilih | pratinjau | diproses | selesai. Eksekusi = job antrean (K-35);
     peserta yang mulai di periode tujuan dilewati (T-32). --}}
@extends('layouts.portal')
@section('judul', 'Rollover semester')
@section('konten')
    @php
        $urutan = ['pilih' => 1, 'pratinjau' => 2, 'diproses' => 4, 'selesai' => 5];
        $posisi = $urutan[$tahap];
        $keterangan = ['naik' => 'tagihan semester berikutnya diterbitkan', 'selesai' => 'tidak diterbitkan tagihan', 'tertahan' => 'tunggakan belum Lunas', 'dilewati' => 'baru mulai di periode ini'];
    @endphp
    <x-pv.page-header breadcrumb="Portal Super Admin / Rollover" judul="Rollover semester" deskripsi="Naikkan semester Peserta Didik ke periode akademik berikutnya. Satu kali per periode akademik; gagal di tengah = tidak ada yang berubah." />

    <ol class="mb-6 grid gap-3 sm:grid-cols-4" aria-label="Tahap rollover">
        @foreach (['Pilih periode', 'Pratinjau', 'Konfirmasi', 'Proses'] as $i => $label)
            <li><x-pv.step :nomor="$i + 1" :label="$label" :state="$posisi > $i + 1 ? 'selesai' : ($posisi === $i + 1 ? 'aktif' : 'belum')" /></li>
        @endforeach
    </ol>

    @if (session('status'))<x-pv.alert nada="success" :judul="session('status')" class="mb-5" />@endif
    @foreach (['periode', 'setuju'] as $k)
        @if ($errors->has($k))<x-pv.alert nada="error" :judul="$errors->first($k)" class="mb-5" />@endif
    @endforeach
    @if ($gagal && $tahap !== 'selesai')
        <x-pv.alert nada="error" judul="Rollover terakhir gagal — tidak ada perubahan (rollback)" class="mb-5">{{ $gagal }}</x-pv.alert>
    @endif

    <form method="GET" action="{{ route('admin.rollover.index') }}" class="mb-5 grid gap-4 sm:grid-cols-2" x-data>
        <x-pv.field label="Periode akademik tujuan" name="periode" type="select" x-on:change="$el.form.requestSubmit()">
            @forelse ($periodeTersedia as $id => $nama)
                <option value="{{ $id }}" @selected(($periode['id'] ?? null) === $id)>{{ $nama }}</option>
            @empty
                <option value="">Belum ada periode akademik</option>
            @endforelse
        </x-pv.field>
        @if ($pratinjau)
            <x-pv.field label="Peserta Didik yang diproses" name="jumlah" :value="count($pratinjau['naik']) + count($pratinjau['selesai']) + count($pratinjau['tertahan'])" readonly />
        @endif
    </form>

    @if ($tahap === 'pilih')
        <x-pv.empty-state judul="Belum ada periode akademik" deskripsi="Buat periode akademik baru di menu Periode sebelum menjalankan rollover." />
    @elseif ($tahap === 'diproses')
        <x-pv.alert judul="Rollover {{ $periode['nama'] }} sedang diproses">Halaman ini dapat ditutup. Hasil dikirim lewat notifikasi; muat ulang untuk melihat status.</x-pv.alert>
    @elseif ($tahap === 'selesai')
        <x-pv.panel judul="Rollover {{ $periode['nama'] }} selesai">
            <x-pv.daftar-info :baris="['Dijalankan' => $hasil['waktu'].($hasil['oleh'] ? ' oleh '.$hasil['oleh'] : '')]" />
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                @foreach (['naik' => 'Naik semester', 'selesai' => 'Selesai Masa Program', 'tertahan' => 'Tertahan', 'dilewati' => 'Dilewati', 'tagihan_terbit' => 'Tagihan terbit'] as $k => $label)
                    <x-pv.stat-card :label="$label" :nilai="$hasil['ringkas'][$k] ?? 0" />
                @endforeach
            </div>
            <p class="text-caption text-muted">Rollover periode ini tidak dapat dijalankan lagi (BR-44). Ringkasan tercatat di audit log.</p>
        </x-pv.panel>
    @else
        <div class="mb-5 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($kategori as $k => $label)
                <x-pv.stat-card :label="$label" :nilai="count($pratinjau[$k])" :keterangan="$keterangan[$k]" />
            @endforeach
        </div>

        @foreach (['tertahan', 'naik', 'selesai', 'dilewati'] as $k)
            <details class="mb-4 rounded-sheet border border-line bg-surface p-5" @if ($k === 'tertahan') open @endif>
                <summary class="cursor-pointer text-subheading font-bold text-primary">Daftar {{ $kategori[$k] }} ({{ count($pratinjau[$k]) }})</summary>
                @if ($pratinjau[$k])
                    <div class="mt-4 max-h-[420px] overflow-auto rounded-control border border-line">
                        <table class="w-full min-w-[640px] text-left text-compact">
                            <thead class="sticky top-0 border-b border-line bg-interactive text-caption text-muted">
                                <tr><th class="px-3 py-2.5">NPD</th><th class="px-3 py-2.5">Nama</th><th class="px-3 py-2.5">Peminatan</th><th class="px-3 py-2.5">Semester</th><th class="px-3 py-2.5">Keterangan</th></tr>
                            </thead>
                            <tbody class="divide-y divide-line text-ink">
                                @foreach ($pratinjau[$k] as $r)
                                    <tr>
                                        <td class="px-3 py-2">{{ $r['npd'] }}</td><td class="px-3 py-2">{{ $r['nama'] }}</td><td class="px-3 py-2">{{ $r['peminatan'] }}</td>
                                        <td class="px-3 py-2">{{ $r['semester'] }} / {{ $r['durasi'] }}</td>
                                        <td class="px-3 py-2">{{ match ($k) { 'naik' => 'Menjadi Belum Aktif Semester '.($r['semester'] + 1), 'selesai' => 'Semester terakhir', 'tertahan' => 'Semester '.$r['semester'].' belum Lunas', default => 'Tagihan Semester '.$r['semester'].' milik periode ini' } }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="mt-3 text-compact text-muted">Tidak ada.</p>
                @endif
            </details>
        @endforeach

        <form method="POST" action="{{ route('admin.rollover.jalankan', $periode['id']) }}" class="mt-5 flex flex-col gap-4 rounded-sheet border border-line bg-surface p-5 sm:flex-row sm:items-center sm:justify-between">
            @csrf
            <label class="flex items-start gap-2 text-compact text-ink">
                <input type="checkbox" name="setuju" value="1" class="mt-0.5 accent-primary" required>
                Saya sudah memeriksa pratinjau. Rollover {{ $periode['nama'] }} (mulai {{ $periode['mulai'] }}) hanya dapat dijalankan satu kali.
            </label>
            <div class="flex shrink-0 gap-3">
                <x-pv.button variant="secondary" :href="route('admin.periode-akademik.index')">Kembali</x-pv.button>
                <x-pv.button type="submit">Konfirmasi rollover</x-pv.button>
            </div>
        </form>
    @endif
@endsection
