<#
.SYNOPSIS
  Dodaje wspolrzedne Geo do CSV DentPilot (OpenStreetMap / Nominatim).
.DESCRIPTION
  Czyta CSV (post_title, post_content, miasto), wyciaga pole "Adres:" z post_content,
  geokoduje przez Nominatim (ODbL 1.0, atrybucja: (c) OpenStreetMap contributors)
  z limitem 1 zapytanie/s i cache, dopisuje do post_content linie "Geo: lat,lon",
  zapisuje CSV (UTF-8 z BOM).
.PARAMETER InputCsv
  Plik wejsciowy (domyslnie dane-legalne/warszawa-test-20.csv).
.PARAMETER OutputCsv
  Plik wyjsciowy (domyslnie nadpisuje wejsciowy).
.PARAMETER CacheFile
  Cache geokodowania (domyslnie geo-cache.json obok CSV).
.PARAMETER DelayMs
  Odstep miedzy zapytaniami do Nominatim (min. 1000 ms wg polityki OSM).
.EXAMPLE
  powershell -NoProfile -ExecutionPolicy Bypass -File tools\geocode-csv.ps1
#>
param(
    [string]$InputCsv = '',
    [string]$OutputCsv = '',
    [string]$CacheFile = '',
    [int]$DelayMs = 1100,
    [string]$UserAgent = 'DentPilot.pl geocoder/1.0 (contact@dentpilot.pl)',
    [int]$MaxRequests = 0
)

$ErrorActionPreference = 'Stop'

$scriptDir = $PSScriptRoot
$repoRoot  = Split-Path -Parent $scriptDir
if (-not $InputCsv)  { $InputCsv  = Join-Path $repoRoot 'dane-legalne\warszawa-test-20.csv' }
if (-not $OutputCsv) { $OutputCsv = $InputCsv }
if (-not $CacheFile) { $CacheFile = Join-Path (Split-Path -Parent $InputCsv) 'geo-cache.json' }

if (-not (Test-Path -LiteralPath $InputCsv)) { throw ("Brak pliku wejsciowego: " + $InputCsv) }
$cacheDir = Split-Path -Parent $CacheFile
if ($cacheDir -and -not (Test-Path -LiteralPath $cacheDir)) { New-Item -ItemType Directory -Force -Path $cacheDir | Out-Null }

$cache = @{}
if (Test-Path -LiteralPath $CacheFile) {
    try {
        $rawCache = Get-Content -Raw -LiteralPath $CacheFile -Encoding UTF8
        if ($rawCache) {
            $objCache = $rawCache | ConvertFrom-Json
            foreach ($p in $objCache.PSObject.Properties) { $cache[$p.Name] = $p.Value }
        }
    } catch { }
}

function Get-Nominatim([string]$query) {
    $uri = 'https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=pl&q=' + [uri]::EscapeDataString($query)
    $resp = & curl.exe -s -A $UserAgent -m 30 $uri
    if (-not $resp) { return $null }
    try { $parsed = (($resp -join "`n") | ConvertFrom-Json) } catch { return $null }
    if ($parsed -and @($parsed).Count -gt 0) {
        $first = @($parsed)[0]
        if ($first.lat -and $first.lon) {
            return [ordered]@{ lat = [string]$first.lat; lon = [string]$first.lon; display = [string]$first.display_name }
        }
    }
    return $null
}

$rows = @(Import-Csv -LiteralPath $InputCsv -Encoding UTF8)
if ($rows.Count -eq 0) { throw 'CSV nie zawiera rekordow.' }

$geocoded = 0; $fromCache = 0; $failed = 0; $requests = 0; $idx = 0
foreach ($row in $rows) {
    $idx++
    $content = [string]$row.post_content
    if ($content -notmatch 'Adres:\s*(.+?)<br>') {
        Write-Host ("Row {0}: brak pola Adres - pomijam" -f $idx)
        $failed++
        continue
    }
    $address = $Matches[1].Trim()
    $query   = (($address -replace '^ul\.\s*', '') -replace '^al\.\s*', 'aleja ') + ', Polska'
    $key     = $address.ToLower()

    $geo = $null
    if ($cache.ContainsKey($key)) {
        $geo = $cache[$key]
        $fromCache++
    } else {
        if ($MaxRequests -gt 0 -and $requests -ge $MaxRequests) { Write-Host 'Osiagnieto MaxRequests - przerwano.'; break }
        $geo = Get-Nominatim $query
        $requests++
        if (-not $geo) {
            Start-Sleep -Milliseconds $DelayMs
            $q2 = (($address -replace '^ul\.\s*', '') -replace '^al\.\s*', 'aleja ') + ', Warszawa, Polska'
            $geo = Get-Nominatim $q2
            $requests++
        }
        if (-not $geo -and $address -match '^(.+?\s+)(\d+[A-Za-z]?)(?:/\S+)?,\s*(.+)$') {
            Start-Sleep -Milliseconds $DelayMs
            $q3 = (($Matches[1].Trim() -replace '^ul\.\s*', '') -replace '^al\.\s*', 'aleja ') + ' ' + $Matches[2] + ', ' + $Matches[3] + ', Polska'
            $geo = Get-Nominatim $q3
            $requests++
        }
        if ($geo) { $cache[$key] = $geo; $geocoded++ } else { $failed++ }
        Start-Sleep -Milliseconds $DelayMs
    }

    if ($geo -and $geo.lat -and $geo.lon) {
        $lat = [double]::Parse([string]$geo.lat, [Globalization.CultureInfo]::InvariantCulture)
        $lon = [double]::Parse([string]$geo.lon, [Globalization.CultureInfo]::InvariantCulture)
        $geoLine = 'Geo: ' + $lat.ToString('0.######', [Globalization.CultureInfo]::InvariantCulture) + ',' + $lon.ToString('0.######', [Globalization.CultureInfo]::InvariantCulture)
        if ($content -match '<br>\s*Geo:\s*[^<]+') {
            $content = [regex]::Replace($content, '<br>\s*Geo:\s*[^<]+', ('<br>' + $geoLine), 1)
        } elseif ($content -match '<br>Specjalizacje:') {
            $content = $content -replace '<br>Specjalizacje:', ('<br>' + $geoLine + '<br>Specjalizacje:')
        } else {
            $content = $content + '<br>' + $geoLine
        }
        $row.post_content = $content
    }
}

$cache | ConvertTo-Json -Depth 4 | Set-Content -LiteralPath $CacheFile -Encoding UTF8

function Escape-Csv([string]$s) {
    if ($null -eq $s) { return '' }
    if ($s -match '[",\r\n]') { return '"' + ($s -replace '"', '""') + '"' }
    return $s
}
$lines = New-Object 'System.Collections.Generic.List[string]'
$lines.Add('post_title,post_content,miasto')
foreach ($r in $rows) {
    $lines.Add((Escape-Csv $r.post_title) + ',' + (Escape-Csv $r.post_content) + ',' + (Escape-Csv $r.miasto))
}
$enc = New-Object System.Text.UTF8Encoding($true)
[System.IO.File]::WriteAllLines($OutputCsv, $lines, $enc)

Write-Host ("Gotowe: rows={0}, geocoded={1}, fromCache={2}, failed={3}, requests={4}, out={5}" -f $rows.Count, $geocoded, $fromCache, $failed, $requests, $OutputCsv)
