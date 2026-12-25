<?php

namespace App\Services;

use App\Contracts\InvoiceSynchronizer;
use App\Models\Invoice;
use App\Models\Student;
use App\Models\Term;

class InvoiceService implements InvoiceSynchronizer
{
    public function __construct(private readonly TuitionCalculator $calculator) {}

    public function sync(Student $student, Term $term): Invoice
    {
        $credits = $student->registrations()
            ->where('status', 'active')
            ->whereHas('section', fn ($query) => $query->where('term_id', $term->id))
            ->with('section.course')
            ->get()
            ->sum(fn ($registration) => $registration->section->course->credits);

        $amounts = $this->calculator->calculate(
            $credits,
            (int) $student->credit_balance,
        );

        $invoice = Invoice::firstOrNew(['student_id' => $student->id, 'term_id' => $term->id]);
        if ($invoice->exists && in_array($invoice->status, ['paid', 'refunded'], true)) {
            return $invoice;
        }

        $invoice->fill([
            'invoice_code' => $invoice->invoice_code ?: 'INV-'.$term->code.'-'.$student->student_code,
            'base_amount' => $amounts['base'],
            'credit_balance' => $amounts['creditBalance'],
            'total_amount' => $amounts['total'],
            'status' => $amounts['total'] > 0 ? 'unpaid' : 'paid',
        ])->save();

        return $invoice->refresh();
    }
}
