<?php

namespace App\Support\Subscriptions;

use App\Models\SubscriptionFeature;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionPlanVersion;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionPlanService
{
    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array{code:string,value:mixed}>  $features
     */
    public function createPlan(array $data, array $features = [], mixed $actor = null): SubscriptionPlan
    {
        return DB::transaction(function () use ($data, $features, $actor) {
            $plan = SubscriptionPlan::create($this->planAttributes($data));

            $featureValues = $this->normalizeFeatures($features);
            $this->syncFeatures($plan, $featureValues);

            $version = $this->createVersion($plan, [
                'monthly_price' => $data['monthly_price'],
                'annual_price' => $data['annual_price'] ?? null,
                'currency' => $data['currency'] ?? 'TZS',
                'trial_days' => $data['trial_days'] ?? 0,
                'feature_configuration' => $featureValues,
                'effective_from' => $data['effective_from'] ?? now(),
                'notes' => $data['notes'] ?? null,
            ], $actor);

            $plan->update(['current_version_id' => $version->id]);
            $plan->refresh();

            AuditLogger::log('subscription.plan.created', 'subscription_plan', (string) $plan->id, null, $plan->toArray());

            return $plan;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array{code:string,value:mixed}>  $features
     */
    public function updatePlan(SubscriptionPlan $plan, array $data, array $features = [], mixed $actor = null): SubscriptionPlan
    {
        return DB::transaction(function () use ($plan, $data, $features, $actor) {
            $before = $plan->toArray();

            $plan->update($this->planAttributes($data, $plan));

            $featureValues = $features !== []
                ? $this->normalizeFeatures($features)
                : $plan->planFeatures()->with('feature')->get()->mapWithKeys(function ($pivot) {
                    return [$pivot->feature->code => $pivot->feature_value];
                })->all();

            if ($features !== []) {
                $this->syncFeatures($plan, $featureValues);
            }

            $priceChanged = array_key_exists('monthly_price', $data)
                && round((float) $data['monthly_price'], 2) !== round((float) $before['monthly_price'], 2);

            $versionData = [
                'monthly_price' => $data['monthly_price'] ?? $plan->monthly_price,
                'annual_price' => array_key_exists('annual_price', $data) ? $data['annual_price'] : $plan->annual_price,
                'currency' => $data['currency'] ?? $plan->currency,
                'trial_days' => $data['trial_days'] ?? $plan->trial_days,
                'feature_configuration' => $featureValues,
                'effective_from' => $data['effective_from'] ?? now(),
                'notes' => $data['notes'] ?? null,
            ];

            if ($priceChanged) {
                $version = $this->createVersion($plan, $versionData, $actor);
                $plan->update(['current_version_id' => $version->id]);
                $plan->refresh();
            } else {
                $version = $this->currentVersionFor($plan);
            }

            AuditLogger::log('subscription.plan.updated', 'subscription_plan', (string) $plan->id, $before, $plan->toArray());

            return $plan;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createVersion(SubscriptionPlan $plan, array $data, mixed $actor = null): SubscriptionPlanVersion
    {
        $lastVersion = $plan->versions()->max('version_number') ?? 0;

        $version = SubscriptionPlanVersion::create([
            'subscription_plan_id' => $plan->id,
            'version_number' => $lastVersion + 1,
            'monthly_price' => $data['monthly_price'],
            'annual_price' => $data['annual_price'] ?? null,
            'currency' => $data['currency'] ?? $plan->currency,
            'trial_days' => $data['trial_days'] ?? 0,
            'feature_configuration' => $data['feature_configuration'] ?? null,
            'effective_from' => $data['effective_from'] ?? now(),
            'effective_until' => $data['effective_until'] ?? null,
            'created_by_user_id' => is_object($actor) ? ($actor->id ?? null) : null,
            'notes' => $data['notes'] ?? null,
        ]);

        AuditLogger::log('subscription.plan_version.created', 'subscription_plan_version', (string) $version->id, null, $version->toArray());

        return $version;
    }

    public function currentVersionFor(SubscriptionPlan $plan): ?SubscriptionPlanVersion
    {
        if ($plan->current_version_id) {
            $version = SubscriptionPlanVersion::find($plan->current_version_id);

            if ($version) {
                return $version;
            }
        }

        return $plan->versions()
            ->where(fn ($q) => $q->whereNull('effective_until')->orWhere('effective_until', '>', now()))
            ->orderByDesc('version_number')
            ->first();
    }

    /**
     * @param  array<int, array{code:string,value:mixed}>  $features
     * @return array<string, mixed>
     */
    protected function normalizeFeatures(array $features): array
    {
        $codes = collect($features)->pluck('code')->filter()->all();

        if ($codes === []) {
            return [];
        }

        $definitions = SubscriptionFeature::query()->whereIn('code', $codes)->get()->keyBy('code');

        if ($definitions->count() !== count(array_unique($codes))) {
            throw ValidationException::withMessages([
                'features' => 'One or more selected features are invalid.',
            ]);
        }

        return collect($features)->mapWithKeys(function (array $feature) use ($definitions) {
            $definition = $definitions->get($feature['code']);
            $value = $feature['value'];

            $value = match ($definition->value_type) {
                'integer' => is_numeric($value) ? (int) $value : null,
                'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE),
                default => $value,
            };

            if ($value === null) {
                throw ValidationException::withMessages([
                    'features' => "Invalid value for feature {$definition->code}.",
                ]);
            }

            return [$definition->code => $value];
        })->all();
    }

    /**
     * @param  array<string, mixed>  $featureValues
     */
    protected function syncFeatures(SubscriptionPlan $plan, array $featureValues): void
    {
        $sync = [];

        foreach ($featureValues as $code => $value) {
            $feature = SubscriptionFeature::query()->where('code', $code)->firstOrFail();
            $sync[$feature->id] = ['feature_value' => json_encode($value)];
        }

        $plan->features()->sync($sync);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function planAttributes(array $data, ?SubscriptionPlan $plan = null): array
    {
        $attributes = collect($data)
            ->only([
                'code', 'name', 'description', 'monthly_price', 'annual_price', 'currency',
                'trial_days', 'is_active', 'is_public', 'sort_order',
            ])
            ->all();

        if ($plan) {
            unset($attributes['code']);
        }

        if ($plan && array_key_exists('is_active', $attributes)) {
            $attributes['is_active'] = filter_var($attributes['is_active'], FILTER_VALIDATE_BOOLEAN);
        }

        if ($plan && array_key_exists('is_public', $attributes)) {
            $attributes['is_public'] = filter_var($attributes['is_public'], FILTER_VALIDATE_BOOLEAN);
        }

        return $attributes;
    }
}
