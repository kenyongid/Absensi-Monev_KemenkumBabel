<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class OutsourcingHistory
{
    public static function change(User $worker, ?int $company): void
    {
        $today = now(WorkCalendar::TIMEZONE)->toDateString();
        $placements = DB::table('outsourcing_placements')->where('user_id', $worker->id)->whereNull('ends_before');
        $pending = (clone $placements)->where('starts_on', '>=', $today);
        $pending->delete();
        $placements->where('starts_on', '<', $today)->update(['ends_before' => $today]);
        if ($company !== null && $worker->role === 'user') {
            DB::table('outsourcing_placements')->insert([
                'user_id' => $worker->id, 'outsourcing_company_id' => $company,
                'starts_on' => now(WorkCalendar::TIMEZONE)->addDay()->toDateString(),
            ]);
        }
    }

    public static function records(Builder $query, User $viewer, string $start = 'date', string $end = 'date'): Builder
    {
        if ($viewer->role !== 'outsourcing') {
            return $query;
        }
        $company = $viewer->employee?->outsourcing_company_id;
        if ($company === null) {
            return $query->whereRaw('1 = 0');
        }
        $model = $query->getModel();
        return $query->whereExists(function ($placement) use ($company, $model, $start, $end) {
            $placement->selectRaw('1')->from('outsourcing_placements')
                ->where('outsourcing_company_id', $company)
                ->whereColumn('user_id', $model->qualifyColumn('user_id'))
                ->whereColumn('starts_on', '<=', $model->qualifyColumn($start))
                ->where(fn ($q) => $q->whereNull('ends_before')->orWhereColumn('ends_before', '>', $model->qualifyColumn($end)));
        });
    }
}
