<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Artisan;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // إطلاق محرك الإقلاع الصامت لتهيئة الجداول والبيانات تلقائياً عند أول تشغيل للبرنامج أوفلاين
        $this->ensureDatabaseIsProvisioned();
    }

    /**
     * محرك التهيئة الصامتة والمستقلة لقواعد البيانات أوفلاين (SQLite / MySQL).
     */
    protected function ensureDatabaseIsProvisioned(): void
    {
        // حماية سطر الأوامر (CLI): نمنع تشغيل التهيئة الصامتة أثناء تنفيذ أوامر Artisan لضمان عدم شلل السطر البرمجي للمطور
        if (app()->runningInConsole()) {
            return;
        }

        // مسار ملف القفل الموحد في مجلد التخزين المحلي
        $lockPath = storage_path('app/db_initialized.lock');

        // إذا كان ملف القفل موجوداً، نخرج فوراً في ميكرو-ثانية لضمان أداء خارق للنظام في المرات القادمة
        if (File::exists($lockPath)) {
            return;
        }

        try {
            // قراءة نوع محرك قاعدة البيانات الحالي ديناميكياً من ملف .env النشط
            $driver = config('database.default', 'sqlite');

            // --- السيناريو الأول: نسخة الجهاز الواحد المدمجة (SQLite) ---
            if ($driver === 'sqlite') {
                $databasePath = config('database.connections.sqlite.database');

                // حسم هندسي: غياب ملف القفل يعني أن التثبيت إما جديد أو فشل في المرة السابقة
                // يجب مسح ملف قاعدة البيانات القديم والمشوه تماماً لضمان إقلاع نظيف وبناء الجداول من الصفر
                if ($databasePath) {
                    if (File::exists($databasePath)) {
                        File::delete($databasePath);
                    }
                    File::ensureDirectoryExists(dirname($databasePath));
                    File::put($databasePath, '');
                }
            }

            // --- السيناريو الثاني: نسخة الشبكة المحلية (MySQL) ---
            if ($driver === 'mysql') {
                $config = config('database.connections.mysql');

                // إنشاء اتصال خام بالسيرفر بدون تحديد قاعدة البيانات لإنشائها إن لم تكن موجودة
                $dsn = "mysql:host={$config['host']};port={$config['port']}";
                $options = [
                    \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
                    \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                    \PDO::ATTR_EMULATE_PREPARES   => false,
                ];

                $pdo = new \PDO($dsn, $config['username'], $config['password'], $options);

                // إنشاء قاعدة البيانات بالترميز القياسي الموحد صامتاً
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$config['database']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");

                // إغلاق الاتصال الخام بأمان
                $pdo = null;
            }

            // --- التنفيذ الصامت للهجرات والبيانات الأولية ---
            // 1. تنفيذ أمر الهجرة الإجباري للإنتاج لتوليد الجداول وبنية المخازن والحسابات
            Artisan::call('migrate', ['--force' => true]);

            // 2. تشغيل الـ DatabaseSeeder لزرع الأدوار، حسابات المستخدمين، والشجرة المحاسبية محلياً
            Artisan::call('db:seed', ['--force' => true]);

            // 3. كتابة ملف القفل بنجاح لضمان عدم تكرار هذه العملية نهائياً على جهاز العميل
            File::put($lockPath, date('Y-m-d H:i:s'));

        } catch (\Throwable $e) {
            // تسجيل الخطأ بدقة في السجلات المحلية للباك إيند للرجوع إليها
            logger()->error('فشل محرك الإقلاع الصامت في الاتصال أو تهيئة قاعدة البيانات أوفلاين: ' . $e->getMessage());

            // منع انهيار الـ Facade Root وعرض الخطأ الحقيقي مباشرة وبشكل نظيف وهندسي
            if (!headers_sent()) {
                header('HTTP/1.1 500 Internal Server Error');
                header('Content-Type: text/html; charset=utf-8');
            }

            echo "<div style='padding:30px; font-family:Tahoma, sans-serif; border-radius:8px; border-right:6px solid #dc3545; background-color:#fff5f5; color:#721c24; direction:rtl; margin:20px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);'>";
            echo "<h2 style='margin-top:0; color:#c92a2a;'>🚨 خطأ في تهيئة النظام (السبب الحقيقي)</h2>";
            echo "<p style='font-size:16px;'>حدث خطأ أثناء محاولة تشغيل الهجرات أو الاتصال بقاعدة البيانات.</p>";
            echo "<hr style='border:0; border-top:1px solid #feb2b2; margin:15px 0;'>";
            echo "<p><strong>نص الخطأ:</strong> <code style='background:#fff; padding:4px 8px; border:1px solid #feb2b2; border-radius:4px; font-family:monospace; color:#c53030; font-size:14px; display:block; margin-top:8px; direction:ltr; text-align:left;'>" . htmlspecialchars($e->getMessage()) . "</code></p>";
            echo "<p><strong>مكان الخطأ:</strong> <code style='background:#fff; padding:4px 8px; border:1px solid #feb2b2; border-radius:4px; font-family:monospace; color:#c53030; font-size:14px; display:block; margin-top:8px; direction:ltr; text-align:left;'>" . htmlspecialchars($e->getFile()) . " (Line: " . $e->getLine() . ")</code></p>";
            echo "<p style='font-size:13px; color:#a05252; margin-bottom:0;'>💡 يرجى مراجعة سجلات الأخطاء الكاملة في ملف: <code>backend/storage/logs/laravel.log</code></p>";
            echo "</div>";
            exit;
        }
    }
}
