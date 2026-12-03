<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * TIKETIN v1.1 – pengalaman pemesanan ala aplikasi bioskop:
 * kota, venue, hall + denah kursi, jadwal (sesi) per event, kursi terpesan,
 * dan promo / kode voucher.
 *
 * Relasi baru:
 *   cities 1-n venues 1-n venue_halls
 *   events 1-n event_schedules (venue + hall + tanggal + jam)
 *   event_schedules 1-n ticket_categories (zone = zona kursi di hall)
 *   bookings n-1 event_schedules, bookings 1-n booking_seats
 *   promotions 1-n bookings
 */
class AddVenuesSchedulesSeats extends Migration
{
    private function opts(): array
    {
        return $this->db->DBDriver === 'MySQLi' ? ['ENGINE' => 'InnoDB'] : [];
    }

    public function up()
    {
        $ts = static fn () => [
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ];

        // cities
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 80],
            'slug'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'region'     => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'sort_order' => ['type' => 'INT', 'default' => 0],
            'status'     => ['type' => 'ENUM', 'constraint' => ['active', 'inactive'], 'default' => 'active'],
        ] + $ts());
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->createTable('cities', true, $this->opts());

        // venues
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'city_id'     => ['type' => 'INT', 'unsigned' => true],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 150],
            'slug'        => ['type' => 'VARCHAR', 'constraint' => 180],
            'brand'       => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'address'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'phone'       => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'map_url'     => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'facilities'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'description' => ['type' => 'TEXT', 'null' => true],
            'status'      => ['type' => 'ENUM', 'constraint' => ['active', 'inactive'], 'default' => 'active'],
        ] + $ts() + ['deleted_at' => ['type' => 'DATETIME', 'null' => true]]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->addKey('city_id');
        $this->forge->addForeignKey('city_id', 'cities', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('venues', true, $this->opts());

        // venue_halls (studio / hall / tribun) + denah kursi JSON
        $this->forge->addField([
            'id'        => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'venue_id'  => ['type' => 'INT', 'unsigned' => true],
            'name'      => ['type' => 'VARCHAR', 'constraint' => 80],
            'hall_type' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'seat_map'  => ['type' => 'TEXT', 'null' => true, 'comment' => 'JSON denah kursi'],
            'capacity'  => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'status'    => ['type' => 'ENUM', 'constraint' => ['active', 'inactive'], 'default' => 'active'],
        ] + $ts() + ['deleted_at' => ['type' => 'DATETIME', 'null' => true]]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('venue_id');
        $this->forge->addForeignKey('venue_id', 'venues', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('venue_halls', true, $this->opts());

        // event_schedules (sesi / jadwal tayang)
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'event_id'   => ['type' => 'INT', 'unsigned' => true],
            'venue_id'   => ['type' => 'INT', 'unsigned' => true],
            'hall_id'    => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'show_date'  => ['type' => 'DATE'],
            'start_time' => ['type' => 'TIME'],
            'end_time'   => ['type' => 'TIME', 'null' => true],
            'seating'    => ['type' => 'ENUM', 'constraint' => ['reserved', 'free'], 'default' => 'free'],
            'status'     => ['type' => 'ENUM', 'constraint' => ['active', 'cancelled'], 'default' => 'active'],
        ] + $ts() + ['deleted_at' => ['type' => 'DATETIME', 'null' => true]]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['event_id', 'show_date']);
        $this->forge->addKey(['venue_id', 'show_date']);
        $this->forge->addForeignKey('event_id', 'events', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('venue_id', 'venues', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('hall_id', 'venue_halls', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('event_schedules', true, $this->opts());

        // promotions
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'title'          => ['type' => 'VARCHAR', 'constraint' => 150],
            'slug'           => ['type' => 'VARCHAR', 'constraint' => 180],
            'subtitle'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'description'    => ['type' => 'TEXT', 'null' => true],
            'terms'          => ['type' => 'TEXT', 'null' => true],
            'image'          => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'promo_code'     => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'discount_type'  => ['type' => 'ENUM', 'constraint' => ['percent', 'fixed'], 'default' => 'fixed'],
            'discount_value' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'max_discount'   => ['type' => 'DECIMAL', 'constraint' => '12,2', 'null' => true],
            'min_purchase'   => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'quota'          => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'used_count'     => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'per_user_limit' => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
            'event_id'       => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'start_at'       => ['type' => 'DATETIME'],
            'end_at'         => ['type' => 'DATETIME'],
            'status'         => ['type' => 'ENUM', 'constraint' => ['active', 'inactive'], 'default' => 'active'],
        ] + $ts() + ['deleted_at' => ['type' => 'DATETIME', 'null' => true]]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->addKey('promo_code');
        $this->forge->addForeignKey('event_id', 'events', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('promotions', true, $this->opts());

        // booking_seats – UNIQUE(schedule_id, seat_label) mencegah double booking kursi.
        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'booking_id'         => ['type' => 'INT', 'unsigned' => true],
            'schedule_id'        => ['type' => 'INT', 'unsigned' => true],
            'ticket_category_id' => ['type' => 'INT', 'unsigned' => true],
            'seat_label'         => ['type' => 'VARCHAR', 'constraint' => 10],
            'status'             => ['type' => 'ENUM', 'constraint' => ['reserved', 'sold'], 'default' => 'reserved'],
        ] + $ts());
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['schedule_id', 'seat_label']);
        $this->forge->addKey('booking_id');
        $this->forge->addForeignKey('booking_id', 'bookings', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('schedule_id', 'event_schedules', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('ticket_category_id', 'ticket_categories', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('booking_seats', true, $this->opts());

        // Kolom tambahan pada tabel lama
        $this->forge->addColumn('events', [
            'duration_minutes' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'age_rating'       => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true],
            'genre'            => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'trailer_url'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'performers'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ]);
        $this->forge->addColumn('ticket_categories', [
            'schedule_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'zone'        => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
        ]);
        $this->forge->addColumn('bookings', [
            'schedule_id'  => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'promotion_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'promo_code'   => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
        ]);
        $this->forge->addColumn('e_tickets', [
            'seat_label' => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true],
        ]);

        $this->db->query('CREATE INDEX ticket_categories_schedule_id ON ticket_categories (schedule_id)');
        $this->db->query('CREATE INDEX bookings_schedule_id ON bookings (schedule_id)');
    }

    public function down()
    {
        $this->db->disableForeignKeyChecks();
        $this->forge->dropColumn('e_tickets', 'seat_label');
        $this->forge->dropColumn('bookings', ['schedule_id', 'promotion_id', 'promo_code']);
        $this->forge->dropColumn('ticket_categories', ['schedule_id', 'zone']);
        $this->forge->dropColumn('events', ['duration_minutes', 'age_rating', 'genre', 'trailer_url', 'performers']);
        foreach (['booking_seats', 'promotions', 'event_schedules', 'venue_halls', 'venues', 'cities'] as $t) {
            $this->forge->dropTable($t, true);
        }
        $this->db->enableForeignKeyChecks();
    }
}
