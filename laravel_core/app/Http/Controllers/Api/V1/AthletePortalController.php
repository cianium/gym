<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Models\TrainingPlan;
use App\Models\Order;
use App\Models\TrainingProgress;
use App\Policies\OrderPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AthletePortalController
{
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        return response()->json(['athlete' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'phone' => $user->phone, 'phone_verified' => (bool) $user->phone_verified_at], 'csrfToken' => $request->session()->token()]);
    }

    public function orders(Request $request, OrderPolicy $policy): JsonResponse
    {
        $athlete = $request->user();
        if (! $athlete->phone_verified_at) {
            return response()->json([
                'error' => 'برای مشاهده سوابق خرید، تأیید مالکیت شماره موبایل الزامی است.',
                'code' => 'VERIFIED_PHONE_REQUIRED',
            ], 403);
        }
        $filters = $request->validate(['page' => ['sometimes', 'integer', 'min:1', 'max:100000']]);
        $orders = $policy->visibleTo($athlete)->with('items:id,order_id,title,type,qty')
            ->orderByDesc('created_at')->orderByDesc('id')
            ->simplePaginate(20, ['*'], 'page', $filters['page'] ?? 1);
        // Intentionally omit access tokens, postal addresses and financial secrets.
        return response()->json(['orders' => $orders->getCollection()->map(static fn (Order $order): array => [
            'id' => $order->id,
            'number' => $order->order_number,
            'payment_status' => $order->payment_status,
            'fulfillment_status' => $order->fulfillment_status,
            'amount_toman' => (int) $order->total_amount_toman,
            'created_at' => $order->created_at?->toIso8601String(),
            'items' => $order->items->map(static fn ($item): array => [
                'title' => $item->title, 'type' => $item->type, 'qty' => (int) $item->qty,
            ])->all(),
        ]), 'has_more' => $orders->hasMorePages()]);
    }

    public function plans(Request $request): JsonResponse
    {
        return response()->json([
            'today' => today()->toDateString(),
            'plans' => TrainingPlan::query()->where('athlete_id', $request->user()->id)
                ->where('status', 'published')->orderByDesc('created_at')
                ->get(['id', 'title', 'description', 'sessions', 'starts_on', 'ends_on'])->each(static function (TrainingPlan $plan): void {
                    $plan->session_version = self::version($plan);
                }),
        ]);
    }

    private static function version(TrainingPlan $plan): string
    {
        return hash('sha256', json_encode($plan->sessions, JSON_THROW_ON_ERROR));
    }

    public function progress(Request $request): JsonResponse
    {
        return response()->json(['progress' => TrainingProgress::where('athlete_id', $request->user()->id)
            ->orderByDesc('performed_on')->orderByDesc('updated_at')->orderByDesc('id')->limit(100)->get()]);
    }

    public function saveProgress(Request $request): JsonResponse
    {
        $data = $request->validate([
            'training_plan_id' => ['required', 'integer'],
            'performed_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'session_day' => ['required', 'string', 'max:80'],
            'effort' => ['nullable', 'integer', 'between:1,10'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'workout' => ['sometimes', 'required', 'array:action,revision,version,exercise,set,kg,reps,rest'],
            'workout.action' => ['required_with:workout', 'in:add,edit,remove,finish'],
            'workout.version' => ['required_with:workout', 'string', 'size:64'],
            'workout.revision' => ['required_with:workout', 'integer', 'min:0'],
            'workout.exercise' => ['required_if:workout.action,add,edit,remove', 'integer', 'between:0,39'],
            'workout.set' => ['required_if:workout.action,edit,remove', 'integer', 'between:0,29'],
            'workout.kg' => ['required_if:workout.action,add,edit', 'numeric', 'between:0,2000', 'decimal:0,2'],
            'workout.reps' => ['required_if:workout.action,add,edit', 'integer', 'between:1,9999'],
            'workout.rest' => ['required_if:workout.action,add', 'integer', 'between:0,600'],
        ]);
        return DB::transaction(function () use ($request, $data): JsonResponse {
            $plan = TrainingPlan::where('athlete_id', $request->user()->id)
                ->where('status', 'published')->lockForUpdate()->find($data['training_plan_id']);
            if (! $plan) return response()->json(['error' => 'برنامه معتبر نیست.'], 404);
            $days = collect($plan->sessions ?? [])->pluck('day')->all();
            if (! in_array($data['session_day'], $days, true)) {
                return response()->json(['error' => 'روز تمرینی در برنامه وجود ندارد.'], 422);
            }
            $date = $data['performed_on'];
            if (($plan->starts_on && $date < $plan->starts_on->format('Y-m-d'))
                || ($plan->ends_on && $date > $plan->ends_on->format('Y-m-d'))) {
                return response()->json(['error' => 'تاریخ گزارش خارج از بازه برنامه است.'], 422);
            }
            $key = [
                'athlete_id' => $request->user()->id,
                'training_plan_id' => $plan->id,
                'performed_on' => $date,
                'session_day' => $data['session_day'],
            ];
            if (isset($data['workout'])) {
                $session = collect($plan->sessions)->first(fn ($item) => $item['day'] === $data['session_day']);
                return $this->recordSet($key, $plan, $session, $data['workout']);
            }
            $entry = TrainingProgress::updateOrCreate($key, ['effort' => $data['effort'] ?? null, 'notes' => $data['notes'] ?? null]);
            return response()->json(['progress' => $entry]);
        }, 3);
    }

    // Called inside the same plan lock as manual progress updates.
    private function recordSet(array $key, TrainingPlan $plan, array $session, array $cmd): JsonResponse
    {
        $entry = TrainingProgress::firstOrNew($key);
        $version = self::version($plan);
        $log = $entry->workout ?? [
            'version' => $version, 'revision' => 0, 'started_at' => now()->toIso8601String(),
            'finished_at' => null, 'rest' => 90,
            'exercises' => array_map(static fn ($ex) => [
                'name' => $ex['name'], 'exercise_id' => $ex['exercise_id'] ?? null, 'sets' => [],
            ], array_values($session['exercises'])),
        ];
        if ($version !== $cmd['version'] || $version !== $log['version']
            || $log['revision'] !== (int) $cmd['revision'] || $log['finished_at']) {
            return response()->json(['error' => 'برنامه یا گزارش تغییر کرده یا پایان یافته است. صفحه را تازه کنید.'], 409);
        }
        if ($cmd['action'] === 'finish') {
            if (! collect($log['exercises'])->contains(fn ($ex) => count($ex['sets']) > 0)) {
                return response()->json(['error' => 'ابتدا یک ست ثبت کنید.'], 422);
            }
            $log['finished_at'] = now()->toIso8601String();
        } else {
            $index = (int) $cmd['exercise'];
            if (! isset($log['exercises'][$index])) {
                return response()->json(['error' => 'حرکت در این روز وجود ندارد.'], 422);
            }
            $sets = &$log['exercises'][$index]['sets'];
            $position = $cmd['action'] === 'add' ? count($sets) : (int) $cmd['set'];
            if ($position >= 30 || ($cmd['action'] !== 'add' && ! isset($sets[$position]))) {
                return response()->json(['error' => 'شماره ست نامعتبر است یا به سقف ۳۰ ست رسیده‌اید.'], 422);
            }
            if ($cmd['action'] === 'remove') {
                array_splice($sets, $position, 1);
            } else {
                $sets[$position] = ['kg' => (float) $cmd['kg'], 'reps' => (int) $cmd['reps']];
                if ($cmd['action'] === 'add') {
                    $log['rest'] = (int) $cmd['rest'];
                }
            }
            unset($sets);
        }
        ++$log['revision'];
        $entry->workout = $log;
        $entry->save();
        return response()->json(['progress' => $entry]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $response = response()->json(['ok' => true]);
        // Expire browser order credentials before a shared device is used by
        // another customer. Existing links can still be recovered explicitly.
        foreach (array_keys($request->cookies->all()) as $name) {
            if (preg_match('/^wl_order_token_[a-zA-Z0-9_-]{1,80}$/D', $name)) {
                $response->withoutCookie($name, '/');
            }
        }
        return $response;
    }
}
