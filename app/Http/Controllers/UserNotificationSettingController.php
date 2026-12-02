<?php

namespace App\Http\Controllers;

use App\Models\UserNotificationSetting;
use Illuminate\Http\Request;

class UserNotificationSettingController extends Controller
{

    public function index(Request $request)
    {
        return $request->user()
            ->notificationSettings()
            ->pluck('enabled', 'setting_key');
    }

    public function update(Request $request, string $key)
    {
        $validated = $request->validate([
            'enabled' => 'required|boolean',
        ]);

        UserNotificationSetting::updateOrCreate(
            [
                'user_id'     => $request->user()->id,
                'setting_key' => $key,
            ],
            [
                'enabled' => $validated['enabled'],
            ]
        );

        return back();
    }
}
