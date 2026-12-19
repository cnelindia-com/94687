<?php

namespace App\Domains\Marketplace\Repositories;

use App\Domains\Marketplace\Repositories\Contracts\ExtensionRepositoryInterface;
use App\Helpers\Classes\Helper;
use App\Models\Extension;
use App\Models\SettingTwo;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RachidLaasri\LaravelInstaller\Repositories\ApplicationStatusRepository;

class ExtensionRepository implements ExtensionRepositoryInterface
{
    private ?array $cachedAllResponse = null;

    public ?array $banners = [];

    public const APP_VERSION = 7.2;

    public const API_URL = 'https://liquidlabs.uk/market/api/';

    public function deleteCoupon(): array
    {
        $response = $this->request(
            'get',
            'cart/coupon' . DIRECTORY_SEPARATOR . $this->domainKey() . '/delete'
        );

        if ($response->successful()) {
            return $response->json();
        }

        return ['status' => 'error', 'message' => trans('An error occurred while applying the coupon.')];
    }

    public function storeCoupon(string $couponCode): array
    {
        $response = $this->request(
            'post',
            'cart/coupon' . DIRECTORY_SEPARATOR . $this->domainKey(),
            [
                'coupon_code' => $couponCode,
            ]
        );

        if ($response->successful()) {
            return $response->json();
        }

        return ['status' => 'error', 'message' => trans('An error occurred while applying the coupon.')];
    }

    public function licensed(array $data): array
    {
        return collect($data)->filter(function ($extension) {
            return $extension['licensed'] && ! Str::contains($extension['slug'], ['only-show']);
        })->toArray();
    }

    public function paidExtensions(): array
    {
        return collect($this->themes())
            ->sortBy('id')
            ->merge($this->extensions())
            ->where('price', '>', 0)->toArray();
    }

    public function banners(): ?array
    {
        if (is_array($this->banners)) {
            return $this->banners ?: [];
        }

        $this->all();

        return $this->banners ?: [];
    }

    public function supportExtensions(): array
    {
        $appVersion = $this->appVersion();

        $response = $this->request('get', 'extension-support/no-version', [
            'is_theme'    => false,
            'is_beta'     => true,
            'app_version' => $appVersion ?: 6.5,
        ]);

        if ($response->ok()) {

            $data = $response->json('data');

            $this->banners = $response->json('banners') ?: [];

            $this->updateExtensionsTable($data);

            return $this->mergedInstalled($data);
        }

        return [];
    }

    public function extensions(): array
    {
        return $this->all();
    }

    public function themes(): array
    {
        return $this->all(true);
    }

    public function all(bool $isTheme = false): array
    {
        // Fetch and cache full data once
        if ($this->cachedAllResponse === null) {
            $appVersion = $this->appVersion();
            $response = null;

            // Same protection as subscription(): this list is fetched while admin pages are built (premium-support
            // modal). If the Liquid Labs API hangs, wait at most 10 s, treat it as an empty list (the branch below
            // already handles a failed answer) and do not retry for 5 minutes, instead of breaking the page.
            if (! Cache::has('marketplace_extensions_unreachable')) {
                try {
                    $response = $this->request('get', 'extension', [
                        'is_theme'    => $isTheme,
                        'is_beta'     => true,
                        'app_version' => $appVersion ?: 6.5,
                    ], null, 10);
                } catch (\Illuminate\Http\Client\ConnectionException $e) {
                    Cache::put('marketplace_extensions_unreachable', true, now()->addMinutes(5));
                    \Illuminate\Support\Facades\Log::warning('Marketplace extension list skipped: ' . $e->getMessage());
                }
            }

            if ($response?->ok()) {
                $data = $response->json('data');
                $this->banners = $response->json('banners') ?: [];

                // Cache full dataset
                $this->cachedAllResponse = $data;

                // Sync with DB
                $this->updateExtensionsTable($data);
            } else {
                $this->cachedAllResponse = [];
                $this->banners = [];
            }
        }

        // Filter cached data by type
        return collect($this->cachedAllResponse)
            ->where('is_theme', $isTheme)
            ->sortBy('id')
            ->toArray();
    }

    public function findId(int $id)
    {
        return collect($this->extensions())->where('id', $id)->first();
    }

    public function findSupport(string $slug): array
    {
        $response = $this->request('get', "extension-support/{$slug}");

        if ($response->ok()) {

            $data = $response->json('data');

            $extension = Extension::query()->firstWhere('slug', $slug);

            return array_merge($data, [
                'only_show'  => Str::contains($data['slug'], ['only-show']),
                'db_version' => $extension?->version,
                'installed'  => (bool) $extension?->installed,
                'upgradable' => $extension?->version !== $data['version'],
            ]);
        }

        return [];
    }

    public function find(string $slug): array
    {
        $response = $this->request('get', "extension/{$slug}");

        if ($response->ok()) {

            $data = $response->json('data');

            $extension = Extension::query()->where('slug', $slug)->firstOrFail();

            return array_merge($data, [
                'only_show'  => Str::contains($extension['slug'], ['only-show']),
                'db_version' => $extension?->version,
                'installed'  => (bool) $extension?->installed,
                'upgradable' => $extension?->version !== $data['version'],
            ]);
        }

        return [];
    }

    public function install(string $slug, string $version)
    {
        return $this->request('post', "extension/{$slug}/install/{$version}");
    }

    public function request(string $method, string $route, array $body = [], $fullUrl = null, ?int $timeout = null)
    {
        $fullUrl = $fullUrl ?? self::API_URL . $route;

        return Http::timeout($timeout ?? 30)->withHeaders([
            'Accept'         => 'application/json',
            'Content-Type'   => 'application/json',
            'x-domain'       => request()?->getHost(),
            'x-domain-key'   => $this->domainKey(),
            'x-license-type' => $this->licenseType(),
            'x-app-key'      => $this->appKey(),
            'x-app-version'  => (string) $this->appVersion(),
        ])->when($method === 'post', function ($http) use ($fullUrl, $body) {
            return $http->post($fullUrl, $body);
        }, function ($http) use ($fullUrl, $body) {
            return $http->get($fullUrl, $body);
        });
    }

    public function check($request, Closure $next)
    {
        $domain = $request->getHost();

        $check = Cache::remember('check_license_domain_' . $domain, 60 * 60 * 24, function () {
            return $this
                ->request('post', 'check')
                ->json('licensed');
        });

        if (! $check) {
            if (Storage::disk('local')->exists('portal')) {
                Storage::disk('local')->delete('portal');
            }

            SettingTwo::getCache()->update(['liquid_license_domain_key' => null]);

            Cache::delete('check_license_domain_' . $domain);

            return redirect()->route('LaravelInstaller::license')->with(['message' => 'License for this domain is invalid. Please contact support.']);
        }

        return $next($request);
    }

    public function mergedInstalled(array $data): array
    {
        $extensions = Extension::getCache(
            static fn () => Extension::query()->get(),
            '_all'
        );

        return collect($data)->map(function ($extension) use ($extensions) {
            $value = $extensions->firstWhere('slug', $extension['slug']);

            return array_merge($extension, [
                'only_show'  => Str::contains($extension['slug'], ['only-show']),
                'db_version' => $value?->version,
                'installed'  => (bool) $value?->installed,
                'upgradable' => $value?->version !== $extension['version'],
            ]);
        })->toArray();
    }

    private function updateExtensionsTable(array $data): void
    {
        $extensionsData = Extension::getCache(
            static fn () => Extension::query()
                ->get(['slug', 'is_theme'])
                ->mapWithKeys(fn ($ext) => [$ext->slug . '|' . (int) $ext->is_theme => true])
                ->toArray(),
            'extensions:data'
        );

        $toInsert = [];

        foreach ($data as $extension) {
            $key = $extension['slug'] . '|' . (int) $extension['is_theme'];
            if (! isset($extensionsData[$key])) {
                $toInsert[] = [
                    'slug'       => $extension['slug'],
                    'is_theme'   => $extension['is_theme'],
                    'version'    => $extension['version'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                $extensionsData[$key] = true;
            }
        }

        if (! empty($toInsert)) {
            Extension::insert($toInsert);
            Extension::forgetCache();
        }
    }

    private function dbExtensionCount(bool $isTheme = false): int
    {
        return Extension::query()
            ->where('is_theme', $isTheme)
            ->count();
    }

    public function appKey()
    {
        return md5(config('app.key'));
    }

    public function licenseType()
    {
        return app(ApplicationStatusRepository::class)->getVariable('liquid_license_type') ?: Helper::settingTwo('liquid_license_type');
    }

    public function domainKey()
    {
        return app(ApplicationStatusRepository::class)->getVariable('liquid_license_domain_key') ?: Helper::settingTwo('liquid_license_domain_key');
    }

    public function subscription()
    {
        // This runs while admin pages are built (VIP check + premium-support modal) and in the background
        // widget. When the Liquid Labs API hangs, the call used to wait 30 s and then break the page with a
        // 500 error. Now it waits at most 10 s, and a failed call returns an empty answer (not VIP, no
        // payment link) instead of an error. It is not retried for 5 minutes, so pages do not keep waiting.
        if (! Cache::has('marketplace_subscription_unreachable')) {
            try {
                return $this->request('get', 'subscription', [], null, 10);
            } catch (\Illuminate\Http\Client\ConnectionException $e) {
                Cache::put('marketplace_subscription_unreachable', true, now()->addMinutes(5));
                \Illuminate\Support\Facades\Log::warning('Marketplace subscription check skipped: ' . $e->getMessage());
            }
        }

        return new \Illuminate\Http\Client\Response(
            new \GuzzleHttp\Psr7\Response(503, ['Content-Type' => 'application/json'], '{"data":null}')
        );
    }

    public function subscriptionPayment()
    {
        $payment = Cache::get('subscription_payment');

        if ($payment !== null) {
            return $payment;
        }

        $response = $this->subscription();
        $payment = $response->json('payment') ?: '';

        // Only remember a real answer; a failed call must not be cached for 24 hours.
        if ($response->successful()) {
            Cache::put('subscription_payment', $payment, 60 * 60 * 24);
        }

        return $payment;
    }

    public function appVersion(): bool|string|int
    {
        $file = base_path('version.txt');

        if (file_exists($file)) {
            return trim(file_get_contents($file));
        }

        return self::APP_VERSION;
    }

    public function cart(): ?array
    {
        $response = $this->request('get', 'cart' . DIRECTORY_SEPARATOR . $this->domainKey());

        if ($response->successful()) {

            return $response->json();
        }

        return [];
    }

    public function findBySlugInDb(string $slug): Model|Builder|null
    {
        return Extension::query()->where('slug', $slug)->firstOrFail();
    }

    public function blacklist(): bool
    {
        return $this
            ->request('post', 'blacklist')
            ->json('blacklist');
    }
}
