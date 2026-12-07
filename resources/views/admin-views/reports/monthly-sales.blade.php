@extends('layouts.admin.app')

@section('content')
<style>
    .monthly-sales-page {
        background: #f4f8fb;
        min-height: calc(100vh - 70px);
        padding-top: 24px;
    }
    .ms-title {
        background: linear-gradient(135deg, #193866 0%, #285f8f 100%);
        color: #fff;
        font-weight: 700;
        padding: 13px 42px;
        border-radius: 8px;
        display: inline-block;
        font-size: 21px;
        box-shadow: 0 12px 28px rgba(31, 56, 100, .18);
    }
    .ms-filter-card,
    .ms-panel {
        background: #fff;
        border: 1px solid #d9e6f2;
        border-radius: 8px;
        box-shadow: 0 12px 30px rgba(22, 48, 76, .08);
    }
    .ms-filter-card {
        padding: 18px;
    }
    .ms-panel {
        overflow: hidden;
    }
    .ms-panel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 15px 18px;
        background: linear-gradient(135deg, #eef6fb 0%, #ffffff 100%);
        border-bottom: 1px solid #d9e6f2;
    }
    .ms-panel-title {
        color: #17365f;
        font-size: 18px;
        font-weight: 800;
        margin: 0;
    }
    .ms-panel-kicker {
        color: #5d7188;
        font-size: 12px;
        margin: 4px 0 0;
    }
    .ms-table {
        border-collapse: separate;
        border-spacing: 0;
        width: 100%;
        font-size: 13px;
        background: #fff;
    }
    .ms-table th,
    .ms-table td {
        border: 0;
        border-left: 1px solid #d7e4f1;
        border-bottom: 1px solid #d7e4f1;
        padding: 10px 12px;
        text-align: center;
        vertical-align: middle;
    }
    .ms-table thead th {
        background: #9ec7e9;
        color: #123154;
        font-weight: 700;
        position: sticky;
        top: 0;
        z-index: 2;
    }
    .ms-table tbody tr:nth-child(even) td {
        background: #f7fbff;
    }
    .ms-table tbody tr:hover td {
        background: #eef7ff;
    }
    .ms-table td.ms-label {
        background: #e4f0fb;
        color: #17365f;
        font-weight: 700;
        text-align: right;
        white-space: nowrap;
        position: sticky;
        right: 38px;
        z-index: 1;
    }
    .ms-table td.ms-serial {
        background: #9ec7e9;
        color: #123154;
        font-weight: 700;
        min-width: 38px;
        position: sticky;
        right: 0;
        z-index: 1;
    }
    .ms-table .ms-grand {
        background: #17365f !important;
        color: #fff;
        font-weight: 700;
    }
    .ms-block { margin-bottom: 28px; }
    .ms-scroll {
        overflow: auto;
        max-height: 68vh;
    }
    .ms-collection-row {
        margin-right: 0;
        margin-left: 0;
        padding: 18px;
    }
    .ms-collection-col {
        min-width: 0;
    }
    .ms-chart-col {
        display: flex;
        min-width: 0;
    }
    .ms-chart-col .ms-chart-panel {
        width: 100%;
    }
    .ms-chart-panel {
        background: #f7fbff;
        border: 1px solid #d9e6f2;
        border-radius: 8px;
        max-height: 68vh;
        overflow: auto;
        padding: 14px;
    }
    .ms-chart-title {
        color: #17365f;
        font-weight: 800;
        text-align: center;
        margin-bottom: 14px;
    }
    .ms-chart-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 14px;
    }
    .ms-chart-card {
        min-height: 136px;
        background: #fff;
        border: 1px solid #d9e6f2;
        border-radius: 8px;
        padding: 12px;
        display: flex;
        flex-direction: row;
        align-items: center;
        justify-content: flex-start;
        gap: 14px;
    }
    .ms-chart-canvas-wrap {
        flex: 0 0 112px;
        width: 112px;
        height: 112px;
    }
    .ms-chart-card canvas {
        width: 112px !important;
        height: 112px !important;
    }
    .ms-chart-name {
        color: #17365f;
        font-weight: 800;
        text-align: right;
        margin-top: 0;
        line-height: 1.5;
        min-height: 0;
    }
    .ms-empty-chart {
        width: 112px;
        height: 112px;
        border-radius: 50%;
        border: 12px solid #e8eef5;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #7a8da3;
        font-weight: 700;
    }
    @media (max-width: 575.98px) {
        .ms-title {
            width: 100%;
            padding: 12px 14px;
            font-size: 17px;
        }
        .ms-panel-header {
            align-items: flex-start;
            flex-direction: column;
        }
        .ms-chart-grid {
            grid-template-columns: 1fr;
        }
        .ms-chart-card {
            flex-direction: column;
            min-height: 196px;
        }
        .ms-chart-name {
            text-align: center;
        }
    }
    @media print {
        @page {
            size: A4 landscape;
            margin: 7mm;
        }
        html,
        body {
            background: #fff !important;
            height: auto !important;
            margin: 0 !important;
            overflow: visible !important;
            width: auto !important;
        }
        body * {
            visibility: hidden !important;
        }
        #headerMain,
        #headerFluid,
        #headerDouble,
        #sidebarMain,
        .navbar,
        .navbar-vertical-aside,
        .direction-toggle,
        .footer,
        footer,
        #loading,
        .modal,
        .modal-backdrop,
        .non-printable {
            display: none !important;
        }
        #content,
        main#content,
        .main {
            background: #fff !important;
            display: block !important;
            margin: 0 !important;
            max-width: none !important;
            min-height: 0 !important;
            padding: 0 !important;
            position: static !important;
            transform: none !important;
            width: 100% !important;
        }
        .monthly-sales-page,
        .monthly-sales-page * {
            visibility: visible !important;
        }
        .monthly-sales-page {
            background: #fff !important;
            display: block !important;
            margin: 0 !important;
            max-width: none !important;
            padding: 0 !important;
            width: 100% !important;
        }
        .ms-title {
            box-shadow: none;
            color: #17365f !important;
            background: #fff !important;
            border: 1px solid #17365f;
            padding: 6px 18px;
        }
        .ms-filter-card,
        .ms-chart-col {
            display: none !important;
        }
        .ms-block {
            margin-bottom: 10px;
            page-break-inside: auto;
        }
        .ms-panel,
        .ms-filter-card {
            border: 0;
            box-shadow: none;
        }
        .ms-panel-header {
            background: #fff !important;
            border-bottom: 1px solid #a9bdd2;
            padding: 6px 0;
        }
        .ms-panel-kicker,
        .badge {
            display: none !important;
        }
        .ms-collection-row {
            display: block !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        .ms-collection-col {
            display: block !important;
            flex: 0 0 100% !important;
            max-width: 100% !important;
            padding: 0 !important;
            width: 100% !important;
        }
        .ms-scroll {
            max-height: none !important;
            overflow: visible !important;
        }
        .ms-table {
            border-collapse: collapse !important;
            font-size: 8px;
            page-break-inside: auto;
            width: 100% !important;
        }
        .ms-table thead {
            display: table-header-group;
        }
        .ms-table tr {
            page-break-inside: avoid;
            page-break-after: auto;
        }
        .ms-table th,
        .ms-table td {
            border: 1px solid #8ea8c1 !important;
            padding: 3px 4px;
        }
        .ms-table thead th,
        .ms-table td.ms-label,
        .ms-table td.ms-serial {
            position: static !important;
        }
        .ms-table thead th {
            background: #cfe2f3 !important;
            color: #111 !important;
        }
        .ms-table .ms-grand,
        .ms-table td.ms-serial {
            background: #d9eaf7 !important;
            color: #111 !important;
        }
        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
    }
</style>

<div class="content container-fluid monthly-sales-page" dir="rtl">

    <div class="text-center mb-4">
        <span class="ms-title">تقرير ملخص المبيعات الشهري — {{ $month->format('Y/m') }}</span>
    </div>

    {{-- الفلاتر --}}
    <form method="GET" action="{{ route('admin.reports.monthly-sales') }}"
          class="ms-filter-card mb-4 non-printable">
        <div class="row">
            <div class="col-md-3 mb-2">
                <label class="font-weight-bold">الشهر</label>
                <input type="month" name="month" class="form-control"
                       value="{{ request('month', $month->format('Y-m')) }}">
            </div>

            <div class="col-md-3 mb-2">
                <label class="font-weight-bold">المناديب (اتركها فارغة لعرض الجميع)</label>
                {{-- بلا size: التخطيط يحوّل أي select متعدد إلى منتقي بحث
                     مع "تحديد الكل"، وsize يفتحه صندوقًا ثابتًا بدلًا منه. --}}
                <select name="seller_ids[]" class="form-control" multiple
                        data-placeholder="كل المناديب">
                    @foreach($allSellers as $seller)
                        <option value="{{ $seller->id }}"
                            {{ in_array($seller->id, $selectedSellerIds) ? 'selected' : '' }}>
                            {{ trim($seller->f_name . ' ' . $seller->l_name) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3 mb-2">
                <label class="font-weight-bold">المناطق (يمكن اختيار أكثر من منطقة)</label>
                <select name="region_ids[]" class="form-control" multiple
                        data-placeholder="كل المناطق">
                    @foreach($allRegions as $region)
                        <option value="{{ $region->id }}"
                            {{ in_array($region->id, $selectedRegionIds) ? 'selected' : '' }}>
                            {{ $region->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3 mb-2">
                <label class="font-weight-bold">المنتجات (اتركها فارغة لعرض منتجات الشهر)</label>
                <select name="product_ids[]" class="form-control" multiple
                        data-placeholder="منتجات الشهر">
                    @foreach($allProducts as $product)
                        <option value="{{ $product->id }}"
                            {{ in_array($product->id, $selectedProductIds) ? 'selected' : '' }}>
                            {{ $product->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- القسم المعروض: التقرير طويل، وأغلب المراجعات تخصّ جانبًا
                 واحدًا. الجانب غير المختار لا يُحسب أصلًا. --}}
            <div class="col-md-3 mb-2">
                <label class="font-weight-bold">القسم</label>
                @php $pickedSections = $sections ?? ['stock', 'sales', 'collections']; @endphp
                <div class="d-flex flex-wrap pt-2" style="gap:1rem">
                    @foreach(['stock' => 'المخزون', 'sales' => 'المبيعات', 'collections' => 'التحصيلات'] as $val => $lbl)
                        <label class="mb-0">
                            <input type="checkbox" name="sections[]" value="{{ $val }}" @checked(in_array($val, $pickedSections))>
                            {{ $lbl }}
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="mt-2">
            <button type="submit" class="btn btn-primary px-4">عرض التقرير</button>
            <a href="{{ route('admin.reports.monthly-sales') }}" class="btn btn-light border px-3">تصفية جديدة</a>
            <button type="button" class="btn btn-outline-secondary px-4" onclick="window.print()">طباعة</button>
            {{-- التصدير يحمل نفس فلاتر الشاشة --}}
            <a href="{{ route('admin.reports.monthly-sales.export', request()->query()) }}"
               class="btn btn-success px-4">تصدير اكسيل</a>
        </div>
    </form>

    @php
        $stockLabels = \App\Http\Controllers\Admin\MonthlySalesReportController::stockLabels();
        $salesLabels = \App\Http\Controllers\Admin\MonthlySalesReportController::salesLabels();
        $colCount    = $products->count();
    @endphp

    @if($colCount === 0)
        <div class="alert alert-warning text-center">
            لا توجد حركة منتجات خلال هذا الشهر. اختر شهرًا آخر أو حدّد منتجات بعينها.
        </div>
    @else

    {{-- ============ جداول كل منطقة على حدة ============ --}}
    @foreach($perRegion as $block)
        {{-- مخزون المنطقة --}}
        @if($wantStock ?? true)
        <div class="ms-block">
            <div class="text-center mb-3">
                <span class="ms-title">مخزون منطقة {{ $block['region']->name }}</span>
            </div>
            <div class="ms-scroll">
                <table class="ms-table">
                    <thead>
                        <tr>
                            <th>م</th>
                            <th>المقارنة \ المنتج</th>
                            @foreach($products as $product)
                                <th>{{ $product->name }}</th>
                            @endforeach
                            {{-- الإجمالي العام: مجموع كل المنتجات في الصف --}}
                            <th class="ms-grand">الإجمالي العام</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($stockLabels as $key => $label)
                            <tr>
                                <td class="ms-serial">{{ $loop->iteration }}</td>
                                <td class="ms-label">{{ $label }}</td>
                                @php($rowTotal = 0)
                                @foreach($products as $product)
                                    @php($rowTotal += $block['stock'][$key][$product->id] ?? 0)
                                    <td>{{ number_format($block['stock'][$key][$product->id] ?? 0) }}</td>
                                @endforeach
                                <td class="ms-grand">{{ number_format($rowTotal) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- مبيعات المنطقة: لكل منتج عمودان (عدد عبوات + المبلغ) --}}
        @if($wantSales ?? true)
        <div class="ms-block">
            <div class="text-center mb-3">
                <span class="ms-title">مبيعات منطقة {{ $block['region']->name }}</span>
            </div>
            <div class="ms-scroll">
                <table class="ms-table">
                    <thead>
                        <tr>
                            <th rowspan="2">م</th>
                            <th rowspan="2">المقارنة \ المنتج</th>
                            @foreach($products as $product)
                                <th colspan="2">{{ $product->name }}</th>
                            @endforeach
                            {{-- الإجمالي العام: مجموع كل المنتجات في الصف --}}
                            <th colspan="2" class="ms-grand">الإجمالي العام</th>
                        </tr>
                        <tr>
                            @foreach($products as $product)
                                <th>عدد عبوات</th>
                                <th>المبلغ</th>
                            @endforeach
                            <th class="ms-grand">عدد عبوات</th>
                            <th class="ms-grand">المبلغ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($salesLabels as $key => $label)
                            <tr>
                                <td class="ms-serial">{{ $loop->iteration }}</td>
                                <td class="ms-label">{{ $label }}</td>
                                @php($rowQty = 0)
                                @php($rowAmount = 0)
                                @foreach($products as $product)
                                    @php($rowQty += $block['sales'][$key][$product->id]['qty'] ?? 0)
                                    @php($rowAmount += $block['sales'][$key][$product->id]['amount'] ?? 0)
                                    <td>{{ number_format($block['sales'][$key][$product->id]['qty'] ?? 0) }}</td>
                                    <td>{{ number_format($block['sales'][$key][$product->id]['amount'] ?? 0, 2) }}</td>
                                @endforeach
                                <td class="ms-grand">{{ number_format($rowQty) }}</td>
                                <td class="ms-grand">{{ number_format($rowAmount, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    @endforeach

    {{-- ============ التحصيلات: منتج × منطقة ============ --}}
    @if($wantCollections ?? true)
    <div class="ms-block ms-panel">
        <div class="ms-panel-header">
            <div>
                <h2 class="ms-panel-title">تحصيلات المناطق</h2>
                <p class="ms-panel-kicker">ما حُصِّل خلال الشهر (من مبيعاته ومن آجل الأشهر السابقة) حسب المنتج والمنطقة — عدد العبوات المحصَّلة بنسبة المدفوع</p>
            </div>
            <span class="badge badge-soft-primary">{{ $products->count() }} منتج</span>
        </div>

        <div class="row ms-collection-row">
            <div class="col-xl-8 ms-collection-col mb-3 mb-xl-0">
                <div class="ms-scroll">
                    <table class="ms-table">
                        <thead>
                            <tr>
                                <th rowspan="2">م</th>
                                <th rowspan="2">المنتج \ المنطقة</th>
                                @foreach($regions as $region)
                                    <th colspan="2">{{ $region->name }}</th>
                                @endforeach
                                <th colspan="2">الإجمالي</th>
                            </tr>
                            <tr>
                                @foreach($regions as $region)
                                    <th>عدد العبوات</th>
                                    <th>المبلغ</th>
                                @endforeach
                                <th>عدد العبوات</th>
                                <th>المبلغ</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($collections as $row)
                                <tr>
                                    <td class="ms-serial">{{ $loop->iteration }}</td>
                                    <td class="ms-label">{{ $row['product']->name }}</td>
                                    @foreach($regions as $region)
                                        <td>{{ number_format($row['regions'][$region->id]['qty'], 0) }}</td>
                                        <td>{{ number_format($row['regions'][$region->id]['amount'], 2) }}</td>
                                    @endforeach
                                    <td><strong>{{ number_format($row['total']['qty'], 0) }}</strong></td>
                                    <td><strong>{{ number_format($row['total']['amount'], 2) }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- نسبة التحقيق: حصة كل منطقة من تحصيل المنتج --}}
            <div class="col-xl-4 ms-chart-col">
            <aside class="ms-chart-panel">
                <div class="ms-chart-title">نسبة التحقيق للمناطق</div>
                <div class="ms-chart-grid">
                    @foreach($collections as $row)
                        <div class="ms-chart-card">
                            <div class="ms-chart-canvas-wrap">
                                <canvas class="ms-share-chart"
                                        data-labels="{{ json_encode($regions->pluck('name')->values(), JSON_UNESCAPED_UNICODE) }}"
                                        data-values="{{ json_encode(array_values($row['shares'])) }}"></canvas>
                            </div>
                            <div class="ms-chart-name">
                                {{ $row['product']->name }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </aside>
            </div>
        </div>

        {{-- المبيعات مقابل التحصيلات --}}
        <div class="text-center my-3">
            <span class="ms-title">المبيعات مقابل التحصيلات</span>
        </div>
        <div class="ms-scroll">
            <table class="ms-table">
                <thead>
                    <tr>
                        <th rowspan="2">م</th>
                        <th rowspan="2">المنتج</th>
                        <th colspan="2">المبيعات (خلال الشهر)</th>
                        <th colspan="2">محصل من مبيعات الشهر</th>
                        <th colspan="2">محصل من المرحل (الأشهر السابقة)</th>
                        <th rowspan="2">رد تحصيل<br><small>(يُطرح)</small></th>
                        <th colspan="2" class="ms-grand">صافي التحصيلات</th>
                        <th colspan="2">المتبقي من مبيعات الشهر</th>
                    </tr>
                    <tr>
                        @for($i = 0; $i < 5; $i++)
                            <th>عدد العبوات</th>
                            <th>المبلغ</th>
                        @endfor
                    </tr>
                </thead>
                <tbody>
                    @php($grand = [])
                    @foreach($collections as $row)
                        <tr>
                            <td class="ms-serial">{{ $loop->iteration }}</td>
                            <td class="ms-label">{{ $row['product']->name }}</td>
                            @foreach(['sold', 'month', 'prior', 'reversed', 'total', 'diff'] as $k)
                                @php($grand[$k]['qty'] = ($grand[$k]['qty'] ?? 0) + $row[$k]['qty'])
                                @php($grand[$k]['amount'] = ($grand[$k]['amount'] ?? 0) + $row[$k]['amount'])
                                @if($k !== 'reversed')
                                    <td @class(['ms-grand' => $k === 'total'])>{{ number_format($row[$k]['qty'], 0) }}</td>
                                @endif
                                <td @class(['ms-grand' => $k === 'total', 'text-danger' => $k === 'reversed' && $row[$k]['amount'] > 0])>{{ number_format($row[$k]['amount'], 2) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                    <tr>
                        <td></td>
                        <td class="ms-label"><strong>الإجمالي</strong></td>
                        @foreach(['sold', 'month', 'prior', 'reversed', 'total', 'diff'] as $k)
                            @if($k !== 'reversed')
                                <td><strong>{{ number_format($grand[$k]['qty'] ?? 0, 0) }}</strong></td>
                            @endif
                            <td><strong>{{ number_format($grand[$k]['amount'] ?? 0, 2) }}</strong></td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- ============ توضيح الفروق ============ --}}
    @if(!empty($collections))
    <div class="ms-block">
        <div class="card mb-3">
            <div class="card-header"><h5 class="mb-0">توضيح: المبيعات مقابل التحصيل لكل صنف</h5></div>
            <div class="card-body">
                <p class="text-muted mb-2">التحصيل يُحسب بتاريخ التحصيل من العميل. الفرق بين مبيعات الشهر وتحصيله طبيعي، وسببه موضّح لكل صنف:</p>
                <ul class="mb-0">
                    @foreach($collections as $row)
                        @if(abs($row['sold']['amount'] - $row['total']['amount']) >= 0.01)
                            <li class="mb-1">
                                <strong>{{ $row['product']->name }}:</strong>
                                اتباع {{ number_format($row['sold']['amount'], 2) }}
                                وصافي المحصّل {{ number_format($row['total']['amount'], 2) }}.
                                @if($row['diff']['amount'] >= 0.01)
                                    فاضل على العملاء من مبيعات الشهر <span class="text-danger">{{ number_format($row['diff']['amount'], 2) }}</span>.
                                @endif
                                @if($row['prior']['amount'] >= 0.01)
                                    واتحصّل <span class="text-success">{{ number_format($row['prior']['amount'], 2) }}</span> من فواتير شهور سابقة.
                                @endif
                                @if($row['reversed']['amount'] >= 0.01)
                                    واتطرح رد تحصيل <span class="text-danger">{{ number_format($row['reversed']['amount'], 2) }}</span>.
                                @endif
                            </li>
                        @endif
                    @endforeach
                </ul>
            </div>
        </div>

        @if(!empty($handover))
        <div class="card mb-3">
            <div class="card-header"><h5 class="mb-0">توضيح: التحصيل مقابل توريد المندوب</h5></div>
            <div class="card-body">
                <div class="row text-center mb-3">
                    <div class="col-md-4"><div class="text-muted">اتحصّل من العملاء في الشهر</div><h4>{{ number_format($handover['collected'], 2) }}</h4></div>
                    <div class="col-md-4"><div class="text-muted">اتورّد للشركة في الشهر</div><h4>{{ number_format($handover['handed'], 2) }}</h4></div>
                    <div class="col-md-4"><div class="text-muted">الفرق</div><h4 @class(['text-danger' => abs($handover['diff']) >= 0.01])>{{ number_format($handover['diff'], 2) }}</h4></div>
                </div>
                @if(abs($handover['diff']) >= 0.01)
                    <p class="mb-2">
                        التقرير بيحسب التحصيل <strong>بتاريخ التحصيل من العميل</strong>، والتوريد بيتحسب بتاريخ ما المندوب سلّم الفلوس.
                        @if($handover['diff'] > 0)
                            التوريد أكبر: غالبًا فيه تحصيل من شهر سابق اتورّد في الشهر ده، أو توريد فيه مبيعات كاش أو أصناف مش في التقرير.
                        @else
                            التحصيل أكبر: غالبًا فيه تحصيل لسه مع المندوب ما اتورّدش، أو هيتورّد الشهر الجاي.
                        @endif
                        راجع وصف كل توريد تحت لمعرفة الصيدليات والتواريخ.
                    </p>
                @endif
                @if($handover['rows']->isNotEmpty())
                    <div class="ms-scroll">
                        <table class="ms-table">
                            <thead><tr><th>التاريخ</th><th>رقم القيد</th><th>المبلغ</th><th>الوصف</th></tr></thead>
                            <tbody>
                                @foreach($handover['rows'] as $h)
                                    <tr>
                                        <td>{{ $h->date }}</td>
                                        <td>T{{ $h->id }}</td>
                                        <td>{{ number_format($h->amount, 2) }}</td>
                                        <td class="ms-label" style="white-space: pre-line; text-align: right;">{{ $h->description }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
        @endif
    </div>
    @endif

    {{-- ============ الجداول المجمّعة ============ --}}
    @if($wantStock ?? true)
    <div class="ms-block">
        <div class="text-center mb-3">
            <span class="ms-title">إجمالي المخزون</span>
        </div>
        <div class="ms-scroll">
            <table class="ms-table">
                <thead>
                    <tr>
                        <th>م</th>
                        <th>المقارنة \ المنتج</th>
                        @foreach($products as $product)
                            <th>{{ $product->name }}</th>
                        @endforeach
                        {{-- الإجمالي العام: مجموع كل المنتجات في الصف --}}
                        <th class="ms-grand">الإجمالي العام</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($stockLabels as $key => $label)
                        <tr>
                            <td class="ms-serial">{{ $loop->iteration }}</td>
                            <td class="ms-label">{{ $label }}</td>
                            @php($rowTotal = 0)
                            @foreach($products as $product)
                                @php($rowTotal += $totals['stock'][$key][$product->id] ?? 0)
                                <td>{{ number_format($totals['stock'][$key][$product->id] ?? 0) }}</td>
                            @endforeach
                            <td class="ms-grand">{{ number_format($rowTotal) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    @if($wantSales ?? true)
    <div class="ms-block">
        <div class="text-center mb-3">
            <span class="ms-title">إجمالي المبيعات</span>
        </div>
        <div class="ms-scroll">
            <table class="ms-table">
                <thead>
                    <tr>
                        <th rowspan="2">م</th>
                        <th rowspan="2">المقارنة \ المنتج</th>
                        @foreach($products as $product)
                            <th colspan="2">{{ $product->name }}</th>
                        @endforeach
                        {{-- الإجمالي العام: مجموع كل المنتجات في الصف --}}
                        <th colspan="2" class="ms-grand">الإجمالي العام</th>
                    </tr>
                    <tr>
                        @foreach($products as $product)
                            <th>عدد عبوات</th>
                            <th>المبلغ</th>
                        @endforeach
                        <th class="ms-grand">عدد عبوات</th>
                        <th class="ms-grand">المبلغ</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($salesLabels as $key => $label)
                        <tr>
                            <td class="ms-serial">{{ $loop->iteration }}</td>
                            <td class="ms-label">{{ $label }}</td>
                            @php($rowQty = 0)
                            @php($rowAmount = 0)
                            @foreach($products as $product)
                                @php($rowQty += $totals['sales'][$key][$product->id]['qty'] ?? 0)
                                @php($rowAmount += $totals['sales'][$key][$product->id]['amount'] ?? 0)
                                <td>{{ number_format($totals['sales'][$key][$product->id]['qty'] ?? 0) }}</td>
                                <td>{{ number_format($totals['sales'][$key][$product->id]['amount'] ?? 0, 2) }}</td>
                            @endforeach
                            <td class="ms-grand">{{ number_format($rowQty) }}</td>
                            <td class="ms-grand">{{ number_format($rowAmount, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    @endif
</div>
@endsection

@push('script_2')
    <script src="{{ asset('public/assets/admin/vendor/chart.js/dist/Chart.min.js') }}"></script>
    <script>
        "use strict";

        // الرسوم الدائرية لنسبة تحقيق كل منطقة. Chart.js قد لا يكون محمّلًا
        // في كل التوزيعات، فنتخطى الرسم بهدوء بدل كسر الصفحة كلها.
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof Chart === 'undefined') {
                return;
            }

            var palette = ['#2563eb', '#f59e0b', '#16a34a', '#ef4444', '#7c3aed', '#0ea5e9', '#64748b'];

            document.querySelectorAll('.ms-share-chart').forEach(function (canvas) {
                var labels = JSON.parse(canvas.dataset.labels || '[]');
                var values = JSON.parse(canvas.dataset.values || '[]');

                if (!values.length || values.every(function (v) { return !v; })) {
                    var empty = document.createElement('div');
                    empty.className = 'ms-empty-chart';
                    empty.textContent = '0%';
                    canvas.parentNode.replaceChild(empty, canvas);
                    return;
                }

                new Chart(canvas.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: labels,
                        datasets: [{
                            data: values,
                            borderColor: '#ffffff',
                            borderWidth: 2,
                            backgroundColor: labels.map(function (_, i) {
                                return palette[i % palette.length];
                            })
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutoutPercentage: 62,
                        legend: { display: false },
                        tooltips: {
                            callbacks: {
                                label: function (tooltipItem, data) {
                                    var label = data.labels[tooltipItem.index] || '';
                                    var value = data.datasets[0].data[tooltipItem.index] || 0;
                                    return label + ': ' + value + '%';
                                }
                            }
                        }
                    }
                });
            });
        });
    </script>
@endpush
