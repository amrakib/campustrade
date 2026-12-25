<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use Illuminate\View\View;

/** F19: the audit log of every admin action. Read-only; PostgreSQL itself refuses to change or delete rows. */
class ActionLogController extends Controller
{
    public function index(): View
    {
        return view('admin.log.index', [
            'actions' => AdminAction::query()->with(['admin', 'target'])->latest('id')->paginate(25),
        ]);
    }
}
