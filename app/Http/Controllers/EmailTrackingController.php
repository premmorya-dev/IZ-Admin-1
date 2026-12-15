<?php

namespace App\Http\Controllers;

use App\Models\EmailSequence;
use App\Models\User;
use App\Services\LifecycleService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class EmailTrackingController extends Controller
{
    /** GET /e/o/{token}.gif  (open pixel) */
    public function open(string $token)
    {
        EmailSequence::where('token', $token)->update([
            'open_count' => DB::raw('open_count + 1'),
            'opened_at'  => DB::raw('COALESCE(opened_at, NOW())'),
        ]);

        return response(
            base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'),
            200,
            [
                'Content-Type'  => 'image/gif',
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            ]
        );
    }

    /** GET /e/c/{token}?u=<url>  (click redirect) */
    public function click(Request $request, string $token)
    {
        $url  = (string) $request->query('u');
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        // Prevent open-redirect abuse: only our own hosts.
        abort_unless(
            in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)
            && in_array($host, LifecycleService::allowedHosts(), true),
            404
        );

        EmailSequence::where('token', $token)->update([
            'click_count' => DB::raw('click_count + 1'),
            'clicked_at'  => DB::raw('COALESCE(clicked_at, NOW())'),
        ]);

        return redirect()->away($url);
    }

    /** GET (link in email) or POST (one-click header) /e/unsubscribe/{user}  - signed URL */
    public function unsubscribe(Request $request, int $user)
    {
        User::where('user_id', $user)
            ->whereNull('email_unsubscribed_at')
            ->update(['email_unsubscribed_at' => now()]);

        EmailSequence::where('user_id', $user)
            ->where('status', EmailSequence::STATUS_PENDING)
            ->update(['status' => EmailSequence::STATUS_SKIPPED, 'error' => 'Unsubscribed']);

        if ($request->isMethod('post')) {
            return response('', 200);
        }

        return view('emails.onboarding.unsubscribed');
    }
}
