<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Performance indexes for the hot tenant-scoped queries:
 * dashboard/report date ranges, status filters, customer history,
 * storefront availability, notification/activity lists.
 *
 * Every table/column is guarded (hasTable/hasColumn) and every
 * index name is checked (hasIndex) so the migration is safe to run
 * on a partially-migrated overlay, and names are unique + short
 * enough for Postgres (63 chars). Plain composite b-tree indexes
 * only - identical on SQLite and Postgres.
 *
 * Note: foreignId()->constrained() does NOT create an index on
 * SQLite/Postgres, which is why tenant_id leads most composites.
 * Existing uniques (sales_summaries tenant+date, invoices
 * tenant+invoice_no, coupons tenant+code, attendances
 * tenant+user+date, app_notifications tenant+ref_key, ...) already
 * cover those lookups and are not duplicated here.
 */
return new class extends Migration
{
    /** @var array<string, array<int, array{0: string[], 1: string}>> */
    private array $indexes = [
        'orders' => [
            [['tenant_id', 'created_at'], 'perf_orders_tenant_created_idx'],
            [['tenant_id', 'status', 'created_at'], 'perf_orders_tenant_status_created_idx'],
            [['tenant_id', 'customer_id', 'created_at'], 'perf_orders_tenant_customer_created_idx'],
        ],
        'order_items' => [
            [['order_id'], 'perf_order_items_order_idx'],
            [['product_id'], 'perf_order_items_product_idx'],
            [['combo_id'], 'perf_order_items_combo_idx'],
        ],
        'invoices' => [
            [['tenant_id', 'status', 'created_at'], 'perf_invoices_tenant_status_created_idx'],
            [['tenant_id', 'customer_id', 'created_at'], 'perf_invoices_tenant_customer_created_idx'],
            [['tenant_id', 'status', 'due_date'], 'perf_invoices_tenant_status_due_idx'],
        ],
        'payments' => [
            [['tenant_id', 'created_at'], 'perf_payments_tenant_created_idx'],
            [['tenant_id', 'customer_id', 'created_at'], 'perf_payments_tenant_customer_created_idx'],
            [['tenant_id', 'method', 'created_at'], 'perf_payments_tenant_method_created_idx'],
            [['tenant_id', 'status', 'created_at'], 'perf_payments_tenant_status_created_idx'],
        ],
        'products' => [
            [['tenant_id', 'category_id'], 'perf_products_tenant_category_idx'],
            [['tenant_id', 'is_available', 'is_featured'], 'perf_products_tenant_avail_featured_idx'],
            [['tenant_id', 'barcode'], 'perf_products_tenant_barcode_idx'],
        ],
        'customers' => [
            [['tenant_id', 'phone'], 'perf_customers_tenant_phone_idx'],
            [['tenant_id', 'group_name'], 'perf_customers_tenant_group_idx'],
            [['tenant_id', 'created_at'], 'perf_customers_tenant_created_idx'],
        ],
        'categories' => [
            [['tenant_id', 'is_active', 'sort_order'], 'perf_categories_tenant_active_sort_idx'],
        ],
        'product_variants' => [
            [['tenant_id', 'product_id'], 'perf_variants_tenant_product_idx'],
        ],
        'addons' => [
            [['tenant_id', 'is_active'], 'perf_addons_tenant_active_idx'],
        ],
        'combos' => [
            [['tenant_id', 'is_active'], 'perf_combos_tenant_active_idx'],
        ],
        'recipes' => [
            [['tenant_id', 'product_id'], 'perf_recipes_tenant_product_idx'],
        ],
        'dining_tables' => [
            [['tenant_id', 'status'], 'perf_tables_tenant_status_idx'],
        ],
        'credit_notes' => [
            [['tenant_id', 'created_at'], 'perf_credit_notes_tenant_created_idx'],
        ],
        'loyalty_transactions' => [
            [['tenant_id', 'customer_id', 'created_at'], 'perf_loyalty_tenant_customer_created_idx'],
            [['tenant_id', 'created_at'], 'perf_loyalty_tenant_created_idx'],
        ],
        'feedbacks' => [
            [['tenant_id', 'is_read', 'created_at'], 'perf_feedbacks_tenant_read_created_idx'],
        ],
        'campaigns' => [
            [['tenant_id', 'status', 'created_at'], 'perf_campaigns_tenant_status_created_idx'],
        ],
        'suppliers' => [
            [['tenant_id', 'is_active'], 'perf_suppliers_tenant_active_idx'],
        ],
        'purchase_orders' => [
            [['tenant_id', 'status', 'created_at'], 'perf_purchases_tenant_status_created_idx'],
            [['tenant_id', 'supplier_id'], 'perf_purchases_tenant_supplier_idx'],
        ],
        'stock_movements' => [
            [['tenant_id', 'product_id', 'created_at'], 'perf_stock_moves_tenant_product_created_idx'],
        ],
        'wastage_logs' => [
            [['tenant_id', 'created_at'], 'perf_wastage_tenant_created_idx'],
        ],
        'stock_transfers' => [
            [['tenant_id', 'created_at'], 'perf_transfers_tenant_created_idx'],
        ],
        'attendances' => [
            [['tenant_id', 'date', 'status'], 'perf_attendance_tenant_date_status_idx'],
        ],
        'shift_assignments' => [
            [['tenant_id', 'date'], 'perf_shift_assign_tenant_date_idx'],
        ],
        'salary_advances' => [
            [['tenant_id', 'user_id', 'date'], 'perf_advances_tenant_user_date_idx'],
        ],
        'payrolls' => [
            [['tenant_id', 'month'], 'perf_payrolls_tenant_month_idx'],
        ],
        'activity_logs' => [
            [['tenant_id', 'created_at'], 'perf_activity_tenant_created_idx'],
        ],
        'app_notifications' => [
            [['tenant_id', 'read_at', 'created_at'], 'perf_notifications_tenant_read_created_idx'],
        ],
        'tenants' => [
            [['status', 'created_at'], 'perf_tenants_status_created_idx'],
            [['plan_id', 'status'], 'perf_tenants_plan_status_idx'],
        ],
        'users' => [
            [['tenant_id', 'role'], 'perf_users_tenant_role_idx'],
        ],
        'plans' => [
            [['price'], 'perf_plans_price_idx'],
        ],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $table => $definitions) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach ($definitions as [$columns, $name]) {
                foreach ($columns as $column) {
                    if (! Schema::hasColumn($table, $column)) {
                        continue 2;
                    }
                }
                if (Schema::hasIndex($table, $name)) {
                    continue;
                }
                Schema::table($table, function (Blueprint $blueprint) use ($columns, $name) {
                    $blueprint->index($columns, $name);
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $definitions) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach ($definitions as [, $name]) {
                if (! Schema::hasIndex($table, $name)) {
                    continue;
                }
                Schema::table($table, function (Blueprint $blueprint) use ($name) {
                    $blueprint->dropIndex($name);
                });
            }
        }
    }
};
