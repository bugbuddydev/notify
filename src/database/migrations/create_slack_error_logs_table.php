<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSlackErrorLogsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('slack_error_logs', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->text('message');
            $table->integer('code')->nullable();
            $table->string('file');
            $table->integer('line');
            $table->longText('trace');
            $table->string('request_uri')->nullable();
            $table->string('request_method')->nullable();
            $table->longText('request_data')->nullable();
            $table->longText('headers')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_agent')->nullable();
            $table->string('ip_address')->nullable();
            $table->longText('context')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamp('created_at');

            $table->index('occurred_at');
            $table->index('message');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('slack_error_logs');
    }
}
