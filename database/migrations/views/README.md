# Database Views Documentation

## View Naming Convention
Format: `create_[view_name]_view_from_[sources]_[purpose].php`

## Database Abbreviations
- `shop_db` - Shop DB
- `sports_stack_db` - Sports Stack DB
- `sr_operator_db` - Operator DB
- `sr_account_db` - Account(Tunnel) DB 

## View Name Prefix
All views must start with `vw_` - View

## View file example
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class CreateActiveCustomersViewFromCrmDb extends Migration
{
    /**
     * View Name: active_customers
     * 
     * Purpose: Provide active customer data for the marketing dashboard
     * 
     * Data Sources:
     * - customers_db: Contains customer profile data
     * - orders_db: Used to filter active customers (orders in last 90 days)
     * 
     * Created By: John Doe
     * Created On: 2026-07-28
     * 
     * Last Modified: [Date]
     * Modified By: [Name]
     * Modification Reason: [Reason]
     */
    public function up()
    {
        DB::statement("
            CREATE OR REPLACE VIEW active_customers AS
            SELECT 
                c.id,
                c.name,
                c.email,
                MAX(o.order_date) as last_order_date,
                COUNT(o.id) as total_orders
            FROM customers_db.customers c
            LEFT JOIN orders_db.orders o ON c.id = o.customer_id
            WHERE o.order_date >= DATE_SUB(NOW(), INTERVAL 90 DAY)
            GROUP BY c.id, c.name, c.email
        ");
    }

    public function down()
    {
        DB::statement('DROP VIEW IF EXISTS active_customers');
    }
}
```
