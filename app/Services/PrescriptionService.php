<?php

namespace App\Services;

use App\Models\Prescription;
use App\Traits\Searchable;
use App\Traits\LogError;
use Throwable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PrescriptionService
{
    use LogError, Searchable;

    public function getAllPrescription(Request $request)
    {
        try {
            $query = Prescription::query()->with(['record.appointment.doctor', 'record.appointment.patient']);
            $query = $this->search($query, $request);
            $page = self::limitThePages($query, $request);
            return $query->latest()->paginate(self::$perPage, ['*'], 'page', $page);
        } catch (Throwable $e) {
            self::theLog('getAllPrescription', 'PrescriptionService', $e);
            return false;
        }
    }

    public function createPrescription(array $credentials): Prescription|false
    {
        try {
            DB::beginTransaction();

            $prescription = Prescription::create($credentials);

            $prescription->load(['record.appointment.doctor', 'record.appointment.patient']);
            DB::commit();
            return $prescription;
        } catch (Throwable $e) {
            DB::rollBack();
            self::theLog('createPrescription', 'PrescriptionService', $e);
            return false;
        }
    }

    public function getPrescription(int $prescriptionId): Prescription|false
    {
        try {
            return Prescription::with(['record.appointment.doctor', 'record.appointment.patient'])->findOrFail($prescriptionId);
        } catch (Throwable $e) {
            self::theLog('getPrescription', 'PrescriptionService', $e);
            return false;
        }
    }

    public function updatePrescription(array $credentials, int $prescriptionId): Prescription|false
    {
        try {
            DB::beginTransaction();

            $prescription = Prescription::with('record')->findOrFail($prescriptionId);

            if (! $prescription->update($credentials)) {
                DB::rollBack();
                return false;
            }

            $prescription->refresh();
            $prescription->load(['record.appointment.doctor', 'record.appointment.patient']);

            DB::commit();
            return $prescription;
        } catch (Throwable $e) {
            DB::rollBack();
            self::theLog('updatePrescription', 'PrescriptionService', $e);
            return false;
        }

    }

    public function deletePrescription(int $prescriptionId): bool
    {
        try {
            DB::beginTransaction();

            $prescription = Prescription::with('record')->findOrFail($prescriptionId);
            if (! $prescription->delete()) {
                DB::rollBack();
                return false;
            }

            DB::commit();
            return true;
        } catch (Throwable $e) {
            DB::rollBack();
            self::theLog('deletePrescription', 'PrescriptionService', $e);
            return false;
        }
    }

    public function getAllByDoctor(Request $request, int $doctorId)
    {
        try {
            $query = Prescription::query()->with(['record.appointment.doctor', 'record.appointment.patient'])
                ->whereHas('record.appointment.doctor', function ($uq) use ($doctorId) {
                    $uq->where('doctor_id', $doctorId);
                });
            $query = $this->search($query, $request);
            $page = self::limitThePages($query, $request);
            return $query->latest()->paginate(self::$perPage, ['*'], 'page', $page);
        } catch (Throwable $e) {
            self::theLog('getAllByDoctor', 'PrescriptionService', $e);
            return false;
        }
    }

    public function getAllByPatient(Request $request, int $patientId)
    {
        try {
            $query = Prescription::query()->with(['record.appointment.doctor', 'record.appointment.patient'])
                ->whereHas('record.appointment.patient', function ($uq) use ($patientId) {
                    $uq->where('patient_id', $patientId);
                });
            $query = $this->search($query, $request);
            $page = self::limitThePages($query, $request);
            return $query->latest()->paginate(self::$perPage, ['*'], 'page', $page);
        } catch (Throwable $e) {
            self::theLog('getAllByPatient', 'PrescriptionService', $e);
            return false;
        }
    }

    private function search(Builder $query, Request $request): Builder
    {
        if ($request->filled('search')) {
            $term = '%' . $request->query('search') . '%';
            $query->where(function ($q) use ($term) {
                $q->WhereHas('record.appointment.doctor.user', function ($uq) use ($term) {
                    $uq->where('firstname', 'like', $term)
                        ->orWhere('lastname',  'like', $term);
                })
                    ->orWhereHas('record.appointment.patient.user', function ($uq) use ($term) {
                        $uq->where('firstname', 'like', $term)
                            ->orWhere('lastname',  'like', $term);
                    });
            });
        }
        return $query;
    }
}
