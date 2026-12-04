# پیشنهاد قالب سایت عمومی (کارایی بالا)

این سند برای زمانی است که فرانت عمومی Pluto هنوز کامل نشده و حجم محتوا بالا است.

## جمع‌بندی CTO

**پیشنهاد:** رندر سمت‌سرور با **Blade + کش لایه‌ای**، نه SPA سنگین.

- Laravel از قبل مسیر `public.home` / `public.article` و تم (`Theme`) دارد؛ روی همین بمانید.
- برای ده‌ها هزار خبر، bottleneck معمولاً **پرس‌وجوی دیتابیس و asset** است، نه خود Blade.

## معماری صفحات

| صفحه | استراتژی |
|------|----------|
| صفحه اصلی | سکشن‌های `HomepageSection` + `Cache::tags("site:{id}")` با TTL ۱–۵ دقیقه |
| لیست خبر | صفحه‌بندی ساده + ایندکس روی `(site_id, status, published_at)` |
| نمایش خبر | یک کوئری مقاله + eager load دسته/رسانه؛ بدنه HTML از قبل sanitize |
| جستجو | در MVP: `LIKE` + محدودیت؛ فاز بعد: Meilisearch/Scout |

## کش

1. **Response cache** برای مهمان روی صفحه اصلی و لیست (کلید: `site + locale + page`).
2. **Fragment cache** برای بلوک‌های تکراری (پربازدیدترین‌ها، منو).
3. **Redis** در production برای session، queue و cache.
4. پس از انتشار/ویرایش خبر: **invalidate** تگ سایت.

## دارایی‌ها (CSS/JS/تصویر)

- یک فایل CSS فشرده (بدون framework سنگین در مسیر بحرانی).
- تصاویر: WebP، `srcset`، lazy-load زیر fold.
- فونت Vazirmatn با `font-display: swap` و زیرمجموعه محدود.
- CDN جلوی اپ برای `storage/` و build استاتیک.

## SEO و سرعت اندازه‌گیری‌شده

- HTML معنادار از سرور (مناسب خبرگزاری و ربات‌ها).
- `sitemap.xml` و RSS موجود را نگه دارید.
- هدف: LCP زیر ۲.۵ ثانیه روی ۴G با کش گرم.

## آنچه عمداً فعلاً پیشنهاد نمی‌شود

- Next.js/React کامل برای کل سایت (پیچیدگی deploy و cache دوگانه).
- GraphQL فقط برای فرانت خوانا.

## گام بعدی در کد

1. تم Blade زیر `resources/views/public/themes/default/`.
2. سرویس `PublicHomepageBuilder` با کش تگ‌دار.
3. صف `WarmPublicCaches` بعد از انتشار خبر.