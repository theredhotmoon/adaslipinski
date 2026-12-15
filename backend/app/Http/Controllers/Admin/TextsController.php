<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\SiteTexts;
use Illuminate\Http\{JsonResponse, Request};
use Illuminate\Validation\ValidationException;

/** Section-heading overrides for the public site (see SiteTexts). */
class TextsController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json([
            'keys' => SiteTexts::KEYS,
            'values' => (object) SiteTexts::all(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $request->validate(['values' => ['present', 'array']]);
        $values = $request->input('values');

        // Keys contain dots ("budget.title"), which Laravel's rule paths would read as
        // nesting — so the map's shape is checked by hand.
        foreach ($values as $key => $perLocale) {
            $field = "values[{$key}]";
            if (! in_array($key, SiteTexts::KEYS, true) || ! is_array($perLocale)) {
                throw ValidationException::withMessages([$field => 'Unknown text key.']);
            }
            foreach ($perLocale as $locale => $value) {
                if (! in_array($locale, SiteTexts::LOCALES, true)) {
                    throw ValidationException::withMessages([$field => "Unknown locale [{$locale}]."]);
                }
                if ($value !== null && (! is_string($value) || mb_strlen($value) > 500)) {
                    throw ValidationException::withMessages([$field => 'Must be text up to 500 characters.']);
                }
            }
        }

        SiteTexts::update($values);

        return $this->show();
    }
}
