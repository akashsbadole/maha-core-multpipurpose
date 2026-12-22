<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('catalog_theme', 30)->default('classic')->after('catalog_published');
            $table->string('catalog_hero_title', 160)->nullable()->after('catalog_theme');
            $table->string('catalog_tagline', 255)->nullable()->after('catalog_hero_title');
            $table->text('catalog_about')->nullable()->after('catalog_tagline');
            $table->string('catalog_contact_email', 190)->nullable()->after('catalog_about');
            $table->string('catalog_whatsapp', 30)->nullable()->after('catalog_contact_email');
            $table->string('catalog_address', 500)->nullable()->after('catalog_whatsapp');
            $table->text('catalog_map_embed_url')->nullable()->after('catalog_address');
            $table->string('catalog_cta_label', 60)->nullable()->after('catalog_map_embed_url');
            $table->boolean('catalog_show_prices')->default(true)->after('catalog_cta_label');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn([
                'catalog_theme', 'catalog_hero_title', 'catalog_tagline', 'catalog_about',
                'catalog_contact_email', 'catalog_whatsapp', 'catalog_address',
                'catalog_map_embed_url', 'catalog_cta_label', 'catalog_show_prices',
            ]);
        });
    }
};
