<?php

namespace App\Models;

use App\Actions\AuditTrail\DispatchAuditTrailWatchNotificationsAction;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Spatie\Activitylog\Models\Activity;

class ActivityLog extends Activity
{
    protected static function booted(): void
    {
        static::created(function (self $activity): void {
            try {
                app(DispatchAuditTrailWatchNotificationsAction::class)->execute($activity);
            } catch (\Throwable $exception) {
                report($exception);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public static function entityTypeOptions(): array
    {
        return [
            User::class => 'User',
            VehicleType::class => 'Vehicle Type',
            BusinessType::class => 'Business Type',
            Region::class => 'Region',
            DeliveryPackageType::class => 'Delivery Package Type',
        ];
    }

    /**
     * @return list<string>
     */
    public static function investigationEvents(): array
    {
        return [
            'created',
            'updated',
            'deleted',
            'banned',
            'frozen',
            'unfrozen',
            'system_action',
        ];
    }

    public function subjectDisplayLabel(): string
    {
        if (blank($this->subject_type)) {
            return '—';
        }

        $entityType = class_basename($this->normalizedSubjectType() ?? (string) $this->subject_type);

        if (! $this->subject instanceof Model) {
            return "{$entityType} #{$this->subject_id}";
        }

        return "{$entityType}: {$this->resolveEntityLabel($this->subject)}";
    }

    public function causerDisplayLabel(): string
    {
        if ($this->causer instanceof Model) {
            return $this->resolveEntityLabel($this->causer);
        }

        return __('backoffice.audit_trail.system_actor').' ('.$this->sourceDisplayLabel().')';
    }

    public function sourceMode(): string
    {
        return filled($this->causer_id) ? 'human' : 'system';
    }

    public function sourceDisplayLabel(): string
    {
        $source = $this->systemSource();

        return __("backoffice.audit_trail.system_source.{$source}", ['value' => $source]);
    }

    public function systemSource(): string
    {
        $source = $this->getExtraProperty('system_source', 'system');

        return is_string($source) && in_array($source, Audit::systemSources(), true)
            ? $source
            : 'system';
    }

    public function scopeApplyInvestigationFilters(Builder $query, array $data): Builder
    {
        return $query
            ->when(
                filled($data['actor_user_id'] ?? null),
                fn (Builder $activityQuery): Builder => $activityQuery
                    ->where('causer_type', static::morphTypeForModelClass(User::class))
                    ->where('causer_id', (string) $data['actor_user_id']),
            )
            ->when(
                filled($data['affected_entity_type'] ?? null),
                fn (Builder $activityQuery): Builder => $activityQuery
                    ->where('subject_type', static::morphTypeForModelClass((string) $data['affected_entity_type'])),
            )
            ->when(
                filled($data['affected_entity_search'] ?? null),
                fn (Builder $activityQuery): Builder => $this->applyAffectedEntitySearch(
                    $activityQuery,
                    (string) $data['affected_entity_search'],
                    isset($data['affected_entity_type']) ? (string) $data['affected_entity_type'] : null,
                ),
            )
            ->when(
                filled($data['entity_id'] ?? null),
                fn (Builder $activityQuery): Builder => $activityQuery
                    ->where('subject_id', 'like', '%'.(string) $data['entity_id'].'%'),
            )
            ->when(
                filled($data['category_search'] ?? null),
                fn (Builder $activityQuery): Builder => $activityQuery
                    ->where('log_name', 'like', '%'.(string) $data['category_search'].'%'),
            )
            ->when(
                filled($data['event'] ?? null),
                fn (Builder $activityQuery): Builder => $activityQuery
                    ->where('event', (string) $data['event']),
            )
            ->when(
                ($data['source_mode'] ?? null) === 'human',
                fn (Builder $activityQuery): Builder => $activityQuery->whereNotNull('causer_id'),
            )
            ->when(
                ($data['source_mode'] ?? null) === 'system',
                fn (Builder $activityQuery): Builder => $activityQuery
                    ->whereNull('causer_id')
                    ->when(
                        filled($data['system_source'] ?? null),
                        fn (Builder $systemQuery): Builder => $systemQuery
                            ->where('properties->system_source', (string) $data['system_source']),
                    ),
            )
            ->when(
                filled($data['from'] ?? null),
                fn (Builder $activityQuery): Builder => $activityQuery
                    ->whereDate('created_at', '>=', (string) $data['from']),
            )
            ->when(
                filled($data['until'] ?? null),
                fn (Builder $activityQuery): Builder => $activityQuery
                    ->whereDate('created_at', '<=', (string) $data['until']),
            );
    }

    protected function applyAffectedEntitySearch(
        Builder $query,
        string $search,
        ?string $entityType = null,
    ): Builder {
        $types = $entityType ? [$entityType] : array_keys(self::entityTypeOptions());

        return $query->where(function (Builder $searchQuery) use ($search, $types): void {
            $searchQuery
                ->where('subject_id', 'like', '%'.$search.'%')
                ->orWhere('subject_type', 'like', '%'.$search.'%');

            foreach ($types as $type) {
                $searchQuery->orWhere(function (Builder $typedQuery) use ($type, $search): void {
                    $typedQuery
                        ->where('subject_type', static::morphTypeForModelClass($type))
                        ->whereHasMorph(
                            'subject',
                            [$type],
                            fn (Builder $subjectQuery): Builder => $this->applySubjectSearch($subjectQuery, $type, $search),
                        );
                });
            }
        });
    }

    protected function applySubjectSearch(Builder $query, string $type, string $search): Builder
    {
        return match ($type) {
            User::class => $query->where(function (Builder $userQuery) use ($search): void {
                $userQuery
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            }),
            VehicleType::class => $query->where(function (Builder $vehicleQuery) use ($search): void {
                $vehicleQuery
                    ->where('name_he', 'like', '%'.$search.'%')
                    ->orWhere('name_en', 'like', '%'.$search.'%');
            }),
            BusinessType::class => $query->where('name', 'like', '%'.$search.'%'),
            Region::class => $query->where(function (Builder $regionQuery) use ($search): void {
                $regionQuery
                    ->where('nameHe', 'like', '%'.$search.'%')
                    ->orWhere('nameEn', 'like', '%'.$search.'%');
            }),
            DeliveryPackageType::class => $query->where(function (Builder $packageQuery) use ($search): void {
                $packageQuery
                    ->where('code', 'like', '%'.$search.'%')
                    ->orWhere('nameHe', 'like', '%'.$search.'%')
                    ->orWhere('nameEn', 'like', '%'.$search.'%');
            }),
            default => $query,
        };
    }

    protected function resolveEntityLabel(Model $entity): string
    {
        return match ($entity::class) {
            User::class => $entity->name ?? $entity->email ?? (string) $entity->getKey(),
            VehicleType::class => $entity->name_en ?? $entity->name_he ?? (string) $entity->getKey(),
            BusinessType::class => $entity->name ?? (string) $entity->getKey(),
            Region::class => $entity->nameEn ?? $entity->nameHe ?? (string) $entity->getKey(),
            DeliveryPackageType::class => $entity->nameEn ?? $entity->nameHe ?? $entity->code ?? (string) $entity->getKey(),
            default => (string) ($entity->name ?? $entity->title ?? $entity->email ?? $entity->getKey()),
        };
    }

    public function normalizedSubjectType(): ?string
    {
        if (blank($this->subject_type)) {
            return null;
        }

        return static::resolveModelClass((string) $this->subject_type);
    }

    public static function morphTypeForModelClass(string $modelClass): string
    {
        return app($modelClass)->getMorphClass();
    }

    public static function resolveModelClass(string $morphType): string
    {
        return Relation::getMorphedModel($morphType) ?? $morphType;
    }
}
