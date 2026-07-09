<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // التحقق ديناميكياً من محرك قاعدة البيانات النشط لضمان استقرار البيئة الهجينة
        if (DB::getDriverName() === 'mysql') {
            // يتم تنفيذ التعديل الهيكلي الصارم فقط إذا كان المحرك المعتمد هو MySQL على السيرفر الرئيسي
            DB::statement("ALTER TABLE `journal_entries` MODIFY COLUMN `type` ENUM('journal', 'receipt', 'payment', 'opening_balance') NOT NULL DEFAULT 'journal'");
        }

        // ملاحظة فنية: في محرك SQLite (نسخة الجهاز الواحد)، يتم تخزين الـ ENUM كـ TEXT قياسي
        // ويقبل إدخال القيمة الجديدة 'opening_balance' تلقائياً دون الحاجة لاستعلام تعديل مخصص.
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `journal_entries` MODIFY COLUMN `type` ENUM('journal', 'receipt', 'payment') NOT NULL DEFAULT 'journal'");
        }
    }
};
