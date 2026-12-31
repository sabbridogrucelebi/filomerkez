<#
  MEHMET ÇELEBİ TURİZM — Tarayıcı Köprüsü (sürüm 1.2)
  Yazılım Mimarisi: Sabri Doğru

  Web tarayıcıları güvenlik gereği bilgisayara bağlı tarayıcıya doğrudan erişemez. Bu küçük köprü,
  yalnızca bu bilgisayarın içinden (127.0.0.1) erişilebilen bir uç açar ve Windows'un kendi tarama
  altyapısıyla (WIA) belgeyi tarayıp panele JPEG olarak verir. İnternete açık değildir.

  Güvenlik:
   - Yalnızca 127.0.0.1 / localhost üzerinde dinler (ağdaki başka bilgisayar erişemez).
   - Yalnızca izin verilen panel adreslerinden (Origin) gelen isteklere yanıt verir.
   - Tarama yalnızca paneldeki "Tara" düğmesine basılınca yapılır; dosya diske kaydedilmez.

  Uçlar:
   GET  /durum  → köprü sürümü ve bağlı tarayıcılar
   POST /tara?dpi=200&renk=1&cihaz=<id> → taranan sayfa (image/jpeg)
#>
param([int]$Port = 47116)

$ErrorActionPreference = 'Stop'
$Version = '1.2'
$JPEG = '{B96B3CAE-0728-11D3-9D7B-0000F81EF32E}'

# Panel adresleri (yerel geliştirme + kurumsal alan adı ve alt alan adları)
$AllowedOrigins = @(
  '^https?://(localhost|127\.0\.0\.1)(:\d+)?$',
  '^https://([a-z0-9-]+\.)*mehmetcelebiturizm\.com$'
)

function Test-Origin([string]$origin) {
  if ([string]::IsNullOrEmpty($origin)) { return $false }
  foreach ($p in $AllowedOrigins) { if ($origin -match $p) { return $true } }
  return $false
}

function Get-Scanners {
  $dm = New-Object -ComObject WIA.DeviceManager
  $list = @()
  foreach ($d in $dm.DeviceInfos) {
    if ($d.Type -eq 1) {
      $list += [pscustomobject]@{ id = $d.DeviceID; name = [string]$d.Properties.Item('Name').Value }
    }
  }
  return ,$list
}

function Set-WiaProp($item, [int]$id, $value) {
  foreach ($p in $item.Properties) {
    if ($p.PropertyID -eq $id) {
      try { $p.Value = $value } catch { }
      return
    }
  }
}

function Invoke-Scan([string]$deviceId, [int]$dpi, [bool]$color) {
  $dm = New-Object -ComObject WIA.DeviceManager
  $info = $null
  foreach ($d in $dm.DeviceInfos) {
    if ($d.Type -eq 1 -and ([string]::IsNullOrEmpty($deviceId) -or $d.DeviceID -eq $deviceId)) { $info = $d; break }
  }
  if ($null -eq $info) { throw 'Bağlı tarayıcı bulunamadı. Tarayıcının açık ve bilgisayara bağlı olduğundan emin olun.' }

  $device = $info.Connect()
  $item = $device.Items.Item(1)
  # 6146: renk (1 renkli, 2 gri) · 6147 / 6148: yatay / dikey çözünürlük (dpi)
  if ($color) { Set-WiaProp $item 6146 1 } else { Set-WiaProp $item 6146 2 }
  Set-WiaProp $item 6147 $dpi
  Set-WiaProp $item 6148 $dpi

  $img = $item.Transfer($JPEG)
  return ,(ConvertTo-JpegBytes $img)
}

# WIA görüntüsü → JPEG baytları. Bazı tarayıcılar (ör. HP) JPEG istense de BMP verir; WIA dönüştürücüsü
# PowerShell'de hata verdiği için dönüşüm .NET (System.Drawing) ile yapılır. Geçici dosyalar hemen silinir.
function ConvertTo-JpegBytes($img) {
  $base = [System.IO.Path]::Combine([System.IO.Path]::GetTempPath(), 'celebi_tarama_' + [guid]::NewGuid().ToString('N'))
  $ext = [string]$img.FileExtension
  if ([string]::IsNullOrEmpty($ext)) { $ext = 'bmp' }
  $raw = $base + '.' + $ext
  try {
    $img.SaveFile($raw)
    if ([string]$img.FormatID -eq $JPEG) {
      return ,[System.IO.File]::ReadAllBytes($raw)
    }

    Add-Type -AssemblyName System.Drawing
    $bitmap = [System.Drawing.Image]::FromFile($raw)
    $ms = New-Object System.IO.MemoryStream
    try {
      $codec = [System.Drawing.Imaging.ImageCodecInfo]::GetImageEncoders() | Where-Object { $_.MimeType -eq 'image/jpeg' } | Select-Object -First 1
      $params = New-Object System.Drawing.Imaging.EncoderParameters(1)
      $params.Param[0] = New-Object System.Drawing.Imaging.EncoderParameter([System.Drawing.Imaging.Encoder]::Quality, [long]88)
      $bitmap.Save($ms, $codec, $params)
      return ,$ms.ToArray()
    } finally {
      $bitmap.Dispose()
      $ms.Dispose()
    }
  } finally {
    if (Test-Path $raw) { Remove-Item $raw -Force -ErrorAction SilentlyContinue }
  }
}

function Write-Log([string]$text) {
  try {
    $dir = Join-Path $env:LOCALAPPDATA 'CelebiTarayici'
    if (-not (Test-Path $dir)) { New-Item -ItemType Directory -Path $dir -Force | Out-Null }
    $line = (Get-Date -Format 'yyyy-MM-dd HH:mm:ss') + '  ' + $text
    Add-Content -Path (Join-Path $dir 'hata.log') -Value $line -Encoding UTF8
  } catch { }
}

function Send-Response($ctx, [int]$status, [byte[]]$body, [string]$type) {
  $res = $ctx.Response
  $origin = $ctx.Request.Headers['Origin']
  if (Test-Origin $origin) {
    $res.Headers['Access-Control-Allow-Origin'] = $origin
    $res.Headers['Vary'] = 'Origin'
    $res.Headers['Access-Control-Allow-Methods'] = 'GET, POST, OPTIONS'
    $res.Headers['Access-Control-Allow-Headers'] = 'Content-Type'
    $res.Headers['Access-Control-Allow-Private-Network'] = 'true'
  }
  $res.Headers['Cache-Control'] = 'no-store'
  $res.StatusCode = $status
  if ($null -ne $body) {
    $res.ContentType = $type
    $res.ContentLength64 = $body.Length
    $res.OutputStream.Write($body, 0, $body.Length)
  }
  $res.Close()
}

function Send-Json($ctx, [int]$status, $obj) {
  $json = $obj | ConvertTo-Json -Depth 5 -Compress
  Send-Response $ctx $status ([System.Text.Encoding]::UTF8.GetBytes($json)) 'application/json; charset=utf-8'
}

$listener = New-Object System.Net.HttpListener
$listener.Prefixes.Add("http://127.0.0.1:$Port/")
$listener.Prefixes.Add("http://localhost:$Port/")
try {
  $listener.Start()
} catch {
  Write-Host "Köprü başlatılamadı (port $Port kullanımda olabilir): $($_.Exception.Message)"
  exit 1
}
Write-Host "MEHMET ÇELEBİ TURİZM Tarayıcı Köprüsü $Version çalışıyor: http://127.0.0.1:$Port"

while ($listener.IsListening) {
  $ctx = $listener.GetContext()
  try {
    $req = $ctx.Request
    $origin = $req.Headers['Origin']
    $path = $req.Url.AbsolutePath.TrimEnd('/').ToLowerInvariant()

    # Yalnızca panelden gelen istekler (tarayıcı her zaman Origin gönderir)
    if (-not (Test-Origin $origin)) {
      Send-Json $ctx 403 @{ ok = $false; error = 'Bu adresten tarama isteği kabul edilmiyor.' }
      continue
    }
    if ($req.HttpMethod -eq 'OPTIONS') { Send-Response $ctx 204 $null $null; continue }

    if ($req.HttpMethod -eq 'GET' -and $path -eq '/durum') {
      Send-Json $ctx 200 @{ ok = $true; version = $Version; scanners = (Get-Scanners) }
      continue
    }

    if ($req.HttpMethod -eq 'POST' -and $path -eq '/tara') {
      $dpi = 200
      if ($req.QueryString['dpi'] -match '^\d{2,3}$') { $dpi = [Math]::Min(600, [Math]::Max(100, [int]$req.QueryString['dpi'])) }
      $color = $req.QueryString['renk'] -ne '0'
      $bytes = Invoke-Scan ([string]$req.QueryString['cihaz']) $dpi $color
      Send-Response $ctx 200 $bytes 'image/jpeg'
      continue
    }

    Send-Json $ctx 404 @{ ok = $false; error = 'Bilinmeyen istek.' }
  } catch {
    $msg = $_.Exception.Message
    Write-Log ($msg + ' | satır ' + $_.InvocationInfo.ScriptLineNumber + ': ' + $_.InvocationInfo.Line.Trim())
    if ($msg -match '0x80210006|busy') { $msg = 'Tarayıcı meşgul. Birkaç saniye sonra tekrar deneyin.' }
    elseif ($msg -match '0x80210003|paper|kağıt') { $msg = 'Tarayıcıda belge yok veya kapak açık.' }
    elseif ($msg -match '0x80210005|offline|0x80210015') { $msg = 'Tarayıcı kapalı veya bağlı değil.' }
    try { Send-Json $ctx 500 @{ ok = $false; error = $msg } } catch { }
  }
}
