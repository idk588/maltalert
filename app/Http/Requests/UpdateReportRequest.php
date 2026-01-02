<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Services\GeocodingService;

class UpdateReportRequest extends FormRequest
{
    protected ?array $geo = null;

    public function authorize(): bool
    {
        return true; // ownership is checked in controller
    }

    public function rules(): array
    {
        return [
            'title' => ['required','string','max:120'],
            'description' => ['nullable','string','max:1000'],
            'category_id' => ['required','exists:categories,id'],
            'road_id' => ['nullable','exists:roads,id'],
            'severity' => ['required','in:low,medium,high'],
            'status' => ['required','in:active,resolved'],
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

            if (($geo['country_code'] ?? '') !== 'mt') {
                $validator->errors()->add('lat', 'Location must be inside Malta.');
            }

            if (empty($geo['road'])) {
                $validator->errors()->add('lat', 'Pin must be on/near a road.');
            }

            $this->geo = $geo;
        });
    }

    protected function passedValidation(): void
    {
        if ($this->geo) {
            $this->merge([
                'api_road_name' => $this->geo['road'],
                'api_locality' => $this->geo['locality'],
            ]);
        }
    }
}
