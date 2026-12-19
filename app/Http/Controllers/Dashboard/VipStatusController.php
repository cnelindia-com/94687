<?php

namespace App\Http\Controllers\Dashboard;

use App\Domains\Marketplace\Repositories\ExtensionRepository;
use App\Helpers\Classes\Helper;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class VipStatusController extends Controller
{
    /**
     * Premium-support chat widget, loaded in the background by the panel layout on every page.
     *
     * Rendering it calls the Liquid Labs marketplace API. When that API is slow or unreachable the
     * request used to end in a 500 error page after 30 seconds, and the layout pasted that error page
     * into the screen (dark interface + exception). Now a failed call returns an empty widget instead,
     * and the call is not retried for a few minutes so pages do not keep waiting on it.
     */
    public function intercomPartial(): Response
    {
        if (Cache::has('vip_intercom_partial_failed')) {
            return response('');
        }

        try {
            return response(view('panel.layout.includes.vip-intercom')->render());
        } catch (\Throwable $e) {
            Cache::put('vip_intercom_partial_failed', true, now()->addMinutes(5));
            Log::warning('vip-intercom-partial skipped: ' . $e->getMessage());

            return response('');
        }
    }

    public function adminVipButton(): JsonResponse
    {
        return response()->json([
            'data' => data_get(app(ExtensionRepository::class)->subscription(), 'data'),
        ]);
    }

    public function checkVipStatus(): JsonResponse
    {
        return response()->json([
            'showIntercom' => Helper::showIntercomForVipMembership(),
        ]);
    }
}
