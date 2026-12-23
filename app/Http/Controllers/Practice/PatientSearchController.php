<?php

namespace App\Http\Controllers\Practice;

use App\Http\Controllers\Controller;
use App\Models\Patients\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Finds patients while someone types. A POST, because an address with a name in it ends up in logs and in the
 * history of the browser.
 */
class PatientSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        ['words' => $words] = $request->validate(['words' => ['required', 'string', 'max:100']]);

        return response()->json(
            Patient::query()->matching($words)->listed()->limit(20)->get()->map(fn (Patient $patient) => $patient->line()),
        );
    }
}
