<?php

namespace App\Http\Controllers;

use App\Models\DemoRequest;
use App\Support\Notifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Takes the "Ask for a demo" form of the public page. */
class DemoRequestController extends Controller
{
    public function __invoke(Request $request): JsonResponse|RedirectResponse
    {
        // A field people never see. Only a script fills it in, and it gets the same answer as a person.
        if (! $request->filled('website')) {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:120'],
                'company' => ['required', 'string', 'max:160'],
                'email' => ['required', 'email', 'max:190'],
                'phone' => ['nullable', 'string', 'max:40'],
                'note' => ['nullable', 'string', 'max:2000'],
            ], [
                'name.required' => 'Enter your name.',
                'company.required' => 'Enter your company.',
                'email.required' => 'Enter an email address.',
                'email.email' => 'Enter an email address.',
            ]);

            $demo = DemoRequest::create($data + ['locale' => app()->getLocale()]);
            Notifier::admins("{$demo->name} from {$demo->company} asked for a demo.", route('demos.index', [], false), 'General');
        }

        return $request->expectsJson()
            ? response()->json(['ok' => true])
            : redirect()->to(route('home').'#contact')->with('demo_sent', true);
    }
}
