<?php

namespace App\Http\Controllers\Api;

use App\Enums\SocialProvider;
use App\Exceptions\SocialLoginFailed;
use App\Http\Controllers\Controller;
use App\Http\Requests\SocialRedirectRequest;
use App\Services\SocialLoginService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\RedirectResponse;

class SocialLoginController extends Controller
{
    public function __construct(private SocialLoginService $social) {}

    public function redirect(Request $request, string $provider): RedirectResponse
    {
        $data = $this->validate($request, SocialRedirectRequest::rules());

        return $this->social->redirect(SocialProvider::from($provider), $request, $data['nonce']);
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        try {
            $code = $this->social->callback(SocialProvider::from($provider), $request);
        } catch (SocialLoginFailed $e) {
            return $this->toGateway('/login', ['error' => $e->error->value]);
        }

        return $this->toGateway('/auth/callback', ['code' => $code]);
    }

    private function toGateway(string $path, array $query): RedirectResponse
    {
        $response = new RedirectResponse(config('mail.gateway_url').$path.'?'.http_build_query($query));
        $response->headers->clearCookie(SocialLoginService::STATE_COOKIE, SocialLoginService::STATE_COOKIE_PATH);

        return $response;
    }
}
