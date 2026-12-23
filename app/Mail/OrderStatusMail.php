<?php

namespace App\Mail;

use App\Models\Order;
use App\Support\Catalog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderStatusMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public string $event,
    ) {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        $subject = match ($this->event) {
            'paid' => "Pembayaran Diterima: Pesanan {$this->order->order_number} — B&V",
            'shipped' => "Pesanan Dikirim: {$this->order->order_number} ({$this->order->courier}) — B&V",
            default => "Pesanan Diterima: {$this->order->order_number} — B&V",
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        $this->order->loadMissing('items');

        $headline = match ($this->event) {
            'paid' => 'Pembayaranmu telah kami terima.',
            'shipped' => 'Pesananmu sedang dalam pengiriman!',
            default => 'Terima kasih, pesananmu sudah kami catat.',
        };

        $intro = match ($this->event) {
            'paid' => "Pembayaran untuk pesanan {$this->order->order_number} telah berhasil diverifikasi. Tim B&V sedang menyiapkan paketmu.",
            'shipped' => "Paket untuk pesanan {$this->order->order_number} telah diserahkan ke kurir {$this->order->courier}.",
            default => "Pesanan {$this->order->order_number} telah kami terima dan sedang menunggu konfirmasi pembayaran.",
        };

        return new Content(
            markdown: 'mail.orders.status',
            with: [
                'order' => $this->order,
                'event' => $this->event,
                'headline' => $headline,
                'intro' => $intro,
                'totalFormatted' => Catalog::rupiah($this->order->total),
                'paymentLabel' => Order::paymentLabel($this->order->payment_method),
                'statusUrl' => $this->order->user_id !== null
                    ? route('account.orders.show', $this->order->order_number)
                    : route('checkout.success', $this->order->order_number),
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
