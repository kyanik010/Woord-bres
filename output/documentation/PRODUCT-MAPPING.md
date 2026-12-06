# خريطة ربط المنتجات والتصنيفات والسيرفرات — SONIX إلى WooCommerce

توثق هذه القائمة جميع البيانات المستخرجة بدقة من ملفات المشروع الأصلي (`assets/data/catalog.js` وصفحات `/product/*/index.html`) دون أي إضافة أو تغيير.

---

## 1. تصنيفات الأجهزة (`product_cat`)

| المعرّف (Slug) | الاسم في WooCommerce | الصورة المرفقة |
|---|---|---|
| `android` | اجهزة الاندرويد | `assets/images/categories/category-android.png` |
| `apple` | أجهزة آبل(الايفون) | `assets/images/categories/category-apple.png` |
| `smart-tv` | اجهزة ال( Pc +الشاشات) | `assets/images/categories/category-smart-tv-pc.png` |

---

## 2. تصنيف السيرفرات المخصص (`product_server`)

| المعرّف (Slug) | الاسم | الشعار المرفق | الترتيب |
|---|---|---|---|
| `neo` | اشتراك sonix | `assets/images/brands/neo-logo.png` | 1 |
| `vulture` | اشتراك فولتشر | `assets/images/brands/vulture-logo.png` | 2 |
| `4klike` | اشتراك 4KLike | `assets/images/brands/4klike-logo.png` | 3 |
| `falcon` | اشتراك فالكون | `assets/images/brands/falcon-logo.png` | 4 |
| `xline` | اشتراك Xline | `assets/images/brands/xline-logo.png` | 5 |

---

## 3. جدول المنتجات الكامل (16 منتجاً — `WC_Product_Simple`)

| # | SKU | اسم المنتج | الرابط اللطيف (Slug) | السيرفر | المدة | السعر الأساسي (SAR) | سعر العرض (SAR) | التصنيفات | الصورة البارزة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | `SONIX-NEO-1M` | اشتراك SONIX شهر | `neo-iptv-full-year-smart-tv-pc-84cf77eef7fd5` | `neo` | شهر واحد | 50.00 | — | `android, apple, smart-tv` | `assets/images/products/neo-1-month.png` |
| 2 | `SONIX-NEO-3M` | اشتراك SONIX 3 اشهور | `neo-iptv-3-months-android-f4e0db97c3fc5` | `neo` | 3 أشهر | 99.00 | — | `android, apple, smart-tv` | `assets/images/products/neo-3-months.png` |
| 3 | `SONIX-NEO-6M` | اشتراك SONIX 6 اشهور | `neo-iptv-6-months-android-a4102823efe80` | `neo` | 6 أشهر | 149.00 | — | `android, apple, smart-tv` | `assets/images/products/neo-6-months.png` |
| 4 | `SONIX-NEO-12M` | اشتراك SONIX سنة - كامل | `neo-iptv-full-year-android-33deccea67d9d` | `neo` | سنة كاملة | 280.00 | — | `android, apple, smart-tv` | `assets/images/products/neo-1-year.png` |
| 5 | `SONIX-VULTURE-3M` | اشتراك فولتشر 3 اشهر | `vulture-tv-iptv-3-months-android-a2d7587848` | `vulture` | 3 أشهر | 75.00 | — | `android, apple, smart-tv` | `assets/images/products/vulture-3-months.png` |
| 6 | `SONIX-VULTURE-6M` | اشتراك فولتشر 6 اشهر | `vulture-tv-iptv-6-months-android-324709168d` | `vulture` | 6 أشهر | 120.00 | 100.00 | `android, apple, smart-tv` | `assets/images/products/vulture-6-months.png` |
| 7 | `SONIX-VULTURE-12M` | اشتراك فولتشر — سنة كاملة | `vulture-tv-iptv-1-year-android-807a68c08a` | `vulture` | سنة كاملة | 170.00 | 150.00 | `android, apple, smart-tv` | `assets/images/products/vulture-1-year.png` |
| 8 | `SONIX-4KLIKE-3M` | اشتراك 4KLike لمدة 3 أشهر | `4klike-iptv-3-months` | `4klike` | 3 أشهر | 35.00 | — | `android, apple, smart-tv` | `assets/images/products/4klike-3-months.png` |
| 9 | `SONIX-4KLIKE-6M` | اشتراك 4KLike لمدة 6 أشهر | `4klike-iptv-6-months` | `4klike` | 6 أشهر | 75.00 | — | `android, apple, smart-tv` | `assets/images/products/4klike-6-months.png` |
| 10 | `SONIX-4KLIKE-12M` | اشتراك 4KLike لمدة سنة | `4klike-iptv-1-year` | `4klike` | سنة كاملة | 100.00 | — | `android, apple, smart-tv` | `assets/images/products/4klike-1-year.png` |
| 11 | `SONIX-FALCON-3M` | اشتراك فالكون 3 أشهور | `ashtrak-falcon-iptv-3-androyd-x8kaql` | `falcon` | 3 أشهر | 130.00 | — | `android, apple, smart-tv` | `assets/images/products/falcon-3-months.png` |
| 12 | `SONIX-FALCON-6M` | اشتراك فالكون 6 أشهور | `ashtrak-falcon-iptv-6-androyd-by7gh7` | `falcon` | 6 أشهر | 200.00 | 180.00 | `android, apple, smart-tv` | `assets/images/products/falcon-6-months.png` |
| 13 | `SONIX-FALCON-12M` | اشتراك فالكون سنة كامل | `ashtrak-falcon-iptv-12-androyd-gsac9a` | `falcon` | سنة كاملة | 250.00 | — | `android, apple, smart-tv` | `assets/images/products/falcon-1-year.png` |
| 14 | `SONIX-XLINE-3M` | اشتراك Xline 3 أشهر | `xline-iptv-3-months` | `xline` | 3 أشهر | 130.00 | 100.00 | `android, apple, smart-tv` | `assets/images/products/xline-3-months.jpg` |
| 15 | `SONIX-XLINE-6M` | اشتراك Xline 6 أشهر | `xline-iptv-6-months` | `xline` | 6 أشهر | 180.00 | 150.00 | `android, apple, smart-tv` | `assets/images/products/xline-6-months.jpg` |
| 16 | `SONIX-XLINE-12M` | اشتراك Xline سنة | `xline-iptv-1-year` | `xline` | سنة كاملة | 290.00 | 250.00 | `android, apple, smart-tv` | `assets/images/products/xline-1-year.jpg` |

---

## 4. الحقول الإضافية المربوطة بكل منتج

- `_sonix_subtitle`: العنوان الفرعي للباقة
- `_sonix_duration`: مدة الاشتراك
- `_sonix_sales_count`: عدد مرات البيع المعروض في صفحة المنتج
- `_sonix_rating_avg`: التقييم الافتراضي (`4.97`)
- `_sonix_rating_count`: عدد التقييمات المعروض (`98`)
- `_sonix_features`: قائمة المميزات السريعة أعلى صفحة المنتج
- سمات المنتج: `السيرفر` و `المدة`
