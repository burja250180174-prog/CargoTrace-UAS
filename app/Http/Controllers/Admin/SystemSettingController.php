<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Services\AuditLogService;
use App\Services\EtaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SystemSettingController extends Controller
{
    public function __construct(
        private readonly EtaService $etaService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function edit(): View
    {
        return view('admin.settings.edit', [
            'thresholds' => $this->etaService->getThresholds(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'delay_low_max_hours' => ['required', 'integer', 'min:1', 'max:72'],
            'delay_medium_max_hours' => ['required', 'integer', 'gt:delay_low_max_hours', 'max:720'],
        ]);

        SystemSetting::setValue(
            'delay_low_max_hours',
            (string) $validated['delay_low_max_hours'],
            'Maximum hours past expected arrival classified as LOW delay severity.'
        );

        SystemSetting::setValue(
            'delay_medium_max_hours',
            (string) $validated['delay_medium_max_hours'],
            'Maximum hours past expected arrival classified as MEDIUM delay severity.'
        );

        $this->auditLogService->record(
            $request->user(),
            'SYSTEM_SETTINGS_UPDATED',
            'SystemSetting',
            null,
            "Updated ETA delay thresholds: LOW <= {$validated['delay_low_max_hours']}h, MEDIUM <= {$validated['delay_medium_max_hours']}h."
        );

        return redirect()
            ->route('admin.settings.edit')
            ->with('status', 'Pengaturan ambang batas keterlambatan berhasil diperbarui.');
    }
}
