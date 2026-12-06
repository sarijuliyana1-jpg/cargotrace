<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use App\Services\SettingService;
use Illuminate\Http\Request;

/** Administrator only: group parameters such as the delay threshold. */
class SettingController extends Controller
{
    public function edit(SettingService $settings)
    {
        return view('settings.edit', [
            'threshold' => $settings->delayThresholdHours(),
            'scenario' => config('cargotrace.group_scenario'),
            'bands' => config('cargotrace.severity_bands'),
        ]);
    }

    public function update(Request $request, SettingService $settings, AuditService $audit)
    {
        $data = $request->validate(['delay_threshold_hours' => ['required', 'integer', 'min:1', 'max:720']]);

        $old = $settings->delayThresholdHours();
        $settings->set('delay_threshold_hours', $data['delay_threshold_hours']);
        $audit->record('SETTING_UPDATED', 'Setting', 1, ['delay_threshold_hours' => ['from' => $old, 'to' => (int) $data['delay_threshold_hours']]], $request->user());

        return back()->with('success', __('Delay threshold updated.'));
    }
}
