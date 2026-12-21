<?php

namespace App\Http\Controllers\Delivery;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class DeliveryPageController extends Controller
{
    public function tracking(): View
    {
        return view('pages.delivery.tracking.index');
    }

    public function requestDetails(int $deliveryRequest): View
    {
        return view('pages.delivery.requests.show', [
            'deliveryRequestId' => $deliveryRequest,
        ]);
    }

    public function deliveryDetails(int $delivery): View
    {
        return view('pages.delivery.deliveries.show', [
            'deliveryId' => $delivery,
        ]);
    }

    public function profile(): View
    {
        return view('pages.delivery.profile.show');
    }

    public function editProfile(): View
    {
        return view('pages.delivery.profile.edit');
    }

    public function reviews(): View
    {
        return view('pages.delivery.reviews.index');
    }

    public function notifications(): View
    {
        return view('pages.delivery.notifications.index');
    }

    public function support(): View
    {
        return view('pages.delivery.support.index');
    }
}
