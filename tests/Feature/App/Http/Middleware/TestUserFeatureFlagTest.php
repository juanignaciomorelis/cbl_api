<?php

namespace App\Http\Middleware;

use App\Models\Usuario;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Http\Request;
use Tests\TestCase;

class TestUserFeatureFlagTest extends TestCase
{

    public function testHandleWithAuthenticatedContabiliumUser()
    {
        $user = $this->mock(Usuario::class);
        $user->shouldReceive('isContabiliumUser')->andReturn(true);

        JWTAuth::shouldReceive('user')->andReturn($user);
        $request = Request::create('/receipt', 'POST');
        $middleware = new TestUserFeatureFlag;

        $response = $middleware->handle($request, function ($request) {
            return response('OK', 200);
        });

        $this->assertEquals(200, $response->status());
    }

    public function testHandleWithUnauthenticatedUser()
    {
        JWTAuth::shouldReceive('user')->andReturn(null);
        $request = Request::create('/receipt', 'POST');
        $middleware = new TestUserFeatureFlag;

        $response = $middleware->handle($request, function ($request) {
            return response('OK', 200);
        });

        $this->assertEquals(401, $response->status());
    }

    public function testHandleWithNonContabiliumUser()
    {
        $user = $this->mock(Usuario::class);
        $user->shouldReceive('isContabiliumUser')->andReturn(false);

        JWTAuth::shouldReceive('user')->andReturn($user);
        $request = Request::create('/receipt', 'POST');
        $middleware = new TestUserFeatureFlag;

        $response = $middleware->handle($request, function ($request) {
            return response('OK', 200);
        });

        $this->assertEquals(401, $response->status());
    }
}