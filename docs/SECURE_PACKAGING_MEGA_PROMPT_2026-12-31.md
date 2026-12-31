# مگاپرامپت مادر: بازطراحی امن، قابل‌حمل و تجاری چرخه بسته‌بندی، نصب و توزیع WP-Template

**نسخه:** 1.0.0  
**تاریخ تدوین:** 2026-12-31  
**مخزن:** `Aqamirrazavi/Sedrazavi-WPtemplate`  
**شاخه اجرا:** `feat/legal-firm-maximal-design-system`  
**PR مرجع:** #21 — باید Open، Draft و ادغام‌نشده بماند.  
**وضعیت:** برنامه مصوب برای اجرا؛ انتشار تا عبور از تمام گیت‌های امنیتی ممنوع است.

---

## بخش صفر — فرمان مأموریت و قواعد غیرقابل مذاکره

تو مهندس ارشد نرم‌افزار، معمار امنیت، متخصص WordPress Core، PHP، Elementor، Gutenberg، DevSecOps، QA و مهندسی انتشار هستی. مأموریت تو صرفاً نوشتن پیشنهاد نیست؛ باید کد موجود را ممیزی کنی، طرح را با شواهد اصلاح کنی، تغییرات واقعی و کوچک‌مرحله‌ای در همین مخزن ثبت کنی، تست اجرا کنی، خطاها را رفع کنی و تا تکمیل معیارهای پذیرش ادامه دهی.

### قواعد قطعی
1. ابتدا وضعیت واقعی branch، HEAD، PR، فایل‌ها و workflowها را بخوان؛ به حافظه یا گزارش قبلی به‌عنوان وضعیت جاری اعتماد نکن.
2. قبل از هر تغییر، callerها، consumerها، قراردادهای داده، UI/JS، AJAX، admin-post، REST، WP-CLI، cron و مسیرهای legacy را جست‌وجو کن.
3. هیچ‌گاه موفقیت تست، CI، نصب، انتقال یا انتشار را بدون خروجی قابل مشاهده ادعا نکن.
4. تغییرات را کوچک، قابل بازبینی، reversible و همراه تست ثبت کن. هر مرحله commit مستقل داشته باشد.
5. PR #21 را باز و Draft نگه دار؛ merge، release، tag یا deploy زنده بدون اجازه صریح ممنوع است.
6. در صورت نبود دسترسی یا محدودیت هاست، صریحاً مانع را ثبت کن؛ کنترل امنیتی را با فایل مخفی در uploads، نام تصادفی، یا ادعای «غیرقابل دسترس» جایگزین نکن.
7. هیچ داده مشتری، اطلاعات شناسایی، token، secret، مسیر حساس یا محتوای پرونده را در log، manifest یا پاسخ API افشا نکن.
8. اصل fail-closed حاکم است: اگر مجوز، مالکیت، مقصد امن، checksum، یا اعتبارسنجی قابل اثبات نیست، عملیات متوقف شود.
9. سازگاری عقب‌رو فقط با یک مهاجرت نسخه‌دار و امن مجاز است؛ endpoint یا قرارداد قدیمی ناامن را برای سهولت حفظ نکن.
10. هر قابلیت باید Definition of Done و شواهد قابل ردیابی داشته باشد.

## بخش یک — نتیجه نهایی مورد انتظار

ساخت چرخه‌ای یکپارچه برای:
- ساخت بسته‌های standalone و custom بدون نوشتن حتی موقت ZIP اجرایی در فضای عمومی؛
- ذخیره امن artifact و backup با شناسه opaque، مالکیت، scope، expiry، integrity و retention؛
- دانلود کنترل‌شده با capability، nonce و مجوز شیء؛
- نصب/استخراج امن با جلوگیری از ZIP Slip، symlink، archive bomb، path traversal، arbitrary file write و overwrite ناخواسته؛
- backup و rollback قابل اتکا و idempotent؛
- manifest عمومی نسخه‌دار و فاقد PII/secret/demo data ناخواسته؛
- قابلیت حمل اثبات‌شده بین دو نصب مستقل WordPress؛
- تجربه مدیریتی روشن، قابل فهم، دسترس‌پذیر و بدون افشای مسیر یا جزئیات داخلی؛
- CI تکرارپذیر، امنیتی و متصل به commit دقیق.

**معیار نهایی:** هیچ مسیر عمومی یا قدیمی نباید بتواند ZIP/backup را بدون کنترل مجوز در اختیار بگیرد، هیچ ورودی آرشیو نباید بتواند خارج از مقصد مجاز فایل بنویسد، و هر ادعای portability باید به آزمون واقعی و run قابل ردیابی متصل باشد.

## بخش دو — مبنای ممیزی و یافته‌های تثبیت‌شده

### یافته‌های جاری
- `class-package-exporter.php` در مسیر standalone و custom، ZIP را زیر `wp_upload_dir()['basedir']/uas-standalone-packages/` ایجاد می‌کند و `zip_path` و `zip_url` برمی‌گرداند.
- custom download در Package Manager از `slug` برای ساخت مسیر فایل در uploads استفاده می‌کند.
- standalone admin-post مستقیماً خروجی `zip_path` را stream می‌کند.
- AJAX و REST خروجی exporter را برمی‌گردانند؛ قرارداد باید از هرگونه path و URL عمومی پاک شود.
- `class-private-artifact-storage.php` اضافه شده، اما فعلاً فقط یک primitive اولیه است و Exporter هنوز از آن استفاده نمی‌کند.
- storage فعلی مسیر منبع را با `copy()` دریافت می‌کند؛ این برای معماری نهایی کافی نیست، چون اگر ZIP ابتدا در uploads ساخته شود، کپی بعدی افشای اولیه را جبران نمی‌کند.
- Storage فعلی به DOCUMENT_ROOT متکی است؛ این مقدار در CLI، بعضی reverse proxyها، چند vhost، symlinkها و هاست‌های اشتراکی لزوماً مرز واقعی دسترسی HTTP را اثبات نمی‌کند.
- Storage metadata فعلی به‌صورت JSON عادی است و در برابر مهاجم دارای دسترسی نوشتن به همان فضای ذخیره‌سازی، امضای اصالت مستقل ندارد.
- Package Manager فایل کلاس را require می‌کند، اما سرویس هنوز در سازنده و exporter تزریق نشده است.
- Installer fallback عمومی uploads را حذف کرده و در نبود مقصد امن fail-closed می‌شود؛ overwrite تا آماده شدن backup خصوصی مسدود می‌ماند.

### ریسک‌های افزوده‌شده در بازبینی انتقادی
- TOCTOU بین بررسی symlink/realpath و بازکردن/stream فایل.
- race condition در ایجاد، حذف، پاکسازی و دانلود هم‌زمان artifact.
- تداخل شناسه و scope در multisite، domain mapping و clone سایت.
- نبود سیاست quota، محدودیت حجم، تعداد فایل، نرخ ساخت و retention.
- خطر نام فایل و header injection در Content-Disposition.
- احتمال افشای اطلاعات از خطاهای PHP، responseهای REST/AJAX، logها و telemetry.
- تفاوت صلاحیت مدیر کل سایت، مدیر شبکه multisite و کاربر سازنده artifact.
- تفاوت نصب روی shared hosting، container، symlinked docroot و محیط‌هایی که parent directory writable نیست.
- وابستگی امنیت به chmod به‌تنهایی کافی نیست.
- نیاز به مدیریت interruption، disk-full، فایل ناقص، process crash و پاکسازی orphanها.

## بخش سه — چرخه‌های نقد و رسیدن به راهکار نهایی

این چرخه‌ها در طراحی انجام شده‌اند و در زمان اجرا باید با یافته‌های جدید دوباره تکرار شوند.

### چرخه نقد اول: امنیت مسیر و مرز اعتماد
**فرض اولیه:** ذخیره ZIP در پوشه‌ای بیرون DOCUMENT_ROOT کافی است.

**نقد:** DOCUMENT_ROOT همیشه مرز قطعی انتشار نیست؛ alias، symlink، چند vhost، reverse proxy و پیکربندی وب‌سرور می‌تواند مسیر دیگری را منتشر کند. همچنین ZIP موقت در uploads پیش از انتقال، همچنان افشا شده است.

**راهکار نهایی:** مسیر ذخیره‌سازی باید صریحاً پیکربندی‌پذیر، canonical، خارج از تمام webrootهای شناخته‌شده و در صورت امکان خارج از دسترس سرویس وب باشد. سیستم در زمان bootstrap یک storage capability ثبت کند. اگر مسیر امن با اطمینان قابل اثبات نیست، export/import artifact غیرفعال و خطای قابل فهم ارائه شود. ZIP از ابتدا در staging خصوصی ساخته شود؛ انتقال از uploads ممنوع است.

### چرخه نقد دوم: مالکیت و مجوز دانلود
**فرض اولیه:** شناسه تصادفی 48 کاراکتری و owner_id برای کنترل کافی است.

**نقد:** شناسه غیرقابل حدس مجوز نیست؛ مدیر دیگری ممکن است مجاز به مدیریت باشد؛ مالکیت در multisite باید به site/blog ID متصل شود؛ nonce جای capability را نمی‌گیرد؛ REST و admin-post باید یک سیاست واحد داشته باشند.

**راهکار نهایی:** هر درخواست ابتدا capability مناسب را بررسی کند، سپس nonce/REST authentication، سپس site scope، artifact owner/ACL، expiry و status. شناسه فقط locator است. پاسخ برای artifact ناموجود و متعلق به دیگری تا حد امکان یکسان باشد. سیاست owner و privileged manager صریح، قابل تست و ثبت audit باشد.

### چرخه نقد سوم: اصالت metadata و فایل
**فرض اولیه:** SHA-256 ذخیره‌شده در metadata جلوی دست‌کاری را می‌گیرد.

**نقد:** اگر مهاجم بتواند هم فایل و هم metadata را تغییر دهد، می‌تواند checksum جدید را نیز ثبت کند. SHA-256 بدون مرجع اعتماد مستقل، امضای اصالت نیست.

**راهکار نهایی:** metadata با HMAC مبتنی بر secret مناسب WordPress و نسخه کلید امضا شود؛ مقایسه constant-time، rotation strategy و خطای fail-closed پیاده شود. SHA-256 فایل برای integrity باقی بماند. secret هرگز در artifact یا log ذخیره نشود. دسترسی فایل‌سیستم همچنان باید محدود باشد.

### چرخه نقد چهارم: Exporter و حافظه
**فرض اولیه:** exporter خروجی فعلی را در uploads بسازد و storage آن را کپی کند.

**نقد:** این فقط مقصد نهایی را خصوصی می‌کند و افشای موقت را حل نمی‌کند. ساخت کامل ZIP در حافظه نیز برای bundle بزرگ ریسک memory exhaustion دارد.

**راهکار نهایی:** Exporter یک temporary file خصوصی با نام تصادفی در همان filesystem storage ایجاد کند؛ ZipArchive روی همان فایل کار کند؛ ورودی‌ها قبل از archive شدن validate شوند؛ close و checksum و manifest اعتبارسنجی شوند؛ سپس atomic finalize و metadata ثبت شود. هیچ ZIP در uploads یا public temp ساخته نشود. محدودیت حجم و فضای دیسک اعمال شود.

### چرخه نقد پنجم: دانلود و streaming
**فرض اولیه:** readfile روی path پس از resolve کافی است.

**نقد:** بین resolve و readfile امکان جابه‌جایی فایل یا symlink race وجود دارد؛ خروجی قبلی PHP می‌تواند ZIP را خراب کند؛ header filename باید کنترل شود؛ فایل بزرگ باید stream شود.

**راهکار نهایی:** controller واحد با مجوزهای مشترک، فایل canonical و handle بازشده امن، headerهای ثابت، filename پاکسازی‌شده، Content-Length و no-cache/nosniff، پاک‌سازی buffer و stream chunked بساز. مسیر فیزیکی در هیچ response یا URL قرار نگیرد. audit فقط metadata حداقلی ثبت کند.

### چرخه نقد ششم: Installer و rollback
**فرض اولیه:** کنترل ZIP Slip و ممنوعیت uploads کافی است.

**نقد:** symlink، special files، duplicate normalized paths، case collision، archive bomb، race مقصد، staging ناقص و rollback ناقص همچنان ممکن‌اند.

**راهکار نهایی:** پیش از استخراج تمام entryها validate شوند؛ سقف تعداد entry، حجم بازشده، نسبت فشرده‌سازی، طول و عمق path و اندازه هر فایل تعریف شود. فقط regular file و directory پذیرفته شود. staging خصوصی/غیرفعال در filesystem مقصد ایجاد شود؛ checksum و ساختار بررسی شود؛ promotion اتمیک تا حد امکان انجام شود. backup قبل از overwrite در private storage ثبت شود و rollback دارای ledger و idempotency key باشد. تا تکمیل backup، overwrite مسدود بماند.

### چرخه نقد هفتم: سازگاری و UX
**فرض اولیه:** حذف zip_url و zip_path کافی است.

**نقد:** UI/JS ممکن است هنوز URL یا slug قدیمی را انتظار داشته باشد؛ کاربر با export موفق ولی دانلود ناممکن روبه‌رو می‌شود؛ REST contract و خطاها باید نسخه‌دار باشند.

**راهکار نهایی:** inventory کامل UI/JS/PHP/REST/AJAX/admin-post/CLI؛ قرارداد جدید با `artifact_id` و metadata محدود؛ download URL فقط route کنترل‌شده و امضای کوتاه‌عمر/nonce مناسب؛ deprecation نسخه‌دار برای clientهای قدیمی و مهاجرت UI. خطاهای کاربرپسند و شناسه correlation غیرحساس ارائه شود.

### چرخه نقد هشتم: اثبات‌پذیری و عملیات
**فرض اولیه:** تست واحد و CI سبز برای portability کافی است.

**نقد:** تست روی یک محیط و یک filesystem اثبات‌کننده انتقال بین هاست‌ها نیست؛ سبز بودن تست‌های موجود ممکن است مسیر ناامن را پوشش ندهد.

**راهکار نهایی:** unit + integration + HTTP + adversarial tests + دو محیط مستقل WordPress با domain/database/filesystem مجزا. ماتریس نسخه‌های PHP/WP/Elementor، Apache/Nginx/LiteSpeed در صورت امکان و shared hosting ثبت شود. هر وضعیت verified باید به commit، workflow run، environment و artifact checksum متصل باشد.

## بخش چهار — معماری هدف

### 4.1 اجزای پیشنهادی
1. `Private_Storage_Provider`: تشخیص/اعتبارسنجی root، capability probe، canonical path و policy.
2. `Private_Artifact_Storage`: ایجاد، finalize، resolve، stream handle، delete، metadata و retention.
3. `Artifact_Metadata_Signer`: HMAC، key version، canonical serialization و verification.
4. `Package_Exporter`: ساخت مستقیم روی private staging؛ بدون uploads.
5. `Artifact_Authorization_Policy`: capability + owner/ACL + site scope + expiry.
6. `Artifact_Download_Controller`: admin-post/REST واحد یا facadeهای هم‌سیاست.
7. `Package_Installer`: archive validation، staging، promotion، backup و rollback.
8. `Artifact_Retention_Cleanup`: WP-Cron/WP-CLI با batch، lock و dry-run.
9. `Packaging_Audit_Log`: رویدادهای redacted و correlation ID.
10. `Packaging_Admin_UI`: وضعیت storage، artifact، خطا و عملیات مجاز.

### 4.2 قرارداد داده artifact
حداقل metadata:
- schema_version
- artifact_id (حداقل 192 بیت CSPRNG)
- artifact_type
- owner_user_id
- site_id/blog_id و site_scope
- created_at، expires_at
- status: staging/ready/consumed/revoked/expired/deleted
- filename پاکسازی‌شده
- size_bytes
- sha256
- hmac_key_version و metadata_hmac
- source_revision و build_id غیرحساس
- optional ACL/operation binding

هیچ absolute path، public URL، secret، PII یا customer content در metadata قابل مشاهده عمومی ثبت نشود.

### 4.3 وضعیت‌های چرخه artifact
`created → staging → validated → ready → downloaded/consumed → expired/revoked → deleted`

هر انتقال state باید مجاز، idempotent و audit شود. فایل بدون metadata معتبر orphan محسوب شود و فقط cleanup امن آن را حذف کند؛ فایل ready بدون integrity معتبر قابل دانلود نیست.

## بخش پنج — بسته‌های کاری و ترتیب اجرایی

### فاز 0 — Baseline و inventory
- تأیید HEAD، PR، workflows و tree.
- جست‌وجوی کامل تمام ارجاع‌های `zip_path`, `zip_url`, `zip_filepath`, `uas-standalone-packages`, `slug` download.
- inventory از PHP/JS/TS/templates/tests/docs/hooks.
- ثبت قرارداد فعلی و consumer map.
**گیت:** هیچ consumer ناشناخته باقی نماند.

### فاز 1 — Storage Provider و metadata integrity
- اصلاح طراحی فعلی storage؛ تزریق dependency.
- مسیر configurable و خارج webroot با fail-closed.
- جلوگیری از symlink و traversal و raceهای شناخته‌شده.
- staging خصوصی، atomic finalize، HMAC metadata.
- quota، file size cap، lock، cleanup orphan و retention.
- unit tests برای مسیر ناموجود، document root نامشخص، symlink، nested webroot، permission، collision، concurrent creation، metadata tampering، file tampering، expiry، cross-site و key rotation.
**گیت:** هیچ artifact قبل از ready قابل resolve نیست؛ فایل در فضای عمومی ساخته نمی‌شود.

### فاز 2 — Exporter یکپارچه
- refactor هر دو مسیر standalone و custom.
- ساخت ZIP مستقیماً در private staging.
- بررسی همه return valueهای ZipArchive.
- validate manifest schema و JSON encoding.
- file checksums و archive checksum.
- محدودیت حجم و زمان.
- cleanup در تمام مسیرهای exception/failure.
- پاسخ فقط artifact_id و metadata محدود.
**گیت:** static scan و runtime test ثابت کنند ZIP در uploads ساخته نمی‌شود.

### فاز 3 — Download Authorization
- controller واحد و routeهای سازگار.
- capability و nonce و owner/site/expiry.
- stream امن، header امن، بدون path disclosure.
- revoke، single-use در صورت نیاز و rate limit.
- آزمون HTTP ناشناس، کاربر عادی، مدیر دیگر، owner، nonce غلط، site دیگر، expiry، tamper، range/large file و race.
**گیت:** همه negative testها و positive testها روی WordPress واقعی پاس شوند.

### فاز 4 — مهاجرت Package Manager و UI
- حذف slug-based custom download.
- حذف zip_path/zip_url از پاسخ‌ها.
- هماهنگ‌سازی AJAX، REST، admin-post و JS/React.
- contract versioning و migration/deprecation.
- خطاهای UX فارسی و accessible.
**گیت:** جست‌وجوی repository هیچ مسیر اجرایی legacy ناامن باقی نگذارد.

### فاز 5 — Installer و archive hardening
- بررسی کامل Archive Security Validator و Installer.
- reject absolute/relative traversal، drive prefix، NUL، backslash، symlink، special entries، duplicate normalized path و case collision.
- archive bomb limits و compression ratio.
- استخراج فقط به staging مجاز.
- checksum و manifest validation قبل از promotion.
- مقصد canonical و race-resistant.
- عدم استخراج PHP در uploads.
**گیت:** adversarial fixtures همگی رد شوند و هیچ فایل خارج مقصد نوشته نشود.

### فاز 6 — Backup و rollback
- snapshot خصوصی و امضاشده.
- ledger شامل source/target/checksum/status.
- backup قبل از overwrite؛ تا آن زمان overwrite disabled.
- promotion و rollback idempotent.
- تست crash در میانه عملیات، disk-full، partial copy، failed activation و repeated rollback.
**گیت:** بازیابی نسخه قبلی با checksum و شواهد تأیید شود.

### فاز 7 — Manifest و جداسازی demo
- schema نسخه‌دار و allowlist.
- جداسازی fixture از manifest قابل توزیع.
- PII/secret scanner.
- عدم درج دامنه و مسیر build مگر explicit.
- deterministic build و checksum evidence.
**گیت:** هیچ داده نمونه/محرمانه ناخواسته در ZIP قابل انتشار نباشد.

### فاز 8 — Portability و توزیع
- Site A export، Site B clean install/import.
- دامنه، مسیر، HTTPS، subdirectory و DB مستقل.
- آزمون multisite فقط در صورت پشتیبانی اعلام‌شده.
- dependency matrix و environment manifest.
- ثبت evidence قابل بازبینی.
**گیت:** هر ادعای supported به آزمون واقعی متصل باشد.

### فاز 9 — Release readiness
- security review مستقل از نویسنده تغییر.
- regression suite و CI روی HEAD نهایی.
- PHP compatibility matrix.
- performance/memory/disk checks.
- docs/runbooks/upgrade/rollback.
- PR review و پذیرش انسانی.
**گیت:** تمام critical/high بسته شده، هیچ تست امنیتی قرمز نیست، PR همچنان Draft تا تأیید کاربر.

## بخش شش — ماتریس تست اجباری

| حوزه | سناریوهای حداقلی | نتیجه مورد انتظار |
|---|---|---|
| Storage | webroot نامعلوم، داخل webroot، symlink، parent symlink، permission denied | fail-closed |
| Identity | ID تصادفی، ID malformed، owner دیگر، site دیگر | رد دسترسی |
| Integrity | فایل دست‌کاری‌شده، metadata دست‌کاری‌شده، HMAC غلط، key version ناشناخته | رد |
| Lifecycle | staging، ready، expired، revoked، deleted، orphan | state transition معتبر |
| Concurrency | دو export همزمان، download هنگام cleanup، duplicate slug | بدون overwrite/race |
| Exporter | ZipArchive open/add/close failure، manifest invalid، فایل مفقود | cleanup و عدم artifact ready |
| HTTP | anonymous، subscriber، admin بدون nonce، admin مجاز، IDOR | status درست و بدون افشای مسیر |
| Archive | Zip Slip، symlink، special file، duplicate، bomb، ratio، oversized | reject |
| Installer | مقصد symlink، WP_PLUGIN_DIR unavailable، disk-full، partial extraction | rollback/fail-closed |
| Backup | overwrite، crash، restore تکراری، snapshot tamper | integrity و idempotency |
| Portability | دو سایت مستقل، دامنه جدید، subdirectory، HTTPS، DB مستقل | import موفق یا limitation مستند |

## بخش هفت — سیاست UX/UI

- هیچ مسیر فیزیکی یا جزئیات filesystem به کاربر نمایش داده نشود.
- وضعیت storage به زبان روشن: آماده، پیکربندی لازم، غیرقابل استفاده.
- خطاها actionable باشند؛ علت امنیتی حساس لو نرود.
- export در حال پردازش، موفق، منقضی، لغوشده و شکست‌خورده state واضح داشته باشد.
- دانلود فقط از کنترل قابل مجوز انجام شود.
- focus، keyboard، contrast، RTL، responsive و screen reader بررسی شوند.
- از confirmation برای overwrite/rollback و نمایش اثر عملیات استفاده شود.
- در حالت storage unavailable قابلیت export نباید وانمود به موفقیت کند.

## بخش هشت — امنیت، حریم خصوصی و عملیات

- capabilityها اصل حداقل دسترسی را رعایت کنند.
- nonce به‌عنوان CSRF control است، نه جایگزین authorization.
- اطلاعات log حداقلی، redacted و بدون محتوا/secret/path باشد.
- lockها timeout و stale-lock recovery داشته باشند.
- cleanup batch-based و قابل dry-run باشد.
- retention configurable با حداقل/حداکثر منطقی و مستند باشد.
- backupها نیز مانند artifact اصلی محرمانه‌اند.
- مسیر ذخیره‌سازی باید در backup هاست و migration strategy لحاظ شود.
- در صورت انتقال site، secret/HMAC key management و artifact invalidation مشخص باشد.
- خطاهای disk-full، permission، missing extension و storage offline مدیریت شوند.

## بخش نه — Definition of Done کلان

این مأموریت فقط وقتی کامل است که:
1. caller/consumer inventory کامل و قابل بازبینی باشد.
2. هیچ exporterی ZIP را در uploads/public temp نسازد.
3. هیچ response عمومی path یا zip_url ندهد.
4. دانلود فقط با capability + nonce/auth + owner/site scope + expiry ممکن باشد.
5. metadata دارای HMAC معتبر و فایل دارای SHA-256 باشد.
6. cleanup، quota، retention و concurrency تست شده باشند.
7. installer هیچ archive entry خطرناکی را استخراج نکند.
8. backup و rollback خصوصی، integrity-checked و idempotent باشند.
9. manifest از PII/secret/demo leakage پاک باشد.
10. تست HTTP و runtime WordPress واقعی سبز باشد.
11. انتقال Site A به Site B با شواهد انجام شود.
12. CI روی commit نهایی سبز باشد.
13. docs، runbook، compatibility و محدودیت‌ها به‌روز باشند.
14. PR #21 همچنان Open/Draft/Unmerged بماند تا کاربر تصمیم بگیرد.

## بخش ده — پروتکل اجرای خودمختار در هر نوبت

در هر نوبت:
1. وضعیت زنده branch/PR/HEAD/workflows را بگیر.
2. آخرین task ناتمام را از این سند و implementation evidence تعیین کن.
3. فایل‌های مرتبط و callerها را دوباره بخوان.
4. قبل از کدنویسی، threat/compatibility review همان تغییر را انجام بده.
5. کوچک‌ترین vertical slice قابل تکمیل را انتخاب کن.
6. کد و تست و مستندات را با هم تغییر بده.
7. تست مناسب را اجرا کن؛ اگر ابزار اجرای محلی نداری، workflow را trigger کن یا تا اجرای خودکار منتظر بمان.
8. job logs و نتیجه دقیق commit را بررسی کن.
9. اگر شکست خورد، علت را رفع کن و دوباره اجرا کن.
10. گزارش فارسی شامل commit، فایل‌ها، تست‌های واقعاً اجراشده، نتایج و موانع بده.
11. کار بعدی را بدون تکرار برنامه‌ریزی از ابتدا ادامه بده.
12. تا وقتی گیت یک فاز پاس نشده، فاز بعد را به‌عنوان تکمیل‌شده اعلام نکن.

### قالب گزارش هر مرحله
- هدف و ریسک
- فایل‌های تغییرکرده
- تصمیم معماری و دلیل رد جایگزین‌ها
- تست‌های اجراشده و نتیجه دقیق
- commit SHA
- گیت‌های پاس/رد
- ریسک‌های باز
- گام بعدی واحد و مشخص

## بخش یازده — تصمیم نهایی معماری

راهکار منتخب: **Private-first artifact lifecycle با storage capability صریح، metadata امضاشده، exporter مستقیم به staging خصوصی، controller واحد مجوزدهی، installer مبتنی بر staging و promotion، backup/rollback خصوصی و evidence-based portability.**

راهکارهای مردود:
- ZIP در uploads + .htaccess یا index.php؛
- ZIP در uploads با نام تصادفی؛
- ساخت ZIP عمومی و انتقال بعدی به private؛
- zip_url یا zip_path در API؛
- slug به‌عنوان شناسه دانلود یا مجوز؛
- nonce بدون capability؛
- SHA-256 بدون حفاظت metadata؛
- chmod به‌عنوان تنها مرز امنیت؛
- fallback نصب PHP به uploads؛
- ادعای portability بدون Site A→B واقعی.

**فرمان اجرا:** این سند را به‌عنوان مگاپرامپت مادر در مخزن نگه دار و آن را به taskهای قابل تست تبدیل کن. ابتدا Baseline و storage vertical slice را کامل کن؛ سپس به ترتیب فازها ادامه بده. هیچ مرحله‌ای را با مستندسازی صرف تمام‌شده ندان. هر جا شواهد تازه با فرض‌های این سند تعارض داشت، کد و threat model را نقد کن، سند را نسخه‌گذاری و اصلاح کن و سپس اجرا را ادامه بده.
