Paw Space

Website layanan perawatan hewan peliharaan untuk anjing dan kucing. 
Ada tiga layanan utama: grooming, hotel (penitipan), dan toko produk. 
Semuanya terhubung ke satu akun pelanggan, dan ada panel admin untuk melihat data pesanan.

Dibuat dengan PHP native dan MySQL, dikerjakan menggunakan Laragon dan Visual Studio Code.

Fitur

Akun dan login

- Sign up dengan validasi: username 3 sampai 30 karakter (huruf, angka, titik, garis bawah, strip), email valid dan belum terpakai, alamat rumah wajib diisi, password minimal 8 karakter dan harus dikonfirmasi.
- Login memakai username, email, dan password. Ada opsi "Remember me" yang menjaga sesi selama 30 hari.
- Password disimpan dalam bentuk hash. Semua form dan permintaan AJAX dilindungi token CSRF.
- Ada dua role, `client` dan `admin`. Pelanggan masuk ke beranda, admin masuk ke panel admin. Halaman admin menolak akun biasa.
- Beranda, checkout, dan halaman akun hanya bisa dibuka setelah login.

Beranda

- Hero dan ringkasan dua layanan, Paw Grooms dan Paw Hotel.
- Daftar produk unggulan lengkap dengan harga, rating, dan tombol Add to Cart.
- Banner slider yang berganti otomatis (4 slide).
- Bagian About Us dan ulasan pelanggan.

Paw Grooms

- Carousel stylist berisi foto, spesialisasi, dan rating.
- Paket grooming untuk anjing dan kucing, bisa difilter lewat tab All, Dog, dan Cat. Tiap paket menampilkan durasi, deskripsi, isi layanan, dan harga.
- Galeri hasil grooming.
- Booking appointment dilakukan bertahap: pilih paket, pilih stylist, pilih tanggal di kalender dan jam (08.00 sampai 17.00), lalu checkout.
- Di checkout bisa menambah add-on spa. Total harga ikut berubah saat add-on dicentang.
- Tanggal sebelum hari ini ditolak.

Paw Hotel

- Form pencarian reservasi: tipe tamu (anjing atau kucing), jenis kamar, tanggal check-in dan check-out, jumlah hewan, dan ukuran hewan.
- Tiga tipe kamar: Deluxe, Executive, dan Suite, masing-masing dengan foto dan harga per malam.
- Kalau ada malam yang sudah penuh dalam rentang yang dipilih, pengguna dikembalikan ke halaman hotel dengan popup pemberitahuan.
- Kalender hotel dengan navigasi antarbulan, dan bagian live webcam.
- Checkout menghitung biaya menginap (harga kamar dikali jumlah malam), biaya layanan, dan pajak, ditambah add-on yang dipilih.

Produk dan keranjang

- Keranjang berupa panel yang muncul dari sisi kanan. Isinya bisa difilter per jenis hewan, jumlahnya bisa diubah, dan item bisa dihapus.
- Isi keranjang disimpan di database per akun, jadi tidak hilang saat logout.
- Checkout produk memakai alamat dari profil dan menampilkan ringkasan pesanan.
- Stok berkurang otomatis setelah pembelian. Setiap pesanan mendapat kode unik, misalnya `#198-APC`.

Pembayaran

Checkout grooming, hotel, dan produk memakai pilihan metode bayar yang sama: Qris, Bank Transfer, E-Wallet, Credit/Debit Card, dan Cash. Data pesanan disimpan dalam satu transaksi database, jadi kalau ada yang gagal semuanya dibatalkan.

Account Center

- Profile Settings: ubah email, password, nomor telepon, dan alamat. Ada juga data hewan peliharaan (nama, tanggal lahir, jenis, ukuran, dan daftar alergi).
- Calendar: kalender bulanan, jumlah appointment dan booking di bulan itu, serta pengingat otomatis satu hari sebelum jadwal. Pengingat bisa dimatikan satu per satu atau sekaligus. Ada juga pratinjau jadwal yang bisa difilter.
- Purchase History: riwayat pembelian dengan filter status Pending, Shipped, dan Completed.

Panel admin

Hanya untuk akun dengan role admin. Ada tiga tabel:

- Hotel booking: klien, kontak, alamat, hewan, kamar, add-on, check-in, check-out, lama menginap, total, dan metode bayar.
- Grooming: klien, kontak, alamat, hewan, paket, add-on, total, dan metode bayar.
- Products: klien, kontak, alamat, produk, jumlah, total, metode bayar, dan status pengiriman.
