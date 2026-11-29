<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\PermissionResource;
use App\Services\Admin\RolePermissionService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PermissionController extends Controller
{
    public function __construct(private readonly RolePermissionService $roles) {}

    public function index(): AnonymousResourceCollection
    {
        return PermissionResource::collection($this->roles->platformPermissions());
    }
}
