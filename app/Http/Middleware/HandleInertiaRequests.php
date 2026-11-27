<?php

namespace App\Http\Middleware;

use App\Services\GeminiClient;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'geminiConfigured' => fn () => app(GeminiClient::class)->isConfigured(),
            'geminiModel' => fn () => config('services.gemini.model', 'gemini-3.1-flash-lite'),
        ];
    }
}
