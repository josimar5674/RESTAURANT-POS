<?php

namespace App\Http\Controllers;

use App\Models\CheckoutAccount;
use App\Models\FiscalConfiguration;
use App\Services\CheckoutDiscountService;
use App\Services\TableCheckoutService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PreAccountController extends Controller
{
    public function show(int $tableId, TableCheckoutService $checkoutService)
    {
        $configuration = FiscalConfiguration::query()->first();

        if (!$configuration || !$configuration->precuenta_habilitada) {
            return response()->json([
                'message' => 'La generación de precuentas está deshabilitada.',
            ], 403);
        }

        return response()->json([
            'checkout' => $checkoutService->getPreAccountCheckout($tableId),
            'account' => $checkoutService->getOpenAccountForTable($tableId),
            'business' => [
                'nombre_negocio' => $configuration->nombre_negocio,
                'razon_social' => $configuration->razon_social,
                'rtn' => $configuration->rtn,
                'direccion' => $configuration->direccion,
                'telefono' => $configuration->telefono,
                'correo' => $configuration->correo,
                'logo_url' => $configuration->logo
                    ? '/storage/' . ltrim($configuration->logo, '/')
                    : null,
                'propina_sugerida' => (float) $configuration->propina_sugerida,
            ],
        ]);
    }

    public function applyDiscount(
        Request $request,
        int $tableId,
        TableCheckoutService $checkoutService,
        CheckoutDiscountService $discountService
    ) {
        $configuration = FiscalConfiguration::query()->first();
        if (!$configuration || !$configuration->precuenta_habilitada) {
            return response()->json([
                'message' => 'La generación de precuentas está deshabilitada.',
            ], 403);
        }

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

        $checkoutService->clearEmptyTableAccounts($tableId);
        $account = $checkoutService->getOpenAccountForTable($tableId);
        if ($account && $account->name !== 'Cuenta de mesa') {
            return response()->json([
                'message' => 'Esta mesa ya tiene una cuenta separada abierta. Aplica el descuento desde esa cuenta.',
            ], 422);
        }
        $account ??= $checkoutService->createAccount($tableId, $request->user()?->id);

        $updated = $discountService->apply($account, $data, $request->user()?->id);

        return response()->json([
            'message' => 'Descuento aplicado a la precuenta.',
            'account' => $updated,
            'checkout' => $checkoutService->getPreAccountCheckout($tableId),
        ]);
    }
}
