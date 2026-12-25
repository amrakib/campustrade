<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\TrustRefusal;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ModerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** F19: suspended accounts, and lifting a suspension. */
class UserController extends Controller
{
    public function __construct(private readonly ModerationService $moderation) {}

    public function index(): View
    {
        return view('admin.users.index', [
            'users' => User::query()->whereNotNull('suspended_at')->latest('suspended_at')->paginate(20),
        ]);
    }

    public function unsuspend(Request $request, User $user): RedirectResponse
    {
        try {
            $this->moderation->unsuspend($user, $request->user(), $request->string('note')->limit(300, '')->toString() ?: null);
        } catch (TrustRefusal $refusal) {
            return back()->withErrors(['unsuspend' => $refusal->getMessage()]);
        }

        return back()->with('status', 'Suspension lifted.');
    }
}
