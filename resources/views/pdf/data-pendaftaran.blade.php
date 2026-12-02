{{-- FR-64 ekspor PDF data pendaftaran (landscape). $kolom: judul kolom; $baris: generator baris (NIK tersamar, BR-67). --}}
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Data pendaftaran</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1f2937; }
        h1 { font-size: 13px; margin: 0 0 2px; color: #1E376C; }
        p { margin: 0 0 8px; color: #6b7280; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #E8EEF9; text-align: left; padding: 4px; border: 1px solid #d1d5db; }
        td { padding: 3px 4px; border: 1px solid #e5e7eb; vertical-align: top; }
    </style>
</head>
<body>
    <h1>Data Pendaftaran — Polibatam Verify</h1>
    <p>Dicetak {{ $dicetak }} WIB · tanpa Draf · NIK tersamar</p>
    <table>
        <thead><tr>@foreach ($kolom as $k)<th>{{ $k }}</th>@endforeach</tr></thead>
        <tbody>
            @foreach ($baris as $b)
                <tr>@foreach ($b as $isi)<td>{{ $isi }}</td>@endforeach</tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
