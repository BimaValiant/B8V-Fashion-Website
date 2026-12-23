<?php

namespace App\Mail;

use App\Models\OrderReturnRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReturnRequestReviewedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public OrderReturnRequest $returnRequest,
    ) {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        $orderNumber = $this->returnRequest->order?->order_number ?? '';
        $decision = $this->returnRequest->status === OrderReturnRequest::STATUS_APPROVED ? 'Disetujui' : 'Ditolak';

        return new Envelope(
            subject: "Pengajuan {$this->returnRequest->typeLabel()} {$decision}: {$orderNumber} — B&V",
        );
    }

    public function content(): Content
    {
        $this->returnRequest->loadMissing(['order', 'item']);

        $isApproved = $this->returnRequest->status === OrderReturnRequest::STATUS_APPROVED;

        return new Content(
            markdown: 'mail.orders.return-reviewed',
            with: [
                'returnRequest' => $this->returnRequest,
                'order' => $this->returnRequest->order,
                'item' => $this->returnRequest->item,
                'isApproved' => $isApproved,
                'orderUrl' => $this->returnRequest->order
                    ? route('account.orders.show', $this->returnRequest->order->order_number).'#pengajuan'
                    : route('home'),
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
