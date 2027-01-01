# SedRazavi Design System — قرارداد اجرایی 0.2

## هویت قطعی
Luxury Cyber Editorial با شدت Bold Cyber Motion؛ پالت Cyber Navy و Cyan/Teal؛ بنفش در رنگ‌های برند ممنوع. Dual Logo شامل لوگوی قابل‌تعویض سایت و نشان اختصاصی SedRazavi است. حس بصری لوکس، تکنولوژیک و جسور باشد، نه شلوغ و کودکانه.

## قواعد ترکیب‌بندی
- هر صفحه یک هدف و یک CTA اصلی داشته باشد.
- Hero: kicker، تیتر Editorial، توضیح کوتاه، CTA و یک عنصر گرافیکی معنادار.
- سکشن‌ها ریتم متنوع داشته باشند: متن/تصویر، feature panel، grid، آمار واقعی، testimonial واقعی و CTA.
- عرض عمومی حداکثر 76rem و متن خواندنی حداکثر 46rem.
- Grid سه‌ستونه فقط در عرض کافی؛ تبلت دو ستون و موبایل تک‌ستون.
- RTL/LTR با logical properties مثل margin-inline و inset-inline پیاده شود.
- Glow، blur و parallax محدود و هدفمند؛ performance بر تزئین مقدم است.

## توکن‌ها
منبع اجرایی: `sedrazavi-starter/assets/css/design-tokens.css`.
رنگ‌ها semantic هستند: background، elevated، surface، text، muted، accent، border، focus، success، warning و danger. کامپوننت‌ها نباید HEX مستقیم داشته باشند.
تم با `data-sedr-theme="dark|light"` و پالت‌های جایگزین با `data-sedr-palette="arctic|emerald"` کنترل می‌شوند.
تایپوگرافی Vazirmatn برای فارسی و Inter برای لاتین با fallback محلی است. فاصله، radius، shadow، motion، width و z-index توکن مرکزی دارند.

## کامپوننت‌ها
Button (primary/secondary/quiet)، Link، Card، Form Field، Navigation، Theme Toggle و Empty State باید حالت‌های default، hover، focus-visible، active، disabled و در صورت نیاز loading/error/empty داشته باشند. Focus واضح، label واقعی، خطای متنی و keyboard operation الزامی است. Hover تنها راه نمایش محتوا نباشد.

## موشن و دسترس‌پذیری
اولویت transform و opacity؛ محتوای اصلی بدون JS قابل مشاهده بماند؛ reduced-motion حرکت غیرضروری را خاموش کند. هدف WCAG 2.2 AA است اما کنتراست باید اندازه‌گیری شود و صرف تعریف رنگ به معنی تأیید نیست. صفحه فقط پس از بررسی موبایل/تبلت/دسکتاپ، Light/Dark، RTL/LTR، keyboard، reduced-motion و حالت‌های empty/error تأیید می‌شود.

## Elementor
از Global Colors/Fonts استفاده شود؛ متن، تصویر، فاصله و رنگ تا جای ممکن قابل ویرایش بمانند. قابلیت Pro فرض نشود. CSS باید scope و prefix یکتا داشته باشد.
