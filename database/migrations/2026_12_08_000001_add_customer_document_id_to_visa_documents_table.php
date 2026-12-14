<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * يضيف عمود customer_document_id إلى جدول visa_documents.
 *
 * السلوك الجديد: لما العميل يرفع مستند لطلب تأشيرة، يقدر يبعت إما:
 *  - file (مرفوع جديد)، أو
 *  - customer_document_id (ID لمستند محفوظ مسبقاً في جدول customer_documents)
 *
 * لو بعت customer_document_id:
 *  - السيرفر بينسخ الملف من disk `local` (private) لـ disk `public` تحت visa/{request_id}/
 *  - بيحفظ المسار الجديد في file_path وبيربط المستند بـ customer_document_id.
 *
 * nullOnDelete: لو المستند الأصلي للعميل اتمسح، مستند التأشيرة بيفضل موجود (مش بيتسحب).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visa_documents', function (Blueprint $table) {
            $table->foreignId('customer_document_id')
                ->nullable()
                ->after('visa_request_id')
                ->constrained('customer_documents')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('visa_documents', function (Blueprint $table) {
            $table->dropForeign(['customer_document_id']);
            $table->dropColumn('customer_document_id');
        });
    }
};