# برنامه جامع اجرایی هشت‌محوره SedRazavi Sovereign Legal OS
نسخه: 1.0
تاریخ تدوین: 2026-12-27
مخزن: Aqamirrazavi/Sedrazavi-WPtemplate
شاخه مبنا: feat/legal-firm-maximal-design-system
PR مبنا: #21 (Draft؛ ادغام‌نشده)
مبنای برنامه: الزامات محصول و اسناد v25/v31 موجود در مخزن، ممیزی تطبیقی V25، وضعیت کد و شواهد CI ثبت‌شده تا تاریخ فوق.

## 0. هدف، دامنه و قواعد حاکم

هدف، تکمیل یک سامانه حقوقی مستقل، قابل‌انتقال، امن و قابل‌ارائه به کارفرماست؛ نه صرفاً یک پوسته وردپرس. محصول باید از هسته داده و مجوزها تا تجربه کاربری، گردش‌کارهای دفتر حقوقی، بسته‌بندی و انتقال نصب‌شده قابل دفاع باشد.

### اصول غیرقابل مذاکره
1. امنیت و محرمانگی پرونده، اسناد و اطلاعات موکل بر قابلیت‌های نمایشی مقدم است.
2. یک مالکیت یگانه برای هر CPT، capability، REST route، schema و سرویس دامنه تعیین شود؛ ماژول‌های قدیمی صرفاً adapter یا مصرف‌کننده باشند.
3. Elementor و Gutenberg هر دو بومی باشند؛ شورت‌کد راهکار اصلی UI یا جایگزین ویجت/بلوک نیست.
4. پوسته مستقل باید در نبود افزونه‌های اختیاری graceful fallback داشته باشد؛ داده‌های حقوقی نباید به پوسته وابسته باشند.
5. هر قابلیت با قرارداد ورودی/خروجی، مجوز، خطا، ثبت رخداد، آزمون و مستندات تحویل شود.
6. هیچ وضعیت «تکمیل» بدون شواهد آزمون متناظر ثبت نشود. وضعیت‌های مجاز: IMPLEMENTED_STATIC، PARTIAL، NOT_IMPLEMENTED، NOT_RUN، VERIFIED.
7. مهاجرت داده باید تکرارپذیر، نسخه‌دار، قابل گزارش، قابل بازگشت و بدون حذف مخرب داده باشد.
8. secrets، اطلاعات موکل و محتوای پرونده در log، telemetry، export عمومی یا خطاهای REST افشا نشوند.

### دامنه خارج از فرض
اتصال به سرویس پیامکی/پرداخت واقعی، داده‌های واقعی پرونده، تأیید حقوقی محتوای تخصصی، دسترسی به هاست تولید و انتشار عمومی فقط با credentials/داده/مجوز واقعی قابل تأیید است. CI شبیه‌سازی‌شده جایگزین تست سرویس واقعی یا بررسی حقوقی انسانی نیست.

## 1. محور اول — امنیت پرونده، کنترل دسترسی و حفاظت اسناد (P0)

### هدف
ایجاد مرز امنیتی قابل اتکا در سطح object، query، REST، فایل، خروجی، جست‌وجو، cache و رابط مدیریت؛ با پیش‌فرض deny.

### دامنه اجرایی
- تثبیت CPT canonical پرونده `sr_legal_case` و تعریف دقیق مالک، موکل، وکیل مسئول، دستیار و مدیر پرونده.
- ممیزی ماتریس نقش‌ها و capabilities؛ حذف نقش‌های هم‌معنا/متعارض و نگاشت امن نقش‌های legacy.
- تست دسترسی مستقیم به شناسه پرونده (IDOR)، حدس شناسه، queryهای ترکیبی و پارامترهای دستکاری‌شده.
- بررسی WP_Query در حالت‌های suppress_filters=true، fields=ids، REST، admin list، revisions، comments، feeds، search، archive، sitemap و export.
- بررسی تمام REST routeها: permission_callback، اعتبارسنجی schema، حداقل داده برگشتی، عدم كشف وجود پرونده غیرمجاز، pagination و rate limiting.
- بررسی attachments: ارتباط سند با پرونده، authorization هنگام مشاهده/دانلود/thumbnail/REST، منع دسترسی مستقیم به فایل خصوصی، URL امضاشده/توکن کوتاه‌عمر در صورت نیاز.
- طراحی File Vault: ذخیره خارج از webroot یا storage خصوصی، نام‌گذاری غیرقابل حدس، MIME واقعی، محدودیت حجم، اسکن بدافزار در صورت فراهم بودن، checksum، retention، نسخه‌بندی و ثبت دانلود.
- جلوگیری از نشت از object cache، page cache، CDN، transient، search index، backup و debug log.
- ثبت audit event بدون ذخیره داده حساس غیرضروری.
- تعریف break-glass برای دسترسی اضطراری با مجوز محدود، ثبت دلیل و هشدار؛ نه bypass خاموش.

### خروجی‌ها
- ماتریس نقش × عملیات × منبع داده.
- فهرست کامل endpointها و قابلیت‌های حفاظتی هرکدام.
- File Vault contract و threat model.
- تست‌های رگرسیون برای anonymous، owner، assigned attorney، assistant، manager، administrator و کاربر نامرتبط.
- گزارش امنیتی شامل مسیرهای آزموده‌شده و موارد NOT_RUN.

### معیار پذیرش
- کاربر ناشناس و کاربر نامرتبط هیچ متادیتا/محتوای پرونده یا فایل را دریافت نکنند.
- همه مسیرهای خواندن/نوشتن/دانلود/export با مجوز object-level محافظت شوند.
- تست‌های IDOR و query bypass در CI واقعی WordPress pass شوند.
- هیچ route حساس بدون permission_callback معتبر وجود نداشته باشد.
- هیچ URL عمومی دائمی برای سند خصوصی وجود نداشته باشد.

## 2. محور دوم — معماری دامنه، مالکیت یگانه داده و مهاجرت (P0)

### هدف
جلوگیری از چندپارگی هسته حقوقی میان Legal Core، Companion، Addons و Elementor Suite.

### دامنه اجرایی
- تهیه inventory از CPTها، taxonomyها، post meta، options، user meta، roles، capabilities، REST routes، cron، hooks و سرویس‌های مشابه.
- تعریف Domain Ownership Registry: مالک یگانه هر موجودیت، schema version، API عمومی، consumerها و وضعیت legacy.
- تثبیت قرارداد canonical برای پرونده، خدمت، مشاوره، موکل، وکیل، سند، پرداخت، جلسه و تعارض منافع.
- تعیین مرز pluginها: Legal Core مالک داده/مجوزهای حقوقی؛ پوسته فقط presentation؛ Suite مالک widget/template tooling؛ Companion فقط integration/compatibility تا زمان انتقال مسئولیت‌های قدیمی.
- طراحی adapter برای داده‌های legacy و جلوگیری از نوشتن دوگانه.
- migration CLI/REST داخلی با dry-run، checksum، batch، lock، resume، گزارش خطا، idempotency و rollback.
- نسخه‌بندی schema و migration از نسخه‌های قبلی؛ حفظ شناسه‌ها و روابط.
- ثبت dependency graph و جلوگیری از فعال‌سازی ناقص یا ترتیب نامعتبر.

### خروجی‌ها
- registry یگانه دامنه و قراردادهای schema/API.
- نمودار وابستگی افزونه‌ها.
- migration plan و ابزارهای dry-run/apply/verify/rollback.
- گزارش duplicate ownership و فهرست حذف/تبدیل legacy پس از دوره سازگاری.

### معیار پذیرش
- برای هر CPT و capability فقط یک مالک ثبت و enforce شده باشد.
- مهاجرت روی دیتاست fixture از ابتدا تا انتها قابل تکرار و idempotent باشد.
- rollback و reconciliation گزارش‌پذیر باشند.
- خاموش بودن افزونه presentation موجب از دست رفتن داده نشود.

## 3. محور سوم — Golden Slice بومی Elementor + Gutenberg + Theme fallback و انتقال‌پذیری (P0/P1)

### هدف
اثبات یک مسیر کامل author → save → reopen → render → export/import روی نصب تمیز، پیش از توسعه انبوه.

### دامنه اجرایی
- انتخاب یک صفحه نمونه واقعی شامل هدر/ناوبری، Hero، خدمات حقوقی، پروفایل وکیل، FAQ، فرم مشاوره و CTA.
- پیاده‌سازی Elementor widgets بومی با controls، responsive settings، RTL، accessibility، editor preview، empty/error states و asset loading بهینه.
- پیاده‌سازی Gutenberg blocks/patterns بومی با attributes، Inspector controls، serialization پایدار، deprecations و dynamic rendering در صورت نیاز.
- طراحی قرارداد Design Tokens مشترک میان پوسته، Elementor و Gutenberg؛ نام‌گذاری و fallback tokenها.
- پشتیبانی از Elementor Free؛ قابلیت‌های Pro باید feature-detect و بدون fatal fallback شوند.
- تست theme fallback در نبود Elementor، نبود Legal Core و خاموش بودن Companion.
- تست RTL/LTR، موبایل/تبلت/دسکتاپ، keyboard، focus، contrast و reduced motion.
- بسته‌بندی template kit با manifest، version، dependency declaration و media mapping.
- انتقال واقعی Site A → Site B: export، نصب clean، import، resolve media/fonts, permalinks، options و dynamic data، سپس edit/save/reopen/render.

### خروجی‌ها
- یک Golden Slice مرجع و مستند.
- قرارداد Design Tokens و widget/block API.
- fixtures برای export/import و تست انتقال.
- گزارش portability شامل dependency و تفاوت محیطی.

### معیار پذیرش
- صفحه در Elementor و Gutenberg قابل ویرایش، ذخیره، بازگشایی و render باشد.
- هیچ shortcode dependency برای محتوای اصلی وجود نداشته باشد.
- Site B بدون دسترسی به Site A بتواند صفحه را با داده و رسانه صحیح بازسازی کند.
- fallback پوسته بدون fatal و بدون حذف داده کار کند.

## 4. محور چهارم — پرتال‌ها، گردش‌کار Intake، نوبت‌دهی و ODR (P1)

### هدف
تبدیل قابلیت‌های پراکنده به جریان‌های کاری عملیاتی برای موکل، وکیل، دستیار، مدیر و مدیر سیستم.

### دامنه اجرایی
- تعریف persona و permission matrix برای هر پرتال؛ تفکیک dashboard موکل، وکیل، دستیار، مدیر دفتر و مدیر سامانه.
- طراحی داشبورد بر اساس وظیفه: پرونده‌های مجاز، مهلت‌ها، اسناد، پیام‌ها، جلسات، وظایف و اعلان‌ها.
- ساخت Intake pipeline: دریافت درخواست، بررسی تعارض منافع، احراز هویت/تماس، triage، تخصیص مسئول، پذیرش/رد و تبدیل به پرونده.
- جلوگیری از ایجاد پرونده پیش از clearance تعارض منافع یا تعریف سیاست مجاز.
- نوبت‌دهی با availability، timezone، مدت جلسه، ظرفیت، buffer، تعطیلات، cancellation/reschedule، idempotency و جلوگیری از double booking.
- اعلان‌ها با queue، retry، deduplication، ترجیحات کاربر و کانال‌های قابل پیکربندی.
- ODR native: ایجاد dispute، طرفین، mediator/arbitrator، تبادل مستندات، جلسات، تصمیم، اعتراض و audit trail؛ بدون اتکا به shortcode renderer.
- ثبت SLA و وضعیت‌های قابل گزارش، نه فقط نمایش badge.

### خروجی‌ها
- نقشه سفر هر persona و state machine گردش‌کار.
- داشبوردهای role-aware.
- Intake/appointment service و تست concurrency.
- ODR native blocks/widgets و صفحات.
- مستندات عملیات و اعلان‌ها.

### معیار پذیرش
- هر نقش فقط وظایف و داده‌های مجاز خود را ببیند.
- درخواست intake تا تصمیم و ارجاع قابل ردیابی باشد.
- آزمون هم‌زمانی رزرو مانع double booking شود.
- عملیات ODR با ثبت audit و کنترل دسترسی انجام شود.

## 5. محور پنجم — کاتالوگ خدمات و محتوای حقوقی ۵۷گانه، SEO و اعتماد (P1)

### هدف
تکمیل ساختار محتوایی تخصص‌های حقوقی بدون تولید محتوای ساختگی یا ادعای مشاوره حقوقی بی‌منبع.

### دامنه اجرایی
- استخراج دقیق فهرست ۵۷ صفحه/موضوع از مشخصات مرجع و ثبت آن در content inventory.
- نگاشت هر موضوع به taxonomy، خدمت canonical، قالب صفحه، پرسش‌های متداول، CTA و روابط داخلی.
- طراحی الگوی صفحه تخصصی: دامنه خدمت، شرایط پذیرش، مراحل، مدارک مورد نیاز، ریسک‌ها، پرسش‌ها، زمان پاسخ‌گویی و disclaimer.
- ایجاد workflow بازبینی حقوقی: نویسنده، بازبین متخصص، تاریخ بررسی، منابع، نسخه و تاریخ بازنگری.
- جلوگیری از ادعاهای قطعی درباره نتیجه پرونده، تضمین رأی یا نرخ موفقیت بدون سند.
- SEO metadata، canonical، breadcrumbs، sitemap policy، Open Graph و structured data مناسب مانند LegalService/Attorney/FAQ در صورت انطباق واقعی.
- بررسی duplicate/thin content، لینک داخلی، صفحات یتیم، indexability و multi-branch/local SEO.
- ایجاد صفحات نمونه و سپس تولید دسته‌ای با داده واقعی و تأیید متخصص.

### خروجی‌ها
- inventory کامل ۵۷ موضوع با status و owner.
- template و schema محتوای حقوقی.
- صفحات نمونه و فرآیند approval.
- گزارش فنی SEO و structured data.

### معیار پذیرش
- هر ۵۷ مورد ردیابی‌پذیر باشد؛ هیچ صفحه placeholder به‌عنوان محتوای نهایی شمرده نشود.
- صفحات حقوقی دارای reviewer و تاریخ بازنگری باشند.
- schema با محتوای قابل مشاهده تطابق داشته باشد.
- صفحات تکراری یا بی‌منبع index نشوند.

## 6. محور ششم — تکمیل ۳۶ ویجت، ۲۹ قالب و سیستم طراحی (P1)

### هدف
تبدیل شمارش‌های تاریخی به کاتالوگ واقعی، یکتا، قابل نگهداری و قابل آزمون.

### دامنه اجرایی
- inventory واقعی کلاس‌های Widget_Base، blockها، template JSONها، popupها و dynamic tags.
- تعیین canonical ID، مالک، category، dependency، version، controls، renderer، assets و وضعیت هر کامپوننت.
- رفع duplicate و aliasها؛ شمارش بر اساس Registry، نه تعداد فایل یا نام کلاس.
- تعریف design system شامل tokens، typography scale، spacing, layout, radii, elevation, motion، states و breakpoints.
- استاندارد widget UX: labels، defaults، responsive controls، empty states، validation، editor preview، accessibility و localization.
- استاندارد template: manifest، required plugins، fonts/media mapping، global styles، dynamic tags، import validation و rollback.
- lazy loading و conditional assets؛ عدم تحميل JS/CSS غيرضروری.
- visual regression screenshots و fixtures برای هر widget/template.
- مستندسازی نمونه استفاده، محدودیت‌ها و migration deprecation.

### خروجی‌ها
- Widget/Block/Template Registry.
- کاتالوگ deduplicated با وضعیت VERIFIED/PARTIAL.
- سیستم طراحی مستند و پیاده‌سازی‌شده.
- تست‌های render و import برای همه اقلام قابل پشتیبانی.

### معیار پذیرش
- اعداد ۳۶ ویجت و ۲۹ قالب فقط پس از تطبیق Registry تأیید شوند.
- هر قلم دارای owner، schema و test باشد.
- همه قالب‌ها روی نصب تمیز import و render شوند یا علت عدم پشتیبانی مستند باشد.
- هیچ asset غیرضروری در صفحات بدون آن ویجت بارگذاری نشود.

## 7. محور هفتم — امور مالی، تعارض منافع، اسناد و زنجیره حسابرسی (P0/P1)

### هدف
تکمیل لایه‌های حساس کسب‌وکار حقوقی با کنترل‌های مالی و audit قابل بازبینی.

### دامنه اجرایی
- Conflict Check: جست‌وجوی نام اشخاص/شرکت‌ها/وابستگان با normalization، alias، fuzzy matching کنترل‌شده، نتیجه احتمالی و تصمیم انسانی.
- جلوگیری از افشای جزئیات پرونده‌های موجود در پاسخ conflict check؛ خروجی حداقلی و محرمانه.
- ثبت تصمیم clearance/decline، مسئول، زمان، دلیل کدگذاری‌شده و امکان override محدود و audited.
- تفکیک Trust Account از Operating Account در سطح ledger، account mapping، authorization و reconciliation.
- ثبت صورتحساب، پرداخت، refund، retainer، هزینه، تخصیص و مانده؛ ممنوعیت محاسبه موجودی صرفاً از روی UI.
- ledger دوطرفه یا مدل حسابداری قابل reconcile؛ جلوگیری از update مخرب تراکنش ثبت‌شده و استفاده از reversal.
- قواعد تقسیم حق‌الوکاله و سهم شرکا با versioning، approval و گزارش محاسبات.
- اتصال پرداخت/درگاه با webhook signature، idempotency، reconciliation و عدم اعتماد به redirect مرورگر.
- Audit chain: event schema، actor، timestamp معتبر، object reference، hash، chain integrity، retention و export قابل راستی‌آزمایی.
- کنترل دسترسی خزانه اسناد، watermark اختیاری، نسخه‌بندی، hash و retention.
- OTP/SMS با expiry، replay prevention، rate limits، delivery status و adapter؛ عدم ذخیره OTP خام.

### خروجی‌ها
- conflict-check service و ماتریس تصمیم.
- ledger و reconciliation report.
- قرارداد پرداخت و webhook.
- audit event schema و verification utility.
- File Vault تکمیل‌شده و سیاست retention.
- تست‌های abuse، replay، duplicate webhook و مالی.

### معیار پذیرش
- conflict check قبل از پذیرش پرونده قابل اعمال و قابل audit باشد.
- مانده مالی از ledger محاسبه و با statement reconcile شود.
- هیچ تراکنش ثبت‌شده‌ای بی‌ردپا ویرایش/حذف نشود.
- زنجیره audit تغییرات را قابل تشخیص کند؛ ادعای عدم‌انکار مطلق بدون timestamp/signature مستقل ممنوع است.
- OTP و webhook در برابر replay و تکرار محافظت شوند.

## 8. محور هشتم — محصول‌سازی، کیفیت، دسترس‌پذیری، بسته‌بندی و انتشار (P0/P1)

### هدف
تحویل محصولی نصب‌پذیر، قابل پشتیبانی، قابل ارتقا، مستند و قابل انتقال به محیط کارفرما.

### دامنه اجرایی
- CI تفکیک‌شده: PHP lint/static, JS/TS, unit, integration, WordPress runtime, Elementor runtime, Gutenberg, packaging, security scan و portability E2E.
- ماتریس پشتیبانی نسخه PHP/WordPress/Elementor و dependencyها؛ حداقل نسخه واقعی و tested.
- تست فعال‌سازی/غیرفعال‌سازی، ارتقا، rollback، uninstall policy و حفظ داده.
- تست پاک‌سازی cache و object cache، permalinks، multisite در صورت پشتیبانی، و PHP error log.
- accessibility: keyboard, focus order, labels, contrast, screen reader semantics, reduced motion و RTL.
- performance budgets: تعداد درخواست‌ها، حجم CSS/JS، query count، TTFB/LCP و asset loading؛ اندازه‌گیری در محیط ثابت.
- hardening: nonce، capability، sanitization، escaping، SQL prepare، SSRF/CSRF/XSS، upload validation، secrets scan و dependency audit.
- packaging: ZIP canonical، manifest، checksums، release notes، SBOM در صورت امکان و install/upgrade verification.
- diagnostics: Site Health، log redaction، correlation ID و export diagnostics بدون داده حساس.
- مستندات نصب، راه‌اندازی، backup/restore، migration، نقش‌ها، عملیات روزانه، troubleshooting و disaster recovery.
- تعریف release gates و سیاست semver/deprecation.

### خروجی‌ها
- CI pipeline با jobهای مستقل و statusهای قابل تفسیر.
- بسته‌های canonical و checksum.
- تست نصب/ارتقا/انتقال.
- مستندات admin/operator/developer.
- گزارش accessibility/performance/security و release checklist.

### معیار پذیرش
- بسته نهایی روی WordPress تمیز نصب و فعال شود.
- smoke test و runtime E2E روی commit دقیق release pass شوند.
- artifact checksum تأیید شود.
- هیچ fatal/uncaught error در سناریوهای پشتیبانی‌شده وجود نداشته باشد.
- release gateهای امنیتی و portability سبز باشند یا استثنا با ریسک و تأیید ثبت شود.

## 9. ترتیب اجرا و وابستگی‌ها

1. محور ۱ امنیت پرونده و اسناد — ابتدا، چون هر توسعه بعدی روی داده محرمانه سوار می‌شود.
2. محور ۲ معماری و مالکیت یگانه — هم‌زمان با محور ۱ در حد inventory، سپس تثبیت قبل از توسعه دامنه‌ای.
3. محور ۳ Golden Slice و انتقال‌پذیری — اثبات معماری و قرارداد UI پیش از توسعه انبوه.
4. محور ۷ تعارض منافع/اسناد/مالی — بخش‌های conflict و vault زودتر از پذیرش پرونده؛ ledger و پرداخت پس از تثبیت مدل دامنه.
5. محور ۴ پرتال‌ها و workflowها — پس از مجوزها و قراردادهای دامنه.
6. محور ۵ کاتالوگ حقوقی و SEO — پس از تثبیت taxonomy و الگوی صفحه.
7. محور ۶ ویجت‌ها و قالب‌ها — توسعه انبوه بر پایه Golden Slice و Registry.
8. محور ۸ محصول‌سازی و release — از ابتدا به‌صورت پیوسته؛ گیت نهایی پس از تکمیل محورهای دیگر.

### گیت‌های عبور
- Gate A: ACL، REST و فایل خصوصی بدون bypass شناخته‌شده.
- Gate B: مالکیت یگانه schema و migration قابل تکرار.
- Gate C: Golden Slice در دو ویرایشگر و انتقال Site A→B.
- Gate D: گردش‌کارهای حساس دارای state machine، permission و audit.
- Gate E: محتوای حقوقی دارای تأیید انسانی و SEO صحیح.
- Gate F: registry واقعی widgets/templates و render/import pass.
- Gate G: ledger، conflict check، vault و audit verification pass.
- Gate H: clean install، upgrade, package checksum, runtime و release evidence pass.

## 10. برنامه اجرایی مرحله‌ای

### فاز 0 — Baseline و رفع موانع CI
- ثبت commit مبنا، workflowها، نتایج و خطاهای دقیق.
- رفع خطای workflow مربوط به آزمون نصب/فعال‌سازی Legal Core در مسیر Clean WordPress + Elementor.
- اصلاح notice مربوط به نام CPTهای بیش از ۲۰ کاراکتر؛ فقط با تعیین نام canonical و migration/compatibility strategy، نه rename کور.
- تفکیک failure محصول از failure harness و اطمینان از اینکه تست واقعاً assertions را اجرا می‌کند.
- ثبت گزارش baseline و عدم پنهان‌کردن jobهای skipped.

### فاز 1 — P0 Security
- گسترش تست‌های access-control به REST/files/admin/search/export/cache.
- پیاده‌سازی حداقل حفاظت فایل خصوصی و ثبت audit.
- اجرای ماتریس role/object در WordPress runtime.

### فاز 2 — Domain Registry
- inventory و تعیین مالکیت یگانه.
- migration plan و تست idempotency/rollback.
- حذف مسیرهای نوشتن دوگانه پس از دوره سازگاری.

### فاز 3 — Golden Slice
- تکمیل Elementor/Gutenberg page slice و fallback.
- اجرای export/import Site A→B در دو نصب clean.

### فاز 4 — Workflowها و پنل‌ها
- intake، conflict gate، appointment concurrency، portal roles و ODR.

### فاز 5 — محتوا و کاتالوگ
- ثبت ۵۷ موضوع و تولید محتوا با workflow بازبینی.

### فاز 6 — Widget/Template factory
- registry، deduplication، توسعه و تست دسته‌ای.

### فاز 7 — Finance/Audit/Vault
- ledger، trust/operating separation، reconciliation، audit chain و OTP hardening.

### فاز 8 — Release readiness
- accessibility/performance/security/upgrade/portability gates، اسناد و بسته انتشار.

## 11. وضعیت شواهد CI در زمان تدوین

بر اساس commit شاخه PR #21 با SHA:
`713384985523ac28825b5f2b41eef860e5933a06`

- Standalone Legal Core WordPress runtime: SUCCESS؛ job `wordpress-runtime` و مراحل clean WordPress، اجرای تست ACL/CPT/block/activation و بررسی فعال ماندن پوسته/افزونه موفق گزارش شده‌اند.
- Legal theme and plugin PHP quality: SUCCESS.
- Build, Test & Package SedRazavi OS Suite: SUCCESS؛ build، package، regression، checksums و artifactها موفق.
- Productization Quality Gates: FAILURE در job «Clean WordPress and Elementor runtime». لاگ نشان می‌دهد:
  - assertion «legal service and consultation CPTs are registered» شکست خورده است.
  - اسکریپت آزمون سپس به دلیل فراخوانی متد ناموجود `WP_REST_Server::getדורך_route()` با fatal error متوقف شده است.
  - مراحل بعدی Elementor harness و widget/template runtime به علت شکست مرحله قبل skipped شده‌اند.
  - در لاگ، notice تکرارشونده درباره طول نام بعضی post typeها بیش از ۲۰ کاراکتر نیز دیده می‌شود.
- بنابراین موفقیت workflow مستقل Legal Core به معنای موفقیت کل Productization runtime نیست؛ تست‌های Elementor/widget/template در این اجرای شکست‌خورده تأیید نشده‌اند.

لینک شواهد:
- Runtime مستقل: https://github.com/Aqamirrazavi/Sedrazavi-WPtemplate/actions/runs/52003314543
- PHP quality: https://github.com/Aqamirrazavi/Sedrazavi-WPtemplate/actions/runs/52003314590
- Build/package: https://github.com/Aqamirrazavi/Sedrazavi-WPtemplate/actions/runs/52003314560
- Productization failure: https://github.com/Aqamirrazavi/Sedrazavi-WPtemplate/actions/runs/52003314641

## 12. روش گزارش پیشرفت و Definition of Done

برای هر قابلیت، این فیلدها باید در issue/PR یا ماتریس رهگیری ثبت شوند:
- شناسه requirement و منبع (v25/v31/امنیتی/عملیاتی)
- مالک فنی و ماژول canonical
- وضعیت قبل/بعد
- فایل‌ها و APIهای تغییرکرده
- مهاجرت و سازگاری عقب‌رو
- threat/risk و کنترل امنیتی
- تست‌ها، محیط و commit دقیق
- خروجی واقعی و لینک CI
- موارد خارج از پوشش و وضعیت NOT_RUN
- مستندات و روش rollback

Definition of Done هر آیتم:
1. کد با قراردادهای پروژه سازگار باشد.
2. مجوز و ورودی‌ها در سمت سرور validate شوند.
3. خروجی‌ها escape و داده حساس redact شوند.
4. تست منفی و مثبت داشته باشد.
5. runtime در محیط هدف آزموده شود، یا صریحاً NOT_RUN ثبت شود.
6. مستندات و migration/rollback به‌روز شوند.
7. هیچ ادعای VERIFIED بدون evidence قابل بازبینی ثبت نشود.

## 13. ریسک‌ها و تصمیم‌های باز
- اختلاف نام‌گذاری CPTهای legacy و canonical: نیازمند inventory و migration، نه حذف ناگهانی.
- تعداد ویجت‌ها/قالب‌ها: شمارش فایل/کلاس به‌تنهایی معیار محصول نیست.
- دسترسی فایل خصوصی: مسیر مستقیم uploads می‌تواند ACL وردپرس را دور بزند؛ باید storage policy واقعی انتخاب شود.
- حسابداری امانی و تقسیم حق‌الوکاله: نیازمند بررسی الزامات حقوقی/مالی حوزه قضایی هدف و تأیید متخصص.
- OTP/SMS و پرداخت: CI mock، deliverability و settlement واقعی را اثبات نمی‌کند.
- انتقال‌پذیری: تنها با نصب مستقل مقصد و بررسی خروجی اثبات می‌شود.
- محتوای ۵۷گانه: محتوای حقوقی نهایی نیازمند نویسنده/بازبین متخصص و منابع معتبر است.
- آزمون Clean WordPress + Elementor در اجرای مبنا شکست خورده؛ تا رفع و اجرای مجدد، این بخش NOT_RUN/FAILED باقی می‌ماند.

## 14. وضعیت نسخه برنامه
این سند baseline اجرایی است. هر تغییر در ترتیب، معماری، معیار پذیرش یا دامنه باید با تاریخ، دلیل، ریسک و commit مرتبط در همین سند یا changelog ثبت شود. PR #21 تا عبور از Gateهای امنیت، runtime، Elementor/Gutenberg و portability به‌صورت Draft و ادغام‌نشده باقی می‌ماند.


## 15. گزارش اجرای تکمیلی — 2026-12-27

### تغییرات پس از baseline
- اجرای مستقل WordPress Runtime روی commit `8b00cbdbe2a1c12a690d24b37ae5453dd8b662b4` موفق شد؛ WordPress 6.8، MySQL، PHP 8.2، پوسته مستقل، Legal Core و Elementor Free بارگذاری شدند.
- آزمون runtime مستقل موارد زیر را PASS گزارش کرد: ثبت CPT محرمانه، نقش‌های عملیاتی، object capability موکل و وکیل، جداسازی query، غیرفعال‌بودن enumeration ناشناس، ثبت بلوک Gutenberg، ثبت پنج ویجت Elementor و فعال‌ماندن پوسته/افزونه.
- PHP quality نیز روی همان commit موفق شد.
- در ممیزی تکمیلی ACL مشخص شد مالکیت صرفاً بر اساس post_author برای خواندن/ویرایش پرونده کافی نیست. fallback مربوط به author حذف شد تا دسترسی فقط از انتساب صریح موکل/وکیل/دستیار یا capability مدیریتی حاصل شود.
- آزمون runtime توسعه یافت تا نویسنده غیرمنتسب، CPT مشاوره خصوصی، نبودن CPTهای محرمانه در REST عمومی و queryهای any/broad بررسی شوند.
- این تغییرات در commitهای `fae4db49fde846b9f8f2333b55d546d48a374429`، `e0fc2d0cdcf55806ae453ef6a22801850127e574` و `3b514b3ee8b8a8d1c00a37fa8dcbe5e6a74206bb` اعمال شده‌اند.

### وضعیت فعلی محور اول
- VERIFIED: object-level case authorization و query isolation در سناریوهای پوشش‌داده‌شده توسط اجرای مستقل runtime.
- VERIFIED: ثبت پنج widget و بلوک بومی در runtime؛ این تأیید صرفاً registration است، نه render/visual/editor save-reopen.
- NOT_RUN: آزمون جدید denial برای author غیرمنتسب و queryهای broad پس از آخرین hardening؛ اجرای workflow جدید هنوز به‌عنوان شاهد این تغییرات در دسترس نیست.
- NOT_IMPLEMENTED/NOT_RUN: File Vault خارج از webroot، کنترل دانلود attachment، RESTهای سند، export، cache/CDN، backup و جست‌وجوی سراسری. وجود post type یا meta محرمانه جایگزین حفاظت فایل نیست.
- NOT_RUN: Productization Elementor full runtime؛ اجرای قبلی پیش از رسیدن به مراحل widget/template شکست خورده و مراحل بعدی skipped بودند.

### تصمیم اجرایی بعدی
1. اجرای مجدد clean WordPress runtime برای hardening جدید و افزودن تست‌های REST و author isolation.
2. ساخت File Vault واقعی با ذخیره خارج از webroot، metadata حداقلی، authorization مبتنی بر پرونده، دانلود کنترل‌شده و audit.
3. افزودن آزمون‌های REST، revisions، admin list، search، feeds و export.
4. تنها پس از عبور این گیت‌ها ورود به توسعه انبوه portal و UI.

هر موردی که هنوز آزمون جدید روی commit نهایی ندارد، VERIFIED محسوب نمی‌شود.


### پیاده‌سازی خزانه اسناد — در انتظار runtime
- کلاس مستقل `SRLC_Document_Vault` اضافه شد: `sedrazavi-legal-core/includes/class-document-vault.php`.
- فایل‌ها در مسیر خصوصی خارج از `ABSPATH` ذخیره می‌شوند؛ مسیر عمومی uploads استفاده نمی‌شود و در صورت قرارگرفتن مسیر storage داخل webroot، عملیات fail-closed است.
- نام ذخیره‌سازی تصادفی ۴۸ کاراکتری، مجوز فایل محدود، حداکثر حجم ۲۵ مگابایت، allowlist پسوند/MIME، SHA-256، زمان و کاربر بارگذار ثبت می‌شوند.
- بارگذاری از REST فقط برای کاربری مجاز به ویرایش همان پرونده است؛ دانلود از REST فقط برای کاربر دارای دسترسی object-level به پرونده متصل به سند مجاز است. پاسخ دانلود با no-store و nosniff stream می‌شود.
- حذف رکورد سند، فایل متناظر را پاک می‌کند؛ فایل هیچ URL عمومی دائمی ندارد.
- آزمون runtime توسعه یافت تا CPT خصوصی سند، routeهای بارگذاری/دانلود و منع دانلود توسط موکل نامرتبط را بررسی کند.
- این پیاده‌سازی هنوز VERIFIED نیست؛ workflowهای WordPress Runtime و PHP Quality روی commit `beb1b6c6c8d5f3fbeab7a00d02ba8c90cfaea865` در صف اجرا قرار گرفته‌اند. تست بارگذاری multipart واقعی، اسکن بدافزار، backup/restore، retention و سازگاری Nginx/Apache در محیط میزبانی هدف هنوز لازم است.


### نتیجه نخستین اجرای خزانه اسناد و اصلاح harness
- PHP Quality روی commit `beb1b6c6c8d5f3fbeab7a00d02ba8c90cfaea865` موفق شد؛ بنابراین فایل‌های PHP جدید از نظر syntax lint و آزمون‌های ایستای همان workflow عبور کردند.
- WordPress Runtime همان commit تا اجرای آزمون زنده پیش رفت و hardening جدید را تأیید کرد: author غیرمنتسب از دسترسی محروم شد؛ CPT و کلاس Vault خصوصی ثبت شدند؛ queryهای مالکیت و mixed query عبور کردند.
- اجرای runtime در assertion مربوط به فهرست پرونده‌های مدیر شکست خورد؛ علت، assertion قدیمی بود که انتظار دو fixture داشت، در حالی که تست جدید عمداً fixture سوم (نویسنده غیرمنتسب) را اضافه کرده بود. منطق محصول در این مرحله failure نشان نداد؛ انتظار تست به سه fixture اصلاح شد.
- پس از اصلاح assertion، اجرای مجدد روی commit جدید هنوز در شواهد در دسترس ثبت نشده است؛ بنابراین تست‌های بعدی مربوط به REST download و Elementor registration پس از افزودن Vault همچنان NOT_RUN هستند.
- وضعیت خزانه اسناد: IMPLEMENTED_STATIC؛ PHP lint موفق؛ runtime authorization suite نیازمند اجرای مجدد پس از اصلاح fixture count؛ multipart upload واقعی و download streaming هنوز به‌طور end-to-end آزموده نشده‌اند.


---

## الحاکمیت توزیع چندمشتری و چنددامنه (الزام سراسری همه محورها)

از commit مربوط به سند `docs/MULTI_CLIENT_DISTRIBUTION_PORTABILITY_STANDARD.md`، قابلیت تحویل مستقل به چندین کارفرما/مشتری روی دامنه‌ها و هاست‌های متفاوت، گیت پذیرش سراسری پروژه است و به یک محور منفرد محدود نیست.

- هیچ محصولی نباید به دامنه، URL، مسیر filesystem، شناسه دیتابیس، secret یا برند یک مشتری hard-code شود.
- محصولات باید به سه دسته Standalone، Capability Package و Solution Bundle تفکیک و برای هر دسته artifact و قرارداد وابستگی مستقل تعریف شود.
- هر نصب مشتری مرز مستقل داده، فایل، cache، تنظیمات، secrets، backup و مجوز است.
- نصب clean-room، نصب روی دو دامنه/هاست متفاوت، WordPress در زیرپوشه، تغییر HTTPS، export/import و آزمون Site A→Site B جزو Definition of Done است.
- پشتیبانی Multisite فقط پس از آزمون جداسازی داده و مجوز قابل ادعاست؛ در غیر این صورت باید محدودیت صریح اعلام شود.
- deactivate/uninstall نباید داده مشتری را بدون رضایت صریح حذف کند؛ migration باید dry-run، نسخه‌دار و قابل ممیزی باشد.
- نسخه‌بندی، checksum، build قابل بازتولید، dependency manifest و راهنمای rollback برای هر بسته تحویلی اجباری است.

**گیت بعدی اجرایی:** inventory و ممیزی کد محصولات موجود در برابر این استاندارد؛ سپس رفع hard-codeها و وابستگی‌های پنهان، تقویت بسته‌بندی و ساخت دو نصب آزمایشی مستقل برای آزمون انتقال. تا پیش از شواهد این گیت، ادعای سازگاری عمومی با همه هاست‌ها یا Multisite مجاز نیست.
