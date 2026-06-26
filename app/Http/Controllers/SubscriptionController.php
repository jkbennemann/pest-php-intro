<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Billing\Interval;
use App\Models\Customer;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Enum;

class SubscriptionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'plan_id' => ['required', 'exists:plans,id'],
            'interval' => ['required', new Enum(Interval::class)],
        ]);

        $subscription = Subscription::create([
            ...$validated,
            'status' => 'active',
        ]);

        $customer = Customer::findOrFail($validated['customer_id']);
        $plan = Plan::findOrFail($validated['plan_id']);
        $price = $plan->priceFor(Interval::from($validated['interval']), $customer->partner_tier);

        return response()->json([
            'id' => $subscription->id,
            'plan' => $plan->name,
            'interval' => $subscription->interval->value,
            'price' => $price->format(),
            'price_cents' => $price->cents,
        ], 201);
    }
}
