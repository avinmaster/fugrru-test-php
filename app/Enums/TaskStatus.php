<?php

namespace App\Enums;

enum TaskStatus: string
{
    case Pending = 'pending';
    case Completed = 'completed';

    /**
     * The assignment's own example payloads use these Russian labels; accept
     * them as input aliases for the canonical English value.
     *
     * @var array<string, self>
     */
    private const RUSSIAN_LABELS = [
        'не выполнена' => self::Pending,
        'выполнена' => self::Completed,
    ];

    /**
     * Resolve a value that may be the canonical enum value (in any case) or
     * one of the Russian aliases above. Returns null if it matches neither.
     */
    public static function fromLabel(string $value): ?self
    {
        $normalized = mb_strtolower(trim($value));

        return self::tryFrom($normalized) ?? self::RUSSIAN_LABELS[$normalized] ?? null;
    }
}
