# Activity Diagram — Polibatam Verify

Activity diagram menggambarkan urutan kegiatan dalam sistem. Setiap kolom menunjukkan siapa yang melakukan kegiatan. Seluruh proses dirangkum dalam **satu alur**: peserta mendaftar, berkasnya diperiksa, lalu peserta membayar dan diperiksa pembayarannya. Langkah pembayaran yang sama diulang setiap semester.

```plantuml
@startuml
title Alur Utama Polibatam Verify
|Peserta|
start
:Mendaftar dan mengunggah berkas;
|Admin|
repeat :Memeriksa berkas;
  backward :Peserta memperbaiki berkas;
repeat while (Berkas lengkap?) is (tidak) not (ya)
repeat
  |Peserta|
  repeat :Membayar dan mengunggah bukti bayar;
  |Admin|
  :Memeriksa pembayaran;
  repeat while (Pembayaran sesuai?) is (tidak) not (ya)
  |Sistem|
  :Peserta aktif;
repeat while (Ada semester berikutnya?) is (ya) not (tidak)
stop
@enduml
```

| Kolom | Siapa |
|---|---|
| Peserta | Calon peserta, lalu peserta setelah lulus pembayaran pertama |
| Admin | Admin SILAU (berkas) dan Admin Keuangan (pembayaran) |
| Sistem | Proses otomatis aplikasi |
