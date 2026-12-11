<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QualificationQuestion extends Model
{
    use \App\Models\Concerns\LocalTimes;

    public const TYPES = ['text' => 'Text', 'number' => 'Number', 'yes_no' => 'Yes or no', 'choice' => 'One of a list', 'file' => 'Document upload'];

    protected $fillable = ['section', 'text', 'help', 'type', 'options', 'is_required', 'weight', 'position', 'is_active'];

    protected $attributes = ['section' => 'General', 'help' => null, 'type' => 'text', 'options' => null, 'is_required' => true, 'weight' => 1, 'position' => 0, 'is_active' => true];

    protected function casts(): array
    {
        return ['options' => 'array', 'is_required' => 'boolean', 'is_active' => 'boolean', 'weight' => 'integer', 'position' => 'integer'];
    }
}
