<?php

declare(strict_types=1);

use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Route;
use Moox\FrontendAuth\Http\Middleware\FrontendAuthMiddleware;

beforeEach(function (): void {
    config()->set('moox-frontend-auth.enabled', true);
    config()->set('moox-frontend-auth.redirect_after_login', '/');
    config()->set('moox-frontend-auth.except', [
        'hosts' => [],
        'paths' => [],
        'route_names' => [],
    ]);
});

it('redirects to Filament login when enabled', function () {
    $uri = '/__moox_frontend_auth_protected_enabled';

    Route::middleware(['web'])->get($uri, function () {
        return response('ok', 200);
    });

    $response = $this->get($uri);

    $response->assertRedirect(route('filament.admin.auth.login'));
    expect(session('url.intended'))->toBe('/');
});

it('does not redirect when disabled', function () {
    config()->set('moox-frontend-auth.enabled', false);

    $uri = '/__moox_frontend_auth_protected_disabled';

    Route::middleware(['web'])->get($uri, function () {
        return response('ok', 200);
    });

    $response = $this->get($uri);

    $response->assertOk();
    $response->assertSeeText('ok');
});

it('allows access when authenticated', function () {
    $uri = '/__moox_frontend_auth_protected_authenticated';

    Route::middleware(['web'])->get($uri, function () {
        return response('ok', 200);
    });

    $this->actingAs(new GenericUser([
        'id' => 1,
        'name' => 'Frontend Auth Tester',
        'email' => 'tester@dev.de',
    ]));

    $response = $this->get($uri);

    $response->assertOk();
    $response->assertSeeText('ok');
});

it('protects arbitrary web routes when enabled', function () {
    $uri = '/__moox_frontend_auth_web_protected';

    Route::middleware(['web'])->get($uri, function () {
        return response('ok', 200);
    });

    $response = $this->get($uri);

    $response->assertRedirect(route('filament.admin.auth.login'));
    expect(session('url.intended'))->toBe('/');
});

it('skips Livewire requests coming from Filament login referer', function () {
    $referer = url(route('filament.admin.auth.login'));

    Route::middleware([FrontendAuthMiddleware::class])->post('/livewire/message', function () {
        return response('ok', 200);
    })->name('livewire.message');

    $response = $this->post('/livewire/message', [], [
        'X-Livewire' => 'true',
        'referer' => $referer,
    ]);

    $response->assertOk();
    $response->assertSeeText('ok');
});

it('allows guest access to public login-link consume routes', function () {
    Route::middleware(['web'])->get('/__login_link_public_except', function () {
        return response('consumed', 200);
    })->name('login-link.public.test-except');

    $response = $this->get('/__login_link_public_except');

    $response->assertOk();
    $response->assertSeeText('consumed');
});

it('allows guest access to user-device trust magic-link routes', function () {
    Route::middleware(['web'])->get('/__user_device_trust_except', function () {
        return response('trust-ok', 200);
    })->name('user-device.devices.trust');

    $response = $this->get('/__user_device_trust_except');

    $response->assertOk();
    $response->assertSeeText('trust-ok');
});

it('allows guest access on excepted host', function () {
    config()->set('moox-frontend-auth.except', [
        'hosts' => ['portal.heco.de'],
        'paths' => [],
        'route_names' => [],
    ]);

    $uri = '/__moox_frontend_auth_except_host';

    Route::middleware(['web'])->get($uri, function () {
        return response('ok', 200);
    });

    $response = $this->get('http://portal.heco.de'.$uri);

    $response->assertOk();
    $response->assertSeeText('ok');
});

it('allows guest access on excepted path', function () {
    config()->set('moox-frontend-auth.except', [
        'hosts' => [],
        'paths' => ['__fa_except', '__fa_except/*'],
        'route_names' => [],
    ]);

    Route::middleware(['web'])->get('/__fa_except/page', function () {
        return response('ok', 200);
    });

    $response = $this->get('/__fa_except/page');

    $response->assertOk();
    $response->assertSeeText('ok');
});

it('allows guest access on excepted route name', function () {
    config()->set('moox-frontend-auth.except', [
        'hosts' => [],
        'paths' => [],
        'route_names' => ['filament.portal.*'],
    ]);

    Route::middleware(['web'])->get('/__moox_frontend_auth_except_route', function () {
        return response('ok', 200);
    })->name('filament.portal.test.except');

    $response = $this->get('/__moox_frontend_auth_except_route');

    $response->assertOk();
    $response->assertSeeText('ok');
});

it('allows Livewire when referer path matches except paths', function () {
    config()->set('moox-frontend-auth.except', [
        'hosts' => [],
        'paths' => ['__fa_except', '__fa_except/*'],
        'route_names' => [],
    ]);

    // Apply the gate middleware only (avoid CSRF from the full `web` stack).
    Route::middleware([FrontendAuthMiddleware::class])->post('/livewire/message', function () {
        return response('ok', 200);
    })->name('livewire.message.except_path');

    $response = $this->post('/livewire/message', [], [
        'X-Livewire' => 'true',
        'referer' => url('/__fa_except/page'),
    ]);

    $response->assertOk();
    $response->assertSeeText('ok');
});

it('allows Livewire when referer host matches except hosts', function () {
    config()->set('moox-frontend-auth.except', [
        'hosts' => ['portal.heco.de'],
        'paths' => [],
        'route_names' => [],
    ]);

    Route::middleware([FrontendAuthMiddleware::class])->post('/livewire/message', function () {
        return response('ok', 200);
    })->name('livewire.message.except_host');

    $response = $this->post('/livewire/message', [], [
        'X-Livewire' => 'true',
        'referer' => 'https://portal.heco.de/invoices',
    ]);

    $response->assertOk();
    $response->assertSeeText('ok');
});

it('still redirects guests on non-excepted routes when enabled', function () {
    config()->set('moox-frontend-auth.except', [
        'hosts' => ['portal.heco.de'],
        'paths' => ['__fa_except', '__fa_except/*'],
        'route_names' => ['filament.portal.*'],
    ]);

    $uri = '/__moox_frontend_auth_still_protected';

    Route::middleware(['web'])->get($uri, function () {
        return response('ok', 200);
    });

    $response = $this->get($uri);

    $response->assertRedirect(route('filament.admin.auth.login'));
    expect(session('url.intended'))->toBe('/');
});
