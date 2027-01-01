# برنامه اجرایی خردشده — فاز امنیت بسته‌بندی و توزیع
**نسخه:** 1.1.0  
**تاریخ:** 2026-12-29  
**مبنای کد:** شاخه feat/legal-firm-maximal-design-system  
**وابستگی:** نقشه‌راه مادر `docs/MASTER_EXECUTION_ROADMAP_2026-12-29.md`

این سند، فاز امنیت بسته‌بندی را به کارهای قابل اجرا و قابل آزمون خرد می‌کند. ترتیب هر کار مهم است؛ تا گیت قبلی پاس نشود، مرحله بعدی نباید به‌عنوان تکمیل‌شده گزارش شود.

## A. محدوده و دارایی‌های تحت حفاظت

### دارایی‌ها
- ZIPهای مستقل و سفارشی ساخته‌شده از سورس محصول.
- کد PHP قابل نصب و اجرا.
- فایل‌های backup و snapshot قبل از overwrite.
- manifest، checksum و metadata بسته.
- شناسه بسته، مسیر فیزیکی، اطلاعات مشتری و داده‌های محیط نصب.

### مرزهای اعتماد
- درخواست ناشناس اینترنتی.
- کاربر واردشده بدون capability مدیریتی.
- مدیر مجاز وردپرس.
- درخواست REST با nonce/token معتبر ولی capability ناکافی.
- فایل ZIP ورودی از کاربر.
- فایل‌سیستم و تنظیمات وب‌سرور.
- محیط توسعه در برابر محیط مشتری.

### تهدیدهای کلیدی
Direct object reference، افشای ZIP، path traversal، ZIP Slip، symlink، archive bomb، overwrite غیرمجاز، arbitrary file write، اجرای PHP از uploads، race condition، archive tampering و نشت داده مشتری.

## B. Work Packageها

## WP-SEC-01 — نقشه‌برداری کامل جریان Export/Download
**هدف:** هیچ caller یا مصرف‌کننده قدیمی از قلم نیفتد.

وظایف:
1. فهرست تمام فراخوانی‌های `export_standalone_package` و `build_custom_project_bundle`.
2. فهرست تمام مصرف‌کنندگان `zip_path` و `zip_url`.
3. بررسی admin-post، AJAX، REST و رابط کاربری JS/TS.
4. بررسی مسیر دانلود بسته سفارشی که slug را به مسیر uploads متصل می‌کند.
5. بررسی مسیرهای log، response و transient که ممکن است مسیر فیزیکی را افشا کنند.
6. تعیین contract جدید: artifact ID، filename، size، checksum؛ بدون مسیر فیزیکی و URL عمومی.
7. ثبت compatibility plan برای کلاینت‌های فعلی.

خروجی: caller map و ADR ذخیره‌سازی خصوصی.
تست: static search برای تمام کلیدواژه‌ها و تأیید اینکه هیچ caller بدون اصلاح باقی نمانده.
گیت: همه callerها و قرارداد پاسخ ثبت شده باشند.

## WP-SEC-02 — طراحی Private Artifact Storage
**هدف:** ZIP و backup خارج از webroot و غیرقابل دسترسی مستقیم باشند.

وظایف:
1. تشخیص webroot واقعی از DOCUMENT_ROOT و مسیرهای canonical.
2. انتخاب storage پایدار با مجوز محدود per-site.
3. بررسی symlink و canonical path برای جلوگیری از عبور از محدوده.
4. اگر storage قابل اثبات خارج webroot نیست، توقف امن.
5. ایجاد نام فایل تصادفی/شناسه غیرقابل حدس؛ عدم استفاده از slug تنها به‌عنوان مجوز.
6. permission محدود دایرکتوری و فایل، بدون اعتماد به chmod به‌عنوان کنترل اصلی.
7. atomic write با فایل موقت و rename.
8. metadata شامل artifact ID، owner/site scope، created_at، expires_at، size و sha256.
9. پاکسازی امن artifact منقضی و شکست‌خورده.
10. جلوگیری از overwrite یا collision همزمان.

خروجی: storage service مستقل و تست‌پذیر.
تست: مسیر بیرون webroot، webroot نامشخص، symlink، مسیر غیرقابل نوشتن، collision و دو درخواست همزمان.
گیت: دسترسی مستقیم HTTP به artifact ممکن نباشد و مسیر نامطمئن fail closed شود.

## WP-SEC-03 — Exporter
**هدف:** تولید بسته بدون نوشتن ZIP در uploads عمومی.

وظایف:
1. ساخت تمام محتوا در حافظه/فایل موقت امن.
2. اعتبارسنجی slug، نسخه و ورودی‌ها.
3. بررسی نتیجه تمام addFromStringها و close.
4. validate JSON manifest و عدم قرارگیری PII/secret.
5. تولید checksum فایل‌ها و checksum کل ZIP.
6. ذخیره خروجی با storage service.
7. بازگرداندن artifact ID و metadata محدود.
8. حذف zip_url عمومی و zip_path از پاسخ‌های قابل مشاهده.
9. پاکسازی فایل موقت در تمام مسیرهای خطا.

تست: بسته خالی، فایل مفقود، manifest خراب، شکست ZipArchive، checksum mismatch و تولید دو artifact با slug یکسان.
گیت: ZIP فقط در storage خصوصی تولید شود.

## WP-SEC-04 — Authorized Download Controller
**هدف:** تنها کاربر دارای مجوز و مالک artifact بتواند فایل را دریافت کند.

وظایف:
1. route یا admin-post اختصاصی برای download.
2. کنترل capability در سمت سرور.
3. کنترل nonce برای جریان admin-post.
4. lookup artifact با شناسه opaque و metadata سمت سرور.
5. کنترل owner/site scope و انقضا.
6. جلوگیری از IDOR با تغییر artifact ID.
7. پاسخ 401/403/404 مناسب بدون افشای وجود مسیر فیزیکی.
8. ارسال headerهای امن و stream فایل.
9. پاکسازی output buffer و جلوگیری از header injection.
10. پشتیبانی از فایل بزرگ و قطع اتصال.
11. ثبت رویداد دانلود بدون ذخیره داده حساس.

تست HTTP:
- ناشناس: 401 یا redirect امن؛
- واردشده بدون capability: 403؛
- capability مجاز و nonce معتبر: 200؛
- nonce نامعتبر: 403؛
- artifact دیگر مشتری/سایت: 404 یا 403؛
- artifact منقضی/حذف‌شده: 404.
گیت: همه سناریوها روی HTTP واقعی پاس شوند.

## WP-SEC-05 — Installer و Extraction
**هدف:** هیچ کد اجرایی در uploads عمومی استخراج نشود.

وظایف:
1. حذف fallback به uploads/uas-standalone-packages/installed.
2. الزام مسیر نصب مجاز و writable در WP_PLUGIN_DIR برای plugin bundle.
3. fail closed در صورت نبود مسیر امن.
4. canonicalize مسیر مقصد و کنترل containment.
5. reject کردن absolute path، ../، backslash traversal، drive prefix و NUL.
6. reject کردن symlink و entryهای ویژه.
7. محدودیت تعداد فایل، مجموع uncompressed size و compression ratio.
8. محدودیت اندازه هر فایل و عمق مسیر.
9. اعتبارسنجی checksum قبل از استخراج/فعال‌سازی.
10. استخراج به staging directory خصوصی/غیرفعال.
11. بررسی ساختار و فایل bootstrap پیش از promotion.
12. atomic rename به مقصد در صورت پشتیبانی فایل‌سیستم.
13. backup امن قبل از overwrite و rollback معتبر.
14. عدم فعال‌سازی خودکار تا پایان اعتبارسنجی.
15. حذف کامل فایل‌های staging در خطا.

تست: ZIP Slip، symlink، bomb، duplicate path، فایل PHP خارج مقصد، checksum غلط، WP_PLUGIN_DIR غیرقابل نوشتن و rollback.
گیت: هیچ مسیر extraction به uploads عمومی یا مسیر خارج plugin directory نرسد.

## WP-SEC-06 — Backup و Rollback
**هدف:** snapshotها محرمانه و rollback محدود به بسته صحیح باشند.

وظایف:
1. انتقال snapshotها به private storage.
2. ثبت نسخه، مسیر canonical و checksum snapshot.
3. جلوگیری از restore snapshot متعلق به artifact/بسته دیگر.
4. rollback idempotent.
5. جلوگیری از حذف مسیر خارج محدوده.
6. ثبت وضعیت قبل/بعد و نتیجه rollback.
7. نگهداری retention policy و پاکسازی زمان‌دار.

گیت: تست overwrite، شکست activation، restore و rollback تکراری پاس شود.

## WP-SEC-07 — Manifest و داده نمونه
**هدف:** بسته عمومی بدون هویت مشتری/دمو باشد.

وظایف:
1. trace همه مصرف‌کنندگان manifest.
2. schema نسخه‌دار و allowlist فیلدها.
3. reject کردن کلیدهای ناشناخته حساس یا سیاست روشن برای extension.
4. جداسازی demo fixture از runtime manifest.
5. secret/PII scan روی artifact.
6. ثبت source revision و build metadata بدون مسیر محلی.
7. deterministic serialization و checksum.
8. عدم ثبت absolute URL/domain محیط build مگر به‌عنوان ورودی آگاهانه مشتری.

گیت: artifact عمومی از اسکن PII/secret پاس شود.

## WP-SEC-08 — Portability Evidence
**هدف:** قابلیت حمل با شواهد قابل بازبینی تأیید شود.

وظایف:
1. وضعیت‌ها: unverified، verified، blocked، deprecated.
2. evidence record شامل environment، commit، test run، تاریخ و نتیجه.
3. ماتریس PHP/WP/Elementor/DB/webserver.
4. تست subdirectory و HTTPS migration.
5. تست نصب روی دو دامنه و دیتابیس مستقل.
6. export/import و backup/restore.
7. tenant isolation.
8. Multisite فقط با آزمون واقعی جداسازی داده و فایل.

گیت: هر وضعیت verified به run قابل ردیابی متصل باشد.

## C. ترتیب اجرای وابستگی‌ها

`SEC-01 → SEC-02 → SEC-03 → SEC-04`  
`SEC-02 → SEC-05 → SEC-06`  
`SEC-03 → SEC-07 → SEC-08`

WP-SEC-01 باید پیش از تغییر قرارداد response تکمیل شود. WP-SEC-02 باید پیش از تغییر Exporter و Installer پیاده شود. تست HTTP برای SEC-04 نیازمند محیط وردپرس اجرایی است.

## D. معیارهای توقف فوری

- هر ZIP قابل دریافت بدون مجوز.
- هر مسیر استخراج به uploads عمومی.
- هر مسیر قابل کنترل کاربر که از مقصد مجاز خارج شود.
- هر checksum mismatch که منجر به فعال‌سازی شود.
- هر افشای مسیر فیزیکی یا اطلاعات مشتری.
- هر تست امنیتی قرمز در CI.

در این شرایط قابلیت انتشار متوقف می‌شود؛ workaround مستند و موقت جایگزین اصلاح ریشه‌ای نیست.

## E. Definition of Done این فاز

- تمام callerها و consumers inventory شده‌اند.
- storage خصوصی خارج webroot با fail-closed موجود است.
- Exporter و Installer به storage contract جدید متصل‌اند.
- هیچ ZIP/PHP در uploads عمومی تولید/استخراج نمی‌شود.
- download controller دارای capability، nonce، ownership و expiry است.
- archive validation و checksum پیش از نصب انجام می‌شود.
- unit و integration و HTTP negative tests پاس شده‌اند.
- CI روی head نهایی سبز است.
- تست واقعی دو محیط و محدودیت‌های آن مستند است.

## F. گزارش اجرای واقعی — 2026-12-29

### انجام‌شده در این نوبت
- WP-SEC-01: نقشه‌برداری اولیه انجام شد. callerهای exporter در Package Manager، admin-post، AJAX و REST شناسایی شدند. دانلود بسته سفارشی نیز مسیر مستقل مبتنی بر slug دارد و باید در اصلاح نهایی حذف شود.
- WP-SEC-05: fallback استخراج بسته در uploads عمومی حذف شد. اکنون در نبود WP_PLUGIN_DIR قابل‌نوشتن، نصب fail-closed می‌شود.
- WP-SEC-05: مقصد صریح نصب خارج از WP_PLUGIN_DIR رد می‌شود و مسیرهای دارای `..` یا مقصد symlink رد می‌شوند.
- WP-SEC-06: overwrite بسته موجود تا زمان آماده‌شدن backup خصوصی مسدود شد؛ دیگر backup اجرایی در uploads عمومی ساخته نمی‌شود.
- تست رگرسیون استاتیک به `scripts/test-portability-lifecycle.cjs` اضافه شد تا نبود fallback uploads و مسدودبودن overwrite را کنترل کند.

### هنوز انجام‌نشده
- Exporter هنوز ZIP را در uploads عمومی می‌سازد و `zip_url` مستقیم برمی‌گرداند؛ این نقص مهم هنوز باز است.
- Package Manager هنوز برای custom bundle از slug و مسیر uploads استفاده می‌کند.
- مسیر دانلود artifact امن با شناسه opaque، capability، nonce، ownership و expiry هنوز پیاده نشده است.
- backup خصوصی و rollback مبتنی بر آن هنوز پیاده نشده‌اند؛ به همین دلیل overwrite عمداً متوقف است.
- آزمون HTTP واقعی anonymous/unauthorized/authorized اجرا نشده است.
- رفتار Nginx/Apache/LiteSpeed و دو هاست واقعی بررسی نشده است.

### وضعیت گیت
**WP-SEC-05: جزئی از ریسک کاهش یافته، اما بسته کامل نیست.**  
**WP-SEC-02/03/04/06: باز هستند.**  
هیچ ادعای رفع کامل آسیب‌پذیری یا آمادگی انتشار مطرح نمی‌شود.


## G. تکمیل ممیزی callerها و شواهد CI — بازبینی head فعلی

**Head بررسی‌شده:** `ded7112d0e6e00c76d80e9537db970b70a3ce8ca`  
**PR:** #21 — همچنان Open، Draft و ادغام‌نشده.

### نقشه caller/consumer تأییدشده

| مسیر | ورودی/فراخوانی | رفتار فعلی | وضعیت |
|---|---|---|---|
| Package Manager | `export_standalone_package()` | واگذاری به Exporter | باید به artifact contract مهاجرت کند |
| admin-post | `uas_download_package` | تولید ZIP در لحظه و stream از `zip_path` | capability + nonce دارد؛ storage هنوز عمومی است |
| AJAX | `uas_export_package` | پاسخ کامل exporter شامل path/url | مسیر فیزیکی و URL عمومی باید حذف شوند |
| REST | `/packages/export` | پاسخ مستقیم exporter | permission callback باید بازبینی شود؛ پاسخ نباید path/url بدهد |
| AJAX | `uas_build_custom_bundle` | تولید custom bundle و بازگرداندن پاسخ | باید artifact ID برگرداند |
| admin-post | `uas_download_custom_bundle` | دریافت slug و خواندن ZIP از uploads | مسیر مستقل و پرریسک؛ باید با artifact ID جایگزین شود |
| REST | `/packages/build-custom-bundle` | پاسخ مستقیم exporter | باید به artifact ID و download controller متصل شود |
| Installer | `import_package_archive(zip_filepath, ...)` | ورودی مسیر فایل محلی | قرارداد ورودی باید به artifact/file handle معتبر محدود شود |

### شواهد فنی مهم
- Exporter در هر دو مسیر standalone و custom bundle، ZIP را زیر `wp_upload_dir()['basedir']/uas-standalone-packages/` می‌سازد.
- هر دو مسیر، `zip_path` و `zip_url` را در response برمی‌گردانند.
- Package Manager در دانلود standalone از `zip_path` استفاده می‌کند و برای custom bundle مستقیماً slug را به مسیر uploads تبدیل می‌کند.
- بنابراین اصلاح فقط Exporter کافی نیست؛ هر دو handler دانلود و مصرف‌کنندگان AJAX/REST باید هم‌زمان مهاجرت کنند.
- Installer فعلاً overwrite را با `secure_backup_storage_unavailable` متوقف می‌کند؛ این رفتار باید تا ساخت backup خصوصی حفظ شود.

### وضعیت CI روی head فعلی
اجرای قدیمی‌تر Productization با run ID `52586928882` شکست داشت: 75/76 تست پاس شدند و تست Stage 2 Installer به‌علت contract mismatch شکست خورد. این run مبنای وضعیت نهایی نیست.

روی head فعلی، سه workflow مربوط به commit بالا پایان یافته‌اند:
- Productization Quality Gates — run `52587801172`: **SUCCESS**؛ job static و runtime هر دو موفق.
- WordPress Runtime — run `52587801283`: **SUCCESS**.
- PHP Quality — run `52587801212`: **SUCCESS**.

در Productization run جدید، Full regression suite، checksum verification، ساخت ZIPهای اصلی و آزمون Clean WordPress/Elementor Runtime همگی موفق ثبت شده‌اند. این موفقیت‌ها به معنی رفع P-001 نیستند؛ تست‌های فعلی هنوز جریان ZIP عمومی Exporter را امن نمی‌کنند.

### تصمیم اجرایی بعدی
SEC-01 اکنون caller map اولیه دارد، اما تا تعیین قرارداد artifact ID و بررسی permission callbackهای REST کامل محسوب نمی‌شود. گام بعدی باید پیاده‌سازی SEC-02 به‌عنوان سرویس مستقل private storage با اثبات خروج از DOCUMENT_ROOT و fail-closed باشد؛ سپس SEC-03/04 و اصلاح همه مسیرهای Package Manager در یک تغییر هماهنگ انجام شوند. تا آن زمان PR و وضعیت انتشار باید Draft/Blocked باقی بمانند.
