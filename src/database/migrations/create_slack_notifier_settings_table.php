<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSlackNotifierSettingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('slack_notifier_settings', function (Blueprint $table) {
            $table->id();
            $table->string('group')->default('general'); // e.g., 'slack', 'mail', 'ui'
            $table->string('key')->unique(); // e.g., 'slack.webhook_url'
            $table->text('value')->nullable();
            $table->string('type')->default('string'); // string, boolean, integer, json
            $table->string('label')->nullable(); // User-friendly label
            $table->text('description')->nullable(); // Help text
            $table->boolean('is_public')->default(false); // If true, exposed to UI without auth (rare)
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('slack_notifier_settings');
    }
}
