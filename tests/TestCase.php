<?php
namespace Tests;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        // Hermetic current site: CurrentSite is process-static, so a test
        // that sets it (e.g. V12 per-site settings) would otherwise leak
        // that site into later tests in the same process, making demo
        // content land on the wrong site_id before any request resolves it.
        \App\Support\CurrentSite::reset();
        // Hermetic DNS for the SSRF guard: Http::fake() tests (Zibal,
        // webhooks, update checker) must not depend on live DNS, whose
        // answer varies by runner/ISP and may be a benchmarking/private
        // address the guard rightly blocks. SSRF assertions that need a
        // specific answer pass their own resolver explicitly.
        config(['arman.security.outbound.resolver'
            => fn (string $host): array => ['93.184.216.34']]);
    }
}
