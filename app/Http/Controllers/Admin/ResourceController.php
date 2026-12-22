<?php

namespace App\Http\Controllers\Admin;

use App\Models\Booking;
use App\Models\Cinema;
use App\Models\Movie;
use App\Models\Schedule;
use App\Models\Snack;
use App\Models\Studio;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ResourceController extends Controller
{
    public function index(string $resource)
    {
        $model = $this->model($resource);

        if ($resource === 'studios') {
            return Studio::query()->with('cinema')->latest()->get()->map(function (Studio $studio) {
                return array_merge($studio->toArray(), ['cinema_name' => $studio->cinema->name]);
            });
        }

        if ($resource === 'schedules') {
            return Schedule::query()->with(['movie', 'studio.cinema'])->latest()->get()->map(function (Schedule $schedule) {
                return array_merge($schedule->toArray(), [
                    'movie_title' => $schedule->movie->title,
                    'studio_name' => $schedule->studio->name,
                    'cinema_name' => $schedule->studio->cinema->name,
                ]);
            });
        }

        if ($resource === 'bookings') {
            Booking::expireOverdue();
        }

        return $model::query()->latest()->get();
    }

    public function stats()
    {
        Booking::expireOverdue();

        return response()->json([
            'movies' => Movie::count(),
            'cinemas' => Cinema::count(),
            'studios' => Studio::count(),
            'schedules' => Schedule::count(),
            'snacks' => Snack::count(),
            'bookings' => Booking::count(),
            'paid_total' => Booking::where('status', 'Berhasil')->sum('total'),
            'unpaid' => Booking::whereIn('status', [Booking::PENDING_PAYMENT, Booking::PENDING_ADMIN])->count(),
        ]);
    }

    public function store(Request $request, string $resource)
    {
        $model = $this->model($resource);
        $data = $this->validated($request, $resource);
        $data = $this->prepareImage($request, $resource, $data);
        $record = $model::create($data);

        return response()->json(['message' => 'Data berhasil ditambahkan.', 'record' => $record], 201);
    }

    public function update(Request $request, string $resource, int $id)
    {
        $model = $this->model($resource);
        $record = $model::findOrFail($id);
        $data = $this->validated($request, $resource, $id);
        $previousImage = $this->imagePath($record, $resource);
        $data = $this->prepareImage($request, $resource, $data);

        $record->update($data);
        $newImage = $this->imagePath($record->fresh(), $resource);
        if ($newImage !== $previousImage) {
            $this->removeImage($previousImage, $resource);
        }

        return response()->json(['message' => 'Perubahan berhasil disimpan.', 'record' => $record->fresh()]);
    }

    public function destroy(string $resource, int $id)
    {
        $model = $this->model($resource);
        $record = $model::findOrFail($id);
        $inUse = match ($resource) {
            'movies' => Schedule::where('movie_id', $id)->exists(),
            'cinemas' => Studio::where('cinema_id', $id)->exists(),
            'studios' => Schedule::where('studio_id', $id)->exists(),
            'schedules' => Booking::where('schedule_id', $id)->exists(),
            default => false,
        };
        if ($inUse) {
            return response()->json(['message' => 'Data masih dipakai jadwal tayang. Hapus atau pindahkan jadwal terkait terlebih dahulu.'], 422);
        }

        $image = $this->imagePath($record, $resource);
        $record->delete();
        $this->removeImage($image, $resource);

        return response()->json(['message' => 'Data berhasil dihapus.']);
    }

    private function model(string $resource): string
    {
        return match ($resource) {
            'movies' => Movie::class,
            'cinemas' => Cinema::class,
            'studios' => Studio::class,
            'schedules' => Schedule::class,
            'snacks' => Snack::class,
            'bookings' => Booking::class,
            default => abort(404),
        };
    }

    private function validated(Request $request, string $resource, ?int $id = null): array
    {
        $rules = match ($resource) {
            'movies' => [
                'title' => ['required', 'string', 'max:255'],
                'synopsis' => ['required', 'string'],
                'trailer_url' => ['nullable', 'url', 'max:2048'],
                'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
                'release_year' => ['required', 'integer', 'min:1888', 'max:2100'],
                'available_from' => ['required', 'date'],
                'genre' => ['required', 'string', 'max:100'],
                'rating' => ['nullable', 'numeric', 'min:0', 'max:10'],
                'age_rating' => ['required', 'in:SU,13+,17+,21+'],
                'category' => ['required', 'in:Reguler,Premier'],
                'poster' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            ],
            'cinemas' => [
                'name' => ['required', 'string', 'max:255', Rule::unique('cinemas', 'name')->ignore($id)],
                'address' => ['required', 'string', 'max:500'],
                'map_url' => ['nullable', 'url', 'max:2048'],
                'distance_km' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            ],
            'studios' => [
                'cinema_id' => ['required', 'integer', 'exists:cinemas,id'],
                'name' => ['required', 'string', 'max:100', Rule::unique('studios', 'name')->where('cinema_id', $request->input('cinema_id'))->ignore($id)],
                'seat_count' => ['required', 'integer', 'min:1', 'max:500'],
            ],
            'schedules' => [
                'movie_id' => ['required', 'integer', 'exists:movies,id'],
                'studio_id' => [
                    'required',
                    'integer',
                    'exists:studios,id',
                    Rule::unique('schedules', 'studio_id')
                        ->where('show_date', $request->input('show_date'))
                        ->where('show_time', $request->input('show_time'))
                        ->ignore($id),
                ],
                'show_date' => [
                    'required',
                    'date',
                    'after_or_equal:today',
                    'after_or_equal:' . (Movie::query()->whereKey($request->input('movie_id'))->value('available_from') ?: today()->toDateString()),
                ],
                'show_time' => ['required', 'date_format:H:i'],
                'price' => ['required', 'integer', 'min:1'],
            ],
            'snacks' => [
                'name' => ['required', 'string', 'max:255', Rule::unique('snacks', 'name')->ignore($id)],
                'price' => ['required', 'integer', 'min:0'],
                'available' => ['required', 'boolean'],
                'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            ],
            'bookings' => [
                'booking_code' => ['required', 'string', 'max:64', Rule::unique('bookings', 'booking_code')->ignore($id)],
                'customer_name' => ['required', 'string', 'max:255'],
                'customer_email' => ['nullable', 'email', 'max:255'],
                'movie_title' => ['required', 'string', 'max:255'],
                'cinema_name' => ['required', 'string', 'max:255'],
                'studio_name' => ['required', 'string', 'max:100'],
                'show_date' => ['required', 'date'],
                'show_time' => ['required', 'date_format:H:i'],
                'seats' => ['required', 'string', 'max:255'],
                'total' => ['required', 'integer', 'min:0'],
                'status' => ['required', Rule::in(Booking::STATUSES)],
                'payment_method' => ['required', 'in:QRIS,Tunai di loket'],
            ],
        };

        return $request->validate($rules, [
            'show_date.after_or_equal' => 'Tanggal jadwal tidak boleh sebelum hari ini atau tanggal mulai tayang film.',
        ]);
    }

    private function prepareImage(Request $request, string $resource, array $data): array
    {
        $fileField = match ($resource) {
            'movies' => 'poster',
            'snacks' => 'photo',
            default => null,
        };

        if ($fileField && $request->hasFile($fileField)) {
            $folder = $resource === 'movies' ? 'posters' : 'snacks';
            $directory = public_path($folder);
            if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
                throw new \RuntimeException('Folder untuk gambar tidak dapat dibuat.');
            }

            $file = $request->file($fileField);
            $filename = Str::uuid() . '.' . $file->extension();
            $file->move($directory, $filename);
            $data[$resource === 'movies' ? 'poster_path' : 'photo_path'] = '/' . $folder . '/' . $filename;
        }

        return Arr::except($data, ['poster', 'photo']);
    }

    private function imagePath($record, string $resource): ?string
    {
        return match ($resource) {
            'movies' => $record->poster_path,
            'snacks' => $record->photo_path,
            default => null,
        };
    }

    private function removeImage(?string $path, string $resource): void
    {
        $folder = $resource === 'movies' ? 'posters' : 'snacks';
        if (!$path || !str_starts_with($path, '/' . $folder . '/')) {
            return;
        }

        $absolutePath = public_path(substr($path, 1));
        if (is_file($absolutePath) && !unlink($absolutePath)) {
            throw new \RuntimeException('Gambar lama tidak dapat dihapus: ' . $path);
        }
    }
}
