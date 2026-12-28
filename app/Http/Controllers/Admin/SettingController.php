<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class SettingController extends Controller
{
    /**
     * Only active non-payment store settings are editable in Admin Settings.
     * Legacy manual QRIS/bank/e-wallet rows in DB remain untouched for archive safety.
     */
    private const EDITABLE_GROUPS = ['general', 'contact'];

    public function __construct(
        private readonly ActivityLogger $logger
    ) {}

    public function edit(): View
    {
        $settings = Setting::query()
            ->whereIn('group', self::EDITABLE_GROUPS)
            ->orderBy('group')
            ->orderBy('id')
            ->get()
            ->groupBy('group');

        return view('admin.settings.edit', [
            'groupedSettings' => $settings,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable', 'string', 'max:2000'],
        ]);

        $existingTypes = Setting::query()
            ->whereIn('group', self::EDITABLE_GROUPS)
            ->pluck('type', 'key')
            ->all();

        foreach ($validated['settings'] as $key => $value) {
            if (! array_key_exists($key, $existingTypes) || $existingTypes[$key] === 'image') {
                continue;
            }

            if ($existingTypes[$key] === 'boolean') {
                $cleanValue = in_array((string) $value, ['1', 'true', 'on'], true) ? '1' : '0';
            } else {
                $cleanValue = $value !== null ? trim($value) : '';
            }

            Setting::query()->where('key', $key)->update([
                'value' => $cleanValue,
            ]);
        }

        Cache::forget('kopi_settings_map');

        $this->logger->log(
            action: 'setting.updated',
            description: "Pengaturan toko diperbarui oleh {$request->user()->name}.",
            request: $request
        );

        return back()->with('success', 'Pengaturan berhasil disimpan.');
    }
}
