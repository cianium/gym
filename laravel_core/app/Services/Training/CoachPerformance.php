<?php

declare(strict_types=1);

namespace App\Services\Training;

use App\Models\TrainingProgress;
use Illuminate\Support\Facades\DB;

final class CoachPerformance
{
    public function report(int $coach, ?int $athlete, int $days): array
    {
        $people = DB::table('training_plans as p')->join('users as u', 'u.id', '=', 'p.athlete_id')
            ->where('p.coach_id', $coach)->where('u.role', 'athlete')->where('p.status', '<>', 'draft')
            ->select('u.id','u.name')->distinct()->orderBy('u.name')->get();
        $athlete ??= $people->first()?->id;
        if (!$athlete) return compact('people','athlete','days');
        abort_unless($people->contains('id', $athlete), 404);
        $start = today()->subDays($days - 1);
        $rows = TrainingProgress::query()->where('athlete_id', $athlete)
            ->whereIn('training_plan_id', DB::table('training_plans')->select('id')
                ->where('coach_id', $coach)->where('athlete_id', $athlete)->where('status','<>','draft'))
            ->whereBetween('performed_on', [$start->copy()->subDays($days)->toDateString(), today()->toDateString()])
            ->orderBy('performed_on')->orderBy('id')->cursor();
        $empty = ['sessions'=>0, 'sets'=>0, 'reps'=>0, 'volume'=>0, 'reports'=>0];
        $periods = [$empty, $empty];
        $moves = $daily = $effort = [];
        $last = null;
        foreach ($rows as $row) {
            $i = (int) $row->performed_on->gte($start);
            ++$periods[$i]['reports'];
            if ($i && $row->effort !== null) $effort[] = $row->effort;
            if (empty($row->workout['finished_at'])) continue;
            $date = $row->performed_on->toDateString();
            $last = $date;
            ++$periods[$i]['sessions'];
            foreach ($row->workout['exercises'] as $ex) {
                $key = $ex['exercise_id'] ? 'id:'.$ex['exercise_id'] : 'custom:'.$ex['name'];
                foreach ($ex['sets'] as $set) {
                    $volume = (int) round($set['kg'] * 100) * $set['reps'];
                    ++$periods[$i]['sets'];
                    $periods[$i]['reps'] += $set['reps'];
                    $periods[$i]['volume'] += $volume;
                    if (!$i) continue;
                    $daily[$date] = ($daily[$date] ?? 0) + 1;
                    $moves[$key] ??= ['name'=>$ex['name'],'peak'=>0,'sets'=>0,'reps'=>0,'volume'=>0];
                    $moves[$key]['peak'] = max($moves[$key]['peak'], $set['kg']);
                    ++$moves[$key]['sets'];
                    $moves[$key]['reps'] += $set['reps'];
                    $moves[$key]['volume'] += $volume;
                }
            }
        }
        return compact('people','athlete','days','periods','daily','last','moves') + ['effort'=>collect($effort)->avg()];
    }
}
