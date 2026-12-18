<?php

namespace App\Http\Middleware;

use App\Domain\Settings\CompanySettingsService;
use App\Domain\Settings\CurrencyContextService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    public function __construct(
        private readonly CompanySettingsService $settingsService,
        private readonly CurrencyContextService $currencyContext,
    ) {}

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => $this->settingsService->get('company_name', config('app.name')),
            'company' => fn (): array => $this->settingsService->publicProfile(),
            'visitorCurrency' => fn (): array => $this->currencyContext->resolve($request),
            'auth' => [
                'user' => $user,
                'roles' => fn (): array => $user ? $user->roles()->pluck('slug')->all() : [],
                'permissions' => fn (): array => $user ? $user->permissionSlugs() : [],
            ],
            'flash' => [
                'success' => fn (): mixed => $request->session()->get('success'),
                'error' => fn (): mixed => $request->session()->get('error'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
