<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\File;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// تحويل تلقائي للمستخدم عند دخوله على الرابط الرئيسي للسيرفر إلى مجلد الواجهة بالشرطة المائلة
Route::get('/', function () {
    return redirect('/spa/');
});

// مسار الالتقاط العام (Catch-All) الخاص باستقبال واجهة Vue المدمجة والمعزولة
Route::any('/spa/{any?}', function () {
    $path = public_path('spa/index.html');

    if (!File::exists($path)) {
        return response()->json([
            'status' => 'error',
            'message' => 'ملفات الإنتاج الخاصة بالواجهة الأمامية غير موجودة. يرجى تشغيل أمر npm run build داخل مجلد الواجهة.'
        ], 404, ['Content-Type' => 'application/json; charset=utf-8']);
    }

    // إرجاع ملف الواجهة الرئيسي ليقوم الـ Vue Router بتولي التوجيه الداخلي
    return response(File::get($path), 200, ['Content-Type' => 'text/html; charset=utf-8']);
})->where('any', '.*')->middleware('web');
