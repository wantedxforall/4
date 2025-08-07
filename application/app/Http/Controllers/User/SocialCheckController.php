<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\SocialCheck;
use App\Services\ApifyService;
use Illuminate\Http\Request;

class SocialCheckController extends Controller
{
    public function start(Request $request)
    {
        $request->validate([
            'service_id' => 'required|integer|exists:services,id',
        ]);

        $service = Service::findOrFail($request->service_id);
        $user    = auth()->user();

        $username = $this->parseUsername($service->link);
        $count = (new ApifyService())->getFollowers($service->platform, $username) ?? 0;

        $check = SocialCheck::create([
            'service_id' => $service->id,
            'user_id' => $user->id,
            'followers_before' => $count,
            'status' => 'pending',
        ]);

        return response()->json(['followers' => $count, 'check_id' => $check->id]);
    }

    protected function parseUsername(string $url): string
    {
        $parts = parse_url($url);
        $path = $parts['path'] ?? '';
        $segments = array_values(array_filter(explode('/', $path)));
        return $segments[0] ?? $url;
    }
}