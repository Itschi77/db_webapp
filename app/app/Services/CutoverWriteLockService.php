<?php

namespace App\Services;

use App\Models\AdminCutoverWriteLock;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class CutoverWriteLockService
{
    public function status(): array
    {
        if (! Schema::hasTable('admin_cutover_write_locks')) {
            return [
                'enabled' => false,
                'updated_by' => null,
                'enabled_at' => null,
                'disabled_at' => null,
                'reason' => null,
            ];
        }

        $state = AdminCutoverWriteLock::query()->latest('id')->first();

        return [
            'enabled' => (bool) ($state?->enabled ?? false),
            'updated_by' => $state?->updated_by,
            'enabled_at' => $state?->enabled_at,
            'disabled_at' => $state?->disabled_at,
            'reason' => $state?->reason,
        ];
    }

    public function isEnabled(): bool
    {
        return (bool) $this->status()['enabled'];
    }

    public function setEnabled(bool $enabled, string $actor, ?string $reason = null): array
    {
        $state = AdminCutoverWriteLock::query()->create([
            'enabled' => $enabled,
            'updated_by' => $actor,
            'enabled_at' => $enabled ? now() : null,
            'disabled_at' => $enabled ? null : now(),
            'reason' => $reason,
        ]);

        Log::warning('JANUS cutover write lock changed', [
            'enabled' => $enabled,
            'actor' => $actor,
            'reason' => $reason,
        ]);

        return [
            'enabled' => (bool) $state->enabled,
            'updated_by' => $state->updated_by,
            'enabled_at' => $state->enabled_at,
            'disabled_at' => $state->disabled_at,
            'reason' => $state->reason,
        ];
    }
}
