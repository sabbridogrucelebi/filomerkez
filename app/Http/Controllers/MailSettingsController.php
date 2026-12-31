<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Services\CorporateMailer;
use App\Support\Mail\CorporateMailTemplate;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Ayarlar → Kurumsal mail: yalnız firma yöneticisi görür (rota company_admin ile korunur). */
class MailSettingsController extends Controller
{
    public function edit()
    {
        $settings = CorporateMailer::settings();
        $hasPassword = $settings['password'] !== '';
        unset($settings['password']);

        return view('company-settings.mail', ['s' => $settings, 'hasPassword' => $hasPassword, 'ready' => CorporateMailer::ready()]);
    }

    public function update(Request $request)
    {
        $old = CorporateMailer::settings();
        $request->merge(['host' => mb_strtolower(trim((string) $request->input('host'))), 'username' => mb_strtolower(trim((string) $request->input('username'))), 'password' => trim((string) $request->input('password')) ?: null]);
        // Sunucu ya da hesap değişirse kayıtlı şifre yeni sunucuya gönderilmesin
        $moved = $old['password'] === '' || $old['host'] !== $request->input('host') || $old['username'] !== $request->input('username');
        $data = $request->validate([
            'host' => ['required', 'string', 'max:160', 'regex:/^(?!localhost$)(?=.*[a-z])[a-z0-9-]+(\.[a-z0-9-]+)+$/'],
            'port' => ['required', 'integer', Rule::in([465, 587])],
            'encryption' => ['required', Rule::in(['ssl', 'tls'])],
            'username' => ['required', 'email:rfc', 'max:180'],
            'password' => [Rule::requiredIf($moved), 'nullable', 'string', 'max:255'],
            'from_name' => ['required', 'string', 'max:120'],
            'reply_to' => ['nullable', 'email:rfc', 'max:180'],
            'sign_name' => ['nullable', 'string', 'max:120'], 'sign_title' => ['nullable', 'string', 'max:120'],
            'sign_phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9 +()\-]+$/'], 'sign_mobile' => ['nullable', 'string', 'max:40', 'regex:/^[0-9 +()\-]+$/'],
            'sign_website' => ['nullable', 'string', 'max:160', 'regex:/^(https?:\/\/)?[A-Za-z0-9.\-\/]+$/'], 'sign_address' => ['nullable', 'string', 'max:255'], 'sign_note' => ['nullable', 'string', 'max:800'],
        ], [
            'host.regex' => 'Geçerli bir sunucu adresi girin (ör. mail.kurumsaleposta.com).',
            'username.required' => 'Kurumsal mail adresini girin.', 'username.email' => 'Geçerli bir mail adresi girin.',
            'password.required' => 'Mail şifresini girin.', 'from_name.required' => 'Gönderen adını girin.', 'reply_to.email' => 'Geçerli bir mail adresi girin.',
            'sign_phone.regex' => 'Telefonda yalnız rakam, boşluk, +, - ve parantez olabilir.', 'sign_mobile.regex' => 'Telefonda yalnız rakam, boşluk, +, - ve parantez olabilir.', 'sign_website.regex' => 'Geçerli bir web adresi girin.',
        ]);
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }
        CorporateMailer::save(['enabled' => $request->boolean('enabled'), 'sign' => $request->boolean('sign')] + array_map(fn ($v) => $v ?? '', $data));
        ActivityLog::create([
            'company_id' => auth()->user()->company_id, 'user_id' => auth()->id(), 'module' => 'settings', 'action' => 'mail_settings_updated',
            'title' => 'Kurumsal Mail Ayarı Güncellendi', 'description' => "Gönderen hesap: {$data['username']}", 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('company-settings.mail')->with('success', 'Kurumsal mail ayarları kaydedildi.');
    }

    public function test(Request $request)
    {
        $to = $request->validate(['to' => ['required', 'email:rfc', 'max:180']], ['to.*' => 'Geçerli bir mail adresi girin.'])['to'];
        CorporateMailer::send([$to], 'Mehmet Çelebi Turizm kurumsal mail testi', 'Kurumsal mail çalışıyor', 'Bu ileti, programın kurumsal mail hesabınızla gönderim yapabildiğini doğrulamak için gönderildi.', details: ['Test eden' => (string) $request->user()->name]);

        return redirect()->route('company-settings.mail')->with('success', "Test maili {$to} adresine gönderildi. Gelen kutusunu kontrol edin.");
    }

    /** Kayıtlı imzayla örnek mail */
    public function preview()
    {
        return response(CorporateMailTemplate::render(
            'Araç Belgeleri · 42 ABC 123', "Merhaba,\n\nİstediğiniz araç belgeleri ektedir.", ['Plaka' => '42 ABC 123', 'Belge sayısı' => '2'],
            ['42 ABC 123 - RUHSAT.pdf', '42 ABC 123 - SİGORTA.pdf'], CorporateMailer::signature(CorporateMailer::settings()),
            fn (string $id) => 'data:image/png;base64,'.base64_encode(file_get_contents(resource_path('brand/'.($id === CorporateMailTemplate::LOGO_WHITE ? 'logo-white.png' : 'logo-color.png')))),
        ));
    }
}
