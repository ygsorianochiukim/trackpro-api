<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewPhotoController extends Controller
{
    private const PREFIX = 'review-photo:';

    public function index(): JsonResponse
    {
        $photos = Setting::whereLike('key', self::PREFIX.'%')->get()
            ->filter(fn (Setting $setting) => !empty($setting->value['image']))
            ->mapWithKeys(fn (Setting $setting) => [
                substr($setting->key, strlen(self::PREFIX)) => self::photo($setting->value['image']),
            ]);

        return response()->json(['data' => (object) $photos->all()]);
    }

    public function update(Request $request, string $review): JsonResponse
    {
        $extensions = implode('|', Media::IMAGE_MIMES);
        $data = $request->validate([
            'image' => ['present', ...Media::pathRule(), 'regex:#\.(?:'.$extensions.')$#iD'],
        ]);
        $image = $data['image'];
        Setting::put(self::PREFIX.$review, ['image' => $image]);

        return response()->json(['data' => self::photo($image)]);
    }

    private static function photo(?string $image): array
    {
        return ['image' => $image, 'image_url' => $image ? Media::url($image) : null];
    }
}
