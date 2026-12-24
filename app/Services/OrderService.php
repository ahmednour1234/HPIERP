<?php

namespace App\Services;

use App\CPU\Helpers;
use App\Models\Account;
use App\Models\Customer;
use App\Models\CustomerPrice;
use App\Models\CurrentOrder;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\Seller;
use App\Models\SellerPrice;
use App\Models\Stock;
use App\Models\Transection;
use App\Repositories\CustomerRepository;
use App\Repositories\OrderRepository;
use App\Services\Exceptions\InsufficientStockException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Point-of-sale orders for a van seller.
 *
 * Order types, as used throughout the schema:
 *   4  sale        7  return        12, 24  installment variants
 */
class OrderService
{
    public const TYPE_SALE   = 4;
    public const TYPE_RETURN = 7;

    /** عمود orders.cash: نقدي أم آجل. */
    public const CASH   = 1;
    public const CREDIT = 2;
    public const STOCK_CONSUMING = [4, 12, 24];

    public function __construct(
        private OrderRepository $orders,
        private CustomerRepository $customers
    ) {
    }

    public function list(int $sellerId, array $filters): LengthAwarePaginator
    {
        return $this->orders->forSeller(
            $sellerId, $filters,
            (int) ($filters['limit'] ?? 25),
            (int) ($filters['offset'] ?? 1)
        );
    }

    /** Totals for the same filters the listing used. */
    public function totals(int $sellerId, array $filters): array
    {
        return $this->orders->totalsForSeller($sellerId, $filters);
    }

    public function invoice(int $orderId, int $sellerId): Order
    {
        $order = $this->orders->withDetails($orderId);

        if (!$order) {
            throw (new \Illuminate\Database\Eloquent\ModelNotFoundException())
                ->setModel(Order::class, $orderId);
        }

        // A seller may only read their own invoices; v1 returned any order by id.
        if ((int) $order->owner_id !== $sellerId) {
            throw new AuthorizationException('This order does not belong to you');
        }

        return $order;
    }

    public function forCustomer(int $customerId, int $sellerId, array $filters): LengthAwarePaginator
    {
        if (!$this->customers->belongsToSeller($customerId, $sellerId)) {
            throw new AuthorizationException('This customer is not assigned to you');
        }

        return $this->orders->forCustomer(
            $customerId,
            (int) ($filters['limit'] ?? 25),
            (int) ($filters['offset'] ?? 1)
        );
    }

    /**
     * What is still returnable on an invoice.
     *
     * A return is always against an original sale: the client asks for the
     * invoice, gets each line with how much has already come back, and can
     * only send quantities within what is left.
     */
    public function returnableLines(int $orderId, int $sellerId): array
    {
        $order = $this->invoice($orderId, $sellerId);

        $this->assertReturnable($order);

        // نفس نسبة الخصم المطبَّقة عند تسجيل المرتجع، ليرى المندوب المبلغ
        // الذي سيُرَدّ فعلًا لا سعر القائمة.
        $base = $order->details->sum(fn ($l) => ((float) $l->price - (float) $l->discount_on_product
            + (float) $l->tax_amount) * (float) $l->quantity);
        $ratio = $base > 0 ? min(1, max(0, (float) $order->order_amount / $base)) : 0;

        $lines = $order->details->map(function ($line) use ($ratio) {
            $snapshot = json_decode($line->product_details, true);
            $sold     = (float) $line->quantity;
            $returned = (float) ($line->quantity_returned ?? 0);

            return [
                'order_detail_id'     => $line->id,
                'product_id'          => (int) $line->product_id,
                'product_name'        => $snapshot['name'] ?? null,
                'product_code'        => $snapshot['product_code'] ?? null,
                'unit_value'          => (float) ($snapshot['unit_value'] ?? 1),
                'price'               => (float) $line->price,
                'tax_amount'          => (float) $line->tax_amount,
                'discount_on_product' => (float) $line->discount_on_product,
                // سعر الوحدة الصافي بعد كل الخصومات والضريبة: ما يُرَدّ عنها.
                'net_price'           => round(((float) $line->price - (float) $line->discount_on_product
                    + (float) $line->tax_amount) * $ratio, 2),
                'quantity_sold'       => $sold,
                'quantity_returned'   => $returned,
                'quantity_returnable' => max($sold - $returned, 0),
            ];
        })->values()->all();

        return [
            'order' => [
                'id'             => $order->id,
                'type'           => (int) $order->type,
                'order_amount'   => (float) $order->order_amount,
                'collected_cash' => (float) $order->collected_cash,
                'created_at'     => optional($order->created_at)->toIso8601String(),
                'customer'       => $order->customer ? [
                    'id'     => $order->customer->id,
                    'name'   => $order->customer->name,
                    'mobile' => $order->customer->mobile,
                ] : null,
            ],
            'lines'          => $lines,
            'fully_returned' => collect($lines)->every(fn ($l) => $l['quantity_returnable'] <= 0),
        ];
    }

    /**
     * Return part or all of an invoice.
     *
     * The refund is written as its own order of type 7 carrying `parent_id`,
     * so the original invoice stays intact and the two can be reconciled.
     * Each line's `quantity_returned` is bumped on the original, which is what
     * stops the same units being returned twice.
     */
    public function returnAgainstInvoice(int $sellerId, array $data): Order
    {
        $original = $this->invoice((int) $data['order_id'], $sellerId);

        $this->assertReturnable($original);

        return DB::transaction(function () use ($sellerId, $original, $data) {
            // Lock the lines so two concurrent returns cannot both pass the
            // "how much is left" check.
            $details = OrderDetail::where('order_id', $original->id)
                ->lockForUpdate()->get()->keyBy('product_id');

            $stocks = Stock::where('seller_id', $sellerId)
                ->whereIn('product_id', array_column($data['items'], 'product_id'))
                ->lockForUpdate()->get()->keyBy('product_id');

            // الخصم الإضافي وخصم الكوبون مسجَّلان على الفاتورة لا على
            // السطور، فالرد بسعر السطر يعيد للعميل أكثر مما دفع (فاتورة
            // 103335: 375 رُدّت بينما المحسوب عليه 262.5). نسبة ما دفعه
            // فعلًا إلى قيمة السطور تُطبَّق على كل وحدة مرتجعة، كما تفعل
            // شاشة المرتجعات على الويب.
            $base = $details->sum(fn ($l) => ((float) $l->price - (float) $l->discount_on_product
                + (float) $l->tax_amount) * (float) $l->quantity);
            $ratio = $base > 0 ? min(1, max(0, (float) $original->order_amount / $base)) : 0;

            $lines    = [];
            $refund   = 0.0;
            $taxTotal = 0.0;

            foreach ($data['items'] as $item) {
                $productId = (int) $item['product_id'];
                $quantity  = (float) $item['quantity'];

                $line = $details->get($productId);
                if (!$line) {
                    throw new \InvalidArgumentException(
                        'Product ' . $productId . ' is not on invoice ' . $original->id . '.'
                    );
                }

                $alreadyReturned = (float) ($line->quantity_returned ?? 0);
                $returnable      = (float) $line->quantity - $alreadyReturned;

                if ($quantity > $returnable) {
                    $snapshot = json_decode($line->product_details, true);
                    throw new \InvalidArgumentException(sprintf(
                        'Only %s of %s can still be returned (%s already returned).',
                        $this->trimNumber($returnable),
                        $snapshot['name'] ?? ('product ' . $productId),
                        $this->trimNumber($alreadyReturned)
                    ));
                }

                // Refund at the price actually charged on the invoice, not the
                // catalogue price, which may have moved since.
                $price        = (float) $line->price;
                $lineTax      = (float) $line->tax_amount * $ratio;
                $lineDiscount = $price - ($price - (float) $line->discount_on_product) * $ratio;

                $refund   += ($price - $lineDiscount) * $quantity;
                $taxTotal += $lineTax * $quantity;

                $line->quantity_returned = $alreadyReturned + $quantity;
                $line->save();

                // The units come back onto the van.
                $stock = $stocks->get($productId);
                if ($stock) {
                    $stock->stock += $quantity;
                    $stock->save();
                }

                $lines[] = [
                    'product_id'          => $productId,
                    'product_details'     => $line->product_details,
                    'quantity'            => $quantity,
                    'price'               => $price,
                    'tax_amount'          => $lineTax,
                    'discount_on_product' => $lineDiscount,
                    'discount_type'       => $line->discount_type,
                    'update_flag'         => 0,
                    'created_at'          => now(),
                    'updated_at'          => now(),
                ];
            }

            $grandTotal = round($refund + $taxTotal, 2);

            // Cash the customer paid on the invoice and has not had back yet.
            // The seller hands that back, so it leaves the seller's custody
            // instead of becoming a credit on the customer's account.
            $cashBack      = self::cashBackFor($original, $grandTotal);
            $toCustomer    = round($grandTotal - $cashBack, 2);

            $return = Order::create([
                'owner_id'       => $sellerId,
                'user_id'        => $original->user_id,
                'parent_id'      => $original->id,
                'type'           => self::TYPE_RETURN,
                'cash'           => $data['cash'] ?? $original->cash,
                'payment_id'     => $data['type'] ?? $original->payment_id,
                'total_tax'      => $taxTotal,
                'order_amount'   => round($grandTotal, 2),
                'collected_cash' => $grandTotal,
                'update_flag'    => 0,
            ]);

            foreach ($lines as &$line) {
                $line['order_id'] = $return->id;
            }
            unset($line);
            OrderDetail::insert($lines);

            // One row per destination of the refund. The cash row carries the
            // «مرتجع نقدي» description that CustomerDebt reads: that part went
            // back to the customer in hand and is no longer owed to them.
            $refundRows = array_filter([
                ['amount' => $cashBack,   'description' => 'مرتجع نقدي للفاتورة ' . $original->id],
                ['amount' => $toCustomer, 'description' => $data['note'] ?? 'مرتجع مبيعات'],
            ], fn ($row) => $row['amount'] > 0);

            foreach ($refundRows as $row) {
                Transection::create([
                    'tran_type'   => (string) self::TYPE_RETURN,
                    'seller_id'   => $sellerId,
                    'account_id'  => $data['type'] ?? $original->payment_id,
                    'customer_id' => $original->user_id,
                    'order_id'    => $return->id,
                    'amount'      => $row['amount'],
                    'cash'        => $data['cash'] ?? $original->cash,
                    'description' => $row['description'],
                    'debit'       => 0,
                    'credit'      => 1,
                    'balance'     => $row['amount'],
                    'date'        => now()->toDateString(),
                ]);
            }

            // The refund comes off what the customer owes.
            $customer = Customer::find($original->user_id);
            if ($customer && $toCustomer > 0) {
                $customer->balance = (float) $customer->balance + $toCustomer;
                $customer->save();
            }

            // The cash given back comes out of the seller who holds it.
            if ($cashBack > 0) {
                $seller = Seller::lockForUpdate()->find($sellerId);
                if ($seller) {
                    $seller->credit = (string) ((float) $seller->credit - $cashBack);
                    $seller->save();
                }
            }

            return $return->load(['details', 'customer']);
        });
    }

    /**
     * How much of a new return of $returnTotal goes back to the customer in cash.
     *
     * A return first clears what is still unpaid on the invoice; only what is
     * left over was paid already and is handed back. A cash invoice paid in
     * full gives it all back; an unpaid credit invoice gives nothing back.
     * Call before the new return is saved.
     */
    public static function cashBackFor(Order $invoice, float $returnTotal): float
    {
        $returnedBefore = (float) Order::where('parent_id', $invoice->id)
            ->where('type', self::TYPE_RETURN)->sum(DB::raw('ABS(order_amount)'));
        $owed = (float) $invoice->order_amount - (float) $invoice->transaction_reference
              - ($returnedBefore - self::cashRefunded($invoice->id));

        return round(min($returnTotal, max(0, $returnTotal - max(0, $owed))), 2);
    }

    /**
     * Cash already handed back to the customer on returns against an invoice.
     * Read from the «مرتجع نقدي» rows, the same ones CustomerDebt reads; the
     * order columns cannot hold it (Order::saving keeps them equal).
     */
    public static function cashRefunded(int $invoiceId): float
    {
        return round((float) DB::table('transections as t')
            ->join('orders as r', 'r.id', '=', 't.order_id')
            ->where('r.parent_id', $invoiceId)
            ->where('r.type', self::TYPE_RETURN)
            ->where('t.tran_type', (string) self::TYPE_RETURN)
            ->where('t.description', 'like', 'مرتجع نقدي%')
            ->sum('t.amount'), 2);
    }

    /** Returns are only meaningful against a sale. */
    private function assertReturnable(Order $order): void
    {
        if (!in_array((int) $order->type, [self::TYPE_SALE, 12, 24], true)) {
            throw new \InvalidArgumentException('Only a sale invoice can be returned against.');
        }
    }

    /** 3.00 -> "3", 2.50 -> "2.5" — for readable error messages. */
    private function trimNumber(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.') ?: '0';
    }

    /**
     * Record a payment against an invoice.
     *
     * Distinct from `customers/add-balance`, which settles a customer's overall
     * balance without reference to a document: this one is tied to a specific
     * invoice, so `collected_cash` on that invoice moves and its derived
     * payment_status follows.
     *
     * The invoice, the account and the customer are all locked for the
     * duration, so two collections filed at once cannot both read the same
     * remaining figure and together overpay the invoice.
     */
    public function collectPayment(int $orderId, int $sellerId, array $data, ?UploadedFile $image = null): array
    {
        // Ownership is checked before anything is written or uploaded.
        $this->invoice($orderId, $sellerId);

        // A file write cannot be rolled back, so it happens outside.
        $imagePath = $image ? Helpers::upload('shop/', 'png', $image) : null;

        return DB::transaction(function () use ($orderId, $sellerId, $data, $imagePath) {
            $order = Order::lockForUpdate()->findOrFail($orderId);

            if ((int) $order->type === self::TYPE_RETURN) {
                throw new \InvalidArgumentException('لا يمكن تحصيل فاتورة مرتجع');
            }

            $amount    = round((float) $data['amount'], 2);
            $total     = round((float) $order->order_amount, 2);
            // المحصَّل من transaction_reference: هي السجلّ الكامل — تحصيل
            // شاشة العميل يزيدها، وهي مضبوطة على كل فاتورة فيها
            // collected_cash بينما العكس غير صحيح.
            $collected = round((float) $order->transaction_reference, 2);
            // Returned goods are no longer owed.
            $returned  = round((float) Order::where('parent_id', $order->id)
                ->where('type', self::TYPE_RETURN)->sum(DB::raw('ABS(order_amount)')), 2);
            $remaining = round($total - $returned - $collected, 2);

            if ($amount > $remaining) {
                throw new \InvalidArgumentException('المبلغ يتجاوز المتبقّي على الفاتورة');
            }

            $account = Account::lockForUpdate()->findOrFail($data['account_id']);

            Transection::create([
                'tran_type'   => 'Receivable',
                'account_id'  => $account->id,
                'seller_id'   => ($data['collect_to'] ?? 'seller') === 'account'
                    ? $sellerId
                    : (int) ($data['collector_id'] ?? $sellerId),
                'customer_id' => $order->user_id,
                'order_id'    => $order->id,
                'amount'      => $amount,
                'description' => $data['note'] ?? 'تحصيل فاتورة',
                'debit'       => 1,
                'credit'      => 0,
                'balance'     => $account->balance + $amount,
                'date'        => $data['date'],
                'cash'        => $data['cash'] ?? $order->cash,
                'img'         => $imagePath,
            ]);

            $account->balance  = $account->balance + $amount;
            $account->total_in = $account->total_in + $amount;
            $account->save();

            // What the customer owes comes down by what was collected.
            $customer = Customer::lockForUpdate()->find($order->user_id);
            // التحصيل يُنقص المديونية (credit). كان يُنقص balance، وهو رصيد
            // المرتجعات لصالح العميل، فتتضاعف المديونية في حساب الويب.
            if ($customer) {
                $customer->credit = (float) $customer->credit - $amount;
                $customer->save();
            }

            // يُكتب العمودان معًا: transaction_reference هو ما تقرؤه
            // الفلاتر والتقارير، وcollected_cash يبقى لما زال يقرؤه.
            $order->transaction_reference = $collected + $amount;
            $order->collected_cash        = $collected + $amount;
            $order->save();

            // عهدة المحصِّل وعمولته.
            //
            // كانت v2 لا تمسّ العمودين إطلاقًا بينما تحدّثهما v1، فكل
            // تحصيل من هذه النقطة لا يظهر في عهدة المندوب ولا عمولته.
            //
            // القاعدة كقاعدة v1: المال في يد القابض فيدخل عهدته
            // (credit) ليورّده، والعمولة لصاحب البيعة لا لمن حصّلها،
            // فلا تُحتسب على فاتورة رُحِّلت إليه.
            //
            // من الويب يختار الإداري وجهة المبلغ: collect_to = 'account'
            // يعني أن المال دخل الحساب مباشرة فلا يُحمَّل على عهدة أحد،
            // و'seller' يحمّله على عهدة collector_id (أو صاحب الفاتورة).
            $collectTo   = $data['collect_to'] ?? 'seller';
            $collectorId = (int) ($data['collector_id'] ?? $sellerId);

            // العمولة لصاحب البيعة: إن حصّلها هو، أو دخل المال الحساب مباشرة.
            if ($collectTo === 'account' || (int) $order->owner_id === $collectorId) {
                $owner = Seller::lockForUpdate()->find($order->owner_id);
                if ($owner) {
                    $owner->commission = (string) ((float) $owner->commission + $amount);
                    $owner->save();
                }
            }

            if ($collectTo !== 'account') {
                $collector = Seller::lockForUpdate()->find($collectorId);
                if ($collector) {
                    $collector->credit = (string) ((float) $collector->credit + $amount);
                    $collector->save();
                }
            }

            $nowCollected = round((float) $order->transaction_reference, 2);
            $nowRemaining = round(max($total - $nowCollected, 0), 2);

            return [
                'order_id'       => $order->id,
                'order_amount'   => $total,
                'collected_cash' => $nowCollected,
                'remaining'      => $nowRemaining,
                // Mirrors the payment_status filter on GET /orders.
                'payment_status' => $nowCollected >= $total
                    ? 'paid'
                    : ($nowCollected > 0 ? 'partial' : 'unpaid'),
            ];
        });
    }
    /**
     * Place an order.
     *
     * Everything - the order, its lines, the stock movements and the ledger
     * entry - is written in one database transaction. The v1 version mutated
     * stock *before* its try block, so a later failure left stock decremented
     * with no order to show for it.
     */
    public function place(int $sellerId, array $data, ?UploadedFile $image = null): Order
    {
        $customer = Customer::find($data['user_id']);
        if (!$customer) {
            throw (new \Illuminate\Database\Eloquent\ModelNotFoundException())
                ->setModel(Customer::class, $data['user_id']);
        }

        $type = (int) ($data['order_type'] ?? self::TYPE_SALE);
        $cart = $data['cart'];

        // Stored outside the transaction: a file write cannot be rolled back,
        // and an orphaned upload is cheaper than a failed order.
        $imagePath = $image ? Helpers::upload('shop/', 'png', $image) : null;

        return DB::transaction(function () use ($sellerId, $customer, $type, $cart, $data, $imagePath) {
            $productIds = array_column($cart, 'id');

            // Three lookups for the whole cart rather than three per line.
            $products   = Product::whereIn('id', $productIds)->get()->keyBy('id');
            $custPrices = CustomerPrice::where('customer_id', $customer->id)
                ->whereIn('product_id', $productIds)->pluck('price', 'product_id');
            $sellPrices = SellerPrice::where('seller_id', $sellerId)
                ->whereIn('product_id', $productIds)->pluck('price', 'product_id');

            $stocks = Stock::where('seller_id', $sellerId)
                ->whereIn('product_id', $productIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('product_id');

            $lines = [];
            $subTotal = 0.0;
            $discountTotal = 0.0;
            $taxTotal = 0.0;

            foreach ($cart as $item) {
                $product = $products->get($item['id']);
                if (!$product) {
                    throw (new \Illuminate\Database\Eloquent\ModelNotFoundException())
                        ->setModel(Product::class, $item['id']);
                }

                $quantity = (float) $item['quantity'];
                $price    = (float) ($custPrices[$item['id']]
                            ?? $sellPrices[$item['id']]
                            ?? $item['price']
                            ?? $product->selling_price);

                $stock = $stocks->get($item['id']);

                if (in_array($type, self::STOCK_CONSUMING, true)) {
                    if (!$stock || $stock->stock < $quantity) {
                        throw new InsufficientStockException(
                            'Not enough stock for ' . $product->name .
                            ' (have ' . (int) ($stock->stock ?? 0) . ', need ' . (int) $quantity . ').'
                        );
                    }
                    $stock->stock -= $quantity;
                    $stock->save();
                } elseif ($type === self::TYPE_RETURN && $stock) {
                    // A return puts the units back on the van.
                    $stock->stock += $quantity;
                    $stock->save();
                }

                // Per-line tax and discount: use what the client sent when it
                // sent something, otherwise fall back to the product's own
                // configured values.
                //
                // v1 stored Helpers::discount_calculate() on the line but added
                // $cartItem['discount'] to the order total, so the invoice and
                // its lines could disagree whenever the two differed. Here one
                // figure is used for both.
                $lineTax = isset($item['tax'])
                    ? (float) $item['tax']
                    : (float) Helpers::tax_calculate($product, $price);

                $lineDiscount = $this->lineDiscount($item, $product, $price);

                $lines[] = [
                    'product_id'          => $product->id,
                    'product_details'     => $product->toJson(),
                    'quantity'            => $quantity,
                    'price'               => $price,
                    'tax_amount'          => $lineTax,
                    'discount_on_product' => $lineDiscount,
                    'discount_type'       => $item['discount_type'] ?? $product->discount_type ?? 'amount',
                    'update_flag'         => 0,
                    'created_at'          => now(),
                    'updated_at'          => now(),
                ];

                $subTotal      += $price * $quantity;
                $discountTotal += $lineDiscount * $quantity;
                $taxTotal      += $lineTax * $quantity;

                $product->increment('order_count');
            }

            $extraDiscount = $this->extraDiscount($data, $subTotal - $discountTotal);
            $couponDiscount = (float) ($data['coupon_discount'] ?? 0);
            $grandTotal = ($subTotal - $discountTotal) + $taxTotal - $extraDiscount - $couponDiscount;

            // A discount that wipes out the whole invoice leaves nothing to collect.
            if (($extraDiscount > 0 || $couponDiscount > 0) && round($grandTotal, 2) <= 0) {
                throw new \InvalidArgumentException('لا يمكن أن يكون إجمالي الفاتورة صفرًا بعد الخصم');
            }

            // نوع الدفع حين لا يرسله التطبيق: كان الافتراضي «كاش» دائمًا،
            // فتُكتب فاتورة على رصيد العميل لم يُحصَّل منها شيء «كاش».
            $data['cash'] = $this->resolveCash($data, $grandTotal);

            $order = Order::create([
                'owner_id'               => $sellerId,
                'user_id'                => $customer->id,
                'type'                   => $type,
                'cash'                   => $data['cash'] ?? 1,
                'payment_id'             => $data['type'] ?? null,
                'total_tax'              => $taxTotal,
                'order_amount'           => round((float) ($data['order_amount'] ?? $grandTotal), 2),
                'extra_discount'         => $extraDiscount,
                'coupon_code'            => $data['coupon_code'] ?? null,
                'coupon_discount_amount' => $couponDiscount,
                'coupon_discount_title'  => $data['coupon_title'] ?? null,
                // فاتورة آجل بلا مبلغٍ مُرسَل لم يُحصَّل منها شيء.
                //
                // كان الافتراضي $grandTotal فتُكتب الفاتورة محصَّلةً
                // بالكامل لحظة إنشائها، وتظهر في الشاشة «محصّلة
                // بالكامل» وهي دَين لم يُقبض منه قرش. النقدي وحده هو
                // المحصَّل عند البيع.
                'collected_cash'         => $this->collectedAtSale($data, $grandTotal),
                'transaction_reference'  => $this->collectedAtSale($data, $grandTotal),
                'img'                    => $imagePath,
                'update_flag'            => 0,
            ]);

            foreach ($lines as &$line) {
                $line['order_id'] = $order->id;
            }
            unset($line);
            OrderDetail::insert($lines);

            // The working copy the settlement screen reads.
            CurrentOrder::create([
                'owner_id'     => $sellerId,
                'user_id'      => $customer->id,
                'type'         => $type,
                'cash'         => $data['cash'] ?? 1,
                'total_tax'    => $taxTotal,
                'order_amount' => round((float) ($data['order_amount'] ?? $grandTotal), 2),
                'collected_cash' => $this->collectedAtSale($data, $grandTotal),
            ]);

            // Installment variants are settled separately, so they post no
            // ledger entry here.
            if (!in_array($type, [12, 24], true)) {
                Transection::create([
                    'tran_type'   => (string) $type,
                    'seller_id'   => $sellerId,
                    'account_id'  => $data['type'] ?? null,
                    'customer_id' => $customer->id,
                    'order_id'    => $order->id,
                    'amount'      => $data['collected_cash'] ?? $grandTotal,
                    'cash'        => $data['cash'] ?? 1,
                    'description' => $type === self::TYPE_SALE ? 'مبيعات' : 'مرتجع مبيعات',
                    'date'        => now()->toDateString(),
                    'balance'     => $data['collected_cash'] ?? $grandTotal,
                    'img'         => $imagePath,
                ]);

                if ($type === self::TYPE_RETURN) {
                    // balance is nullable and increment() on NULL stays NULL,
                    // so normalise before crediting the refund.
                    $customer->balance = (float) $customer->balance + $grandTotal;
                    $customer->save();
                }

                // ما بقي على فاتورة البيع يدخل مديونية العميل (credit) كما
                // يفعل v1 والويب؛ كان v2 لا يسجّله فيظهر العميل غير مدين.
                if ($type === self::TYPE_SALE) {
                    $owed = round((float) $order->order_amount - (float) $order->transaction_reference, 2);
                    if ($owed > 0) {
                        $customer->credit = (float) $customer->credit + $owed;
                        $customer->save();
                    }

                    // المقبوض عند البيع في يد المندوب: يدخل عهدته وعمولته
                    // كما يفعل v1. كان v2 لا يسجّله، فنقصت عهدة كل مندوب
                    // بكل ما قبضه نقدًا عند البيع منذ 2026-10-03.
                    $paid = round((float) $order->transaction_reference, 2);
                    if ($paid > 0) {
                        $seller = Seller::lockForUpdate()->find($sellerId);
                        if ($seller) {
                            $seller->credit     = (string) ((float) $seller->credit + $paid);
                            $seller->commission = (string) ((float) $seller->commission + $paid);
                            $seller->save();
                        }
                    }
                }
            }

            return $order->load(['details', 'customer']);
        });
    }

    /**
     * A line's discount.
     *
     * A percentage is applied to that line's price; an amount is taken as
     * given. Falls back to the product's own discount when the client sends
     * none.
     */
    private function lineDiscount(array $item, Product $product, float $price): float
    {
        if (!isset($item['discount'])) {
            return (float) Helpers::discount_calculate($product, $price);
        }

        $discount = (float) $item['discount'];
        $type     = $item['discount_type'] ?? $product->discount_type ?? 'amount';

        return $type === 'percent' ? ($price / 100) * $discount : $discount;
    }

    /**
     * ما حُصِّل لحظة البيع.
     *
     * الآجل (cash = 2) دَين: لا يُقبض منه شيء عند الإنشاء ما لم يُرسل
     * التطبيق مبلغًا صراحةً. كان الافتراضي قيمة الفاتورة كاملة، فتولد
     * الفاتورة الآجلة «محصّلة بالكامل» ويختفي الدَّين من الشاشة ومن
     * فلاتر التحصيل.
     *
     * النقدي يبقى على افتراضه: بيعٌ نقديٌّ قُبض ثمنه عند تسليمه.
     */
    /**
     * كاش أو آجل. المُرسَل يُحترم؛ وإلا فالفاتورة آجل إن لم يكن لها حساب
     * دفع (تُحمَّل على رصيد العميل) أو أُرسل مبلغ محصَّل أقل من إجماليها.
     */
    private function resolveCash(array $data, float $grandTotal): int
    {
        if (!empty($data['cash'])) {
            return (int) $data['cash'];
        }

        if (empty($data['type'])) {
            return self::CREDIT;
        }

        if (isset($data['collected_cash']) && (float) $data['collected_cash'] < round($grandTotal, 2)) {
            return self::CREDIT;
        }

        return self::CASH;
    }

    private function collectedAtSale(array $data, float $grandTotal): float
    {
        if (array_key_exists('collected_cash', $data) && $data['collected_cash'] !== null) {
            return round((float) $data['collected_cash'], 2);
        }

        return (int) ($data['cash'] ?? self::CASH) === self::CREDIT ? 0.0 : round($grandTotal, 2);
    }

    private function extraDiscount(array $data, float $netTotal): float
    {
        $value = (float) ($data['extra_discount'] ?? 0);

        return ($data['extra_discount_type'] ?? null) === 'percent'
            ? ($netTotal * $value) / 100
            : $value;
    }
}
