<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Commercial\LicenseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class CommercialLicenseController extends Controller
{
    public function activate(Request $request, LicenseService $licenses): JsonResponse
    {
        $data = $request->validate([
            'license_key' => ['required', 'string', 'max:100'],
            'instance_id' => ['required', 'string', 'alpha_dash', 'min:16', 'max:100'],
            'domain' => ['required', 'string', 'max:253'],
        ]);

        try {
            return response()->json(['success' => true, ...$licenses->activate($data['license_key'], $data['instance_id'], $data['domain'])]);
        } catch (RuntimeException $exception) {
            return response()->json(['success' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function deactivate(Request $request, LicenseService $licenses): JsonResponse
    {
        $data = $request->validate([
            'license_key' => ['required', 'string', 'max:100'],
            'instance_id' => ['required', 'string', 'alpha_dash', 'min:16', 'max:100'],
        ]);

        try {
            $licenses->deactivate($data['license_key'], $data['instance_id']);

            return response()->json(['success' => true]);
        } catch (RuntimeException) {
            return response()->json(['success' => false, 'message' => 'License activation could not be deactivated.'], 404);
        }
    }
}
