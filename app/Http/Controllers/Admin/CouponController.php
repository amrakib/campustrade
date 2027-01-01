<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DiscountType;
use App\Http\Controllers\Controller;
use App\Http\Requests\CouponRequest;
use App\Models\Coupon;
use App\Services\CouponService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** F15: administrators create, edit and switch off discount codes. A coupon is never deleted: payments point to it. */
class CouponController extends Controller
{
    public function __construct(private readonly CouponService $coupons) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Coupon::class);

        return view('admin.coupons.index', [
            'coupons' => Coupon::query()->latest('id')->paginate(15),
            'service' => $this->coupons,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Coupon::class);

        return view('admin.coupons.form', ['coupon' => new Coupon, 'types' => DiscountType::cases()]);
    }

    public function store(CouponRequest $request): RedirectResponse
    {
        $coupon = new Coupon($this->fields($request));
        $coupon->forceFill(['created_by' => $request->user()->id])->save();

        return redirect()->route('admin.coupons.index')->with('status', "Coupon {$coupon->code} created.");
    }

    public function edit(Coupon $coupon): View
    {
        Gate::authorize('update', $coupon);

        return view('admin.coupons.form', ['coupon' => $coupon, 'types' => DiscountType::cases()]);
    }

    public function update(CouponRequest $request, Coupon $coupon): RedirectResponse
    {
        $fields = $this->fields($request);

        // Once a coupon has been used its code is part of the record of those payments.
        if ($coupon->used_count > 0) {
            unset($fields['code']);
        }

        $coupon->fill($fields)->save();

        return redirect()->route('admin.coupons.index')->with('status', "Coupon {$coupon->code} saved.");
    }

    public function toggle(Coupon $coupon): RedirectResponse
    {
        Gate::authorize('update', $coupon);

        $coupon->forceFill(['is_active' => ! $coupon->is_active])->save();

        return redirect()->route('admin.coupons.index')
            ->with('status', "Coupon {$coupon->code} is now ".($coupon->is_active ? 'active.' : 'switched off.'));
    }

    /** @return array<string, mixed> */
    private function fields(CouponRequest $request): array
    {
        $fields = $request->validated();

        // "Up to" caps only make sense for a percentage.
        if ($fields['discount_type'] !== 'percent') {
            $fields['max_discount'] = null;
        }

        return $fields;
    }
}
