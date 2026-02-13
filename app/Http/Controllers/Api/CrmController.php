<?php

namespace App\Http\Controllers\Api;

use App\Dto\Crm\AccountData;
use App\Dto\Crm\DealData;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreateDealWithAccountRequest;
use App\Models\CrmToken;
use App\Services\Crm\CrmManager;
use Illuminate\Http\JsonResponse;
use RuntimeException;
use Throwable;

class CrmController extends Controller
{
    public function store(CreateDealWithAccountRequest $request, CrmManager $manager): JsonResponse
    {
        $hasToken = CrmToken::query()
            ->where('provider', config('crm.default'))
            ->exists();

        if (! $hasToken) {
            return response()->json([
                'message' => __('crm.messages.no_token'),
            ], 503);
        }

        try {
            $deal = DealData::fromArray($request->validated());
            $account = AccountData::fromArray($request->validated());

            $result = $manager->driver()->createDealWithAccount($deal, $account);

            if (! $result['deal']->success || ! $result['account']->success) {
                return response()->json([
                    'message' => __('crm.messages.error'),
                    'results' => [
                        'account' => $result['account']->toArray(),
                        'deal' => $result['deal']->toArray(),
                    ],
                ], 422);
            }

            return response()->json([
                'message' => __('crm.messages.success'),
                'results' => [
                    'account' => $result['account']->toArray(),
                    'deal' => $result['deal']->toArray(),
                ],
            ], 201);
        } catch (Throwable $e) {
            return response()->json([
                'message' => $e instanceof RuntimeException
                    ? $e->getMessage()
                    : __('crm.messages.error'),
            ], 503);
        }
    }

    public function dealStages(): JsonResponse
    {
        return response()->json([
            'stages' => __('crm.deal_stages'),
        ]);
    }

    public function authStatus(): JsonResponse
    {
        $hasToken = CrmToken::query()
            ->where('provider', config('crm.default'))
            ->exists();

        return response()->json([
            'authenticated' => $hasToken,
        ]);
    }
}
