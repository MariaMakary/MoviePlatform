<?php

namespace App\Http\Controllers\Auth;

use App\Enums\SocialLoginError;
use App\Enums\SocialProvider;
use App\Exceptions\ServiceRequestException;
use App\Exceptions\ServiceUnavailable;
use App\Http\Controllers\Controller;
use App\Services\AuthSession;
use App\Services\Clients\IdentityClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SocialLoginController extends Controller
{
    public const NONCE = 'social_login_nonce';

    public function redirect(Request $request, string $provider): RedirectResponse
    {
        $home = rtrim(config('app.url'), '/');

        if ($request->getSchemeAndHttpHost() !== $home) {
            return redirect()->away($home.$request->getRequestUri());
        }

        $nonce = Str::random(40);
        $request->session()->put(self::NONCE, $nonce);

        return redirect()->away(config('services.identity.public_url').'/api/auth/'.SocialProvider::from($provider)->value.'/redirect?'.http_build_query(['nonce' => $nonce]));
    }

    public function callback(Request $request, IdentityClient $identity, AuthSession $auth): RedirectResponse
    {
        $nonce = $request->session()->pull(self::NONCE);
        $code = $request->query('code');

        if (! is_string($nonce)) {
            return $this->failed(SocialLoginError::Expired);
        }

        if (! is_string($code) || $code === '' || strlen($code) > 100) {
            return $this->failed(SocialLoginError::Cancelled);
        }

        try {
            $data = $identity->exchange($code, $nonce);
        } catch (ServiceRequestException $e) {
            return $this->failed($e->getStatusCode() === 403 ? SocialLoginError::Blocked : SocialLoginError::Expired);
        } catch (ValidationException) {
            return $this->failed(SocialLoginError::Expired);
        } catch (ServiceUnavailable) {
            return redirect()->route('login')->with('error', 'Identity is not responding. Please try again in a moment.');
        }

        $auth->start($data);

        return redirect()->intended(route('home'))->with('success', "Welcome, {$data['user']['name']}!");
    }

    private function failed(SocialLoginError $error): RedirectResponse
    {
        return redirect()->route('login', ['error' => $error->value]);
    }
}
