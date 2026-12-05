{{-- HW-45 · Audit log hanya baca (FR-55, BR-58, NFR-31). Figma 1562:7143. Data: SuperAdmin\AuditLogController.
     Tanpa tombol ubah/hapus. Ekspor CSV/JSON Figma tidak dibuat (tidak ada di FR, T-38). Nilai sensitif sudah tersamar saat dicatat. --}}
@extends('layouts.portal')
@section('judul', 'Audit Log')
@section('konten')
    <x-pv.page-header breadcrumb="Portal Super Admin / Audit Log" judul="Audit Log"
        deskripsi="Jejak aktivitas dan peristiwa keamanan sistem. Append-only dengan hash chain; tidak dapat diubah atau dihapus." />

    <x-pv.panel class="mb-5">
        <form method="GET" action="{{ route('admin.audit-log.index') }}" class="flex flex-col gap-4">
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <x-pv.field label="Pelaku" name="pelaku" type="search" :value="$filter['pelaku']" placeholder="Nama atau email" />
                @foreach ([['aksi', 'Aktivitas', 'Semua aktivitas'], ['entitas', 'Entitas', 'Semua entitas'], ['kanal', 'Kanal', 'Semua kanal'], ['hasil', 'Hasil', 'Semua hasil']] as [$nama, $label, $semua])
                    <x-pv.field :label="$label" :name="$nama" type="select">
                        <option value="">{{ $semua }}</option>
                        @foreach ($pilihan[$nama] as $p)
                            <option value="{{ $p }}" @selected($filter[$nama] === $p)>{{ $p }}</option>
                        @endforeach
                    </x-pv.field>
                @endforeach
                <x-pv.field label="Dari tanggal" name="dari" type="date" :value="$filter['dari']" />
                <x-pv.field label="Sampai tanggal" name="sampai" type="date" :value="$filter['sampai']" />
            </div>
            <div class="flex justify-end gap-3">
                <x-pv.button variant="secondary" :href="route('admin.audit-log.index')">Reset</x-pv.button>
                <x-pv.button type="submit">Terapkan filter</x-pv.button>
            </div>
        </form>
    </x-pv.panel>

    <x-pv.tabel :kolom="['Waktu', 'Pelaku', 'Aktivitas', 'Hasil', 'Kanal', 'Entitas', 'Detail']">
        @forelse ($baris as $b)
            <tr x-data="{ buka: false }" class="align-top">
                <td class="px-6 py-4 text-body-sm whitespace-nowrap text-ink">{{ $b['waktu'] }}</td>
                <td class="px-6 py-4 text-body-sm text-ink">{{ $b['pelaku'] }}<span class="block text-caption text-muted">{{ $b['role'] ?? '—' }}</span></td>
                <td class="px-6 py-4"><code class="rounded bg-interactive px-1.5 py-0.5 text-caption text-ink">{{ $b['aksi'] }}</code></td>
                <td class="px-6 py-4"><x-pv.badge :nada="['berhasil' => 'success', 'gagal' => 'error', 'ditolak' => 'warning'][$b['hasil']] ?? 'neutral'">{{ ucfirst($b['hasil']) }}</x-pv.badge></td>
                <td class="px-6 py-4 text-body-sm text-ink">{{ $b['kanal'] }}</td>
                <td class="px-6 py-4 text-body-sm text-ink">{{ $b['entitas'] }}</td>
                <td class="px-6 py-4">
                    <details>
                        <summary class="cursor-pointer text-body-sm font-bold text-link">Lihat</summary>
                        <div class="mt-2 flex w-[28rem] max-w-[70vw] flex-col gap-2 text-caption text-ink">
                            <p>ID #{{ $b['id'] }} · IP {{ $b['ip'] ?? '—' }} · hash {{ $b['hash'] }}…</p>
                            @if ($b['alasan'])<p>Alasan: {{ $b['alasan'] }}</p>@endif
                            @if ($b['sebelum'])<pre class="overflow-auto rounded-control border border-error-line bg-error-surface p-2">{{ $b['sebelum'] }}</pre>@endif
                            @if ($b['sesudah'])<pre class="overflow-auto rounded-control border border-line bg-success-surface p-2">{{ $b['sesudah'] }}</pre>@endif
                        </div>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-6 py-10"><x-pv.empty-state judul="Tidak ada entri audit" deskripsi="Ubah filter untuk melihat entri lain." /></td></tr>
        @endforelse
        <x-slot:kaki>
            <x-pv.paginasi :rentang="$paginasi->total() ? $paginasi->firstItem().'–'.$paginasi->lastItem() : '0'" :total="$paginasi->total()" satuan="log audit"
                :tautan="$paginasi->linkCollection()->all()" :sebelumnya="$paginasi->previousPageUrl()" :berikutnya="$paginasi->nextPageUrl()" />
        </x-slot:kaki>
    </x-pv.tabel>
    <x-pv.alert class="mt-5">Integritas rantai hash diperiksa otomatis setiap hari pukul 02.00 WIB (`audit:verifikasi-hash`).</x-pv.alert>
@endsection
