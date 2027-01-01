# SedRazavi — قرارداد معماری و نقشه‌ی پیاده‌سازی

## منبع واحد
`SEDRAZAVI-SOURCE-BUNDLE.md` مرجع canonical سورس‌های ثبت‌شده است. هر تغییر باید به Bundle برگردد و manifest/hash دوباره ساخته شود؛ standalone قدیمی بدون همگام‌سازی مرجع نیست.

## مرز اجزا
- Core Plugin: مالک داده و منطق مشترک، CPT، taxonomy، settings، capabilities، فرم/پیام، migration و API امن.
- Starter Theme: فقط presentation، template hierarchy، navigation و fallback؛ داده‌ی حیاتی و CPT در قالب ممنوع.
- Elementor Integration: ماژول اختیاری و guard شده؛ نبود Elementor نباید Fatal Error بسازد.
- Design System: semantic tokens و قرارداد کامپوننت.
- Starter Kits: محتوای قابل import/export و ویرایش، جدا از هسته.

## قواعد کدنویسی
- PHP مطابق WordPress Coding Standards؛ nonce و capability برای عملیات تغییردهنده.
- sanitize/validate ورودی و context-aware escape خروجی.
- اطلاعات خصوصی فرم‌ها نباید در public query، shortcode یا REST عمومی ظاهر شود.
- فقط WordPress APIs؛ SQL در صورت نیاز با prepare.
- settings schema version، migration idempotent و rollback.
- CSS با logical properties و component scope؛ JS سبک، بدون global leakage و با reduced-motion.
- نسخه‌های حداقل PHP/WP باید از LocalWP واقعی ثبت شوند، نه حدس.
- Elementor، Polylang، WPML و WooCommerce dependency اجباری نباشند.

## ترتیب توسعه
1. Bundle integrity و round-trip.
2. ثبت نسخه‌های واقعی LocalWP/WP/PHP/Elementor و backup/clone.
3. تکمیل Theme hierarchy: page، single، archive، search، 404 و template parts.
4. سخت‌سازی Core: CPT capabilities، settings schema، localization و uninstall policy.
5. Elementor bridge و اولین widget native با fallback.
6. Command Center ماژولار و capability-based.
7. فرم پیام خصوصی با nonce، validation، anti-spam و retention.
8. adapter چندزبانه‌ی اختیاری.
9. Mega Menu و Mobile Menu با keyboard/focus management.
10. Starter Kits و import/export.
11. تست جامع و ZIPهای نصب‌پذیر.

## فعلاً نساز
Client Portal عمومی تا تعریف نیاز و threat model؛ فروشگاه داخلی به‌جای WooCommerce؛ فرم حساس بدون privacy policy؛ ویجت‌های متعدد پیش از تثبیت اولین ویجت.

## Release Gates
A) parser و round-trip؛ B) PHP/JS/CSS static checks؛ C) نصب روی Clone واقعی؛ D) Elementor Free/Pro (در صورت دسترسی) و نبود Elementor؛ E) security، a11y، RTL/LTR، responsive و performance؛ F) ZIP، changelog، rollback و docs. هیچ Gate با مرور کد یا Figma به‌تنهایی پاس نمی‌شود.
