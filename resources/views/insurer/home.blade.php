<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sigortacı Portalı · {{ $companyName }}</title>
    @vite("resources/js/insurer-preview.js")
    <link rel="stylesheet" href="{{ asset('assets/insurer-portal.css') }}">
    <script defer src="{{ asset('assets/insurer-hologram.js') }}"></script>
</head>
<body>
@php
    $sortedVehicles = collect($vehicles)->sortBy(function ($v) {
        $rank = match ($v['worst_bucket']) { 'expired' => 1, 'week' => 2, 'month' => 3, default => 4 };
        $activeRank = $v['active'] ? 0 : 10;
        return [$activeRank + $rank, $v['plate']];
    })->values()->all();
    $filters = [
        'all' => ['Tüm araçlar', 'total'],
        'expired' => ['Süresi geçmiş', 'expired'],
        'week' => ['0–7 gün kaldı', 'week'],
        'month' => ['8–30 gün kaldı', 'month'],
        'missing' => ['Belgesi eksik', 'missing'],
    ];
    $documentColors = [
        'Ruhsat' => 'registration',
        'Trafik sigortası' => 'traffic',
        'Kasko' => 'kasko',
        'İMM poliçesi' => 'imm',
    ];
@endphp

<div class="app-shell">
    <aside class="sidebar">
        <div class="sb-brand">
            <span class="sb-logo" aria-hidden="true">F</span>
            <div>
                <div class="sb-title">FiloMERKEZ</div>
                <div class="sb-sub">Sigortacı Portalı</div>
            </div>
        </div>
        <nav class="sb-nav" aria-label="Araç filtreleri">
            @foreach($filters as $key => [$label, $stat])
                <button type="button" class="nav-btn status-{{ $key }}{{ $key === 'all' ? ' active' : '' }}"
                        data-nav="{{ $key }}" aria-pressed="{{ $key === 'all' ? 'true' : 'false' }}" onclick="setFilter(this.dataset.nav, true)">
                    <span class="dot" aria-hidden="true"></span><span>{{ $label }}</span>
                    <span class="nav-count">{{ $stats[$stat] }}</span>
                </button>
            @endforeach
        </nav>
        <div class="sb-footer">
            <div class="sb-user">
                <div class="sb-user-name">{{ $insurer->name }}</div>
                <div class="sb-user-meta">{{ $companyName }}</div>
            </div>
            <form method="POST" action="{{ route('insurer.logout') }}">
                @csrf
                <button type="submit" class="btn-logout">Çıkış yap</button>
            </form>
            <div class="sb-sig">Yazılım &amp; Tasarım · Sabri DOĞRU</div>
        </div>
    </aside>

    <main class="main">
        <header class="topbar">
            <div>
                <div class="page-title">{{ $companyName }}</div>
                <div class="page-sub">Sigortacı Portalı · {{ $insurer->name }}</div>
            </div>
            <div class="top-actions">
                <span class="date-chip">{{ $todayLabel }}</span>
                <form class="top-logout" method="POST" action="{{ route('insurer.logout') }}">
                    @csrf
                    <button type="submit" class="modal-close">Çıkış yap</button>
                </form>
            </div>
        </header>

        <div class="content">
            <section class="hero">
                <div class="hero-copy">
                    <h1>Sigorta ve ruhsat takibi</h1>
                    <p><strong>{{ $stats['total'] }} araç</strong> · {{ count($alerts) }} poliçe hatırlatması</p>
                    <a class="hero-link" href="#vehicle-documents">Araç belgelerine git <span aria-hidden="true">↘</span></a>
                </div>
                <div class="hero-visual" aria-hidden="true">
                    <canvas id="fleet-hologram" class="hero-vehicle"></canvas>
                </div>
            </section>

            <section class="kpi-grid" aria-label="Araç durum özeti">
                @foreach($filters as $key => [$label, $stat])
                    @continue($key === 'all')
                    <button type="button" class="kpi-card status-{{ $key }}" data-filter="{{ $key }}" aria-pressed="false"
                            onclick="setFilter(this.dataset.filter, true)">
                        <span class="kpi-top"><span class="dot" aria-hidden="true"></span>{{ $label }}</span>
                        <span class="kpi-num">{{ $stats[$stat] }} <small>araç</small></span>
                    </button>
                @endforeach
            </section>

            @if($alerts)
                <section class="alerts-card" aria-labelledby="renewal-title">
                    <div class="section-head">
                        <h2 class="section-title" id="renewal-title">Yenileme takibi</h2>
                        <span class="section-count">{{ count($alerts) }} poliçe</span>
                    </div>
                    <div class="alerts-grid" id="alert-list">
                        @foreach($alerts as $alert)
                            <button type="button" class="alert-btn status-{{ $alert['bucket'] === 'today' ? 'week' : $alert['bucket'] }}"
                                    data-target-plate="{{ $alert['plate'] }}" onclick="focusVehicle(this.dataset.targetPlate)"
                                    @if($loop->index >= 4) data-extra-alert hidden @endif>
                                <span class="dot" aria-hidden="true"></span>
                                <span>
                                    <strong class="alert-plate">{{ $alert['plate'] }}</strong>
                                    <span class="alert-detail">{{ $alert['label'] }}@if($alert['end']) · {{ $alert['end'] }}@endif</span>
                                </span>
                                <span class="alert-status">{{ $alert['status'] }}</span>
                            </button>
                        @endforeach
                    </div>
                    @if(count($alerts) > 4)
                        <button class="more-alerts" type="button" aria-controls="alert-list" aria-expanded="false"
                                data-count="{{ count($alerts) }}" onclick="toggleAlerts(this)">Tüm {{ count($alerts) }} hatırlatmayı göster</button>
                    @endif
                </section>
            @endif

            <div class="section-head" id="vehicle-documents">
                <h2 class="section-title">Araç belgeleri</h2>
                <span class="section-count" id="vehicle-count" aria-live="polite">{{ $stats['total'] }} araç</span>
            </div>
            <section class="toolbar" aria-label="Araçları ara ve filtrele">
                <div class="search-box">
                    <input id="vehicle-search" type="search" class="search-input" aria-label="Araç ara"
                           placeholder="Plaka, marka, şasi veya ruhsat sahibi ara"
                           oninput="applyFilters()">
                </div>
                <div class="pills">
                    @foreach($filters as $key => [$label, $stat])
                        <button type="button" class="pill{{ $key === 'all' ? ' active' : '' }}" data-pill="{{ $key }}"
                                aria-pressed="{{ $key === 'all' ? 'true' : 'false' }}" onclick="setFilter(this.dataset.pill)">{{ $label }}</button>
                    @endforeach
                    <button type="button" class="pill" data-pill="healthy" aria-pressed="false" onclick="setFilter(this.dataset.pill)">Uyarısı olmayan</button>
                    <button type="button" class="pill" id="view-toggle" onclick="toggleView()">Tablo görünümü</button>
                </div>
            </section>
            <p class="v-card" id="no-results" hidden>Aramana uygun araç bulunamadı.</p>

            <section class="vehicle-list" id="vehicle-list">
                @forelse($sortedVehicles as $vehicle)
                    @php
                        $searchBlob = mb_strtolower(implode(' ', [
                            $vehicle['plate'],
                            $vehicle['brand_model'],
                            $vehicle['chassis_no'] ?? '',
                            $vehicle['license_serial_no'] ?? '',
                            $vehicle['license_owner'] ?? '',
                            $vehicle['owner_tax_or_tc_no'] ?? '',
                        ]));
                    @endphp
                    <article class="v-card{{ $vehicle['active'] ? '' : ' is-inactive' }}"
                             data-plate="{{ $vehicle['plate'] }}"
                             data-bucket="{{ $vehicle['worst_bucket'] }}"
                             data-missing="{{ $vehicle['has_missing'] ? '1' : '0' }}"
                             data-search="{{ $searchBlob }}">
                        @unless($vehicle['active'])
                            <div class="inactive-hologram" aria-hidden="true"><span>PASİF ARAÇ</span></div>
                        @endunless
                        <div class="v-head">
                            <div class="v-left">
                                <div class="plate"><span class="plate-tr">TR</span><span>{{ $vehicle['plate'] }}</span></div>
                                <div>
                                    <div class="v-model">{{ $vehicle['brand_model'] }}@if($vehicle['model_year']) · {{ $vehicle['model_year'] }}@endif</div>
                                    <div class="v-owner">
                                        @if($vehicle['active'])
                                            <span class="vehicle-status">Aktif araç</span>
                                        @else
                                            <span class="inactive-label">Pasif araç</span>
                                        @endif
                                        @if($vehicle['license_owner']) · {{ $vehicle['license_owner'] }} @endif
                                    </div>
                                </div>
                            </div>
                            <div class="v-chips">
                                @if($vehicle['chassis_no'])
                                    <button type="button" class="copy-chip" data-copy="{{ $vehicle['chassis_no'] }}" onclick="copyText(this)">Şase: {{ $vehicle['chassis_no'] }}</button>
                                @endif
                                @if($vehicle['license_serial_no'])
                                    <button type="button" class="copy-chip" data-copy="{{ $vehicle['license_serial_no'] }}" onclick="copyText(this)">Seri: {{ $vehicle['license_serial_no'] }}</button>
                                @endif
                                @if($vehicle['owner_tax_or_tc_no'])
                                    <button type="button" class="copy-chip" data-copy="{{ $vehicle['owner_tax_or_tc_no'] }}" onclick="copyText(this)">Vergi/TC: {{ $vehicle['owner_tax_or_tc_no'] }}</button>
                                @endif
                            </div>
                        </div>

                        <div class="doc-grid">
                            @foreach($vehicle['cards'] as $card)
                                @php
                                    $firstFile = collect($card['files'])->firstWhere('has_file', true);
                                    $isRuhsat = $card['label'] === 'Ruhsat';
                                    $bucket = $card['bucket'];
                                    $tone = match (true) {
                                        $bucket === 'expired' => '#a3253a',
                                        in_array($bucket, ['today', 'week'], true) => '#8d5100',
                                        $bucket === 'month' => '#086686',
                                        $isRuhsat && $firstFile => '#006957',
                                        $card['days'] !== null && $card['days'] > 30 => '#006957',
                                        default => '#52686d',
                                    };
                                    $pct = match (true) {
                                        $isRuhsat && $firstFile => 100,
                                        $card['days'] === null => 15,
                                        $card['days'] <= 0 => 100,
                                        $card['days'] >= 365 => 100,
                                        default => max(12, min(100, (int) round(($card['days'] / 365) * 100))),
                                    };
                                    $dashOffset = round(113 - (113 * $pct / 100), 1);
                                    $ringLabel = $isRuhsat ? ($firstFile ? '✓' : '!') : ($card['days'] === null ? '—' : ($card['days'] < 0 ? '!' : $card['days']));
                                @endphp
                                <div class="doc-tile doc-{{ $documentColors[$card['label']] }}">
                                    <div class="doc-top">
                                        <div class="ring-wrap" aria-hidden="true">
                                            <svg viewBox="0 0 42 42">
                                                <circle cx="21" cy="21" r="18" fill="none" stroke="#e2e8f0" stroke-width="4"/>
                                                <circle cx="21" cy="21" r="18" fill="none" stroke="{{ $tone }}" stroke-width="4"
                                                        stroke-dasharray="113" stroke-dashoffset="{{ $dashOffset }}" stroke-linecap="round"/>
                                            </svg>
                                            <span class="ring-val" style="color:{{ $tone }};">{{ $ringLabel }}</span>
                                        </div>
                                        <div class="doc-text">
                                            <div class="doc-name">{{ $card['label'] }}</div>
                                            <div class="doc-status" style="color:{{ $tone }};">{{ $card['status'] }}</div>
                                            <div class="doc-end">
                                                @if($card['end']) Bitiş: {{ $card['end'] }} @elseif($isRuhsat) {{ $firstFile ? 'Belge hazır' : 'Dosya yok' }} @else Tarih yok @endif
                                            </div>
                                        </div>
                                    </div>
                                    <div class="doc-btns">
                                        @if($firstFile)
                                            <button type="button" class="btn-doc btn-view" onclick='openDocModal(@json($vehicle), @json($card))'>Önizle</button>
                                            <a class="btn-doc btn-dl" href="{{ route('insurer.file', ['vehicle' => $vehicle['id'], 'document' => $firstFile['id'], 'download' => 1]) }}">İndir</a>
                                        @else
                                            <span class="btn-none">Dosya yüklenmemiş</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </article>
                @empty
                    <div class="v-card" style="text-align:center;padding:48px 20px;color:var(--muted);">
                        Bu hesap için tanımlı araç bulunamadı.
                    </div>
                @endforelse
            </section>

            <section class="table-wrap" id="table-wrap" hidden>
                <table class="pro-table">
                    <thead>
                        <tr>
                            <th>Plaka</th>
                            <th>Araç / Sahip</th>
                            <th>Ruhsat</th>
                            <th>Trafik Sigortası</th>
                            <th>Kasko</th>
                            <th>İMM Poliçesi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sortedVehicles as $vehicle)
                            @php
                                $searchBlob = mb_strtolower(implode(' ', [
                                    $vehicle['plate'], $vehicle['brand_model'], $vehicle['chassis_no'] ?? '', $vehicle['license_owner'] ?? '',
                                    $vehicle['license_serial_no'] ?? '', $vehicle['owner_tax_or_tc_no'] ?? '',
                                ]));
                            @endphp
                            <tr class="v-row{{ $vehicle['active'] ? '' : ' is-inactive' }}"
                                data-plate="{{ $vehicle['plate'] }}" data-bucket="{{ $vehicle['worst_bucket'] }}"
                                data-missing="{{ $vehicle['has_missing'] ? '1' : '0' }}" data-search="{{ $searchBlob }}">
                                <td>
                                    <strong>{{ $vehicle['plate'] }}</strong>
                                    @unless($vehicle['active'])
                                        <div><span class="inactive-label">Pasif araç</span></div>
                                    @endunless
                                </td>
                                <td>
                                    <div style="font-weight:700;">{{ $vehicle['brand_model'] }}</div>
                                    <div style="color:var(--muted);font-size:11px;">{{ $vehicle['license_owner'] ?: '-' }}</div>
                                </td>
                                @foreach($vehicle['cards'] as $card)
                                    @php $f = collect($card['files'])->firstWhere('has_file', true); @endphp
                                    <td class="doc-{{ $documentColors[$card['label']] }} doc-table-cell">
                                        <div style="font-weight:700;">{{ $card['status'] }}</div>
                                        @if($card['end'])<div style="color:var(--muted);font-size:11px;">{{ $card['end'] }}</div>@endif
                                        @if($f)
                                            <div class="doc-btns table-actions">
                                                <button type="button" class="btn-doc btn-view" onclick='openDocModal(@json($vehicle), @json($card))'>Önizle</button>
                                                <a class="btn-doc btn-dl" href="{{ route('insurer.file', ['vehicle' => $vehicle['id'], 'document' => $f['id'], 'download' => 1]) }}">İndir</a>
                                            </div>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        </div>
    </main>
</div>

<!-- Belge Önizleme Modalı -->
<div class="modal-backdrop" id="doc-modal" onclick="if(event.target===this) closeDocModal()">
    <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="m-title">
        <div class="modal-head">
            <div>
                <div id="m-title" class="modal-title">Belge Önizleme</div>
                <div id="m-sub" class="modal-sub"></div>
            </div>
            <div class="modal-actions">
                <a id="m-download" href="#" class="btn-doc btn-dl">İndir</a>
                <button type="button" onclick="closeDocModal()" class="modal-close" id="close-preview">Kapat</button>
            </div>
        </div>
        <div class="modal-body">
            <aside class="modal-side">
                <div id="m-files" class="modal-stack"></div>
                <div id="m-vehicle-info" class="modal-stack"></div>
            </aside>
            <div class="modal-preview" id="m-preview">
                <span class="preview-status">Belge yükleniyor…</span>
            </div>
        </div>
    </div>
</div>

<script>
    let activeFilter = 'all';
    let isTable = false;
    let previewTrigger;

    function toggleView() {
        isTable = !isTable;
        document.getElementById('vehicle-list').hidden = isTable;
        document.getElementById('table-wrap').hidden = !isTable;
        document.getElementById('view-toggle').textContent = isTable ? 'Kart görünümü' : 'Tablo görünümü';
    }

    function toggleAlerts(button) {
        const expanded = button.getAttribute('aria-expanded') === 'true';
        document.querySelectorAll('[data-extra-alert]').forEach(alert => { alert.hidden = expanded; });
        button.setAttribute('aria-expanded', String(!expanded));
        button.textContent = expanded ? 'Tüm ' + button.dataset.count + ' hatırlatmayı göster' : 'Daha az göster';
    }

    function setFilter(filter, jump = false) {
        activeFilter = filter;
        document.querySelectorAll('[data-pill], [data-nav], [data-filter]').forEach(button => {
            const selected = (button.dataset.pill ?? button.dataset.nav ?? button.dataset.filter) === filter;
            button.classList.toggle(button.dataset.filter ? 'active-filter' : 'active', selected);
            button.setAttribute('aria-pressed', String(selected));
        });
        if (jump) document.getElementById('vehicle-search').value = '';
        applyFilters();
        if (jump) document.getElementById('vehicle-documents').scrollIntoView({ block: 'start' });
    }

    function focusVehicle(plate) {
        document.getElementById('vehicle-search').value = plate;
        setFilter('all');
        document.getElementById('vehicle-documents').scrollIntoView({ block: 'start' });
    }

    function applyFilters() {
        const query = document.getElementById('vehicle-search').value.trim().toLocaleLowerCase('tr');
        let shown = 0;
        let total = 0;
        document.querySelectorAll('.v-card[data-plate], .v-row[data-plate]').forEach(row => {
            const plate = row.dataset.plate.replace(/\s/g, '').toLocaleLowerCase('tr');
            const matchSearch = !query || row.dataset.search.toLocaleLowerCase('tr').includes(query)
                || plate.includes(query.replace(/\s/g, ''));
            const matchFilter = activeFilter === 'all'
                || (activeFilter === 'missing' ? row.dataset.missing === '1' : row.dataset.bucket === activeFilter);
            row.hidden = !(matchSearch && matchFilter);
            if (row.classList.contains('v-card')) {
                total++;
                if (!row.hidden) shown++;
            }
        });
        document.getElementById('no-results').hidden = total === 0 || shown > 0;
        document.getElementById('vehicle-count').textContent = shown + ' araç';
    }

    async function copyText(button) {
        try {
            await navigator.clipboard.writeText(button.dataset.copy);
        } catch {
            return;
        }
        const label = button.textContent;
        button.textContent = 'Kopyalandı';
        button.disabled = true;
        setTimeout(() => { button.textContent = label; button.disabled = false; }, 1400);
    }

    function openDocModal(vehicle, card) {
        const files = (card.files || []).filter(f => f.has_file);
        if (!files.length) return;

        document.getElementById('m-title').textContent = vehicle.plate + ' · ' + card.label;
        document.getElementById('m-sub').textContent = (vehicle.brand_model || '') + (card.end ? ' · Bitiş: ' + card.end : '');

        const rows = [
            ['Plaka', vehicle.plate],
            ['Marka / Model', (vehicle.brand_model || '-') + (vehicle.model_year ? ' (' + vehicle.model_year + ')' : '')],
            ['Ruhsat Sahibi', vehicle.license_owner || '-'],
            ['Vergi / T.C. No', vehicle.owner_tax_or_tc_no || '-'],
            ['Şase No', vehicle.chassis_no || '-'],
            ['Ruhsat Seri No', vehicle.license_serial_no || '-'],
        ];
        document.getElementById('m-vehicle-info').innerHTML = rows.map(([k, v]) =>
            `<div class="info-row"><small>${k}</small><strong>${escapeHtml(String(v))}</strong></div>`
        ).join('');

        const filesBox = document.getElementById('m-files');
        filesBox.innerHTML = '<div style="font-size:11px;font-weight:800;color:#64748b;text-transform:uppercase;">Kayıtlı Dosyalar</div>';
        files.forEach((f, idx) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'pill' + (idx === 0 ? ' active' : '');
            btn.style.textAlign = 'left';
            btn.textContent = `${f.period}${f.end ? ' · ' + f.end : ''}`;
            btn.onclick = () => {
                filesBox.querySelectorAll('button').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                loadPreview(vehicle.id, f.id);
            };
            filesBox.appendChild(btn);
        });

        previewTrigger = document.activeElement;
        document.getElementById('doc-modal').classList.add('open');
        document.getElementById('close-preview').focus();
        loadPreview(vehicle.id, files[0].id);
    }

    function loadPreview(vehicleId, docId) {
        const baseUrl = "{{ url('/sigortaci/arac') }}/" + vehicleId + "/belge/" + docId;
        document.getElementById('m-download').href = baseUrl + '?download=1';
        window.insurerPreview?.open(baseUrl);
    }

    function closeDocModal() {
        document.getElementById('doc-modal').classList.remove('open');
        window.insurerPreview?.close();
        previewTrigger?.focus();
    }

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && document.getElementById('doc-modal').classList.contains('open')) closeDocModal();
    });

    function escapeHtml(str) {
        return str.replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    }
</script>
</body>
</html>
