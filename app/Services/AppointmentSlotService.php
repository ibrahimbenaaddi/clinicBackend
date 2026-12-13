<?php

namespace App\Services;

use App\Http\Resources\AvailableSlotResource;
use App\Models\AppointmentSlot;
use App\Traits\Searchable;
use App\Traits\LogError;
use Throwable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AppointmentSlotService
{
    use LogError, Searchable;

    private int $patients_per_day = 40;
    private static array $validStatus = [
        'available',
        'full',
        'blocked',
        'cancelled',
    ];

    public function getAllSlots(Request $request)
    {
        try {
            $query = AppointmentSlot::query()->with('doctor');
            $query = self::whereQuery($query, $request, 'status', self::$validStatus);
            if ($request->filled('search')) {
                $term = '%' . $request->query('search') . '%';
                $query->where(function ($q) use ($term) {
                    $q->WhereHas('doctor.user', function ($uq) use ($term) {
                        $uq->where('firstname', 'like', $term)
                            ->orWhere('lastname',  'like', $term);
                    });
                });
            }
            $query = $this->sortByDate($query, $request);
            $page = self::limitThePages($query, $request);
            return $query->latest()->paginate(self::$perPage, ['*'], 'page', $page);
        } catch (Throwable $e) {
            self::theLog('getAllAppointments', 'AppointmentService', $e);
            return false;
        }
    }

    public function createSlot(array $credentials): AppointmentSlot|false
    {
        try {
            DB::beginTransaction();

            $startDate = Carbon::parse($credentials['start_date']);
            $endDate = Carbon::parse($credentials['end_date']);
            $days = (int) $startDate->diffInDays($endDate) + 1;

            $credentials['max_patients'] = $this->patients_per_day *  $days;

            $slot = AppointmentSlot::create($credentials);
            $slot->load(['doctor']);
            DB::commit();
            return $slot;
        } catch (Throwable $e) {
            DB::rollBack();
            self::theLog('createSlot', 'AppointmentSlotService', $e);
            return false;
        }
    }

    public function getSlot(int $slotId): AppointmentSlot|false
    {
        try {
            return AppointmentSlot::with('doctor')->findOrFail($slotId);
        } catch (Throwable $e) {
            self::theLog('getSlot', 'AppointmentSlotService', $e);
            return false;
        }
    }

    public function updateSlot(array $credentials, int $slotId): AppointmentSlot|false
    {
        try {
            DB::beginTransaction();

            $slot = AppointmentSlot::with('doctor')->findOrFail($slotId);

            if (array_key_exists('start_date', $credentials) && array_key_exists('end_date', $credentials)) {
                if ($slot->appointments()->exists()) {
                    DB::rollBack(); // you can't change date    
                    return false;
                }
            }

            if (! $slot->update($credentials)) {
                DB::rollBack();
                return false;
            }

            $slot->refresh();
            $slot->load('doctor');

            DB::commit();
            return $slot;
        } catch (Throwable $e) {
            DB::rollBack();
            self::theLog('updateSlot', 'AppointmentSlotService', $e);
            return false;
        }
    }

    public function deleteSlot(int $slotId): bool
    {
        try {
            DB::beginTransaction();

            $slot = AppointmentSlot::findOrFail($slotId);

            if (! $slot->delete()) {
                DB::rollBack();
                return false;
            }

            DB::commit();
            return true;
        } catch (Throwable $e) {
            DB::rollBack();
            self::theLog('deleteSlot', 'AppointmentSlotService', $e);
            return false;
        }
    }

    public function availableByDoctor(Request $request, int $doctorId)
    {
        try {
            $query = AppointmentSlot::query()->with('doctor')
                ->where('doctor_id', $doctorId)
                ->where('status', 'available')
                ->orderBy('start_date');
            $uniqueSlots = $this->sortByDate($query, $request)->get()->unique(function ($slot) {
                return $slot->start_date->format('Y-m-d');
            });
            $grouped = $uniqueSlots->groupBy(fn($slot) => $slot->start_date->toDateString())
                ->map(fn($day) => AvailableSlotResource::collection($day));
            return $grouped;
        } catch (Throwable $e) {
            self::theLog('availableByDoctor', 'AppointmentSlotService', $e);
            return false;
        }
    }

    public function getAllByDoctor(Request $request, int $doctorId)
    {
        try {
            $query = AppointmentSlot::query()->with('doctor')->where('doctor_id', $doctorId);
            $query = $this->sortByDate($query, $request);
            $page = self::limitThePages($query, $request);
            return $query->latest()->paginate(self::$perPage, ['*'], 'page', $page);
        } catch (Throwable $e) {
            self::theLog('getAllByDoctor', 'AppointmentSlotService', $e);
            return false;
        }
    }

    private function sortByDate(Builder $query, Request $request): Builder
    {
        if ($request->filled('date')) {
            $query->whereDate('start_time', $request->query('date'));
        } elseif ($request->filled('from') || $request->filled('to')) {
            $query->when($request->filled('from'), fn($q) => $q->whereDate('start_time', '>=', $request->query('from')))
                ->when($request->filled('to'), fn($q) => $q->whereDate('start_time', '<=', $request->query('to')));
        }
        return $query;
    }
}
