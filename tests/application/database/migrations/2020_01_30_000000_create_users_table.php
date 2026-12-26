<?php

declare(strict_types=1);

namespace Database\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateUsersTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', static function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('stringButInt');
            $table->float('floatButRoundedDecimalString');
            $table->float('mutated_only');
            $table->string('accessed_only');
            $table->json('allowed_ips');
            $table->json('meta');
            $table->json('options');
            $table->json('properties');
            $table->json('enum_collection');
            $table->json('enum_array_object');
            $table->json('enum_collection_without_argument');
            $table->json('nullable_enum_collection')->nullable();
            $table->json('favorites');
            $table->string('secret');
            $table->boolean('blocked');
            $table->unknownColumnType('unknown_column');
            $table->rememberToken();
            $table->enum('enum_status', ['active', 'inactive', 'don\'t know']);
            $table->set('set_flags', ['a', 'b']);
            $table->string('basic_enum');
            $table->string('backed_enum');
            $table->string('castable_with_argument');

            // Testing property casts
            $table->integer('int');
            $table->integer('integer');
            $table->float('real');
            $table->float('float');
            $table->double('double');
            $table->decimal('decimal');
            $table->decimal('nullable_decimal')->nullable();
            $table->string('string');
            $table->boolean('bool');
            $table->boolean('boolean');
            $table->json('object');
            $table->json('array');
            $table->json('json');
            $table->json('collection');
            $table->json('nullable_collection')->nullable();
            $table->date('date');
            $table->dateTime('datetime');
            $table->date('immutable_date');
            $table->dateTime('immutable_datetime');
            $table->timestamp('timestamp');

            $table->year('birth_year');
            $table->timestampTz('tz_stamp');
            $table->timeTz('tz_time');
            $table->year('nullable_year')->nullable();
            $table->string('spatially_indexed');
            $table->spatialIndex('spatially_indexed');
            $table->softDeletesDatetime('deleted_datetime_at');
            $table->softDeletesTz('deleted_tz_at');

            $table->timestamps();
            $table->softDeletes();
        });
    }
}
