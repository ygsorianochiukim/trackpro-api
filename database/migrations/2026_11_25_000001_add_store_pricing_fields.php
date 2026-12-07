<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedTinyInteger('promo_percent')->default(0);
            $table->boolean('use_default_hardware_options')->default(true);
        });
        Schema::table('subscription_plans', fn (Blueprint $table) => $table->unsignedTinyInteger('yearly_discount')->default(0));
        Schema::table('subscriptions', fn (Blueprint $table) => $table->boolean('annual_checkout')->default(false));
        Schema::table('add_ons', fn (Blueprint $table) => $table->unsignedInteger('monthly_subscription_price')->nullable());
    }

    public function down(): void
    {
        Schema::table('add_ons', fn (Blueprint $table) => $table->dropColumn('monthly_subscription_price'));
        Schema::table('subscriptions', fn (Blueprint $table) => $table->dropColumn('annual_checkout'));
        Schema::table('subscription_plans', fn (Blueprint $table) => $table->dropColumn('yearly_discount'));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['promo_percent', 'use_default_hardware_options']));
    }
};
