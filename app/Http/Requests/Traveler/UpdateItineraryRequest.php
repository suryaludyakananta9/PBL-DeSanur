<?php

namespace App\Http\Requests\Traveler;

use App\Models\Destination;
use App\Models\Itinerary;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

/**
 * UC-09 Kelola Itinerary: ubah judul, urutan, dan durasi kunjungan.
 * - Hanya pemilik itinerary (ItineraryPolicy, ST-24 / SC-07).
 * - Destinasi tidak boleh duplikat; urutan (sequence) disusun ulang mulai dari 1 (UT-09).
 * - Total waktu tidak boleh melebihi durasi itinerary (UT-08).
 */
class UpdateItineraryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $itinerary = $this->route('itinerary');

        return $itinerary instanceof Itinerary && Gate::allows('update', $itinerary);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['title' => preg_replace('/\s+/u', ' ', trim((string) $this->input('title')))]);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'items' => ['sometimes', 'array', 'min:1', 'max:'.config('desanur.validation.max_picks')],
            'items.*' => ['required', 'array:id,planned_duration'],
            'items.*.id' => ['required', 'integer', 'distinct', 'exists:destinations,id'],
            'items.*.planned_duration' => ['required', 'integer', 'min:15', 'max:600'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => __('Judul itinerary wajib diisi.'),
            'title.min' => __('Judul itinerary minimal 3 karakter.'),
            'items.min' => __('Itinerary minimal berisi 1 destinasi.'),
            'items.*.id.distinct' => __('Destinasi yang sama tidak boleh muncul dua kali dalam satu itinerary.'),
            'items.*.planned_duration.min' => __('Durasi kunjungan minimal 15 menit.'),
            'items.*.planned_duration.max' => __('Durasi kunjungan maksimal 600 menit.'),
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty() || ! is_array($this->input('items'))) {
                return;
            }
            $items = $this->input('items');

            // IDOR / business_logic: hanya destinasi published, atau yang memang sudah ada di itinerary ini.
            $itinerary = $this->route('itinerary');
            $ids = array_map(fn ($i) => (int) $i['id'], $items);
            $allowed = Destination::published()->whereIn('id', $ids)->pluck('id')
                ->merge($itinerary->items()->pluck('destination_id'))->map(fn ($id) => (int) $id)->all();
            foreach ($ids as $k => $id) {
                if (! in_array($id, $allowed, true)) {
                    $validator->errors()->add("items.$k.id", __('Destinasi tidak tersedia untuk ditambahkan ke itinerary.'));

                    return;
                }
            }

            $transfer = (int) config('desanur.planner.transfer_minutes');
            $used = array_sum(array_map(fn ($i) => (int) $i['planned_duration'], $items)) + max(0, count($items) - 1) * $transfer;
            $limit = (int) $this->route('itinerary')->duration_minutes;

            if ($limit > 0 && $used > $limit) {
                $validator->errors()->add('items', __('Total waktu itinerary ±:used menit melebihi durasi :limit menit. Kurangi durasi kunjungan atau hapus destinasi.', ['used' => $used, 'limit' => $limit]));
            }
        }];
    }
}
