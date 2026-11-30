<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * customer_travelers
 * المسافرون المرتبطون بحساب العميل (أفراد العائلة / مرافقون)
 * يستخدمهم العميل عند الحجز بدل إعادة إدخال البيانات كل مرة.
 *
 * العلاقة: customer_id 1 ↔ n customer_travelers
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_travelers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')
                ->constrained('customers')
                ->cascadeOnDelete();

            $table->string('full_name', 150);
            $table->string('name_ar', 150)->nullable();            // الاسم بالعربية (للمستندات)
            $table->string('name_en', 150)->nullable();            // الاسم بالإنجليزية (للمستندات)
            $table->string('id_type', 20)->default('national_id'); // national_id | passport
            $table->string('id_number', 50);
            $table->string('nationality', 80)->nullable();
            $table->string('gender', 20)->nullable();              // male | female | other
            $table->date('birth_date')->nullable();
            $table->string('relationship', 30)->nullable();        // self | spouse | child | parent | sibling | other
            $table->string('passport_number', 50)->nullable()->index();
            $table->string('passport_issuer', 80)->nullable();
            $table->date('passport_issue_date')->nullable();
            $table->date('passport_expiry_date')->nullable()->index();
            $table->string('phone', 30)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('photo_path', 255)->nullable();         // صورة شخصية
            $table->string('notes', 500)->nullable();

            $table->boolean('is_primary')->default(false);         // العميل نفسه كمسافر رئيسي
            $table->timestamps();
            $table->softDeletes();

            // فهرس مركّب لمنع تكرار نفس المسافر لنفس العميل بنفس رقم الهوية
            $table->index(['customer_id', 'id_type', 'id_number'], 'cust_traveler_uniq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_travelers');
    }
};
