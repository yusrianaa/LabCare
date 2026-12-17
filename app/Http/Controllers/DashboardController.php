<?php

namespace App\Http\Controllers;

use App\Models\Computer;
use App\Models\Laboratory;
use App\Models\UsageSchedule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    private const CONDITIONS = ['baik', 'rusak', 'perbaikan'];

    private const USAGE_STATUSES = ['menunggu', 'disetujui', 'ditolak', 'selesai', 'dibatalkan'];

    public function statistics(Request $request): JsonResponse
    {
        $filters = $this->validatedFilters($request);
        $computers = $this->filterComputers(Computer::query(), $filters);
        $usage = $this->filterUsage(UsageSchedule::query(), $filters);
        $conditionCounts = (clone $computers)
            ->selectRaw('kondisi, COUNT(*) as total')
            ->groupBy('kondisi')
            ->orderBy('kondisi')
            ->get()
            ->map(fn ($row): array => [
                'kondisi' => $row->kondisi,
                'total' => (int) $row->total,
            ]);
        $damageCounts = (clone $computers)
            ->whereIn('kondisi', ['rusak', 'perbaikan'])
            ->selectRaw('kondisi, COUNT(*) as total')
            ->groupBy('kondisi')
            ->orderBy('kondisi')
            ->get()
            ->map(fn ($row): array => [
                'status' => $row->kondisi,
                'total' => (int) $row->total,
            ]);
        $usageStatusCounts = (clone $usage)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->orderBy('status')
            ->get()
            ->map(fn ($row): array => [
                'status' => $row->status,
                'total' => (int) $row->total,
            ]);

        return response()->json([
            'filters' => $filters,
            'laboratorium' => [
                'total' => $this->filterLaboratories(Laboratory::query(), $filters)->count(),
            ],
            'komputer' => [
                'total' => (clone $computers)->count(),
                'per_kondisi' => $conditionCounts,
            ],
            'penggunaan' => [
                'total' => (clone $usage)->count(),
                'per_status' => $usageStatusCounts,
            ],
            'kerusakan' => [
                'total' => (clone $computers)->whereIn('kondisi', ['rusak', 'perbaikan'])->count(),
                'per_status' => $damageCounts,
            ],
        ]);
    }

    public function reports(Request $request): JsonResponse
    {
        $filters = $this->validatedFilters($request);
        $computers = $this->filterComputers(Computer::query(), $filters);
        $usage = $this->filterUsage(UsageSchedule::query(), $filters);

        $conditionCounts = (clone $computers)
            ->selectRaw('kondisi, COUNT(*) as total')
            ->groupBy('kondisi')
            ->orderBy('kondisi')
            ->get()
            ->map(fn ($row): array => [
                'kondisi' => $row->kondisi,
                'total' => (int) $row->total,
            ]);
        $damageCounts = (clone $computers)
            ->whereIn('kondisi', ['rusak', 'perbaikan'])
            ->selectRaw('kondisi, COUNT(*) as total')
            ->groupBy('kondisi')
            ->orderBy('kondisi')
            ->get()
            ->map(fn ($row): array => [
                'status' => $row->kondisi,
                'total' => (int) $row->total,
            ]);
        $usageByLaboratory = (clone $usage)
            ->join('laboratorium', 'jadwal_penggunaan.laboratorium_id', '=', 'laboratorium.id')
            ->selectRaw('laboratorium.id as laboratorium_id, laboratorium.nama_laboratorium, COUNT(*) as total')
            ->groupBy('laboratorium.id', 'laboratorium.nama_laboratorium')
            ->orderBy('laboratorium.nama_laboratorium')
            ->get()
            ->map(fn ($row): array => [
                'laboratorium_id' => (int) $row->laboratorium_id,
                'nama_laboratorium' => $row->nama_laboratorium,
                'total' => (int) $row->total,
            ]);
        $usageByStatus = (clone $usage)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->orderBy('status')
            ->get()
            ->map(fn ($row): array => [
                'status' => $row->status,
                'total' => (int) $row->total,
            ]);

        return response()->json([
            'filters' => $filters,
            'rekap' => [
                'kondisi_komputer' => $conditionCounts,
                'penggunaan_laboratorium' => $usageByLaboratory,
                'status_penggunaan' => $usageByStatus,
                'kerusakan' => $damageCounts,
            ],
        ]);
    }

    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'tanggal_mulai' => ['sometimes', 'required', 'date'],
            'tanggal_selesai' => [
                'sometimes',
                'required',
                'date',
                'after_or_equal:tanggal_mulai',
            ],
            'laboratorium_id' => ['sometimes', 'required', 'integer', 'exists:laboratorium,id'],
            'kondisi' => ['sometimes', 'required', Rule::in(self::CONDITIONS)],
            'status_penggunaan' => ['sometimes', 'required', Rule::in(self::USAGE_STATUSES)],
            'q' => ['sometimes', 'required', 'string', 'max:255'],
        ]);
    }

    private function filterComputers(Builder $query, array $filters): Builder
    {
        return $query
            ->when(
                isset($filters['tanggal_mulai']),
                fn (Builder $query) => $query->whereDate('updated_at', '>=', $filters['tanggal_mulai'])
            )
            ->when(
                isset($filters['tanggal_selesai']),
                fn (Builder $query) => $query->whereDate('updated_at', '<=', $filters['tanggal_selesai'])
            )
            ->when(
                isset($filters['laboratorium_id']),
                fn (Builder $query) => $query->where('laboratorium_id', $filters['laboratorium_id'])
            )
            ->when(
                isset($filters['kondisi']),
                fn (Builder $query) => $query->where('kondisi', $filters['kondisi'])
            )
            ->when(isset($filters['q']), function (Builder $query) use ($filters): void {
                $search = '%'.$filters['q'].'%';
                $query->where(function (Builder $matches) use ($search): void {
                    $matches->where('kode_komputer', 'like', $search)
                        ->orWhere('nama_komputer', 'like', $search)
                        ->orWhere('merk', 'like', $search)
                        ->orWhereHas('laboratory', fn (Builder $lab) => $lab->where('nama_laboratorium', 'like', $search));
                });
            });
    }

    private function filterUsage(Builder $query, array $filters): Builder
    {
        return $query
            ->when(
                isset($filters['tanggal_mulai']),
                fn (Builder $query) => $query->whereDate('jadwal_penggunaan.tanggal_penggunaan', '>=', $filters['tanggal_mulai'])
            )
            ->when(
                isset($filters['tanggal_selesai']),
                fn (Builder $query) => $query->whereDate('jadwal_penggunaan.tanggal_penggunaan', '<=', $filters['tanggal_selesai'])
            )
            ->when(
                isset($filters['laboratorium_id']),
                fn (Builder $query) => $query->where('jadwal_penggunaan.laboratorium_id', $filters['laboratorium_id'])
            )
            ->when(
                isset($filters['status_penggunaan']),
                fn (Builder $query) => $query->where('jadwal_penggunaan.status', $filters['status_penggunaan'])
            )
            ->when(isset($filters['q']), function (Builder $query) use ($filters): void {
                $search = '%'.$filters['q'].'%';
                $query->where(function (Builder $matches) use ($search): void {
                    $matches->where('jadwal_penggunaan.keperluan', 'like', $search)
                        ->orWhereHas('laboratory', fn (Builder $lab) => $lab->where('nama_laboratorium', 'like', $search));
                });
            });
    }

    private function filterLaboratories(Builder $query, array $filters): Builder
    {
        return $query
            ->when(
                isset($filters['laboratorium_id']),
                fn (Builder $query) => $query->whereKey($filters['laboratorium_id'])
            )
            ->when(isset($filters['q']), function (Builder $query) use ($filters): void {
                $query->where('nama_laboratorium', 'like', '%'.$filters['q'].'%');
            });
    }
}
