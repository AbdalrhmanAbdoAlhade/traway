<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول المستندات المحفوظة للعميل:
 *  - صورة الجواز
 *  - الصورة الشخصية
 *  - أي مستندات تانية (محددة بالنوع)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')
                ->constrained('customers')
                ->cascadeOnDelete();

            $table->string('type', 30)->index();              // passport_photo | personal_photo | national_id | other
            $table->string('title', 100)->nullable();
            $table->string('file_path', 255);
            $table->string('mime', 50)->nullable();
            $table->unsignedInteger('size_bytes')->nullable();
            $table->string('notes', 500)->nullable();

            $table->timestamp('expires_at')->nullable()->index();  // تاريخ انتهاء الصلاحية (للجواز مثلاً)
            $table->timestamps();
            $table->softDeletes();

            // نوع واحد فقط لكل عميل (passport_photo يُستبدل بدل ما يتعمل زي)
            $table->unique(['customer_id', 'type'], 'cust_doc_type_uniq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_documents');
    }
};
