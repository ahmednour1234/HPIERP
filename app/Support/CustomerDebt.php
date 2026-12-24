<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * مديونية العميل محسوبة من المستندات، لا من أعمدة customers.credit/balance.
 *
 * كانت المديونية محفوظة في عمودين يحرّكهما كل مسار بطريقته: v1 يزيد credit
 * بالبيع الآجل ويُنقصه بالتحصيل، وv2 لا يسجّل البيع أصلًا ويُنقص balance
 * بالتحصيل، والتطبيق يعرض balance وحده. فلم يعد أي منهما يطابق الواقع.
 * المستندات صحيحة ويمكن للمحاسب تتبّعها فاتورةً فاتورة:
 *
 *   المديونية = Σ (قيمة الفاتورة − المدفوع عليها)       [مبيعات type 4]
 *             − Σ المرتجعات                                [type 7]
 *             + Σ ما رُدّ منها نقدًا للعميل              [حركة 7 وصفها «مرتجع نقدي…»]
 *             − Σ دفعات لا ترتبط بفاتورة                  [Receivable/Income بلا order_id]
 *             + Σ ما صُرف للعميل من حساب                  [tran_type 13]
 *
 * المدفوع على الفاتورة هو transaction_reference: يزيده الدفع عند البيع
 * والتحصيل من التطبيق والويب والأقساط بأنواعها، ويُنقصه رد التحصيل.
 * موجب = العميل مدين للشركة، سالب = للعميل رصيد عندها.
 */
class CustomerDebt
{
    /** تعبير SQL يعطي المديونية لكل صف من جدول العملاء باسمه $table. */
    public static function sql(string $table = 'customers'): string
    {
        $id = "`{$table}`.`id`";

        return "ROUND(
            COALESCE((SELECT SUM(o.order_amount - CAST(o.transaction_reference AS DECIMAL(14,2)))
                      FROM orders o
                      WHERE o.user_id = {$id} AND o.type = 4 AND o.archived_at IS NULL), 0)
          - COALESCE((SELECT SUM(r.order_amount)
                      FROM orders r
                      WHERE r.user_id = {$id} AND r.type = 7 AND r.archived_at IS NULL), 0)
          + COALESCE((SELECT SUM(rt.amount)
                      FROM transections rt
                      JOIN orders r ON r.id = rt.order_id
                      WHERE r.user_id = {$id} AND r.type = 7 AND r.archived_at IS NULL
                        AND rt.tran_type = '7'
                        AND rt.description LIKE 'مرتجع نقدي%'), 0)
          - COALESCE((SELECT SUM(p.amount)
                      FROM transections p
                      WHERE p.customer_id = {$id} AND p.order_id IS NULL
                        AND ((p.tran_type = 'Receivable' AND p.credit = 0) OR p.tran_type = 'Income')), 0)
          + COALESCE((SELECT SUM(x.amount)
                      FROM transections x
                      WHERE x.customer_id = {$id} AND x.order_id IS NULL AND x.tran_type = '13'), 0)
        , 2)";
    }

    /** يضيف عمود debt إلى استعلام على جدول العملاء. */
    public static function select(EloquentBuilder|QueryBuilder $query, string $table = 'customers'): EloquentBuilder|QueryBuilder
    {
        return $query->selectRaw(self::sql($table) . ' as debt');
    }

    /** مديونية عميل واحد. */
    public static function for(int $customerId): float
    {
        return (float) DB::table('customers')->where('id', $customerId)
            ->selectRaw(self::sql() . ' as debt')->value('debt');
    }
}
