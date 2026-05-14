<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $fillable = [
        'user_id',
        'user_name',
        'user_role',
        'action',
        'entity_type',
        'entity_id',
        'entity_name',
        'changes',
    ];

    protected $casts = [
        'changes' => 'array',
    ];


    public function user()
    {
        return $this->belongsTo(User::class);
    }


    public static function record(
        string $action,
        string $entityType,
        int $entityId,
        string $entityName,
        array $changes = []
    ): void {
        $user = auth()->user();

        static::create([
            'user_id'     => $user?->id,
            'user_name'   => $user?->nom ?? 'Système',
            'user_role'   => $user?->role ?? 'user',
            'action'      => $action,
            'entity_type' => $entityType,
            'entity_id'   => $entityId,
            'entity_name' => $entityName,
            'changes'     => $changes ?: null,
        ]);
    }


    public static function buildChanges(array $old, array $new, array $labels): array
    {
        $changes = [];

        foreach ($new as $field => $newVal) {
            $oldVal = $old[$field] ?? null;


            if ($field === 'image') {
                if ($oldVal !== $newVal) {
                    $changes[] = [
                        'field'     => $field,
                        'label'     => $labels[$field] ?? $field,
                        'old_value' => $oldVal ? 'ancienne image' : null,
                        'new_value' => 'nouvelle image',
                    ];
                }
                continue;
            }

            if ((string) $oldVal !== (string) $newVal) {
                $changes[] = [
                    'field'     => $field,
                    'label'     => $labels[$field] ?? $field,
                    'old_value' => $oldVal,
                    'new_value' => $newVal,
                ];
            }
        }

        return $changes;
    }
}
