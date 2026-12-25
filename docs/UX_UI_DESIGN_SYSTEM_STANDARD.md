# UX/UI & Design System Production Standard
## SedRazavi Platform — نسخه اجرایی 2026

**وضعیت:** استاندارد الزام‌آور برای طراحی‌های جدید و بازطراحی‌های بعدی  
**دامنه:** وب‌سایت‌های وردپرسی، پوسته‌ها، افزونه Elementor، بلوک‌های Gutenberg، داشبورد مدیریت، کتابخانه قالب‌ها و جریان درون‌ریزی  
**هدف انطباق:** WCAG 2.2 AA به‌عنوان معیار پایه؛ این سند به‌تنهایی گواهی انطباق محسوب نمی‌شود.

---

## 1. اصول محصول و تجربه کاربر

1. **User outcome first:** هر صفحه/کامپوننت باید یک وظیفه اصلی و معیار موفقیت مشخص داشته باشد.
2. **Progressive disclosure:** تنظیمات پیشرفته پنهان/مرحله‌بندی شوند؛ کاربر تازه‌کار با تنظیمات ضروری شروع کند.
3. **Consistency:** یک الگوی تعاملی برای یک مسئله؛ از ساخت کنترل‌های مشابه با رفتار متفاوت جلوگیری شود.
4. **Predictability:** نتیجه هر اقدام، هزینه/اثر آن و راه بازگشت قبل از تأیید روشن باشد.
5. **Recoverability:** خطاها باید قابل فهم، قابل اصلاح و بدون از دست رفتن داده باشند.
6. **Performance is UX:** بارگذاری، پاسخ‌گویی، پایداری بصری و عملکرد موبایل بخشی از کیفیت طراحی هستند.
7. **Accessibility by default:** دسترس‌پذیری در طراحی و معماری لحاظ شود، نه به‌عنوان اصلاح انتهای پروژه.
8. **Native-first:** رابط‌های اصلی باید با الگوهای بومی WordPress، Elementor و Gutenberg سازگار باشند؛ React فقط برای قابلیت تعاملی که ارزش واقعی دارد و با بارگذاری مشروط.
9. **Content-first:** متن واقعی فارسی/انگلیسی، داده بلند، خطا، مقدار خالی و نام‌های طولانی در طراحی آزمایش شوند.
10. **Evidence over claims:** وضعیت هر قابلیت فقط با شواهد تست و نسخه/commit مشخص شود.

## 2. استانداردها و منابع مرجع

- W3C **WCAG 2.2 AA**: معیارهای قابل‌آزمون برای ادراک‌پذیری، عملکردپذیری، فهم‌پذیری و استحکام.
- W3C **ATAG 2.0**: برای ابزارهای تولید محتوا؛ به‌ویژه کمک به نویسندگان برای ساخت محتوای دسترس‌پذیر.
- WordPress Coding Standards و WordPress Accessibility Coding Standards.
- WordPress Theme Handbook و Plugin Handbook.
- GOV.UK Design System: استفاده از الگوهای اثبات‌شده برای فرم، خطا، تأیید، ناوبری و صفحات وضعیت.
- Core Web Vitals: LCP، INP و CLS در داده واقعی و آزمایشگاهی.
- OWASP ASVS و OWASP Top 10 برای مرزهای امنیتی رابط‌ها، احراز هویت، ورودی‌ها و مدیریت نشست.
- Schema.org و مستندات Google Search Central برای داده ساخت‌یافته؛ فقط در مواردی که محتوای واقعی واجد شرایط است.

هر نسخه باید شماره نسخه استانداردها، تاریخ بازبینی و تغییرات معیارها را ثبت کند. معیارهای حقوقی/مقرراتی بر اساس بازار هدف و کشور مشتری جداگانه بررسی شوند.

## 3. معماری Design System

### 3.1 لایه‌ها
- **Foundations:** رنگ، تایپوگرافی، فاصله، شبکه، اندازه‌ها، شعاع، سایه، مرز، حرکت و نقاط شکست.
- **Primitives:** Button، Link، Icon، Input، Select، Checkbox، Radio، Switch، Badge، Tooltip، Spinner، Skeleton.
- **Patterns:** Header، Navigation، Breadcrumb، Search، Filter، Form، Dialog، Toast، Tabs، Accordion، Pagination، Empty state، Error summary.
- **Product components:** Template card، Widget card، Compatibility panel، Import stepper، Site connection, Version history، Audit log.
- **Page templates:** Library، detail، dashboard، onboarding، settings، support، legal service pages.
- **Adapters:** نگاشت همان توکن‌ها و اصول به Elementor controls، Gutenberg block styles، WordPress admin و frontend.

### 3.2 Design tokens
توکن‌ها باید منبع واحد حقیقت داشته باشند و در CSS variables، Elementor global styles و بلوک‌ها همگام بمانند:
- color: `canvas`, `surface`, `surface-raised`, `text-primary`, `text-muted`, `border`, `brand`, `success`, `warning`, `danger`, `focus`.
- typography: خانواده، اندازه، وزن، line-height، letter-spacing، متن بدنه، عنوان، label، caption و code.
- spacing: مقیاس پایه 4/8؛ بدون مقادیر تصادفی تکراری.
- layout: container widths، grid columns، gutters، breakpoints.
- shape/elevation: radius، border width، shadow levels.
- motion: duration، easing، reduced-motion overrides.
- z-index: لایه‌های محتوا، sticky، dropdown، overlay و modal با جدول مرکزی.

مقادیر معنایی استفاده شوند؛ رنگ خام و فاصله خام در کامپوننت‌ها ممنوع مگر برای موارد استثنایی مستند. تم روشن/تیره و رنگ برند باید بدون تغییر markup قابل اعمال باشند.

### 3.3 فارسی، RTL و چندزبانه
- جهت صفحه از locale وردپرس و `is_rtl()` تعیین شود؛ هرگز RTL در HTML/CSS به‌صورت سراسری hardcode نشود.
- از CSS logical properties مانند `margin-inline`، `padding-inline`، `inset-inline` استفاده شود.
- ترتیب DOM معنایی باقی بماند؛ صرفاً برای ظاهر، ترتیب خواندن/صفحه‌کلید معکوس نشود.
- اعداد، تاریخ، واحد پول، تلفن، ایمیل، URL و متن ترکیبی فارسی/لاتین در تست‌ها حضور داشته باشند.
- فونت فارسی دارای مجوز، وزن‌های لازم و fallback مناسب تعریف شود؛ بارگذاری فونت بهینه و subset شود.
- ترجمه رشته‌ها با text domain و توابع i18n وردپرس؛ ترجمه اصطلاح حقوقی/تخصصی باید با locale و حوزه قضایی تطبیق داشته باشد، نه ترجمه لفظی.
- تست‌های RTL و LTR باید مستقل و در تمام نقاط شکست اجرا شوند.

## 4. الزامات دسترس‌پذیری — WCAG 2.2 AA

### 4.1 ادراک‌پذیری
- کنتراست متن معمولی حداقل 4.5:1 و متن بزرگ حداقل 3:1؛ اجزای UI و focus indicator حداقل 3:1 نسبت به رنگ مجاور.
- اطلاعات فقط با رنگ منتقل نشود؛ آیکون/متن/الگو نیز ارائه شود.
- تصاویر معنادار alt توصیفی، تصاویر تزئینی alt خالی؛ تصاویر پیچیده توضیح متنی داشته باشند.
- ویدئوهای ضروری زیرنویس و در صورت نیاز transcript داشته باشند.
- بزرگ‌نمایی 200% و reflow در عرض 320 CSS px بدون اسکرول افقی غیرضروری.
- اندازه متن، فاصله خطوط و فاصله پاراگراف‌ها بدون از دست رفتن محتوا قابل افزایش باشد.

### 4.2 عملکردپذیری
- تمام عملکردها با صفحه‌کلید قابل دسترسی باشند؛ ترتیب Tab منطقی و focus قابل مشاهده باشد.
- هیچ keyboard trap وجود نداشته باشد؛ modal focus را مدیریت و پس از بسته شدن به trigger بازگرداند.
- هدف‌های تعاملی حداقل WCAG 2.2 AA (24×24 CSS px با استثناهای معیار) و در موبایل ترجیحاً 44×44 px باشند.
- drag-only تعاملات جایگزین صفحه‌کلیدی/دکمه‌ای داشته باشند.
- حرکت خودکار قابل توقف باشد؛ برای `prefers-reduced-motion` انیمیشن غیرضروری حذف شود.
- shortcutهای تک‌حرفی قابل خاموش‌کردن/تغییر یا فقط در focus context فعال باشند.

### 4.3 فهم‌پذیری
- label پایدار برای هر ورودی؛ placeholder جای label را نگیرد.
- خطا نزدیک ورودی و در خلاصه خطاها با لینک به فیلد نمایش داده شود.
- خطا، قالب مورد انتظار و راه اصلاح را روشن بیان کند؛ داده صحیح قبلی بی‌دلیل پاک نشود.
- عملیات حساس، مالی، حذف یا انتشار نیازمند بازبینی/تأیید و امکان لغو مناسب باشد.
- زبان صفحه و تغییر زبان صحیح اعلام شود؛ پیام‌ها jargon غیرضروری نداشته باشند.

### 4.4 استحکام
- HTML معنایی و landmarkهای استاندارد؛ headingها بدون پرش ناموجه.
- کنترل‌ها name/role/value قابل تشخیص برای فناوری کمکی داشته باشند.
- ARIA فقط در نبود semantics بومی و مطابق الگوی معتبر استفاده شود.
- وضعیت async با live region مناسب اعلام شود؛ focus بی‌دلیل جابه‌جا نشود.

### 4.5 ATAG برای محیط سازنده
در تجربه مدیریت/ویرایش، کاربر را به افزودن alt، ساختار heading درست، لینک توصیفی، caption، جدول دسترس‌پذیر و متن واضح تشویق کنید. هشدارها آموزشی و غیرمسدودکننده باشند مگر در موارد حیاتی.

## 5. استاندارد کامپوننت‌ها

هر کامپوننت قبل از انتشار باید:
- نام، کاربرد، موارد عدم استفاده، anatomy و API مشخص داشته باشد.
- variant، size، state، responsive behavior و content rules مستند داشته باشد.
- stateهای default، hover، focus-visible، active، disabled، loading، success، error و empty را پوشش دهد.
- keyboard interaction و screen-reader announcement تعریف شده داشته باشد.
- متن کوتاه/بلند، RTL/LTR، viewport کوچک و zoom آزمایش شود.
- بدون وابستگی غیرضروری به JS کارکرد پایه داشته باشد.
- در frontend، editor و admin فقط در صورت نیاز همان ظاهر/رفتار سازگار را حفظ کند.

### 5.1 الگوهای ضروری
- Button: یک primary action در هر ناحیه؛ متن فعل‌محور؛ disabled با دلیل در صورت نیاز.
- Form: label، hint، required state، inline validation، error summary، حفظ ورودی و success confirmation.
- Dialog: عنوان، توضیح، close، focus trap، Escape، focus return و کنترل scroll.
- Toast: برای پیام غیرحیاتی؛ خطای مهم فقط toast نباشد.
- Navigation: skip link، active state، breadcrumb در عمق مناسب، موبایل قابل استفاده با کیبورد.
- Table/list: caption/headers، empty state، sort state قابل اعلام و overflow کنترل‌شده.
- Search/filter: clear، no-results، تعداد نتایج، حفظ فیلترها و URL قابل اشتراک در صورت نیاز.
- Import/install: مراحل واضح، پیش‌نیازها، permission review، progress، نتیجه، failure recovery و rollback.

## 6. تجربه اختصاصی محصول

### 6.1 کتابخانه قالب و ویجت
- جستجو، فیلتر بر اساس نوع/صنعت/سازگاری، مرتب‌سازی و reset فیلترها.
- کارت شامل عنوان، توضیح کوتاه، تصویر واقعی، نوع دارایی، نسخه، نیازمندی‌ها و وضعیت تأیید.
- جزئیات شامل preview دسکتاپ/تبلت/موبایل، فهرست وابستگی‌ها، changelog، مجوز، حجم، تاریخ به‌روزرسانی و وضعیت امنیتی.
- وضعیت‌های Verified، Unverified، Deprecated و Incompatible تعریف عملیاتی داشته باشند؛ Unverified قابل نصب نباشد.
- skeleton، empty، error، offline و pagination واقعی وجود داشته باشد.

### 6.2 درون‌ریزی و نصب
- قبل از تغییر، خلاصه تغییرات، وابستگی‌ها، سطح دسترسی، نسخه فعلی و اثر احتمالی نشان داده شود.
- نصب idempotent، atomic و قابل گزارش باشد؛ شکست نباید سایت را نیمه‌نصب رها کند.
- rollback و ثبت audit event با شناسه عملیات ارائه شود.
- credentialها کوتاه‌عمر، محدود و هرگز در UI/log افشا نشوند.
- پیام موفقیت شامل موارد نصب‌شده و اقدام بعدی باشد؛ پیام خطا شامل علت و مسیر بازیابی.

### 6.3 داشبورد و تنظیمات
- اطلاعات مهم در اولویت؛ کارت‌های KPI فقط در صورت اقدام‌پذیری.
- تنظیمات بر اساس task و گروه‌بندی؛ توضیح اثر، مقدار پیش‌فرض و reset.
- destructive action با تأیید صریح، نام منبع و مسیر بازیابی.
- قابلیت‌های غیرفعال با دلیل، پیش‌نیاز و مسیر فعال‌سازی مشخص شوند.

### 6.4 Elementor و Gutenberg
- ویجت بومی Elementor از Widget_Base، controls واقعی و render مستقل استفاده کند.
- کنترل responsive در صورت نیاز واقعی، global styles و style controls سازگار باشند.
- block.json، ثبت سمت سرور و render callback برای بلوک‌های داینامیک.
- قالب Elementor با import واقعی، open، edit، save و frontend render اثبات شود.
- PHP template با Elementor template یکی فرض نشود.
- وقتی Elementor نصب نیست، پوسته/افزونه fatal ندهد و قابلیت‌های مستقل WordPress کار کنند.

## 7. Responsive و رفتار صفحه

نقاط تست مرجع: 320، 360، 375، 390، 414، 768، 1024، 1280، 1440 و 1920 CSS px.
- طراحی mobile-first؛ breakpoint بر اساس شکست محتوا، نه مدل دستگاه.
- هیچ متن/دکمه/منو/جدول از viewport بیرون نزند.
- nav موبایل قابل استفاده با لمس و صفحه‌کلید باشد؛ scroll lock فقط هنگام overlay باز.
- sticky/fixed CTA مزاحم محتوا، focus یا safe area دستگاه نشود.
- grid به‌صورت طبیعی collapse شود؛ ترتیب محتوا حفظ شود.
- تصاویر aspect ratio ثابت، responsive source و lazy loading برای پایین صفحه؛ LCP image بی‌جهت lazy نشود.

## 8. حرکت، تعامل و بازخورد
- انیمیشن برای توضیح تغییر وضعیت، نه تزئین دائمی.
- duration پیش‌فرض کوتاه و ثابت؛ احترام به reduced motion.
- hover تنها راه کشف قابلیت نباشد.
- هر کلیک بازخورد داشته باشد: loading، success، error یا disabled explanation.
- از تغییر layout ناگهانی، scroll hijacking و autoplay غیرضروری پرهیز شود.

## 9. Performance budgets (اهداف اولیه محصول)

در داده میدانی Core Web Vitals هدف «Good»:
- LCP ≤ 2.5s
- INP ≤ 200ms
- CLS ≤ 0.1

اهداف مهندسی تکمیلی:
- JS/CSS فقط در صفحات نیازمند enqueue شود؛ React bundle در صفحه عادی Elementor/WordPress بارگذاری نشود.
- critical CSS و fontها محدود و بهینه؛ تصاویر WebP/AVIF با ابعاد صحیح.
- third-party scripts با دلیل، مالک، هزینه و روش خاموش‌سازی ثبت شوند.
- تست روی موبایل میان‌رده و شبکه کند انجام شود.
- بودجه حجم bundle و تعداد درخواست‌ها برای هر محصول/صفحه ثبت شود؛ افزایش بودجه نیازمند تصمیم مستند است.

## 10. Design QA و تست

### قبل از توسعه
- user journey، task، persona مبتنی بر شواهد و معیار موفقیت.
- wireframe و prototype برای جریان‌های پرریسک.
- بررسی content design، حالت‌های خطا و edge cases.
- design review با frontend/backend و دسترس‌پذیری.

### هنگام توسعه
- Storybook یا کاتالوگ معادل برای کامپوننت‌های مستقل در صورت تناسب معماری.
- visual states و responsive snapshots.
- lint توکن‌ها و جلوگیری از رنگ/فاصله hardcode.
- unit/component tests برای منطق تعاملی.

### پیش از انتشار
- axe-core یا ابزار خودکار مشابه، سپس بررسی دستی؛ تست خودکار به‌تنهایی اثبات WCAG نیست.
- صفحه‌کلید کامل، NVDA/VoiceOver حداقل روی مسیرهای حیاتی.
- contrast، zoom 200%، reflow 320px، RTL/LTR، reduced motion.
- Playwright/Cypress برای مسیرهای کلیدی و visual regression با baseline کنترل‌شده.
- تست روی مرورگرهای پشتیبانی‌شده و دستگاه واقعی برای مسیرهای حیاتی.
- سنجش CWV و گزارش اختلاف با baseline.
- ثبت defect با severity، محیط، گام بازتولید، شواهد و مالک.

### مسیرهای E2E ضروری
1. نصب تم/افزونه روی WordPress تمیز و فعال‌سازی.
2. استفاده از سایت بدون Elementor و با Elementor Free؛ قابلیت‌های Pro جداگانه اعلام شوند.
3. افزودن، تنظیم، ذخیره و رندر هر widget بومی.
4. import/open/edit/save/render هر template واقعی.
5. ساخت و ویرایش بلوک Gutenberg.
6. Site A → export → Site B → import → edit → render.
7. نصب ناموفق، dependency conflict، ZIP خراب/دستکاری‌شده و rollback.
8. فرم، خطا، موفقیت، keyboard-only و موبایل.
9. RTL و LTR با محتوای طولانی.
10. دسترسی غیرمجاز، مالکیت داده، حذف/بازیابی و privacy controls.

## 11. محتوا، اعتماد و طراحی حقوقی

- محتوای حقوقی، نمونه‌کار، testimonial و آمار باید واقعی، قابل‌انتساب و دارای مجوز انتشار باشند.
- پرونده محرمانه هرگز در کارت/جستجو/REST/اسکیما/کش/فید عمومی قرار نگیرد.
- نمونه‌پرونده عمومی باید ناشناس‌سازی و مجوز انتشار مستند داشته باشد.
- disclaimer حوزه قضایی و مرز اطلاعات عمومی/مشاوره حقوقی روشن باشد.
- الگوهای dark pattern، urgency جعلی، شمارش معکوس ساختگی و رضایت پیش‌فرض ممنوع باشند.
- cookie/analytics consent مطابق بازار هدف و مقررات مربوط طراحی شود.

## 12. Definition of Done برای هر کامپوننت/صفحه

یک مورد فقط زمانی Done است که:
- نیاز و معیار موفقیت روشن باشد.
- design spec و content states کامل باشند.
- توکن‌ها و کامپوننت‌های مشترک استفاده شده باشند.
- responsive در همه viewportهای تعریف‌شده پاس شود.
- keyboard، focus، semantics و screen reader بررسی شده باشد.
- RTL/LTR و محتوای بلند پاس شود.
- loading/empty/error/success/disabled پوشش داده شده باشد.
- تست خودکار و دستی مرتبط پاس شود.
- performance budget رعایت شود.
- مستندات، مالک و نسخه ثبت شده باشد.
- شواهد تست به commit و artifact مشخص متصل باشد.

## 13. وضعیت پیاده‌سازی

این سند یک **معیار پذیرش** است، نه ادعای تکمیل. وضعیت هر مورد باید در ماتریس QA با یکی از این مقادیر ثبت شود:
- `NOT_ASSESSED`
- `DESIGNED`
- `IMPLEMENTED_UNVERIFIED`
- `AUTOMATED_PASS`
- `MANUAL_PASS`
- `BLOCKED`
- `NOT_APPLICABLE`

برای `PASS` باید commit SHA، نسخه محیط، مرورگر/viewport، روش تست، نتیجه و artifact شواهد ثبت شود.

## 14. منابع رسمی

- WCAG 2.2: https://www.w3.org/TR/WCAG22/
- WCAG Overview: https://www.w3.org/WAI/standards-guidelines/wcag/
- WordPress Coding Standards: https://developer.wordpress.org/coding-standards/wordpress-coding-standards/
- WordPress Accessibility Standards: https://developer.wordpress.org/coding-standards/wordpress-coding-standards/accessibility/
- WordPress Theme Accessibility: https://developer.wordpress.org/themes/classic-themes/functionality/accessibility/
- GOV.UK Components: https://design-system.service.gov.uk/components/
- GOV.UK Patterns: https://design-system.service.gov.uk/patterns/
- GOV.UK Pattern guidance: https://www.gov.uk/service-manual/design/using-adapting-and-creating-patterns
