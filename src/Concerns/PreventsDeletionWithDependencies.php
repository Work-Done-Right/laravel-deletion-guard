<?php

declare(strict_types=1);

namespace WorkDoneRight\DeletionGuard\Concerns;

use Illuminate\Database\Eloquent\Relations\Relation;
use WorkDoneRight\DeletionGuard\Exceptions\DeletionBlockedException;

trait PreventsDeletionWithDependencies
{
    use DiscoversModelRelations;

    protected static function bootPreventsDeletionWithDependencies(): void
    {
        static::deleting(function ($model) {
            if (
                method_exists($model, 'isForceDeleting') &&
                $model->isForceDeleting() &&
                config('deletion-guard.allow_force_delete')
            ) {
                return;
            }

            // Check for blockers first
            $blockers = $model->deletionBlockers();

            if (! empty($blockers)) {
                throw DeletionBlockedException::withBlockers($blockers);
            }

            // Only cascade if no blockers (deletion will succeed)
            $model->handleCascadeDeletions();
        });
    }

    protected function handleCascadeDeletions(): void
    {
        // Handle explicit mode cascades
        if (method_exists($this, 'deletionDependencies')) {
            foreach ($this->deletionDependencies() as $relation => $config) {
                if (is_int($relation)) {
                    continue;
                }

                if (($config['cascade'] ?? false) === true) {
                    $this->cascadeDeleteRelation($relation, $config['withTrashed'] ?? false);
                }
            }
        }

        // Handle docblock mode cascades
        foreach ($this->docblockCascades() as $cascade) {
            $this->cascadeDeleteRelation($cascade['relation'], $cascade['withTrashed']);
        }
    }

    protected function cascadeDeleteRelation(string $relation, bool $withTrashed = false): void
    {
        $query = $this->$relation();

        if (! $query instanceof Relation) {
            return;
        }

        // Apply withTrashed if specified
        if ($withTrashed && is_callable([$query, 'withTrashed'])) {
            $query = $query->withTrashed();
        }

        // Get all related models and delete them
        $query->get()->each(function ($model) use ($withTrashed) {
            // If withTrashed is enabled, force delete everything (including already trashed)
            // Otherwise use normal delete
            if ($withTrashed && method_exists($model, 'forceDelete')) {
                $model->forceDelete();
            } else {
                $model->delete();
            }
        });
    }

    public function deletionBlockers(): array
    {
        return config('deletion-guard.mode') === 'docblock'
            ? $this->docblockBlockers()
            : $this->explicitBlockers();
    }

    protected function explicitBlockers(): array
    {
        if (! method_exists($this, 'deletionDependencies')) {
            return [];
        }

        $blockers = [];

        foreach ($this->deletionDependencies() as $relation => $config) {
            if (is_int($relation)) {
                $relation = $config;
                $config = [];
            }

            // Skip if cascade is enabled (will be handled during deletion)
            if (($config['cascade'] ?? false) === true) {
                continue;
            }

            $query = $this->$relation();

            if (! $query instanceof Relation) {
                continue;
            }

            if (($config['withTrashed'] ?? false) && is_callable([$query, 'withTrashed'])) {
                $query = $query->withTrashed();
            }

            // Apply custom condition if provided
            if (isset($config['condition']) && is_callable($config['condition'])) {
                $query = $config['condition']($query);
            }

            // Check if records exist
            $count = $query->count();

            if ($count > 0) {
                $message = $config['message'] ?? "Cannot delete due to related {$relation}.";

                // Add count to message if enabled
                if ($config['includeCount'] ?? config('deletion-guard.include_count', true)) {
                    $message = $this->formatMessageWithCount($message, $relation, $count);
                }

                $blockers[] = [
                    'relation' => $relation,
                    'message' => $message,
                    'count' => $count,
                ];
            }
        }

        return $blockers;
    }

    protected function formatMessageWithCount(string $message, string $relation, int $count): string
    {
        // If message already contains count placeholder, replace it
        if (str_contains($message, ':count')) {
            return str_replace(':count', (string) $count, $message);
        }

        // Otherwise append count to message
        return "{$message} ({$count} ".\Str::plural('record', $count).')';
    }

    protected function docblockBlockers(): array
    {
        $blockers = [];

        foreach ($this->discoverRelations() as $name => $method) {
            $doc = $method->getDocComment() ?: '';

            if (! str_contains($doc, '@deleteBlocker')) {
                continue;
            }

            // Skip if cascade is enabled (will be handled during deletion)
            if (str_contains($doc, '@cascade')) {
                continue;
            }

            $query = $this->$name();

            if ($query instanceof Relation) {
                // Apply withTrashed if specified
                if (str_contains($doc, '@withTrashed') && is_callable([$query, 'withTrashed'])) {
                    $query = $query->withTrashed();
                }

                // Note: @condition would require eval() which is unsafe, so we skip it for docblock mode

                $count = $query->count();

                if ($count > 0) {
                    preg_match('/@deleteMessage\s+(.*)/', $doc, $matches);
                    $message = $matches[1] ?? $this->friendlyMessage($name);

                    // Check if count should be included
                    $includeCount = ! str_contains($doc, '@noCount');

                    if ($includeCount && config('deletion-guard.include_count', true)) {
                        $message = $this->formatMessageWithCount($message, $name, $count);
                    }

                    $blockers[] = [
                        'relation' => $name,
                        'message' => $message,
                        'count' => $count,
                    ];
                }
            }
        }

        return $blockers;
    }

    protected function docblockCascades(): array
    {
        if (config('deletion-guard.mode') !== 'docblock') {
            return [];
        }

        $cascades = [];

        foreach ($this->discoverRelations() as $name => $method) {
            $doc = $method->getDocComment() ?: '';

            if (str_contains($doc, '@deleteBlocker') && str_contains($doc, '@cascade')) {
                $cascades[] = [
                    'relation' => $name,
                    'withTrashed' => str_contains($doc, '@withTrashed'),
                ];
            }
        }

        return $cascades;
    }

    protected function friendlyMessage(string $relation): string
    {
        return 'Cannot delete because related '.
            str_replace('_', ' ', \Str::snake($relation)).
            ' exist.';
    }
}
