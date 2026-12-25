<?php

namespace App\Http\Controllers;

use App\Exceptions\DomainRuleException;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Term;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function __construct(private readonly InvoiceService $invoices, private readonly PaymentService $payments) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->role === 'student', 403);
        $student = $request->user()->student;
        $term = Term::where('is_active', true)->firstOrFail();
        $invoice = $this->invoices->sync($student, $term)->load('payments.refund');
        return view('billing.index', ['invoice' => $invoice, 'requestId' => (string) Str::uuid()]);
    }

    public function pay(Request $request, Invoice $invoice): RedirectResponse
    {
        abort_unless($request->user()->role === 'student', 403);
        $data = $request->validate(['request_id' => ['required', 'string', 'max:64'], 'result' => ['required', 'in:success,failure,timeout']]);
        try {
            $payment = $this->payments->pay($request->user()->student, $invoice, $data['request_id'], $data['result']);
            return back()->with('success', $payment->status === 'success'
                ? 'Thanh toán thành công.'
                : 'Giao dịch đã được ghi nhận với trạng thái '.strtoupper($payment->status).'.');
        } catch (DomainRuleException $exception) {
            return back()->withErrors(['payment' => "{$exception->errorCode}: {$exception->getMessage()}"]);
        }
    }

    public function refund(Request $request, Payment $payment): RedirectResponse
    {
        abort_unless($request->user()->role === 'student', 403);
        try {
            $this->payments->refund($request->user()->student, $payment);
            return back()->with('success', 'Yêu cầu hoàn tiền đã được xử lý thành công.');
        } catch (DomainRuleException $exception) {
            return back()->withErrors(['payment' => "{$exception->errorCode}: {$exception->getMessage()}"]);
        }
    }
}
