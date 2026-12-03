<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Foto venue (nama file di public/uploads/venues). */
class AddVenuePhoto extends Migration
{
    public function up()
    {
        $this->forge->addColumn('venues', [
            'photo' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'after' => 'description'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('venues', 'photo');
    }
}
