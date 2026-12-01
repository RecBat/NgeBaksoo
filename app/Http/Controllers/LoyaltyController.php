<?php

namespace App\Http\Controllers;

use App\Services\LoyaltyService;
use Illuminate\Http\Request;

class LoyaltyController extends Controller
{
    public function show(Request $request, LoyaltyService $loyalty){
        $request->validate(['phone' => 'required|string|max:20']);
        $stamps = $loyalty->stamps($request->phone);

        return response()->json([
            'stamps' => $stamps,
            'target' => LoyaltyService::TARGET,
            'can_redeem' => $stamps >= LoyaltyService::TARGET,
        ]);
    }
}
