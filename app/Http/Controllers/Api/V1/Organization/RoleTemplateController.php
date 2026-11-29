<?php

namespace App\Http\Controllers\Api\V1\Organization;

use App\Http\Controllers\Controller;
use App\Http\Requests\RoleTemplate\StoreRoleTemplateRequest;
use App\Http\Requests\RoleTemplate\UpdateRoleTemplateRequest;
use App\Http\Resources\RoleTemplateResource;
use App\Models\Role;
use App\Services\Organization\RoleTemplateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Platform-owned global templates. Authorization (platform.roles.*) is enforced
 * inside the service against the platform tenant.
 */
class RoleTemplateController extends Controller
{
    public function __construct(
        private readonly RoleTemplateService $roleTemplateService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return RoleTemplateResource::collection(
            $this->roleTemplateService->listForUser($request->user())
        );
    }

    public function store(StoreRoleTemplateRequest $request): JsonResponse
    {
        $template = $this->roleTemplateService->create(
            $request->user(),
            $request->validated()
        );

        return (new RoleTemplateResource($template))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Role $roleTemplate): RoleTemplateResource
    {
        // Reuse the list authorization; a template outside the global set is a 404.
        abort_unless($roleTemplate->is_template && $roleTemplate->organization_id === null, 404);

        $this->roleTemplateService->listForUser($request->user());

        return new RoleTemplateResource($roleTemplate->load('permissions'));
    }

    public function update(UpdateRoleTemplateRequest $request, Role $roleTemplate): RoleTemplateResource
    {
        return new RoleTemplateResource(
            $this->roleTemplateService->update($request->user(), $roleTemplate, $request->validated())
        );
    }

    public function destroy(Request $request, Role $roleTemplate): JsonResponse
    {
        $this->roleTemplateService->delete($request->user(), $roleTemplate);

        return new JsonResponse(['message' => 'Role template deleted successfully.']);
    }
}
