<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Services\GeocodingService;

class StoreReportRequest extends FormRequest
{
    protected ?array $geo = null;

    public function authorize(): bool
    {
        return true; // route already uses auth middleware
    }

    public function rules(): array
    {
        return [
            'title' => ['required','string','max:120'],
            'description' => ['nullable','string','max:1000'],
            'category_id' => ['required','exists:categories,id'],
            'road_id' => ['nullable','exists:roads,id'],
            'severity' => ['required','in:low,medium,high'],
            'lat' => ['required','numeric','between:35.7,36.2'],
            'lng' => ['required','numeric','between:14.1,14.7'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $lat = (float) $this->input('lat');
            $lng = (float) $this->input('lng');

            $geo = app(GeocodingService::class)->reverse($lat, $lng);

            if (!$geo) {
                $validator->errors()->add('lat', 'Could not validate location (geocoding failed). Try again.');
                return;
            }

            // Must be Malta
            if (($geo['country_code'] ?? '') !== 'mt') {
                $validator->errors()->add('lat', 'Location must be inside Malta.');
            }

            // Must be on/near a road
            if (empty($geo['road'])) {
                $validator->errors()->add('lat', 'Pin must be on/near a road.');
            }

            $this->geo = $geo;
        });
    }

    protected function passedValidation(): void
    {
        // Merge API fields so controller can store them in DB with $request->validated()
        if ($this->geo) {
            $this->merge([
                'api_road_name' => $this->geo['road'],
                'api_locality' => $this->geo['locality'],
            ]);
        }
    }
}
