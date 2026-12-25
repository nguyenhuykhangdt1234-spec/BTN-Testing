<?php

namespace App\Services;

use App\Exceptions\DomainRuleException;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentService
{
    public function pay(Student $student, Invoice $invoice, string $requestId, string $result): Payment
    {
        if ($invoice->student_id !== $student->id) {
            throw new DomainRuleException('PAY_FORBIDDEN', 'Bạn không có quyền thanh toán hóa đơn này.', 403);
        }

        $existing = Payment::where('request_id', $requestId)->first();
        if ($existing) {
            if ($existing->invoice_id !== $invoice->id || $existing->amount !== $invoice->total_amount) {
                throw new DomainRuleException('PAY_IDEMPOTENCY_CONFLICT', 'Request ID đã được dùng với dữ liệu khác.', 409);
            }
            return $existing;
        }

        if ($invoice->status !== 'unpaid') {
            throw new DomainRuleException('PAY_INVALID_STATE', 'Hóa đơn không ở trạng thái có thể thanh toán.', 409);
        }

        return DB::transaction(function () use ($invoice, $requestId, $result) {
            $payment = Payment::create([
                'transaction_code' => 'PAY-'.now()->format('YmdHis').'-'.Str::upper(Str::random(5)),
                'invoice_id' => $invoice->id,
                'request_id' => $requestId,
                'amount' => $invoice->total_amount,
                'status' => 'pending',
                'simulated_result' => $result,
            ]);

            if ($result === 'success') {
                $payment->update(['status' => 'success', 'completed_at' => now()]);
                $invoice->update(['status' => 'paid', 'paid_amount' => $invoice->total_amount]);
            } elseif ($result === 'failure') {
                $payment->update(['status' => 'cancelled', 'completed_at' => now()]);
            }

            AuditLog::create([
                'action' => 'payment_'.$payment->status,
                'entity' => 'payment',
                'entity_id' => $payment->id,
                'trace_id' => $requestId,
                'metadata' => ['simulated' => true],
            ]);

            return $payment->refresh();
        });
    }

    public function refund(Student $student, Payment $payment): Payment
    {
        $payment->load('invoice');
        if ($payment->invoice->student_id !== $student->id) {
            throw new DomainRuleException('PAY_FORBIDDEN', 'Bạn không có quyền hoàn giao dịch này.', 403);
        }
        if ($payment->status !== 'success' || $payment->refund()->exists()) {
            throw new DomainRuleException('PAY_REFUND_INVALID', 'Giao dịch không đủ điều kiện hoàn tiền.', 409);
        }

        return DB::transaction(function () use ($payment) {
            Refund::create(['payment_id' => $payment->id, 'amount' => $payment->amount, 'reason' => 'Hoàn tiền theo yêu cầu']);
            $payment->update(['status' => 'refunded']);
            $payment->invoice->update(['status' => 'refunded', 'paid_amount' => 0]);
            return $payment->refresh();
        });
    }
}
