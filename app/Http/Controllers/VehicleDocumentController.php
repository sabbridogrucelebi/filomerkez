<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\Fleet\Vehicle;
use App\Services\VehicleDocuments;
use Illuminate\Http\Request;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class VehicleDocumentController extends Controller
{
    private const MAIL_LIMIT_BYTES = 20 * 1024 * 1024;

    public function store(Request $request, Vehicle $vehicle)
    {
        $data = $request->validate(VehicleDocuments::rules($request->input('document_type')), VehicleDocuments::MESSAGES);
        $doc = VehicleDocuments::store($vehicle, $data, $request->file('file'));
        $this->log($vehicle, 'document_uploaded', 'Araç Belgesi Eklendi', "{$vehicle->plate} plakalı araca '{$doc->document_name}' belgesi eklendi.");

        return $this->done($request, $vehicle, 'Belge kaydedildi.');
    }

    public function update(Request $request, Vehicle $vehicle, Document $document)
    {
        $this->check($vehicle, $document);
        $data = $request->validate(VehicleDocuments::rules($request->input('document_type')), VehicleDocuments::MESSAGES);
        VehicleDocuments::update($document, $data, $request->file('file'));

        return $this->done($request, $vehicle, 'Belge güncellendi.');
    }

    /** Dosya "PLAKA - BELGE ADI.pdf" adıyla açılır; ?download=1 ile iner. */
    public function file(Request $request, Vehicle $vehicle, Document $document)
    {
        $this->check($vehicle, $document);
        abort_unless($request->user()->hasPermission('documents.view'), 403);
        abort_unless(VehicleDocuments::hasFile($document), 404);

        $name = VehicleDocuments::fileName($vehicle, $document);
        $headers = ['Cache-Control' => 'private, max-age=600'];

        return $request->boolean('download')
            ? Storage::disk('public')->download($document->file_path, $name, $headers)
            : Storage::disk('public')->response($document->file_path, $name, $headers);
    }

    public function mail(Request $request, Vehicle $vehicle)
    {
        abort_unless($request->user()->hasPermission('documents.view'), 403);
        $split = fn ($text) => array_values(array_unique(preg_split('/[,;\s]+/', mb_strtolower((string) $text), -1, PREG_SPLIT_NO_EMPTY)));
        $request->merge(['to' => $split($request->input('to')), 'cc' => $split($request->input('cc'))]);
        $data = $request->validate([
            'to' => ['required', 'array', 'max:10'], 'to.*' => ['email:rfc', 'max:180'],
            'cc' => ['nullable', 'array', 'max:10'], 'cc.*' => ['email:rfc', 'max:180'],
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['nullable', 'string', 'max:3000'],
            'ids' => ['required', 'array', 'max:12'], 'ids.*' => ['integer'],
        ], [
            'to.required' => 'En az bir alıcı e-posta adresi girin.', 'to.max' => 'En fazla 10 alıcı eklenebilir.',
            'to.*.email' => 'Geçerli bir alıcı adresi girin.', 'cc.*.email' => 'Bilgi (CC) alanında geçersiz adres var.',
            'subject.required' => 'Konu zorunludur.', 'ids.required' => 'En az bir belge seçin.', 'ids.max' => 'Tek seferde en fazla 12 belge gönderilebilir.',
        ]);
        if (!self::mailReady()) {
            throw ValidationException::withMessages(['ids' => 'Gönderen e-posta hesabı henüz tanımlanmamış.']);
        }

        $documents = $vehicle->documents()->whereKey($data['ids'])->get()->filter(fn ($doc) => VehicleDocuments::hasFile($doc));
        if ($documents->count() !== count(array_unique($data['ids']))) {
            throw ValidationException::withMessages(['ids' => 'Seçilen belgelerden bazılarının dosyası bulunamadı.']);
        }
        if ($documents->sum(fn ($doc) => Storage::disk('public')->size($doc->file_path)) > self::MAIL_LIMIT_BYTES) {
            throw ValidationException::withMessages(['ids' => 'Seçilen dosyaların toplamı 20 MB sınırını aşıyor, daha az belge seçin.']);
        }

        try {
            Mail::mailer('smtp')->send(['html' => 'emails.vehicle-documents', 'text' => 'emails.vehicle-documents-text'], ['text' => $data['message'] ?? '', 'plate' => $vehicle->plate], function (Message $mail) use ($data, $documents, $vehicle) {
                $mail->to($data['to'])->subject($data['subject']);
                if (!empty($data['cc'])) {
                    $mail->cc($data['cc']);
                }
                foreach ($documents->values() as $i => $doc) {
                    $name = VehicleDocuments::fileName($vehicle, $doc);
                    $same = $documents->values()->take($i)->filter(fn ($other) => VehicleDocuments::fileName($vehicle, $other) === $name)->count();
                    $mail->attach(Storage::disk('public')->path($doc->file_path), ['as' => $same ? preg_replace('/(\.\w+)$/', ' ('.($same + 1).')$1', $name) : $name]);
                }
            });
        } catch (\Symfony\Component\Mailer\Exception\TransportExceptionInterface $e) {
            report($e);
            throw ValidationException::withMessages(['ids' => 'E-posta gönderilemedi. Gönderen hesabın ayarlarını kontrol edin.']);
        }
        $this->log($vehicle, 'document_mailed', 'Araç Belgesi E-postalandı', "{$vehicle->plate} plakalı aracın {$documents->count()} belgesi ".implode(', ', [...$data['to'], ...($data['cc'] ?? [])]).' adresine gönderildi.');

        return $this->done($request, $vehicle, $documents->count().' belge e-postayla gönderildi.');
    }

    public static function mailReady(): bool
    {
        return filled(config('mail.mailers.smtp.host')) && filled(config('mail.mailers.smtp.username'));
    }

    private function check(Vehicle $vehicle, Document $document): void
    {
        abort_unless($document->isVehicleDocument() && (int) $document->documentable_id === $vehicle->id, 404);
    }

    private function done(Request $request, Vehicle $vehicle, string $message)
    {
        $url = route('vehicles.show', ['vehicle' => $vehicle->id, 'tab' => 'documents']);
        $request->session()->flash('success', $message);

        return $request->expectsJson() ? response()->json(['url' => $url]) : redirect($url);
    }

    private function log(Vehicle $vehicle, string $action, string $title, string $text): void
    {
        ActivityLog::create([
            'company_id' => auth()->user()->company_id, 'user_id' => auth()->id(), 'module' => 'vehicles', 'action' => $action,
            'subject_type' => Vehicle::class, 'subject_id' => $vehicle->id, 'title' => $title, 'description' => $text,
            'ip_address' => request()->ip(), 'user_agent' => request()->userAgent(),
        ]);
    }
}
