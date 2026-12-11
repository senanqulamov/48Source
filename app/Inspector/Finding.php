<?php

namespace App\Inspector;

/** One thing the Inspector found wrong: which record, what it should be, what is stored. */
final class Finding
{
    public function __construct(
        public readonly string $key,
        public readonly string $area,
        public readonly string $severity,
        public readonly string $subjectType,
        public readonly int $subjectId,
        public readonly ?string $ref,
        public readonly ?string $docType,
        public readonly string $unit,
        public readonly ?string $expected,
        public readonly ?string $found,
        public readonly ?string $note = null,
    ) {}

    public function id(): string
    {
        return $this->key.'|'.$this->subjectType.'|'.$this->subjectId;
    }
}
