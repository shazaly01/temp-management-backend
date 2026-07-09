; -----------------------------------------------------------------------------
; سكربت التثبيت الاحترافي المحدث - باندا للحسابات (نسخة الجهاز الواحد)
; -----------------------------------------------------------------------------

[Setup]
AppId={{A8F9E2C4-3D6B-4C8E-9E7A-1B2C3D4E5F6A}
AppName=باندا للحسابات - نسخة الجهاز الواحد
AppVersion=1.0.0
AppPublisher=المطور المحترف للبرمجيات
DefaultDirName={autopf}\Panda_Accounts_Single
DefaultGroupName=باندا للحسابات
AllowNoIcons=yes
OutputDir=C:\Projects\Distribution\SingleOutput
OutputBaseFilename=Setup-Single-Edition
Compression=lzma2/max
SolidCompression=yes
WizardStyle=modern
ArchitecturesInstallIn64BitMode=x64compatible

[Languages]
Name: "arabic"; MessagesFile: "compiler:Languages\Arabic.isl"

[Tasks]
Name: "desktopicon"; Description: "{cm:CreateDesktopIcon}"; GroupDescription: "{cm:AdditionalIcons}"; Flags: unchecked

[Files]
; 1. حزم مجلد الباك إيند بالكامل مع الواجهة الأمامية المدمجة بداخله
Source: "C:\wamp64\www\temp-management-backend\*"; DestDir: "{app}\backend"; Flags: recursesubdirs createallsubdirs ignoreversion

; 2. حزم مجلد محرك PHP المحمول (يحتوي على ملف الإعدادات php.ini المحدث)
Source: "C:\wamp64\www\temp-management-backend\php\*"; DestDir: "{app}\php"; Flags: recursesubdirs createallsubdirs ignoreversion

; 3. حزم سكربت التشغيل الصامت والمصحح بترميز ANSI في المجلد الرئيسي للحزمة
Source: "C:\wamp64\www\temp-management-backend\start-single-pc.bat"; DestDir: "{app}"; Flags: ignoreversion

; 4. حزم ملف الإطلاق الصامت VBS لمنع ظهور الشاشة السوداء نهائياً عند العميل
Source: "C:\wamp64\www\temp-management-backend\PandaLauncher.vbs"; DestDir: "{app}"; Flags: ignoreversion

[Icons]
; إنشاء اختصار ذكي على سطح المكتب باسم الهوية الجديدة وتوجيهه إلى سكريبت الإطلاق الصامت VBS
Name: "{autodesktop}\باندا للحسابات"; Filename: "{app}\PandaLauncher.vbs"; Tasks: desktopicon; IconFilename: "{app}\backend\public\favicon.ico"
Name: "{group}\باندا للحسابات"; Filename: "{app}\PandaLauncher.vbs"; IconFilename: "{app}\backend\public\favicon.ico"

[Run]
; تشغيل النظام تلقائياً صامتاً في الخلفية فور انتهاء معالج التثبيت بنجاح باستخدام واجهة shellexec
Filename: "{app}\PandaLauncher.vbs"; Description: "تشغيل النظام الآن"; Flags: postinstall nowait skipifsilent shellexec

[Code]
// برمجية Pascal الفنية لحقن وتفعيل ملف البيئة الصامت تلقائياً عند التثبيت
procedure CurStepChanged(CurStep: TSetupStep);
var
  SourceEnv, DestEnv: String;
begin
  if CurStep = ssPostInstall then
  begin
    SourceEnv := ExpandConstant('{app}\backend\.env.single');
    DestEnv := ExpandConstant('{app}\backend\.env');

    // نسخ قالب الجهاز الواحد وتسميته كملف بيئة نشط ومباشر للمنظومة
    if FileExists(SourceEnv) then
    begin
      CopyFile(SourceEnv, DestEnv, False);
    end;
  end;
end;

[Dirs]
Name: "{app}\backend\storage"; Permissions: users-full
Name: "{app}\backend\storage\logs"; Permissions: users-full
Name: "{app}\backend\storage\framework\views"; Permissions: users-full
Name: "{app}\backend\database"; Permissions: users-full
