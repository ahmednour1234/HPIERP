<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TransactionSeller;
use App\Models\Seller;
use App\Models\Account;
use App\Models\Transection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Brian2694\Toastr\Facades\Toastr;

class TransactionSellerController extends Controller
{
    // List all transactions for the authenticated admin
public function index(Request $request)
{
    $adminId = Auth::guard('admin')->id();

    // جلب البائعين المرتبطين بالإداري الحالي
    $sellers = Seller::join('admin_sellers', 'admins.id', '=', 'admin_sellers.seller_id')
        ->where('admin_sellers.admin_id', $adminId)
        ->select('admins.*')
        ->get();

    // استلام فلاتر الطلب
    $sellerId  = $request->input('seller_id');
    $startDate = $request->input('start_date');
    $endDate   = $request->input('end_date');
    $search    = $request->input('search');

    // بداية الاستعلام بدون شروط
    // accounts مُحمَّلة مسبقًا: الجدول يعرض اسم الحساب لكل صف.
    $query = TransactionSeller::query()->with(['sellers', 'accounts']);

    // فلترة حسب البائع
    if (!empty($sellerId)) {
        $query->where('seller_id', $sellerId);
    }

    // فلترة بالتاريخ.
    // كانت تستخدم whereBetween على created_at وهو datetime، فتاريخ النهاية
    // يُقرأ 00:00:00 ويسقط يوم النهاية بالكامل، كما كانت تشترط إدخال
    // التاريخين معًا فيُتجاهل الفلتر لو أُدخل أحدهما. whereDate يقارن
    // الجزء التاريخي فقط، وكل شرط مستقل عن الآخر.
    if (!empty($startDate)) {
        $query->whereDate('created_at', '>=', $startDate);
    }
    if (!empty($endDate)) {
        $query->whereDate('created_at', '<=', $endDate);
    }

    // فلترة بالبحث (اسم البائع أو البريد)
    if (!empty($search)) {
        $query->whereHas('sellers', function ($q) use ($search) {
            $q->where('f_name', 'like', "%$search%")
              ->orWhere('l_name', 'like', "%$search%")
              ->orWhere('email', 'like', "%$search%");
        });
    }

    // جلب النتائج مع ترقيم الصفحات
    $transactions = $query->latest()->paginate(10)->appends($request->query());

    return view('admin-views.transaction_sellers.index', compact('transactions', 'sellers'));
}


public function status(Request $request, $id)
{
    // الاعتماد والرفض عبر SellerDepositService: يقفل صف التوريد ويرفض
    // تغيير توريدٍ حُسم. كانت هذه الدالة تعتمد بلا فحص ولا قفل، فضغطتان
    // على «موافقة» تُدخلان المبلغ الخزنة مرتين وتخصمانه من عهدة المندوب
    // مرتين (حدث 8 مرات على الإنتاج، آخرها توريد 566 يوم 2026-12-16)،
    // ويمكن رفض توريدٍ معتمد فيبقى أثره في الخزنة والعهدة.
    $deposits = app(\App\Services\SellerDepositService::class);

    try {
        if ((int) $request->input('active') === \App\Services\SellerDepositService::APPROVED) {
            $deposits->approve((int) $id, auth('admin')->id());
            Toastr::success('تمت الموافقة على التحويل');
        } elseif ((int) $request->input('active') === \App\Services\SellerDepositService::REJECTED) {
            $deposits->reject((int) $id);
            Toastr::warning('تم رفض عملية التحويل');
        }
    } catch (\InvalidArgumentException $e) {
        Toastr::error($e->getMessage());
    }

    return redirect()->back();
}

}
