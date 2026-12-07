<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    {{--<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">--}}
    <meta name="viewport" content="width=device-width">
    <!-- Title -->
    <title>HPI | ???? ?????</title>
    <!-- Favicon -->
    <link rel="shortcut icon" href="">
    <!-- Font -->
    <link rel="stylesheet" href="{{asset('public/assets/admin')}}/css/google-fonts.css">
    <!-- CSS Implementing Plugins -->
    <link rel="stylesheet" href="{{asset('public/assets/admin')}}/css/vendor.min.css">
    <link rel="stylesheet" href="{{asset('public/assets/admin')}}/vendor/icon-set/style.css">
    <!-- CSS Front Template -->
    <link rel="stylesheet" href="{{asset('public/assets/admin')}}/css/theme.minc619.css?v=1.0">
    @stack('css_or_js')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="{{asset('public/assets/admin')}}/css/custom.css"/>
    <link rel="stylesheet" href="{{asset('public/assets/admin')}}/css/pos.css"/>
    <link rel="stylesheet" href="{{asset('public/assets/admin')}}/css/toastr.css">
    @include('admin-views.pos._workspace-styles')
</head>
<body class="footer-offset pos-modern-body">
    <!-- Toggler -->
    <div class="direction-toggle">
        <i class="tio-settings"></i>
        <span></span>
    </div>
    <!-- Toggler -->
    {{--loader--}}
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div id="loading" class="d-none">
                    <div class="style-i1">
                        <img width="200" src="{{asset('public/assets/admin/img/loader.gif')}}">
                    </div>
                </div>
            </div>
        </div>
    </div>
    {{--loader--}}

    <header id="header"
            class="navbar navbar-expand-lg navbar-fixed navbar-height navbar-flush navbar-container navbar-bordered">
        <div class="navbar-nav-wrap">
            <div class="navbar-brand-wrapper">
                <!-- Logo Div-->
                @php($shop_logo=optional(\App\Models\BusinessSetting::where('key','shop_logo')->first())->value)
                <a class="navbar-brand pt-0 pb-0" href="{{route('admin.dashboard')}}" aria-label="Front">
                    <img class="navbar-brand-logo w-i1"
                        onerror="this.src='{{asset('public/assets/admin/img/160x160/img2.jpg')}}'"
                        src="{{asset('public/storage/shop/'.$shop_logo)}}"
                        alt="Logo">
                </a>
            </div>

            <!-- Secondary Content -->
            <div class="navbar-nav-wrap-content-right">
                <!-- Navbar -->
                <ul class="navbar-nav align-items-center flex-row">
                    <li class="nav-item d-sm-inline-block">
                        <!-- short cut key -->
                        <div class="hs-unfold">
                            <a id="short-cut" class="js-hs-unfold-invoker btn btn-icon btn-ghost-secondary rounded-circle"
                            data-toggle="modal" data-target="#short-cut-keys" title="{{\App\CPU\translate('مفاتيح للتسهيل')}}">
                                <i class="tio-keyboard"></i>

                            </a>
                        </div>
                        <!-- End short cut key -->
                    </li>
                    <li class="nav-item d-sm-inline-block">
                        <!-- Notification -->
                        <div class="hs-unfold">
                            <a data-toggle="tooltip" class="js-hs-unfold-invoker btn btn-icon btn-ghost-secondary rounded-circle"
                            href="{{route('admin.pos.orders')}}" target="_blank" title="{{\App\CPU\translate('قائمة الطلبات')}}">
                                <i class="tio-shopping-basket"></i>
                                {{--<span class="btn-status btn-sm-status btn-status-danger"></span>--}}
                            </a>
                            <div class="tooltip bs-tooltip-top" role="tooltip">
                                <div class="arrow"></div>
                                <div class="tooltip-inner"></div>
                            </div>
                        </div>
                        <!-- End Notification-->
                    </li>

                    <li class="nav-item">
                        <!-- Account -->
                        <div class="hs-unfold">
                            <a class="js-hs-unfold-invoker navbar-dropdown-account-wrapper" href="javascript:;"
                            data-hs-unfold-options='{
                                        "target": "#accountNavbarDropdown",
                                        "type": "css-animation"
                                    }'>
                                <div class="avatar avatar-sm avatar-circle">
                                    <img class="avatar-img"
                                        onerror="this.src='{{asset('public/assets/admin/img/160x160/img1.jpg')}}'"
                                        src="{{asset('public/storage/admin')}}/{{auth('admin')->user()->image}}"
                                        alt="Image">
                                    <span class="avatar-status avatar-sm-status avatar-status-success"></span>
                                </div>
                            </a>

                            <div id="accountNavbarDropdown"
                                class="w-i2 hs-unfold-content dropdown-unfold dropdown-menu dropdown-menu-right navbar-dropdown-menu navbar-dropdown-account">
                                <div class="dropdown-item-text">
                                    <div class="media align-items-center">
                                        <div class="avatar avatar-sm avatar-circle mr-2">
                                            <img class="avatar-img"
                                                onerror="this.src='{{asset('public/assets/admin/img/160x160/img1.jpg')}}'"
                                                src="{{asset('public/storage/admin')}}/{{auth('admin')->user()->image}}"
                                                alt="Owner image">
                                        </div>
                                        <div class="media-body">
                                            <span class="card-title h5">{{auth('admin')->user()->f_name}}</span>
                                            <span class="card-text">{{auth('admin')->user()->email}}</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="dropdown-divider"></div>

                                <a class="dropdown-item" href="javascript:" onclick="Swal.fire({
                                    title: 'Do you want to logout?',
                                    showDenyButton: true,
                                    showCancelButton: true,
                                    confirmButtonColor: '#FC6A57',
                                    cancelButtonColor: '#363636',
                                    confirmButtonText: `Yes`,
                                    denyButtonText: `Don't Logout`,
                                    }).then((result) => {
                                    if (result.value) {
                                    location.href='{{route('admin.auth.logout')}}';
                                    } else{
                                    Swal.fire('Canceled', '', 'info')
                                    }
                                    })">
                                    <span class="text-truncate pr-2"
                                        title="Sign out">{{\App\CPU\translate('sign_out')}}</span>
                                </a>
                            </div>
                        </div>
                        <!-- End Account -->
                    </li>
                </ul>
                <!-- End Navbar -->
            </div>
            <!-- End Secondary Content -->
        </div>
    </header>

    <main id="content" role="main" class="main pointer-event">
        <!-- Content -->
        <section class="section-content pt-5 pos-modern-section">
            <div class="container-fluid pos-modern-container">
                <div class="d-flex flex-wrap pos-modern-grid">
                    <div class="order--pos-left">
                        <div class="card pos-panel pos-products-panel">
                            <div class="pos-panel-header">
                                <h5 class="pos-panel-title">
                                    <span><i class="tio-shopping-basket"></i></span>
                                    {{\App\CPU\translate('قسم المنتجات')}}
                                </h5>
                            </div>
                            <div class="px-3 py-4 pos-products-toolbar">
                                <div class="row gy-1 align-items-center">
                                    <div class="col-sm-6">
                                        <div class="input-group d-flex justify-content-end">
                                            <select name="category" id="category" class="form-control js-select2-custom w-100"
                                                    title="select category" onchange="set_category_filter(this.value)">
                                                <option value="">{{\App\CPU\translate('كل الاقسام')}}</option>
                                                @foreach ($categories as $item)
                                                    <option value="{{ $item['id'] }}" {{$category==$item->id?'selected':''}}>{{ Str::limit($item['name'],15) }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <form class="">
                                            <!-- Search -->
                                            <div class="input-group-overlay input-group-merge input-group-custom">
                                                <div class="input-group-prepend">
                                                    <div class="input-group-text">
                                                        <i class="tio-search"></i>
                                                    </div>
                                                </div>
                                                <input id="search" autocomplete="off" type="text" name="search"
                                                    class="form-control search-bar-input"
                                                    placeholder="{{\App\CPU\translate('search_by_code_or_name')}}"
                                                    aria-label="Search here" >
                                                <div class="pos-search-card w-4 position-absolute z-index-1 w-100">
                                                    <div id="search-box" class="card card-body search-result-box d--none"></div>
                                                </div>
                                            </div>
                                            <!-- End Search -->
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body pt-2" id="items">
                                <div class="pos-item-wrap">
                                    @foreach($products as $product)
                                        @include('admin-views.pos._single_product',['product'=>$product])
                                    @endforeach

                                    @if(count($products)==0)
                                        <div class="text-center p-4">
                                            <img class="mb-3 w-i5" src="{{asset('public/assets/admin')}}/svg/illustrations/sorry.svg" alt="Image Description" >
                                            <p class="mb-0">{{ \App\CPU\translate('لاتوجد بيانات لعرضها')}}</p>
                                        </div>
                                    @endif
                                </div>

                                <div class="table-responsive mt-4">
                                    <div class="px-4 d-flex justify-content-lg-end">
                                        <!-- Pagination -->
                                        {!!$products->withQueryString()->links()!!}
                                    </div>
                                </div>
                            </div>
                            {{-- <div class="card-footer">
                                {!!$products->withQueryString()->links()!!}
                            </div> --}}
                        </div>
                    </div>
                    @php($customers = \App\Models\Customer::get())
                    <div class="order--pos-right">
                        <div class="card billing-section-wrap pos-panel pos-bill-panel">
                            <div class="pos-panel-header">
                                <h5 class="pos-panel-title">
                                    <span><i class="tio-receipt-outlined"></i></span>
                                    {{\App\CPU\translate('الفاتورة')}}
                                </h5>
                            </div>
                            <div class="">
                                <div class="card-body pb-0 pos-customer-controls">
                                    <div class="d-flex align-items-center gap-2 mb-3">
                                        <div class="flex-grow-1">
                                            {{-- كل العملاء محمَّلون: البحث يجري داخل
                                                 القائمة لا بطلبٍ لكل حرف. --}}
                                            <select id='customer' name="customer_id"
                                                    class="form-control d-none" onchange="customer_change(this.value);">
                                                <option value="">{{\App\CPU\translate('--اختار عميل--')}}</option>
                                                <option value="0">{{\App\CPU\translate('walking_customer')}}</option>
                                                @foreach(($customers ?? []) as $c)
                                                    <option value="{{ $c->id }}">{{ $c->name }}@if($c->mobile) ({{ $c->mobile }})@endif</option>
                                                @endforeach
                                            </select>
                                            {{-- قائمة عملاء بخانة بحث داخلها؛ القائمة الأصلية مخفية وتبقى مصدر القيمة. --}}
                                            <div class="pos-cpick" id="customer_picker">
                                                <button type="button" class="form-control pos-cpick-btn" id="customer_picker_btn">
                                                    <span id="customer_picker_label">--اختار عميل--</span>
                                                    <i class="tio-chevron-down"></i>
                                                </button>
                                                <div class="pos-cpick-panel d-none" id="customer_picker_panel">
                                                    <input type="search" class="form-control pos-cpick-search" id="customer_picker_search"
                                                           autocomplete="off" placeholder="{{ \App\CPU\translate('ابحث بالاسم أو رقم الموبايل') }}">
                                                    <ul class="pos-cpick-list" id="customer_picker_list"></ul>
                                                </div>
                                            </div>
                                            <style>
                                                .pos-cpick{position:relative}
                                                .pos-cpick-btn{display:flex;justify-content:space-between;align-items:center;text-align:right;cursor:pointer;background:#fff}
                                                .pos-cpick-btn span{overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
                                                .pos-cpick-panel{position:fixed;z-index:2000;background:#fff;border:1px solid #d6e0ea;border-radius:8px;box-shadow:0 8px 24px rgba(16,42,67,.15);padding:.5rem}
                                                .pos-cpick-list{list-style:none;margin:.5rem 0 0;padding:0;max-height:300px;overflow-y:auto}
                                                .pos-cpick-list li{padding:.45rem .6rem;border-radius:6px;cursor:pointer}
                                                .pos-cpick-list li:hover,.pos-cpick-list li.active{background:#eef4fb}
                                                .pos-cpick-list li.selected{font-weight:700;color:#0f7a4d}
                                                .pos-cpick-empty{color:#8a9bb0;cursor:default!important}
                                            </style>
                                        </div>
                                        <div class="">
                                            <button class="w-i6 d-inline-block btn btn-success rounded text-nowrap" id="add_new_customer" type="button" data-toggle="modal" data-target="#add-customer" title="Add Customer">
                                                <i class="tio-add"></i>
                                                {{ \App\CPU\translate('العميل')}}
                                            </button>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="input-label text-capitalize" >
                                            {{\App\CPU\translate('العميل المختار')}} :
                                            <span class="style-i4" id="current_customer"></span>
                                        </label>
                                    </div>

                                    <div class="d-flex gap-2 flex-wrap align-items-center mb-3">
                                        <div class="flex-grow-1">
                                            <select id='cart_id' name="cart_id"
                                                    class=" form-control js-select2-custom" onchange="cart_change(this.value);">
                                            </select>
                                        </div>

                                        <div class="">
                                            <a class="w-i6 d-inline-block btn btn-danger rounded" href="{{route('admin.pos.clear-cart-ids')}}">
                                                {{ \App\CPU\translate('تنضيف العربة')}}
                                            </a>
                                        </div>

                                        <div class="">
                                            <a class="w-i6 d-inline-block btn btn-success rounded" href="{{route('admin.pos.new-cart-id')}}">
                                                {{ \App\CPU\translate('عمل فاتورة مبيعات')}}
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-12">
                                    <center>
                                        <div id="cartloader" class="d-none">
                                            <img width="50" src="{{asset('public/assets/admin/img/loader.gif')}}">
                                        </div>
                                    </center>
                                </div>
                            </div>
<div id="cart">
 
    @include('admin-views.pos._cart', ['cart_id' => $cart_id, 'type' => $type])
</div>

                        </div>
                    </div>
                </div>
            </div>
        </section>
        <!-- End Content -->

        <div class="modal fade" id="quick-view" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content" id="quick-view-modal">

                </div>
            </div>
        </div>
        @php($order=\App\Models\Order::find(session('اخر فاتورة مبيعات')))
        @if($order)
            @php(session(['last_order'=> false]))
            <div class="modal fade" id="print-invoice" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content modal-content1">
                        <div class="modal-header">
                            <h5 class="modal-title">{{\App\CPU\translate('اطبع فاتورة')}}</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span class="text-dark" aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body row font-i1">
                            <div class="col-md-12">
                                <center>
                                    <input id="print_invoice" type="button" class="mt-2 btn btn-primary non-printable"
                                        onclick="printDiv('printableArea')"
                                        value="Proceed, If thermal printer is ready."/>
                                    <a id="invoice_close" onclick='location.href="{{url()->previous()}}"'
                                    class="mt-2 btn btn-danger non-printable">{{\App\CPU\translate('عودة')}}</a>
                                </center>
                                <hr class="non-printable">
                            </div>
                            <div class="row m-auto" id="printableArea">
                                @include('admin-views.pos.order.invoice')
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif


    </main>

<!-- JS Front -->
<script src="{{asset('public/assets/admin')}}/js/vendor.min.js"></script>
<script src="{{asset('public/assets/admin')}}/js/theme.min.js"></script>
<script src="{{asset('public/assets/admin')}}/js/sweet_alert.js"></script>
<script src="{{asset('public/assets/admin')}}/js/toastr.js"></script>
{!! Toastr::message() !!}

@if ($errors->any())
    <script>
        "use strict";
        @foreach($errors->all() as $error)
        toastr.error('{{$error}}', Error, {
            CloseButton: true,
            ProgressBar: true
        });
        @endforeach
    </script>
@endif

<script>
    $(document).on('ready', function () {
        "use strict";
        $('.js-hs-unfold-invoker').each(function () {
            var unfold = new HSUnfold($(this)).init();
        });
        $('#search').focus();
        $.ajax({
            url: '{{route('admin.pos.get-cart-ids')}}',
            type: 'GET',

            dataType: 'json', // added data type
            beforeSend: function () {
                $('#loading').removeClass('d-none');
                //console.log("loding");
            },
            success: function (data) {
                //console.log(data.cus);
                var output = '';
                    for(var i=0; i<data.cart_nam.length; i++) {
                        output += `<option value="${data.cart_nam[i]}" ${data.current_user==data.cart_nam[i]?'selected':''}>${data.cart_nam[i]}</option>`;
                    }
                    $('#cart_id').html(output);
                    $('#current_customer').text(data.current_customer);
                    $('#cart').empty().html(data.view);
                    if(data.user_type === 'sc')
                    {
                        console.log('after add');
                        customer_Balance_Append(data.user_id);
                    }
            },
            complete: function () {
                $('#loading').addClass('d-none');
            },
        });
    });
</script>
<script>
    $(document).on('ready', function(){

        $(".direction-toggle").on("click", function () {
            setDirection(localStorage.getItem("direction"));
        });

        function setDirection(direction) {
            if (direction == "rtl") {
                localStorage.setItem("direction", "ltr");
                $("html").attr('dir', 'ltr');
            $(".direction-toggle").find('span').text('Toggle RTL')
            } else {
                localStorage.setItem("direction", "rtl");
                $("html").attr('dir', 'rtl');
            $(".direction-toggle").find('span').text('Toggle LTR')
            }
        }

        if (localStorage.getItem("direction") == "rtl") {
            $("html").attr('dir', "rtl");
            $(".direction-toggle").find('span').text('Toggle LTR')
        } else {
            $("html").attr('dir', "ltr");
            $(".direction-toggle").find('span').text('Toggle RTL')
        }

    })
</script>
<!-- JS Plugins Init. -->
<script src="{{asset('public/assets/admin')}}/js/pos.js"></script>

<script>
    "use strict";

    // Ensure the hidden input has the correct value on page load
    $(document).ready(function() {
        $('#type').val('{{ request()->route('type') }}'); // Set initial value from the route
    });

    function payment_option(val) {
        let selectedPaymentType = $(val).val(); // Get the selected payment type (cash or installment)

        // Update the hidden input field for `type` with the selected value
        $('#payment_type').val(selectedPaymentType);
        $('#type').val('{{ request()->route('type') }}'); // Set initial value from the route

        let customerId = $('#customer').val(); // Get the customer ID (if applicable)

        // Handle different payment option behaviors based on the selection
        if (selectedPaymentType == 1) {
            // Cash
                    $('#type').val('{{ request()->route('type') }}'); // Set initial value from the route
            $("#collected_cash").removeClass('d-none');
            $("#returned_amount").removeClass('d-none');
            $("#transaction_ref").addClass('d-none');
            $("#balance").addClass('d-none');
            $("#remaining_balance").addClass('d-none');
            $('#cash_amount').attr('required', true);
        } else if (selectedPaymentType == 2) {
                    $('#type').val('{{ request()->route('type') }}'); // Set initial value from the route

            // Installment
            $("#collected_cash").addClass('d-none');
            $("#returned_amount").addClass('d-none');
            $("#balance").addClass('d-none');
            $("#remaining_balance").addClass('d-none');
            $("#transaction_ref").removeClass('d-none');
            $('#cash_amount').attr('required', false);

        }
    }
</script>
<script>
    "use strict";
    function customer_change(val) {
        //let  cart_id = $('#cart_id').val();
        $.post({
                url: '{{route('admin.pos.remove-coupon')}}',
                data: {
                    _token: '{{csrf_token()}}',
                    //cart_id:cart_id,
                    user_id:val
                },
                beforeSend: function () {
                    $('#loading').removeClass('d-none');
                },
                success: function (data) {
                    console.log(data);
                    var output = '';
                    for(var i=0; i<data.cart_nam.length; i++) {
                        output += `<option value="${data.cart_nam[i]}" ${data.current_user==data.cart_nam[i]?'selected':''}>${data.cart_nam[i]}</option>`;
                    }
                    $('#cart_id').html(output);
                    $('#current_customer').text(data.current_customer);
                    $('#cart').empty().html(data.view);
                    customer_Balance_Append(val);
                },
                complete: function () {
                    $('#loading').addClass('d-none');
                }
            });
    }
</script>

<script>
    "use strict";
    function cart_change(val)
    {
        let  cart_id = val;
        let url = "{{route('admin.pos.change-cart')}}"+'/?cart_id='+val;
        document.location.href=url;
    }
</script>

<script>
    "use strict";
    function extra_discount()
    {
        //let  user_id = $('#customer').val();
        let discount = $('#dis_amount').val();
        let type = $('#type_ext_dis').val();
        //let  cart_id = $('#cart_id').val();
        //if(discount > 0)
        if(discount)
        {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                }
            });
            $.post({
                url: '{{ route('admin.pos.discount') }}',
                data: {
                    _token: '{{csrf_token()}}',
                    discount:discount,
                    type:type,
                    //cart_id:cart_id
                },
                beforeSend: function () {
                    $('#loading').removeClass('d-none');
                },
                success: function (data) {
                   // console.log(data);
                    if(data.extra_discount==='success')
                    {
                        toastr.success('{{ \App\CPU\translate('الخصم اضافة بنجاح') }}', {
                            CloseButton: true,
                            ProgressBar: true
                        });
                    }else if(data.extra_discount==='empty')
                    {
                        toastr.warning('{{ \App\CPU\translate('العربة فارغة') }}', {
                            CloseButton: true,
                            ProgressBar: true
                        });

                    }else{
                        toastr.warning('{{ \App\CPU\translate('الخصم اكبر من الفاتورة') }}', {
                            CloseButton: true,
                            ProgressBar: true
                        });
                    }

                    $('.modal-backdrop').addClass('d-none');
                    $('#cart').empty().html(data.view);
                    if(data.user_type === 'sc')
                    {
                        console.log('after add');
                        customer_Balance_Append(data.user_id);
                    }
                    $('#search').focus();
                },
                complete: function () {
                    $('.modal-backdrop').addClass('d-none');
                    $(".footer-offset").removeClass("modal-open");
                    $('#loading').addClass('d-none');
                }
            });
        }
        // else{
        //     toastr.warning('{{ \App\CPU\translate('amount_can_not_be_negative_or_zero!') }}', {
        //         CloseButton: true,
        //         ProgressBar: true
        //     });
        // }
    }
</script>
<script>
    "use strict";
    function coupon_discount()
    {
        //let  user_id = $('#customer').val();
        let  coupon_code = $('#coupon_code').val();
        //let  cart_id = $('#cart_id').val();
        //console.log(user_id);

        $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                }
            });
            $.post({
                url: '{{route('admin.pos.coupon-discount')}}',
                data: {
                    _token: '{{csrf_token()}}',
                    //user_id:user_id,
                    coupon_code:coupon_code,
                    //cart_id:cart_id
                },
                beforeSend: function () {
                    $('#loading').removeClass('d-none');
                },
                success: function (data) {
                    console.log(data);
                    if(data.coupon === 'success')
                    {
                        toastr.success('{{ \App\CPU\translate('coupon_added_successfully') }}', {
                            CloseButton: true,
                            ProgressBar: true
                        });
                    }else if(data.coupon === 'amount_low')
                    {
                        toastr.warning('{{ \App\CPU\translate('this_discount_is_not_applied_for_this_amount') }}', {
                            CloseButton: true,
                            ProgressBar: true
                        });
                    }else if(data.coupon === 'cart_empty')
                    {
                        toastr.warning('{{ \App\CPU\translate('your_cart_is_empty') }}', {
                            CloseButton: true,
                            ProgressBar: true
                        });
                    }
                    else {
                        toastr.warning('{{ \App\CPU\translate('coupon_is_invalid') }}', {
                            CloseButton: true,
                            ProgressBar: true
                        });
                    }

                    $('#cart').empty().html(data.view);
                    if(data.user_type === 'sc')
                    {
                        console.log('after add');
                        customer_Balance_Append(data.user_id);
                    }
                    $('#search').focus();
                },
                complete: function () {
                    $('.modal-backdrop').addClass('d-none');
                    $(".footer-offset").removeClass("modal-open");
                    $('#loading').addClass('d-none');
                }
            });

    }
</script>
<script>
    "use strict";
    $(document).on('ready', function () {
        @if($order)
        $('#print-invoice').modal('show');
        @endif
    });

    function set_category_filter(id) {
        var nurl = new URL('{!!url()->full()!!}');
        nurl.searchParams.set('category_id', id);
        location.href = nurl;
    }

    $('#search-form').on('submit', function (e) {
        e.preventDefault();
        var keyword = $('#datatableSearch').val();
        var nurl = new URL('{!!url()->full()!!}');
        nurl.searchParams.set('keyword', keyword);
        location.href = nurl;
    });

    function quickView(product_id) {
        //console.log(product_id);
        $.ajax({
            url: '{{route('admin.pos.quick-view')}}',
            type: 'GET',
            data: {
                product_id: product_id
            },
            dataType: 'json', // added data type
            beforeSend: function () {
                $('#loading').removeClass('d-none');
                //console.log("loding");
            },
            success: function (data) {
                //console.log("success...");
                //console.log(data);

                // $("#quick-view").removeClass('fade');
                // $("#quick-view").addClass('show');

                $('#quick-view').modal('show');
                $('#quick-view-modal').empty().html(data.view);
            },
            complete: function () {
                $('#loading').addClass('d-none');
            },
        });
    }

function addToCart(form_id, type) {
    let productId = form_id;
    let productQty = $('#product_qty').val();
    type = type || '{{ request()->route('type') }}';
    
console.log(type);
    
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
        }
    });
    
    $.post({
        url: '{{ url('admin/pos/add-to-cart') }}/' + type, // Pass the type dynamically
        data: {
            _token: '{{csrf_token()}}',
            id: productId,
            quantity: productQty,
        },
        beforeSend: function () {
            $('#cartloader').removeClass('d-none');
        },
        success: function (data) {
            if (data.qty == 0) {
                toastr.warning('{{ \App\CPU\translate('product_quantity_end!') }}', {
                    CloseButton: true,
                    ProgressBar: true
                });
            } else {
                toastr.success('{{ \App\CPU\translate('تم اضافة المنتج للعربة!') }}', {
                    CloseButton: true,
                    ProgressBar: true
                });
            }

            $('#cart').empty().html(data.view);
            if (data.user_type === 'sc') {
                customer_Balance_Append(data.user_id);
            }
            $('#search').val('').focus();
            $('#search-box').addClass('d-none');
        },
        complete: function () {
            $('#cartloader').addClass('d-none');
        }
    });
}

    function removeFromCart(key) {
        // let  user_id = $('#customer').val();
        // let  cart_id = $('#cart_id').val();
        $.post('{{ route('admin.pos.remove-from-cart') }}', {_token: '{{ csrf_token() }}', key: key}, function (data) {

                $('#cart').empty().html(data.view);
                if(data.user_type === 'sc')
                {
                    console.log('after add');
                    customer_Balance_Append(data.user_id);
                }
                toastr.info('{{\App\CPU\translate('تمت ازالة المنتج من الفاتورة')}}', {
                    CloseButton: true,
                    ProgressBar: true
                });
            $('#search').focus();

        });
    }

    function emptyCart() {
        Swal.fire({
            title: '{{\App\CPU\translate('Are_you_sure?')}}',
            text: '{{\App\CPU\translate('انت تريد ازالة كل المنتجات من الفاتورة!!')}}',
            type: 'warning',
            showCancelButton: true,
            cancelButtonColor: 'default',
            confirmButtonColor: '#161853',
            cancelButtonText: 'No',
            confirmButtonText: 'Yes',
            reverseButtons: true
        }).then((result) => {
            if (result.value) {
                // let  user_id = $('#customer').val();
                // let  cart_id = $('#cart_id').val();
                $.post('{{ route('admin.pos.emptyCart') }}', {_token: '{{ csrf_token() }}'}, function (data) {
                    $('#cart').empty().html(data.view);
                    $('#search').focus();
                    if(data.user_type === 'sc')
                    {
                        customer_Balance_Append(data.user_id);
                    }
                    toastr.info('{{\App\CPU\translate('تمت حذف منتج من الفاتورة')}}', {
                        CloseButton: true,
                        ProgressBar: true
                    });
                });
            }
        })

    }

    function updateCart() {
        $.post('<?php echo e(route('admin.pos.cart_items')); ?>', {_token: '<?php echo e(csrf_token()); ?>'}, function (data) {
            $('#cart').empty().html(data);

        });
    }

    function updateQuantity(id,qty) {
        // let  user_id = $('#customer').val();
        // let  cart_id = $('#cart_id').val();
        //console.log(user_id)

            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                }
            });
            $.post({
                url: '{{ route('admin.pos.updateQuantity') }}',
                data: {
                    _token: '{{csrf_token()}}',
                    key: id,
                    quantity: qty,
                    //cart_id:cart_id
                },
                beforeSend: function () {
                    $('#loading').removeClass('d-none');
                },
                success: function (data) {
                    //console.log(data);
                    if(data.qty<0)
                    {
                        toastr.warning('{{\App\CPU\translate('الفاتورة فارغة!')}}', {
                            CloseButton: true,
                            ProgressBar: true
                        });
                    }
                    if(data.upQty==='zeroNegative')
                    {
                        toastr.warning('{{\App\CPU\translate('لايمكن اضافة منتج كمية صفر!')}}', {
                            CloseButton: true,
                            ProgressBar: true
                        });
                    }

                    $('#search').focus();
                    $('#cart').empty().html(data.view);
                    if(data.user_type === 'sc')
                    {
                        customer_Balance_Append(data.user_id);
                    }
                },
                complete: function () {
                    $('#loading').addClass('d-none');
                }
            });



    }

    // INITIALIZATION OF SELECT2
    // =======================================================
    $('.js-select2-custom').each(function () {
        try { $.HSCore.components.HSSelect2.init($(this)); } catch (e) {}
    });

    // عهدة المندوب: لا حساب يُختار، والمندوب إجباري.
    function posCollectTo(v) {
        var custody = v === 'seller';
        var group = document.getElementById('account_group');
        var account = document.getElementById('account_select');
        var seller = document.getElementById('pos_seller_select');
        if (group) group.classList.toggle('d-none', custody);
        if (account) account.required = !custody;
        if (seller) seller.required = custody;
    }

    // قائمة العملاء بخانة بحث داخلها.
    (function () {
        var select = document.getElementById('customer');
        var btn = document.getElementById('customer_picker_btn');
        var panel = document.getElementById('customer_picker_panel');
        var search = document.getElementById('customer_picker_search');
        var list = document.getElementById('customer_picker_list');
        var label = document.getElementById('customer_picker_label');
        if (!select || !btn) return;

        var norm = function (t) {
            return (t || '').toLowerCase()
                .replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي').trim();
        };
        var items = [];
        function loadItems() {
            items = Array.prototype.filter.call(select.options, function (o) { return o.value !== ''; })
                .map(function (o) { return { value: o.value, text: o.text, key: norm(o.text) }; });
        }
        var active = -1, shown = [];

        function syncLabel() {
            var o = select.options[select.selectedIndex];
            label.textContent = o ? o.text : '--اختار عميل--';
        }

        function render() {
            var q = norm(search.value);
            shown = items.filter(function (it) { return !q || it.key.indexOf(q) !== -1; }).slice(0, 200);
            active = shown.length ? 0 : -1;
            list.innerHTML = '';
            if (!shown.length) {
                var li = document.createElement('li');
                li.className = 'pos-cpick-empty';
                li.textContent = 'لا يوجد عميل مطابق';
                list.appendChild(li);
                return;
            }
            shown.forEach(function (it, i) {
                var li = document.createElement('li');
                li.textContent = it.text;
                if (it.value === select.value) li.classList.add('selected');
                if (i === active) li.classList.add('active');
                li.addEventListener('mousedown', function (e) { e.preventDefault(); choose(it); });
                list.appendChild(li);
            });
        }

        function highlight() {
            Array.prototype.forEach.call(list.children, function (li, i) { li.classList.toggle('active', i === active); });
            var el = list.children[active];
            if (el && el.scrollIntoView) el.scrollIntoView({ block: 'nearest' });
        }

        function place() {
            var r = btn.getBoundingClientRect();
            panel.style.top = (r.bottom + 4) + 'px';
            panel.style.left = r.left + 'px';
            panel.style.width = r.width + 'px';
        }
        window.addEventListener('resize', function () { if (!panel.classList.contains('d-none')) place(); });
        window.addEventListener('scroll', function () { if (!panel.classList.contains('d-none')) place(); }, true);

        function open() {
            place();
            panel.classList.remove('d-none');
            search.value = '';
            loadItems();
            render();
            search.focus();
        }

        function close() { panel.classList.add('d-none'); }

        function choose(it) {
            select.value = it.value;
            syncLabel();
            close();
            customer_change(it.value);
        }

        btn.addEventListener('click', function () {
            panel.classList.contains('d-none') ? open() : close();
        });
        search.addEventListener('input', render);
        search.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown') { e.preventDefault(); if (active < shown.length - 1) { active++; highlight(); } }
            else if (e.key === 'ArrowUp') { e.preventDefault(); if (active > 0) { active--; highlight(); } }
            else if (e.key === 'Enter') { e.preventDefault(); if (shown[active]) choose(shown[active]); }
            else if (e.key === 'Escape') { close(); btn.focus(); }
        });
        document.addEventListener('mousedown', function (e) {
            if (!document.getElementById('customer_picker').contains(e.target)) close();
        });
        // أي كود آخر يغيّر القائمة الأصلية (مثل إضافة عميل جديد) ينعكس على العنوان.
        select.addEventListener('change', syncLabel);
        if (window.jQuery) jQuery(select).on('change', syncLabel);
        syncLabel();
    })();



    jQuery(".search-bar-input").on('keyup',function () {
        //$('#search-box').removeClass('d-none');
        $(".search-card").removeClass('d-none').show();
        let name = $(".search-bar-input").val();
        //console.log(name);
        if (name.length >0) {
            $('#search-box').removeClass('d-none').show();
            $.get({
                url: '{{route('admin.pos.search-products')}}',
                dataType: 'json',
                data: {
                    name: name
                },
                beforeSend: function () {
                    $('#loading').removeClass('d-none');
                },
                success: function (data) {
                    //console.log(data.count);
                    if (data.count == 0) {
                        $('#search-box').addClass('d-none');
                    }
                    $('.search-result-box').empty().html(data.result);
                },
                complete: function () {
                    $('#loading').addClass('d-none');
                },
            });
        } else {
            $('.search-result-box').empty();
            $('#search-box').addClass('d-none');
        }
    });

    jQuery(".search-bar-input").on('keyup',delay(function () {
        //$('#search-box').removeClass('d-none');
        $(".search-card").removeClass('d-none').show();
        let name = $(".search-bar-input").val();
        //console.log(name);
        if (name.length > 0 || isNaN(name)) {
            $.get({
                url: '{{route('admin.pos.search-by-add')}}',
                dataType: 'json',
                data: {
                    name: name
                },
                success: function (data) {
                    if (data.count == 1) {
                        $('#search').attr("disabled", true);
                        addToCart(data.id);
                        $('#search').attr("disabled", false);
                        $('.search-result-box').empty().html(data.result);
                        $('#search').val('');
                        $('#search-box').addClass('d-none');
                    }
                },
                // complete: function () {
                //     $('#loading').addClass('d-none');
                // },
            });
        } else {
            $('.search-result-box').empty();
        }
    },1000));

</script>
@stack('script_2')
</body>
</html>
