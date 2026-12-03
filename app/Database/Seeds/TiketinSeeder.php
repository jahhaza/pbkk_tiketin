<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Data awal TIKETIN: role, akun demo per role, kategori acara, contoh event & tiket.
 * Jalankan: php spark db:seed TiketinSeeder
 */
class TiketinSeeder extends Seeder
{
    public function run()
    {
        helper('url');
        $now = date('Y-m-d H:i:s');

        // Roles
        $roles = [
            ['role_name' => 'admin', 'description' => 'Super Admin - akses penuh'],
            ['role_name' => 'organizer', 'description' => 'Event Organizer - kelola acara miliknya'],
            ['role_name' => 'officer', 'description' => 'Ticket Officer - validasi QR / check-in'],
            ['role_name' => 'customer', 'description' => 'Customer - pemesan tiket'],
        ];
        foreach ($roles as &$r) {
            $r['created_at'] = $now;
        }
        $this->db->table('roles')->insertBatch($roles);
        $roleId = [];
        foreach ($this->db->table('roles')->get()->getResultArray() as $row) {
            $roleId[$row['role_name']] = (int) $row['id'];
        }

        // Users (password semua akun demo: password123)
        $pass  = password_hash('password123', PASSWORD_DEFAULT);
        $users = [
            ['role_id' => $roleId['admin'], 'name' => 'Super Admin', 'email' => 'admin@tiketin.test', 'phone' => '081200000001'],
            ['role_id' => $roleId['organizer'], 'name' => 'Nusantara Event Organizer', 'email' => 'organizer@tiketin.test', 'phone' => '081200000002'],
            ['role_id' => $roleId['organizer'], 'name' => 'Edukasi Kreatif EO', 'email' => 'organizer2@tiketin.test', 'phone' => '081200000005'],
            ['role_id' => $roleId['officer'], 'name' => 'Petugas Gerbang', 'email' => 'officer@tiketin.test', 'phone' => '081200000003'],
            ['role_id' => $roleId['customer'], 'name' => 'Budi Santoso', 'email' => 'customer@tiketin.test', 'phone' => '081200000004'],
            ['role_id' => $roleId['customer'], 'name' => 'Sari Wulandari', 'email' => 'sari@tiketin.test', 'phone' => '081200000006'],
            ['role_id' => $roleId['customer'], 'name' => 'Andi Pratama', 'email' => 'andi@tiketin.test', 'phone' => '081200000007'],
            ['role_id' => $roleId['customer'], 'name' => 'Rina Kusuma', 'email' => 'rina@tiketin.test', 'phone' => '081200000008'],
        ];
        foreach ($users as &$u) {
            $u += ['password' => $pass, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now];
        }
        $this->db->table('users')->insertBatch($users);
        $userId = [];
        foreach ($this->db->table('users')->get()->getResultArray() as $row) {
            $userId[$row['email']] = (int) $row['id'];
        }

        // Event categories (PRD 1.3 jenis tiket + olahraga dari rancangan UI)
        $cats = [
            ['category_name' => 'Musik & Konser', 'slug' => 'musik-konser', 'icon' => 'music-note-beamed', 'description' => 'Konser dan pertunjukan'],
            ['category_name' => 'Seminar & Workshop', 'slug' => 'seminar-workshop', 'icon' => 'mic', 'description' => 'Seminar, workshop, dan pelatihan'],
            ['category_name' => 'Pendidikan', 'slug' => 'pendidikan', 'icon' => 'mortarboard', 'description' => 'Kegiatan pendidikan'],
            ['category_name' => 'Festival & Pameran', 'slug' => 'festival-pameran', 'icon' => 'stars', 'description' => 'Festival dan pameran'],
            ['category_name' => 'Komunitas', 'slug' => 'komunitas', 'icon' => 'people', 'description' => 'Kegiatan komunitas'],
            ['category_name' => 'Olahraga', 'slug' => 'olahraga', 'icon' => 'trophy', 'description' => 'Pertandingan dan kegiatan olahraga'],
            ['category_name' => 'Teater & Komedi', 'slug' => 'teater-komedi', 'icon' => 'mask', 'description' => 'Teater, musikal, dan stand up comedy'],
            ['category_name' => 'Film & Pemutaran', 'slug' => 'film-pemutaran', 'icon' => 'film', 'description' => 'Pemutaran film, festival film, nonton bareng'],
        ];
        foreach ($cats as &$c) {
            $c['created_at'] = $now;
        }
        $this->db->table('event_categories')->insertBatch($cats);
        $catId = [];
        foreach ($this->db->table('event_categories')->get()->getResultArray() as $row) {
            $catId[$row['slug']] = (int) $row['id'];
        }

        $this->call(CatalogSeeder::class);
    }
}
