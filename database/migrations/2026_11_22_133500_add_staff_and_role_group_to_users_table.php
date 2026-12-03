<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('erp_person_id')->nullable()->after('role');
            $table->unsignedBigInteger('member_group_id')->nullable()->after('erp_person_id');
            $table->string('role_group')->nullable()->after('member_group_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['erp_person_id', 'member_group_id', 'role_group']);
        });
    }
};
