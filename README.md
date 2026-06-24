# Query Builder — راهنمای نصب و استفاده

## ساختار فایل‌ها

```
app/
  Http/Controllers/
    QueryBuilderController.php     ← کنترلر API
  Services/
    QueryBuilderService.php        ← منطق اصلی و SQL Builder

config/
  query_builder.php                ← تنظیمات (جداول مجاز، محدودیت‌ها)

resources/views/
  query-builder.blade.php          ← صفحه UI

public/
  css/query-builder.css            ← استایل‌ها
  js/query-builder.js              ← منطق فرانت

routes/
  api.php                          ← روت‌های API
```

---

## نصب

### ۱. کپی فایل‌ها

فایل‌ها را طبق ساختار بالا در پروژه Laravel خود قرار دهید.

### ۲. نصب PhpSpreadsheet

برای خروجی Excel:

```bash
composer require phpoffice/phpspreadsheet
```

### ۳. ثبت config

در `config/app.php` نیازی به ثبت ندارد — Laravel به‌صورت خودکار فایل‌های داخل `config/` را می‌خواند.

### ۴. ثبت روت‌ها

در `routes/api.php` پروژه‌تان، محتوای فایل `routes/api.php` این پروژه را اضافه کنید:

```php
// routes/api.php
require __DIR__ . '/../routes/query_builder_routes.php';
// یا مستقیماً paste کنید
```

### ۵. ثبت View Route

در `routes/web.php`:

```php
Route::get('/query-builder', function () {
    return view('query-builder');
})->middleware(['auth']); // یا هر middleware احراز هویت شما
```

### ۶. Asset‌ها

فایل‌های `css/query-builder.css` و `js/query-builder.js` را در مسیر `public/` قرار دهید.

اگر از Vite/Mix استفاده می‌کنید:
```js
// vite.config.js — فقط در صورتی که نمی‌خواهید از public/ مستقیم استفاده کنید
```

---

## تنظیم جداول مجاز

فایل `config/query_builder.php` را ویرایش کنید:

```php
'sources' => [
    'your_view_name' => [
        'label'   => 'نام نمایشی',
        'type'    => 'view',      // یا 'table'
        'columns' => [
            'column_name' => [
                'label' => 'نام فارسی',
                'type'  => 'string', // string | number | date
            ],
            // ...
        ],
    ],
    // ...
],
```

**نکته مهم:** فقط جداول/ویوهایی که اینجا تعریف شده‌اند در API قابل دسترس هستند. هیچ SQL Injection ای امکان‌پذیر نیست زیرا:
1. نام جدول/ستون از whitelist بررسی می‌شود
2. مقادیر شرط‌ها با PDO Prepared Statements bind می‌شوند
3. اسامی identifier ها فقط `[a-zA-Z0-9_]` را قبول می‌کنند

---

## JSON DSL — فرمت

فرانت این ساختار را به API ارسال می‌کند:

```json
{
  "query": {
    "from": "vw_sales_summary",
    "select": [
      { "source": "vw_sales_summary", "column": "sale_date" },
      { "source": "vw_sales_summary", "column": "total_amount" }
    ],
    "joins": [
      {
        "type": "LEFT JOIN",
        "source": "vw_customers",
        "on": {
          "left_source":  "vw_sales_summary",
          "left_column":  "customer_name",
          "right_source": "vw_customers",
          "right_column": "customer_name"
        }
      }
    ],
    "conditions": [
      {
        "source":   "vw_sales_summary",
        "column":   "sale_date",
        "operator": "BETWEEN",
        "value":    { "from": "2024-01-01", "to": "2024-12-31" }
      },
      {
        "logic":    "AND",
        "source":   "vw_sales_summary",
        "column":   "total_amount",
        "operator": ">=",
        "value":    "1000000"
      }
    ],
    "order_by": {
      "source":    "vw_sales_summary",
      "column":    "sale_date",
      "direction": "DESC"
    }
  }
}
```

---

## API Endpoints

| Method | URL | توضیح |
|--------|-----|-------|
| GET | `/api/query-builder/sources` | لیست سورس‌ها و متادیتا |
| POST | `/api/query-builder/execute` | اجرای کوئری → JSON |
| POST | `/api/query-builder/export` | اجرای کوئری → Excel |

---

## محدودیت‌های قابل تنظیم

در `config/query_builder.php`:

```php
'max_joins'      => 3,   // حداکثر تعداد JOIN
'max_conditions' => 10,  // حداکثر تعداد شرط
```

---

## امنیت

- تمام نام‌های جدول/ستون از **whitelist** بررسی می‌شوند
- مقادیر با **PDO Prepared Statements** bind می‌شوند
- نوع عملگر بر اساس **نوع ستون** محدود می‌شود
- هیچ raw SQL از کاربر پذیرفته نمی‌شود
- توصیه می‌شود روت‌ها پشت middleware احراز هویت قرار بگیرند
