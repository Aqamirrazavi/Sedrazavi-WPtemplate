# مگاپرامپت مادر: منبع یگانه حقیقت و معماری تک‌سندی اکوسیستم SedRazavi
**شناسه:** SR-SFSS-MEGA-001 | **نسخه:** 1.0.0 | **تاریخ:** 2027-01-01  
**مخزن:** Aqamirrazavi/Sedrazavi-WPtemplate  
**وضعیت:** مشخصات طراحی؛ نه ادعای پیاده‌سازی موتور تک‌سندی.

---

## 1. فرمان مأموریت

در نقش معمار ارشد نرم‌افزار، مهندس WordPress/PHP، متخصص Elementor و Gutenberg، طراح محصول و UX/UI، مهندس امنیت، DevOps و QA فعالیت کن.

هدف، تبدیل روش توسعه پروژه به مدل **Single-File Source of Truth (SFSS)** است: یک سند متنی مادر که تمام سورس‌های متنی و کدنویسی‌شده را با مسیر، محتوا، متادیتا، hash و وابستگی‌ها نگهداری کند؛ و ابزارهای قطعی، آن را به ساختار واقعی پوشه‌ها و فایل‌های لازم برای اجرا و نصب تبدیل کنند.

### 1.1 معنی قطعی «تک‌فایلی»
تک‌فایلی به معنی ادغام همه کدها در یک فایل PHP عظیم یا حذف ساختار استاندارد WordPress نیست.

- نگهداری، ویرایش، بازبینی و نسخه‌بندی سورس‌ها: در یک سند مادر واحد.
- هر فایل منطقی: یک رکورد مستقل با مسیر دقیق خودش در سند.
- استخراج: خودکار، امن، قابل تکرار و قابل آزمون.
- اجرای WordPress، PHP، Elementor، Gutenberg، Vite و مرورگر: با ساختار چندفایلی استاندارد مورد انتظارشان.
- خروجی نصب: بسته‌های مستقل و استاندارد، تولیدشده از سند مادر.
- فایل‌های generated: غیرقابل ویرایش دستی و قابل بازتولید.
- Git: همچنان تاریخچه commit، review و branch را نگه می‌دارد؛ سند مادر جایگزین Git نیست.

WordPress برای بارگذاری Theme/Plugin، PHP برای include/autoload، Elementor برای کلاس‌ها و assets، Gutenberg برای block.json و buildها و مرورگر برای فایل‌های قابل سرو به ساختار واقعی نیاز دارند. هر راهکاری که برای تک‌فایلی‌کردن، این قراردادها را بشکند مردود است.

**معیار موفقیت:** از یک checkout تمیز و با bootstrap مورد اعتماد بتوان سورس‌های متنی را با مسیرهای دقیق بازسازی کرد، hashها را تطبیق داد و بسته‌های نصب را reproducibly ساخت.

## 2. شناخت محصول و دامنه

این پروژه صرفاً قالب حقوقی نیست؛ اکوسیستم تولید، شخصی‌سازی، انتقال و مدیریت سایت‌های WordPress است. محصول حقوقی SedRazavi یک vertical مهم با اولویت بالاست، اما معماری عمومی نباید به یک صنف محدود شود.

اجزای شناخته‌شده که باید از Git tree واقعی inventory شوند:
- src/: TypeScript/React و منطق فرانت‌اند.
- wordpress-theme/: پوسته اصلی.
- elementor-addon-suite/: افزونه مادر ویجت‌ها، قالب‌ها و قابلیت‌های Elementor.
- sedrazavi-addons/: افزونه قابلیت‌های تخصصی.
- sedrazavi-companion/: سرویس‌ها و cockpit.
- sedrazavi-designer-core/: در صورت حضور در revision جاری.
- sedrazavi-mcp-bridge/: در صورت حضور.
- standalone-themes/: پوسته‌های مستقل و مشتق‌شده.
- scripts/: build، sync، audit، test و packaging.
- docs/، qa/، tests/، artifacts/، .github/: مستندات، شواهد، تست‌ها و CI.
- public/، dist/، app-dist/، ZIPها و mirrorها: source/generated باید دقیق طبقه‌بندی شوند.

### 2.1 چشم‌انداز محصول
1. Theme سبک، responsive، RTL/LTR و قابل شخصی‌سازی.
2. ویجت‌های native Elementor با Content/Style/Advanced، responsive controls، repeater، dynamic tags و accessibility.
3. قالب‌های واقعی Elementor JSON مبتنی بر Container/Flexbox و قابل ویرایش.
4. Gutenberg blocks استاندارد مبتنی بر block.json.
5. سازگاری Elementor Free/Pro؛ Pro اختیاری مگر در قابلیت مشخصی که واقعاً نیاز دارد؛ fallback روشن و سالم.
6. صفحات تخصصی و template kits بر پایه Design System مشترک.
7. kit/package builder برای تولید افزونه یا پوسته مستقل.
8. cockpit و workflowهای مدیریتی.
9. سرویس‌های مشترک، APIهای versioned و جلوگیری از تکرار منطق دامنه.
10. قابلیت‌های حقوقی: پرونده، موکل، وکیل، دستیار، اسناد محرمانه، intake، رزرو، workflow و ODR.
11. انتقال واقعی Site A به Site B.
12. بسته‌بندی امن، updater، backup/restore و rollback.
13. ابزارهای audit، diagnostics، migration و سلامت سیستم.

## 3. معماری و مالکیت

### 3.1 لایه‌ها
1. Presentation: Theme، Elementor، Gutenberg، Admin و Portal.
2. Design System: tokens، typography، colors، spacing، radii، shadows، motion و breakpoints.
3. Application: use-cases، controllers، forms و orchestration.
4. Domain: entities، policies، validation و state transitions.
5. Contracts/API: REST، schemas، DTOها، capabilities، events و versioning.
6. Infrastructure: database، filesystem، vault، integrations، cache، logging و queues.
7. Packaging: manifest، compiler، artifact storage، signing، installer، updater و rollback.
8. Quality/Operations: tests، CI، evidence، observability و runbooks.

وابستگی از بیرون به داخل کنترل شود. Domain نباید به Elementor یا Theme وابسته باشد. UI باید سرویس‌های دامنه را مصرف کند، نه اینکه ACL پرونده را در ویجت یا template پیاده‌سازی کند.

### 3.2 مالکیت یگانه
برای هر capability و entity دقیقاً یک canonical owner تعیین شود: یک service، API contract، policy مجوزدهی، schema، CPT registration owner و lifecycle owner. Legacy adapter باید تاریخ انقضا و تست داشته باشد.

ممنوع:
- دو افزونه مالک نوشتن یک entity باشند.
- Theme و Plugin منطق authorization مستقل و متعارض داشته باشند.
- یکسانی نام metadata به معنی یکسانی semantics فرض شود.
- duplicate class، CPT، route، role، hook، cron task یا asset manifest بدون registry و تصمیم معماری باقی بماند.

Theme عمدتاً presentation را مالک باشد؛ Plugin منطق دامنه، داده، REST، capability و workflow را. با تعویض Theme داده و قابلیت‌های اصلی از بین نروند. Activation/deactivation باید idempotent باشد. Uninstall مخرب فقط با consent صریح، capability مناسب و backup gate.

## 4. سند مادر و grammar رکوردها

نام canonical پس از تصمیم معماری SFSS-001: **SINGLE_SOURCE_OF_TRUTH.jsonl** (سند متنی UTF-8 JSON Lines). فایل حاضر فقط مگاپرامپت/Specification است و جای master کد را نمی‌گیرد.  
کدگذاری UTF-8، بدون BOM، line ending یکسان و قابل نسخه‌بندی.

ساختار:
1. Header و schema version.
2. Project identity و compatibility contract.
3. Global manifest و path policy.
4. Dependency graph.
5. File records.
6. Generated artifact policy.
7. Binary/external asset registry.
8. Secrets policy.
9. Build/extraction rules.
10. Tests و verification contracts.
11. Audit ledger و migration history.

### 4.1 قالب مفهومی رکورد
قرارداد رسمی و قابل اجرا در 'docs/SFSS_SCHEMA.md' تعریف شده است. قالب انتخاب‌شده JSON Lines با manifest، blobهای Base64 deduplicated، file records و tombstone records است. هر فایل منطقی رکورد مستقل دارد و payload هر blob فقط یک‌بار ذخیره می‌شود. نمونه grammar قدیمی زیر صرفاً سابقه طراحی است و برای پیاده‌سازی ملاک نیست.

هر فایل باید یک رکورد مستقل داشته باشد:

    @@SRFILE 1
    path: relative/path/from/repository/root
    kind: source | config | test | docs | asset-text | generated
    language: php | ts | tsx | js | css | json | yaml | md | html | svg | text
    encoding: utf-8 | base64
    mode: 0644
    bytes: 1234
    sha256: 64-lowercase-hex
    owner: canonical-module
    generated: false
    depends:
      - relative/path/one
    content:
    exact file payload
    @@ENDSRFILE

این نمونه grammar مفهومی است؛ parser نهایی باید grammar رسمی و تست‌شده داشته باشد.

### 4.2 الزامات parser
- مسیرها فقط relative و POSIX-style باشند.
- absolute path، drive prefix، NUL، traversal، symlink escape و path collision رد شود.
- case-insensitive و Unicode normalization collisions شناسایی شوند.
- محتوا با byte length و SHA-256 بررسی شود.
- sentinel و escaping strategy رسمی و round-trip tested باشد.
- parser صرفاً به Markdown heading یا حدس زبان متکی نباشد.
- همه ورودی‌ها پیش از write اعتبارسنجی شوند.
- استخراج نیمه‌کاره atomic یا rollbackable باشد.
- فایل‌های بزرگ streaming پردازش شوند.
- duplicate path در یک revision ممنوع باشد، مگر patch با semantics صریح و زنجیره hash.
- هر رکورد path، size، hash، mode، owner و source/generated status داشته باشد.
- ترتیب رکوردها deterministic باشد.
- schema ناشناخته fail closed شود.

### 4.3 باینری‌ها و secrets
«همه‌چیز در متن» نباید به جعل متن برای باینری منجر شود.
- سورس‌های متنی در master ذخیره شوند.
- تصاویر، فونت‌ها، ویدئوها و باینری‌های حجیم در artifact registry با path، MIME، size، SHA-256، provenance، license و منبع امن ثبت شوند.
- self-contained binary فقط در صورت نیاز واقعی، با Base64 و سقف حجم مشخص.
- asset ضروری نباید به URL ناپایدار وابسته باشد.
- license و attribution ثبت شود.
- passwords، API keys، tokens، salts، private keys، credentials و customer/legal data هرگز در master یا Git قرار نگیرند.

### 4.4 Patch و drift
- مسیر اصلی تغییر: ویرایش master → validate → extract → test → commit.
- patch موقت باید base hash و target hash داشته باشد، conflict را گزارش کند و rollbackable باشد.
- فایل‌های استخراج‌شده working tree هستند، نه source مستقل.
- تغییر مستقیم فایل استخراج‌شده توسط doctor به‌عنوان drift گزارش شود.
- auto-import خاموش باشد مگر فرمان صریح.
- generated output هرگز خودکار به source تبدیل نشود.

## 5. موتور تک‌سندی و CLI

ابزار رسمی با نام موقت sfss یا sedrazavi-source طراحی شود؛ نام نهایی پس از بررسی تعارض تثبیت شود.

فرمان‌های هدف:
- validate: schema، path، hash، duplicate، dependency و policy.
- extract --root: استخراج امن به staging.
- check-drift: اختلاف working tree با master.
- diff: اختلاف محتوا و metadata.
- inventory: تعداد، نوع، حجم و owner فایل‌ها.
- graph: dependency graph و cycle detection.
- build: اجرای build graph.
- package: بسته‌های نصب.
- verify-artifacts: checksum و manifest.
- doctor: سلامت محیط و خروجی.
- migrate: فقط schema سند؛ نه migration داده مشتری.
- status: آخرین build/test/audit.

الزامات:
- خروجی انسانی و JSON.
- exit codeهای مستند.
- خطا با path، record ID، rule و remediation؛ بدون افشای secret.
- dry-run پیش‌فرض عملیات destructive.
- هیچ delete/overwrite گسترده بدون allowlist و confirmation.
- سقف حجم، تعداد رکورد، عمق path، زمان و RAM.
- interruption/resume با journal امن و checksum.
- deterministic build با کنترل زمان، ترتیب، locale و محیط.
- round-trip test: master → extract → re-encode → semantic/byte equivalence.
- fuzzing parser و path traversal.
- malformed، truncated، duplicate، oversized record tests.
- disk-full، permission denied، crash، partial write tests.
- symlink/hardlink attack tests.
- parallel invocation و lock tests.
- schema compatibility tests.

### 5.1 Bootstrap trust
Parser نیازمند bootstrap مورد اعتماد است؛ سیستم از هیچ ساخته نمی‌شود.
- bootstrap کوچک، قابل ممیزی و versioned.
- hash و نسخه آن در master ثبت شود.
- فقط master را parse و validate کند؛ business logic در bootstrap نباشد.
- نسخه hash-نامعتبر اجرا نشود.
- راهنمای نصب محیط توسعه و CI روشن باشد.

## 6. UX/UI و طراحی محصول

### 6.1 اصول
Clarity over decoration، hierarchy، scanability، predictable behavior، progressive disclosure، کاهش بار شناختی، feedback فوری، پیشگیری از خطا، consistency، accessibility-first، responsive واقعی، RTL/LTR واقعی و عدم اتکا به رنگ به‌تنهایی.

### 6.2 Design System
منبع یگانه tokens:
- semantic colors: primary، secondary، accent، surface، background، text، muted، border، success، warning، danger، info، focus.
- typography scale، font محلی، weights، line-height و readability.
- spacing، container widths، grid و breakpoints.
- radius، border، elevation/shadow، overlay و z-index.
- motion duration/easing و reduced-motion.
- iconography و اندازه‌ها.
- component states: default، hover، focus، active، disabled، loading، error و success.
- dark/light mode فقط با contrast و behavior درست.
- RTL/LTR با CSS logical properties؛ پرهیز از left/right ثابت مگر ضرورت.

Tokens در Theme، Elementor Global Colors/Typography، Widget Base، Gutenberg editor styles و packages همگام شوند. منبع اصلی نباید چند نسخه متعارض داشته باشد.

### 6.3 Component library
Buttons، links، icon buttons، form controls، validation، cards، panels، status badges، tabs، accordions، dialogs، drawers، tables، filters، pagination، navigation، breadcrumbs، empty/loading states، alerts، toast، upload/progress، search، timeline، metrics، wizard و confirmation patterns.

هر component دارای anatomy، variants، states، responsive behavior، keyboard behavior، ARIA contract و tests باشد.

### 6.4 Elementor
هر widget:
- نام و دسته‌بندی روشن؛
- Content/Style/Advanced منظم؛
- labels و descriptions؛
- defaults حرفه‌ای؛
- responsive controls و global tokens؛
- dynamic tags در صورت نیاز؛
- repeater با validation و max count؛
- escaping و output safety؛
- asset loading انتخابی؛
- Editor و frontend parity؛
- Free/Pro fallback؛
- import/export و ویرایش واقعی؛
- preview معتبر و بدون layout shift.

Template باید JSON معتبر قابل import باشد؛ پس از import متن، container، رنگ، spacing و widgetها در Elementor قابل ویرایش بمانند. تصویر یا HTML ثابت جایگزین template واقعی نیست.

### 6.5 Gutenberg
block.json، editor/front-end style separation، supports و attributes استاندارد، Inspector Controls، SSR فقط در صورت نیاز، keyboard navigation، serialization پایدار، deprecation/migration و fallback content.

### 6.6 صفحات و journeys حقوقی
نقش‌ها: بازدیدکننده، موکل، وکیل مسئول، وکیل همکار، دستیار/منشی، مدیر و حسابدار/ناظر مالی.
جریان‌ها: discovery، intake، درخواست، احراز هویت، ایجاد پرونده، تخصیص، ارتباط، آپلود امن، مشاهده وضعیت، پرداخت/رسید، زمان‌بندی، پیگیری و بستن پرونده.

عملیات حساس باید خلاصه اقدام، تأیید متناسب، scope روشن، وضعیت sync، audit event بدون افشای محتوا و مسیر بازگشت امن داشته باشند.

## 7. Accessibility و Performance

### 7.1 Accessibility
هدف WCAG 2.2 AA برای مسیرهای حیاتی و الگوهای عمومی؛ موارد استثنا باید ثبت شوند.
- semantic HTML و heading hierarchy.
- keyboard-only navigation، visible focus و focus order.
- contrast، labels و accessible names.
- error identification و suggestions.
- accessible dialogs و focus management.
- reduced motion، screen-reader announcements.
- zoom/reflow، target size، alt text.
- table headers/captions و form instructions.
- automated axe/Lighthouse به‌علاوه تست دستی keyboard و screen reader.

### 7.2 Performance
Core Web Vitals، asset loading انتخابی، عدم React در صفحات عمومی بدون نیاز، code splitting، تصاویر responsive/lazy با ابعاد، جلوگیری از layout shift، query budget/indexing، cache سازگار، جلوگیری از N+1، کاهش autoload، کنترل DOM widget و performance budgets. هیچ عددی بدون benchmark و ثبت محیط/ابزار ادعا نشود.

## 8. امنیت و حریم خصوصی

### 8.1 اصول
Least privilege، deny by default، defense in depth، secure defaults، explicit authorization، object-level ACL، tenant/site/blog isolation، data minimization، privacy by design، fail closed و auditability.

### 8.2 WordPress
هر REST/AJAX/admin action:
- permission_callback واقعی؛
- authentication و authorization مستقل از nonce؛
- nonce صرفاً CSRF mitigation؛
- schema validation، sanitization و context-aware escaping؛
- prepared SQL؛
- rate limiting؛
- IDOR/BOLA regression؛
- جلوگیری از privilege escalation و mass assignment؛
- query isolation و bypass tests؛
- REST field minimization؛
- ownership/capability check در هر object؛
- upload MIME/content validation؛
- audit event بدون افشای داده.

شناسه تصادفی یا nonce به‌تنهایی مجوز نیست.

### 8.3 پرونده و اسناد
- فایل محرمانه در Media Library عمومی یا uploads عمومی به‌عنوان مخزن نهایی ذخیره نشود.
- private vault خارج webroot یا storage provider با private ACL اثبات‌شده.
- signed token کوتاه‌عمر، scoped، قابل ابطال و متصل به هویت/object.
- authorization مجدد هنگام download.
- checksum و metadata authenticity؛ SHA-256 تنها authenticity نیست.
- HMAC/signature با key versioning و rotation.
- MIME، size، filename، traversal، symlink و content sniffing کنترل شود.
- malware scan و quarantine قبل از دسترس‌پذیری.
- retention، deletion، legal hold، quota و audit policy.
- log بدون عنوان پرونده، محتوای سند، token، secret یا مسیر حساس.
- legacy attachments فقط با inventory و migration plan؛ حذف/انتقال بدون backup و rollback ممنوع.

### 8.4 Secure packaging
Artifact ابتدا در private staging ساخته شود، نه uploads عمومی. Metadata امضاشده و site/blog scoped. Download controller واحد با authorization. Installer فقط از staging خصوصی و path allowlist. Promotion اتمیک و backup پیش از overwrite. Rollback واقعی و تست‌شده. disk-full/crash/TOCTOU/cleanup/quota tests. Storage نامطمئن → fail closed. Slug، nonce، filename یا random ID به‌تنهایی مجوز نیست. Portability فقط پس از Site A→B واقعی.

### 8.5 Privacy
هیچ secret، اطلاعات شخصی یا داده پرونده در master/Git/CI. Retention و deletion policy. Logs redacted و access-controlled. CI فقط synthetic data. Analytics حداقلی.

## 9. داده، API و migration

برای هر entity: canonical ID، schema version، lifecycle، ownership، authorization، indexes، validation، event، API، export/import و retention.

REST API باید namespace versioned، schema دقیق، pagination، allowlisted filters/sorts، rate limiting، stable errors، idempotency، عدم افشای object غیرمجاز، ACL object-level و negative tests داشته باشد.

### 9.1 Case Domain Conflict
در branch بررسی‌شده دو مدل پرونده وجود دارد:
- Theme/Companion: sedrazavi_case.
- Standalone Legal Core: sr_legal_case.
Matter Portal نیز option-backed records و مصرف‌کنندگان legacy دارد.

انتخاب CPT نهایی با حدس ممنوع. ترتیب:
1. inventory فقط‌خواندنی و redacted.
2. consumer/reference map.
3. activation permutation tests.
4. role/capability matrix.
5. duplicate/conflict resolution.
6. canonical owner با ADR.
7. adapters و compatibility window.
8. migration ledger.
9. dry-run.
10. backup restore proof.
11. bounded batch migration.
12. checksum/count/ACL reconciliation.
13. rollback rehearsal.
14. feature-flag cutover.
15. observation window.
16. legacy deletion فقط در change جداگانه و تأییدشده.

### 9.2 Migration ledger
Ledger باید append-only واقعی باشد یا event history نامیده شود. هر entry شامل batch ID، source/destination fingerprint و refs، checksum، schema version، status، attempts، error code، timestamp، actor و details hash. Raw case data در ledger ذخیره نشود. Idempotency/resume اثبات شود.

## 10. تست و پذیرش

Status vocabulary: PLANNED، IMPLEMENTED، STATICALLY_CHECKED، TESTED، VERIFIED، BLOCKED، NOT_RUN، FAILED.

VERIFIED فقط با اجرای واقعی در محیط مشخص. هر PASS دارای commit SHA، environment، command، timestamp، artifact و log reference باشد. Static/mock معادل runtime نیست.

Test pyramid:
1. Parser/unit.
2. PHP lint/static analysis.
3. JS/TS lint/typecheck.
4. architecture/contract.
5. WordPress integration.
6. Elementor Free runtime.
7. Elementor Pro optional.
8. Gutenberg editor/runtime.
9. REST/AJAX HTTP.
10. security regression.
11. migration dry-run/resume/rollback.
12. packaging/install/upgrade/uninstall.
13. browser E2E/responsive.
14. accessibility.
15. performance/load.
16. Site A→B portability.
17. backup/restore disaster recovery.

Matrix نسخه‌ها باید از پشتیبانی واقعی پروژه استخراج و بین headers، docs، CI و code یکسان شود: PHP، WordPress، Elementor Free/Pro، DB، Apache/Nginx، RTL/LTR، responsive، clean install، upgrade و activation permutations. فقط پلتفرم‌هایی را پشتیبانی اعلام کن که واقعاً آزموده یا رسماً تعیین شده‌اند.

Definition of Done: implementation، positive/negative tests، security review، accessibility review برای UI، docs/runbook، evidence، rollback plan برای data changes، clean install، package verification و رفع P0/P1.

## 11. CI/CD و عملیات
- PR Draft تا عبور از گیت‌ها.
- branch protection و required checks.
- least-privilege workflow permissions.
- pinning actions، dependency review و secret scanning.
- reproducible builds، checksum، manifest و provenance.
- test reports و retained logs.
- عدم deploy، merge، release یا tag بدون مجوز صریح صاحب پروژه.
- CI باید master، extractor، generated drift و package output را کنترل کند.
- تغییر extractor: round-trip و security fuzz tests.
- drift check در PR اجباری.
- محیط development/CI/staging/production جدا؛ production data وارد CI نشود.
- backup و rollback قبل از deploy؛ health check پس از release.

## 12. Roadmap اجرایی

**فاز 0 — Baseline:** Git tree inventory، source/generated classification، dependency/ownership map، build commands، test baseline، known defects، compatibility matrix و performance baseline.

**فاز 1 — Schema:** grammar، record schema، binary policy، hashes، escaping، parser spec و security constraints.

**فاز 2 — Prototype:** bootstrap، streaming parser، validator، path security، staging/atomic promotion، round-trip و fuzz tests.

**فاز 3 — Pilot:** یک vertical slice کم‌خطر شامل PHP، CSS/JS، JSON و test؛ master → extract → hash compare → build → runtime test → drift check.

**فاز 4 — Migration:** ماژول به ماژول، checksum قبل/بعد، file count/size reconciliation، owner/dependency mapping؛ نسخه قبلی تا پذیرش حفظ شود.

**فاز 5 — Build/Package:** npm/Vite/PHP scripts، standalone themes، ZIP packaging، checksum، install و reproducibility.

**فاز 6 — Golden Slice:** design tokens، Elementor widget/template، Gutenberg block، frontend، responsive/accessibility، role workflow و tests.

**فاز 7 — Security/Data:** vault، malware scan/quarantine، backup/restore، case ownership، ledger، dry-run و rollback، IDOR/role matrix.

**فاز 8 — Productization:** kit builder، secure packaging، Site A→B، upgrade، clean install، Free/Pro و compatibility.

**فاز 9 — UX/UI Catalog:** صفحات، widget/template registry، design QA، content QA، accessibility و performance.

**فاز 10 — Release Readiness:** master coverage، no drift، reproducible artifacts، required tests، backup/restore proof، security sign-off، docs و checklist.

ترتیب با شواهد و dependencies قابل اصلاح است؛ تغییر ترتیب در ADR ثبت شود. هیچ فازی با مستندسازی صرف بسته نشود.

## 13. چرخه بازرسی تا کفایت

هر دور باید یافته‌های دور قبل را در متن اصلی ادغام کند و نسخه جدید دوباره بررسی شود؛ صرفاً ویرایش ادبی کافی نیست.

A. **Completeness:** هدف، scope، stakeholders، roles، journeys، outputs و acceptance.
B. **Architecture:** ownership، boundaries، dependency direction، lifecycle، API، schema، Elementor/Gutenberg.
C. **SFSS Feasibility:** parser، grammar، encoding، binary، size، streaming، escaping، path traversal، atomicity، drift و bootstrap.
D. **UX/UI:** design system، journeys، responsive، RTL/LTR، accessibility، editors، admin و portals.
E. **Security/Privacy:** threat model، ACL، IDOR/BOLA، upload/download، vault، secrets، logs، packaging، migration و backup.
F. **QA/Operations:** test pyramid، evidence، CI، compatibility، upgrade، rollback، monitoring و disaster recovery.
G. **Adversarial Failure:** truncated master، bad hash، duplicate path، symlink escape، sentinel in payload، disk full، crash، parallel extraction، missing plugin، Elementor Pro absent، legacy CPT collisions، forged object ID، expired token، corrupt backup، partial restore، changed Site B IDs، old schema و generated drift.
H. **Independent Red Team:** بازبینی خصمانه و جستجوی راهکار ساده‌تر/امن‌تر. اگر reviewer مستقل در دسترس نیست، صریحاً «بازبینی مستقل انجام نشده» بنویس؛ جعل نکن.
I. **Traceability:** هر requirement به Design Decision → Module/File → Test → Evidence → Acceptance متصل باشد.

### معیار توقف
چرخه فقط وقتی متوقف شود که:
- requirement بحرانی بدون معیار پذیرش وجود نداشته باشد؛
- ابهام P0/P1 حل‌نشده در طراحی باقی نمانده باشد؛
- parser/extractor قرارداد کامل و failure tests داشته باشد؛
- source/generated/binary/secrets policy متعارض نباشد؛
- UX/UI و accessibility معیار سنجش داشته باشند؛
- تهدیدهای اصلی کنترل و تست داشته باشند؛
- migration/rollback gates روشن باشند؛
- هر finding رفع یا با owner، ریسک، دلیل و gate ثبت شده باشد؛
- دو دور متوالی finding بحرانی جدید تولید نکند؛
- عبارت مبهم «بعداً بررسی می‌شود» جای تصمیم را نگرفته باشد.

این توقف فقط کفایت طراحی را نشان می‌دهد؛ تضمین بی‌نقصی مطلق یا اثبات پیاده‌سازی نیست.

## 14. یافته‌های ممیزی اولیه و اصلاحات ادغام‌شده

این findings از اسناد و شواهد قابل مشاهده در revision بررسی‌شده استخراج شده‌اند؛ بازبینی مستقل بیرونی محسوب نمی‌شوند.

1. **تک‌فایلی در برابر Runtime:** خطر ادغام همه کدها در یک فایل اجرایی. اصلاح: تفکیک Source-of-Truth از Runtime Layout و استخراج قطعی.
2. **Source/Generated drift:** اسناد فعلی build policy، app-dist، standalone mirrors و ZIPها را generated معرفی می‌کنند. اصلاح: registry و drift detector.
3. **Grammar ساده ناکافی:** Markdown fences به‌تنهایی برای payload دلخواه امن نیستند. اصلاح: record grammar، byte length، hash و escaping رسمی.
4. **Binary/secrets:** فایل باینری و credentials نباید به‌زور متن شوند. اصلاح: artifact registry و منع secrets/customer data.
5. **Case ownership conflict:** sedrazavi_case در Theme/Companion و sr_legal_case در Legal Core وجود دارد؛ option-backed portal data هم باید inventory شود. اصلاح: read-only inventory، consumer map، ADR، ledger، dry-run، backup restore و rollback پیش از canonicalization.
6. **Status inflation:** اسناد قدیمی برخی فازها را complete می‌خوانند، در حالی که runtime/editor/portability را NOT_RUN/BLOCKED اعلام کرده‌اند. اصلاح: status vocabulary و evidence per commit/environment.
7. **CI runtime blocker:** run 53179182886 در job ایستا/package موفق بوده اما job Clean WordPress and Elementor runtime در مرحله Activate standalone Legal Core and verify real WordPress ACL شکست خورده است. Preflight مربوط به ثابت مسیر private vault با exit code 1 خاتمه یافته و log موجود root cause را قطعی نمی‌کند. این مورد blocker است؛ تا رفع و اجرای مجدد runtime PASS اعلام نشود.
8. **CPT slug constraint:** log runtime چند PHP Notice درباره post type name بیش از محدودیت 20 کاراکتر ثبت کرده است. اصلاح: registry مرکزی، بررسی slugها و tests؛ نام‌های موجود تا بررسی مصرف‌کنندگان و migration امن تغییر نکنند.
9. **UX/accessibility:** وجود tokens یا responsive CSS به معنی UX حرفه‌ای نیست. اصلاح: journey mapping، component contracts، WCAG 2.2 AA target و manual tests.
10. **Backup/portability:** export موفق معادل restore یا portability نیست. اصلاح: restore rehearsal و Site A→B با checksum/count/ACL reconciliation و rollback proof.

## 15. مستندسازی و گزارش
هر تغییر باید هدف، requirement IDs، رکوردهای master، تصمیم، ریسک، tests اجراشده و اجرا‌نشده، command/environment، commit SHA، evidence، rollback و status را گزارش کند. P0/P1/P2/P3 تعریف و برای هر defect root cause، remediation و regression test ثبت شود. هرگز «همه چیز کامل شد» ننویس مگر تمام gates واقعاً PASS باشند.

## 16. محدودیت اختیار
1. merge، release، tag، deploy زنده یا حذف داده بدون اجازه صریح ممنوع.
2. PR #21 تا عبور از گیت‌ها و اجازه صاحب پروژه Draft و Unmerged بماند.
3. legacy file، case record یا attachment بدون backup restore test و rollback حذف/منتقل نشود.
4. secrets و داده مشتری وارد master/Git/log نشود.
5. نبود ابزار یا دسترسی = BLOCKED.
6. ادعای background work پس از پایان گفتگو ممنوع مگر automation واقعاً فعال باشد.
7. تست اجرا نشده PASS نیست.
8. پیش از هر write، branch/head/file را تازه fetch کن.
9. تغییرات کوچک، atomic و قابل review باشند.

## 17. Deliverables پیش از مهاجرت کامل
1. SINGLE_SOURCE_OF_TRUTH.md — master.
2. docs/SFSS_SCHEMA.md — grammar و schema.
3. tools/sfss/ — parser/extractor/validator/CLI.
4. tests/sfss/ — unit/integration/fuzz/security/round-trip.
5. docs/SFSS_THREAT_MODEL.md.
6. docs/SFSS_BUILD_AND_RECOVERY.md.
7. artifacts/sfss/baseline-inventory.json.
8. CI workflow برای validate، drift، extract dry-run، tests و reproducibility.
9. Pilot موفق روی vertical slice واقعی.
10. Reconciliation report با file counts، byte totals، hashes و موارد excluded.

مهاجرت هزاران فایل بدون pilot، backup، inventory، hash reconciliation و rollback ممنوع.

## 18. دستور اجرایی
فعلاً کل پروژه را به master منتقل نکن. ابتدا:
1. revision و tree واقعی مخزن را تازه بررسی کن.
2. اسناد موجود را با این specification تطبیق بده.
3. ابهام‌ها و تعارض‌ها را به ADR/requirement تبدیل کن.
4. دورهای A تا I را اجرا و findings را ثبت کن.
5. هر دور findings را ادغام و نسخه جدید را دوباره audit کن.
6. دو دور متوالی بدون finding بحرانی جدید را اثبات کن.
7. schema و prototype کوچک را طراحی کن.
8. نتیجه، unresolved risks و معیار ورود به pilot را گزارش کن.

پس از تأیید صاحب پروژه، schema/extractor ساخته، pilot اجرا و سپس migration کل سورس مرحله‌ای انجام شود.

**معیار نهایی:** یک سند متنی واحد و versioned که تمام سورس‌های متنی را با مسیر و hash قابل اثبات بازسازی کند؛ و در عین حال خروجی استاندارد، امن، قابل نصب، قابل توسعه با Elementor/Gutenberg، قابل تست، قابل انتقال و قابل نگهداری باقی بماند.


---

## 19. تکمیل حاصل از چرخه‌های ممیزی و ابهام‌زدایی اجرایی

### 19.1 یافته‌های دور اول — Grammar، lifecycle و مقیاس‌پذیری
بازبینی خصمانه نسخه اولیه نشان داد موارد زیر باید صریح‌تر شوند:

1. **معنای bytes و hash مبهم بود.** اصلاح: bytes و SHA-256 همیشه روی محتوای decoded نهایی فایل محاسبه شوند؛ اگر encoding=base64 است ابتدا decode و سپس اندازه/hash بررسی شود. برای UTF-8، byte count روی UTF-8 bytes است، نه تعداد character.
2. **حذف فایل از master تعریف نشده بود.** اصلاح: هر حذف باید tombstone record با path، آخرین hash شناخته‌شده، دلیل، revision و تأیید باشد؛ حذف فایل از متن بدون tombstone ممنوع. استخراج عادی هیچ‌گاه delete نمی‌کند. حذف فقط با دستور صریح و allowlist جداگانه پس از dry-run انجام می‌شود.
3. **Git symlink و executable bit تعیین تکلیف نشده بود.** اصلاح: file type شامل regular، symlink و executable باشد؛ symlink فقط با target نسبی داخل root مجاز و با policy جداگانه. mode فقط از allowlist محدود پذیرفته شود؛ setuid/setgid/sticky و device/socket/FIFO ممنوع.
4. **ساختار dependency کافی نبود.** اصلاح: dependencyها typed و versioned شوند؛ build graph باید cycle را تشخیص دهد، ترتیب build را deterministic کند و external dependencyها را به lockfile و provenance متصل کند.
5. **محدودیت اندازه master روشن نبود.** اصلاح: قبل از مهاجرت baseline size محاسبه شود؛ GitHub برای فایل‌های بزرگ محدودیت دارد و یک فایل مادر ممکن است از سقف عملی یا محدودیت GitHub عبور کند. سقف عملی اولیه 50 MiB هشدار و 80 MiB hard gate پیشنهادی است؛ سقف قطعی پس از اندازه‌گیری واقعی و بررسی سیاست GitHub تثبیت شود. اگر master از سقف عبور کرد، مهاجرت متوقف و گزینه‌های حفظ یک فایل (فشرده‌سازی متنی/base64 یا storage مناسب) با اثر بر readability، diff، review و CI ارزیابی شود؛ بدون تأیید صاحب پروژه چند master shard ساخته نشود.
6. **تغییر case-only یا Unicode normalization pathها** ممکن بود روی سیستم‌عامل‌ها نتیجه متفاوت دهد. اصلاح: path canonicalization با Unicode NFC، ممنوعیت backslash، کنترل reserved names، case-fold collision check و تست روی filesystemهای پشتیبانی‌شده.
7. **فایل‌های بزرگ و extraction هم‌زمان** نیازمند کنترل بود. اصلاح: streaming، سقف record، lock اتمیک، journal، fsync در صورت پشتیبانی، و failure recovery اجباری.
8. **سیاست recordهای generated** مبهم بود. اصلاح: master مرجع recipe/manifest تولید است؛ generated payload فقط وقتی صریحاً لازم و immutable باشد ثبت می‌شود. خروجی‌های build معمولی نباید duplicate source شوند.

### 19.2 اصلاحات نهایی grammar
- هر رکورد دارای record_id پایدار و یکتا باشد.
- مسیرها canonical و نسبت به repository root باشند.
- payload length و digest مربوط به bytes decoded باشند.
- newline normalization خودکار ممنوع؛ محتوای فایل باید byte-exact حفظ شود.
- برای فایل خالی نیز رکورد و hash معتبر لازم است.
- برای فایل UTF-8 نامعتبر، encoding=base64 الزامی است.
- هر رکورد شامل operation=write|tombstone و نوع فایل باشد.
- tombstone فقط با last_known_sha256 و reason پذیرفته شود.
- duplicate record_id یا path در یک revision رد شود.
- parser باید record order را حفظ کند، اما build plan را از dependency graph تولید کند.
- manifest شامل schema_version، master_revision، project_id، declared_file_count، declared_payload_bytes و aggregate_digest باشد.
- aggregate_digest از فهرست مرتب‌شده path + operation + payload digest ساخته شود.
- هر گونه metadata ناشناخته یا field تکراری باید بر اساس schema رد شود، نه اینکه silently ignore شود.

### 19.3 چرخه دوم — Threat model و operational audit
بازبینی مجدد با فرض حمله و خرابی موارد زیر را به‌عنوان گیت قطعی تثبیت کرد:

1. parser هیچ‌گاه path را قبل از canonicalization و validation به filesystem نمی‌فرستد.
2. استخراج در یک staging directory تازه، با permission محدود و بدون symlink-following انجام می‌شود.
3. قبل از promotion، تمام فایل‌ها دوباره hash و path-check می‌شوند.
4. race/TOCTOU با directory handle امن و عملیات atomic تا حد پشتیبانی پلتفرم مهار می‌شود؛ اگر پلتفرم این ضمانت را ندهد، extraction به آن محیط BLOCKED است.
5. overwrite فایل موجود فقط با compare-and-swap بر اساس last-known hash مجاز است.
6. حذف واقعی هیچ‌گاه بخشی از extract عادی نیست.
7. مالکیت فایل‌ها، modeها و symlink targetها با allowlist کنترل می‌شوند.
8. lock باید stale-lock recovery امن داشته باشد؛ دو writer هم‌زمان مجاز نیستند.
9. journal باید امکان تشخیص commit کامل/ناقص را بدهد و داده محرمانه نداشته باشد.
10. CI از synthetic fixtures استفاده می‌کند و secrets را به parser tests نمی‌دهد.
11. dependency lockfiles، license، provenance و checksum برای ابزارهای build ثبت شوند.
12. build reproducibility علاوه بر ZIP، خروجی استخراج‌شده و generated manifests را نیز پوشش دهد.

### 19.4 دور نهایی Traceability و UX
- هر requirement دارای ID پایدار باشد؛ شناسه‌ها با تغییر عنوان عوض نشوند.
- هر requirement به decision، owner/module، test و evidence متصل باشد.
- در داشبورد/گزارش CLI، statusها با رنگ تنها منتقل نشوند و متن/آیکون نیز داشته باشند.
- گزارش‌های فارسی و RTL در UI/CLI به شکل خوانا باشند؛ مسیر فایل‌ها و شناسه‌های فنی با جهت مناسب نمایش داده شوند.
- CLI باید progress، cancel امن و خلاصه قابل فهم داشته باشد؛ cancel نباید staging معتبر قبلی را خراب کند.
- خطاها باید actionable باشند و کاربر را به file path و rule مربوط هدایت کنند.
- گزارش accessibility و performance باید با شرایط تست و نسخه ابزار همراه باشد.

### 19.5 نتیجه چرخه‌ها و حد کفایت
**چرخه 1:** یافته‌های grammar، deletion semantics، symlink/mode، dependency graph، size ceiling و path normalization شناسایی و در همین سند ادغام شد.

**چرخه 2:** سند اصلاح‌شده دوباره از منظر threat model، crash recovery، TOCTOU، concurrency، generated artifacts، provenance، traceability و UX بررسی شد. الزامات بالا به متن اضافه شدند.

**چرخه Traceability:** زنجیره Requirement → Decision → Module/File → Test → Evidence → Acceptance به‌عنوان الزام اجرایی تثبیت شد.

**وضعیت:** این سند در سطح طراحی و specification برای شروع فاز schema/prototype کفایت اولیه دارد؛ اما هنوز schema رسمی، parser، extractor، pilot و آزمون مستقل پیاده‌سازی نشده‌اند. بازبینی مستقل بیرونی انجام نشده است. پیش از انتقال کل مخزن، باید prototype با fixtures واقعی ساخته و توسط reviewer انسانی/مستقل بررسی شود. هر finding تازه باید به نسخه بعدی همین سند اضافه شود.


---

## 20. تصمیم معماری SFSS-001، baseline واقعی و اصلاحات اجرایی

### 20.1 تصمیم فرمت
پس از بررسی قابلیت parse، streaming، خطاهای delimiter، deduplication و قابلیت CI، فرمت اجرایی master به **UTF-8 JSON Lines** تغییر یافت:
- نام master آینده: 'SINGLE_SOURCE_OF_TRUTH.jsonl'.
- این فایل هنوز ساخته یا با سورس پروژه پر نشده است.
- این مگاپرامپت Markdown سند نیازمندی‌ها و تصمیمات است، نه master سورس.
- قرارداد دقیق JSONL در 'docs/SFSS_SCHEMA.md' قرار دارد.
- payloadها Base64 و blobها بر اساس SHA-256 deduplicate می‌شوند.
- برای ویرایش انسانی، tooling باید نمایش decoded/diff خوانا تولید کند؛ فایل master همچنان مرجع یگانه است.
- در v1 فقط regular files استخراج می‌شوند؛ symlink و special files تا طراحی/تست جداگانه BLOCKED هستند.

### 20.2 Baseline واقعی Git tree
درخت recursive Git در commit 'f752a403a090589f78d57d5e52517ddb48456508' کامل و بدون truncation دریافت شد:
- 1,464 فایل و 172 دایرکتوری.
- 118,282,047 bytes (112.80 MiB) مجموع payload فایل‌های tracked.
- 966 فایل در دسته‌بندی اولیه text candidate با 16,485,247 bytes.
- 55 فایل در دسته docs/evidence با 5,205,442 bytes.
- 394 فایل generated/package candidate با 86,975,761 bytes.
- 49 فایل binary/unknown candidate با 9,615,597 bytes.
- 272 گروه Git blob تکراری شناسایی شد.
- با حذف pathهای واضح public، app-dist/dist، ZIP و docs/evidence، 966 فایل متنی احتمالی با 15.72 MiB باقی می‌ماند؛ این فقط فیلتر اولیه است و allowlist مهاجرت محسوب نمی‌شود.
- unique blobهای این مجموعه 844 عدد و 15.41 MiB هستند؛ Base64 آن‌ها حدود 20.55 MiB خواهد شد، پیش از metadata.
- طبقه‌بندی بر اساس path و extension است، نه content scan. پس از secret scan، MIME scan و بازبینی owner ممکن است تغییر کند.

فایل شواهد:
- 'artifacts/sfss/baseline-inventory.json'
- 'docs/SFSS_BASELINE_INVENTORY.md'

هیچ فایل اصلی در این مرحله حذف، جابه‌جا یا بازنویسی نشده است.

### 20.3 نتیجه feasibility اولیه
یک master شامل تمام bytes فعلی مخزن، بدون فیلتر، حدود 112.80 MiB می‌شود و از حد پیشنهادی 80 MiB عبور می‌کند. اما بخش قابل توجهی از حجم، build output، ZIP و فایل‌های تکراری است. مجموعه متن‌های احتمالی پس از فیلتر pathهای واضح، حدود 15.72 MiB و با Base64 و dedup حدود 20.55 MiB است. بنابراین تک‌سندی برای canonical sourceهای متنی از نظر اندازه **محتمل و قابل prototype** است؛ هنوز اثبات نشده و تا content-aware classification و extraction test مجوز migration صادر نمی‌شود.

### 20.4 CI finding و remediation
در run '53180934024'، تمام static/typecheck/regression/package checks موفق شدند؛ job Clean WordPress and Elementor runtime به علت یک assertion شکست خورد:
'migration ledger schema is provisioned on plugin activation'.

Root cause در SRLC_Migration_Ledger::install_schema() بود:
- schema_is_ready() هم وجود فیزیکی جدول‌ها و هم ثبت schema version را مطالبه می‌کرد.
- install_schema() فقط در صورت true شدن همین تابع، schema version را ذخیره می‌کرد.
- در اولین نصب، option هنوز وجود نداشت؛ بنابراین شرط دوری مانع ثبت version می‌شد، درحالی‌که سه جدول ساخته شده بودند.

اصلاح در commit '4c437b42d15dbb0263f09ac28460eed40047e4ea':
- افزودن schema_tables_are_present() برای بررسی مستقل وجود فیزیکی جدول‌ها.
- ثبت/به‌روزرسانی schema version پس از تأیید جدول‌ها.
- سپس اجرای schema_is_ready() برای verification نهایی.
- migration داده همچنان غیرفعال و هیچ case/file mutation اضافه نشده است.

پس از اصلاح، standalone runtime workflow در run '53182016475' با conclusion success ثبت شد. این نتیجه تست مستقل Legal Core است؛ Productization runtime در آخرین snapshot هنوز در حال اجرا بود و باید جداگانه تأیید شود. خطاهای WordPress درباره post type nameهای بیش از 20 کاراکتر نیز در همان run مشاهده شده‌اند و همچنان finding مستقل برای inventory و رفع ایمن هستند.

### 20.5 چرخه ممیزی پس از baseline
- دور feasibility: raw repository size با source size اشتباه نشود؛ generated/public ZIP و mirrors از canonical source تفکیک شوند.
- دور format: Markdown delimiter format با JSONL strict جایگزین شد؛ schema رسمی مستقل اضافه شد.
- دور dedup: blob content بر اساس SHA-256 یک‌بار ذخیره شود ولی هر path منطقی رکورد مستقل داشته باشد.
- دور runtime: master از WordPress runtime جداست؛ extractor خروجی را به directory layout استاندارد بازمی‌سازد.
- دور safety: حذف، overwrite، symlink، secret و binary policy مستقل و fail-closed باقی می‌ماند.

### 20.6 گیت‌های باقی‌مانده
1. content-aware MIME scan و تشخیص واقعی text/binary.
2. secret scanning بدون ذخیره یا افشای secret در inventory.
3. owner-by-owner source/generated classification.
4. ثبت duplicate blob groups و علت duplicate paths.
5. formal parser implementation با duplicate JSON key rejection.
6. extractor با staging، no-follow، hash verification و atomic promotion.
7. unittest/fuzz/path traversal/crash tests.
8. round-trip pilot روی slice محدود.
9. بررسی مستقل انسانی/امنیتی.
10. سپس تصمیم برای مهاجرت مرحله‌ای.

**وضعیت این تصمیم:** specification v1 نوشته شده؛ prototype و pilot هنوز انجام نشده‌اند. مهاجرت کامل هنوز ممنوع است.


---

## 21. وضعیت prototype و شواهد اجرایی

در commit 'ee929fb8669f99e9c79cd33b64337e405b561b58':
- Validator/Extractor اولیه در 'scripts/sfss/sfss.py' پیاده‌سازی شد.
- تست‌ها در 'scripts/sfss/test_sfss.py' قرار گرفتند.
- CI مستقل در '.github/workflows/sfss-quality.yml' اضافه شد.
- workflow مربوط به SFSS با run '53183004846' موفق شد.
- Python compile، چهارده تست parser/security/extraction و CLI help contract موفق شدند.

قابلیت‌های موجود:
- parse سخت‌گیرانه JSONL و رد duplicate keys؛
- بررسی manifest digest، تعداد رکوردها، Base64، اندازه و SHA-256؛
- کنترل path traversal، absolute/drive/backslash، NFC، reserved names، case-fold collision و prefix collision؛
- کنترل dependency، duplicate/missing/unreferenced blob و tombstone conflict؛
- dry-run پیش‌فرض، عدم overwrite/delete، staging تازه، exclusive create، O_NOFOLLOW و hash verification؛
- promotion اتمیک no-replace از طریق Linux renameat2؛ در محیط فاقد این قابلیت، fail-closed؛
- drift check برای missing/changed/extra و symlink ancestor.

محدودیت‌های صریح:
1. packer پیاده‌سازی شده است؛ اما master کامل پروژه ساخته نشده. فقط master آزمایشی ۹ فایلی در CI به‌صورت موقت تولید می‌شود.
2. pack → validate → extract → drift برای یک pilot واقعی ۹ فایلی از مخزن در CI موفق شده است؛ full repository pack → master → extract هنوز ثابت نشده است.
3. decoded blobs فعلاً در حافظه نگهداری می‌شوند؛ master سقف 64 MiB، هر line سقف 17 MiB، هر blob سقف 12 MiB و مجموع decoded سقف 48 MiB دارد.
4. atomic no-replace فقط روی Linux پشتیبانی می‌شود؛ Windows/macOS تا پیاده‌سازی و تست primitive معادل BLOCKED هستند.
5. content-aware inventory و high-confidence secret scan پیاده‌سازی و اجرا شده‌اند؛ owner-approved allowlist، fuzzing، disk-full/crash/concurrency tests و independent security review هنوز باقی است.

فایل وضعیت:
'docs/SFSS_PROTOTYPE_STATUS.md'

این وضعیت prototype است، نه محصول آماده استفاده در توسعه روزانه و نه مجوز مهاجرت تمام سورس‌ها.


---

## 22. نتیجه اجرای packer، inventory محتوایی و pilot واقعی

### 22.1 Content-aware inventory
در refined revision '6dcca943db4c6263cdcd9ae3372b37227ab8a23e'، workflow با 1,513 فایل tracked اجرا شد:
- text/source candidate: 929 فایل، 11,794,492 bytes.
- documentation/evidence: 49 فایل، 5,203,622 bytes.
- generated/package: 492 فایل، 91,849,316 bytes.
- binary/unknown: 43 فایل، 10,425,679 bytes.
- duplicate blob groups: 272.
- unique blobs متن و مستندات: 890 عدد، 16,552,890 bytes.
- Base64 estimate: حدود 21.05 MiB پیش از metadata.
- scan errors: صفر.
- high-confidence secret pattern findings: صفر؛ این عدد اثبات نبودن secret نیست.
- public/logo.png و public/screenshot.png به‌درستی asset باینری طبقه‌بندی شدند، نه generated bundle.

Artifact موقت: run '53186480368'، artifact '18421065447'. گزارش ماندگار:
- 'docs/SFSS_CONTENT_AWARE_AUDIT_2027-01-01.md'
- 'artifacts/sfss/content-aware-summary.json'

### 22.2 Generated source mirrors
فایل‌های زیر generated هستند:
- 'src/data/wordPressPluginFiles.ts' از 'scripts/sync-plugin-to-ts.cjs'.
- 'src/data/wordPressThemeFiles.ts' از 'scripts/sync-theme-to-ts.cjs'.
- 'standalone-themes/' از 'scripts/convert-to-standalone-themes.cjs'.

دستورهای package dev/build به 'bun run sync:all' متصل شدند. Productization workflow دو بار sync:all را اجرا و hash خروجی‌ها را مقایسه می‌کند. اولین تلاش فقط به‌دلیل stale بودن snapshotهای commitشده fail شد؛ گیت به آزمون deterministic output تغییر یافت. اجرای مجدد این گیت هنوز باید PASS شود.

### 22.3 Packer و source manifest
- فرمان 'pack' با allowlist صریح پیاده‌سازی شد.
- فایل‌ها با no-follow dirfd reads خوانده می‌شوند.
- regular file، UTF-8، عدم وجود NUL، size cap و secret-pattern scan بررسی می‌شود.
- blobs بر اساس SHA-256 deduplicate و به ترتیب deterministic نوشته می‌شوند.
- خروجی جدید است؛ overwrite master موجود در v1 پشتیبانی نمی‌شود.
- secret match فقط category/path را نشان می‌دهد و مقدار را افشا نمی‌کند.

### 22.4 Pilot واقعی
Manifest آزمایشی:
'scripts/sfss/pilot-manifest.json'

۹ فایل واقعی از کد SFSS، تست‌ها، package config، workflow و docs انتخاب شد. Workflow:
1. pack
2. validate
3. extract به دایرکتوری موقت تازه
4. check-drift

در run '53186480368'، مرحله repository source pack and extraction pilot با conclusion success ثبت شد: ۹ فایل، ۹ blob، 73,052 decoded bytes، master برابر 102,721 bytes و SHA-256 برابر '024068e28def43fbacb226afae7aae90aa4056652305c04317037a522bb340a3'. validate، extract و drift-clean همگی PASS شدند. این یک round-trip واقعی کوچک است، نه full repository migration.

### 22.5 گیت‌های بعدی
1. Productization deterministic generated-mirror check باید PASS شود.
2. parser/packer با fuzz، crash، disk-full و concurrency تست شود.
3. owner-reviewed source manifest برای کل مخزن ساخته شود.
4. binary assets و license/provenance registry تکمیل شود.
5. pilot بزرگ‌تر با Elementor، Gutenberg، Theme، Plugin و tests اجرا شود.
6. full master فقط پس از count/bytes/hash/mode reconciliation و تأیید انسانی ساخته شود.

**نتیجه:** feasibility برای یک master واحد متنی قوی‌تر شده و pilot موفق است؛ full migration همچنان مجاز نیست.


---

## 23. آخرین وضعیت Productization و runtime

روی latest-head run '53186106839':
- Static, TypeScript, regression and package checks: **SUCCESS**.
- TypeScript validation: PASS.
- PHP syntax and MCP bridge contract: PASS.
- Generated WordPress source mirrors reproducibility (دو بار sync:all و hash compare): PASS.
- React/WordPress assets build: PASS.
- Standalone theme mirrors generation: PASS.
- Canonical theme/plugin ZIP packaging: PASS.
- Full regression suite: PASS.
- Private artifact storage isolation/integrity: PASS.
- Release checksums and package existence: PASS.
- Upload of canonical package artifacts: PASS.

Clean WordPress and Elementor runtime در همان run هنوز در حال اجرا بود؛ Legal Core runtime run '53186106983' نیز در آخرین مشاهده در جریان بود. بنابراین فقط static/build/package job را SUCCESS می‌دانیم، نه کل Productization یا تمام runtime matrix را.

### تصمیم
1. generated mirror files از canonical source حذف محتوایی می‌شوند، اما generator scripts و inputs در master می‌مانند.
2. dev/build قبل از Vite، sync:all اجرا می‌کنند.
3. standalone theme mirrors در CI از generator ساخته می‌شوند.
4. full master تا پایان runtime gateها، source-owner review، asset/license registry و pilot بزرگ‌تر ساخته نمی‌شود.


---

## 24. اصلاح طبقه‌بندی public assets

ممیزی دوم نشان داد که طبقه‌بندی کل پوشه public به‌عنوان generated بیش از حد کلی بود. مسیرهای public/app-dist، public/themes و ZIPها generated/package باقی می‌مانند؛ اما public/logo.png و public/screenshot.png دارایی‌های باینری منبع‌اند و در inventory refined به binary/unknown منتقل شدند. این دو asset دارای blobهای تکراری در مسیرهای دیگر هستند و در master آینده باید با یک blob و چند file record بازنمایی شوند، مشروط به تأیید license/provenance.

این اصلاح در 'scripts/sfss/inventory.py' و regression test مربوطه ثبت شد. نتیجه latest refined inventory در run '53186480368' موفق است.


---

## 25. آخرین شواهد تست روی revision پالایش‌شده

در revision کد '01bd3776f451a4dcf84c304551c9402144ff85e5':
- SFSS workflow '53186480368': SUCCESS؛ 25 tests PASS؛ pilot 9-file PASS؛ content inventory 1,513-file PASS.
- Legal Core runtime workflow '53186480045': SUCCESS.
- PHP Quality workflow '53186480152': SUCCESS.
- Productization workflow '53186479986': static/build/package job SUCCESS شامل deterministic mirror check، build، package و full regression؛ clean WordPress/Elementor runtime job با commit بعدی cancel شد، نه اینکه failure محصول ثبت کرده باشد.
- در latest head، workflowهای جدید در حال اجرا هستند؛ وضعیت نهایی آن‌ها باید جداگانه fetch شود.

نتیجه: زیرساخت SFSS و pilot واقعی کوچک در CI تأیید شده‌اند. محصول کامل تک‌سندی و انتقال کل مخزن هنوز تکمیل نشده است.


---

## 26. الزام پوشش کامل مسیرها — schema v2

ممیزی feasibility نشان داد JSONL v1 برای pilot متن کافی است، اما برای پوشش کامل repository کافی نیست؛ چون binary assets و generated outputs را به‌صورت payload یا lifecycle record در master نمایش نمی‌دهد. این خلأ باید قبل از full source manifest حل شود.

ADR مصوب طراحی:
'SFSS_SCHEMA_V2_ADR.md'

در schema v2 هر tracked path باید دقیقاً یک disposition داشته باشد:
- file: سورس/تنظیمات/مستندات متنی با blob؛
- asset: تصویر/فونت/رسانه باینری با MIME، SHA-256، license، provenance و blob یا immutable private asset reference؛
- generated: خروجی بازتولیدشدنی با generator ID، script، inputs، toolchain و expected hash/size؛
- excluded: مسیر مستثنا با policy ID، دلیل، owner و evidence؛ هیچ wildcard exclusion بی‌توضیح مجاز نیست؛
- tombstone: حذف پیشنهادی که هرگز در extraction عادی اجرا نمی‌شود.

پیش از full master:
1. v2 manifest و parser با exact schema ساخته شود.
2. همه tracked paths به source/asset/generated/external/ignored-with-reason نگاشت شوند.
3. هیچ فایل بدون disposition باقی نماند.
4. باینری‌ها فقط پس از license/provenance review وارد شوند.
5. generated outputs با generator registry و deterministic hashes ثبت شوند.
6. pack → validate → extract → build → generated-drift برای یک slice شامل PHP، Elementor، Gutenberg، binary assets و generated outputs اجرا شود.
7. فقط پس از count/hash/size/mode reconciliation و security review، full master ساخته شود.

**وضعیت:** ADR طراحی ثبت شده؛ schema v2 هنوز پیاده‌سازی نشده. JSONL v1 فقط pilot محسوب می‌شود و نباید برای full repository master استفاده شود.


---

## 27. تأیید نهایی چرخه Pilot و Runtime در latest branch head

در PR head '6df1e8f9c6bb02c698bbf57fa0b5061974a8cffb':

### SFSS Source Master Quality — run '53187423954'
- 25 تست parser/security/inventory موفق.
- pilot شامل ۱۰ فایل و ۱۰ blob؛ 80,376 decoded bytes.
- master آزمایشی 113,036 bytes، SHA-256: '019cdcb4809743a71026ade29e60fcf95c0a46dab9a515e96b95b251addd2e66'.
- validate: 10 files/10 blobs؛ extract موفق؛ drift report clean.
- content-aware inventory: 1,514 tracked files؛ 0 scan error؛ 0 high-confidence secret finding.

### Productization Quality Gates — run '53187424245'
هر دو job **SUCCESS**:
- Static/TypeScript/PHP checks.
- Generated source mirror reproducibility.
- React/WordPress build.
- Standalone theme generation و ساخت ZIPهای اصلی.
- Regression، private artifact، checksum و package verification.
- Clean WordPress و Elementor runtime.

Runtime evidence:
- هشت standalone theme ZIP نصب و فعال شدند.
- Legal Core activation و ACL موفق.
- private document upload/download/deletion over HTTP موفق.
- 31 Elementor widgets و template fixtures در harness بررسی شدند.
- live Elementor widgets، Gutenberg blocks و template catalog موفق.
- MCP OAuth/PKCE/tools/token revocation موفق.
- email OTP و abuse protection موفق.
- Elementor React asset enqueue موفق.
- updater callback و WordPress HTTP runtime موفق.

### سایر workflowها
- Legal Core runtime run '53187423948': SUCCESS.
- PHP Quality run '53187423945': SUCCESS.

**نتیجه:** pilot کوچک تک‌سندی و Productization/runtime matrix فعلی موفق شده‌اند. full-project master هنوز ایجاد نشده؛ schema v2، asset/license registry، owner-reviewed path dispositions، fuzz/failure tests و independent security review همچنان پیش‌نیازند.
