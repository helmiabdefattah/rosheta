<?php

namespace App\Http\Controllers;

use App\Models\PregnancyRecord;
use App\Models\PregnancyUltrasound;
use App\Models\PregnancyVisit;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * "My pregnancy" in the patient area (also what the mobile app shows through
 * its webview): today's figures from the pregnancy her doctor is following,
 * her scans and check-ups, and a due-date calculator she can use herself.
 */
class ClientPregnancyController extends Controller
{
    public function index(): View
    {
        $client = Auth::guard('client')->user();

        $record = PregnancyRecord::where('client_id', $client->id)->first();

        return view('client.pregnancy.index', [
            'record' => $record,
            'summary' => $record && $record->is_active ? $record->summary() : null,
            'ultrasounds' => PregnancyUltrasound::where('client_id', $client->id)
                ->orderByDesc('scan_date')->orderByDesc('id')->limit(12)->get(),
            'visits' => PregnancyVisit::where('client_id', $client->id)
                ->orderByDesc('recorded_at')->orderByDesc('id')->limit(12)->get(),
        ]);
    }
}
