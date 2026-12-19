<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Cookie;

/** Display credentials are independent of users, roles and admin sessions. */
class SignageDeviceController extends Controller
{
    private const COOKIE = 'kuka_signage_device';
    private const HEADERS = ['Cache-Control' => 'private, no-store, max-age=0', 'X-Robots-Tag' => 'noindex, nofollow', 'Referrer-Policy' => 'no-referrer'];

    public function page()
    {
        return response()->view('signage.device')->withHeaders(self::HEADERS);
    }

    private function summary(object $device): array
    {
        return ['id' => $device->id, 'name' => $device->name, 'version' => (int) $device->version,
            'settings' => json_decode($device->settings, true, 512, JSON_THROW_ON_ERROR),
            'paired' => $device->paired_at !== null, 'revoked' => $device->revoked_at !== null,
            'pairingExpiresAt' => $device->pairing_expires_at, 'expiresAt' => $device->token_expires_at];
    }

    public function index()
    {
        return response()->json(['devices' => DB::table('signage_devices')->orderBy('created_at')->orderBy('id')->get()->map(fn ($d) => $this->summary($d))])->withHeaders(self::HEADERS);
    }

    public function create(Request $request)
    {
        $values = $request->validate(['name' => ['required', 'string', 'max:80']]);
        // 64 random bits; one use; ten minutes; never part of a URL or a stored plaintext value.
        $code = strtoupper(bin2hex(random_bytes(8)));
        $id = (string) Str::uuid();
        DB::table('signage_devices')->insert(['id' => $id, 'name' => $values['name'],
            'pairing_hash' => hash('sha256', $code), 'pairing_expires_at' => now()->addMinutes(10),
            'settings' => json_encode(['scenes' => [], 'seconds' => 30, 'enabled' => false]),
            'version' => 1, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['device' => $this->summary(DB::table('signage_devices')->find($id)), 'pairingCode' => $code], 201)->withHeaders(self::HEADERS);
    }

    public function save(Request $request, string $device)
    {
        $v = $request->validate(['version' => ['required', 'integer', 'min:1'], 'enabled' => ['required', 'boolean'],
            'seconds' => ['required', 'integer', 'between:10,300'], 'scenes' => ['present', 'array', 'max:12'],
            'scenes.*' => ['array:category,locale'],
            'scenes.*.category' => ['required', Rule::in(['general', 'business', 'sales'])],
            'scenes.*.locale' => ['required', Rule::in(['ja', 'en', 'zh', 'ko'])]]);
        abort_if($v['enabled'] && ! count($v['scenes']), 422, 'Select at least one screen.');
        $keys = array_map(fn ($s) => $s['category'].':'.$s['locale'], $v['scenes']);
        abort_if(count($keys) !== count(array_unique($keys)), 422, 'Duplicate screen.');
        $row = DB::table('signage_devices')->where('id', $device)->whereNull('revoked_at')->first();
        abort_unless($row, 404);
        $settings = ['enabled' => (bool) $v['enabled'], 'seconds' => (int) $v['seconds'], 'scenes' => $v['scenes']];
        $changed = DB::table('signage_devices')->where('id', $device)->where('version', $v['version'])->whereNull('revoked_at')
            ->update(['settings' => json_encode($settings), 'version' => $v['version'] + 1, 'updated_at' => now()]);
        abort_unless($changed === 1, 409, 'Settings changed elsewhere. Reload the device settings.');
        return response()->json(['device' => $this->summary(DB::table('signage_devices')->find($device))])->withHeaders(self::HEADERS);
    }

    public function revoke(string $device)
    {
        $changed = DB::table('signage_devices')->where('id', $device)->whereNull('revoked_at')
            ->update(['revoked_at' => now(), 'token_hash' => null, 'pairing_hash' => null, 'updated_at' => now()]);
        abort_unless($changed === 1, 404);
        return response()->json(['revoked' => true])->withHeaders(self::HEADERS);
    }

    public function pair(Request $request)
    {
        abort_unless($request->isSecure() || app()->environment(['local', 'testing']), 426);
        $v = $request->validate(['code' => ['required', 'string', 'regex:/^[A-Fa-f0-9]{16}$/']]);
        $hash = hash('sha256', strtoupper($v['code']));
        $token = bin2hex(random_bytes(32));
        $expires = now()->addDays(365);
        // Atomic compare-and-consume: concurrent or repeated claims cannot both succeed.
        $changed = DB::table('signage_devices')->where('pairing_hash', $hash)->where('pairing_expires_at', '>', now())
            ->whereNull('revoked_at')->whereNull('token_hash')->update(['pairing_hash' => null, 'pairing_expires_at' => null,
                'token_hash' => hash('sha256', $token), 'token_expires_at' => $expires, 'paired_at' => now(), 'updated_at' => now()]);
        abort_unless($changed === 1, 422, 'Invalid or expired pairing code.');
        $cookie = Cookie::create(self::COOKIE, $token)->withExpires($expires)->withPath('/signage/device')
            ->withSecure(! app()->environment(['local', 'testing']) || $request->isSecure())->withHttpOnly(true)->withSameSite('strict');
        return response()->json(['paired' => true])->withHeaders(self::HEADERS)->withCookie($cookie);
    }

    private function authorizedDevice(Request $request): object
    {
        $token = $request->cookie(self::COOKIE);
        abort_unless(is_string($token) && preg_match('/^[a-f0-9]{64}$/', $token), 401);
        $device = DB::table('signage_devices')->where('token_hash', hash('sha256', $token))
            ->whereNull('revoked_at')->where('token_expires_at', '>', now())->first();
        abort_unless($device, 401);
        return $device;
    }

    public function state(Request $request)
    {
        return response()->json(['device' => $this->summary($this->authorizedDevice($request))])->withHeaders(self::HEADERS);
    }

    public function prices(Request $request, SignagePriceController $prices, \App\Support\PublicSite\Feeds\PriceFeed $feed)
    {
        $this->authorizedDevice($request);
        return $prices->data($feed)->withHeaders(self::HEADERS);
    }
}
