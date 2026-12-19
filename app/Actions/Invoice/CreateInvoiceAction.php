<?php

namespace App\Actions\Invoice;

use App\DTO\Invoice\InvoiceData;
use App\DTO\Invoice\RecurringInvoiceData;
use App\Http\Requests\Invoice\StoreInvoiceRequest;
use App\Repositories\Invoice\InvoiceRepository;
use App\Services\Invoice\InvoiceCodeService;
use App\Services\Invoice\InvoiceNotificationService;
use App\Services\Invoice\InvoiceRecurringService;
use App\Services\Invoice\InvoiceStockService;
use Illuminate\Support\Facades\DB;
use Throwable;
use App\Services\Invoice\DocumentSequenceService;
use App\Exceptions\InsufficientStockException;

class CreateInvoiceAction
{
    public function __construct(
        protected InvoiceRepository $invoiceRepository,
        protected InvoiceCodeService $codeService,
        protected InvoiceStockService $stockService,
        protected InvoiceRecurringService $recurringService,
        protected InvoiceNotificationService $notificationService,
        protected DocumentSequenceService $documentSequenceService
    ) {}

    public function handle(StoreInvoiceRequest $request): array
    {
        try {
            $userId = auth()->id();
            $invoiceData = InvoiceData::fromRequest($request, $userId);
            $normalizedItems = $invoiceData->items;

            $isFirstInvoice = false;

            $invoice = DB::transaction(function () use ($invoiceData, $normalizedItems, $userId, $request) {
                $invoice = $this->invoiceRepository->create(
                    $invoiceData->toCreateAttributes($this->codeService->generate())
                );

                $isFirstInvoice = DB::table('invoices')
                    ->where('user_id', $userId)
                    ->count() === 1;

                if (!empty($invoiceData->convert_to_invoice)) {
                    DB::table('estimates')
                        ->where('estimate_code', $invoiceData->estimate_code)
                        ->update([
                            'status' => 'converted',
                            'invoice_code' => $invoice->invoice_code,
                            'invoice_number' => $invoice->invoice_number,
                        ]);
                }

                $this->documentSequenceService->generate(auth()->id(), 'invoice');

                $this->stockService->reduceForItems($userId, $normalizedItems);

                $recurringData = RecurringInvoiceData::fromRequest($request);
                if ($recurringData !== null) {
                    $this->recurringService->syncForInvoice($invoice->invoice_id, $userId, $recurringData);
                }

                if ($invoiceData->sendStatus) {
                    $this->notificationService->queueEmail($userId, $invoice->invoice_id, $invoice->invoice_code);
                    $this->invoiceRepository->markAsSubmitted($invoice->invoice_id);
                }

                return $invoice;
            });

            return [
                'status' => 200,
                'error' => 0,
                'message' => 'Invoice Saved Successfully!',
                'invoice_code' => $invoice->invoice_code,
                'is_first_invoice' => $isFirstInvoice,
            ];
        } catch (InsufficientStockException $e) {

            return [
                'status' => 200,
                'error' => 2,
                'errors' => [
                    'stock' => [$e->getMessage()],
                ],
                'message' => $e->getMessage(),
            ];
        } catch (Throwable $e) {

            logger()->error('Invoice create failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'status' => 500,
                'error' => 1,
                'errors' => [
                    'general' => ['Something went wrong while saving the invoice.'],
                ],
                'message' => 'Something went wrong while saving the invoice.',
            ];
        }
    }
}
