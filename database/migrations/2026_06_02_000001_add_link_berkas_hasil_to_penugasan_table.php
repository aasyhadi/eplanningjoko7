<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddLinkBerkasHasilToPenugasanTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('penugasan') && !Schema::hasColumn('penugasan', 'link_berkas_hasil')) {
            Schema::table('penugasan', function (Blueprint $table) {
                $table->string('link_berkas_hasil', 500)->nullable()->after('berkas_hasil');
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('penugasan') && Schema::hasColumn('penugasan', 'link_berkas_hasil')) {
            Schema::table('penugasan', function (Blueprint $table) {
                $table->dropColumn('link_berkas_hasil');
            });
        }
    }
}
