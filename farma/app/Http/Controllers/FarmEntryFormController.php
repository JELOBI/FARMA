<?php

namespace App\Http\Controllers;

use App\Models\FarmEntry;
use App\Services\FarmEntryParser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class FarmEntryFormController extends Controller
{
    /**
     * Prikaz forme za unos. Ruta: GET /unos-farme
     */
    public function create()
    {
        return view('farm-entry-form', [
            'statuses' => FarmEntryParser::STATUS_MAP,
            'stajeCount' => config('telegram.staje_count', 8), // prilagodi broj staja
        ]);
    }

    /**
     * Čuvanje unosa. Ruta: POST /unos-farme
     */
    public function store(Request $request)
    {
        $statusMap = FarmEntryParser::STATUS_MAP;

        $validator = Validator::make($request->all(), [
            'staja' => ['required', 'integer', 'min:1', 'max:99'],
            'status_kod' => ['required', 'string', 'in:' . implode(',', array_keys($statusMap))],
            'entered_by' => ['required', 'string', 'max:100'],
            'interni_broj' => ['nullable', 'string', 'max:20'],
            'boja' => ['nullable', 'string', 'max:20'],
            'gender' => ['nullable', 'in:R,E'],
            'zadnjih_5_brojeva_id' => ['nullable', 'digits_between:1,5'],
            'fathers_id' => ['nullable', 'string', 'max:20'],
            'mothers_id' => ['nullable', 'string', 'max:20'],
            'napomena' => ['nullable', 'string', 'max:255'],
        ]);

        $validator->after(function ($validator) use ($request, $statusMap) {
            $statusKod = $request->input('status_kod');
            if (!isset($statusMap[$statusKod])) {
                return;
            }
            $status = $statusMap[$statusKod];

            if ($status['is_new_lamb']) {
                if (!$request->filled('interni_broj')) {
                    $validator->errors()->add('interni_broj', 'Interni broj je obavezan za Janje.');
                }
                if (!$request->filled('boja')) {
                    $validator->errors()->add('boja', 'Boja markice je obavezna za Janje.');
                }
                if (!$request->filled('gender')) {
                    $validator->errors()->add('gender', 'Pol je obavezan za Janje.');
                }
                if (!$request->filled('mothers_id')) {
                    $validator->errors()->add('mothers_id', 'Majka je obavezna za Janje.');
                }
            } else {
                if (!$request->filled('zadnjih_5_brojeva_id')) {
                    $validator->errors()->add('zadnjih_5_brojeva_id', 'Broj ovce je obavezan.');
                }
            }

            if ($status['requires_father'] && !$request->filled('fathers_id')) {
                $validator->errors()->add('fathers_id', 'Otac je obavezan za ovaj status.');
            }
        });

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $v = $validator->validated();
        $status = $statusMap[$v['status_kod']];

        $zadnjih5 = null;
        if (!empty($v['zadnjih_5_brojeva_id'])) {
            $zadnjih5 = str_pad($v['zadnjih_5_brojeva_id'], 5, '0', STR_PAD_LEFT);
        }

        $entry = FarmEntry::create([
            'entry_date' => now()->toDateString(),
            'staja' => $v['staja'],
            'status_id' => $status['id'],
            'status_naziv' => $status['naziv'],
            'status_kod' => $v['status_kod'],
            'id_as_a_calve' => $status['is_new_lamb'] ? trim(($v['interni_broj'] ?? '') . ' ' . strtoupper($v['boja'] ?? '')) : null,
            'gender' => $status['is_new_lamb'] ? ($v['gender'] ?? null) : null,
            'zadnjih_5_brojeva_id' => $zadnjih5,
            'reg_name' => null,
            'fathers_id' => $v['fathers_id'] ?? null,
            'mothers_id' => $status['is_new_lamb'] ? ($v['mothers_id'] ?? null) : null,
            'napomena' => $v['napomena'] ?? null,
            'entered_by' => $v['entered_by'],
            'source' => 'web',
            'confirmation_status' => 'confirmed',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Unos sačuvan.',
            'summary' => FarmEntryParser::describe($entry->toArray()),
        ]);
    }
}