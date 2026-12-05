<?php

namespace App\Services\Admin;

use App\Models\Booking;
use App\Models\ReserveRequest;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class AdminReportQueryService
{
    public function bookingsQuery(Request $request): Builder
    {
        $query = Booking::query()
            ->with(['workspace.city:id,name', 'workspace.category:id,name', 'provider:id,company_name', 'customer:id,name,email'])
            ->latest('id');

        $this->applyCommonRelationFilters($query, $request, 'booking_date', false);

        if ($request->filled('q')) {
            $term = '%' . strtolower(trim((string) $request->input('q'))) . '%';
            $query->where(function (Builder $q) use ($term): void {
                $q->whereRaw('LOWER(booking_reference) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(contact_name) LIKE ?', [$term])
                    ->orWhereHas('customer', fn (Builder $cq) => $cq->whereRaw('LOWER(name) LIKE ?', [$term]))
                    ->orWhereHas('workspace', fn (Builder $wq) => $wq->whereRaw('LOWER(name) LIKE ?', [$term]));
            });
        }

        return $query;
    }

    public function reserveRequestsQuery(Request $request): Builder
    {
        $query = ReserveRequest::query()
            ->with(['workspace.city:id,name', 'workspace.category:id,name', 'provider:id,company_name', 'customer:id,name,email'])
            ->latest('id');

        $this->applyCommonRelationFilters($query, $request, 'created_at', false);

        if ($request->filled('q')) {
            $term = '%' . strtolower(trim((string) $request->input('q'))) . '%';
            $query->where(function (Builder $q) use ($term): void {
                $q->whereRaw('LOWER(request_code) LIKE ?', [$term])
                    ->orWhereHas('customer', fn (Builder $cq) => $cq->whereRaw('LOWER(name) LIKE ?', [$term]))
                    ->orWhereHas('workspace', fn (Builder $wq) => $wq->whereRaw('LOWER(name) LIKE ?', [$term]));
            });
        }

        return $query;
    }

    public function inventoryQuery(Request $request): Builder
    {
        $query = Workspace::query()
            ->with(['provider:id,company_name', 'city:id,name', 'category:id,name'])
            ->latest('id');

        $this->applyCommonRelationFilters($query, $request, 'created_at', true);

        if ($request->filled('q')) {
            $term = '%' . strtolower(trim((string) $request->input('q'))) . '%';
            $query->where(function (Builder $q) use ($term): void {
                $q->whereRaw('LOWER(code) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(name) LIKE ?', [$term])
                    ->orWhereHas('provider', fn (Builder $pq) => $pq->whereRaw('LOWER(company_name) LIKE ?', [$term]));
            });
        }

        return $query;
    }

    private function applyCommonRelationFilters(
        Builder $query,
        Request $request,
        string $dateColumn,
        bool $isWorkspaceModel
    ): void {
        if ($request->filled('provider_id')) {
            $query->where('provider_id', (int) $request->input('provider_id'));
        }

        if ($request->filled('workspace_id')) {
            $query->where($isWorkspaceModel ? 'id' : 'workspace_id', (int) $request->input('workspace_id'));
        }

        if ($request->filled('status')) {
            $status = trim((string) $request->input('status'));
            if (strtolower($status) !== 'all') {
                $query->where('status', $status);
            }
        }

        if ($request->filled('from_date')) {
            $query->whereDate($dateColumn, '>=', (string) $request->input('from_date'));
        }

        if ($request->filled('to_date')) {
            $query->whereDate($dateColumn, '<=', (string) $request->input('to_date'));
        }

        $this->applyCityFilter($query, $request, $isWorkspaceModel);
        $this->applyCategoryFilter($query, $request, $isWorkspaceModel);
    }

    private function applyCityFilter(Builder $query, Request $request, bool $isWorkspaceModel): void
    {
        if ($request->filled('city_id')) {
            $cityId = (int) $request->input('city_id');
            if ($isWorkspaceModel) {
                $query->where('city_id', $cityId);
            } else {
                $query->whereHas('workspace', fn (Builder $wq) => $wq->where('city_id', $cityId));
            }

            return;
        }

        if ($request->filled('city')) {
            $cityTerm = strtolower(trim((string) $request->input('city')));
            if ($cityTerm !== '' && $cityTerm !== 'all') {
                $relation = $isWorkspaceModel ? 'city' : 'workspace.city';
                $query->whereHas($relation, function (Builder $cq) use ($cityTerm): void {
                    $cq->whereRaw('LOWER(name) = ?', [$cityTerm])
                        ->orWhereRaw('LOWER(slug) = ?', [$cityTerm]);
                });
            }
        }
    }

    private function applyCategoryFilter(Builder $query, Request $request, bool $isWorkspaceModel): void
    {
        if ($request->filled('category_id')) {
            $categoryId = (int) $request->input('category_id');
            if ($isWorkspaceModel) {
                $query->where('category_id', $categoryId);
            } else {
                $query->whereHas('workspace', fn (Builder $wq) => $wq->where('category_id', $categoryId));
            }

            return;
        }

        if ($request->filled('category')) {
            $categoryTerm = strtolower(trim((string) $request->input('category')));
            if ($categoryTerm !== '' && $categoryTerm !== 'all') {
                $relation = $isWorkspaceModel ? 'category' : 'workspace.category';
                $query->whereHas($relation, function (Builder $cq) use ($categoryTerm): void {
                    $cq->whereRaw('LOWER(name) = ?', [$categoryTerm])
                        ->orWhereRaw('LOWER(code) = ?', [$categoryTerm]);
                });
            }
        }
    }
}
