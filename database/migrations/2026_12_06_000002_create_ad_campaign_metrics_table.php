<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ad_campaign_metrics', function (Blueprint $table) {
            $table->id();
            $table->string('platform', 32); // meta_ads, google_ads
            $table->string('account_id', 64)->nullable();
            $table->string('campaign_id', 64);
            $table->string('campaign_name');
            $table->string('utm_campaign')->nullable()->index();
            $table->date('date')->index();
            $table->unsignedBigInteger('impressions')->default(0);
            $table->unsignedBigInteger('clicks')->default(0);
            $table->decimal('spend', 14, 2)->default(0);
            $table->string('currency', 8)->default('IDR');
            $table->unsignedInteger('conversions')->default(0);
            $table->json('raw_metrics')->nullable();
            $table->timestamps();

            $table->unique(['platform', 'campaign_id', 'date'], 'ad_metrics_platform_campaign_date_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_campaign_metrics');
    }
};
