<?php

namespace App\Database\Seeds;

use App\Libraries\PosterArt;
use App\Models\EventModel;
use App\Models\PaymentModel;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\SeatMapService;
use CodeIgniter\Database\Seeder;
use Throwable;

/**
 * Katalog contoh: kota, venue, hall + denah kursi, event + jadwal, tiket per jadwal,
 * promo, poster SVG, dan beberapa transaksi lunas agar denah kursi & laporan terisi.
 * Dipanggil dari TiketinSeeder (butuh user & kategori yang sudah ada).
 */
class CatalogSeeder extends Seeder
{
    private string $now;

    public function run()
    {
        helper(['url', 'tiketin']);
        $this->now = date('Y-m-d H:i:s');

        $users = array_column($this->db->table('users')->get()->getResultArray(), 'id', 'email');
        $cats  = array_column($this->db->table('event_categories')->get()->getResultArray(), 'id', 'slug');

        // ---------------------------------------------------------------- kota
        $cities = [
            ['Jakarta', 'JABODETABEK'], ['Bogor', 'JABODETABEK'], ['Depok', 'JABODETABEK'], ['Tangerang', 'JABODETABEK'],
            ['Bekasi', 'JABODETABEK'], ['Bandung', 'JAWA BARAT'], ['Semarang', 'JAWA TENGAH'], ['Yogyakarta', 'DI YOGYAKARTA'],
            ['Surabaya', 'JAWA TIMUR'], ['Sidoarjo', 'JAWA TIMUR'], ['Malang', 'JAWA TIMUR'], ['Denpasar', 'BALI'],
        ];
        $cityId = [];
        foreach ($cities as $i => [$name, $region]) {
            $this->db->table('cities')->insert([
                'name' => $name, 'slug' => url_title($name, '-', true), 'region' => $region, 'sort_order' => $i,
                'status' => 'active', 'created_at' => $this->now, 'updated_at' => $this->now,
            ]);
            $cityId[$name] = (int) $this->db->insertID();
        }

        // ---------------------------------------------------------------- venue + hall
        // [kota, nama, brand, alamat, fasilitas, [ [hall, tipe, spec] ... ] ]
        $venues = [
            ['Jakarta', 'Teater Jakarta – Taman Ismail Marzuki', 'TIM', 'Jl. Cikini Raya No. 73, Cikini, Menteng, Jakarta Pusat 10330', 'Parkir basement, Musala, Lift, Akses kursi roda, Kantin', [
                ['Teater Besar', 'PREMIERE', "A-C | VIP | 20 | 5,15\nD-K | REG | 24 | 6,18\nL-N | BALKON | 24 | 6,18"],
                ['Teater Kecil', 'REGULER', "A-B | VIP | 14 | 7\nC-J | REG | 16 | 4,12"],
            ]],
            ['Jakarta', 'Gedung Kesenian Jakarta', 'GKJ', 'Jl. Gedung Kesenian No. 1, Pasar Baru, Sawah Besar, Jakarta Pusat 10710', 'Parkir terbatas, Toilet, Kafe', [
                ['Auditorium', 'REGULER', "A-C | VIP | 16 | 8\nD-K | REG | 18 | 5,13\nL-M | BALKON | 18 | 5,13"],
            ]],
            ['Jakarta', 'Ciputra Artpreneur Theater', 'TEATER', 'Ciputra World 1, Jl. Prof. DR. Satrio Kav. 3-5, Karet Kuningan, Setiabudi, Jakarta Selatan 12940', 'Parkir mal, Lift, Akses kursi roda, Restoran', [
                ['Main Theater', 'PREMIERE', "A-D | VIP | 22 | 6,16\nE-L | REG | 26 | 7,19"],
            ]],
            ['Jakarta', 'Istora Senayan', 'GBK', 'Jl. Pintu Satu Senayan, Gelora, Tanah Abang, Jakarta Pusat 10270', 'Parkir kawasan GBK, Food court, Toilet, Musala', []],
            ['Jakarta', 'JIExpo Kemayoran', 'JIEXPO', 'Jl. H. Benyamin Suaeb, Pademangan Timur, Pademangan, Jakarta Utara 14410', 'Parkir luas, Food court, Musala, Klinik', []],
            ['Jakarta', 'Galeri Nasional Indonesia', 'GALERI', 'Jl. Medan Merdeka Timur No. 14, Gambir, Jakarta Pusat 10110', 'Ruang pamer, Toko suvenir, Toilet', []],
            ['Tangerang', 'ICE BSD City', 'ICE', 'Jl. BSD Grand Boulevard No. 1, Pagedangan, Kab. Tangerang, Banten 15339', 'Parkir luas, Food court, Musala, ATM', [
                ['Hall 5', 'REGULER', "A-D | VIP | 24 | 6,18\nE-N | REG | 28 | 7,21"],
            ]],
            ['Bandung', 'Sabuga ITB', 'SABUGA', 'Jl. Tamansari No. 73, Lebak Siliwangi, Coblong, Bandung 40132', 'Parkir, Musala, Kantin, Toilet', [
                ['Auditorium Sabuga', 'REGULER', "A-C | VIP | 20 | 10\nD-L | REG | 24 | 6,18"],
            ]],
            ['Semarang', 'Taman Budaya Raden Saleh', 'TBRS', 'Jl. Sriwijaya No. 29, Tegalsari, Candisari, Semarang 50614', 'Parkir, Kantin, Toilet', [
                ['Gedung Pertunjukan', 'REGULER', "A-B | VIP | 16 | 8\nC-J | REG | 18 | 5,13"],
            ]],
            ['Yogyakarta', 'Taman Budaya Yogyakarta', 'TBY', 'Jl. Sriwedani No. 1, Ngupasan, Gondomanan, Yogyakarta 55122', 'Parkir, Kantin, Toilet, Musala', [
                ['Concert Hall', 'REGULER', "A-C | VIP | 18 | 9\nD-K | REG | 20 | 5,15"],
            ]],
            ['Yogyakarta', 'Jogja National Museum', 'JNM', 'Jl. Prof. Ki Amri Yahya No. 1, Pakuncen, Wirobrajan, Yogyakarta 55253', 'Parkir, Kafe, Wi-Fi, Ruang pamer', [
                ['Ruang Pemutaran', 'REGULER', "A-H | REG | 14 | 7"],
            ]],
            ['Surabaya', 'Gedung Cak Durasim', 'TAMAN BUDAYA', 'Taman Budaya Jawa Timur, Jl. Genteng Kali No. 85, Genteng, Surabaya 60275', 'Parkir, Kantin, Toilet', [
                ['Gedung Utama', 'REGULER', "A-C | VIP | 16 | 8\nD-J | REG | 18 | 5,13"],
            ]],
            ['Surabaya', 'Grand City Convention & Exhibition', 'CONVENTION', 'Jl. Walikota Mustajab No. 1, Ketabang, Genteng, Surabaya 60272', 'Parkir mal, Food court, Musala, Lift', [
                ['Ballroom', 'BALLROOM', "A-C | VIP | 20 | 10\nD-L | REG | 24 | 6,18"],
            ]],
            ['Surabaya', 'Dyandra Convention Center', 'CONVENTION', 'Jl. Basuki Rahmat No. 93-105, Embong Kaliasin, Genteng, Surabaya 60271', 'Parkir, Food court, Musala', []],
            ['Sidoarjo', 'Stadion Gelora Delta', 'STADION', 'Jl. Pahlawan, Celep, Sidoarjo, Jawa Timur 61215', 'Parkir luas, Tribun tertutup, Toilet', []],
            ['Malang', 'Malang Creative Center', 'MCC', 'Jl. Ahmad Yani Utara No. 53, Purwodadi, Blimbing, Malang 65126', 'Parkir, Kafe, Wi-Fi, Lift', [
                ['Auditorium MCC', 'REGULER', "A-B | VIP | 14 | 7\nC-H | REG | 16 | 4,12"],
            ]],
            ['Malang', 'Gedung Samantha Krida Universitas Brawijaya', 'AULA', 'Jl. Veteran, Ketawanggede, Lowokwaru, Malang 65145', 'Parkir kampus, Musala, Toilet', []],
            ['Malang', 'Lapangan Rampal', 'OUTDOOR', 'Jl. Panglima Sudirman, Kesatrian, Blimbing, Malang 65121', 'Area terbuka, Toilet portabel', []],
            ['Denpasar', 'Garuda Wisnu Kencana Cultural Park', 'GWK', 'Jl. Raya Uluwatu, Ungasan, Kuta Selatan, Badung, Bali 80364', 'Parkir, Shuttle, Restoran, Toilet', []],

            // Bioskop XXI (film dari m.tix)
            ['Jakarta', 'Plaza Senayan XXI', 'XXI', 'Plaza Senayan, Jl. Asia Afrika No. 8, Gelora, Tanah Abang, Jakarta Pusat 10270', 'Parkir mal, Lift, Kafe, Akses kursi roda', self::studios(5)],
            ['Bandung', 'Ciwalk XXI', 'XXI', 'Cihampelas Walk, Jl. Cihampelas No. 160, Cipaganti, Coblong, Bandung 40131', 'Parkir mal, Lift, Kafe', self::studios(5)],
            ['Surabaya', 'Tunjungan 5 XXI', 'XXI', 'Tunjungan Plaza 5, Jl. Embong Malang No. 7-21, Kedungdoro, Tegalsari, Surabaya 60261', 'Parkir mal, Lift, Kafe, Akses kursi roda', self::studios(5)],
            ['Yogyakarta', 'Empire XXI', 'XXI', 'Jl. Urip Sumoharjo No. 104, Klitren, Gondokusuman, Yogyakarta 55222', 'Parkir, Kafe, Toilet', self::studios(5)],
            ['Malang', 'Matos XXI', 'XXI', 'Malang Town Square, Jl. Veteran No. 2, Penanggungan, Klojen, Malang 65113', 'Parkir mal, Lift, Kafe', self::studios(5)],

            // Lokasi acara asli dari Loket
            ['Jakarta', 'Ancol Rallycross Circuit', 'OUTDOOR', 'Kawasan Taman Impian Jaya Ancol, Pademangan, Jakarta Utara', 'Area terbuka, Food court, Toilet, Parkir', []],
            ['Jakarta', 'Peers', 'VENUE', 'Jakarta Selatan', 'Kafe, Toilet', []],
            ['Jakarta', 'Usmar Ismail Hall', 'HALL', 'Pusat Perfilman H. Usmar Ismail, Jl. H.R. Rasuna Said Kav. C-22, Kuningan, Setiabudi, Jakarta Selatan 12940', 'Parkir, Lift, Toilet, Akses kursi roda', [
                ['Main Hall', 'REGULER', "A-C | VIP | 20 | 5,15\nD-L | REG | 22 | 5,17"],
            ]],
            ['Semarang', 'Radjawali Semarang Cultural Center', 'SCC', 'Semarang Tengah, Semarang', 'Parkir, Kafe, Toilet', []],
            ['Bandung', 'Saung Angklung Udjo', 'SAUNG', 'Jl. Padasuka No. 118, Pasirlayung, Cibeunying Kidul, Bandung 40192', 'Parkir, Toko suvenir, Kafe, Musala', []],
            ['Bandung', 'Picnics Bandung', 'VENUE', 'Bandung', 'Wi-Fi, Kafe, Proyektor', []],
            ['Bandung', 'Dirgantara Space', 'OUTDOOR', 'PT Dirgantara Indonesia, Jl. Pajajaran No. 154, Husen Sastranegara, Cicendo, Bandung 40174', 'Area terbuka, Parkir luas, Food court', []],
            ['Jakarta', 'Baywalk Mall Pluit', 'MAL', 'Waterfront Baywalk Mall, Jl. Pluit Karang Ayu, Penjaringan, Jakarta Utara 14450', 'Parkir mal, Food court, Toilet', []],
            ['Jakarta', 'Teater Salihara', 'SALIHARA', 'Komunitas Salihara, Jl. Salihara No. 16, Pasar Minggu, Jakarta Selatan 12520', 'Parkir terbatas, Kafe, Toilet', [
                ['Teater Salihara', 'REGULER', "A-C | VIP | 16 | 8\nD-K | REG | 18 | 9"],
            ]],
        ];
        // Foto asli venue (Wikimedia Commons, lisensi bebas – lihat uploads/photos/credits.json)
        $venuePhotos = [
            'Teater Jakarta – Taman Ismail Marzuki' => 'venue-teater-jakarta', 'Gedung Kesenian Jakarta' => 'venue-gkj',
            'Istora Senayan' => 'venue-istora', 'Galeri Nasional Indonesia' => 'venue-galnas', 'ICE BSD City' => 'venue-ice-bsd',
            'Sabuga ITB' => 'venue-sabuga', 'Jogja National Museum' => 'venue-jnm', 'Garuda Wisnu Kencana Cultural Park' => 'venue-gwk',
            'Ciputra Artpreneur Theater' => 'venue-ciputra', 'JIExpo Kemayoran' => 'venue-jiexpo',
        ];
        @mkdir(FCPATH . 'uploads/venues', 0775, true);
        $venueId = [];
        $hallId  = [];
        foreach ($venues as [$city, $name, $brand, $addr, $fac, $halls]) {
            $photo = null;
            $src   = FCPATH . 'uploads/photos/' . ($venuePhotos[$name] ?? '-') . '.jpg';
            if (is_file($src) && PosterArt::canCompose()) {
                $photo = url_title($name, '-', true) . '.jpg';
                PosterArt::photoCrop($src, FCPATH . 'uploads/venues/' . $photo, 960, 540);
            }
            $this->db->table('venues')->insert([
                'city_id' => $cityId[$city], 'name' => $name, 'slug' => url_title($name, '-', true), 'brand' => $brand,
                'address' => $addr, 'phone' => null, 'facilities' => $fac,
                'map_url' => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($name . ' ' . $city),
                'description' => "Pintu masuk dibuka 60 menit sebelum acara. Siapkan e-ticket QR (layar HP atau cetak) dan kartu identitas untuk acara dengan batas usia. Dilarang membawa makanan/minuman dari luar, senjata tajam, dan kamera profesional tanpa izin penyelenggara.",
                'photo' => $photo, 'status' => 'active', 'created_at' => $this->now, 'updated_at' => $this->now,
            ]);
            $vid             = (int) $this->db->insertID();
            $venueId[$name]  = $vid;
            $cityOf[$name]   = $city;
            foreach ($halls as [$hName, $type, $spec]) {
                $map = SeatMapService::fromSpec($spec);
                $this->db->table('venue_halls')->insert([
                    'venue_id' => $vid, 'name' => $hName, 'hall_type' => $type, 'seat_map' => json_encode($map),
                    'capacity' => SeatMapService::capacity($map), 'status' => 'active',
                    'created_at' => $this->now, 'updated_at' => $this->now,
                ]);
                $hallId[$name . '|' . $hName] = (int) $this->db->insertID();
            }
        }

        // ---------------------------------------------------------------- event
        $org  = $users['organizer@tiketin.test'];
        $org2 = $users['organizer2@tiketin.test'];

        // Setiap event: meta + daftar jadwal.
        // jadwal: [venue, hall|null, hari ke-, jam mulai, jam selesai, tiket]
        // tiket free  : [[nama, harga, kuota, maks], ...]
        // tiket kursi : ['VIP' => [nama, harga], 'REG' => [nama, harga]]
        // ------------------------------------------------------------------
        // Data acara ASLI (khusus demo lokal): film dari m.tix (21cineplex.com)
        // dan acara dari Loket.com, lengkap dengan poster resminya di uploads/real/.
        // Poster berhak cipta milik pemiliknya: ganti sebelum dipublikasikan.
        // ------------------------------------------------------------------
        $films = [
            // id m.tix, judul, genre, durasi, usia, sutradara, pemain, featured, sinopsis
            ['16LBEA', 'Laut Bercerita', 'Drama', 135, '17+', 'Yosep Anggi Noen', 'Reza Rahadian, Christine Hakim, Kevin Julio, Yunita Siregar', 1,
                "Yogyakarta, akhir 1990-an. Suasana kampus di Yogyakarta agak tegang setelah penangkapan tiga mahasiswa yang menyebarkan buku terlarang. Biru Laut (Reza Rahadian), mahasiswa yang gemar membaca dan menulis, memutuskan bergabung dengan kelompok studi Winatra. Bersama Daniel, Alex, Sunu, dan sahabat-sahabatnya, Laut menyadari bahwa memperjuangkan kebebasan berekspresi bukanlah perkara mudah.\n\nNamun mereka terus bergerak, hingga suatu malam Laut dan sejumlah kawannya menghilang tanpa kabar. Bapak, Ibu (Christine Hakim), adiknya Asmara Jati (Yunita Siregar), serta sahabat-sahabat Laut kemudian menjalani pencarian panjang untuk menemukan jawaban tentang mereka yang hilang."],
            ['163MDL', '3726 MDPL', 'Romance · Drama', 94, '13+', 'Fajar Bustomi', 'Abun Sungkar, Callistas Arum', 1,
                "Empat tahun memendam cinta, Rangga (Abun Sungkar) akhirnya memberanikan diri untuk mengutarakan perasaannya kepada Andini (Callistas Arum). Namun, jawaban itu tak diberikan di bawah atap kampus, melainkan di Puncak Rinjani. Di saat langkah hampir sampai ke puncak, sosok dari masa lalu Andini kembali hadir dan menagih kesempatan kedua."],
            ['16PKAG', 'Pulang Kampung', 'Drama · Musikal', 114, 'SU', 'Bene Dion Rajagukguk', 'Axelo Nababan, Vanessa Simorangkir', 1,
                "Dalam rangka menjadi Caleg sesuai perintah ayahnya, Daniel (Axelo Nababan), pemuda Batak kelahiran Jakarta, terpaksa pulang kampung untuk belajar budaya Batak ditemani Uli (Vanessa Simorangkir), sepupunya yang tinggal di Danau Toba. Masalah muncul ketika Daniel ternyata bukan cuma jatuh cinta pada budaya Batak, tapi juga pada Uli."],
            ['16HSEN', 'Hajatan Setan', 'Horor', 99, '17+', 'Eko Kristianto, Drias', 'Ari Irham, Alika Jantinia, Karina Suwandi, Indra Birowo', 0,
                "Setelah bertahun-tahun meninggalkan desa Arjosuro, Dara (Alika Jantinia) kembali bersama ibunya, Mbok Darmi (Karina Suwandi). Kepulangan mereka justru membawa Dara berhadapan dengan masa lalu yang penuh misteri, termasuk kebakaran pasar 25 tahun silam yang berkaitan dengan hilangnya sang ayah.\n\nDi desa itu, tradisi hajatan pasar setiap bulan Suro dipercaya membawa kemakmuran. Ketika Mbok Darmi tiba-tiba menghilang pada malam hajatan, Dara mulai menyelidiki rahasia di balik tradisi tersebut bersama Gaung (Ari Irham), sahabat masa kecilnya."],
            ['16YDDY', 'Yang Datang dan Yang Pergi', 'Drama', 112, '13+', 'Nurman Hakim, Nan Achnas', 'Dian Sastrowardoyo, Roy Sungkono', 0,
                "Dikisahkan dari sudut pandang Sinta (Dian Sastrowardoyo), film ini menengok masa lalu lewat orang-orang yang datang dan pergi dari sebuah wisma tua milik keluarganya yang penuh rahasia dan kenangan. Di tengahnya ada Banawa (Roy Sungkono), sahabat masa kecil Sinta yang kembali hadir di masa kini.\n\nCerita bergulir di tiga zaman (1960-an, 1999, dan 2026), menelusuri sejarah keluarga Sinta dan wisma tua mereka."],
            ['16HAM3', 'Hamka: Awal Mula (Vol 3)', 'Drama · Biografi', 116, 'SU', 'Fajar Bustomi', 'Vino G. Bastian', 0,
                "Di Maninjau, Sumatera Barat, Hamka kecil tumbuh penuh gairah pada tradisi dan sastra, hingga mengabaikan pesantren dan memicu konflik tajam dengan sang ayah, Haji Rasul. Keretakan kian meruncing saat ibunya memilih bercerai, mendorong Hamka bertekad merantau ke Mekkah atas usahanya sendiri.\n\nDi Tanah Suci ia belajar berorganisasi dan menemukan misi besarnya. Di tengah pencarian jati diri, hadir Siti Raham, sosok perempuan luar biasa yang menjadi sumber inspirasi romansa terindah dalam hidupnya."],
            ['16SMAS', 'Seporsi Mie Ayam Sebelum Mati', 'Drama', 121, '17+', 'Kuntz Agus', 'Benidictus Siregar', 0,
                "Berniat mengakhiri hidup di hari ulang tahunnya, Ale (Benidictus Siregar) hanya ingin menyantap seporsi mie ayam favorit untuk terakhir kali. Namun dari seporsi mie ayam itu, ia malah dipertemukan dengan orang-orang asing yang memiliki beragam latar hidup. Akankah kehadiran mereka yang tak terduga perlahan mengubah cara pandang Ale dan memberinya alasan untuk bertahan?"],
            ['16MUKH', 'Menang untuk Kalah', 'Drama · Keluarga', 116, '17+', 'Hasto Broto', 'Surya Saputra, Lulu Tobing, Putri Ziani, Ajil Ditto', 0,
                "Demi menyediakan tempat tinggal yang lebih layak bagi keluarganya, Bima (Surya Saputra) membeli rumah di klaster mewah dengan cara kredit, lalu mengganti barang-barang lama dengan yang baru, lagi-lagi dengan mencicil. Pemenuhan hasrat itu perlahan menguras tabungannya.\n\nKetika musibah datang, Bima memilih jalan pintas yang justru membuat situasi semakin runyam. Kegembiraan keluarga mereka seketika berubah menjadi kekecewaan."],
            ['16OSEH', 'Orang Sebelah', 'Drama · Horor', 86, '17+', 'Chiska Doppert', 'Cassandra Sheryl Lee, Lunafathia, Savira Aulia', 0,
                "Sejak kematian ibunya, Evelyn (Cassandra Sheryl Lee) dihantui mimpi tentang sebuah bangunan tua. Bersama Riana dan tim pemburu konten horor, Evelyn nekat menyelidiki legenda Hantu Orang Sebelah yang menghantui sebuah asrama putri di dalam kampus.\n\nTeror berubah menjadi pembantaian, dan penyelidikan membawa Evelyn pada jejak masa lalu ayahnya serta rahasia kelam yang selama ini disembunyikan keluarganya."],
            ['16PPSP', 'People Pleaser: Si Paling Gak Enakan', 'Drama · Komedi', 107, '13+', 'Bobby Prasetyo', 'Mawar de Jongh', 0,
                "Karina (Mawar de Jongh) adalah perempuan muda yang selalu mendahulukan orang lain, bahkan jika harus mengorbankan impiannya sendiri. Ketika kesempatan untuk mengejar impian akhirnya datang, tuntutan orang-orang di sekitarnya kembali menghalanginya. Karina pun harus memilih: terus berusaha membuat semua orang bahagia, atau berani berkata \"tidak\" dan memilih dirinya sendiri."],
        ];
        // bioskop => [studio => id film]
        $playing = [
            'Plaza Senayan XXI' => ['Studio 1' => '16LBEA', 'Studio 2' => '163MDL', 'Studio 3' => '16HSEN', 'Studio 4' => '16PPSP'],
            'Ciwalk XXI'        => ['Studio 1' => '16PKAG', 'Studio 2' => '16SMAS', 'Studio 3' => '163MDL', 'Studio 4' => '16HAM3'],
            'Tunjungan 5 XXI'   => ['Studio 1' => '16LBEA', 'Studio 2' => '16YDDY', 'Studio 3' => '16MUKH', 'Studio 4' => '16HSEN'],
            'Empire XXI'        => ['Studio 1' => '16LBEA', 'Studio 2' => '16OSEH', 'Studio 3' => '16SMAS', 'Studio 4' => '16PKAG'],
            'Matos XXI'         => ['Studio 1' => '16HAM3', 'Studio 2' => '16PPSP', 'Studio 3' => '16MUKH', 'Studio 4' => '16YDDY'],
        ];
        $cinemaPrice = ['Plaza Senayan XXI' => 60000, 'Ciwalk XXI' => 45000, 'Tunjungan 5 XXI' => 50000, 'Empire XXI' => 40000, 'Matos XXI' => 40000];

        $events = [];
        foreach ($films as [$id, $title, $genre, $dur, $age, $dir, $cast, $feat, $syn]) {
            $sch = [];
            foreach ($playing as $cinema => $studios) {
                foreach (array_keys($studios, $id, true) as $studio) {
                    $sch = array_merge($sch, self::daily($cinema, $studio, [0, 1, 2, 3], ['12:30', '15:30', '18:30', '21:15'], $dur, ['REG' => ['Reguler 2D', $cinemaPrice[$cinema]]]));
                }
            }
            $events[] = [
                'name' => $title, 'cat' => 'film-pemutaran', 'org' => $org2, 'featured' => $feat, 'img' => 'film-' . $id, 'kind' => 'film',
                'duration' => $dur, 'age' => $age, 'genre' => 'Film · ' . $genre, 'performers' => 'Sutradara: ' . $dir . ' · Pemain: ' . $cast,
                'trailer' => null, 'desc' => $syn . "\n\nSumber info & poster: m.tix (Cinema XXI).", 'schedules' => $sch,
            ];
        }

        // Film "Akan tayang" di m.tix: penjualan tiket belum dibuka (bagian "Segera Hadir")
        $upcoming = [
            ['16DJAI', 'Desember Jani', 'Drama · Keluarga', 105, '13+', 'Ariani Darmawan', 'Chempa Puteri, Sigi Wimala, Tutie Kirana', 4, [['Plaza Senayan XXI', 'Studio 5', [15, 16, 17]], ['Ciwalk XXI', 'Studio 5', [15, 16]]],
                "Sejak Julia (Hyori Mika) pergi dari rumah tanpa pamit sepuluh hari yang lalu, Jani (Chempa Puteri) hanya ingin satu hal: kakaknya pulang. Kepergian Julia membuat hubungan Jani dan ibunya, Winnie (Sigi Wimala), semakin renggang. Oma (Tutie Kirana), yang sehari-hari berjualan lumpia, menjadi satu-satunya tempat Jani merasa nyaman di rumah.\n\nDalam empat hari di bulan Desember, satu rahasia membawa keluarga ini pada percakapan yang selama ini mereka hindari."],
            ['16SPUB', 'Sara: Pulang untuk Berdamai', 'Drama', 105, '17+', 'Ismail Basbeth', 'Asha Smara Darra, Christine Hakim, Mian Tiara', 4, [['Empire XXI', 'Studio 5', [7, 8]], ['Tunjungan 5 XXI', 'Studio 5', [7, 8]]],
                "Sara (Asha Smara Darra) harus kembali ke desanya untuk menghadiri pemakaman ayahnya. Setibanya di sana, ia mendapati ibunya tidak lagi mengingat dirinya dan memperlakukannya seperti orang asing karena trauma kehilangan suaminya. Sara pun memutuskan membuat kenangan baru bersama sang ibu, dengan cara yang tak pernah ia bayangkan."],
            ['165CRH', '5cm Revolusi Hati', 'Drama · Petualangan', 105, 'SU', 'Emil Heradi', 'Roman King, Rachel Aseelah, Wironggo Vercaemer', 8, [['Matos XXI', 'Studio 5', [16, 17]], ['Plaza Senayan XXI', 'Studio 5', [16, 17]]],
                "Zafran, Riko, Asep, dan Ariwibowo adalah empat sahabat SMP yang berjanji akan masuk SMA yang sama dan tak akan pernah berpisah. Namun ketika cinta pertama datang dan sebuah perjalanan membawa mereka jauh dari Jakarta, mereka mulai menemukan bahwa tumbuh dewasa bisa mengubah segalanya."],
            ['16FTES', 'Filosofi Teras', 'Drama', 105, '13+', 'Affandi Abdul Rachman', 'Sherina Munaf, Zee Asadel, Lydia Kandou', 10, [['Ciwalk XXI', 'Studio 5', [21, 22]], ['Tunjungan 5 XXI', 'Studio 5', [21, 22]]],
                "Hidup Nea (Sherina Munaf) sebagai tulang punggung keluarga makin berat saat mengetahui almarhum bapak berutang ratusan juta yang harus dilunasi dalam dua bulan. Seperti biasa, Nea ingin segalanya di bawah kendalinya, tapi hasilnya tidak sesuai harapan. Mampukah Nea menerima hal-hal di luar kendalinya?"],
        ];
        foreach ($upcoming as [$id, $title, $genre, $dur, $age, $dir, $cast, $saleIn, $where, $syn]) {
            $sch = [];
            foreach ($where as [$cinema, $studio, $days]) {
                $sch = array_merge($sch, self::daily($cinema, $studio, $days, ['13:00', '16:00', '19:00'], $dur, ['REG' => ['Reguler 2D', $cinemaPrice[$cinema]]]));
            }
            $events[] = [
                'name' => $title, 'cat' => 'film-pemutaran', 'org' => $org2, 'featured' => 0, 'img' => 'film-' . $id, 'kind' => 'film',
                'duration' => $dur, 'age' => $age, 'genre' => 'Film · ' . $genre, 'performers' => 'Sutradara: ' . $dir . ' · Pemain: ' . $cast,
                'trailer' => null, 'sale_in' => $saleIn, 'desc' => $syn . "\n\nSegera tayang. Sumber info & poster: m.tix (Cinema XXI).", 'schedules' => $sch,
            ];
        }

        // Konser, pertunjukan, pameran, olahraga, workshop: dari Loket.com
        $loket = "\n\nSumber info & poster: Loket.com.";
        $events = array_merge($events, [
            [
                'name' => 'Boyz II Men + Dewa19 feat. Ari Lasso & Virzha – Live in Jakarta', 'cat' => 'musik-konser', 'org' => $org, 'featured' => 1,
                'img' => 'ev-boyz2men', 'kind' => 'banner', 'duration' => 240, 'age' => 'SU', 'genre' => 'Musik · Konser · Pop',
                'performers' => 'Boyz II Men, Dewa19 feat. Ari Lasso & Virzha', 'trailer' => null,
                'desc' => "Satu malam, dua nama besar: grup R&B legendaris Boyz II Men sepanggung dengan Dewa19 bersama Ari Lasso dan Virzha di Istora Senayan.\n\nOpen gate 2 jam sebelum acara. E-ticket QR ditukar dengan gelang di loket penukaran dengan menunjukkan KTP sesuai nama pemesan." . $loket,
                'schedules' => [['Istora Senayan', null, 6, '18:00', '22:00', [['Tribun Atas', 300000, 2000, 4], ['Tribun Bawah', 750000, 1500, 4], ['Festival', 1250000, 1200, 4]]]],
            ],
            [
                'name' => 'FIA Rallycross World Cup Indonesia 2026', 'cat' => 'olahraga', 'org' => $org2, 'featured' => 1,
                'img' => 'ev-rallycross', 'kind' => 'banner', 'duration' => 720, 'age' => 'SU', 'genre' => 'Olahraga · Otomotif',
                'performers' => 'Pembalap rallycross dunia', 'trailer' => null,
                'desc' => "Seri Piala Dunia Rallycross FIA hadir di sirkuit Ancol, Jakarta Utara: balapan jarak pendek campuran aspal dan tanah dengan mobil berperforma tinggi.\n\nTiket berlaku untuk satu hari sesuai tanggal terpilih. Gunakan pelindung telinga, dilarang memasuki area lintasan." . $loket,
                'schedules' => [
                    ['Ancol Rallycross Circuit', null, 2, '10:00', '22:00', [['Daily Pass', 150000, 5000, 6], ['Grandstand', 350000, 1500, 4]]],
                    ['Ancol Rallycross Circuit', null, 3, '10:00', '22:00', [['Daily Pass', 150000, 5000, 6], ['Grandstand', 350000, 1500, 4]]],
                ],
            ],
            [
                'name' => 'Ify Alyssa: Menata Extended Showcase', 'cat' => 'musik-konser', 'org' => $org, 'featured' => 1,
                'img' => 'ev-ifyalyssa', 'kind' => 'banner', 'duration' => 90, 'age' => 'SU', 'genre' => 'Musik · Showcase',
                'performers' => 'Ify Alyssa', 'trailer' => null,
                'desc' => "Ify Alyssa tampil dalam showcase \"Menata\" versi diperluas di Teater Salihara, Jakarta Selatan.\n\nKursi bernomor: pilih kursimu di denah. Pintu teater ditutup saat pertunjukan dimulai." . $loket,
                'schedules' => [['Teater Salihara', 'Teater Salihara', 3, '19:30', '21:00', ['VIP' => ['Front Row', 225000], 'REG' => ['Reguler', 155000]]]],
            ],
            [
                'name' => 'Kabinet Bayangin 2', 'cat' => 'teater-komedi', 'org' => $org, 'featured' => 1,
                'img' => 'ev-kabinet', 'kind' => 'banner', 'duration' => 150, 'age' => '17+', 'genre' => 'Komedi · Pertunjukan',
                'performers' => 'Hiburin Live', 'trailer' => null,
                'desc' => "Pertunjukan komedi \"Kabinet Bayangin\" dari Hiburin Live kembali untuk edisi kedua di Usmar Ismail Hall, Jakarta.\n\nUntuk usia 17 tahun ke atas. Kursi bernomor, dilarang merekam pertunjukan." . $loket,
                'schedules' => [['Usmar Ismail Hall', 'Main Hall', 8, '19:30', '22:00', ['VIP' => ['VIP', 450000], 'REG' => ['Reguler', 300000]]]],
            ],
            [
                'name' => 'Nongkrong di Warung Kopi', 'cat' => 'festival-pameran', 'org' => $org, 'featured' => 0,
                'img' => 'ev-warkop', 'kind' => 'banner', 'duration' => 480, 'age' => 'SU', 'genre' => 'Pameran · Nostalgia',
                'performers' => 'Lembaga Warkop DKI', 'trailer' => null,
                'desc' => "Pengalaman nongkrong ala Warkop DKI: arsip, memorabilia, dan suasana warung kopi yang menghidupkan kembali humor Dono, Kasino, dan Indro.\n\nTiket berlaku satu kali masuk pada tanggal terpilih." . $loket,
                'schedules' => array_map(static fn ($d) => ['Peers', null, $d, '15:00', '23:00', [['Tiket Masuk', 200000, 300, 4]]], [0, 1, 2, 3]),
            ],
            [
                'name' => 'Special Show "Senandung Tiga Arah"', 'cat' => 'teater-komedi', 'org' => $org, 'featured' => 0,
                'img' => 'ev-senandung', 'kind' => 'banner', 'duration' => 60, 'age' => 'SU', 'genre' => 'Teater · Drama Musikal',
                'performers' => 'Among Roso Production', 'trailer' => null,
                'desc' => "Pertunjukan spesial drama musikal karya Among Roso Production di Radjawali Semarang Cultural Center.\n\nDatang 30 menit lebih awal untuk penukaran tiket." . $loket,
                'schedules' => [['Radjawali Semarang Cultural Center', null, 9, '16:00', '17:00', [['Reguler', 150000, 250, 4]]]],
            ],
            [
                'name' => 'Workshop on Angklung', 'cat' => 'pendidikan', 'org' => $org2, 'featured' => 0,
                'img' => 'ev-angklung', 'kind' => 'banner', 'duration' => 180, 'age' => 'SU', 'genre' => 'Budaya · Workshop',
                'performers' => 'Pelatih Saung Angklung Udjo', 'trailer' => null,
                'desc' => "Belajar memainkan angklung langsung di Saung Angklung Udjo, Bandung: mengenal sejarah, teknik dasar, hingga memainkan lagu bersama.\n\nGratis, kuota terbatas. Angklung disediakan panitia." . $loket,
                'schedules' => [['Saung Angklung Udjo', null, 4, '09:00', '12:00', [['Peserta', 0, 60, 2]]]],
            ],
            [
                'name' => 'Agentic AI Public Training – Bandung', 'cat' => 'seminar-workshop', 'org' => $org2, 'featured' => 0,
                'img' => 'ev-agentic', 'kind' => 'banner', 'duration' => 510, 'age' => 'SU', 'genre' => 'Teknologi · AI · Pelatihan',
                'performers' => 'Labtek Indie', 'trailer' => null,
                'desc' => "Pelatihan publik satu hari tentang Agentic AI oleh Labtek Indie: konsep agen AI, perancangan alur kerja, dan praktik langsung.\n\nWajib membawa laptop. Termasuk makan siang dan sertifikat." . $loket,
                'schedules' => [['Picnics Bandung', null, 1, '08:30', '17:00', [['Peserta', 649000, 40, 2]]]],
            ],
            [
                'name' => "KEUKEN People's Market", 'cat' => 'komunitas', 'org' => $org, 'featured' => 0,
                'img' => 'ev-keuken', 'kind' => 'banner', 'duration' => 780, 'age' => 'SU', 'genre' => 'Kuliner · Pasar Kreatif',
                'performers' => 'Tenant kuliner & kreatif Bandung', 'trailer' => null,
                'desc' => "KEUKEN kembali sebagai pasar rakyat: kuliner, produk kreatif lokal, dan musik di area Dirgantara Space, Bandung.\n\nTiket masuk belum termasuk makanan. Anak di bawah 5 tahun gratis." . $loket,
                'schedules' => [
                    ['Dirgantara Space', null, 2, '08:00', '21:00', [['Tiket Masuk', 13120, 4000, 6]]],
                    ['Dirgantara Space', null, 3, '08:00', '21:00', [['Tiket Masuk', 13120, 4000, 6]]],
                ],
            ],
            [
                'name' => 'Baywalk Comedy Cup 2 – Grand Final', 'cat' => 'teater-komedi', 'org' => $org2, 'featured' => 0,
                'img' => 'ev-baywalk', 'kind' => 'banner', 'duration' => 300, 'age' => 'SU', 'genre' => 'Komedi · Kompetisi',
                'performers' => 'Finalis Baywalk Comedy Cup 2', 'trailer' => null,
                'desc' => "Malam final kompetisi stand up comedy Baywalk Comedy Cup 2 di area Waterfront Baywalk Mall Pluit.\n\nGratis, wajib registrasi tiket. Tempat duduk tidak bernomor." . $loket,
                'schedules' => [['Baywalk Mall Pluit', null, 2, '15:00', '20:00', [['Penonton', 0, 400, 2]]]],
            ],
        ]);

        $officer = $users['officer@tiketin.test'];
        @mkdir(FCPATH . 'uploads/posters', 0775, true);
        @mkdir(FCPATH . 'uploads/promos', 0775, true);
        $eventIds = [];

        $accents = ['#FFB020', '#F43F5E', '#22D3EE', '#A3E635', '#F97316', '#C084FC'];

        foreach ($events as $n => $e) {
            $slug    = url_title($e['name'], '-', true);
            $venueNm = array_values(array_unique(array_column($e['schedules'], 0)));
            $cityNm  = array_values(array_unique(array_map(fn ($v) => $cityOf[$v] ?? '', $venueNm)));
            $tag     = explode(' · ', $e['genre'])[0];
            $real    = FCPATH . 'uploads/real/' . ($e['img'] ?? '-') . '.jpg';
            if (is_file($real) && function_exists('imagecreatefromjpeg')) {
                // poster resmi (m.tix / Loket)
                $poster = $slug . '.jpg';
                $info   = (count($cityNm) > 2 ? count($cityNm) . ' kota' : implode(' · ', $cityNm)) . ' · ' . tgl_indo($this->day(min(array_column($e['schedules'], 2))));
                if (($e['kind'] ?? '') === 'film') {
                    PosterArt::photoCrop($real, FCPATH . 'uploads/posters/' . $poster, 720, 1080);
                } else {
                    PosterArt::fitBlur($real, FCPATH . 'uploads/posters/' . $poster, 720, 1080, [$tag, $e['name'], $info]);
                }
                PosterArt::fitBlur($real, FCPATH . 'uploads/posters/' . $slug . '-wide.jpg', 1600, 900);
            } else {
                $poster = $slug . '.svg';
                $sub    = count($venueNm) > 1 ? 'Multi kota' : $venueNm[0];
                file_put_contents(FCPATH . 'uploads/posters/' . $poster, PosterArt::poster($e['name'], strtoupper($tag), $sub, $n));
            }
            $first = $e['schedules'][0];
            $this->db->table('events')->insert([
                'organizer_id' => $e['org'], 'category_id' => $cats[$e['cat']], 'event_name' => $e['name'], 'slug' => $slug,
                'description' => $e['desc'], 'poster' => $poster, 'event_date' => $this->day($first[2]), 'start_time' => $first[3],
                'end_time' => $first[4], 'venue' => $first[0], 'city' => null, 'address' => null, 'status' => 'published',
                'is_featured' => $e['featured'], 'duration_minutes' => $e['duration'], 'age_rating' => $e['age'],
                'genre' => $e['genre'], 'trailer_url' => $e['trailer'], 'performers' => $e['performers'],
                'created_at' => $this->now, 'updated_at' => $this->now,
            ]);
            $eventId    = (int) $this->db->insertID();
            $eventIds[] = $eventId;
            $saleStart  = isset($e['sale_in']) ? date('Y-m-d 10:00:00', strtotime("+{$e['sale_in']} days")) : date('Y-m-d 00:00:00', strtotime('-3 days'));

            foreach ($e['schedules'] as [$venue, $hall, $day, $start, $end, $tickets]) {
                $hid = $hall ? $hallId[$venue . '|' . $hall] : null;
                $this->db->table('event_schedules')->insert([
                    'event_id' => $eventId, 'venue_id' => $venueId[$venue], 'hall_id' => $hid, 'show_date' => $this->day($day),
                    'start_time' => $start . ':00', 'end_time' => $end . ':00', 'seating' => $hid ? 'reserved' : 'free',
                    'status' => 'active', 'created_at' => $this->now, 'updated_at' => $this->now,
                ]);
                $sid     = (int) $this->db->insertID();
                $saleEnd = $this->day($day) . ' ' . $start . ':00';

                if ($hid) {
                    $map    = json_decode($this->db->table('venue_halls')->where('id', $hid)->get()->getRow()->seat_map, true);
                    $counts = SeatMapService::zoneCounts($map);
                    foreach ($tickets as $zone => [$tName, $price]) {
                        if (! isset($counts[$zone])) {
                            continue;
                        }
                        $this->ticket($eventId, $sid, $tName, $price, $counts[$zone], 10, $saleStart, $saleEnd, $zone);
                    }
                } else {
                    foreach ($tickets as [$tName, $price, $quota, $max]) {
                        $this->ticket($eventId, $sid, $tName, $price, $quota, $max, $saleStart, $saleEnd, null);
                    }
                }
            }
            (new EventModel())->syncFromSchedules($eventId);
            $this->db->table('event_officers')->insert(['event_id' => $eventId, 'officer_id' => $officer, 'assigned_at' => $this->now]);
        }

        // ------------------------------------------------- foto kategori
        $catPhotos = [
            'musik-konser' => 'ev-boyz2men', 'seminar-workshop' => 'ev-agentic', 'pendidikan' => 'ev-angklung',
            'festival-pameran' => 'ev-warkop', 'komunitas' => 'ev-keuken', 'olahraga' => 'ev-rallycross',
            'teater-komedi' => 'ev-kabinet', 'film-pemutaran' => 'film-16LBEA',
        ];
        @mkdir(FCPATH . 'uploads/categories', 0775, true);
        foreach ($catPhotos as $catSlug => $key) {
            $src = FCPATH . 'uploads/real/' . $key . '.jpg';
            if (is_file($src) && function_exists('imagecreatefromjpeg')) {
                PosterArt::fitBlur($src, FCPATH . 'uploads/categories/' . $catSlug . '.jpg', 640, 640);
            }
        }

        // ---------------------------------------------------------------- promo
        $laut    = $eventIds[0]; // Laut Bercerita
        $promos  = [
            ['Diskon 20% Pengguna Baru', 'Potongan 20% hingga Rp50.000 untuk transaksi pertamamu', 'TIKETBARU', 'percent', 20, 50000, 50000, null, 1, null],
            ['Cashback Rp25.000 Akhir Pekan', 'Minimal transaksi Rp150.000, khusus Jumat–Minggu', 'WEEKEND25', 'fixed', 25000, null, 150000, 500, 3, null],
            ['Nonton Laut Bercerita Hemat 15%', 'Khusus film Laut Bercerita di semua bioskop, maks. Rp25.000', 'LAUT15', 'percent', 15, 25000, 0, 300, 2, $laut],
            ['Hemat Rp10.000 Pakai QRIS', 'Potongan langsung untuk semua event', 'QRIS10', 'fixed', 10000, null, 40000, 1000, 5, null],
        ];
        $promoPhotos = ['promo-pengguna-baru', 'promo-akhir-pekan', 'promo-jonggrang', 'promo-qris'];
        foreach ($promos as $i => [$title, $subtitle, $code, $type, $value, $max, $min, $quota, $perUser, $evt]) {
            $slug = url_title($title, '-', true);
            $src  = FCPATH . 'uploads/photos/' . $promoPhotos[$i] . '.jpg';
            if (is_file($src) && PosterArt::canCompose()) {
                $image = $slug . '.jpg';
                PosterArt::photoBanner($src, FCPATH . 'uploads/promos/' . $image, $title, $subtitle, $code);
            } else {
                $image = $slug . '.svg';
                file_put_contents(FCPATH . 'uploads/promos/' . $image, PosterArt::banner($title, $subtitle, $code, $i + 2));
            }
            $this->db->table('promotions')->insert([
                'title' => $title, 'slug' => $slug, 'subtitle' => $subtitle, 'image' => $image,
                'description' => "{$subtitle}. Masukkan kode {$code} di halaman ringkasan pesanan sebelum memilih metode pembayaran.",
                'terms' => "Periode promo terbatas.\nBerlaku untuk akun terdaftar TIKETIN.\nMaksimal {$perUser}x pemakaian per akun.\n"
                    . ($min ? 'Minimal transaksi ' . rupiah($min) . ".\n" : '') . ($max ? 'Maksimal potongan ' . rupiah($max) . ".\n" : '')
                    . 'Tidak dapat digabung dengan promo lain.',
                'promo_code' => $code, 'discount_type' => $type, 'discount_value' => $value, 'max_discount' => $max,
                'min_purchase' => $min, 'quota' => $quota, 'used_count' => 0, 'per_user_limit' => $perUser, 'event_id' => $evt,
                'start_at' => date('Y-m-d 00:00:00', strtotime('-2 days')), 'end_at' => date('Y-m-d 23:59:59', strtotime('+45 days')),
                'status' => 'active', 'created_at' => $this->now, 'updated_at' => $this->now,
            ]);
        }

        $this->sampleBookings($users);
    }

    /** Transaksi lunas contoh supaya denah kursi menampilkan kursi terisi & laporan berisi data. */
    private function sampleBookings(array $users): void
    {
        $bookingService = new BookingService();
        $paymentService = new PaymentService();
        $schedules      = $this->db->table('event_schedules')->where('seating', 'reserved')->where('show_date >', date('Y-m-d'))->orderBy('show_date')->orderBy('start_time')
            ->get()->getResultArray();
        $buyers = [
            [$users['sari@tiketin.test'], 'Sari Wulandari', 'sari@tiketin.test'],
            [$users['andi@tiketin.test'], 'Andi Pratama', 'andi@tiketin.test'],
            [$users['rina@tiketin.test'], 'Rina Kusuma', 'rina@tiketin.test'],
        ];
        $methods = ['va_bca', 'qris', 'gopay', 'va_mandiri'];
        mt_srand(42);
        foreach (array_slice($schedules, 0, 14) as $k => $sch) {
            $map   = json_decode($this->db->table('venue_halls')->where('id', $sch['hall_id'])->get()->getRow()->seat_map, true);
            $seats = array_keys(SeatMapService::seats($map));
            shuffle($seats);
            foreach ($buyers as $j => [$uid, $name, $email]) {
                if (mt_rand(0, 2) === 0) {
                    continue;
                }
                $pick = array_splice($seats, 0, mt_rand(1, 4));
                try {
                    $booking = $bookingService->createForSchedule($uid, (int) $sch['id'], $pick, [], ['name' => $name, 'email' => $email, 'phone' => '0812000000' . $j]);
                    $payment = $paymentService->create($booking, $methods[($k + $j) % count($methods)]);
                    $paymentService->simulate($payment, 'paid');
                } catch (Throwable $e) {
                    log_message('error', 'Seed booking: ' . $e->getMessage());
                }
            }
        }
        mt_srand();

        // Satu pesanan lunas untuk akun demo customer (agar menu Tiket Saya berisi).
        $first = $schedules[1] ?? $schedules[0];
        $map   = json_decode($this->db->table('venue_halls')->where('id', $first['hall_id'])->get()->getRow()->seat_map, true);
        $taken = array_column($this->db->table('booking_seats')->where('schedule_id', $first['id'])->get()->getResultArray(), 'seat_label');
        $free  = array_values(array_diff(array_keys(SeatMapService::seats($map)), $taken));
        $pick  = array_slice(array_values(array_filter($free, static fn ($s) => $s[0] === 'D')), 0, 2) ?: array_slice($free, 0, 2);

        try {
            $booking = $bookingService->createForSchedule($users['customer@tiketin.test'], (int) $first['id'], $pick, [], [
                'name' => 'Budi Santoso', 'email' => 'customer@tiketin.test', 'phone' => '081200000004',
            ]);
            $payment = $paymentService->create($booking, 'qris');
            $paymentService->simulate($payment, 'paid');
        } catch (Throwable $e) {
            log_message('error', 'Seed booking customer: ' . $e->getMessage());
        }
    }

    private function ticket(int $eventId, int $sid, string $name, float $price, int $quota, int $max, string $saleStart, string $saleEnd, ?string $zone): void
    {
        $this->db->table('ticket_categories')->insert([
            'event_id' => $eventId, 'schedule_id' => $sid, 'zone' => $zone, 'ticket_name' => $name,
            'description' => $zone ? "Kursi zona {$zone} (pilih kursi)" : null, 'price' => $price, 'quota' => $quota,
            'reserved_qty' => 0, 'sold_qty' => 0, 'max_per_order' => $max, 'sale_start' => $saleStart, 'sale_end' => $saleEnd,
            'status' => 'active', 'created_at' => $this->now, 'updated_at' => $this->now,
        ]);
    }

    /** Hasilkan jadwal harian: venue+hall pada hari-hari tertentu dan jam-jam tertentu. */
    private static function daily(string $venue, string $hall, array $days, array $times, int $duration, array $tickets): array
    {
        $out = [];
        foreach ($days as $d) {
            foreach ($times as $t) {
                $end   = date('H:i', strtotime("2000-01-01 {$t}") + $duration * 60);
                $out[] = [$venue, $hall, $d, $t, $end, $tickets];
            }
        }

        return $out;
    }

    /** Studio bioskop: "Studio 1..n", denah A-J, lorong di tengah. */
    private static function studios(int $n): array
    {
        $out = [];
        for ($i = 1; $i <= $n; $i++) {
            $out[] = ["Studio {$i}", 'REGULER', "A-J | REG | 18 | 4,14"];
        }

        return $out;
    }

    private function day(int $days): string
    {
        return date('Y-m-d', strtotime("+{$days} days"));
    }
}
