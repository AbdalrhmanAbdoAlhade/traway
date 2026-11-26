<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Controller;
use App\Http\Resources\LedgerEntryResource;
use App\Http\Resources\SettlementPeriodResource;
use App\Models\Organization;
use App\Models\SettlementPeriod;
use App\Services\Authorization\TenantResolver;
use App\Services\Finance\SettlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PartnerSettlementController extends Controller
{
    public function __construct(
        private readonly SettlementService $settlements,
        private readonly TenantResolver $tenants,
    ) {}

    public function index(Request $request, Organization $organization): AnonymousResourceCollection
    {
        $this->authorize('viewAny', SettlementPeriod::class);
        $this->ownOrganization($request, $organization);

        $query = $this->settlements->partnerQuery($organization, $this->filters($request));

        return SettlementPeriodResource::collection(
            $this->settlements->paginate($query, (int) $request->integer('per_page', 20))
        );
    }

    public function summary(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('viewAny', SettlementPeriod::class);
        $this->ownOrganization($request, $organization);

        return new JsonResponse(['data' => $this->settlements->summary($organization)]);
    }

    public function show(Request $request, Organization $organization, int $settlement): SettlementPeriodResource
    {
        $this->ownOrganization($request, $organization);

        $period = $this->find($organization, $settlement);
        $this->authorize('view', $period);

        return new SettlementPeriodResource($period);
    }

    public function entries(Request $request, Organization $organization, int $settlement): AnonymousResourceCollection
    {
        $this->ownOrganization($request, $organization);

        $period = $this->find($organization, $settlement);
        $this->authorize('view', $period);

        return LedgerEntryResource::collection(
            $this->settlements->entries($period, (int) $request->integer('per_page', 50))
        );
    }

    public function export(Request $request, Organization $organization): StreamedResponse
    {
        $this->authorize('export', SettlementPeriod::class);
        $this->ownOrganization($request, $organization);

        $columns = $this->settlements->exportColumns(false);
        $rows = $this->settlements->exportRows(
            $this->settlements->partnerQuery($organization, $this->filters($request)),
            false
        );

        return $this->csv($columns, $rows, 'settlements');
    }

    /**
     * Platform staff reach partner tenants through the tenant middleware, but
     * partner finance is read through the platform routes, never through this one.
     */
    private function ownOrganization(Request $request, Organization $organization): void
    {
        $membership = $this->tenants->membershipFor($request->user());

        abort_unless(
            $membership !== null && (int) $membership->organization_id === (int) $organization->getKey(),
            403
        );
    }

    private function find(Organization $organization, int $id): SettlementPeriod
    {
        return $this->settlements->partnerQuery($organization)->findOrFail($id);
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(Request $request): array
    {
        return $request->validate([
            'status' => ['sometimes', 'in:pending,processing,transferred,failed'],
            'from' => ['sometimes', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'date_format:Y-m-d'],
        ]);
    }

    /**
     * @param  array<int, string>  $columns
     * @param  iterable<int, array<string, mixed>>  $rows
     */
    private function csv(array $columns, iterable $rows, string $name): StreamedResponse
    {
        return response()->streamDownload(function () use ($columns, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $columns);

            foreach ($rows as $row) {
                fputcsv($out, array_map(
                    fn ($v) => is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@'], true) ? "'".$v : $v,
                    $row
                ));
            }

            fclose($out);
        }, $name.'-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}