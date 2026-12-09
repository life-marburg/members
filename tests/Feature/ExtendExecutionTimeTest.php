<?php

namespace Tests\Feature;

use App\Http\Middleware\ExtendExecutionTime;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Tests\TestCase;

class ExtendExecutionTimeTest extends TestCase
{
    private string $originalLimit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalLimit = ini_get('max_execution_time');
        set_time_limit(30);
    }

    protected function tearDown(): void
    {
        set_time_limit((int) $this->originalLimit);

        parent::tearDown();
    }

    public function test_raises_limit_during_request_and_restores_it_on_terminate(): void
    {
        $middleware = new ExtendExecutionTime;
        $request = Request::create('/download');
        $limitDuringRequest = null;

        $response = $middleware->handle($request, function () use (&$limitDuringRequest): Response {
            $limitDuringRequest = ini_get('max_execution_time');

            return new Response;
        });

        $this->assertSame((string) ExtendExecutionTime::SECONDS, $limitDuringRequest);
        $this->assertSame((string) ExtendExecutionTime::SECONDS, ini_get('max_execution_time'));

        $middleware->terminate($request, $response);

        $this->assertSame('30', ini_get('max_execution_time'));
    }

    public function test_terminate_without_handle_keeps_limit(): void
    {
        (new ExtendExecutionTime)->terminate(Request::create('/download'), new Response);

        $this->assertSame('30', ini_get('max_execution_time'));
    }
}
