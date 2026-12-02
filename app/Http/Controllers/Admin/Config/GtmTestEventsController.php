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
            [
                'key'         => 'firstimagegeneratebyphotoshoot',
                'label'       => 'First Image: Photoshoot',
                'description' => 'Fires only on a user\'s very first Photoshoot generation.',
                'category'    => 'First Generation',
            ],
            [
                'key'         => 'firstimagegeneratebyvirtualtryon',
                'label'       => 'First Image: Virtual Try-On',
                'description' => 'Fires only on a user\'s very first Virtual Try-On generation.',
                'category'    => 'First Generation',
            ],
            [
                'key'         => 'firstimagegeneratebyfashionplayground',
                'label'       => 'First Image: Fashion PlayGround',
                'description' => 'Fires only on a user\'s very first Fashion PlayGround generation.',
                'category'    => 'First Generation',
            ],
            [
                'key'         => 'firstimagegeneratebychangemodel',
                'label'       => 'First Image: Change Model',
                'description' => 'Fires only on a user\'s very first Change Model generation.',
                'category'    => 'First Generation',
            ],
            [
                'key'         => 'firstvideogeneratebycreatevideo',
                'label'       => 'First Video: Create Video',
                'description' => 'Fires only on a user\'s very first Create Video generation.',
                'category'    => 'First Generation',
            ],
            [
                'key'         => 'firstimagegeneratebymodel',
                'label'       => 'First Image: Model',
                'description' => 'Fires only on a user\'s very first Model generation.',
                'category'    => 'First Generation',
            ],
            [
                'key'         => 'firstimagegeneratebyproduct',
                'label'       => 'First Image: Product',
                'description' => 'Fires only on a user\'s very first Product generation.',
                'category'    => 'First Generation',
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

        // Do NOT queue — the frontend pushes to dataLayer immediately.
        // Queueing + dataLayer.push caused every click to fire the event twice.

        return response()->json([
            'success' => true,
            'message' => "Event <strong>{$eventKey}</strong> fired successfully.",
            'payload' => $payload,
        ]);
    }
}
