<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // إيقاف فحص CSRF عن مسارات الـ API بالكامل لأنها مؤمنة بـ Sanctum (Bearer Tokens)
        $middleware->validateCsrfTokens(except: [
            'api/*',
        ]);

        // تهيئة المتصفح لبيئة الإنتاج أوفلاين لضمان استقرار الطلبات المتبادلة
        $middleware->statefulApi();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // معالجة أخطاء قاعدة البيانات والاتصال أوفلاين ديناميكياً حسب نوع المحرك النشط في القوالب
        $exceptions->render(function (\PDOException $e, Request $request) {

            // معرفة نوع قاعدة البيانات النشطة في ملف .env الحالي لمنع خلط الرسائل على العميل
            $dbDriver = config('database.default', 'mysql');

            if ($dbDriver === 'sqlite') {
                $friendlyReason = 'يتعذر على النظام الوصول إلى ملف قاعدة البيانات المدمجة (database.sqlite). يرجى التأكد من وجود الملف داخل مجلد database وعدم قفله من قِبل برنامج آخر.';
                $actionInstruction = 'يرجى التحقق من ملفات النظام المحلية ثم إعادة تحديث الصفحة.';
            } else {
                $friendlyReason = 'لا يمكن للنظام الاتصال بخادم قاعدة البيانات المركزية (MySQL).';
                $actionInstruction = 'يرجى التحقق من تشغيل خدمة MySQL في الخلفية عبر لوحة التحكم (Wamp Server) ثم إعادة تحديث الصفحة.';
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'status' => 'database_error',
                    'message' => $friendlyReason,
                    'driver' => $dbDriver,
                    'debug' => config('app.debug') ? $e->getMessage() : null
                ], 500, ['Content-Type' => 'application/json; charset=utf-8']);
            }

            // عرض صفحة خطأ متكيفة وذكية أوفلاين بناءً على خيار التثبيت للعميل
            return response("
                <!DOCTYPE html>
                <html lang='ar' dir='rtl'>
                <head>
                    <meta charset='UTF-8'>
                    <title>خطأ في خادم البيانات</title>
                    <style>
                        body { font-family: system-ui, -apple-system, sans-serif; background: #f3f4f6; display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; }
                        .card { background: white; padding: 2.5rem; border-radius: 12px; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); text-align: center; max-width: 480px; width: 100%; border-top: 5px solid #eab308; }
                        h2 { color: #854d0e; margin-top: 0; font-size: 1.5rem; }
                        p { color: #4b5563; line-height: 1.6; font-size: 0.95rem; }
                        .btn { display: inline-block; background-color: #2563eb; color: white; padding: 0.5rem 1.5rem; border-radius: 6px; text-decoration: none; margin-top: 1.5rem; font-size: 0.9rem; }
                        .btn:hover { background-color: #1d4ed8; }
                    </style>
                </head>
                <body>
                    <div class='card'>
                        <h2>تنبيه: محرك البيانات غير مستجيب</h2>
                        <p>{$friendlyReason}</p>
                        <p>{$actionInstruction}</p>
                        <a href='javascript:window.location.reload();' class='btn'>إعادة تحديث النظام</a>
                    </div>
                </body>
                </html>
            ", 500);
        });
    })->create();
