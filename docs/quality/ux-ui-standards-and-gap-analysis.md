# ممیزی استانداردهای UX/UI و شکاف‌های محصول SedRazavi

**تاریخ ممیزی:** 2026-12-25  
**دامنه:** پوسته اصلی، Elementor Addon Suite، React management cockpit، پورتال مشتری، Gutenberg و بسته‌های مستقل  
**مبنای ارزیابی:** بررسی ایستا و کد منبع؛ این سند ادعای تست بصری مرورگر یا انطباق قطعی WCAG ندارد.

## استانداردهای مرجع

1. **W3C WCAG 2.2 AA**: چهار اصل Perceivable، Operable، Understandable و Robust؛ معیارهای کنتراست، فوکوس، هدف لمسی، reflow، پیام خطا و احراز هویت قابل دسترس.
2. **WAI-ARIA Authoring Practices Guide**: الگوهای قابل اتکای منو، تب، dialog، accordion، notification، keyboard interaction، نام و توضیح قابل دسترس و landmark.
3. **WordPress Accessibility & Coding Standards**: HTML معنایی، skip link، label واقعی فرم، ترتیب فوکوس، کنتراست، escaping/sanitization و سازگاری با هسته.
4. **IBM Carbon Design System**: توکن‌های رنگ، تایپوگرافی و فاصله؛ تعریف حالت‌های hover/focus/selected/disabled/error؛ قرارداد رفتاری و responsive هر کامپوننت.
5. **GOV.UK Design System**: راهنمایی فرم، خطای کنار فیلد و خلاصه خطا با انتقال فوکوس، وضعیت خالی و پیام‌های عملیاتی روشن.
6. **Nielsen Norman Group heuristics**: نمایش وضعیت سیستم، تطبیق با زبان کاربر، کنترل و آزادی، سازگاری، پیشگیری از خطا، شناسایی به‌جای یادآوری و بازیابی از خطا.
7. **Google Core Web Vitals**: هدف صدک ۷۵ برای LCP ≤ 2.5s، INP ≤ 200ms و CLS ≤ 0.1، جداگانه برای موبایل و دسکتاپ.
8. **Elementor Developer API**: استفاده از regular/responsive/group controls، کنترل‌های شرطی و Global Styles به‌جای تنظیمات پراکنده و غیرقابل پیش‌بینی.

## یافته‌های کد

### موارد موجود و مثبت
- توکن‌های مرکزی در elementor-addon-suite/assets/tokens.json و CSS variables برای تم روشن/تاریک، تایپوگرافی فارسی، فاصله، شعاع، سایه و RTL/LTR وجود دارد.
- قواعد focus-visible، کاهش حرکت، forced-colors و هدف‌های لمسی در CSS افزونه وجود دارند.
- wordpress-theme/theme.json رنگ‌های دسترس‌پذیر را تا حدی در Gutenberg عرضه می‌کند.
- تست‌های قراردادی UX، کنتراست و responsive/accessibility در CI وجود دارند.
- ویجت‌ها و بسته‌های Elementor و پوسته دارای تست‌های ساخت و اجرای تمیز وردپرس هستند.

### شکاف‌های با اولویت بالا
1. **دوگانگی توکن‌ها:** پالت wordpress-theme/theme.json شامل رنگ‌های Obsidian/Cyan است، درحالی‌که توکن canonical افزونه از Navy/Gold/Blue استفاده می‌کند. این اختلاف در Gutenberg، Elementor و پوسته، ظاهر و معنای رنگی را ناهماهنگ می‌کند.
2. **داده نمایشی در مسیر عملیاتی:** src/components/ClientPortalView.tsx داده‌های نمونه موکل، شماره پرونده، اطلاعات شخصی، اسناد و مبالغ را در سطح کامپوننت دارد و حالت نمایشی صریحی ندارد.
3. **داده اولیه ساختگی داشبورد:** LawyerDashboard.tsx از CASES_INITIAL_DATA به‌عنوان داده اولیه استفاده می‌کند؛ prop به نام serverContext وجود دارد اما اتصال داده به‌صورت کامل انجام نشده است.
4. **آمار و فعالیت‌های ساختگی:** AttorneyExecutiveDashboard.tsx داده‌های ترافیک، یادآورها، فعالیت‌ها و محبوبیت خدمات را به‌صورت ثابت تعریف می‌کند. در محیط عملیاتی نباید این مقادیر با داده واقعی اشتباه گرفته شوند.
5. **قرارداد حالت‌های رابط:** برای تمام ماژول‌ها باید loading، empty، error، success، disabled، permission-denied و stale-data به‌صورت یکسان تعریف شوند.
6. **تست UX ناکامل:** تست‌های static قراردادها را می‌سنجند اما جایگزین آزمون مرورگر، صفحه‌کلید، screen reader، zoom/reflow و آزمون کاربر نیستند. CI باید این محدودیت را صریح نگه دارد و در فاز بعد آزمون مرورگر/axe اضافه شود.
7. **یکپارچگی ویرایشگر:** Gutenberg و Elementor باید از یک palette، type scale، spacing scale و semantic status colors استفاده کنند؛ کاربران نباید برای یک مفهوم دو رنگ یا دو نام متفاوت ببینند.

## تصمیم‌های طراحی و اجرایی

- elementor-addon-suite/assets/tokens.json منبع مرجع توکن‌های طراحی باقی می‌ماند؛ theme.json باید palette و presets هم‌ارز آن را ارائه کند.
- پالت شامل رنگ‌های semantic برای متن/پس‌زمینه روشن و تاریک، primary، secondary، accent و وضعیت‌ها باشد. رنگ صرفاً تزئینی برای انتقال وضعیت کافی نیست؛ متن/آیکون/label نیز لازم است.
- تایپوگرافی Vazirmatn با line-height مناسب فارسی، fluid type و scale مشخص تعریف شود.
- spacing scale در Gutenberg با همان مقیاس CSS tokens همسو شود.
- نمونه‌داده فقط با demoMode === true مجاز است. حالت پیش‌فرض عملیاتی باید داده سرور را مصرف کند و در نبود داده، empty state صادقانه نشان دهد.
- داده مشتری، پیام، سند، وضعیت پرونده و اطلاعات مالی نباید با localStorage یا state محلی به‌عنوان ذخیره‌سازی واقعی جا زده شوند.
- هدف تعامل لمسی داخلی 44×44 CSS px است؛ حداقل WCAG 2.2 AA و استثناهای معیار جداگانه بررسی شوند.
- برای متن عادی نسبت کنتراست 4.5:1 و برای اجزای غیرمتنی/متن بزرگ 3:1 رعایت شود.
- تمام جهت‌ها با CSS logical properties و dir واقعی مدیریت شوند.
- هر کامپوننت باید state matrix شامل default, hover, focus-visible, active, selected, disabled, loading, error و empty داشته باشد.

## اولویت‌ها

| اولویت | کار | معیار پذیرش |
|---|---|---|
| P0 | حذف نمایش پیش‌فرض داده جعلی از پورتال و داشبورد | بدون demo flag هیچ داده نمونه یا هویت ساختگی render نشود |
| P0 | همسان‌سازی theme.json با توکن مرجع | تست خودکار palette و spacing/type presets را تطبیق دهد |
| P1 | قرارداد حالت‌های empty/loading/error و پیام‌های قابل دسترس | تست قرارداد و markup قابل آزمون |
| P1 | گسترش تست‌های UX و ریسپانسیو | CI تست‌های static و runtime را اجرا کند |
| P2 | آزمون مرورگر با axe و keyboard flows | تست روی viewportهای 320، 360، 768، 1024 و desktop |
| P2 | پایش Core Web Vitals | داده میدانی صدک 75، جدا برای mobile/desktop |
| P2 | کتابخانه Figma/Storybook و مستندات کامپوننت | tokens و variantها با کد همگام بمانند |

## منابع رسمی
- https://www.w3.org/TR/WCAG22/
- https://www.w3.org/WAI/ARIA/apg/
- https://developer.wordpress.org/coding-standards/wordpress-coding-standards/accessibility/
- https://developer.wordpress.org/themes/global-settings-and-styles/
- https://carbondesignsystem.com/
- https://design-system.service.gov.uk/components/
- https://www.nngroup.com/articles/ten-usability-heuristics/
- https://web.dev/articles/vitals
- https://developers.elementor.com/docs/editor-controls/

## محدودیت ممیزی
این ممیزی مبتنی بر کد منبع و مستندات رسمی است. ادعای WCAG 2.2 AA conformance، کیفیت نهایی بصری، سازگاری screen reader یا تحقق Core Web Vitals تنها پس از آزمون انسانی/ابزاری در محیط واقعی مجاز است.

## اجرای اصلاحات در PR 17

- پالت Gutenberg با توکن‌های مرجع همسو شد؛ spacing scale و fluid typography به تنظیمات ویرایشگر اضافه شد.
- پل CSS توکن‌ها برای خود محیط ویرایشگر Gutenberg ساخته و با add_editor_style بارگذاری شد.
- سه primitive قابل استفاده مجدد React اضافه شد: FeedbackState، StatCard و StatusBadge؛ پیام‌های loading/error/empty نقش و aria-live دارند.
- پورتال مشتری و داشبورد وکیل از REST API وردپرس، nonce و درخواست same-origin برای دریافت پرونده‌های مجاز استفاده می‌کنند.
- داده نمونه پورتال، آمار و نرخ موفقیت، یادآورها و نمودار حوزه‌های تخصصی فقط در demo mode قابل نمایش‌اند.
- نقش پیش‌فرض رابط React به client تغییر کرد و در نبود context مجوز، دسترسی UI به‌صورت fail-closed است.
- ارسال پیام، بارگذاری سند و ذخیره پروفایل در نبود endpoint واقعی موفقیت کاذب گزارش نمی‌کنند.

**وضعیت آزمون:** TypeScript، UX/UI contracts، full regression، ساخت بسته‌ها، checksum، disposable WordPress/WP-CLI E2E و MCP OAuth runtime در CI موفق شدند. آزمون بصری و screen reader روی سایت مقصد هنوز به‌صورت دستی انجام می‌شود.
