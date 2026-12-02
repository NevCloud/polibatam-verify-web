{{-- Tab HW-38 / HW-39 (Figma: "Periode pendaftaran" · "Periode akademik"). $aktif: pendaftaran|akademik --}}
<nav class="mb-5 flex flex-wrap gap-1 self-start rounded-card bg-interactive p-1.5" aria-label="Jenis periode">
    <x-pv.tab :aktif="$aktif === 'pendaftaran'" :href="route('admin.periode-pendaftaran.index')">Periode pendaftaran</x-pv.tab>
    <x-pv.tab :aktif="$aktif === 'akademik'" :href="route('admin.periode-akademik.index')">Periode akademik</x-pv.tab>
</nav>
