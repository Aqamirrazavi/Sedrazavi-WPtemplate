# نقشه‌راه مادر اجرایی پروژه WP-Template
**نسخه:** 1.0.0  
**تاریخ مبنا:** 2026-12-29  
**شاخه هدف:** `feat/legal-firm-maximal-design-system`  
**وضعیت:** نقشه‌راه اجرایی؛ گیت‌های تکمیل بر اساس شواهد، نه ادعا

## 1. مقصد نهایی و تعریف موفقیت

پروژه زمانی پایان‌یافته و قابل تحویل تجاری است که محصولات منتخب آن به‌صورت مستقل نصب و اجرا شوند، روی چند محیط واقعی وردپرس قابل انتقال باشند، داده و فایل و تنظیمات مشتریان را جدا نگه دارند، ارتقا و بازگشت نسخه داشته باشند، و برای امنیت، دسترس‌پذیری، کارایی، UX/UI و سازگاری شواهد آزمون ارائه کنند.

«تمام‌شدن» به معنی صفر بودن همه باگ‌های ممکن نیست؛ یعنی دامنه انتشار مشخص، ریسک‌های بحرانی بسته، گیت‌های پذیرش پاس، محدودیت‌ها مستند و بسته انتشار قابل بازتولید باشد.

## 2. استراتژی کلان

1. **کاهش ریسک پیش از توسعه قابلیت:** ابتدا امنیت، داده، بسته‌بندی، نصب و انتقال؛ سپس گسترش قابلیت‌ها.
2. **مالکیت یگانه هر دامنه:** برای هر نوع داده، CPT، API، capability و service یک مالک canonical تعیین می‌شود؛ سازگاری legacy فقط از طریق adapter/migration نسخه‌دار.
3. **Vertical Slice به‌جای توسعه پراکنده:** هر قابلیت از UI تا ذخیره‌سازی، مجوز، API، تست و مستندات به‌صورت کامل تحویل می‌شود.
4. **Fail-closed:** در ابهام مسیر ذخیره‌سازی، مجوز، dependency یا integrity، عملیات متوقف شود؛ نه اینکه به مسیر عمومی یا ناامن fallback کند.
5. **قابل‌حمل بودن با آزمون اثبات می‌شود:** برچسب یا مقدار boolean جای ماتریس تست را نمی‌گیرد.
6. **توسعه تکرارپذیر:** CI، محیط‌های تمیز، fixtureهای بی‌خطر، build قابل بازتولید، checksum و release artifact.
7. **UX/UI مبتنی بر سیستم طراحی:** design token، الگوهای تعاملی، RTL/LTR، responsive، accessibility و performance budget در سطح سیستم.
8. **انتشار مرحله‌ای:** Alpha داخلی، Beta چندمحیطی، Release Candidate و سپس انتشار؛ هر مرحله گیت مستقل دارد.

## 3. تاکتیک‌ها و تکنیک‌های اجرایی

- **Discovery:** inventory کد، مسیرهای اجرا، مصرف‌کنندگان API، CPTها، optionها، فایل‌ها و وابستگی‌ها.
- **Threat modeling:** شناسایی دارایی، مرز اعتماد، مهاجم، مسیر حمله و کنترل جبرانی؛ تمرکز بر IDOR، CSRF، SSRF، ZIP Slip، arbitrary file write، privilege escalation و disclosure.
- **ADR:** ثبت تصمیم‌های معماری مهم و دلیل انتخاب و گزینه‌های ردشده.
- **Contract-first:** تعریف schema، نسخه، capability، dependency و خطا پیش از اتصال UI.
- **Test pyramid:** unit، integration با WordPress واقعی، HTTP/E2E، browser/manual و portability tests.
- **Mutation/negative testing:** آزمون نقش‌های غیرمجاز، شناسه دستکاری‌شده، nonce معتبر با مجوز نامعتبر، فایل دستکاری‌شده و ورودی خراب.
- **Migration discipline:** dry-run، backup، checksum، ledger، idempotency، copy-first و rollback.
- **Observability:** log ساختاریافته و redacted، correlation ID، health checks و گزارش خطا بدون داده محرمانه.
- **UX research/heuristics:** task flow، cognitive load، consistency، empty/error/success states، keyboard navigation و screen-reader semantics.
- **Release engineering:** SBOM در صورت امکان، نسخه‌بندی معنایی، changelog، license، checksum و artifact manifest.

## 4. وضعیت فعلی و موقعیت دقیق

### وضعیت مخزن
- PR #21 باز، Draft و ادغام‌نشده است.
- Head ثبت‌شده در بررسی فعلی: `768aba33360cabcd10d7109fc298a478d94666`.
- سیاست حفظ PR به‌صورت Draft و بدون merge پابرجاست.
- اسناد برنامه هشت‌محوره، crosswalk و استاندارد توزیع چندمشتری در مخزن موجودند.

### واقعیت‌های فنی تأییدشده در بررسی کد
- Exporter در دو مسیر export، ZIP را زیر `wp_upload_dir()['basedir']/uas-standalone-packages/` می‌سازد و `zip_url` مستقیم بر پایه `baseurl` می‌دهد.
- Installer در صورت غیرقابل‌نوشتن بودن `WP_PLUGIN_DIR`، هشدار می‌دهد و در مسیر `uploads/uas-standalone-packages/installed/` استخراج می‌کند.
- Preflight نیز fallback نصب در uploads را به‌عنوان warning گزارش می‌کند.
- Registry برای بسته‌های مختلف `portable => true` دارد، بدون اینکه این مقدار به‌تنهایی شواهد آزمون انتقال باشد.
- در PR، اختلاف دو مدل پرونده `sedrazavi_case` و `sr_legal_case` و نیاز به مهاجرت برگشت‌پذیر مستند شده است.
- ممیزی دامنه پرونده و پیوست‌ها وجود دارد، اما audit فقط‌خواندنی است و مهاجرت/خصوصی‌سازی داده‌های legacy را انجام نمی‌دهد.

### مرز شواهد
- بررسی source انجام شده؛ دسترسی مستقیم anonymous/authorized به ZIP در هاست واقعی و رفتار واقعی Apache/Nginx/LiteSpeed هنوز اثبات نشده است.
- CI موفق قدیمی برای headهای قبلی، اثبات تست commit فعلی نیست. برای هر تغییر جدید باید run همان commit بررسی شود.
- نصب و انتقال واقعی Site A به Site B با دو دامنه، دو دیتابیس و محیط مستقل هنوز تأیید نشده است.
- بنابراین وضعیت کلی پروژه «در حال توسعه و سخت‌سازی» است، نه Release Ready.

## 5. نقشه‌راه اجرایی از اکنون تا انتشار

### فاز 0 — کنترل مبنا و حاکمیت تغییرات
**هدف:** جلوگیری از تغییر روی مبنای اشتباه.
- ثبت head، branch، PR، وضعیت CI و فهرست تغییرات.
- تعیین مالک هر ماژول و dependency graph.
- تعریف severity و سیاست توقف انتشار.
- نگهداری PR #21 به‌صورت Draft.
**پذیرش:** snapshot قابل ردیابی و همه تغییرات روی شاخه مشخص؛ بدون merge ناخواسته.

### فاز 1 — امنیت بسته‌بندی، Export و Install (اولویت فوری)
**هدف:** حذف مسیرهای عمومی و fallback ناامن.
1. trace کامل همه callerهای exporter، REST/AJAX/admin UI و مصرف‌کنندگان `zip_url`.
2. طراحی storage خصوصی خارج document root؛ تشخیص قابل‌اعتماد webroot و رد مسیرهای نامطمئن.
3. ساخت download controller با capability، nonce/مجوز مناسب، مالکیت artifact، انقضا و پاسخ‌های 401/403/404؛ عدم افشای مسیر فیزیکی.
4. جایگزینی `zip_url` عمومی با شناسه artifact یا URL کنترل‌شده؛ سازگاری امن برای callerهای قدیمی.
5. حذف fallback نصب/استخراج PHP در uploads عمومی؛ در نبود `WP_PLUGIN_DIR` امن و writable، fail closed با راهنمای نصب دستی.
6. انتقال backupهای نصب به storage خصوصی؛ جلوگیری از قرارگیری کد PHP در uploads.
7. کنترل ZIP Slip، symlink، path traversal، archive bomb، فایل‌های غیرمجاز، checksum و atomic write.
8. تست anonymous، کاربر بدون capability، مدیر مجاز، artifact منقضی/حذف‌شده، مسیر غیرقابل‌نوشتن و webroot ناشناخته.
**پذیرش:** هیچ ZIP یا PHP قابل‌اجرا در uploads عمومی نوشته نشود؛ تست دسترسی منفی و مثبت در HTTP پاس شود.

### فاز 2 — Manifest و جداسازی داده دمو از محصول
- trace مصرف manifest در exporter، installer، validator، registry و runtime.
- تعریف schema نسخه‌دار عمومی با فیلدهای مجاز و اعتبارسنجی سخت.
- انتقال اطلاعات دفتر حقوقی/مشتری نمونه به demo fixture اختیاری و خارج از build عمومی.
- پاک‌سازی metadata و فایل‌های نمونه از artifact.
- تست اسکن secret/PII و مقایسه manifest قبل و بعد از export/import.
**پذیرش:** بسته عمومی فاقد هویت، تماس، نشانی یا محتوای اختصاصی نمونه باشد؛ fixture دمو فقط با انتخاب آگاهانه وارد شود.

### فاز 3 — اثبات قابلیت حمل و قرارداد محصول
- جایگزینی ادعای `portable=true` با وضعیت‌های `unverified`, `verified`, `blocked` و مرجع شواهد.
- ثبت ماتریس نسخه PHP/WordPress/Elementor، افزونه‌های لازم، multisite، مسیر زیرپوشه، HTTPS، فایل‌سیستم و محدودیت هاست.
- build deterministic و checksum برای همه artifactها.
- ساخت بسته مستقل و نصب روی دو سایت با دامنه و دیتابیس متفاوت.
- آزمون export/import، backup/restore، upgrade/rollback و uninstall retention.
- آزمون جداسازی داده دو مشتری؛ multisite فقط پس از اثبات tenant isolation.
**پذیرش:** فقط ترکیب‌های واقعاً آزموده‌شده verified شوند؛ هیچ دامنه/مسیر/secret محیط توسعه در بسته نماند.

### فاز 4 — یکپارچه‌سازی دامنه حقوقی و مهاجرت داده
- inventory تمام CPTها، postmeta، options، attachments، REST routes، cron و consumers.
- تعیین canonical case CPT و canonical metadata/capability contract با ADR.
- ساخت adapter برای سازگاری موقت؛ حذف duplicate ownership پس از migration.
- migration نسخه‌دار، dry-run، ledger، backup، checksum، idempotent و rollback.
- خصوصی‌سازی پیوست‌های قدیمی، quarantine و کنترل دسترسی download.
- تست ضد IDOR برای تمام routeها و queryهای فهرست/جست‌وجو/REST/export.
**پذیرش:** یک مالک داده، گزارش مهاجرت کامل، هیچ رکورد یا فایل گم‌شده و rollback آزموده‌شده.

### فاز 5 — هسته محصول و تجربه توسعه‌دهنده
- تعریف plugin/theme boundaries، service container، hooks/events و API contracts.
- جداسازی domain، application، infrastructure و presentation.
- تنظیمات، capabilities، uninstall policy و data retention استاندارد.
- مستندات توسعه‌دهنده، نمونه کد، error codes و backward compatibility.
- تست PHP support matrix و WordPress/Elementor compatibility.
**پذیرش:** ماژول‌ها بدون وابستگی پنهان به theme یا مسیر محیط توسعه نصب و فعال شوند.

### فاز 6 — Golden Slice و تجربه کاربری
- انتخاب یک مسیر واقعی انتها‌به‌انتها (برای محصول حقوقی: درخواست مشاوره تا پرونده و سند؛ برای افزونه عمومی: نصب تا افزودن یک ویجت/بلوک).
- طراحی task flow و wireframe، سپس UI نهایی.
- design tokens، typography، spacing، colors، states، component variants.
- RTL/LTR، موبایل/تبلت/دسکتاپ، keyboard، focus، contrast و screen reader.
- empty/loading/error/success states و پیام‌های قابل فهم.
- سنجش Core Web Vitals و حجم assetها.
**پذیرش:** مسیر منتخب با تست کاربر/مرورگر، accessibility و performance budget تأیید شود.

### فاز 7 — تکمیل پرتال‌ها و workflowهای حقوقی
- نقش‌ها و داشبوردهای موکل، وکیل، دستیار و مدیر.
- intake و مدیریت درخواست‌ها؛ رزرو با جلوگیری از double booking.
- conflict check و گردش‌کار تأیید.
- پیام‌رسانی/اعلان‌ها با provider abstraction و secrets per-site.
- ODR و workflowهای پرونده با audit trail و سیاست retention.
**پذیرش:** هر جریان با سناریوهای مثبت/منفی، مجوز، ثبت رویداد و بازیابی آزموده شود.

### فاز 8 — کاتالوگ ۵۷ صفحه و کتابخانه اجزا
- inventory صفحه‌ها و دسته‌بندی براساس persona و journey.
- تعریف schema و محتوای هر صفحه، نه فقط تعداد فایل.
- تطبیق ویجت‌ها و بلوک‌ها با Registry؛ شناسایی duplicate و missing.
- ساخت templateهای واقعی responsive و accessible.
- import/export، dependency scan و rendering tests.
**پذیرش:** شمارش ۵۷ صفحه با شناسه، هدف، محتوا، component map و تست هر صفحه مستند باشد.

### فاز 9 — مالی و عملیات حساس
- ledger دوطرفه و immutable event history.
- تفکیک trust/client funds از operating funds.
- reconciliation، idempotency و کنترل تکرار تراکنش.
- تقسیم حق‌الوکاله، invoice و گزارش‌گیری.
- OTP و احراز هویت با rate limit، expiry و replay protection.
- audit chain و دسترسی حداقلی.
**پذیرش:** تست‌های invariant مالی، تکرار، rollback و عدم دسترسی غیرمجاز پاس شوند؛ بررسی حقوقی/حسابداری لازم مستند باشد.

### فاز 10 — کیفیت سراسری، امنیت و کارایی
- PHP lint/static analysis، unit/integration/E2E.
- dependency vulnerability scan و SBOM.
- accessibility audit و تست دستی با صفحه‌خوان.
- performance budgets و load tests.
- security review و penetration test مجاز.
- browser matrix و نسخه‌های پشتیبانی‌شده.
**پذیرش:** هیچ finding بحرانی/بالا بدون پذیرش ریسک رسمی باز نماند؛ تست‌ها روی head نهایی سبز باشند.

### فاز 11 — بسته‌بندی و انتشار
- نسخه‌بندی SemVer، changelog، license، readme و upgrade notes.
- ساخت ZIP مستقل هر محصول و checksum.
- تست نصب تمیز، ارتقا از نسخه قبلی، rollback، backup/restore و uninstall.
- انتشار RC و جمع‌آوری بازخورد.
- انتشار نهایی پس از تأیید همه گیت‌ها.
**پذیرش:** artifact قابل نصب، تکرارپذیر و دارای ماتریس پشتیبانی و شواهد انتشار باشد.

### فاز 12 — عملیات پس از انتشار
- مانیتورینگ خطا و امنیت با حداقل‌سازی داده.
- سیاست patch و پاسخ به آسیب‌پذیری.
- پشتیبانی، migration و compatibility policy.
- نسخه‌های نگهداری و چرخه deprecation.
**پذیرش:** runbook عملیاتی، مسئولیت‌ها و زمان‌بندی patch مشخص باشد.

## 6. اولویت‌بندی و ترتیب وابستگی

ترتیب غیرقابل‌جابجایی برای گیت‌های پرریسک:
1. امنیت Export/Install و storage.
2. Manifest و حذف داده نمونه.
3. اثبات portability و جداسازی مشتری.
4. canonical domain و migration پرونده‌ها.
5. Golden Slice و معماری قابل توسعه.
6. گسترش UX/UI و صفحات/ویجت‌ها.
7. workflowهای حقوقی و مالی.
8. release hardening و انتشار.

کارهای مستقل مستندسازی، inventory و تست می‌توانند موازی پیش بروند؛ اما توسعه قابلیت وابسته به داده/مجوز تا تثبیت قرارداد مربوطه شروع نمی‌شود.

## 7. Definition of Done مشترک برای هر قابلیت

هر قابلیت باید تمام موارد زیر را داشته باشد:
- مسئله و persona و acceptance criteria مشخص.
- مالک داده/API/capability و قرارداد نسخه‌دار.
- کنترل مجوز سمت سرور و تست منفی.
- اعتبارسنجی ورودی و خروجی امن.
- رفتار قابل فهم در حالت خطا و خالی.
- تست خودکار متناسب با ریسک.
- RTL/LTR و responsive در صورت UI.
- عدم نشت secret/PII و جداسازی داده مشتری.
- مستند نصب، تنظیم، ارتقا و حذف.
- evidence link به commit و CI run.
- محدودیت‌های باقی‌مانده و ریسک پذیرفته‌شده.

## 8. داشبورد وضعیت در تاریخ مبنا

| حوزه | وضعیت فعلی | گام بعدی |
|---|---|---|
| PR و کنترل تغییر | Draft/Open؛ head ثبت شده | حفظ Draft و ردیابی CI جدید |
| Export ZIP | ریسک مسیر uploads عمومی در source تأیید شد | trace callerها و private artifact storage |
| Installer | fallback به uploads در source تأیید شد | حذف fallback و fail-closed |
| Manifest/demo data | ریسک آمیختگی شناسایی شده؛ مصرف کامل نیازمند trace | schema/fixture separation |
| Portability | ادعای boolean در registry موجود | status شواهددار و matrix |
| Legal case domain | دو CPT و دو مدل مالکیت وجود دارد | inventory و ADR canonical |
| Legacy attachments | audit خواندنی وجود دارد | migration خصوصی‌سازی برگشت‌پذیر |
| Golden Slice | هنوز تأیید نشده | انتخاب و اجرای E2E |
| UX/UI کامل | بخشی از theme و design system موجود؛ audit نهایی باز | معیارها و آزمون‌های جامع |
| ۵۷ صفحه | تکمیل/تأیید نهایی نشده | inventory صفحه‌به‌صفحه |
| مالی و trust accounting | تکمیل/تأیید نشده | مدل ledger و invariants |
| Site A→B | اثبات واقعی موجود نیست | دو محیط مستقل و انتقال |
| Release | آماده انتشار نیست | عبور از تمام گیت‌ها |

## 9. برنامه‌های خردشده و گزارش اجرای جاری

برنامه مادر با اسناد اجرایی خردشده تکمیل می‌شود:
- `docs/SECURE_PACKAGING_WORK_BREAKDOWN_2026-12-29.md`: بسته‌های کاری امنیت Export/Download/Install/Backup/Manifest/Portability، وابستگی‌ها و تست‌های هرکدام.

### اجرای جاری روی شاخه فعال
- fallback نصب کد اجرایی در uploads عمومی حذف شده است.
- نصب بدون WP_PLUGIN_DIR قابل‌نوشتن اکنون fail-closed است.
- مقصد صریح خارج از WP_PLUGIN_DIR رد می‌شود؛ مسیر دارای `..` و symlink مقصد نیز رد می‌شود.
- overwrite بسته موجود تا آماده‌شدن backup خصوصی مسدود شده است.
- تست رگرسیون استاتیک در `scripts/test-portability-lifecycle.cjs` اضافه شده است.

**محدودیت‌های باز:** Exporter هنوز ZIP را در uploads عمومی می‌سازد و zip_url عمومی تولید می‌کند؛ custom bundle download هنوز بر اساس slug و مسیر uploads کار می‌کند؛ storage خصوصی، download controller امن و backup خصوصی هنوز پیاده نشده‌اند. بنابراین فاز امنیت بسته‌بندی ناقص و انتشار همچنان مسدود است.

## 9. روش گزارش پیشرفت

در هر نوبت فقط این موارد گزارش می‌شود:
1. چه چیزی بررسی شد و روی کدام commit.
2. چه فایل‌هایی واقعاً تغییر کردند.
3. چه تستی اجرا شد و خروجی دقیق آن.
4. چه چیزی هنوز اجرا نشده یا نیازمند محیط واقعی است.
5. گام بعدی با معیار پذیرش مشخص.

**ممنوع:** ادعای امنیت کامل، portability، multisite، production-ready یا تست موفق بدون شواهد مربوط به همان commit و محیط.
