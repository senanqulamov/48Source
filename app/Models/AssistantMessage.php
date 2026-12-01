<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One question to the built-in helper and the answer it gave. */
class AssistantMessage extends Model
{
    protected $fillable = ['user_id', 'question', 'lang', 'kind', 'topic', 'confident', 'answer', 'helpful'];

    protected $attributes = ['topic' => null, 'confident' => true, 'helpful' => null];

    protected function casts(): array
    {
        return ['answer' => 'array', 'confident' => 'boolean', 'helpful' => 'boolean'];
    }
}
