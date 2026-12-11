<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** An answer an administrator taught the helper, in one or more of the three languages. */
class AssistantNote extends Model
{
    use \App\Models\Concerns\LocalTimes;

    public const LANGS = ['en' => 'English', 'az' => 'Azərbaycanca', 'ru' => 'Русский'];

    protected $fillable = ['question_en', 'answer_en', 'question_az', 'answer_az', 'question_ru', 'answer_ru', 'keywords', 'is_active', 'created_by'];

    protected $attributes = ['question_en' => null, 'answer_en' => null, 'question_az' => null, 'answer_az' => null, 'question_ru' => null, 'answer_ru' => null, 'keywords' => null, 'is_active' => true, 'created_by' => null];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** The languages this note is written in. @return array<int, string> */
    public function langs(): array
    {
        return array_values(array_filter(array_keys(self::LANGS), fn ($l) => trim((string) $this->{"question_$l"}) !== '' && trim((string) $this->{"answer_$l"}) !== ''));
    }
}
