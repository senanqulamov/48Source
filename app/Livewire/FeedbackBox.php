<?php

namespace App\Livewire;

use App\Livewire\Concerns\Page;
use App\Models\FeatureFlag;
use App\Models\Feedback;
use App\Support\Notifier;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * The feedback window that opens on a double click anywhere in the application.
 * The page sends where the person was and what they pointed at; they add the words and, if they want, a picture.
 */
class FeedbackBox extends Component
{
    use Page, WithFileUploads;

    public string $kind = 'problem';

    public string $message = '';

    public $file = null;

    /** @var array<string, mixed> the moment of the double click, cleaned */
    public array $ctx = [];

    #[On('feedback-at')]
    public function at(array $ctx = []): void
    {
        if (! FeatureFlag::isOn('feedback')) {
            return;
        }
        $text = fn ($k, $max) => mb_substr(trim((string) (is_scalar($ctx[$k] ?? null) ? $ctx[$k] : '')), 0, $max);
        $num = fn ($k) => max(0, min(100000, (int) (is_numeric($ctx[$k] ?? null) ? $ctx[$k] : 0)));
        $url = $text('url', 500);
        $this->ctx = [
            // Only a path inside the application is kept, never another site.
            'url' => str_starts_with($url, '/') && ! str_starts_with($url, '//') ? $url : '/',
            'title' => $text('title', 190), 'element' => $text('element', 300), 'path' => $text('path', 300),
            'x' => $num('x'), 'y' => $num('y'), 'w' => $num('w'), 'h' => $num('h'), 'scroll' => $num('scroll'),
            'theme' => in_array($ctx['theme'] ?? '', ['light', 'dark'], true) ? $ctx['theme'] : '', 'agent' => $text('agent', 300),
        ];
        $this->reset('message', 'file');
        $this->resetValidation();
        $this->kind = 'problem';
        $this->open('feedback');
    }

    public function send(): void
    {
        $me = $this->me();
        $this->message = trim($this->message);
        $this->validate([
            'kind' => 'required|in:'.implode(',', array_keys(Feedback::KINDS)),
            'message' => 'required|string|min:3|max:4000',
            'file' => 'nullable|file|mimes:png,jpg,jpeg,webp,pdf|max:5120',
        ], ['message.required' => 'Write a few words first.', 'message.min' => 'Write a few words first.', 'file.mimes' => 'Attach a picture (PNG, JPG, WEBP) or a PDF.', 'file.max' => 'The file is larger than 5 MB.']);
        if (! $this->ctx || ! FeatureFlag::isOn('feedback')) {
            return;
        }
        $limit = 'feedback:'.$me->id;
        if (RateLimiter::tooManyAttempts($limit, 12)) {
            $this->toast('You sent a lot of feedback in a short time. Try again in a few minutes.', 'alert');

            return;
        }
        RateLimiter::hit($limit, 600);

        $path = $name = null;
        if ($this->file) {
            $name = mb_substr($this->file->getClientOriginalName(), 0, 190);
            $path = $this->file->storeAs('feedback', Str::uuid().'.'.strtolower($this->file->getClientOriginalExtension() ?: $this->file->extension()), 'local');
        }
        $fb = Feedback::create(['user_id' => $me->id, 'kind' => $this->kind, 'message' => $this->message, 'url' => $this->ctx['url'], 'page_title' => $this->ctx['title'] ?: null,
            'element' => $this->ctx['element'] ?: null, 'context' => $this->ctx + ['role' => $me->role, 'locale' => $me->locale], 'file_path' => $path, 'file_name' => $name]);
        Notifier::admins('New feedback from '.$me->name.': '.Str::limit($fb->message, 80), route('feedback.index'), 'Feedback');

        $this->reset('message', 'file', 'ctx');
        $this->close();
        $this->toast('Thank you. Your feedback was sent to the administrators.');
    }

    public function render()
    {
        return view('livewire.feedback-box', ['kinds' => Feedback::KINDS, 'on' => FeatureFlag::isOn('feedback')]);
    }
}
