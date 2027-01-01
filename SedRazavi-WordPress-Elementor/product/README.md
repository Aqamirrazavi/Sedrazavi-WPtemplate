# SedRazavi Product Starter — 0.2.0

این پوشه اولین اسکلت اجرایی پروژه است؛ محصول نهایی یا بسته‌ی آماده‌ی تحویل مشتری محسوب نمی‌شود.

## اجزا
- `sedrazavi-core/`: افزونه‌ی پایه با CPTهای خدمات، نمونه‌کارها، مشتری‌ها و دیدگاه‌ها، صفحه‌ی Command Center، تنظیمات رنگ و دو shortcode.
- `sedrazavi-starter/`: قالب سبک با Custom Logo، منوی اصلی، Hero، بخش خدمات و نمونه‌کارها.

## نصب آزمایشی
1. از LocalWP یک Backup یا Clone بگیر.
2. پوشه‌ی `sedrazavi-core` را به ZIP تبدیل و از مسیر Plugins > Add New > Upload Plugin نصب کن.
3. پوشه‌ی `sedrazavi-starter` را ZIP کن و از Appearance > Themes > Add New > Upload Theme نصب کن.
4. افزونه را فعال کن؛ سپس قالب را فعال کن.
5. از پیشخوان SedRazavi > Design System رنگ‌ها را تغییر بده.
6. چند Service و Work آزمایشی بساز و خروجی صفحات را بررسی کن.

## نکته‌های مهم
- این نسخه هنوز با نسخه‌ی واقعی WordPress/PHP/Elementor کاربر تست نشده.
- این نسخه هنوز ویجت اختصاصی Elementor، مگامنوی کامل، سوئیچر واقعی زبان/تم، فرم‌های ذخیره‌شونده، پنل مشتری و Command Center کامل ندارد.
- متن‌ها و نمونه‌ها صرفاً نقطه‌ی شروع‌اند؛ داده‌ی دمو نباید به‌عنوان داده‌ی واقعی منتشر شود.
- قبل از استفاده‌ی عمومی، تست امنیت، RTL/LTR، responsive، accessibility و سازگاری انجام شود.


## قرارداد طراحی نسخه 0.2
- توکن‌های semantic در `sedrazavi-starter/assets/css/design-tokens.css` تعریف شده‌اند.
- سند کامل طراحی در `design-system/DESIGN-SYSTEM.md` است.
- قرارداد معماری و ترتیب توسعه در `architecture/IMPLEMENTATION-CONTRACT.md` است.
- قالب اکنون توکن‌ها را پیش از stylesheet اصلی بارگذاری می‌کند.
- این ارتقا، محصول را production-ready نمی‌کند؛ تست محیط واقعی همچنان لازم است.
