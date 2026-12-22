<?php

namespace App\Http\Controllers\Delivery;

use App\Http\Controllers\Controller;
use App\Models\Settlement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Services\AuditLogService;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RiderPayoutController extends Controller
{
    public function __construct(private readonly AuditLogService $audit) {}
    public function details(Request $request): JsonResponse
    {
        $profile = $request->user()->deliveryPartnerProfile;
        abort_if(! $profile, 404, 'Delivery partner profile not found.');

        return response()->json(['data' => [
            'payout_method' => $profile->payout_method,
            'payout_details' => $profile->payout_details,
            'payout_qr_available' => $profile->payout_qr_path !== null,
        ]]);
    }

    public function updateDetails(Request $request): JsonResponse|RedirectResponse
    {
        $profile = $request->user()->deliveryPartnerProfile;
        abort_if(! $profile, 404, 'Delivery partner profile not found.');
        $data = $request->validate([
            'payout_method' => ['required', 'string', Rule::in(['bank_transfer', 'mobile_wallet', 'cash'])],
            'payout_details' => ['required', 'string', 'max:2000'],
            'payout_qr' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
        ]);
        unset($data['payout_qr']);
        $oldMethod = $profile->payout_method;
        $oldQrPath = $profile->payout_qr_path;
        $newQrPath = $request->file('payout_qr')?->store('rider-payout-qr/'.$profile->id, 'local');
        if ($newQrPath) $data['payout_qr_path'] = $newQrPath;
        $profile->forceFill($data)->save();
        if ($newQrPath && $oldQrPath) Storage::disk('local')->delete($oldQrPath);
        $this->audit->record($request, 'rider.payout_details_updated', 'rider_payouts', $profile, ['payout_method' => $oldMethod], ['payout_method' => $profile->payout_method, 'payout_qr_uploaded' => (bool) $newQrPath]);

        if (! $request->expectsJson()) {
            return redirect()->route('rider.profile.show')->with('status', 'payout-details-updated');
        }

        return response()->json(['data' => ['payout_method' => $profile->payout_method, 'payout_details' => $profile->payout_details, 'payout_qr_available' => $profile->payout_qr_path !== null]]);
    }

    public function qr(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $profile = $request->user()->deliveryPartnerProfile;
        abort_unless($profile?->payout_qr_path && Storage::disk('local')->exists($profile->payout_qr_path), 404);
        return Storage::disk('local')->response($profile->payout_qr_path, 'payout-qr', ['Cache-Control' => 'private, no-store'], 'inline');
    }

    public function history(Request $request): JsonResponse
    {
        $profile = $request->user()->deliveryPartnerProfile;
        abort_if(! $profile, 404, 'Delivery partner profile not found.');
        $items = Settlement::query()->where('delivery_partner_id', $profile->id)
            ->where('settlement_type', Settlement::TYPE_BIKER_PAYOUT)->latest('period_end')->latest('id')->paginate(20)
            ->through(fn (Settlement $item) => [
                'id' => $item->id, 'amount' => $item->amount, 'status' => $item->status,
                'reference' => $item->reference, 'period_start' => $item->period_start,
                'period_end' => $item->period_end, 'processed_at' => $item->processed_at,
                'receipt_available' => $item->status === Settlement::STATUS_PROCESSED && $item->receipt_path !== null,
            ]);

        return response()->json(['data' => $items]);
    }

    public function receipt(Request $request, Settlement $settlement): StreamedResponse
    {
        abort_unless($settlement->delivery_partner_id === $request->user()->deliveryPartnerProfile?->id
            && $settlement->settlement_type === Settlement::TYPE_BIKER_PAYOUT
            && $settlement->status === Settlement::STATUS_PROCESSED
            && $settlement->receipt_path, 404);
        abort_unless(Storage::disk('local')->exists($settlement->receipt_path), 404);

        return Storage::disk('local')->download($settlement->receipt_path, $settlement->receipt_original_name ?: 'payout-receipt');
    }
}
