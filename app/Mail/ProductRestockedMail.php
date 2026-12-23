<?php

namespace App\Mail;

use App\Models\RestockNotification;
use App\Support\Catalog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ProductRestockedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, mixed>  $product
     */
    public function __construct(
        public RestockNotification $alert,
        public array $product,
    ) {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Tersedia Kembali: {$this->product['name']} ({$this->alert->color} · {$this->alert->size}) — B&V",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.products.restocked',
            with: [
                'productName' => (string) $this->product['name'],
                'color' => $this->alert->color,
                'size' => $this->alert->size,
                'sku' => $this->alert->sku,
                'priceFormatted' => Catalog::rupiah((int) $this->product['price']),
                'availableStock' => Catalog::stockFor($this->product, $this->alert->sku, $this->alert->size),
                'productUrl' => route('products.show', [
                    'slug' => $this->product['slug'],
                    'warna' => $this->alert->sku,
                ]),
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
