<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminSeller;
use App\Models\Installment;
use App\Models\Order;
use App\Models\Product;
use App\Models\Region;
use App\Models\Seller;
use App\Models\Stock;
use App\Models\StockHistory;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * تقرير ملخص المبيعات الشهري.
 *
 * مبني على الشكل المطلوب: صفوف مقارنة ثابتة × أعمدة منتجات، يُعرض لكل منطقة
 * على حدة ثم في جداول مجمّعة لكل المناطق. يغطي ثلاثة أقسام:
 *   1) المخزون   — المتبقي مع المناديب، المرسل من المخازن، المُوفَّر، الباقي
 *   2) المبيعات  — الآجل، المحصل من الآجل، المحصل نقدي، المرحّل للشهر القادم
 *   3) التحصيلات — عدد العبوات والمبلغ لكل منطقة مع نسبة التحقيق لكل منتج
 */
class MonthlySalesReportController extends Controller
{
    private const TYPE_RETURN = 7;
    private const STOCK_SALE_TYPES = [4, 12, 24];

    public function index(Request $request)
    {
        $data = $this->build($request);

        return view('admin-views.reports.monthly-sales', $data + [
            'allProducts' => Product::orderBy('name')->get(['id', 'name', 'name_en']),
            'allRegions'  => Region::orderBy('name')->get(['id', 'name']),
            'selectedProductIds' => array_map('intval', (array) $request->input('product_ids', [])),
            'selectedRegionIds'  => array_map('intval', (array) $request->input('region_ids', [])),
            'allSellers'         => $this->filterSellers(),
            'selectedSellerIds'  => array_map('intval', (array) $request->input('seller_ids', [])),
        ]);
    }

    /** كل بيانات التقرير، مشتركة بين الشاشة والتصدير. */
    private function build(Request $request): array
    {
        $request->validate([
            'month'         => 'nullable|date_format:Y-m',
            'product_ids'   => 'nullable|array',
            'product_ids.*' => 'exists:products,id',
            'region_ids'    => 'nullable|array',
            'region_ids.*'  => 'exists:regions,id',
            'seller_ids'    => 'nullable|array',
            'seller_ids.*'  => 'exists:admins,id',
            'section'       => 'nullable|in:all,stock,sales,collections',
            'sections'      => 'nullable|array',
            'sections.*'    => 'in:stock,sales,collections',
        ]);

        $month = $request->filled('month')
            ? Carbon::createFromFormat('Y-m', $request->input('month'))->startOfMonth()
            : Carbon::now()->startOfMonth();

        $start = $month->copy()->startOfMonth();
        $end   = $month->copy()->endOfMonth();

        $sellerIds = $this->sellerIds((array) $request->input('seller_ids', []));
        $products  = $this->columnProducts((array) $request->input('product_ids', []), $sellerIds, $start, $end);
        $regions   = $this->reportRegions((array) $request->input('region_ids', []), $sellerIds);

        // تحميل واحد لكل ما تحتاجه الأقسام، بدل استعلام لكل منطقة.
        $this->cache = [
            'monthOrders' => Order::where('type', 4)->whereIn('owner_id', $sellerIds)
                ->whereBetween('created_at', [$start, $end])
                ->with(['details', 'customer:id,region_id'])->get(),

            'priorOrders' => Order::where('type', 4)->whereIn('owner_id', $sellerIds)
                ->where('created_at', '<', $start)
                ->with(['details', 'customer:id,region_id'])->get(),

            // التحصيل يُنسب إلى الفاتورة لا إلى من قبضه.
            //
            // كان الترشيح على installments.seller_id بينما الفواتير
            // تُجمع بـ owner_id، فقسطٌ يقبضه مندوبٌ عن فاتورة زميله
            // يسقط من التقرير كله: لا يظهر عند صاحب الفاتورة لأن
            // الفلتر استبعده، ولا عند القابض لأن الفاتورة ليست في
            // قائمته. الربط بالفواتير المعروضة يعيد هذه المبالغ.
            'paidThisMonth' => Installment::whereIn(
                    'order_id',
                    Order::where('type', 4)
                        ->whereIn('owner_id', $sellerIds)
                        ->select('id')
                )
                ->whereBetween('created_at', [$start, $end])
                ->select('order_id', DB::raw('SUM(total_price) as paid'))
                ->groupBy('order_id')
                ->pluck('paid', 'order_id'),

            // منها ما قبضه غير صاحب الفاتورة: بعد ترحيل العهدة يصير
            // هذا هو الحال الغالب، ودمجه بالباقي يُخفي من حصّل فعلًا.
            'paidByOthers' => Installment::join('orders', 'orders.id', '=', 'installments.order_id')
                ->where('orders.type', 4)
                ->whereIn('orders.owner_id', $sellerIds)
                ->whereColumn('installments.seller_id', '<>', 'orders.owner_id')
                ->whereBetween('installments.created_at', [$start, $end])
                ->select('installments.order_id', DB::raw('SUM(installments.total_price) as paid'))
                ->groupBy('installments.order_id')
                ->pluck('paid', 'order_id'),

            // مناديب كل منطقة، لتفادي استعلام seller_regions لكل منطقة.
            'sellersByRegion' => DB::table('seller_regions')
                ->whereIn('seller_id', $sellerIds)
                ->get()
                ->groupBy('region_id')
                ->map(fn ($rows) => $rows->pluck('seller_id')->map(fn ($v) => (int) $v)->all())
                ->toArray(),
        ];

        // تحصيل التطبيق وزر «تحصيل» على الويب يُسجَّلان قيدَ Receivable لا
        // قسطًا، فلم يكن التقرير يراهما: تحصيل آجل الأشهر السابقة كله كان
        // يظهر صفرًا. يُضاف هنا صافيًا بعد رد التحصيل، والرد يُحفظ منفصلًا.
        $this->loadReceivables($sellerIds, $start, $end);

        // القسم المعروض: الكل أو المخزون وحده أو المبيعات وحدها. الجانب
        // غير المطلوب لا يُحسب أصلًا بدل أن يُحسب ثم يُخفى.
        // الأقسام المعروضة: أي مجموعة من المخزون والمبيعات والتحصيلات.
        // section القديم (قيمة واحدة) ما زال مقبولًا للروابط المحفوظة.
        $sections = (array) $request->input('sections', []);
        if (empty($sections)) {
            $legacy   = $request->input('section', 'all');
            $sections = $legacy === 'all' ? ['stock', 'sales', 'collections'] : [$legacy];
        }
        $section   = implode(',', $sections);
        $wantStock = in_array('stock', $sections, true);
        $wantSales = in_array('sales', $sections, true);
        // التحصيلات قسم مستقل عن المبيعات: المبيعات ما بيع، والتحصيلات
        // ما دخل فعلًا خلال الشهر من فواتيره ومن آجل الأشهر السابقة.
        $wantCollections = in_array('collections', $sections, true);

        $perRegion = $regions->map(fn ($region) => [
            'region' => $region,
            'stock'  => $wantStock ? $this->stockRows($products, $sellerIds, $start, $end, $region->id) : [],
            'sales'  => $wantSales ? $this->salesRows($products, $sellerIds, $start, $end, $region->id) : [],
        ])->values();

        $collections = $wantCollections
            ? $this->collectionMatrix($products, $regions, $sellerIds, $start, $end)
            : [];

        // الإجمالي يتبع فلتر المناطق: كان يُحسب على كل المناديب وكل
        // الفواتير فيُظهر أرقام الشركة كلها تحت منطقة واحدة.
        $selectedRegions = array_values(array_filter(array_map('intval', (array) $request->input('region_ids', []))));
        $totalsScope     = $selectedRegions ?: null;

        return [
            'month'       => $month,
            'products'    => $products,
            'regions'     => $regions,
            'perRegion'   => $perRegion,
            'section'     => $section,
            'sections'    => $sections,
            'wantStock'   => $wantStock,
            'wantSales'   => $wantSales,
            'wantCollections' => $wantCollections,
            'totals'      => [
                'stock' => $wantStock ? $this->stockRows($products, $sellerIds, $start, $end, $totalsScope) : [],
                'sales' => $wantSales ? $this->salesRows($products, $sellerIds, $start, $end, $totalsScope) : [],
            ],
            'collections' => $collections,
            'handover'    => $wantCollections ? $this->handoverSummary($collections, $sellerIds, $start, $end) : null,
        ];
    }

    /**
     * التحصيل في الشهر (بتاريخ التحصيل من العميل) مقابل ما ورّده المندوب
     * للشركة في نفس الشهر (قيود التوريد tran_type 26 بتاريخها). الفرق سببه
     * تحصيلٌ من شهر سابق ورِّد هذا الشهر، أو تحصيلٌ ما زال مع المندوب.
     */
    private function handoverSummary(array $collections, array $sellerIds, Carbon $start, Carbon $end): array
    {
        $rows = DB::table('transections')
            ->where('tran_type', 26)
            ->whereIn('seller_id', $sellerIds)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('date')->orderBy('id')
            ->get(['id', 'date', 'amount', 'description']);

        $collected = array_sum(array_map(fn ($r) => $r['total']['amount'], $collections));
        $handed = (float) $rows->sum('amount');

        return [
            'collected' => $collected,
            'handed'    => $handed,
            'diff'      => $handed - $collected,
            'rows'      => $rows,
        ];
    }

    /** بيانات محمَّلة مرة واحدة لكل تقرير، تُرشَّح بعدها في الذاكرة. */
    private array $cache = [];

    /**
     * فواتير منطقة أو مجموعة مناطق من مجموعة محمَّلة سلفًا.
     * null تعني كل المناطق؛ مصفوفة تعني المناطق المختارة في الفلتر.
     */
    private function ordersInRegion($orders, int|array|null $regionId)
    {
        if ($regionId === null || $regionId === [] || $regionId === 0) {
            return $orders;
        }
        $wanted = array_map('intval', (array) $regionId);

        return $orders->filter(
            fn ($order) => in_array((int) (optional($order->customer)->region_id ?? 0), $wanted, true)
        );
    }

    /** مناديب منطقة أو مجموعة مناطق، من seller_regions. null تعني الكل. */
    private function sellersInRegion(array $sellerIds, int|array|null $regionId): array
    {
        if ($regionId === null || $regionId === [] || $regionId === 0) {
            return $sellerIds;
        }
        $inRegion = [];
        foreach ((array) $regionId as $id) {
            $inRegion = array_merge($inRegion, $this->cache['sellersByRegion'][(int) $id] ?? []);
        }

        return array_values(array_intersect($sellerIds, array_unique($inRegion)));
    }

    /**
     * المناديب الداخلون في التقرير.
     *
     * نقطة واحدة تحكم النطاق: كل أقسام التقرير (المخزون والمبيعات
     * والتحصيلات) تُبنى من هذه القائمة، فتضييقها بفلتر المندوب يضيّقها
     * جميعًا دون أن يُضاف الفلتر في كل استعلام على حدة.
     *
     * @param array<int, int|string> $requested المختار من قائمة الفلتر
     */
    private function sellerIds(array $requested = []): array
    {
        $admin   = Auth::guard('admin')->user();
        $adminId = optional($admin)->id;

        // المشرف العام يرى كل المناديب.
        //
        // كان النطاق من admin_sellers وحده، ومدير النظام ليس مُسنَدًا
        // إلى أحد فيها، فتخرج قائمته فارغة: أعمدة المنتجات تُبنى من
        // حركة هؤلاء المناديب، فلا منتج يُعرض وتصير كل الصفوف أصفارًا
        // في شهرٍ فيه مئات الفواتير.
        if ($admin && $admin->isSuperAdmin()) {
            $ids = \App\Models\Seller::where('role', 'seller')->pluck('id')->all();
        } else {
            $ids = AdminSeller::where('admin_id', $adminId)->pluck('seller_id')->all();
        }

        $ids[] = $adminId;
        $ids = array_values(array_unique(array_filter($ids)));

        $requested = array_filter(array_map('intval', $requested));

        if (empty($requested)) {
            return $ids;
        }

        // تقاطع لا استبدال: مندوب خارج صلاحية هذا الأدمن لا يدخل التقرير
        // حتى لو ورد رقمه في الرابط.
        $allowed = array_values(array_intersect($ids, $requested));

        // لا تطابق: قائمة فارغة تعني تقريرًا فارغًا، وهو الصحيح، لا
        // الرجوع إلى كل المناديب فيبدو الفلتر كأنه لم يُطبَّق.
        return $allowed;
    }

    /** مناديب هذا الأدمن لملء قائمة الفلتر. */
    private function filterSellers()
    {
        return Seller::whereIn('id', $this->sellerIds())
            ->where('role', 'seller')
            ->orderBy('f_name')
            ->get(['id', 'f_name', 'l_name']);
    }

    /**
     * أعمدة المنتجات. عند عدم الاختيار نعرض المنتجات التي تحرّكت خلال الشهر
     * فقط — عرض الكتالوج كاملًا يجعل الجدول غير قابل للقراءة.
     */
    private function columnProducts(array $productIds, array $sellerIds, Carbon $start, Carbon $end)
    {
        $productIds = array_filter($productIds);

        if (!empty($productIds)) {
            return Product::whereIn('id', $productIds)->orderBy('name')->get(['id', 'name', 'name_en']);
        }

        $movedIds = DB::table('order_details')
            ->join('orders', 'orders.id', '=', 'order_details.order_id')
            ->whereIn('orders.type', array_merge(self::STOCK_SALE_TYPES, [self::TYPE_RETURN]))
            ->whereIn('orders.owner_id', $sellerIds)
            ->whereBetween('orders.created_at', [$start, $end])
            ->distinct()
            ->pluck('order_details.product_id')
            ->filter()
            ->values();

        // أصناف فواتير قديمة حُصِّل عليها خلال الشهر: لم تتحرك هذا الشهر
        // لكن تحصيلها يدخله، فبدونها يسقط من جدول التحصيلات.
        $collectedOrders = DB::table('transections')
            ->where('tran_type', 'Receivable')
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->whereIn('order_id', Order::where('type', 4)->whereIn('owner_id', $sellerIds)->select('id'))
            ->select('order_id')
            ->union(
                Installment::whereBetween('created_at', [$start, $end])
                    ->whereIn('order_id', Order::where('type', 4)->whereIn('owner_id', $sellerIds)->select('id'))
                    ->select('order_id')
            );

        $collectedIds = DB::table('order_details')
            ->whereIn('order_id', $collectedOrders)
            ->distinct()
            ->pluck('product_id')
            ->filter();

        return Product::whereIn('id', $movedIds->merge($collectedIds)->unique()->values())
            ->orderBy('name')->get(['id', 'name', 'name_en']);
    }

    /**
     * المناطق المعروضة.
     *
     * حين يُختار مناديب بعينهم تُعرض مناطقهم وحدها: كانت الدالة تتجاهل
     * الاختيار فتظهر مناطق لا يعمل فيها أحد منهم بجداول أصفار.
     */
    private function reportRegions(array $regionIds, array $sellerIds = [])
    {
        $regionIds = array_filter($regionIds);
        $query = Region::orderBy('name');

        if (!empty($regionIds)) {
            return $query->whereIn('id', $regionIds)->get(['id', 'name']);
        }

        // مناطق المناديب المختارين، من جدول الإسناد.
        $sellerRegionIds = DB::table('seller_regions')
            ->whereIn('seller_id', $sellerIds)
            ->distinct()
            ->pluck('region_id')
            ->filter()
            ->all();

        // المناطق التي لها عملاء فقط؛ جدول regions يحمل محافظات كثيرة
        // غير مستخدمة وعرضها كلها يُغرق التقرير بجداول فارغة.
        $withCustomers = DB::table('customers')
            ->whereNotNull('region_id')
            ->distinct()
            ->pluck('region_id')
            ->all();

        // مندوب بلا مناطق مسندة لا يعني «كل المناطق»، فيُقتصر على ما له
        // عملاء فيه وإلا عاد التقرير إلى ما كان عليه.
        $ids = $sellerRegionIds !== []
            ? array_intersect($sellerRegionIds, $withCustomers)
            : $withCustomers;

        return $query->whereIn('id', $ids)->get(['id', 'name']);
    }

    /** قيد المنطقة على استعلام الطلبات، عبر العميل. */
    private function scopeRegion($query, ?int $regionId)
    {
        if ($regionId) {
            $query->whereHas('customer', fn ($c) => $c->where('region_id', $regionId));
        }

        return $query;
    }

    /**
     * صفوف قسم المخزون لكل منتج.
     *
     * المخزون يُسجَّل على المندوب لا على العميل، فلا منطقة له مباشرة؛ عند
     * تحديد منطقة نقصر الحساب على مناديب تلك المنطقة عبر seller_regions.
     * Sales are counted from invoices, because returns can put units back on
     * the van after an invoice has already reduced the live stock.
     */
    private function stockRows($products, array $sellerIds, Carbon $start, Carbon $end, int|array|null $regionId): array
    {
        $rows = [
            'opening'  => [], // المتبقي مع المناديب (من الشهر السابق)
            'sent'     => [], // المرسل من مخازن الشركة
            'supplied' => [], // عدد الوحدات التي تم توفيرها خلال الشهر
            'closing'  => [], // الباقي مع المناديب (بعد انتهاء الشهر)
        ];

        $scopedSellers = $this->sellersInRegion($sellerIds, $regionId);

        $stockTotals = $this->stockTotals($products->pluck('id')->all(), $scopedSellers, $start, $end);

        foreach ($products as $product) {
            if (empty($scopedSellers)) {
                foreach (array_keys($rows) as $k) {
                    $rows[$k][$product->id] = 0;
                }
                continue;
            }

            // الأعداد مأخوذة من مجاميع محسوبة مسبقًا لكل المنتجات دفعةً
            // واحدة؛ كان هنا استعلامان لكل منتج في كل منطقة (مئات
            // الاستعلامات على تقرير واحد).
            $opening  = (int) ($stockTotals['opening'][$product->id] ?? 0);
            $issued   = (int) ($stockTotals['issued'][$product->id] ?? 0);
            $supplied = (int) ($stockTotals['supplied'][$product->id] ?? 0);
            $returned = (int) ($stockTotals['returned'][$product->id] ?? 0);
            $available = max($opening, $issued);

            $rows['opening'][$product->id]  = $opening;
            $rows['sent'][$product->id]     = max(0, $available - $opening);
            $rows['supplied'][$product->id] = $supplied;
            $rows['closing'][$product->id]  = max(0, $available - $supplied + $returned);
        }

        return $rows;
    }

    /**
     * مجاميع المخزون لكل المنتجات في استعلامين اثنين بدل استعلامين لكل منتج.
     *
     * SUM في قاعدة البيانات بدل تحميل الصفوف وجمعها في PHP.
     */
    private function stockTotals(array $productIds, array $sellerIds, Carbon $start, Carbon $end): array
    {
        $empty = ['opening' => [], 'issued' => [], 'supplied' => [], 'returned' => []];

        if (empty($productIds) || empty($sellerIds)) {
            return $empty;
        }

        // رصيد أول المدة: غير المباع في التسويات السابقة.
        $opening = StockHistory::query()
            ->whereIn('product_id', $productIds)
            ->whereIn('seller_id', $sellerIds)
            ->where('created_at', '<', $start)
            ->groupBy('product_id')
            ->selectRaw('product_id, SUM(CASE WHEN main_stock > stock THEN main_stock - stock ELSE 0 END) as total')
            ->pluck('total', 'product_id')
            ->toArray();

        // Settled stock plus the live van stock for sellers that have not been
        // closed yet. This keeps current sellers visible in the month report.
        $current = StockHistory::query()
            ->whereIn('product_id', $productIds)
            ->whereIn('seller_id', $sellerIds)
            ->whereBetween('created_at', [$start, $end])
            ->groupBy('product_id')
            ->selectRaw('product_id, SUM(main_stock) as issued')
            ->get();

        $issued = $current->pluck('issued', 'product_id')->toArray();

        $live = Stock::query()
            ->whereIn('product_id', $productIds)
            ->whereIn('seller_id', $sellerIds)
            ->groupBy('product_id')
            ->selectRaw('product_id, SUM(main_stock) as issued')
            ->get();

        foreach ($live as $row) {
            $issued[$row->product_id] = (float) ($issued[$row->product_id] ?? 0) + (float) $row->issued;
        }

        return [
            'opening'  => $opening,
            'issued'   => $issued,
            'supplied' => $this->invoiceQuantityTotals($productIds, $sellerIds, self::STOCK_SALE_TYPES, $start, $end),
            'returned' => $this->invoiceQuantityTotals($productIds, $sellerIds, [self::TYPE_RETURN], $start, $end),
        ];
    }

    private function invoiceQuantityTotals(array $productIds, array $sellerIds, array $types, Carbon $start, Carbon $end): array
    {
        if (empty($productIds) || empty($sellerIds) || empty($types)) {
            return [];
        }

        return DB::table('order_details')
            ->join('orders', 'orders.id', '=', 'order_details.order_id')
            ->whereIn('order_details.product_id', $productIds)
            ->whereIn('orders.owner_id', $sellerIds)
            ->whereIn('orders.type', $types)
            ->whereBetween('orders.created_at', [$start, $end])
            ->groupBy('order_details.product_id')
            ->selectRaw('order_details.product_id, SUM(ABS(order_details.quantity)) as total')
            ->pluck('total', 'product_id')
            ->toArray();
    }

    /**
     * صفوف قسم المبيعات لكل منتج: عدد العبوات والمبلغ.
     *
     * التحصيل يقع على الفاتورة ككل لا على صنف بعينه، فيُوزَّع على الأصناف
     * بنسبة قيمة كل صنف من إجمالي الفاتورة.
     */
    private function salesRows($products, array $sellerIds, Carbon $start, Carbon $end, int|array|null $regionId): array
    {
        $productIds = $products->pluck('id')->all();
        $blank = fn () => array_fill_keys($productIds, ['qty' => 0.0, 'amount' => 0.0]);

        $rows = [
            'carried_credit'  => $blank(), // المرحل آجل (من الأشهر السابقة)
            'collected_prior' => $blank(), // المحصل من الآجل (من الأشهر السابقة)
            'collected_month' => $blank(), // المحصل من الآجل (خلال الشهر)
            'collected_cash'  => $blank(), // المحصل نقدي
            'reversed'        => $blank(), // رد تحصيل خلال الشهر (يُطرح)
            'carried_forward' => $blank(), // المرحل آجل للشهر القادم

            // جزء من المحصَّل أعلاه، مفصولًا لا مضافًا: قبضه مندوبٌ
            // غير صاحب الفاتورة. يبقى محسوبًا في صفوف التحصيل كما هو،
            // ويُقرأ هنا من حصّله فعلًا.
            'collected_by_others' => $blank(),
        ];

        if (empty($productIds)) {
            return $rows;
        }

        // الفواتير والتحصيلات مُحمَّلة مرة واحدة في build() وتُرشَّح هنا في
        // الذاكرة؛ كان كل نداء يعيد الاستعلام فتتكرر مئات المرات مع المناطق.
        $monthOrders = $this->ordersInRegion($this->cache['monthOrders'], $regionId);
        $priorOrders = $this->ordersInRegion($this->cache['priorOrders'], $regionId);
        $paidThisMonth = $this->cache['paidThisMonth'];
        $paidByOthers  = $this->cache['paidByOthers'];
        $reversedThisMonth = $this->cache['reversedThisMonth'] ?? [];

        foreach ($monthOrders as $order) {
            $total = (float) $order->order_amount;
            $paid  = (float) $order->transaction_reference;
            $viaInstallment = (float) ($paidThisMonth[$order->id] ?? 0);
            $cash = $this->paidAtSale($order);
            $remaining = max(0.0, $total - $paid);
            $basis = $this->lineBasis($order);

            foreach ($this->allocate($order, $productIds) as $pid => $line) {
                $share = $basis > 0 ? $line['amount'] / $basis : 0;

                $rows['collected_cash'][$pid]['amount'] += $cash * $share;
                if ($cash > 0) {
                    $rows['collected_cash'][$pid]['qty'] += $line['qty'];
                }

                $reversedNow = (float) ($reversedThisMonth[$order->id] ?? 0);
                $rows['collected_month'][$pid]['amount'] += ($viaInstallment + $reversedNow) * $share;
                $rows['reversed'][$pid]['amount'] += $reversedNow * $share;

                $rows['collected_by_others'][$pid]['amount']
                    += (float) ($paidByOthers[$order->id] ?? 0) * $share;

                $rows['carried_forward'][$pid]['amount'] += $remaining * $share;
                if ($remaining > 0) {
                    $rows['carried_forward'][$pid]['qty'] += $line['qty'];
                }
            }
        }

        foreach ($priorOrders as $order) {
            $total   = (float) $order->order_amount;
            $paid    = (float) $order->transaction_reference;
            $paidNow = (float) ($paidThisMonth[$order->id] ?? 0);
            $open    = max(0.0, $total - $paid);
            // ما كان آجلًا عند بداية الشهر = المتبقي الآن + ما حُصِّل خلال الشهر
            $carried = $open + $paidNow;
            $basis   = $this->lineBasis($order);

            foreach ($this->allocate($order, $productIds) as $pid => $line) {
                $share = $basis > 0 ? $line['amount'] / $basis : 0;

                $rows['carried_credit'][$pid]['amount'] += $carried * $share;
                if ($carried > 0) {
                    $rows['carried_credit'][$pid]['qty'] += $line['qty'];
                }

                $reversedNow = (float) ($reversedThisMonth[$order->id] ?? 0);
                $rows['collected_prior'][$pid]['amount'] += ($paidNow + $reversedNow) * $share;
                $rows['reversed'][$pid]['amount'] += $reversedNow * $share;

                $rows['collected_by_others'][$pid]['amount']
                    += (float) ($paidByOthers[$order->id] ?? 0) * $share;

                $rows['carried_forward'][$pid]['amount'] += $open * $share;
                if ($open > 0) {
                    $rows['carried_forward'][$pid]['qty'] += $line['qty'];
                }
            }
        }

        return $rows;
    }


    /**
     * إجمالي قيمة سطور الفاتورة كما هي مسجَّلة في التفاصيل.
     *
     * لا يساوي order_amount: الأسعار في order_details أسعار قائمة، والخصم
     * المطبَّق على الفاتورة غير مسجَّل في السطور (فحص البيانات أظهر نسبة
     * ثابتة ~1.35). لذا تُنسَب حصة كل صنف إلى مجموع السطور لا إلى
     * order_amount، وإلا زاد مجموع الحصص عن 1 وتضخّمت المبالغ.
     */
    private function lineBasis(Order $order): float
    {
        $basis = 0.0;

        foreach ($order->details as $detail) {
            $basis += ((float) $detail->price - (float) $detail->discount_on_product)
                * (float) $detail->quantity;
        }

        return $basis;
    }

    /** قيمة وكمية كل منتج داخل فاتورة واحدة. */
    private function allocate(Order $order, array $productIds): array
    {
        $lines = [];

        foreach ($order->details as $detail) {
            $pid = $detail->product_id;

            if (!in_array($pid, $productIds)) {
                continue;
            }

            $lines[$pid]['qty']    = ($lines[$pid]['qty'] ?? 0) + (float) $detail->quantity;
            $lines[$pid]['amount'] = ($lines[$pid]['amount'] ?? 0)
                + ((float) $detail->price - (float) $detail->discount_on_product) * (float) $detail->quantity;
        }

        return $lines;
    }

    /**
     * قيود Receivable على فواتير المناديب المعروضين.
     *
     * - paidThisMonth: يُضاف إليه صافي قيود الشهر (تحصيل − رد) لكل فاتورة.
     * - reversedThisMonth: رد التحصيل خلال الشهر، لعرضه منفصلًا.
     * - receivedEver: كل ما حُصِّل بقيد على الفاتورة منذ إنشائها، لفصل
     *   المدفوع عند البيع عن التحصيل اللاحق في فواتير الشهر.
     */
    private function loadReceivables(array $sellerIds, Carbon $start, Carbon $end): void
    {
        $orders = Order::where('type', 4)->whereIn('owner_id', $sellerIds)->select('id');

        $month = DB::table('transections')
            ->where('tran_type', 'Receivable')
            ->whereIn('order_id', $orders)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('order_id,
                SUM(CASE WHEN credit = 1 AND debit = 0 THEN 0 ELSE amount END) as received,
                SUM(CASE WHEN credit = 1 AND debit = 0 THEN amount ELSE 0 END) as reversed')
            ->groupBy('order_id')
            ->get();

        // رد التحصيل يُطرح فقط بقدر ما يلغي تحصيلًا مسجَّلًا قبله على نفس
        // الفاتورة. ردٌّ بلا تحصيلٍ قبله يلغي «تحصيلًا» وهميًا سجّله بيع
        // كاش لم يُدفع؛ ذلك لم يدخل التقرير أصلًا (المدفوع عند البيع يُقرأ
        // من transaction_reference الحالي)، فطرحه يخصم المبلغ مرتين.
        $effective = $this->effectiveReversals($month->where('reversed', '>', 0)->pluck('order_id')->all(), $end);

        $paid = $this->cache['paidThisMonth']->toArray();
        $reversed = [];
        foreach ($month as $row) {
            $rev = min((float) $row->reversed, (float) ($effective[$row->order_id] ?? 0));
            $paid[$row->order_id] = (float) ($paid[$row->order_id] ?? 0)
                + (float) $row->received - $rev;
            if ($rev > 0) {
                $reversed[$row->order_id] = $rev;
            }
        }
        $this->cache['paidThisMonth'] = collect($paid);
        $this->cache['reversedThisMonth'] = $reversed;

        $monthIds = $this->cache['monthOrders']->pluck('id')->all();
        $this->cache['receivedEver'] = empty($monthIds) ? [] : DB::table('transections')
            ->where('tran_type', 'Receivable')
            ->whereIn('order_id', $monthIds)
            ->selectRaw('order_id, SUM(CASE WHEN credit = 1 AND debit = 0 THEN 0 ELSE amount END) as received')
            ->groupBy('order_id')
            ->pluck('received', 'order_id')
            ->map(fn ($v) => (float) $v)
            ->all();
        $this->cache['installmentsEver'] = empty($monthIds) ? [] : Installment::whereIn('order_id', $monthIds)
            ->selectRaw('order_id, SUM(total_price) as paid')
            ->groupBy('order_id')
            ->pluck('paid', 'order_id')
            ->map(fn ($v) => (float) $v)
            ->all();
    }

    /**
     * ما يُحتسب من رد التحصيل حتى نهاية الشهر، لكل فاتورة.
     *
     * تُمرّ قيود الفاتورة بترتيبها: كل تحصيل يزيد الرصيد القابل للرد، وكل
     * رد يُحتسب منه بقدر ذلك الرصيد فقط. ما يُحتسب من ردود الشهر هو الفرق
     * بين المحتسب حتى نهايته والمحتسب قبل بدايته.
     */
    private function effectiveReversals(array $orderIds, Carbon $end): array
    {
        if (empty($orderIds)) {
            return [];
        }

        $start = $end->copy()->startOfMonth()->toDateString();
        $out = [];

        $entries = DB::table('transections')
            ->where('tran_type', 'Receivable')
            ->whereIn('order_id', $orderIds)
            ->where('date', '<=', $end->toDateString())
            ->orderBy('date')->orderBy('id')
            ->get(['order_id', 'amount', 'debit', 'credit', 'date'])
            ->groupBy('order_id');

        foreach ($entries as $orderId => $rows) {
            $available = 0.0;
            $inMonth = 0.0;
            foreach ($rows as $t) {
                $isReversal = (int) $t->credit === 1 && (int) $t->debit === 0;
                if (!$isReversal) {
                    $available += (float) $t->amount;
                    continue;
                }
                $counted = min((float) $t->amount, $available);
                $available -= $counted;
                if ($t->date >= $start) {
                    $inMonth += $counted;
                }
            }
            $out[$orderId] = $inMonth;
        }

        return $out;
    }

    /** المدفوع عند البيع: ما على الفاتورة ناقص كل تحصيلٍ لاحق عليها. */
    private function paidAtSale($order): float
    {
        $later = ($this->cache['receivedEver'][$order->id] ?? 0) + ($this->cache['installmentsEver'][$order->id] ?? 0);

        return max(0.0, (float) $order->transaction_reference - $later);
    }

    /**
     * مصفوفة التحصيلات: لكل منتج ولكل منطقة ما حُصِّل خلال الشهر.
     *
     * التحصيل = المقبوض من فواتير الشهر (نقدي + آجل حُصِّل)
     *         + المقبوض خلال الشهر من آجل الأشهر السابقة.
     * عدد العبوات المحصَّلة = كمية السطر × (المقبوض ÷ قيمة الفاتورة)، أي ما
     * يقابل المال الداخل من عبوات، لا كل ما بيع.
     * ويُحفظ معها المبيع في الشهر ليظهر الفرق بين المبيعات والتحصيلات.
     */
    private function collectionMatrix($products, $regions, array $sellerIds, Carbon $start, Carbon $end): array
    {
        $paidThisMonth = $this->cache['paidThisMonth'];
        $zero = fn () => ['qty' => 0.0, 'amount' => 0.0];
        $cells = []; // [productId][regionId|'all'][bucket] => qty/amount

        $add = function ($order, $regionKey, string $bucket, float $collected) use (&$cells, $zero) {
            $total = (float) $order->order_amount;
            $basis = $this->lineBasis($order);
            if ($basis <= 0) {
                return;
            }
            $fraction = $bucket === 'sold' ? 1.0 : ($total > 0 ? max(min($collected / $total, 1.0), -1.0) : 0.0);
            $money    = $bucket === 'sold' ? $total : $collected;

            foreach ($order->details as $d) {
                $line = ((float) $d->price - (float) $d->discount_on_product) * (float) $d->quantity;
                $pid  = $d->product_id;
                foreach ([$regionKey, 'all'] as $rk) {
                    $cells[$pid][$rk][$bucket] ??= $zero();
                    $cells[$pid][$rk][$bucket]['qty']    += (float) $d->quantity * $fraction;
                    $cells[$pid][$rk][$bucket]['amount'] += $money * ($line / $basis);
                }
            }
        };

        $regionOf = fn ($order) => (int) (optional($order->customer)->region_id ?? 0) ?: null;

        $reversedThisMonth = $this->cache['reversedThisMonth'] ?? [];

        foreach ($this->cache['monthOrders'] as $order) {
            $rid = $regionOf($order);
            $add($order, $rid, 'sold', 0);
            // إجمالي ما قُبض قبل الرد، والرد في عموده: صافي الشهر قد يكون
            // سالبًا حين يُرد تحصيلٌ أكبر مما قُبض، فيبدو الجدول خطأً.
            $collected = $this->paidAtSale($order) + (float) ($paidThisMonth[$order->id] ?? 0)
                + (float) ($reversedThisMonth[$order->id] ?? 0);
            if ($collected != 0) {
                $add($order, $rid, 'month', $collected);
            }
            if (!empty($reversedThisMonth[$order->id])) {
                $add($order, $rid, 'reversed', $reversedThisMonth[$order->id]);
            }
        }

        foreach ($this->cache['priorOrders'] as $order) {
            $rid = $regionOf($order);
            $paidNow = (float) ($paidThisMonth[$order->id] ?? 0)
                + (float) ($reversedThisMonth[$order->id] ?? 0);
            if ($paidNow != 0) {
                $add($order, $rid, 'prior', $paidNow);
            }
            if (!empty($reversedThisMonth[$order->id])) {
                $add($order, $rid, 'reversed', $reversedThisMonth[$order->id]);
            }
        }

        $cell = fn ($pid, $rk, $bucket) => $cells[$pid][$rk][$bucket] ?? $zero();
        $sum  = fn ($a, $b) => ['qty' => $a['qty'] + $b['qty'], 'amount' => $a['amount'] + $b['amount']];
        $sub  = fn ($a, $b) => ['qty' => $a['qty'] - $b['qty'], 'amount' => $a['amount'] - $b['amount']];

        $matrix = [];
        foreach ($products as $product) {
            $pid = $product->id;
            $row = ['product' => $product, 'regions' => []];

            foreach ($regions as $region) {
                $row['regions'][$region->id] = $sub(
                    $sum($cell($pid, $region->id, 'month'), $cell($pid, $region->id, 'prior')),
                    $cell($pid, $region->id, 'reversed')
                );
            }

            $row['sold']  = $cell($pid, 'all', 'sold');
            $row['month'] = $cell($pid, 'all', 'month');
            $row['prior'] = $cell($pid, 'all', 'prior');
            $row['reversed'] = $cell($pid, 'all', 'reversed');
            // الصافي = ما قُبض من مبيعات الشهر ومن المرحَّل − رد التحصيل.
            $row['total'] = $sub($sum($row['month'], $row['prior']), $row['reversed']);
            // المتبقي من مبيعات الشهر: يُقارن بما حُصِّل منها هي، لا بتحصيل
            // فواتير قديمة؛ وإلا صار سالبًا لكل صنف لم يُبع هذا الشهر.
            $row['diff']  = [
                'qty'    => max($row['sold']['qty'] - $row['month']['qty'], 0),
                'amount' => max($row['sold']['amount'] - $row['month']['amount'], 0),
            ];

            $row['shares'] = [];
            foreach ($regions as $region) {
                $row['shares'][$region->id] = $row['total']['amount'] > 0
                    ? round($row['regions'][$region->id]['amount'] / $row['total']['amount'] * 100, 1)
                    : 0;
            }

            $matrix[] = $row;
        }

        return $matrix;
    }

    /** الصفوف الثابتة، مشتركة بين الشاشة والتصدير. */
    public static function stockLabels(): array
    {
        return [
            'opening'  => 'المتبقي مع المناديب (من الشهر السابق)',
            'sent'     => 'المرسل من مخازن الشركة',
            'supplied' => 'عدد الوحدات التي تم توفيرها خلال الشهر',
            'closing'  => 'الباقي مع المناديب (بعد انتهاء الشهر)',
        ];
    }

    public static function salesLabels(): array
    {
        return [
            'carried_credit'  => 'المرحل آجل (من الاشهر السابقة)',
            'collected_prior' => 'المحصل من الأجل (من الاشهر السابقة)',
            'collected_month' => 'المحصل من الأجل (خلال الشهر)',
            'collected_cash'  => 'المحصل نقدي',
            'reversed'        => 'رد تحصيل خلال الشهر (يُطرح من المحصَّل)',
            'carried_forward' => 'المرحل آجل للشهر القادم',

            // جزءٌ مما سبق لا إضافةً عليه، فلا يدخل في جمع الأعمدة.
            'collected_by_others' => 'منه: حصّله مندوب آخر',
        ];
    }

    /** نفس التقرير كملف اكسيل. CSV بترميز UTF-8 مع BOM يفتحه Excel مباشرة. */
    public function export(Request $request)
    {
        $data = $this->build($request);
        $filename = 'monthly-sales-' . $data['month']->format('Y-m') . '.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            $names = $data['products']->map(fn ($p) => $p->name)->all();
            // عمود الإجمالي العام في آخر كل صف، مطابقًا لما تعرضه الشاشة.
            fputcsv($out, array_merge(['القسم', 'المنطقة', 'المقارنة'], $names, ['الإجمالي العام']));

            $emit = function ($section, $regionName, $labels, $source, $isMoney) use ($out, $data) {
                // الحلقة على التسميات لا على البيانات، فمصدر فارغ كان
                // يُخرج صفوف أصفار بدل ألّا يُخرج شيئًا — وهو ما يجعل
                // فلتر القسم بلا أثر في الملف المصدَّر.
                if (empty($source)) {
                    return;
                }

                foreach ($labels as $key => $label) {
                    if ($isMoney) {
                        $qty = $data['products']->map(fn ($p) => round($source[$key][$p->id]['qty'] ?? 0, 2))->all();
                        fputcsv($out, array_merge([$section, $regionName, $label . ' - عدد عبوات'],
                            $qty, [round(array_sum($qty), 2)]));

                        $amount = $data['products']->map(fn ($p) => round($source[$key][$p->id]['amount'] ?? 0, 2))->all();
                        fputcsv($out, array_merge([$section, $regionName, $label . ' - المبلغ'],
                            $amount, [round(array_sum($amount), 2)]));
                    } else {
                        $row = $data['products']->map(fn ($p) => $source[$key][$p->id] ?? 0)->all();
                        fputcsv($out, array_merge([$section, $regionName, $label],
                            $row, [array_sum($row)]));
                    }
                }
            };

            foreach ($data['perRegion'] as $block) {
                $emit('المخزون', $block['region']->name, self::stockLabels(), $block['stock'], false);
                $emit('المبيعات', $block['region']->name, self::salesLabels(), $block['sales'], true);
            }

            $emit('إجمالي المخزون', 'كل المناطق', self::stockLabels(), $data['totals']['stock'], false);
            $emit('إجمالي المبيعات', 'كل المناطق', self::salesLabels(), $data['totals']['sales'], true);

            // التحصيلات: منتج × منطقة. تُحذف كلّها حين يُطلب المخزون وحده،
            // وإلا طُبع رأس جدول بلا صفوف تحته.
            if (empty($data['collections'])) {
                fclose($out);
                return;
            }

            fputcsv($out, []);
            $header = ['التحصيلات', 'المنتج'];
            foreach ($data['regions'] as $r) {
                $header[] = $r->name . ' - عدد العبوات';
                $header[] = $r->name . ' - المبلغ';
            }
            $header[] = 'الإجمالي - عدد العبوات';
            $header[] = 'الإجمالي - المبلغ';
            fputcsv($out, $header);

            foreach ($data['collections'] as $row) {
                $line = ['', $row['product']->name];
                foreach ($data['regions'] as $r) {
                    $line[] = round($row['regions'][$r->id]['qty'], 2);
                    $line[] = round($row['regions'][$r->id]['amount'], 2);
                }
                $line[] = round($row['total']['qty'], 2);
                $line[] = round($row['total']['amount'], 2);
                fputcsv($out, $line);
            }

            fputcsv($out, []);
            fputcsv($out, ['المبيعات مقابل التحصيلات', 'المنتج',
                'المبيعات - عبوات', 'المبيعات - مبلغ',
                'محصل من مبيعات الشهر - عبوات', 'محصل من مبيعات الشهر - مبلغ',
                'محصل من المرحل (الأشهر السابقة) - عبوات', 'محصل من المرحل (الأشهر السابقة) - مبلغ',
                'صافي التحصيلات - عبوات', 'صافي التحصيلات - مبلغ',
                'المتبقي من مبيعات الشهر - عبوات', 'المتبقي من مبيعات الشهر - مبلغ', 'رد تحصيل (مطروح) - مبلغ']);
            foreach ($data['collections'] as $row) {
                $line = ['', $row['product']->name];
                foreach (['sold', 'month', 'prior', 'total', 'diff'] as $k) {
                    $line[] = round($row[$k]['qty'], 2);
                    $line[] = round($row[$k]['amount'], 2);
                }
                $line[] = round($row['reversed']['amount'], 2);
                fputcsv($out, $line);
            }

            fclose($out);
        }, $filename, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}
