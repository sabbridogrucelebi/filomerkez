<?php

namespace App\Mail;

use App\Support\Mail\CorporateMailTemplate;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Symfony\Component\Mime\Email;

/**
 * Tüm modüllerde ortak kullanılan kurumsal HTML e-posta şablonu (Mehmet Çelebi Turizm).
 */
class CorporateMail extends Mailable
{
    /**
     * @param  array<string, string>  $details  Tablo hâlinde gösterilecek özet alanlar (ör. Plaka => 42 ABC 123)
     * @param  list<array{disk?: string, path: string, name: string, mime?: string|null}>  $files
     * @param  array{name: string, title: string, company: string, phone: string, mobile: string, email: string, website: string, address: string, disclaimer: string}|null  $signature  Otomatik kurumsal imza
     */
    public function __construct(
        public readonly string $mailSubject,
        public readonly string $heading,
        public readonly string $bodyText,
        public readonly Address $sender,
        public readonly ?Address $replyToAddress = null,
        public readonly array $details = [],
        public readonly array $files = [],
        public readonly ?array $signature = null,
    ) {
        $plain = $this->plainText();

        // Logolar maile gömülür (CID): alıcının istemcisi dış bağlantı açmadan da görür.
        // Düz metin sürümü de eklenir: yalnızca HTML içeren iletiler spam filtrelerinde puan kaybeder.
        $this->withSymfonyMessage(static function (Email $message) use ($plain): void {
            $message->text($plain, 'utf-8');
            foreach ([CorporateMailTemplate::LOGO_WHITE => 'logo-white.png', CorporateMailTemplate::LOGO_COLOR => 'logo-color.png'] as $cid => $file) {
                $path = resource_path('brand/'.$file);
                if (is_file($path)) {
                    $message->embedFromPath($path, $cid, 'image/png');
                }
            }
        });
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: $this->sender,
            replyTo: $this->replyToAddress !== null ? [$this->replyToAddress] : [],
            subject: $this->mailSubject,
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: $this->renderCorporateHtml(),
        );
    }

    /** @return list<Attachment> */
    public function attachments(): array
    {
        $out = [];
        foreach ($this->files as $f) {
            $att = Attachment::fromStorageDisk($f['disk'] ?? 'local', $f['path'])->as($f['name']);
            if (! empty($f['mime'])) {
                $att = $att->withMime($f['mime']);
            }
            $out[] = $att;
        }

        return $out;
    }

    /** HTML ile aynı içeriğin düz metin hâli (multipart/alternative) */
    private function plainText(): string
    {
        $lines = [$this->heading, '', trim($this->bodyText)];

        if ($this->details !== []) {
            $lines[] = '';
            foreach ($this->details as $label => $value) {
                $lines[] = $label.': '.$value;
            }
        }
        if ($this->files !== []) {
            $lines[] = '';
            $lines[] = 'Ekli dosyalar:';
            foreach ($this->files as $f) {
                $lines[] = '- '.$f['name'];
            }
        }
        if ($this->signature !== null) {
            $sig = $this->signature;
            $lines[] = '';
            $lines[] = '--';
            foreach ([$sig['name'], $sig['title'], $sig['company'], $sig['phone'], $sig['mobile'], $sig['email'], $sig['website'], $sig['address']] as $part) {
                if (trim($part) !== '') {
                    $lines[] = $part;
                }
            }
            if (trim($sig['disclaimer']) !== '') {
                $lines[] = '';
                $lines[] = $sig['disclaimer'];
            }
        }

        return implode("\n", $lines)."\n";
    }

    private function renderCorporateHtml(): string
    {
        return CorporateMailTemplate::render(
            heading: $this->heading,
            bodyText: $this->bodyText,
            details: $this->details,
            fileNames: array_map(static fn (array $f): string => $f['name'], $this->files),
            signature: $this->signature,
            logoSrc: static fn (string $cid): string => 'cid:'.$cid,
        );
    }
}
