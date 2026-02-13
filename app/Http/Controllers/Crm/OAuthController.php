<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Services\Crm\CrmManager;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class OAuthController extends Controller
{
    public function redirect(CrmManager $crm): RedirectResponse
    {
        return redirect($crm->getTokenService()->getAuthRedirectUrl());
    }

    public function callback(Request $request, CrmManager $crm): RedirectResponse
    {
        if ($request->has('error') || ! $request->has('code')) {
            return redirect('/')->with('error', __('crm.errors.invalid_grant'));
        }

        try {
            $crm->getTokenService()->exchangeCode($request->input('code'));
        } catch (ConnectionException) {
            return redirect('/')->with('error', __('crm.errors.connection_failed'));
        } catch (RuntimeException $e) {
            return redirect('/')->with('error', $e->getMessage());
        }

        return redirect('/')->with('success', __('crm.messages.success'));
    }
}
