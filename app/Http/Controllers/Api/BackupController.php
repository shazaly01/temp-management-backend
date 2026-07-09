<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\BackupService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class BackupController extends Controller
{
    protected BackupService $backupService;

    /**
     * حقن خدمة النسخ الاحتياطي معمارياً داخل الـ Controller
     */
    public function __construct(BackupService $backupService)
    {
        $this->backupService = $backupService;
    }

    /**
     * عرض قائمة النسخ الاحتياطية المتوفرة محلياً وخارجياً في واجهة المستخدم
     */
    public function index(): JsonResponse
    {
        try {
            $backups = $this->backupService->getBackupsList();

            return response()->json([
                'status' => 'success',
                'data' => $backups
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'فشل جلب قائمة النسخ الاحتياطية من النظام.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * إنشاء نسخة احتياطية جديدة وضغطها وتأمينها في الفلاش ميموري تلقائياً
     */
    public function store(): JsonResponse
    {
        // إلغاء قيود الوقت والذاكرة لضمان استقرار العمليات الكبيرة في ويندوز
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        try {
            $result = $this->backupService->generateBackup();

            return response()->json([
                'status' => 'success',
                'message' => $result['saved_externally']
                    ? 'تم إنشاء النسخة الاحتياطية وتأمينها داخل وحدة التخزين الخارجية بنجاح.'
                    : 'تم حفظ النسخة احتياطياً محلياً (لم يتم العثور على فلاش ميموري متصلة حالياً).',
                'details' => $result
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'فشل معالج إنشاء النسخة الاحتياطية الأمنية.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * حذف نسخة احتياطية محددة من كافة وسائط التخزين المتصلة صامتاً
     */
    public function destroy(Request $request): JsonResponse
    {
        // التحقق الصارم من المدخلات
        $request->validate([
            'file_name' => 'required|string'
        ]);

        // تأمين أمني مزدوج باستخدام basename لمنع هجمات تخطي المسارات نهائياً
        $fileName = basename($request->input('file_name'));

        try {
            $deleted = $this->backupService->deleteBackup($fileName);

            if ($deleted) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'تم حذف ملف النسخة الاحتياطية بنجاح من كافة الأقراص المتصلة.'
                ], 200);
            }

            return response()->json([
                'status' => 'error',
                'message' => 'الملف المحدد غير موجود في النظام أو تعذر الوصول إليه.'
            ], 404);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'حدث خطأ غير متوقع أثناء محاولة تدمير الملف.',
                'error' => $e->getMessage()
            ], 500);
        }
    }


    /**
     * تنفيذ عملية الاستعادة الآمنة والمفحوصة لقاعدة البيانات
     */
    public function restore(Request $request): JsonResponse
    {
        // التحقق الصارم من وجود اسم الملف في الطلب
        $request->validate([
            'file_name' => 'required|string'
        ]);

        // حماية ضد هجمات تخطي المسارات
        $fileName = basename($request->input('file_name'));

        // إلغاء قيود الوقت تماماً لضمان عدم حدوث Timeout أثناء معالجة الملفات الكبيرة
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        try {
            $result = $this->backupService->restoreBackup($fileName);

            return response()->json([
                'status' => 'success',
                'message' => 'تمت استعادة النظام بنجاح تام. سيقوم النظام بتحديث البيانات فوراً.',
                'details' => $result
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'فشلت عملية استعادة النسخة الاحتياطية من الوسيط المحدد.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
