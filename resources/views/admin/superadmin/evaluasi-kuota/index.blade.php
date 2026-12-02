{{-- HW-41 · Evaluasi kuota & pembatalan peminatan (FR-39, FR-40, BR-23, BR-24, AC-18.1–18.5). Figma 3048:2554.
     Data: SuperAdmin\EvaluasiKuotaController (KuotaQuery: NPD Terbit vs kuota minimum, K-42). `?batal=` membuka formulir + dampak.
     Dasar kuota minimum hanya setelah periode ditutup & di bawah minimum; kesepakatan kapan saja dengan alasan wajib. --}}
@extends('layouts.portal')
@section('judul', 'Evaluasi kuota')
@section('konten')
    <x-pv.page-header breadcrumb="Portal Super Admin / Evaluasi Kuota" judul="Evaluasi kuota"
        deskripsi="Bandingkan NPD Terbit dengan kuota minimum. Pembatalan peminatan membatalkan seluruh pendaftarannya dan memicu refund otomatis."
        :chip="$periode['nama'] ?? null" />

    @if (session('status'))<x-pv.alert nada="success" :judul="session('status')" class="mb-5" />@endif
    @if ($errors->has('dasar'))<x-pv.alert nada="error" :judul="$errors->first('dasar')" class="mb-5" />@endif

    <form method="GET" action="{{ route('admin.evaluasi-kuota.index') }}" class="mb-4 grid gap-4 sm:grid-cols-2 xl:w-1/2" x-data>
        <x-pv.field label="Periode pendaftaran" name="periode" type="select" x-on:change="$el.form.requestSubmit()">
            @foreach ($periodeTersedia as $id => $nama)
                <option value="{{ $id }}" @selected(($periode['id'] ?? null) === $id)>{{ $nama }}</option>
            @endforeach
        </x-pv.field>
    </form>

    @if ($periode && ! $periode['ditutup'])
        <x-pv.alert class="mb-5" judul="Periode masih berjalan ({{ $periode['sisa_hari'] }} hari lagi)">Evaluasi kuota minimum final setelah periode ditutup. Saat ini hanya pembatalan karena kesepakatan terbaru yang tersedia.</x-pv.alert>
    @endif

    <x-pv.tabel :kolom="['Peminatan', 'NPD Terbit', 'Kuota min.', 'Status', 'Aksi']" class="mb-5">
        @forelse ($baris as $b)
            <tr @class(['bg-interactive/40' => ($pilihan['id'] ?? null) === $b['id']])>
                <td class="px-6 py-4 text-body-sm text-ink">{{ $b['peminatan'] }}<span class="block text-caption text-muted">{{ $b['track'] }} · {{ $b['kode'] }}</span></td>
                <td class="px-6 py-4 text-body-sm text-ink">{{ $b['npd_terbit'] }}</td>
                <td class="px-6 py-4 text-body-sm text-ink">{{ $b['kuota_min'] }}</td>
                <td class="px-6 py-4"><x-pv.badge :nada="$b['nada']">{{ $b['penanda'] === 'Tercapai' ? 'Memenuhi' : $b['penanda'] }}</x-pv.badge></td>
                <td class="px-6 py-4 text-body-sm">
                    @if ($b['dibatalkan'])
                        —
                    @else
                        <a href="{{ route('admin.evaluasi-kuota.index', ['periode' => $periode['id'], 'batal' => $b['id']]) }}#batalkan" class="font-bold text-link hover:underline">Batalkan peminatan<span class="sr-only"> {{ $b['peminatan'] }}</span></a>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-6 py-10"><x-pv.empty-state judul="Belum ada peminatan pada periode ini" /></td></tr>
        @endforelse
    </x-pv.tabel>

    @if ($pilihan)
        <form id="batalkan" method="POST" action="{{ route('admin.evaluasi-kuota.batalkan', $pilihan['id']) }}" class="grid gap-5 xl:grid-cols-2" novalidate
              x-data="{ dasar: {{ Js::from(old('dasar', $pilihan['boleh_kuota_minimum'] ? 'kuota_minimum' : 'kesepakatan')) }} }">
            @csrf
            <x-pv.panel :judul="'Batalkan peminatan '.$pilihan['peminatan']">
                <x-pv.field label="Dasar pembatalan" name="dasar" type="select" wajib x-model="dasar">
                    @foreach ($dasar as $nilai => $teks)
                        <option value="{{ $nilai }}" @disabled($nilai === 'kuota_minimum' && ! $pilihan['boleh_kuota_minimum'])>{{ $teks }}</option>
                    @endforeach
                </x-pv.field>
                @unless ($pilihan['boleh_kuota_minimum'])
                    <p class="-mt-3 text-caption text-muted">Dasar kuota minimum tidak tersedia: periode belum ditutup atau NPD Terbit ({{ $pilihan['npd_terbit'] }}) sudah memenuhi minimum ({{ $pilihan['kuota_min'] }}).</p>
                @endunless
                <x-pv.field label="Alasan" name="alasan" type="textarea" maxlength="1000"
                    :value="old('alasan', $pilihan['boleh_kuota_minimum'] ? 'NPD Terbit '.$pilihan['npd_terbit'].' dari minimum '.$pilihan['kuota_min'].' pada penutupan periode.' : '')"
                    bantuan="Wajib untuk dasar kesepakatan terbaru. Tercatat di audit log bersama pelaksana dan waktu." />
            </x-pv.panel>

            <x-pv.panel judul="Dampak" class="border-error-line bg-error-surface xl:self-start">
                <x-pv.daftar-info :baris="[
                    'Pendaftar terdampak' => $pilihan['dampak']['pendaftar'].' pendaftar',
                    'Refund dibuat' => $pilihan['dampak']['refund'].' refund · '.$pilihan['dampak']['nominal_teks'],
                    'Status pendaftaran' => '→ Dibatalkan (termasuk Draf & NPD Terbit)',
                ]" />
                <p class="text-caption text-muted">Tagihan belum Lunas dibatalkan. Pembayaran yang belum terverifikasi masuk refund dan dicocokkan Admin Keuangan. Tindakan ini tidak dapat dibatalkan.</p>
                <div class="flex flex-wrap justify-end gap-3">
                    <x-pv.button variant="secondary" :href="route('admin.evaluasi-kuota.index', ['periode' => $periode['id']])">Batal</x-pv.button>
                    <x-pv.button type="submit" variant="danger">Konfirmasi pembatalan</x-pv.button>
                </div>
            </x-pv.panel>
        </form>
    @endif
@endsection
