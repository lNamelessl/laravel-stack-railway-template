<?php

namespace Tests\Feature;

use App\Http\Middleware\RestoreVisitorAddress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RestoreVisitorAddressTest extends TestCase
{
    use RefreshDatabase;

    /** The proxy trust that bootstrap/app.php configures for the web request. */
    private function throughMiddleware(Request $request): Request
    {
        Request::setTrustedProxies(['100.64.0.0/10'], Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_HOST | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PROTO);

        (new RestoreVisitorAddress)->handle($request, fn () => response('ok'));

        return $request;
    }

    public function test_visitor_address_from_a_trusted_proxy_is_used(): void
    {
        $request = $this->throughMiddleware(Request::create('/dashboard', 'GET', server: [
            'REMOTE_ADDR' => '100.64.0.9',           // Railway's private network
            'HTTP_X_FORWARDED_FOR' => '203.0.113.7, 152.233.29.5',
            'HTTP_X_REAL_IP' => '203.0.113.7',
        ]));

        $this->assertSame('203.0.113.7', $request->ip());
    }

    public function test_real_ip_header_from_an_untrusted_caller_is_ignored(): void
    {
        $request = $this->throughMiddleware(Request::create('/dashboard', 'GET', server: [
            'REMOTE_ADDR' => '198.51.100.4',         // not a proxy this application trusts
            'HTTP_X_FORWARDED_FOR' => '203.0.113.7, 152.233.29.5',
            'HTTP_X_REAL_IP' => '203.0.113.7',
        ]));

        $this->assertSame('198.51.100.4', $request->ip());
    }

    public function test_invalid_real_ip_value_is_ignored(): void
    {
        $request = $this->throughMiddleware(Request::create('/dashboard', 'GET', server: [
            'REMOTE_ADDR' => '100.64.0.9',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.7',
            'HTTP_X_REAL_IP' => 'not-an-address',
        ]));

        $this->assertSame('203.0.113.7', $request->ip());
    }

    public function test_private_network_call_without_forwarding_headers_keeps_its_own_address(): void
    {
        $request = $this->throughMiddleware(Request::create('/up', 'GET', server: ['REMOTE_ADDR' => '100.64.0.20']));

        $this->assertSame('100.64.0.20', $request->ip());
    }

    public function test_registered_request_pipeline_reports_the_visitor(): void
    {
        Route::get('/__visitor-address', fn (Request $request) => ['ip' => $request->ip()]);

        $this->getJson('/__visitor-address', [
            'REMOTE_ADDR' => '100.64.0.9',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.7, 152.233.29.5',
            'HTTP_X_REAL_IP' => '203.0.113.7',
        ])->assertExactJson(['ip' => '203.0.113.7']);
    }
}
