<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use ZipArchive;

class BackupService
{
    protected string $databasePath;
    protected string $localBackupPath;

    public function __construct()
    {
        // تحديد المسارات المطلقة لملف قاعدة البيانات ومجلد الحفظ المحلي الآمن
        $this->databasePath = database_path('database.sqlite');
        $this->localBackupPath = storage_path('app' . DIRECTORY_SEPARATOR . 'backups');
    }

    /**
     * استكشاف الأقراص المتصلة بالنظام أوتوماتيكياً (USB أو أقراص صلبة فرعية)
     */
    public function getAvailableDrives(): array
    {
        $drives = [];

        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            // 1. فحص مخارج الـ USB النشطة في ويندوز (DriveType = 2)
            $output = shell_exec('wmic logicaldisk where "drivetype=2" get caption');
            if ($output) {
                $lines = explode("\n", trim($output));
                foreach ($lines as $line) {
                    $drive = trim($line);
                    if (!empty($drive) && $drive !== 'Caption') {
                        $drives[] = $drive . DIRECTORY_SEPARATOR;
                    }
                }
            }

            // 2. خط دفاع احتياطي: إذا لم يجد فلاشة، يبحث عن بارتشن فرعي مثل D: أو E: (DriveType = 3) بعيداً عن C:
            if (empty($drives)) {
                $outputFixed = shell_exec('wmic logicaldisk where "drivetype=3" get caption');
                if ($outputFixed) {
                    $linesFixed = explode("\n", trim($outputFixed));
                    foreach ($linesFixed as $lineFixed) {
                        $driveFixed = trim($lineFixed);
                        if (!empty($driveFixed) && $driveFixed !== 'Caption' && strtoupper($driveFixed) !== 'C:') {
                            $drives[] = $driveFixed . DIRECTORY_SEPARATOR;
                        }
                    }
                }
            }
        }

        return $drives;
    }

    /**
     * إنتاج نسخة احتياطية مضغوطة ومحمية بالكامل
     */
    public function generateBackup(): array
    {
        if (!File::exists($this->databasePath)) {
            throw new \Exception('ملف قاعدة البيانات الأصلي غير موجود، فشلت العملية.');
        }

        if (!File::exists($this->localBackupPath)) {
            File::makeDirectory($this->localBackupPath, 0755, true, true);
        }

        // تسمية الملف بالهوية الرسمية مع طابع زمني دقيق بالثانية والامتداد الخاص بالنظام
        $timestamp = date('Y-m-d_H-i-s');
        $archiveName = "PANDA_BACKUP_{$timestamp}.pnd";
        $localZipPath = $this->localBackupPath . DIRECTORY_SEPARATOR . $archiveName;

        // ميكانيكية فك القفل: نسخ قاعدة البيانات لملف مؤقت منعاً لتعارض SQLite Lock
        $tempDb = storage_path('app' . DIRECTORY_SEPARATOR . 'temp_database.sqlite');
        File::copy($this->databasePath, $tempDb);

        // إنشاء وتعبئة ملف الأرشيف المضغوط
        $zip = new ZipArchive();
        if ($zip->open($localZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
            $zip->addFile($tempDb, 'database.sqlite');
            $zip->close();
        } else {
            File::delete($tempDb);
            throw new \Exception('تعذر إنشاء ملف الحزمة المضغوطة في بيئة النظام.');
        }

        // تطهير الملف المؤقت فوراً بعد الضغط
        File::delete($tempDb);

        // محاولة شحن وتأمين النسخة داخل الفلاش ميموري المتصلة تلقائياً
        $detectedDrives = $this->getAvailableDrives();
        $savedExternally = false;
        $externalPathUsed = '';

        foreach ($detectedDrives as $drive) {
            $externalTargetDir = $drive . 'PandaBackups';
            if (!File::exists($externalTargetDir)) {
                @File::makeDirectory($externalTargetDir, 0777, true, true);
            }

            if (File::isDirectory($externalTargetDir)) {
                $externalZipPath = $externalTargetDir . DIRECTORY_SEPARATOR . $archiveName;
                if (File::copy($localZipPath, $externalZipPath)) {
                    $savedExternally = true;
                    $externalPathUsed = $externalZipPath;
                    break;
                }
            }
        }

        return [
            'success' => true,
            'filename' => $archiveName,
            'local_path' => $localZipPath,
            'external_path' => $externalPathUsed,
            'saved_externally' => $savedExternally,
            'size' => $this->formatSize(File::size($localZipPath)),
            'date' => date('Y-m-d H:i:s')
        ];
    }

    /**
     * جلب كافة النسخ المتوفرة محلياً وخارجياً لتعرض في الواجهة
     */
    public function getBackupsList(): array
    {
        $backups = [];

        // قراءة النسخ المحلية
        if (File::exists($this->localBackupPath)) {
            $files = File::files($this->localBackupPath);
            foreach ($files as $file) {
                if ($file->getExtension() === 'pnd') {
                    $backups[] = [
                        'name' => $file->getFilename(),
                        'size' => $this->formatSize($file->getSize()),
                        'date' => date('Y-m-d H:i:s', $file->getMTime()),
                        'location' => 'قرص النظام المحلي'
                    ];
                }
            }
        }

        // قراءة النسخ المتوفرة على الفلاشة أو البارتشن الخارجي المتصل حالياً
        $detectedDrives = $this->getAvailableDrives();
        foreach ($detectedDrives as $drive) {
            $externalTargetDir = $drive . 'PandaBackups';
            if (File::exists($externalTargetDir)) {
                $externalFiles = File::files($externalTargetDir);
                foreach ($externalFiles as $extFile) {
                    if ($extFile->getExtension() === 'pnd') {
                        $backups[] = [
                            'name' => $extFile->getFilename(),
                            'size' => $this->formatSize($extFile->getSize()),
                            'date' => date('Y-m-d H:i:s', $extFile->getMTime()),
                            'location' => 'وحدة التخزين الخارجية (' . substr($drive, 0, 2) . ')'
                        ];
                    }
                }
            }
        }

        return array_reverse($backups);
    }

    /**
     * تدمير ملف النسخة من كافة الأماكن المتصلة
     */
    public function deleteBackup(string $fileName): bool
    {
        $deleted = false;
        $localPath = $this->localBackupPath . DIRECTORY_SEPARATOR . $fileName;

        if (File::exists($localPath)) {
            File::delete($localPath);
            $deleted = true;
        }

        $detectedDrives = $this->getAvailableDrives();
        foreach ($detectedDrives as $drive) {
            $externalPath = $drive . 'PandaBackups' . DIRECTORY_SEPARATOR . $fileName;
            if (File::exists($externalPath)) {
                File::delete($externalPath);
                $deleted = true;
            }
        }

        return $deleted;
    }

    protected function formatSize($bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        return round($bytes, 2) . ' ' . $units[$i];
    }


/**
     * استعادة قاعدة البيانات من ملف حزمة (.pnd) بشكل آمن وصامد (معالجة قفل ويندوز)
     */
    public function restoreBackup(string $fileName): array
    {
        $sourcePath = '';

        // 1. البحث عن الملف في المجلد المحلي أولاً
        $localPath = $this->localBackupPath . DIRECTORY_SEPARATOR . $fileName;
        if (File::exists($localPath)) {
            $sourcePath = $localPath;
        }

        // 2. إذا لم يجده محلياً، يبحث في الأقراص الخارجية المتصلة (USB)
        if (empty($sourcePath)) {
            $detectedDrives = $this->getAvailableDrives();
            foreach ($detectedDrives as $drive) {
                $externalPath = $drive . 'PandaBackups' . DIRECTORY_SEPARATOR . $fileName;
                if (File::exists($externalPath)) {
                    $sourcePath = $externalPath;
                    break;
                }
            }
        }

        if (empty($sourcePath) || !File::exists($sourcePath)) {
            throw new \Exception('ملف النسخة الاحتياطية المحددة غير موجود في أي من وسائط التخزين المتصلة.');
        }

        // 3. شبكة الأمان: تأمين قاعدة البيانات الحالية النشطة أولاً قبل لمسها
        if (File::exists($this->databasePath)) {
            $safetyBackup = database_path('database_backup_before_restore.sqlite');
            File::copy($this->databasePath, $safetyBackup);
        }

        // 4. إنشاء مجلد مؤقت معزول لفك الضغط وفحص السلامة
        $tempExtractDir = storage_path('app' . DIRECTORY_SEPARATOR . 'temp_restore');
        if (!File::exists($tempExtractDir)) {
            File::makeDirectory($tempExtractDir, 0755, true, true);
        }

        // 5. فك ضغط الحزمة صامتاً
        $zip = new ZipArchive();
        if ($zip->open($sourcePath) === true) {
            $zip->extractTo($tempExtractDir);
            $zip->close();
        } else {
            throw new \Exception('فشل فتح أو قراءة حزمة النسخة الاحتياطية، قد يكون الملف تالفاً.');
        }

        $extractedDb = $tempExtractDir . DIRECTORY_SEPARATOR . 'database.sqlite';

        // 6. فحص السلامة الهيكلية للملف المستخرج قبل الاعتماد
        if (!File::exists($extractedDb) || File::size($extractedDb) === 0) {
            File::cleanDirectory($tempExtractDir);
            File::deleteDirectory($tempExtractDir);
            throw new \Exception('فشل الفحص الهيكلي: الحزمة لا تحتوي على قاعدة بيانات صالحة لمنظومة باندا.');
        }

        // 7. الحسم الأمني: قطع اتصال PDO فوراً لتحرير ملف SQLite من قفل نظام ويندوز
        \Illuminate\Support\Facades\DB::disconnect();

        // 8. تنفيذ الاستبدال الحاسم والآمن لقاعدة البيانات بعد تحررها
        try {
            if (File::exists($this->databasePath)) {
                // لن يجرؤ ويندوز على الاعتراض الآن لأن الاتصال مقطوع تماماً
                File::delete($this->databasePath);
            }

            File::copy($extractedDb, $this->databasePath);

            // تنظيف مخلفات المجلد المؤقت فوراً
            File::cleanDirectory($tempExtractDir);
            File::deleteDirectory($tempExtractDir);

            // حذف نسخة الأمان التلقائية لعدم الحاجة لها بعد نجاح العملية
            $safetyBackup = database_path('database_backup_before_restore.sqlite');
            if (File::exists($safetyBackup)) {
                File::delete($safetyBackup);
            }

            return [
                'success' => true,
                'message' => 'تمت استعادة قاعدة البيانات بنجاح تام.'
            ];
        } catch (\Exception $e) {
            // خط الدفاع الأخير: في حال حدوث أي كارثة أثناء النقل، تراجع فوراً وأعد القاعدة الأصلية
            $safetyBackup = database_path('database_backup_before_restore.sqlite');
            if (File::exists($safetyBackup)) {
                File::copy($safetyBackup, $this->databasePath);
                File::delete($safetyBackup);
            }
            throw new \Exception('حدث خطأ فني أثناء استبدال قاعدة البيانات: ' . $e->getMessage());
        }
    }
    }
