{{-- resources/views/admin-views/stock-returns/index.blade.php --}}
@extends('layouts.admin.app')

@section('title', 'طلبات إرجاع البضاعة')

@push('css_or_js')
    @include('admin-views.stock-returns._styles')
@endpush

@php
    $statusMap = [
        'pending'  => ['بانتظار الموافقة', 'pending',  'tio-time'],
        'approved' => ['تمت الموافقة',     'approved', 'tio-checkmark-circle'],
        'rejected' => ['مرفوض',            'rejected', 'tio-clear-circle'],
    ];
    // أرقام الصفحة الحالية: الطلبات مرتبة والمعلّق أولًا.
    $pageItems = collect($requests->items());
@endphp

@section('content')
<div class="content container-fluid sr-page">
    <div class="sr-shell">

        <div class="sr-hero">
            <div>
                <h1>
                    <span class="sr-icon"><i class="tio-undo"></i></span>
                    طلبات إرجاع البضاعة
                </h1>
                <p>طلبات المناديب لإرجاع بضاعة من العربية إلى المخزن. الاعتماد وحده ينقل الكميات.</p>
            </div>
            <span class="sr-pill sr-pill--light"><i class="tio-time"></i> {{ $pageItems->where('status', 'pending')->count() }} بانتظار الموافقة</span>
        </div>

        <div class="sr-stats">
            <div class="sr-card sr-stat">
                <small>إجمالي الطلبات</small>
                <strong>{{ $requests->total() }}</strong>
            </div>
            <div class="sr-card sr-stat sr-stat--pending">
                <small>بانتظار الموافقة</small>
                <strong>{{ $pageItems->where('status', 'pending')->count() }}</strong>
            </div>
            <div class="sr-card sr-stat sr-stat--approved">
                <small>تمت الموافقة</small>
                <strong>{{ $pageItems->where('status', 'approved')->count() }}</strong>
            </div>
            <div class="sr-card sr-stat sr-stat--rejected">
                <small>مرفوضة</small>
                <strong>{{ $pageItems->where('status', 'rejected')->count() }}</strong>
            </div>
        </div>

        <div class="sr-card">
            <div class="sr-card-head">
                <h2><i class="tio-format-points"></i> قائمة الطلبات</h2>
            </div>
            <div class="sr-table-wrap">
                <table class="sr-table">
                    <thead>
                        <tr>
                            <th style="width:70px;">#</th>
                            <th>المندوب</th>
                            <th>الأصناف</th>
                            <th>الوحدات</th>
                            <th>الحالة</th>
                            <th>تاريخ الطلب</th>
                            <th style="width:120px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($requests as $req)
                            @php
                                $name = trim(optional($req->seller)->f_name . ' ' . optional($req->seller)->l_name);
                                $st = $statusMap[$req->status] ?? ['غير معروف', 'pending', 'tio-help'];
                            @endphp
                            <tr class="{{ $req->status === 'pending' ? 'sr-row-pending' : '' }}">
                                <td class="font-weight-bold">#{{ $req->id }}</td>
                                <td>
                                    <span class="sr-seller">
                                        <span class="sr-avatar">{{ mb_substr($name ?: '?', 0, 1) }}</span>
                                        {{ $name ?: '—' }}
                                    </span>
                                </td>
                                <td>{{ $req->items->count() }} صنف</td>
                                <td><span class="sr-qty">{{ number_format($req->items->sum('quantity')) }}</span></td>
                                <td><span class="sr-pill sr-pill--{{ $st[1] }}"><i class="{{ $st[2] }}"></i> {{ $st[0] }}</span></td>
                                <td class="text-muted">{{ optional($req->created_at)->format('Y-m-d H:i') }}</td>
                                <td>
                                    <a href="{{ route('admin.stock-returns.show', $req->id) }}" class="sr-btn sr-btn--view">
                                        <i class="tio-visible-outlined"></i>
                                        {{ $req->status === 'pending' ? 'مراجعة' : 'عرض' }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <div class="sr-empty">
                                        <i class="tio-inbox"></i>
                                        لا توجد طلبات إرجاع حتى الآن
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($requests->hasPages())
            <div class="d-flex justify-content-center">{{ $requests->links() }}</div>
        @endif

    </div>
</div>
@endsection
