{{-- HW-22 · Data Pendaftaran (FR-63, FR-64, BR-64, BR-66, BR-67, AC-31.1–31.9). Figma 1562:5268.
     Data: Admin\DataPendaftaranController::index (DataPendaftaranQuery via pv_report + VIEW v_data_pendaftaran, tanpa Draf).
     Draf hanya angka. Aksi massal satu-satunya = ekspor baris terpilih; tombol ekspor & kotak centang hanya SILAU/Super Admin. --}}
@extends('layouts.portal')
@section('judul', 'Data pendaftaran')
@section('konten')
    @php
        $q = array_filter($filter, fn ($v) => $v !== '');
        $urut = fn (string $k) => route('admin.data-pendaftaran.index', ['urut' => $k, 'arah' => $filter['urut'] === $k && $filter['arah'] === 'asc' ? 'desc' : 'asc'] + $q);
        $panah = fn (string $k) => $filter['urut'] === $k ? ($filter['arah'] === 'asc' ? '↑' : '↓') : '↕';
    @endphp
    <x-pv.page-header breadcrumb="Portal Admin / Data Pendaftaran" judul="Daftar data pendaftaran"
        deskripsi="Seluruh pendaftaran yang sudah diajukan (semua status kecuali Draf). Baca-saja; verifikasi dilakukan dari antrean."
        :chip="$filter['periode'] !== '' ? ($periodeTersedia[$filter['periode']] ?? null) : null" />

    @if (session('status'))<x-pv.alert nada="success" :judul="session('status')" class="mb-5" />@endif
    @if ($errors->any())<x-pv.alert nada="error" :judul="$errors->first()" class="mb-5" />@endif

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <p class="text-caption text-muted">{{ number_format($total, 0, ',', '.') }} diajukan ·
            {{ $draf !== null ? number_format($draf, 0, ',', '.').' draf tidak ditampilkan' : 'pilih periode untuk melihat jumlah Draf' }}</p>
        @if ($bisaEkspor)
            <form method="POST" action="{{ route('admin.data-pendaftaran.ekspor') }}" class="flex gap-3">
                @csrf
                @foreach ($q as $k => $v)<input type="hidden" name="filter[{{ $k }}]" value="{{ $v }}">@endforeach
                <x-pv.button type="submit" name="format" value="xlsx" variant="secondary">Ekspor Excel</x-pv.button>
                <x-pv.button type="submit" name="format" value="pdf" variant="secondary">Ekspor PDF</x-pv.button>
            </form>
        @endif
    </div>

    <x-pv.panel judul="Filter pendaftaran" class="mb-5">
        <form method="GET" action="{{ route('admin.data-pendaftaran.index') }}" class="flex flex-col gap-4">
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ([['periode', 'Periode', 'Semua periode', $periodeTersedia], ['track', 'Track', 'Semua track', $trackTersedia], ['peminatan', 'Peminatan', 'Semua peminatan', $peminatanTersedia], ['status', 'Status pendaftaran', 'Semua status', $statusTersedia]] as [$nama, $label, $semua, $pilihan])
                    <x-pv.field :label="$label" :name="$nama" type="select">
                        <option value="">{{ $semua }}</option>
                        @foreach ($pilihan as $nilai => $teks)
                            <option value="{{ $nilai }}" @selected((string) $filter[$nama] === (string) $nilai)>{{ $teks }}</option>
                        @endforeach
                    </x-pv.field>
                @endforeach
                <x-pv.field label="Diajukan dari" name="dari" type="date" :value="$filter['dari']" />
                <x-pv.field label="Diajukan sampai" name="sampai" type="date" :value="$filter['sampai']" />
                <x-pv.field label="Cari peserta" name="q" type="search" :value="$filter['q']" placeholder="Nama, nomor pendaftaran, atau NIK" class="sm:col-span-2" />
            </div>
            <div class="flex flex-wrap justify-end gap-3">
                <x-pv.button variant="secondary" :href="route('admin.data-pendaftaran.index')">Reset filter</x-pv.button>
                <x-pv.button type="submit">Terapkan filter</x-pv.button>
            </div>
        </form>
    </x-pv.panel>

    <x-pv.panel judul="Data pengajuan" x-data="{ pilih: [] }">
        <x-slot:aksi><x-pv.chip>{{ number_format($total, 0, ',', '.') }} pendaftaran</x-pv.chip></x-slot:aksi>
        @if ($bisaEkspor)
            <form id="form-terpilih" method="POST" action="{{ route('admin.data-pendaftaran.ekspor') }}" x-show="pilih.length" x-cloak
                  class="flex flex-wrap items-center gap-3 rounded-card bg-interactive px-4 py-3">
                @csrf
                <span class="text-compact font-bold text-ink" x-text="`${pilih.length} baris dipilih`"></span>
                <select name="format" aria-label="Format ekspor terpilih" class="h-9 rounded-control border border-control bg-surface px-2.5 text-compact">
                    <option value="xlsx">Ekspor terpilih · Excel</option><option value="pdf">Ekspor terpilih · PDF</option>
                </select>
                <x-pv.button type="submit">Ekspor</x-pv.button>
                <button type="button" class="text-compact font-bold text-link hover:underline" x-on:click="pilih = []">Batalkan pilihan</button>
            </form>
        @endif
        <div class="overflow-x-auto rounded-control border border-line">
            <table class="w-full min-w-[880px] text-left">
                <thead class="border-b border-line bg-interactive/70 text-caption font-semibold tracking-[0.6px] text-muted uppercase">
                    <tr>
                        @if ($bisaEkspor)
                            <th scope="col" class="w-10 px-4 py-3"><input type="checkbox" aria-label="Pilih semua di halaman ini" class="accent-primary"
                                x-on:change="pilih = $event.target.checked ? {{ Js::from(array_column($baris, 'id')) }} : []"></th>
                        @endif
                        @foreach (['nomor' => 'No. pendaftaran', 'nama' => 'Nama', 'peminatan' => 'Peminatan', 'waktu' => 'Diajukan', 'status' => 'Status'] as $k => $label)
                            <th scope="col" class="px-4 py-3"><a href="{{ $urut($k) }}" class="hover:text-ink">{{ $label }} <span aria-hidden="true">{{ $panah($k) }}</span></a></th>
                        @endforeach
                        <th scope="col" class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line text-body-sm text-ink">
                    @forelse ($baris as $b)
                        <tr x-bind:class="pilih.includes({{ $b['id'] }}) && 'bg-interactive/40'">
                            @if ($bisaEkspor)
                                <td class="px-4 py-3"><input type="checkbox" name="pilih[]" value="{{ $b['id'] }}" form="form-terpilih" x-model.number="pilih" class="accent-primary" aria-label="Pilih {{ $b['nomor'] }}"></td>
                            @endif
                            <td class="px-4 py-3 whitespace-nowrap">{{ $b['nomor'] }}</td>
                            <td class="px-4 py-3"><span class="font-semibold">{{ $b['nama'] }}</span><span class="block text-caption text-muted">{{ $b['track'] }} · NIK {{ $b['nik'] }}</span></td>
                            <td class="px-4 py-3">{{ $b['peminatan'] }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $b['waktu'] }}</td>
                            <td class="px-4 py-3"><x-pv.badge-status :status="$b['status']" /></td>
                            <td class="px-4 py-3"><a href="{{ $b['href'] }}" class="font-bold text-link hover:underline">Lihat detail<span class="sr-only"> {{ $b['nomor'] }}</span></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-6 py-10"><x-pv.empty-state judul="Tidak ada pendaftaran" deskripsi="Ubah filter atau tunggu pendaftar mengajukan formulir." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-pv.paginasi :rentang="$paginasi->total() ? $paginasi->firstItem().'–'.$paginasi->lastItem() : '0'" :total="$paginasi->total()" satuan="pendaftaran"
                :tautan="$paginasi->linkCollection()->all()" :sebelumnya="$paginasi->previousPageUrl()" :berikutnya="$paginasi->nextPageUrl()" />
        </div>
        <p class="text-caption text-muted">NIK selalu tersamar. Ekspor berisi kolom daftar tanpa Draf, tanpa rekening dan berkas; tautan unduhan berlaku 24 jam.</p>
    </x-pv.panel>
@endsection
