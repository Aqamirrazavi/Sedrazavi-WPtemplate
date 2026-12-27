# ممیزی تطبیقی Master Prompt v25 با مخزن و اجرای شکاف‌های اولویت‌دار
تاریخ ممیزی: 2026-12-26  
مبنای سند: `SedRazavi_Master_AI_Studio_Prompt_Spec_v25.md` (۳۳۴۸ خط)  
شاخه بررسی: `feat/legal-firm-maximal-design-system`  
قاعده وضعیت: وجود فایل یا کلاس به‌تنهایی به معنای قابلیت عملیاتی/تأییدشده نیست.

## 1. جمع‌بندی مدیریتی

سند v25، محصول را به‌عنوان یک Legal OS برای وکیل انفرادی و مؤسسه چندوکیله تعریف می‌کند؛ نه صرفاً وب‌سایت معرفی خدمات. در مخزن اجزای ارزشمندی وجود دارد، اما پراکندگی مالکیت میان `elementor-addon-suite`، `sedrazavi-addons`، `sedrazavi-companion`، `sedrazavi-designer-core` و `wordpress-theme` باعث شده قابلیت‌های مشابه چندبار و با قراردادهای داده متفاوت پیاده شوند.

**نتیجه مهم:** PR21 یک پوسته و افزونه حقوقی پایه و تعدادی ویجت بومی ایجاد می‌کند؛ اما به‌تنهایی تحقق v25 نیست. همچنین مخزن درختی شامل 31 کلاس ویجت بومی Elementor در Suite و 33 فایل قالب Elementor است؛ عدد 36 ویجت در v25 هنوز با ledger اجرایی و تست Editor اثبات نشده است. گزارش Phase 0 موجود نیز 31 ویجت و 33 قالب را ثبت می‌کند و وضعیت Editor/Runtime را NOT_RUN می‌داند.

## 2. ماتریس ردیابی الزامات v25

| دامنه سند | شواهد موجود در مخزن/PR21 | ارزیابی | کار باقیمانده |
|---|---|---|---|
| پوسته حقوقی مینیمال، RTL، responsive، تنظیمات برند | `standalone-themes/sedrazavi-legal-theme`، Customizer، طراحی صفحه نخست و صفحه خدمات در PR21 | پیاده‌سازی پایه؛ runtime تأییدنشده | تکمیل صفحات تخصصی، تست موبایل/RTL، دسترس‌پذیری و Elementor Canvas/Full Width |
| هسته مستقل حقوقی و CPT خدمات/پرونده/مشاوره | `sedrazavi-legal-core` | پایه موجود | مهاجرت/نگاشت داده‌های CPT قدیمی و تعیین مالکیت یگانه |
| شش نقش کاربری | `SRLC_Access_Control` پنج نقش عملیاتی + administrator؛ `class-role-manager.php` نیز نقش‌های قدیمی دارد | ناقص/دوگانه | ماتریس واحد شش‌نقشی، migration نقش‌ها و آزمون واقعی هر capability |
| امنیت پرونده و Anti-IDOR | CPT خصوصی، `map_meta_cap`، فیلتر query حتی با `suppress_filters=true`، آزمون object capability و کنترل مجوز سند در REST | پایهٔ آزموده‌شده؛ پوشش جامع هنوز ناقص | ممیزی همهٔ REST، attachment، export، search، feed، sitemap، cache، revisions، comments و مسیرهای legacy |
| پنج پرتال/Command Center | Client Matter Portal و Frontend Cockpit و Admin Dashboard موجود | ناقص | تفکیک و تکمیل پنل وکیل، موکل، شریک/همکار، دبیرخانه، کارآموز و هاب مدیر |
| Attorney HUD و محاسبات قضایی | داشبورد و کدهای محاسبات/بسته‌های JS قدیمی وجود دارد | وجود برخی اجزا؛ کیفیت و محاسبات تأییدنشده | بازنویسی بومی و تست فرمول با داده مرجع و تاریخ شمسی |
| 57 صفحه تخصصی حقوقی | CPT خدمات و taxonomy حوزه تخصصی + قالب آرشیو/تک‌خدمت | ناقص | تعریف کاتالوگ واقعی 57 حوزه/صفحه، محتوای معتبر، الگوی سئو و لینک‌سازی |
| 36 ویجت بومی Elementor | Suite دارای 31 کلاس Widget_Base طبق ممیزی Phase 0؛ افزونه حقوقی 5 ویجت concrete دیگر ثبت می‌کند | هدف v25 اثبات‌نشده؛ احتمال هم‌پوشانی/دو registry | registry واحد، حذف تکرار، ledger واقعی و تست Editor؛ ویجت catalog/shortcode شمرده نشود |
| 29 تمپلیت/پاپ‌آپ | 33 فایل JSON در Suite، شامل popup و Theme Builder | موجودی بیشتر از عدد هدف اما ویرایش‌پذیری runtime اثبات‌نشده | preflight، وابستگی Pro، import/open/edit/save/render و بسته‌بندی مستقل |
| Gutenberg Native | 7 بلوک در Suite و بلوک فرم مشاوره در Legal Core | جزئی/ایستا بررسی‌شده | block editor save/reopen و render test |
| تگ‌های پویای Elementor Pro | برخی سازوکارهای Dynamic Tags/Theme Builder در Suite | نامشخص/نیازمند شمارش واقعی | فهرست دقیق، ثبت ایمن بدون Pro، تست هر تگ |
| تنظیمات هویت وکیل/دفتر | Customizer و Admin Settings و ویجت پروفایل | جزئی و پراکنده | یک Settings API واحد، حالت Solo/Firm و نگاشت Global Colors/Fonts |
| تعارض منافع | سند طراحی دارد؛ پیاده‌سازی قابل اتکای یگانه اثبات نشد | اجرا نشده/اثبات‌نشده | Conflict Registry، تطبیق دقیق و fuzzy، توقف پذیرش تا تأیید شریک ارشد |
| دفتر کل شراکت و تقسیم حق‌الوکاله | Payment Engine وجود دارد | ledger و قواعد تقسیم در کد بررسی‌شده اثبات نشد | دفتر کل append-only، تسویه، reconciliation و audit |
| حسابداری امانی پرونده | Payment Engine و داده‌های مالی در Companion | تفکیک Trust/Operating اثبات نشده | حساب امانی دوگانه، سقف برداشت، قبض و تطبیق مانده |
| خزانه‌گاه خصوصی اسناد | `class-document-vault.php`: ذخیره خارج webroot، مسیر پایدار ثبت‌شده، REST upload/download با ACL، metadata و SHA-256، تطبیق اندازه/hash پیش از دانلود و حذف فایل | مسیر واقعی HTTP و integrity در CI PASS؛ اسکن بدافزار/DR/retention تأیید نشده | اسکن بدافزار/قرنطینه، backup/restore، retention، quota، audit append-only، watermark، چندنودی و پیکربندی/آزمون Nginx/LiteSpeed |
| OTP و ورود دومرحله‌ای | OTP integration و SMS Gateway adapter | موجودی کد؛ کیفیت امنیتی اثبات‌نشده | rate limit، replay prevention، expiry، provider failover و آزمون واقعی |
| امضای قرارداد و زنجیره عدم‌انکار | Audit Logger/automation components | کامل بودن زنجیره رمزنگاری اثبات نشد | نسخه قرارداد، OTP binding، hash chain، timestamp و گزارش export |
| تریاژ لید و رزرو | Legal Intake Appointments با REST queue، honeypot و rate limit | پایه موجود | SLA، assignment، کانبان، double-booking و تست concurrency |
| ODR/دادگاه مجازی | ماژول ODR موجود اما rendererهای shortcode/placeholder دارد | ناقص و shortcode-dependent | UI بومی بلوک/Elementor، دسترسی طرفین، ثبت ادله و audit |
| SEO/Schema و چندشعبه‌ای | SEO Engine در Companion | جزئی | LegalService/Attorney/FAQ schema، چندشعبه‌ای و anonymization |
| Panic/Emergency Exit | در کد بررسی‌شده شاهد قابل تأیید نیست | اثبات‌نشده | طراحی امن، بدون ادعای پاکسازی تضمینی مرورگر؛ تست Safari و threat review |
| No-JS fallback | فرم مشاوره Native POST | جزئی و مثبت | تست فرم با JS خاموش و بدون nonce کش‌شده |
| Cold Archive/Failover | مستندات و برخی اجزای زیرساخت | اثبات‌نشده | retention، export رمزگذاری‌شده، restore drill و SMS fallback |
| بسته‌بندی MPCA/Portability | Package Manager و ZIPهای خروجی و manifestها | کد و تست‌های ایستا موجود | آزمون امنیت ZIP و نصب مستقل Site A→Site B، upgrade/rollback |
| حذف React/SPA | درخت شاخه هنوز `assets/js/sedrazavi-react-mount.js` و `public/app-dist/chunks` دارد | هدف Zero React تحقق‌یافته تلقی نمی‌شود | تعیین اینکه هر خروجی legacy است یا runtime فعال؛ حذف فقط پس از اثبات عدم مصرف |
| تست و شواهد | اسکریپت‌های Node و CSVهای evidence | static checks موجود؛ WordPress/Elementor live در اسناد Phase 0 NOT_RUN | PHP/WPCS/PHPUnit، WP integration، Elementor/Gutenberg browser E2E، accessibility/performance و Site B |

## 3. شکاف‌های بحرانی که نباید با ادعای ظاهری پوشانده شوند

1. **مرزبندی افزونه‌ها:** چند bootstrap، CPT، REST namespace، نقش و سیستم مالی در چند افزونه وجود دارد. قبل از توسعه قابلیت‌های جدید باید مالکیت داده و APIها یکتا شود.
2. **امنیت پرونده:** نانس فقط دفاع CSRF است؛ احراز هویت، capability و مالکیت رکورد باید مستقل و در تمام مسیرها بررسی شوند.
3. **Elementor:** فایل JSON و کلاس PHP به معنای قابل ویرایش بودن در Editor نیست؛ import/open/edit/save/frontend render باید در وردپرس واقعی ثبت شود.
4. **Shortcode legacy:** مخزن قدیمی هنوز shortcode renderer دارد؛ این‌ها نباید مسیر onboarding جدید یا معیار native widget باشند.
5. **پرتال و مالی:** اطلاعات مالی و اسناد پرونده تا پیش از تست ACL، vault و audit نباید داده واقعی دریافت کنند.
6. **نسخه و سازگاری:** header افزونه Legal Core در این شاخه PHP 7.4 می‌گفت، درحالی‌که قرارداد v25 حداقل PHP 8.2 را مقرر کرده است؛ در PR اصلاح شد.
7. **شواهد:** PASS استاتیک، PASS در PHP runtime، PASS در WordPress، PASS در Elementor Editor و PASS در Site A→B پنج سطح متفاوت‌اند.

## 4. اصلاحات انجام‌شده در این دور

### SRLC-SEC-CAP-01 — نگاشت قابلیت‌های واقعی CPT
در `sedrazavi-legal-core/includes/class-access-control.php`، فیلتر `map_meta_cap` علاوه بر نام‌های عمومی، سه capability واقعی ثبت‌شده برای CPT را نیز پوشش می‌دهد:
- `read_sr_legal_case`
- `edit_sr_legal_case`
- `delete_sr_legal_case`

این اصلاح ضروری بود؛ زیرا CPT از `capability_type` سفارشی و `map_meta_cap` استفاده می‌کند و WordPress در بررسی object-level ممکن است همین نام‌های singular را به فیلتر ارسال کند.

### SRLC-SEC-QUERY-02 — ایزوله‌سازی queryهای گسترده و فرعی
- محدودیت دیگر به main query محدود نیست؛ queryهای ثانویه پیشخوان نیز فیلتر می‌شوند.
- queryهای صریح پرونده، mixed post type، `any` و queryهای بدون post_type که ممکن است ردیف پرونده را برگردانند پوشش داده شده‌اند.
- query ناشناس، ردیف‌های `sr_legal_case` را در SQL حذف می‌کند.
- برای queryهای مشمول ACL، `suppress_filters` غیرفعال می‌شود تا caller نتواند فیلتر `posts_where` را با این گزینه دور بزند.
- شرط مالکیت شامل `post_author` و شناسه‌های مالک/وکیل/دستیار canonical و legacy شناخته‌شده است.

### SRLC-PORTAL-01 — پرتال موکل و CPT canonical
قالب `standalone-themes/sedrazavi-legal-theme/page-dashboard.php` دیگر CPTهای قدیمی و fallbackهای دستی مبتنی بر meta را برای نمایش پرونده مخلوط نمی‌کند. داده را از `sr_legal_case` می‌خواند، `suppress_filters=false` را صریح می‌کند و هر رکورد را با `SRLC_Access_Control::user_can_view_case()` دوباره بررسی می‌کند. مهاجرت داده‌های CPT قدیمی همچنان انجام‌نشده/نیازمند برنامه مستقل است؛ بنابراین این اصلاح عمداً fail-closed است.

### SRLC-TEST-01 — پوشش رگرسیون
- `sedrazavi-legal-core/tests/access-control-query-test.php`: هفت سناریو برای anonymous، owner، legacy meta، mixed query، broad query، secondary wp-admin query و مدیر پرونده.
- `tests/test-legal-access-control.php`: تست ماتریس نقش‌ها و قابلیت‌های عمومی و سه capability سفارشی CPT.
- Workflow `.github/workflows/legal-firm-quality.yml` هر دو مجموعه را اجرا می‌کند.

### CI — PASS روی SHA مشخص
Commit: `f3f1b2c89a1209c988cb00e7e6d273369cb3eab1`  
Run: [51986979202 — Legal theme and plugin PHP quality](https://github.com/Aqamirrazavi/Sedrazavi-WPtemplate/actions/runs/51986979202)

نتیجه: PHP lint، JS syntax، query isolation harness، role/custom-capability tests و native legal-core architecture gate همگی موفق شدند.

### SRLC-COMPAT-01 — قرارداد نسخه PHP
هدر افزونه Legal Core از PHP 7.4 به PHP 8.2 تغییر یافت تا با قرارداد محصول همسو باشد.

## 5. ترتیب اجرایی پیشنهادی از اینجا

| اولویت | کار | شرط پذیرش |
|---|---|---|
| P0 | اجرای harness جدید و lint؛ رفع خطا | **PASS ایستا/قراردادی** روی SHA `f3f1b2c`; runtime WordPress هنوز NOT_RUN |
| P0 | آزمون امنیتی یکپارچه پرونده و REST/attachment | ماتریس ۶ نقش و IDOR در WordPress واقعی |
| P1 | تثبیت plugin boundary و data ownership | یک registry و مالک CPT/route/role مشخص |
| P1 | Golden Slice بومی Elementor + Gutenberg + Theme fallback | Editor open/edit/save و frontend |
| P1 | فرم/تریاژ و پرتال موکل | No-JS، SLA، ACL و اسناد امن |
| P1 | مهاجرت ODR و ماژول‌های legacy از shortcode/React mount | بدون shortcode در مسیر جدید |
| P2 | تکمیل 57 vertical pages و ویجت‌ها/تمپلیت‌های حقوقی | batches کوچک و verification ledger |
| P2 | مالی، trust accounting، شراکت و conflict check | حسابرسی و تست مرجع مالی |
| P2 | MPCA، بسته ZIP و Site A→B | نصب clean و rollback موفق |
| P2 | release readiness | WPCS/PHPUnit/E2E/a11y/performance/SBOM |

## 6. تعریف وضعیت

- `IMPLEMENTED_STATIC`: کد/ساختار قابل مشاهده است؛ runtime اثبات نشده.
- `PARTIAL`: بخشی از قرارداد پیاده شده، اما الزامات حیاتی یا اتصال کامل ناقص است.
- `NOT_IMPLEMENTED`: شاهد قابل اتکای پیاده‌سازی در مسیرهای بررسی‌شده پیدا نشد.
- `NOT_RUN`: آزمون لازم اجرا نشده است.
- `VERIFIED`: فقط پس از اجرای آزمون در محیط اعلام‌شده و ذخیره log/evidence.

این سند ادعای Production Ready بودن محصول نمی‌کند.


## Runtime evidence update — 2026-12-26

The standalone legal package now has a dedicated GitHub Actions runtime workflow: `.github/workflows/legal-firm-runtime.yml`. It provisions a clean WordPress 6.8 + MySQL environment, activates `standalone-themes/sedrazavi-legal-theme` and `sedrazavi-legal-core`, and installs Elementor Free.

The runtime suite in `sedrazavi-legal-core/tests/wordpress-runtime.php` passed on PR head `918dbcd40a977ec5af41c2655d616346b7a14389` (workflow run [51999551238](https://github.com/Aqamirrazavi/Sedrazavi-WPtemplate/actions/runs/51999551238)). Verified in that environment:
- canonical private case CPT registration and REST/public exclusion;
- creation/presence of all five Legal Core operational roles;
- object-level access for two distinct clients and an assigned attorney, including denial of cross-client reads and client edits;
- real WordPress `WP_Query` row isolation for owned, mixed, anonymous, and administrator queries, including an attempted `suppress_filters=true` bypass;
- native consultation Gutenberg block registration;
- registration of all five Legal Core Elementor widgets with Elementor Free loaded;
- activation of the contact page, theme and plugin without a theme load error.

**Evidence boundary:** this is a real WordPress/PHP/WP-CLI runtime pass, not an interactive browser test. Elementor Editor drag/drop/save/reopen, Gutenberg editor save/reopen, attachment REST and direct-download abuse cases, cache/export/feed/sitemap isolation, full browser accessibility, and Site A→Site B migration remain `NOT_RUN` until their dedicated tests are implemented and executed. The separate product workflow's legacy WordPress runtime job is not evidence for the standalone Legal Core package; its Live WordPress + WP-CLI E2E job remained skipped.
