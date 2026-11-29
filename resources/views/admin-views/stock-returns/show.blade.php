{{-- resources/views/admin-views/stock-returns/show.blade.php --}}
@extends('layouts.admin.app')

@section('title', 'مراجعة طلب إرجاع #' . $returnRequest->id)

@push('css_or_js')
    @include('admin-views.stock-returns._styles')
@endpush

@php
    $sellerName = trim(optional($returnRequest->seller)->f_name . ' ' . optional($returnRequest->seller)->l_name);
    $status = [
        'pending'  => ['بانتظار الموافقة', 'pending',  'tio-time'],
        'approved' => ['تمت الموافقة',     'approved', 'tio-checkmark-circle'],
        'rejected' => ['مرفوض',            'rejected', 'tio-clear-circle'],
    ][$returnRequest->status] ?? ['غير معروف', 'pending', 'tio-help'];
    $totalQty = $returnRequest->items->sum('quantity');
    $reviewer = optional($returnRequest->reviewer);
@endphp

@section('content')
<div class="content container-fluid sr-page">
    <div class="sr-shell">

        {{-- الرأس: رقم الطلب وحالته --}}
        <div class="sr-hero">
            <div>
                <h1>
                    <span class="sr-icon"><i class="tio-undo"></i></span>
                    طلب إرجاع بضاعة #{{ $returnRequest->id }}
                </h1>
                <p>{{ $sellerName ?: 'مندوب غير معروف' }} · {{ optional($returnRequest->created_at)->format('Y-m-d H:i') }}</p>
            </div>
            <div class="d-flex align-items-center flex-wrap" style="gap:.6rem;">
                <span class="sr-pill sr-pill--{{ $status[1] }}"><i class="{{ $status[2] }}"></i> {{ $status[0] }}</span>
                <a href="{{ route('admin.stock-returns.index') }}" class="sr-btn sr-btn--hero">
                    <i class="tio-arrow-forward"></i> العودة للقائمة
                </a>
            </div>
        </div>

        {{-- أرقام سريعة --}}
        <div class="sr-stats">
            <div class="sr-card sr-stat">
                <small>عدد الأصناف</small>
                <strong>{{ $returnRequest->items->count() }}</strong>
            </div>
            <div class="sr-card sr-stat">
                <small>إجمالي الوحدات</small>
                <strong>{{ number_format($totalQty) }}</strong>
            </div>
            <div class="sr-card sr-stat sr-stat--{{ $status[1] }}">
                <small>الحالة</small>
                <strong style="font-size:1.15rem;">{{ $status[0] }}</strong>
            </div>
        </div>

        {{-- بيانات الطلب --}}
        <div class="sr-card">
            <div class="sr-card-head"><h2><i class="tio-info-outlined"></i> بيانات الطلب</h2></div>
            <div class="sr-card-body">
                <div class="sr-meta">
                    <div class="sr-meta-item">
                        <small>المندوب</small>
                        <span class="sr-seller">
                            <span class="sr-avatar">{{ mb_substr($sellerName ?: '?', 0, 1) }}</span>
                            {{ $sellerName ?: '—' }}
                        </span>
                    </div>
                    <div class="sr-meta-item">
                        <small>تاريخ الطلب</small>
                        <span>{{ optional($returnRequest->created_at)->format('Y-m-d H:i') }}</span>
                    </div>
                    @if($returnRequest->reviewed_at)
                        <div class="sr-meta-item">
                            <small>تاريخ المراجعة</small>
                            <span>{{ $returnRequest->reviewed_at->format('Y-m-d H:i') }}</span>
                        </div>
                        <div class="sr-meta-item">
                            <small>راجعه</small>
                            <span>{{ trim($reviewer->f_name . ' ' . $reviewer->l_name) ?: '—' }}</span>
                        </div>
                    @endif
                </div>

                <div class="sr-note">
                    <small>ملاحظة المندوب</small>
                    {{ $returnRequest->note ?: 'لا توجد ملاحظة.' }}
                </div>

                @if($returnRequest->reviewed_at && $returnRequest->admin_note)
                    <div class="sr-note sr-note--admin">
                        <small>ملاحظة الأدمن</small>
                        {{ $returnRequest->admin_note }}
                    </div>
                @endif
            </div>
        </div>

        {{-- الأصناف --}}
        <div class="sr-card">
            <div class="sr-card-head">
                <h2><i class="tio-shopping-basket-outlined"></i> الأصناف المطلوب إرجاعها</h2>
                <span class="sr-pill sr-pill--approved" style="background:#e0e7ff;color:#3730a3;">{{ number_format($totalQty) }} وحدة</span>
            </div>
            <div class="sr-table-wrap">
                <table class="sr-table">
                    <thead>
                        <tr>
                            <th style="width:60px;">#</th>
                            <th>المنتج</th>
                            <th>كود المنتج</th>
                            <th style="width:140px;">الكمية</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($returnRequest->items as $i => $item)
                            <tr>
                                <td class="text-muted">{{ $i + 1 }}</td>
                                <td class="font-weight-bold">{{ optional($item->product)->name ?: '#' . $item->product_id }}</td>
                                <td class="sr-code">{{ optional($item->product)->product_code ?: '—' }}</td>
                                <td><span class="sr-qty">{{ number_format($item->quantity) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3">الإجمالي</td>
                            <td><span class="sr-qty">{{ number_format($totalQty) }}</span></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- القرار: يظهر للطلبات المعلّقة فقط --}}
        @if($returnRequest->status === 'pending')
            <div class="sr-card">
                <div class="sr-card-head"><h2><i class="tio-checkmark-circle-outlined"></i> اتخاذ القرار</h2></div>
                <div class="sr-card-body">
                    <div class="sr-info">
                        <i class="tio-info"></i>
                        <span>الاعتماد ينقل هذه الكميات من عربية المندوب إلى المخزن. الرفض لا يغيّر المخزون.</span>
                    </div>

                    <div class="sr-actions">
                        <form class="sr-action sr-action--approve"
                              action="{{ route('admin.stock-returns.approve', $returnRequest->id) }}" method="POST">
                            @csrf
                            <label for="approve-note">ملاحظة (اختيارية)</label>
                            <textarea id="approve-note" name="admin_note" class="form-control mb-3" rows="3"
                                      placeholder="مثال: تم الاستلام في المخزن الرئيسي"></textarea>
                            <button type="submit" class="sr-btn sr-btn--approve"
                                    onclick="return confirm('اعتماد الطلب ونقل الكميات إلى المخزن؟')">
                                <i class="tio-done"></i> اعتماد ونقل للمخزن
                            </button>
                        </form>

                        <form class="sr-action sr-action--reject"
                              action="{{ route('admin.stock-returns.reject', $returnRequest->id) }}" method="POST">
                            @csrf
                            <label for="reject-note">سبب الرفض <span class="text-danger">*</span></label>
                            <textarea id="reject-note" name="admin_note" rows="3" required
                                      class="form-control mb-3 @error('admin_note') is-invalid @enderror"
                                      placeholder="اكتب سبب الرفض ليظهر للمندوب"></textarea>
                            @error('admin_note')
                                <div class="invalid-feedback d-block mb-2">{{ $message }}</div>
                            @enderror
                            <button type="submit" class="sr-btn sr-btn--reject">
                                <i class="tio-clear"></i> رفض الطلب
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endif

    </div>
</div>
@endsection
