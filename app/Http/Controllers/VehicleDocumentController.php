<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\Fleet\Vehicle;
use App\Services\CorporateMailer;
use App\Services\VehicleDocuments;
use Illuminate\Http\Request;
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
        return $this->done($request, $vehicle, $this->deliver($request, $vehicle).' belge mail ile gönderildi.');
    }

    /** Mobil uygulama */
    public function mailApi(Request $request, int $id)
    {
        $user = $request->user();
        $vehicle = Vehicle::where('company_id', $user->company_id)->findOrFail($id);
        abort_unless($user->hasPermission('vehicles.view') && ($user->hasPermission('vehicles.create') || $user->hasPermission('vehicles.edit')), 403, 'Bu işlem için yetkiniz yok.');

        return response()->json(['success' => true, 'message' => $this->deliver($request, $vehicle).' belge mail ile gönderildi.']);
    }

    private function deliver(Request $request, Vehicle $vehicle): int
    {
        abort_unless($request->user()->hasPermission('documents.view'), 403);
        $split = fn ($text) => array_values(array_unique(preg_split('/[,;\s]+/', mb_strtolower((string) $text), -1, PREG_SPLIT_NO_EMPTY)));
        $request->merge(['to' => $split($request->input('to')), 'cc' => $split($request->input('cc'))]);
        $data = $request->validate([
            'to' => ['required', 'array', 'max:10'], 'to.*' => ['email:rfc', 'max:180'],
            'cc' => ['nullable', 'array', 'max:10'], 'cc.*' => ['email:rfc', 'max:180'],
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['nullable', 'string', 'max:3000'],
            'ids' => ['required', 'array', 'max:12'], 'ids.*' => ['integer', 'distinct'],
        ], [
            'to.required' => 'En az bir alıcı adresi girin.', 'to.max' => 'En fazla 10 alıcı eklenebilir.',
            'to.*.email' => 'Geçerli bir alıcı adresi girin.', 'cc.*.email' => 'Bilgi (CC) alanında geçersiz adres var.',
            'subject.required' => 'Konu zorunludur.', 'ids.required' => 'En az bir belge seçin.', 'ids.max' => 'Tek seferde en fazla 12 belge gönderilebilir.',
        ]);

        $documents = $vehicle->documents()->whereKey($data['ids'])->get()->filter(fn ($doc) => VehicleDocuments::hasFile($doc))->values();
        if ($documents->count() !== count($data['ids'])) {
            throw ValidationException::withMessages(['ids' => 'Seçilen belgelerden bazılarının dosyası bulunamadı.']);
        }
        if ($documents->sum(fn ($doc) => Storage::disk('public')->size($doc->file_path)) > self::MAIL_LIMIT_BYTES) {
            throw ValidationException::withMessages(['ids' => 'Seçilen dosyaların toplamı 20 MB sınırını aşıyor, daha az belge seçin.']);
        }

        $used = [];
        $files = $documents->map(function ($doc) use ($vehicle, &$used) {
            $name = VehicleDocuments::fileName($vehicle, $doc);
            $used[$name] = ($used[$name] ?? 0) + 1;

            return ['disk' => 'public', 'path' => $doc->file_path, 'name' => $used[$name] > 1 ? preg_replace('/(\.\w+)$/', " ({$used[$name]})$1", $name) : $name];
        })->all();
        CorporateMailer::send(
            $data['to'], $data['subject'], "{$vehicle->plate} · Araç Belgeleri", $data['message'] ?? "{$vehicle->plate} plakalı aracımıza ait belgeler ektedir.",
            $data['cc'] ?? [], array_filter(['Plaka' => $vehicle->plate, 'Araç' => trim("{$vehicle->brand} {$vehicle->model}")]), $files,
        );
        $this->log($vehicle, 'document_mailed', 'Araç Belgesi E-postalandı', "{$vehicle->plate} plakalı aracın {$documents->count()} belgesi ".implode(', ', [...$data['to'], ...($data['cc'] ?? [])]).' adresine gönderildi.');

        return $documents->count();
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
