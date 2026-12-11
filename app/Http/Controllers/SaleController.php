<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Sale;
use App\Services\SalesService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class SaleController extends Controller
{
    public function __construct(private SalesService $service) {}

    public function index(Request $request)
    {
        $from = $request->date('from') ?? today()->startOfMonth();
        $to = $request->date('to') ?? today()->endOfMonth();
        $proofStatus = $request->input('proof_status');

        $baseRange = Sale::whereDate('sale_date', '>=', $from)
            ->whereDate('sale_date', '<=', $to);

        $missingProofCount = (clone $baseRange)
            ->where('status', 'completed')
            ->whereIn('payment_method', ['transfer', 'qris'])
            ->whereNull('payment_proof')
            ->count();

        $query = Sale::withTotal()
            ->with(['cashier', 'paymentProofUploader', 'updater'])
            ->whereDate('sale_date', '>=', $from)
            ->whereDate('sale_date', '<=', $to)
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('invoice_number', 'like', "%{$s}%")
                ->orWhere('payment_reference', 'like', "%{$s}%")))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($proofStatus === 'missing', fn ($q) => $q->where('status', 'completed')
                ->whereIn('payment_method', ['transfer', 'qris'])
                ->whereNull('payment_proof'))
            ->when($proofStatus === 'uploaded', fn ($q) => $q->whereNotNull('payment_proof'));

        $sales = (clone $query)->latest('sale_date')->latest('id')->paginate(25)->withQueryString();
        $summary = (clone $query)->where('status', 'completed')->get();

        return view('sales.index', [
            'sales' => $sales,
            'from' => $from,
            'to' => $to,
            'proofStatus' => $proofStatus,
            'missingProofCount' => $missingProofCount,
            'summaryCount' => $summary->count(),
            'summaryTotal' => $summary->sum(fn ($s) => $s->total()),
        ]);
    }

    public function show(Sale $sale)
    {
        $sale->load([
            'items.productUnit.product',
            'items.productUnit.unit',
            'items.productBatch',
            'cashier',
            'voider',
            'updater',
            'paymentProofUploader',
            'journals.lines.account',
        ]);

        return view('sales.show', compact('sale'));
    }

    public function invoice(Sale $sale)
    {
        $sale->load(['items.productUnit.product', 'items.productUnit.unit', 'items.productBatch', 'cashier']);

        return view('sales.invoice', compact('sale'));
    }

    public function uploadProof(Request $request, Sale $sale)
    {
        if (! $sale->requiresPaymentProof()) {
            throw ValidationException::withMessages([
                'proof' => 'Transaksi tunai (Cash) tidak memerlukan bukti pembayaran Transfer/QRIS.',
            ]);
        }

        $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'proof.required' => 'Pilih atau tempel (Ctrl+V) gambar bukti pembayaran terlebih dahulu.',
            'proof.mimes' => 'Bukti pembayaran harus berupa gambar JPG, PNG, atau WebP.',
            'proof.max' => 'Ukuran bukti pembayaran maksimal 2 MB.',
        ]);

        $oldPath = $sale->payment_proof;
        $newPath = $request->file('proof')->store('payment-proofs/sales', 'public');

        try {
            AuditLog::withoutAuditing(function () use ($sale, $newPath) {
                $sale->update([
                    'payment_proof' => $newPath,
                    'payment_proof_uploaded_by' => auth()->id(),
                    'payment_proof_uploaded_at' => now(),
                    'updated_by' => auth()->id(),
                ]);
            });

            AuditLog::record(
                'upload_proof',
                $sale,
                ($oldPath ? 'Ganti' : 'Upload') . " bukti pembayaran {$sale->invoice_number} ({$sale->paymentLabel()})",
                ['payment_proof' => $oldPath],
                ['payment_proof' => $newPath],
            );

            if ($oldPath && $oldPath !== $newPath) {
                Storage::disk('public')->delete($oldPath);
            }
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($newPath);
            throw $e;
        }

        return back()->with('success', "Bukti pembayaran untuk {$sale->invoice_number} berhasil disimpan.");
    }

    public function void(Request $request, Sale $sale)
    {
        $data = $request->validate(['void_reason' => ['required', 'string', 'max:255']]);

        $this->service->void($sale, $data['void_reason']);

        return back()->with('success', "Transaksi {$sale->invoice_number} dibatalkan. Stok dikembalikan dan jurnal pembalik dibuat.");
    }
}
