<?php

namespace App\Http\Middleware;

use App\Enums\ProductCondition;
use App\Enums\ProductType;
use App\Models\Product;
use App\Models\Set;
use App\Models\Tcg;
use Illuminate\Http\Request;
use Inertia\Inertia;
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
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
                'can' => [
                    'viewProducts' => (bool) $request->user()?->can('viewAny', Product::class),
                    'viewSets' => (bool) $request->user()?->can('viewAny', Set::class),
                    'viewTcgs' => (bool) $request->user()?->can('viewAny', Tcg::class),
                ],
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'enums' => [
                'productTypes' => Inertia::once(
                    fn () => collect(ProductType::cases())->map(fn ($case) => [
                        'value' => $case->value,
                        'label' => $case->label(),
                    ])
                ),
                'productConditions' => Inertia::once(
                    fn () => collect(ProductCondition::cases())->map(fn ($case) => [
                        'value' => $case->value,
                        'label' => $case->label(),
                    ])
                ),
            ],
        ];
    }
}
