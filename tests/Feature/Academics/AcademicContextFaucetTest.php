<?php

namespace Tests\Feature\Academics;

use App\Http\Controllers\School\AcademicContextController;
use App\Http\Middleware\ApplyAcademicContext;
use App\Models\AcademicSession;
use App\Support\AcademicContext;
use Illuminate\Http\Request;
use Illuminate\Routing\Route as RoutingRoute;
use Tests\Feature\Timetable\TimetableTestCase;

/**
 * Session-context switcher Phase 1 ("the faucet") — the ApplyAcademicContext
 * middleware + AcademicContextController must:
 *   - be a total no-op when the feature flag is off or no pin is set
 *     (Live mode stays byte-identical to pre-feature behavior),
 *   - set the AcademicContext for a valid same-school pin,
 *   - silently forget stale/foreign/deleted pins,
 *   - auto-unpin when the pin equals the is_current session (rollover heal),
 *   - block writes into closed (locked/archived) pinned sessions while
 *     keeping reads and the switch route itself reachable.
 */
class AcademicContextFaucetTest extends TimetableTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['features.academic_context' => true]);
        // redirect()->back() inside the middleware needs a session on the redirector
        $this->app['redirect']->setSession($this->app['session.store']);
    }

    protected function tearDown(): void
    {
        AcademicContext::reset();
        parent::tearDown();
    }

    // ----------------------------------------------------------- helpers

    private function makeRequest(string $method = 'GET', array $data = []): Request
    {
        $request = Request::create('/school/dashboard', $method, $data);
        $request->setUserResolver(fn () => $this->admin);
        $request->setLaravelSession($this->app['session.store']);

        return $request;
    }

    private function runMiddleware(Request $request)
    {
        return (new ApplyAcademicContext())->handle($request, fn () => response('ok'));
    }

    private function makePastSession(array $overrides = []): AcademicSession
    {
        return AcademicSession::create(array_merge([
            'school_id'  => $this->school->id,
            'name'       => 'Ctx Past ' . uniqid(),
            'is_current' => false,
        ], $overrides));
    }

    // ------------------------------------------------------------- tests

    public function test_no_pin_is_a_total_noop(): void
    {
        $request = $this->makeRequest();
        $response = $this->runMiddleware($request);

        $this->assertSame('ok', $response->getContent());
        $this->assertNull(AcademicContext::getSessionId(), 'Live mode must leave the context untouched');
    }

    public function test_flag_off_ignores_an_existing_pin(): void
    {
        config(['features.academic_context' => false]);
        $past = $this->makePastSession();

        $request = $this->makeRequest();
        $request->session()->put(ApplyAcademicContext::SESSION_KEY, $past->id);

        $response = $this->runMiddleware($request);

        $this->assertSame('ok', $response->getContent());
        $this->assertNull(AcademicContext::getSessionId(), 'Kill switch must make the middleware inert');
    }

    public function test_valid_pin_sets_the_academic_context(): void
    {
        $past = $this->makePastSession();

        $request = $this->makeRequest();
        $request->session()->put(ApplyAcademicContext::SESSION_KEY, $past->id);

        $response = $this->runMiddleware($request);

        $this->assertSame('ok', $response->getContent());
        $this->assertSame($past->id, AcademicContext::getSessionId());
        $this->assertTrue(
            view()->shared('academicContextPinned')?->is($past) ?? false,
            'The pinned session must be view-shared for the banner/switcher'
        );
    }

    public function test_unknown_or_foreign_pin_is_silently_unpinned(): void
    {
        $request = $this->makeRequest();
        $request->session()->put(ApplyAcademicContext::SESSION_KEY, 99999999);

        $response = $this->runMiddleware($request);

        $this->assertSame('ok', $response->getContent());
        $this->assertNull(AcademicContext::getSessionId());
        $this->assertFalse($request->session()->has(ApplyAcademicContext::SESSION_KEY), 'Stale pin must be forgotten');
    }

    public function test_soft_deleted_pin_is_silently_unpinned(): void
    {
        $past = $this->makePastSession();
        $past->delete();

        $request = $this->makeRequest();
        $request->session()->put(ApplyAcademicContext::SESSION_KEY, $past->id);

        $this->runMiddleware($request);

        $this->assertNull(AcademicContext::getSessionId());
        $this->assertFalse($request->session()->has(ApplyAcademicContext::SESSION_KEY));
    }

    public function test_pin_equal_to_current_session_is_auto_unpinned(): void
    {
        $request = $this->makeRequest();
        $request->session()->put(ApplyAcademicContext::SESSION_KEY, $this->sessionId);

        $this->runMiddleware($request);

        $this->assertNull(AcademicContext::getSessionId(), 'Pinning the current session equals Live mode');
        $this->assertFalse($request->session()->has(ApplyAcademicContext::SESSION_KEY), 'Rollover self-heal: pin removed');
    }

    public function test_locked_pinned_session_allows_reads_but_blocks_writes(): void
    {
        $locked = $this->makePastSession(['is_locked' => true]);

        // GET passes and the context is set.
        $get = $this->makeRequest('GET');
        $get->session()->put(ApplyAcademicContext::SESSION_KEY, $locked->id);
        $response = $this->runMiddleware($get);
        $this->assertSame('ok', $response->getContent());
        $this->assertSame($locked->id, AcademicContext::getSessionId());

        AcademicContext::reset();

        // JSON POST is refused with 409 and the context is NOT set.
        $post = $this->makeRequest('POST', ['x' => 1]);
        $post->headers->set('Accept', 'application/json');
        $post->session()->put(ApplyAcademicContext::SESSION_KEY, $locked->id);
        $response = $this->runMiddleware($post);
        $this->assertSame(409, $response->getStatusCode());
        $this->assertNull(AcademicContext::getSessionId(), 'A blocked write must not run with the pinned context');

        // Non-JSON POST redirects back with an error flash.
        $post2 = $this->makeRequest('POST');
        $post2->session()->put(ApplyAcademicContext::SESSION_KEY, $locked->id);
        $response = $this->runMiddleware($post2);
        $this->assertTrue($response->isRedirection());
    }

    public function test_switch_route_stays_reachable_while_pinned_to_a_closed_session(): void
    {
        $locked = $this->makePastSession(['is_locked' => true]);

        $request = $this->makeRequest('POST', ['session_id' => '']);
        $request->session()->put(ApplyAcademicContext::SESSION_KEY, $locked->id);
        $route = (new RoutingRoute(['POST'], 'school/academic-context', []))
            ->name('school.academic-context.switch')
            ->bind($request);
        $request->setRouteResolver(fn () => $route);

        $response = $this->runMiddleware($request);

        $this->assertSame('ok', $response->getContent(), 'The unpin route must never be write-blocked');
    }

    // ------------------------------------------------ controller behavior

    private function callSwitch(array $data)
    {
        $request = Request::create('/school/academic-context', 'POST', $data);
        $request->setUserResolver(fn () => $this->admin);
        $request->setLaravelSession($this->app['session.store']);

        return (new AcademicContextController())->switch($request);
    }

    public function test_switch_stores_a_valid_pin_and_unpins_on_empty(): void
    {
        $past = $this->makePastSession();

        $this->callSwitch(['session_id' => $past->id]);
        $this->assertSame($past->id, $this->app['session.store']->get(ApplyAcademicContext::SESSION_KEY));

        $this->callSwitch(['session_id' => '']);
        $this->assertFalse($this->app['session.store']->has(ApplyAcademicContext::SESSION_KEY));
    }

    public function test_switch_treats_current_session_as_unpin(): void
    {
        $this->callSwitch(['session_id' => $this->sessionId]);
        $this->assertFalse($this->app['session.store']->has(ApplyAcademicContext::SESSION_KEY));
    }

    public function test_switch_rejects_unknown_session_ids(): void
    {
        $this->callSwitch(['session_id' => 99999999]);
        $this->assertFalse($this->app['session.store']->has(ApplyAcademicContext::SESSION_KEY));
    }

    public function test_switch_is_404_when_the_feature_flag_is_off(): void
    {
        config(['features.academic_context' => false]);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $this->callSwitch(['session_id' => '']);
    }
}
