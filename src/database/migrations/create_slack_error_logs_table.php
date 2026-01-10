<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSlackErrorLogsTable extends Migration
{
    /**
     * The database connection that should be used by the migration.
     *
     * @var string
     */
    protected $connection = 'ade_bugbell_sqlite';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::connection('ade_bugbell_sqlite')->create('slack_error_logs', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->text('message');
            $table->integer('code')->nullable();
            $table->string('file');
            $table->integer('line');
            $table->longText('trace');
            $table->string('request_uri')->nullable();
            $table->string('request_method')->nullable();
            $table->longText('request_data')->nullable(); // JSON
            $table->longText('headers')->nullable();      // JSON
            $table->string('user_id')->nullable();        // String to support UUIDs
            $table->string('user_agent')->nullable();
            $table->string('ip_address')->nullable();
            $table->longText('context')->nullable();      // JSON
            $table->dateTime('occurred_at');
            $table->boolean('notified')->default(false);  // Track if notification was sent
            $table->timestamps();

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
        Schema::connection('ade_bugbell_sqlite')->dropIfExists('slack_error_logs');
    }
}
