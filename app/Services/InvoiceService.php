<?php

namespace App\Services;

use App\Models\Invoice;
use App\Traits\Searchable;
use App\Traits\LogError;
use Throwable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    use LogError, Searchable;
    private static array $validMethodPayment = [
        'cash',
        'card',
        'insurance',
        'bank_transfer'
    ];
    private static array $validStatus = [
        'pending',
        'paid',
        'cancelled',
        'refunded',
        'overdue'
    ];
    public function getAllInvoices(Request $request)
    {
        try {
            $query = Invoice::query()->with(['appointment.doctor.user', 'appointment.patient.user']);
            $query = self::whereQuery($query, $request, 'status', self::$validStatus);
            $query = self::whereQuery($query, $request, 'payment_method', self::$validMethodPayment);
            $query = $this->filter($query, $request);
            $page = self::limitThePages($query, $request);
            return $query->latest()->paginate(self::$perPage, ['*'], 'page', $page);
        } catch (Throwable $e) {
            self::theLog('getAllInvoices', 'InvoiceService', $e);
            return false;
        }
    }

    public function createInvoice(array $credentials): Invoice|false
    {
        try {
            DB::beginTransaction();

            $invoice = Invoice::create($credentials);
            $invoice->load(['appointment.doctor', 'appointment.patient']);

            DB::commit();
            return $invoice;
        } catch (Throwable $e) {
            self::theLog('createInvoice', 'InvoiceService', $e);
            return false;
        }
    }

    public function getInvoice(int $invoiceId): Invoice|false
    {
        try {
            return Invoice::with(['appointment.doctor', 'appointment.patient'])->findOrFail($invoiceId);
        } catch (Throwable $e) {
            self::theLog('getInvoice', 'InvoiceService', $e);
            return false;
        }
    }

    public function updateInvoice(array $credentials, int $invoiceId): Invoice|false
    {
        try {
            DB::beginTransaction();

            $invoice = Invoice::with(['appointment.doctor', 'appointment.patient'])->findOrFail($invoiceId);

            if (! $invoice->update($credentials)) {
                DB::rollBack();
                return false;
            }

            $invoice->refresh();
            $invoice->load(['appointment.doctor', 'appointment.patient']);

            DB::commit();
            return $invoice;
        } catch (Throwable $e) {
            DB::rollBack();
            self::theLog('updateInvoice', 'InvoiceService', $e);
            return false;
        }
    }

    public function deleteInvoice(int $invoiceId): bool
    {
        try {
            DB::beginTransaction();

            $invoice = Invoice::with(['appointment.doctor', 'appointment.patient'])->findOrFail($invoiceId);
            if (! $invoice->delete()) {
                DB::rollBack();
                return false;
            }

            DB::commit();
            return true;
        } catch (Throwable $e) {
            DB::rollBack();
            self::theLog('deleteInvoice', 'InvoiceService', $e);
            return false;
        }
    }

    public function getAllByPatient(Request $request, int $patientId)
    {
        try {
            $query = Invoice::query()->with(['appointment.doctor', 'appointment.patient'])
                ->whereHas('appointment.patient', function ($q) use ($patientId) {
                    $q->where('patient_id', $patientId);
                });
            $query = self::whereQuery($query, $request, 'status', self::$validStatus);
            $query = self::whereQuery($query, $request, 'payment_method', self::$validMethodPayment);
            $query = $this->filter($query, $request);
            $page = self::limitThePages($query, $request);
            return $query->latest()->paginate(self::$perPage, ['*'], 'page', $page);
        } catch (Throwable $e) {
            self::theLog('getAllByPatient', 'InvoiceService', $e);
            return false;
        }
    }

    public function getAllByDoctor(Request $request, int $doctorId)
    {
        try {
            $query = Invoice::query()->with(['appointment.doctor', 'appointment.patient'])
                ->whereHas('appointment.doctor', function ($q) use ($doctorId) {
                    $q->where('doctor_id', $doctorId);
                });
            $query = self::whereQuery($query, $request, 'status', self::$validStatus);
            $query = self::whereQuery($query, $request, 'payment_method', self::$validMethodPayment);
            $query = $this->filter($query, $request);
            $page = self::limitThePages($query, $request);
            return $query->latest()->paginate(self::$perPage, ['*'], 'page', $page);
        } catch (Throwable $e) {
            self::theLog('getAllByDoctor', 'InvoiceService', $e);
            return false;
        }
    }

    private function filter(Builder $query, Request $request): Builder
    {
        if ($request->filled('min_amount')) {
            $query->where('amount', '>=', (float) $request->query('min_amount'));
        }
        if ($request->filled('max_amount')) {
            $query->where('amount', '<=', (float) $request->query('max_amount'));
        }
        if ($request->filled('search')) {
            $term = '%' . $request->query('search') . '%';
            $query->where(function ($q) use ($term) {
                $q->WhereHas('appointment.doctor.user', function ($uq) use ($term) {
                    $uq->where('firstname', 'like', $term)
                        ->orWhere('lastname',  'like', $term);
                })
                    ->orWhereHas('appointment.patient.user', function ($uq) use ($term) {
                        $uq->where('firstname', 'like', $term)
                            ->orWhere('lastname',  'like', $term);
                    });
            });
        }
        return $query;
    }
}