<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * وصف القيد كان varchar(255) فيُقصّ عليه توريد المندوب، وفيه تفصيل
 * التحصيلات (الصيدلية والعلب والمبلغ) حتى 2000 حرف. النص الكامل باقٍ في
 * transaction_sellers.note، لكن القيد هو ما تقرؤه الحسابات.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE transections MODIFY description TEXT NULL');
    }

    public function down(): void
    {
        // يعيد القص: ما زاد على 255 حرفًا يضيع.
        DB::statement('UPDATE transections SET description = LEFT(description, 255) WHERE CHAR_LENGTH(description) > 255');
        DB::statement('ALTER TABLE transections MODIFY description VARCHAR(255) NULL');
    }
};
