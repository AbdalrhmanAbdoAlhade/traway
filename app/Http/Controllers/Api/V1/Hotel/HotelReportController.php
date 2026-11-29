<?php

namespace App\Http\Controllers\Api\V1\Hotel;

use App\Models\Hotel;
use App\Models\Organization;
use App\Services\Hotel\HotelReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HotelReportController extends HotelPortalController
{
    public function __construct(private readonly HotelReportService $reports) {}

    public function overview(Request $request, Organization $organization): JsonResponse
    {
        $data = $request->validate([
            'date' => ['sometimes', 'date_format:Y-m-d'],
            'hotel_id' => ['sometimes', 'integer'],
        ]);

        $hotelId = $data['hotel_id'] ?? null;

        if ($hotelId !== null) {
            $hotel = Hotel::query()->forOrganization($organization)->findOrFail($hotelId);
            $this->authorize('viewReports', $hotel);
        } else {
            $this->authorize('viewReportsAny', Hotel::class);
        }

        return new JsonResponse($this->reports->overview(
            $organization,
            $this->membership($request),
            $hotelId,
            isset($data['date']) ? CarbonImmutable::parse($data['date']) : CarbonImmutable::today(),
        ));
    }

    public function summary(Request $request, Organization $organization): JsonResponse
    {
        [$hotelId, $period] = $this->summaryInput($request, $organization);

        return new JsonResponse(['data' => $this->reports->summary(
            $organization,
            $this->membership($request),
            $hotelId,
            $period,
        )]);
    }

    public function export(Request $request, Organization $organization): StreamedResponse
    {
        [$hotelId, $period] = $this->summaryInput($request, $organization);

        $report = $this->reports->summary(
            $organization,
            $this->membership($request),
            $hotelId,
            $period,
        );

        return response()->streamDownload(function () use ($report): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['metric', 'value', 'previous', 'delta_pct']);

            foreach ($report['kpis'] as $name => $kpi) {
                fputcsv($out, [$name, $kpi['value'], $kpi['previous'], $kpi['delta_pct']]);
            }

            fputcsv($out, []);
            fputcsv($out, ['room_type_id', 'name', 'booked_nights', 'occupancy_pct', 'adr_cents', 'revenue_cents', 'currency']);

            foreach ($report['room_types'] as $row) {
                fputcsv($out, [$row['room_type_id'], $row['name'], $row['booked_nights'], $row['occupancy_pct'], $row['adr_cents'], $row['revenue_cents'], 'USD']);
            }

            fclose($out);
        }, 'hotel-report-'.$report['from'].'-'.$report['to'].'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{0:?int,1:string}
     */
    private function summaryInput(Request $request, Organization $organization): array
    {
        $data = $request->validate([
            'period' => ['sometimes', 'in:7d,month,year'],
            'hotel_id' => ['sometimes', 'integer'],
        ]);

        $hotelId = isset($data['hotel_id']) ? (int) $data['hotel_id'] : null;

        if ($hotelId !== null) {
            $hotel = Hotel::query()->forOrganization($organization)->findOrFail($hotelId);
            $this->authorize('viewReports', $hotel);
        } else {
            $this->authorize('viewReportsAny', Hotel::class);
        }

        return [$hotelId, $data['period'] ?? 'month'];
    }
}
