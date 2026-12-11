<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Controllers;

use App\Domain\Gateway\Jobs\RecordGatewayClick;
use App\Domain\Gateway\Models\Domain;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;

class GatewayController extends Controller
{
    public function __invoke(Request $request, string $slug): RedirectResponse
    {
        $cacheKey = "route:slug:{$slug}";
        $destinationUrl = Redis::get($cacheKey);

        if (!$destinationUrl) {
            $domain = Domain::where('slug', $slug)
                ->where('is_active', true)
                ->first();

            if (!$domain || empty($domain->redirect_url)) {
                abort(404);
            }

            $destinationUrl = $domain->redirect_url;
            Redis::setex($cacheKey, 3600, $destinationUrl);
        }

        $payload = [
            'slug' => $slug,
            'ip' => $request->ip(),
            'ua' => $request->userAgent() ?? '',
            'accept_language' => $request->header('accept-language', ''),
            'referer' => $request->header('referer'),
            'destination_url' => $destinationUrl,
        ];

        RecordGatewayClick::dispatchSync($payload);

        return redirect()->to($destinationUrl, 302);
    }
}
