# ممیزی محتوایی واقعی مخزن برای SFSS

**تاریخ:** 2027-01-01  
**Revision اسکن‌شده:** 8e9c0c264db29d66bca857c02fe8806bb0ff06e3  
**Workflow:** SFSS Source Master Quality — run 53185094177  
**Artifact:** sfss-content-inventory — artifact 18420185908 (retention هفت‌روزه)

## 1. نتیجه اسکن واقعی

تمام 1,473 فایل tracked از Git worktree با روش no-follow خوانده شدند. هیچ فایل از working tree خارج نشد و هیچ محتوایی در گزارش inventory ذخیره نشد.

| طبقه | تعداد | حجم |
|---|---:|---:|
| متن/سورس احتمالی | 891 | 10.83 MiB |
| مستندات و شواهد | 48 | 4.95 MiB |
| خروجی تولیدی/بسته | 493 | 89.72 MiB |
| باینری/نامشخص | 41 | 7.82 MiB |
| **جمع** | **1,473** | **113.32 MiB** |

- گروه blob تکراری: 272
- فایل دارای یافته با الگوهای پرقدرت secret scan: صفر
- فایل دارای خطای اسکن: صفر
- حجم unique blobهای متن و مستندات: 15.36 MiB
- برآورد Base64 برای unique text/document blobs: حدود 20.48 MiB، قبل از metadata و رکوردها.

این ارقام از محتوای واقعی فایل‌ها و Git blob hash محاسبه شده‌اند؛ نه صرفاً از پسوند فایل.

## 2. اصلاح مهم طبقه‌بندی generated

دو فایل بزرگ در src/data سورس canonical نیستند؛ header خودشان آن‌ها را auto-generated معرفی می‌کند:
- src/data/wordPressPluginFiles.ts
- src/data/wordPressThemeFiles.ts

جمع حجم این دو: 5,047,251 bytes. مولدهای canonical:
- scripts/sync-plugin-to-ts.cjs
- scripts/sync-theme-to-ts.cjs

همچنین 86 فایل در standalone-themes توسط scripts/convert-to-standalone-themes.cjs تولید می‌شوند. این‌ها باید در manifest به‌عنوان generated output ثبت شوند، نه اینکه منبع مستقل حقیقت باشند.

برای جلوگیری از شکست پس از استخراج master، دستورهای dev و build به اجرای sync:all پیش از Vite مجهز شدند و گیت CI برای بازتولید و عدم drift فایل‌های generated اضافه شد. نتیجه این گیت باید از Productization workflow جدید تأیید شود.

## 3. تصمیم اولیه Source of Truth

مواردی که نامزد ورود به master هستند:
- سورس‌های متنی اصلی Theme، Pluginها، Companion، Legal Core، Designer، MCP Bridge و src.
- اسکریپت‌های build، sync، package، test و migration.
- تنظیمات JSON/YAML/TS/JS/PHP/CSS و فایل‌های متنی پیکربندی.
- مستندات، ADRها، runbookها، تست‌ها و CI.
- manifestهای وابستگی و قراردادها، پس از بازبینی secrets و license.

مواردی که باید generated/external بمانند:
- public bundles، app-dist، dist و ZIPهای انتشار.
- standalone theme mirrors که از generator ساخته می‌شوند.
- دو TS mirror بزرگ که با sync:all ساخته می‌شوند.
- تصاویر، فونت‌ها، فایل‌های رسانه‌ای و باینری‌ها در asset registry با hash، MIME، provenance و license.

هیچ allowlist نهایی برای pack ساخته نشده است. «text candidate» به‌تنهایی مجوز ورود به master نیست.

## 4. Secret scan و محدودیت آن

پس از حذف false positive واضح placeholderهای تکراری (مانند توکن آزمایشی با یک نویسه تکرارشونده)، هیچ یافته‌ای در scan ثبت نشد. scanner فقط چند الگوی high-confidence را پوشش می‌دهد و اثبات نمی‌کند که مخزن هیچ secretی ندارد. پیش از pack باید secret scan تخصصی‌تر و بازبینی انسانی انجام شود. هیچ مقدار مشکوکی در log یا artifact ثبت نمی‌شود؛ فقط category ثبت می‌شود.

## 5. نتیجه امکان‌سنجی

یک master واحد برای سورس متنی و مستندات از نظر اندازه **کاملاً محتمل** است: payload یکتای حدود 15.36 MiB و Base64 تخمینی حدود 20.48 MiB، با احتساب metadata احتمالاً در محدوده عملی JSONL v1 قرار می‌گیرد.

این نتیجه هنوز مجوز مهاجرت نیست. ابتدا باید:
1. owner و classification هر فایل تأیید شود؛
2. generatorها و reproducibility در CI PASS شوند؛
3. باینری‌ها و license/provenance ثبت شوند؛
4. secret scan مستقل بررسی شود؛
5. pack manifest کوچک و pilot واقعی ساخته شود؛
6. byte/hash/count/mode reconciliation و rollback اثبات شود.

## 6. وضعیت

**Content-aware inventory: VERIFIED برای revision ذکرشده.**  
**Source allowlist: NOT READY.**  
**Full master creation: NOT STARTED.**  
**Repository migration: BLOCKED تا عبور از گیت‌های بالا.**


---

## Updated content-aware snapshot — 01bd3776

A second, refined scan was executed after correcting public media classification. This snapshot supersedes the 1,473-file figures above for current planning.

- Revision: '6dcca943db4c6263cdcd9ae3372b37227ab8a23e'
- Run: '53186480368'; artifact: '18421065447'
- Tracked files: 1,513
- Text/source candidates: 929 files, 11,794,492 bytes
- Documentation/evidence: 49 files, 5,203,622 bytes
- Generated/package candidates: 492 files, 91,849,316 bytes
- Binary/unknown assets: 43 files, 10,425,679 bytes
- Total tracked payload: 119,273,109 bytes (113.75 MiB)
- Unique text+docs blobs: 890, 16,552,890 bytes (15.79 MiB)
- Estimated Base64 payload for unique text+docs: 21.05 MiB before metadata
- Duplicate blob groups: 272
- Scan errors: zero
- High-confidence secret-pattern findings: zero (not proof of absence)

Public source media such as 'public/logo.png' and 'public/screenshot.png' are now correctly treated as binary assets rather than generated bundles. The latter are duplicate copies and should share a single blob in the eventual master.


---

## Latest PR validation snapshot — 6df1e8f / merge worktree 307a0eb

The latest SFSS workflow run '53187423954' scanned the 1,514-file PR merge worktree:
- Text/source candidates: 929 files, 11,794,697 bytes.
- Documentation/evidence: 50 files, 5,215,775 bytes.
- Generated/package candidates: 492 files, 91,849,317 bytes.
- Binary/unknown assets: 43 files, 10,425,679 bytes.
- Total tracked payload: 119,285,468 bytes (113.77 MiB).
- Unique text+docs blobs: 891, 16,565,248 bytes (15.80 MiB).
- Estimated Base64 payload: 21.06 MiB before record metadata.
- Duplicate blob groups: 272.
- Scan errors: zero.
- High-confidence secret-pattern findings: zero (heuristic only).

This is the latest planning snapshot; the source allowlist is still not approved.
