<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // "Claim / add your business" requests from the public form. These are
        // a review queue only: nothing here changes a live listing until an
        // admin acts on it.
        Schema::create('business_claims', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10); // claim | new
            $table->foreignId('business_id')->nullable()->constrained()->nullOnDelete();

            // Who is asking
            $table->string('contact_name');
            $table->string('contact_role', 50)->nullable();
            $table->string('contact_email');
            $table->string('contact_phone', 30)->nullable();

            // Listing details as submitted
            $table->string('business_name');
            $table->json('categories')->nullable();
            $table->string('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state', 2)->nullable();
            $table->string('zip', 10)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->string('facebook_url')->nullable();
            $table->string('instagram_url')->nullable();
            $table->string('tiktok_url')->nullable();
            $table->string('x_url')->nullable();
            $table->text('description')->nullable();
            $table->text('hours')->nullable();
            $table->string('logo')->nullable();           // private disk
            $table->string('featured_image')->nullable(); // private disk
            $table->text('notes')->nullable();

            // Review
            $table->string('status', 20)->default('new')->index();
            $table->text('internal_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();

            // Spam
            $table->boolean('is_spam')->default(false)->index();
            $table->unsignedTinyInteger('spam_score')->default(0);
            $table->json('spam_reasons')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();

            $table->timestamps();
        });

        Schema::table('site_settings', function (Blueprint $table) {
            // Who gets an email for a new claim / add-your-business request.
            // Empty falls back to the contact form recipients.
            $table->json('business_claim_recipients')->nullable()->after('event_submission_recipients');
        });

        // Start with the same people who get contact form messages.
        DB::table('site_settings')
            ->whereNull('business_claim_recipients')
            ->update(['business_claim_recipients' => DB::raw('contact_form_recipients')]);
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn('business_claim_recipients');
        });

        Schema::dropIfExists('business_claims');
    }
};
