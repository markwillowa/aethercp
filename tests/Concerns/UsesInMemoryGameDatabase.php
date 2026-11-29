<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Points the `ragnarok` connection at an in-memory SQLite database with the rAthena
 * tables the panel touches, so game-side behaviour can be tested without MySQL.
 */
trait UsesInMemoryGameDatabase
{
    protected function setUpGameDatabase(): void
    {
        Config::set('database.connections.ragnarok', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => false,
        ]);
        // The connection may already have been resolved against MySQL; drop it so the new config is used
        DB::purge('ragnarok');

        $ro = Schema::connection('ragnarok');

        $ro->create('login', function ($t) {
            $t->increments('account_id');
            $t->string('userid', 23);
            $t->string('user_pass', 64)->default('');
            $t->string('sex', 1)->default('M');
            $t->string('email', 100)->default('');
            $t->integer('group_id')->default(0);
            $t->integer('state')->default(0);
            $t->integer('unban_time')->default(0);
            $t->integer('logincount')->default(0);
            $t->dateTime('lastlogin')->nullable();
            $t->string('last_ip', 45)->nullable();
            $t->date('birthdate')->nullable();
            $t->integer('character_slots')->default(9);
            $t->string('pincode', 10)->default('');
        });

        $ro->create('char', function ($t) {
            $t->increments('char_id');
            $t->integer('account_id');
            $t->integer('char_num')->default(0);
            $t->string('name', 30);
            $t->integer('class')->default(0);
            $t->integer('base_level')->default(1);
            $t->integer('job_level')->default(1);
            $t->bigInteger('zeny')->default(0);
            $t->tinyInteger('online')->default(0);
        });

        foreach (['storage', 'inventory'] as $table) {
            $ro->create($table, function ($t) use ($table) {
                $t->increments('id');
                $table === 'storage' ? $t->integer('account_id') : $t->integer('char_id');
                $t->integer('nameid');
                $t->integer('amount');
                $t->integer('equip')->default(0);
                $t->tinyInteger('identify')->default(1);
                $t->tinyInteger('refine')->default(0);
                $t->tinyInteger('attribute')->default(0);
                $t->integer('card0')->default(0);
                $t->integer('card1')->default(0);
                $t->integer('card2')->default(0);
                $t->integer('card3')->default(0);
                $t->integer('expire_time')->default(0);
                $t->tinyInteger('bound')->default(0);
                $t->bigInteger('unique_id')->default(0);
                $t->tinyInteger('favorite')->default(0);
            });
        }

        $ro->create('acc_reg_num', function ($t) {
            $t->integer('account_id');
            $t->string('key', 32);
            $t->integer('index')->default(0);
            $t->bigInteger('value')->default(0);
        });

        $ro->create('item_db', function ($t) {
            $t->integer('id')->primary();
            $t->string('name_aegis', 50)->default('');
            $t->string('name_english', 100)->default('');
            $t->string('type', 30)->nullable();
            $t->integer('slots')->default(0);
        });
    }
}
