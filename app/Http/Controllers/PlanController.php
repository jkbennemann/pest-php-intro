<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Billing\Interval;
use App\Models\Plan;
use Illuminate\Contracts\View\View;

class PlanController extends Controller
{
    public function index(): View
    {
        $plans = Plan::query()->orderBy('monthly_price_cents')->get();

        return view('plans', [
            'plans' => $plans,
            'intervals' => Interval::cases(),
        ]);
    }
}
