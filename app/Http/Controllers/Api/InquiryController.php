<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Throwable;

class InquiryController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        if ($request->filled('botcheck')) {
            return response()->json(['success' => true]);
        }

        $data = $request->validate([
            'subject' => ['required', 'string', 'max:200', 'not_regex:/[\r\n]/'],
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:80'],
            'company' => ['nullable', 'string', 'max:200'],
            'vehicles' => ['nullable', 'string', 'max:80'],
            'inquiry_type' => ['nullable', 'string', 'max:100'],
            'solution' => ['nullable', 'string', 'max:160'],
            'bundle' => ['nullable', 'string', 'max:160'],
            'bundle_price' => ['nullable', 'string', 'max:80'],
            'message' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $body = collect($data)->except('subject')->filter(fn ($value) => $value !== null)
            ->map(fn ($value, $field) => ucfirst(str_replace('_', ' ', $field)).": {$value}")
            ->implode("\n\n");
        $unavailable = 'Email delivery is temporarily unavailable. Please try again or contact TrackPro directly.';

        if (app()->isProduction() && in_array(config('mail.default'), ['log', 'array'], true)) {
            return response()->json(['message' => $unavailable], 503);
        }

        try {
            Mail::raw($body, fn (Message $message) => $message
                ->to(config('mail.inquiry_to'))
                ->replyTo($data['email'])
                ->subject($data['subject']));
        } catch (Throwable $error) {
            report($error);

            return response()->json(['message' => $unavailable], 503);
        }

        return response()->json(['success' => true]);
    }
}
