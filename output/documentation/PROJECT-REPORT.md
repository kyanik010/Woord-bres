# تقرير مشروع تحويل متجر SONIX إلى قالب WordPress + WooCommerce

## 1. ملخص تنفيذي

تم تحويل موقع متجر **SONIX** الثابت (HTML/CSS/JS) بالكامل إلى قالب WordPress احترافي متكامل مع WooCommerce (`sonix`) إضافةً إلى إضافة مرافقة لاستيراد الكتالوج والصور (`sonix-product-importer`) داخل مجلد `output/` دون أي تعديل أو حذف على ملفات المشروع الأصلي.

تم الحفاظ على الهوية البصرية للمشروع الأصلي، نظام الثيمين (`official-white` و `dark-luxury`)، الاتجاه العربي RTL، البطاقات ثلاثية الأبعاد، السلايدر التفاعلي للسيرفرات، وسلايدر أحدث المنتجات، مع ربط كافة البيانات بقاعدة بيانات WordPress و WooCommerce.

---

## 2. بنية المخرجات (`output/`)

| المسار | الوصف |
|---|---|
| `output/sonix/` | ملفات قالب WordPress + WooCommerce الكامل |
| `output/sonix.zip` | حزمة القالب الجاهزة للرفع في WordPress (123 ملفاً) |
| `output/sonix-product-importer/` | إضافة WordPress لاستيراد التصنيفات والسيرفرات والمنتجات والصور |
| `output/sonix-product-importer.zip` | حزمة الإضافة الجاهزة للرفع في WordPress (37 ملفاً) |
| `output/import-data/catalog.json` | ملف البيانات الكامل بصيغة JSON (16 منتجاً، 5 سيرفرات، 3 تصنيفات) |
| `output/import-data/products.csv` | ملف CSV بترميز UTF-8 BOM جاهز لمستورد WooCommerce |
| `output/documentation/` | ملفات التوثيق العربية الكاملة |

---

## 3. معمارية القالب (`output/sonix/`)

### أ. الوحدات البرمجية (`inc/`)
- `inc/setup.php`: تفعيل دعم `woocommerce` و معرض الصور، `custom-logo`، `title-tag`، وتسجيل القوائم الثلاث (`primary`, `footer_quick`, `footer_guides`) مع إضافة سمات `dir="rtl"` و `data-theme`.
- `inc/enqueue.php`: التحميل الشرطي لأنماط CSS وملفات JS حسب الصفحة النشطة، وتمرير متغيرات WooCommerce AJAX عبر `wp_localize_script`.
- `inc/customizer.php`: لوحة تحكم **إعدادات متجر SONIX** في Customizer لإدارة الثيم الافتراضي، البانر، كود الخصم، الإحصائيات الـ 4، نصوص الفوتر، وثيقة العمل الحر، وشهادة الموثوقية.
- `inc/woocommerce.php`: تسجيل التصنيف المخصص `product_server` مع حقول الشعار والوصف والترتيب، تصفية استعلام المتجر عبر `?server=` و `?category=`، حقول ميتا المنتجات (`_sonix_subtitle`, `_sonix_duration`, `_sonix_sales_count`, `_sonix_rating_avg`, `_sonix_rating_count`)، وتحديث أجزاء السلة الجانبية عبر `woocommerce_add_to_cart_fragments`.
- `inc/page-setup.php`: إنشاء صفحات وقوائم المتجر الـ 8 بشكل آمن وبدون تكرار عند تفعيل القالب أو من صفحة **المظهر -> إعداد صفحات SONIX**.
- `inc/contact-handler.php`: معالج نموذج تواصل معنا الآمن عبر `admin-post.php` مع التحقق من `wp_nonce_field` وتنظيف المدخلات.
- `inc/seo.php`: وسوم OpenGraph و Twitter و JSON-LD الديناميكية (تتوقف تلقائياً إذا كانت إضافة Yoast SEO أو Rank Math مفعلة).

### ب. القوالب والصفحات
- القوالب الأساسية: `front-page.php`, `header.php`, `footer.php`, `index.php`, `page.php`, `single.php`, `archive.php`, `search.php`, `404.php`.
- القوالب الفرعية: `template-parts/product-card.php`, `template-parts/marquee.php`.
- قوالب الصفحات المخصصة (`page-templates/`):
  - `template-categories.php`
  - `template-offers.php`
  - `template-about.php`
  - `template-contact.php`
  - `template-faq.php`
  - `template-activation-guide.php`
  - `template-important-links.php`
- قوالب WooCommerce (`woocommerce/`):
  - `archive-product.php`, `taxonomy-product-cat.php`, `taxonomy-product-server.php`, `content-product.php`
  - `single-product.php`, `content-single-product.php`
  - `cart/mini-cart.php`

### ج. إصلاحات التوافق المنقولة داخل نسخة القالب
- إضافة `switchGuideTab` ومعالجة روابط الهاش (`#receiver`, `#lg-samsung`, وغيرها) في `assets/js/sonix-wp.js` لصفحة دليل التفعيل.
- إضافة محددات `.xline-*` في `output/sonix/assets/css/pages/product.css` لكي تعرض أوصاف منتجات `Xline` بنفس تنسيق `.hulk-*`.
- ربط السلة الجانبية (`#cartDrawer`) بأجزاء WooCommerce (`woocommerce_mini_cart()` + `?wc-ajax=add_to_cart`) بدلاً من `localStorage` الثابت.

---

## 4. نطاق العمل والتزامات التوافق

- تم الحفاظ على تدفق **سلة المشتريات (Cart)** و**إتمام الطلب (Checkout)** القياسي لـ WooCommerce دون إنشاء نظام دفع مخصص أو تحويل مسار الشراء إلى واتساب.
- تقتصر روابط واتساب في القالب على الدعم الفني والاستفسارات العامة، مع إمكانية تعديل الرقم والروابط بالكامل من لوحة تحكم WordPress Customizer.
