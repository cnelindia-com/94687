<?php

namespace App\Http\Controllers\Admin\Config;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Analytics\GoogleTagManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GtmTestEventsController extends Controller
{
    /**
     * All event types that can be manually triggered for testing.
     */
    private static function eventList(): array
    {
        return [
            [
                'key'         => 'signup_completed',
                'label'       => 'Signup Completed',
                'description' => 'Fires when a new user registers.',
                'category'    => 'User',
            ],
            [
                'key'         => 'trial_started',
                'label'       => 'Trial Started',
                'description' => 'Fires when a user starts a free trial.',
                'category'    => 'Subscription',
            ],
            [
                'key'         => 'subscription_purchased',
                'label'       => 'Subscription Purchased',
                'description' => 'Fires on first successful subscription payment.',
                'category'    => 'Subscription',
            ],
            [
                'key'         => 'subscription_upgraded',
                'label'       => 'Subscription Upgraded',
                'description' => 'Fires when an existing subscriber upgrades their plan.',
                'category'    => 'Subscription',
            ],
            [
                'key'         => 'subscription_cancelled',
                'label'       => 'Subscription Cancelled',
                'description' => 'Fires when a subscription is cancelled.',
                'category'    => 'Subscription',
            ],
            [
                'key'         => 'credit_pack_purchased',
                'label'       => 'Credit Pack Purchased',
                'description' => 'Fires when a one-time credit pack is bought.',
                'category'    => 'Purchase',
            ],
            [
                'key'         => 'creditsused',
                'label'       => 'Credits Used',
                'description' => 'Fires when a user uses credits for generation.',
                'category'    => 'Usage',
            ],
            [
                'key'         => 'imagegeneratebyphotoshoot',
                'label'       => 'Image: Photoshoot',
                'description' => 'Fires when an image is generated via Photoshoot.',
                'category'    => 'Generation',
            ],
            [
                'key'         => 'imagegeneratebyvirtualtryon',
                'label'       => 'Image: Virtual Try-On',
                'description' => 'Fires when an image is generated via Virtual Try-On.',
                'category'    => 'Generation',
            ],
            [
                'key'         => 'imagegeneratebyfashionplayground',
                'label'       => 'Image: Fashion PlayGround',
                'description' => 'Fires when an image is generated via Fashion PlayGround.',
                'category'    => 'Generation',
            ],
            [
                'key'         => 'imagegeneratebychangemodel',
                'label'       => 'Image: Change Model',
                'description' => 'Fires when an image is generated via Change Model.',
                'category'    => 'Generation',
            ],
            [
                'key'         => 'videogeneratebycreatevideo',
                'label'       => 'Video: Create Video',
                'description' => 'Fires when a video is generated via Create Video.',
                'category'    => 'Generation',
            ],
        ];
    }

    public function index(): View
    {
        $events  = self::eventList();
        $enabled = GoogleTagManager::enabled();

        return view('fashion-studio::admin.gtm-events', compact('events', 'enabled'));
    }

    public function fire(Request $request): JsonResponse
    {
        $request->validate([
            'event' => 'required|string',
        ]);

        $eventKey = $request->input('event');
        $validKeys = array_column(self::eventList(), 'key');

        if (! in_array($eventKey, $validKeys, true)) {
            return response()->json(['success' => false, 'message' => 'Unknown event.'], 422);
        }

        $user = auth()->user();

        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Not authenticated.'], 401);
        }

        $payload = [
            'event'       => $eventKey,
            'user_id'     => $user->id,
            'user_name'   => trim((string) ($user->name ?? '')),
            'email'       => $user->email,
            'test'        => true,
            'amount'      => 9.99,
            'currency'    => 'USD',
            'plan_name'   => 'Test Plan',
            'plan_id'     => 0,
            'transaction_id' => 'TEST-' . strtoupper(substr(md5((string) now()), 0, 8)),
            'credits'     => 10,
            'item'        => 'Test',
            'source_label' => 'Manual test trigger from admin',
            'action'      => 'Manual test trigger',
        ];

        // Queue for the user's next page load (picked up by the frontend GTM poller).
        GoogleTagManager::queue($eventKey, $payload, $user->id);

        return response()->json([
            'success' => true,
            'message' => "Event <strong>{$eventKey}</strong> queued successfully.",
            'payload' => $payload,
        ]);
    }
}
