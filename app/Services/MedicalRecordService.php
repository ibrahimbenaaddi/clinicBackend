<?php

namespace App\services;

use App\Models\MedicalRecord;
use App\Traits\Searchable;
use App\Traits\LogError;
use Throwable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MedicalRecordService
{
    use LogError, Searchable;

    public function getAllMedicalRecords(Request $request)
    {
        try {
            $query = MedicalRecord::query()->with(['appointment.doctor', 'appointment.patient']);
            $query = $this->search($query, $request);
            $page = self::limitThePages($query, $request);
            return $query->latest()->paginate(self::$perPage, ['*'], 'page', $page);
        } catch (Throwable $e) {
            self::theLog('getAllMedicalRecords', 'MedicalRecordService', $e);
            return false;
        }
    }

    public function createMedicalRecord(array $credentials): MedicalRecord|false
    {
        try {
            DB::beginTransaction();

            $medicalRecord = MedicalRecord::create($credentials);
            $medicalRecord->load(['appointment.doctor', 'appointment.patient']);
            DB::commit();
            return $medicalRecord;
        } catch (Throwable $e) {
            DB::rollBack();
            self::theLog('createMedicalRecord', 'MedicalRecordService', $e);
            return false;
        }
    }

    public function getMedicalRecord(int $recordId): MedicalRecord|false
    {
        try {
            return MedicalRecord::with(['appointment.doctor', 'appointment.patient'])->findOrFail($recordId);
        } catch (Throwable $e) {
            self::theLog('getMedicalRecord', 'MedicalRecordService', $e);
            return false;
        }
    }

    public function updateMedicalRecord(array $credentials, int $recordId): MedicalRecord|false
    {
        try {
            DB::beginTransaction();

            $record = MedicalRecord::with('appointment')->findOrFail($recordId);

            if (! $record->update($credentials)) {
                DB::rollBack();
                return false;
            }

            $record->refresh();
            $record->load(['appointment.doctor', 'appointment.patient']);

            DB::commit();
            return $record;
        } catch (Throwable $e) {
            DB::rollBack();
            self::theLog('updateMedicalRecord', 'MedicalRecordService', $e);
            return false;
        }
    }

    public function deleteMedicalRecord(int $recordId): bool
    {
        try {
            DB::beginTransaction();

            $record = MedicalRecord::with('appointment')->findOrFail($recordId);

            if (! $record->delete()) {
                DB::rollBack();
                return false;
            }

            DB::commit();
            return true;
        } catch (Throwable $e) {
            DB::rollBack();
            self::theLog('deleteMedicalRecord', 'MedicalRecordService', $e);
            return false;
        }
    }

    public function getAllByDoctor(Request $request, int $doctorId)
    {
        try {
            $query = MedicalRecord::query()->with(['appointment.doctor', 'appointment.patient'])
                ->whereHas('appointment.doctor', function ($q) use ($doctorId) {
                    $q->where('doctor_id', $doctorId);
                });
            $query = $this->search($query, $request);
            $page = self::limitThePages($query, $request);
            return $query->latest()->paginate(self::$perPage, ['*'], 'page', $page);
        } catch (Throwable $e) {
            self::theLog('getAllByDoctor', 'MedicalRecordService', $e);
            return false;
        }
    }

    public function getAllByPatient(Request $request, int $patientId)
    {
        try {
            $query = MedicalRecord::query()->with(['appointment.doctor', 'appointment.patient'])
                ->whereHas('appointment.patient', function ($q) use ($patientId) {
                    $q->where('patient_id', $patientId);
                });
            $query = $this->search($query, $request);
            $page = self::limitThePages($query, $request);
            return $query->latest()->paginate(self::$perPage, ['*'], 'page', $page);
        } catch (Throwable $e) {
            self::theLog('getAllByPatient', 'MedicalRecordService', $e);
            return false;
        }
    }

    private function search(Builder $query, Request $request): Builder
    {
        if ($request->filled('diagnosis_code')) {
            $query->where('diagnosis_code', 'like', '%' . $request->query('diagnosis_code') . '%');
        }
        if ($request->filled('search')) {
            $term = '%' . $request->query('search') . '%';
            $query->where(function ($q) use ($term) {
                $q->where('clinical_notes', 'like', $term)
                    ->orWhere('symptoms', 'like', $term)
                    ->orWhereHas('appointment.doctor.user', function ($uq) use ($term) {
                        $uq->where('firstname', 'like', $term)
                            ->orWhere('lastname', 'like', $term);
                    })
                    ->orWhereHas('appointment.patient.user', function ($uq) use ($term) {
                        $uq->where('firstname', 'like', $term)
                            ->orWhere('lastname', 'like', $term);
                    });
            });
        }
        return $query;
    }
}
