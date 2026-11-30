<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\PlatformSettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlatformSettingController extends Controller
{
    public function __construct(
        private readonly PlatformSettingService $settingService
    ) {
    }

    /** كل الإعدادات مجمّعة في المجموعات الأربع */
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => $this->settingService->allGrouped(),
        ]);
    }

    /** حفظ كل المجموعات دفعة واحدة من زر "حفظ التغييرات" */
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'groups' => ['required', 'array'],
            'groups.flights' => ['nullable', 'array'],
            'groups.visas' => ['nullable', 'array'],
            'groups.support' => ['nullable', 'array'],
            'groups.payments' => ['nullable', 'array'],
        ]);

        $saved = $this->settingService->saveAll($data['groups']);

        return response()->json([
            'message' => __('messages.platform_settings_saved'),
            'saved' => $saved,
        ]);
    }
}
