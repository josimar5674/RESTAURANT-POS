<?php

namespace App\Http\Controllers;

use App\Models\CheckoutAccount;
use App\Models\CheckoutAccountDiscount;
use App\Models\Discount;
use App\Services\CheckoutDiscountService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DiscountController extends Controller
{
    public function index()
    {
        return view('discounts.index', ['discounts' => Discount::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        Discount::create($this->validated($request));
        return redirect()->route('discounts.index')->with('success', 'Descuento creado correctamente.');
    }

    public function update(Request $request, Discount $discount)
    {
        $discount->update($this->validated($request, $discount));
        return redirect()->route('discounts.index')->with('success', 'Descuento actualizado correctamente.');
    }

    public function destroy(Discount $discount)
    {
        $discount->delete();
        return redirect()->route('discounts.index')->with('success', 'Descuento eliminado correctamente.');
    }

    private function validated(Request $request, ?Discount $discount = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('discounts', 'name')->ignore($discount?->id)],
            'type' => ['required', Rule::in(['percentage', 'fixed'])],
            'value' => ['required', 'numeric', 'gt:0', $request->input('type') === 'percentage' ? 'max:100' : 'max:1000000'],
            'active' => ['nullable', 'boolean'],
        ]) + ['active' => $request->boolean('active')];
    }

    public function active()
    {
        return response()->json(['discounts' => Discount::query()->where('active', true)->orderBy('name')->get(['id', 'name', 'type', 'value'])]);
    }

    public function apply(Request $request, int $accountId, CheckoutDiscountService $service)
    {
        $data = $request->validate([
            'discount_id' => ['nullable', 'required_without:custom_type', 'integer', Rule::exists('discounts', 'id')->where('active', true)],
            'custom_name' => ['required_without:discount_id', 'nullable', 'string', 'max:120'],
            'custom_type' => ['required_without:discount_id', 'nullable', Rule::in(['percentage', 'fixed'])],
            'custom_value' => ['required_without:discount_id', 'nullable', 'numeric', 'gt:0', 'max:1000000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.order_item_id' => ['required', 'integer', 'distinct', 'exists:order_items,id'],
            'items.*.total_portions' => ['required', 'numeric', 'gt:0'],
            'items.*.eligible_portions' => ['required', 'numeric', 'gt:0'],
        ]);
        if (($data['custom_type'] ?? null) === 'percentage' && (float) $data['custom_value'] > 100) {
            return response()->json(['message' => 'El descuento porcentual no puede superar 100%.'], 422);
        }

        $account = CheckoutAccount::query()->findOrFail($accountId);
        return response()->json([
            'message' => 'Descuento aplicado correctamente.',
            'account' => $service->apply($account, $data, $request->user()?->id),
        ]);
    }

    public function remove(int $accountId, int $applicationId, CheckoutDiscountService $service)
    {
        $account = CheckoutAccount::query()->findOrFail($accountId);
        $application = CheckoutAccountDiscount::query()->findOrFail($applicationId);
        return response()->json([
            'message' => 'Descuento eliminado correctamente.',
            'account' => $service->remove($account, $application),
        ]);
    }

    public function replace(Request $request, int $accountId, int $applicationId, CheckoutDiscountService $service)
    {
        $data = $request->validate([
            'discount_id' => ['nullable', 'required_without:custom_type', 'integer', Rule::exists('discounts', 'id')->where('active', true)],
            'custom_name' => ['required_without:discount_id', 'nullable', 'string', 'max:120'],
            'custom_type' => ['required_without:discount_id', 'nullable', Rule::in(['percentage', 'fixed'])],
            'custom_value' => ['required_without:discount_id', 'nullable', 'numeric', 'gt:0', 'max:1000000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.order_item_id' => ['required', 'integer', 'distinct', 'exists:order_items,id'],
            'items.*.total_portions' => ['required', 'numeric', 'gt:0'],
            'items.*.eligible_portions' => ['required', 'numeric', 'gt:0'],
        ]);
        if (($data['custom_type'] ?? null) === 'percentage' && (float) $data['custom_value'] > 100) {
            return response()->json(['message' => 'El descuento porcentual no puede superar 100%.'], 422);
        }

        $account = CheckoutAccount::query()->findOrFail($accountId);
        $application = CheckoutAccountDiscount::query()->findOrFail($applicationId);

        return response()->json([
            'message' => 'Descuento actualizado correctamente.',
            'account' => $service->replace($account, $application, $data, $request->user()?->id),
        ]);
    }
}
