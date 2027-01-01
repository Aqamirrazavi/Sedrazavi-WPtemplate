# وضعیت اجرای Bold Cyber Motion

## اجراشده در مخزن
- انتخاب قطعی Bold Cyber Motion و Dual Logo System در مگاپرامپت ثبت شده است.
- افزونه‌ی اولیه SedRazavi Core با چهار نوع محتوای اختصاصی، Command Center مقدماتی و تنظیم رنگ ساخته شده است.
- قالب اولیه SedRazavi Starter با Custom Logo، Hero، منوی واکنش‌گرا، مگامنوی پایه و footer ساخته شده است.
- نشان SVG اختصاصی و پس‌زمینه‌ی SVG شبکه‌ی سایبری اضافه شده‌اند.
- حالت روشن/تاریک با ذخیره‌ی انتخاب کاربر در مرورگر پیاده شده است.
- کارت‌های لایه‌دار و hover، افکت ورود لوگو و reduced-motion در CSS در نظر گرفته شده‌اند.
- فایل‌های پایه‌ی نصب و راهنما اضافه شده‌اند.

## هنوز اجرا نشده یا تأیید نشده
- سهمیه‌ی Figma MCP در پلن Starter تمام شده؛ بنابراین فایل Figma فعلی در این مرحله ویرایش یا screenshot-review نشده است.
- نصب روی LocalWP در دسترس این محیط نیست و انجام نشده.
- کد هنوز با PHP lint یا تست واقعی WordPress اجرا نشده است.
- ویجت اختصاصی Elementor هنوز ساخته نشده؛ فعلاً shortcodeهای افزونه قابل استفاده‌اند.
- Mega Menu هنوز پنل feature تصویری، آیکون‌های دسته‌بندی و مدیریت کامل keyboard navigation ندارد.
- زبان فارسی/انگلیسی هنوز به افزونه‌ی ترجمه متصل نشده؛ صرفاً ساختار RTL/LTR باید در تست محیط واقعی تأیید شود.
- فرم‌های ذخیره‌شونده، حساب کاربری/Client Portal، مدیریت پیام‌ها، نقش‌ها و تنظیمات کامل هنوز پیاده نشده‌اند.
- Command Center فعلاً یک داشبورد اولیه است، نه پنل کامل جایگزین پیشخوان.

## مسیر نصب آزمایشی
از پوشه‌ی product، هر کدام از دو پوشه‌ی sedrazavi-core و sedrazavi-starter را جداگانه ZIP کن و در LocalWP روی یک Clone نصب کن. مراحل و هشدارها در README.md آمده‌اند.


## Design foundation 0.2 — 2027-01-01
- [x] Semantic CSS tokens for Dark/Light, Arctic/Emerald palettes, status colors, typography, spacing, radius, shadows, motion and z-index added.
- [x] Theme enqueues tokens before its main stylesheet; base theme aliases consume semantic tokens.
- [x] Design System and implementation architecture contracts added to the source bundle.
- [ ] Contrast values have not yet been measured with a WCAG tool.
- [ ] Figma screenshot review and responsive visual review for this revision are not complete.
- [ ] WordPress/Elementor installation test on the user's LocalWP is not complete.


## آزمون parser پس از اصلاح fixtureها — 2027-01-01
- [x] 11 تست خودکار parser در GitHub Actions با موفقیت اجرا شدند.
- [x] Python compile نیز در همان workflow موفق بود.
- [x] موارد اضافه‌شده: payload خالی، markerهای داخلی و newline انتهایی، مسیر drive ویندوز، case collision و framing LF ناقص.
- [ ] این نتیجه فقط parser را پوشش می‌دهد؛ تست PHP/WordPress/Elementor یا نصب LocalWP نیست.
