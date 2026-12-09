<?php

namespace App\Services;

use App\Models\StockOrder;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * مصدر واحد لتحصيلات العملاء، لكل الشاشات والتقارير.
 *
 * التحصيل يُسجَّل في مكانين حسب من سجّله:
 *
 * - history_installments: تطبيق v1 (place/installment) وتحصيل شاشة العميل
 *   في الويب. صفوف supplier_id فيها مدفوعات موردين لا تحصيلات، فتُستبعد.
 * - transections: تطبيق v2 والويب الجديد (OrderService::collectPayment)
 *   قيد Receivable مدين (debit=1) على فاتورة، ولا يكتب في history_installments.
 *
 * رد تحصيل v2 (order_reverse_collection) قيد Receivable دائن على الفاتورة؛
 * يُحتسب بمبلغ سالب فقط إن سبقه تحصيل v2 على نفس الفاتورة، لأن الرد على
 * فاتورة بلا تحصيل v2 يلغي مبلغ بيع كاش أو قسطًا قديمًا لم يُحتسب هنا.
 *
 * الصفوف: source (installment|receivable|reversal), id, seller_id,
 * customer_id, order_id, amount, note, img, created_at.
 */
class CollectionsQuery
{
    /** @param array<int>|null $sellerIds null = كل المناديب */
    public static function rows(?array $sellerIds = null): Builder
    {
        $installments = DB::table('history_installments')
            ->selectRaw("'installment' as source, id, seller_id, customer_id, order_id,
                         total_price as amount, note, img, created_at")
            ->whereNull('supplier_id');

        $receivables = DB::table('transections')
            ->selectRaw("'receivable' as source, id, seller_id, customer_id, order_id,
                         amount, description as note, img, COALESCE(date, created_at) as created_at")
            ->where('tran_type', 'Receivable')
            ->where('debit', 1)->where('credit', 0)
            ->whereNotNull('order_id');

        $reversals = DB::table('transections as r')
            ->selectRaw("'reversal' as source, r.id, r.seller_id, r.customer_id, r.order_id,
                         -r.amount as amount, r.description as note, r.img,
                         COALESCE(r.date, r.created_at) as created_at")
            ->where('r.tran_type', 'Receivable')
            ->where('r.debit', 0)->where('r.credit', 1)
            ->whereNotNull('r.order_id')
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('transections as c')
                ->whereColumn('c.order_id', 'r.order_id')
                ->where('c.tran_type', 'Receivable')
                ->where('c.debit', 1)->where('c.credit', 0)
                ->whereColumn('c.id', '<', 'r.id'));

        if ($sellerIds !== null) {
            $installments->whereIn('seller_id', $sellerIds);
            $receivables->whereIn('seller_id', $sellerIds);
            $reversals->whereIn('r.seller_id', $sellerIds);
        }

        return DB::query()->fromSub(
            $installments->unionAll($receivables)->unionAll($reversals),
            'c'
        );
    }

    /** صافي تحصيلات كل مندوب: [seller_id => total]. */
    public static function totalsBySeller(array $sellerIds, ?Carbon $from = null): array
    {
        return self::rows($sellerIds)
            ->when($from, fn ($q) => $q->where('created_at', '>', $from))
            ->selectRaw('seller_id, COALESCE(SUM(amount), 0) as total')
            ->groupBy('seller_id')
            ->pluck('total', 'seller_id')
            ->map(fn ($v) => (float) $v)
            ->all();
    }

    /**
     * تحصيلات المندوب منذ آخر تقفيلة له (أو منذ البداية إن لم يقفل).
     *
     * التقفيلة تصفّر حركات transections (active=0) لكنها لم تكن تمسّ
     * installments، فكانت خانة التحصيل تجمع كل ما حصّله المندوب منذ بدأ.
     */
    public static function sinceLastSettlement(int $sellerId, ?int $exceptSettlementId = null): float
    {
        return (float) (self::totalsBySeller([$sellerId], self::lastSettlementAt($sellerId, $exceptSettlementId))[$sellerId] ?? 0);
    }

    public static function lastSettlementAt(int $sellerId, ?int $exceptSettlementId = null): ?Carbon
    {
        $at = StockOrder::where('seller_id', $sellerId)
            ->whereNotNull('statistcs')
            ->when($exceptSettlementId, fn ($q) => $q->where('id', '!=', $exceptSettlementId))
            ->max('created_at');

        return $at ? Carbon::parse($at) : null;
    }
}
