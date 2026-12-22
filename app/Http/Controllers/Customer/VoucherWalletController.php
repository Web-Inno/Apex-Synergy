<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\Campaigns\VoucherClaimService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class VoucherWalletController extends Controller
{
    public function __construct(private readonly VoucherClaimService $claimService) {}

    public function index(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.customers.vouchers.index');
        }

        $wallet = $this->claimService->walletForCustomer($request->user());

        $summary = [
            'total' => count($wallet),
            'available' => count(array_filter($wallet, fn (array $item) => $item['wallet_status'] === VoucherClaimService::WALLET_AVAILABLE)),
            'reserved' => count(array_filter($wallet, fn (array $item) => $item['wallet_status'] === VoucherClaimService::WALLET_RESERVED)),
            'used' => count(array_filter($wallet, fn (array $item) => $item['wallet_status'] === VoucherClaimService::WALLET_USED)),
            'expired' => count(array_filter($wallet, fn (array $item) => $item['wallet_status'] === VoucherClaimService::WALLET_EXPIRED)),
            'unavailable' => count(array_filter($wallet, fn (array $item) => $item['wallet_status'] === VoucherClaimService::WALLET_UNAVAILABLE)),
        ];

        return response()->json([
            'data' => $wallet,
            'summary' => $summary,
        ]);
    }

    public function claim(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
        ]);

        try {
            $claim = $this->claimService->claim($validated['code'], $request->user(), $request->ip());
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => "Voucher {$claim->voucher->code} claimed and added to your wallet.",
            'data' => $claim,
        ], 201);
    }
}
