<?php

namespace App\Http\Controllers\API\Concerns;

use App\Helpers\ResponseFormatter;
use App\Models\Broker;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;

trait ResolvesAuthenticatedBroker
{
    protected function resolveBroker(Request $request): Broker
    {
        $broker = $request->user();

        if (! $broker instanceof Broker) {
            $broker = $request->input('broker');
        }

        if (! $broker instanceof Broker) {
            throw new HttpResponseException(
                ResponseFormatter::unauthorized('Broker tidak terautentikasi.')
            );
        }

        return $broker;
    }
}
