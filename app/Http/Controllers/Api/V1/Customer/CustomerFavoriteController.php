<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Enums\FavoriteType;
use App\Http\Controllers\Controller;
use App\Services\Customer\CustomerFavoriteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerFavoriteController extends Controller
{
    public function __construct(private readonly CustomerFavoriteService $service)
    {
    }

    /** قائمة المفضّلة (مع فلترة بالنوع) */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'type'     => ['nullable', 'string', Rule::in(FavoriteType::values())],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:50'],
        ]);

        $rows = $this->service->list(
            $request->user('customer'),
            $request->only(['type', 'per_page'])
        );

        return response()->json(['data' => $rows]);
    }

    /** إضافة للمفضّلة */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'type' => ['required', 'string', Rule::in(FavoriteType::values())],
            'id'   => ['required', 'integer'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $fav = $this->service->add(
            $request->user('customer'),
            FavoriteType::from($request->input('type')),
            $request->input('id'),
            $request->input('note')
        );

        return response()->json([
            'message' => __('messages.favorite_added'),
            'data'    => $this->service->format($fav),
        ], 201);
    }

    /** toggle (إضافة/إزالة) */
    public function toggle(Request $request): JsonResponse
    {
        $request->validate([
            'type' => ['required', 'string', Rule::in(FavoriteType::values())],
            'id'   => ['required', 'integer'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $this->service->toggle(
            $request->user('customer'),
            FavoriteType::from($request->input('type')),
            $request->input('id'),
            $request->input('note')
        );

        return response()->json([
            'message' => $result['is_favorite']
                ? __('messages.favorite_added')
                : __('messages.favorite_removed'),
            'data'    => $result,
        ]);
    }

    /** حذف بالمعرّف */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->service->remove($request->user('customer'), $id);

        return response()->json([
            'message' => __('messages.favorite_removed'),
        ]);
    }

    /** حذف بالكيان (type + id) */
    public function destroyByTarget(Request $request): JsonResponse
    {
        $request->validate([
            'type' => ['required', 'string', Rule::in(FavoriteType::values())],
            'id'   => ['required', 'integer'],
        ]);

        $deleted = $this->service->removeByTarget(
            $request->user('customer'),
            FavoriteType::from($request->input('type')),
            $request->input('id')
        );

        return response()->json([
            'message'  => __('messages.favorite_removed'),
            'deleted'  => $deleted,
        ]);
    }

    /** مسح كل المفضّلة */
    public function clear(Request $request): JsonResponse
    {
        $count = $this->service->clear($request->user('customer'));

        return response()->json([
            'message' => __('messages.favorites_cleared'),
            'count'   => $count,
        ]);
    }

    /** هل الكيان مفضّل؟ */
    public function check(Request $request): JsonResponse
    {
        $request->validate([
            'type' => ['required', 'string', Rule::in(FavoriteType::values())],
            'id'   => ['required', 'integer'],
        ]);

        $is = $this->service->isFavorite(
            $request->user('customer'),
            FavoriteType::from($request->input('type')),
            $request->input('id')
        );

        return response()->json([
            'data' => ['is_favorite' => $is],
        ]);
    }

    /** قائمة معرّفات المفضّلة لنوع معيّن */
    public function ids(Request $request): JsonResponse
    {
        $request->validate([
            'type' => ['required', 'string', Rule::in(FavoriteType::values())],
        ]);

        $ids = $this->service->ids(
            $request->user('customer'),
            FavoriteType::from($request->input('type'))
        );

        return response()->json([
            'data' => ['ids' => $ids],
        ]);
    }
}
