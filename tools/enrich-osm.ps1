<#
.SYNOPSIS
  Uzupelnia CSV DentPilot danymi z OpenStreetMap (Overpass API, ODbL).
.DESCRIPTION
  Pobiera POI stomatologiczne z OSM (Warszawa), dopasowuje po wspolrzednych Geo
  i podobienstwie nazwy, uzupelnia tylko jawne tagi: Godziny, Telefon, Email, Strona.
  Atrybucja wymagana: (c) OpenStreetMap contributors (ODbL).
#>
param(
    [string]$InputCsv = '',
    [string]$CacheFile = '',
    [switch]$ForceRefresh,
    [int]$MaxDistanceM = 90,
    [string]$UserAgent = 'DentPilot.pl OSM enricher/1.0 (contact@dentpilot.pl)'
)
$ErrorActionPreference = 'Stop'
$repoRoot = Split-Path -Parent $PSScriptRoot
if (-not $InputCsv)  { $InputCsv  = Join-Path $repoRoot 'dane-legalne\warszawa-500.csv' }
if (-not $CacheFile) { $CacheFile = Join-Path (Split-Path -Parent $InputCsv) 'osm-dentists.json' }
if (-not (Test-Path -LiteralPath $InputCsv)) { throw ("Brak CSV: " + $InputCsv) }

function Normalize-Text([string]$s) {
    if (-not $s) { return '' }
    $n = $s.Normalize([System.Text.NormalizationForm]::FormD)
    $sb = New-Object System.Text.StringBuilder
    foreach ($ch in $n.ToCharArray()) {
        if ([System.Globalization.CharUnicodeInfo]::GetUnicodeCategory($ch) -ne [System.Globalization.UnicodeCategory]::NonSpacingMark) { [void]$sb.Append($ch) }
    }
    return (($sb.ToString().ToLowerInvariant()) -replace '[^a-z0-9]+', ' ').Trim()
}
function CsvEsc([string]$s) {
    if ($null -eq $s) { return '' }
    if ($s -match '["\r\n,]') { return '"' + ($s -replace '"', '""') + '"' }
    return $s
}
function Get-Dist([double]$lat1, [double]$lon1, [double]$lat2, [double]$lon2) {
    $R = 6371000.0
    $dLat = ($lat2 - $lat1) * [Math]::PI / 180.0
    $dLon = ($lon2 - $lon1) * [Math]::PI / 180.0
    $a = [Math]::Sin($dLat / 2) * [Math]::Sin($dLat / 2) + [Math]::Cos($lat1 * [Math]::PI / 180.0) * [Math]::Cos($lat2 * [Math]::PI / 180.0) * [Math]::Sin($dLon / 2) * [Math]::Sin($dLon / 2)
    return $R * 2 * [Math]::Atan2([Math]::Sqrt($a), [Math]::Sqrt(1 - $a))
}
function Get-NameScore([string]$a, [string]$b) {
    if (-not $a -or -not $b) { return 0.0 }
    if ($a -eq $b) { return 1.0 }
    $stop = @('gabinet','gabinety','stomatologiczny','stomatologiczna','stomatologiczne','stomatologii','stomatologia','dentystyczny','dentystyczna','dentystyczne','dentysta','dent','clinic','klinika','centrum','medyczne','medyczny','uslugi','sp','z','o','oo','p','s','c','sa','lek')
    $ta = @($a -split ' ' | Where-Object { $_.Length -ge 3 -and ($stop -notcontains $_) })
    $tb = @($b -split ' ' | Where-Object { $_.Length -ge 3 -and ($stop -notcontains $_) })
    if ($ta.Count -eq 0 -or $tb.Count -eq 0) { return 0.0 }
    $common = 0
    foreach ($t in $ta) { if ($tb -contains $t) { $common++ } }
    return [double]$common / [double]([Math]::Min($ta.Count, $tb.Count))
}
function Get-RowAddrKey([string]$addr) {
    if (-not $addr) { return '' }
    $a = ($addr -replace '^\s*(ul\.|al\.|pl\.|os\.)\s*', '')
    if ($a -match '^(.+?)\s+(\d+[A-Za-z]?(?:/\S+)?)\s*,') {
        $st = Normalize-Text $Matches[1]
        $hm = (($Matches[2] -replace '/.*$', '') -replace '[^0-9A-Za-z]', '').ToLowerInvariant()
        if ($st -and $hm) { return $st + ' ' + $hm }
    }
    return ''
}

function Convert-OsmHours([string]$raw) {
    if (-not $raw) { return '' }
    $s = ($raw.Trim() -replace '\s+', ' ')
    if ($s -eq '24/7') { return '24/7' }
    $order = @('Mo','Tu','We','Th','Fr','Sa','Su')
    $pl = @{ Mo='pn'; Tu='wt'; We='sr'; Th='czw'; Fr='pt'; Sa='sb'; Su='nd' }
    $map = @{}
    foreach ($rule in ($s -split ';')) {
        $r = $rule.Trim()
        if (-not $r) { continue }
        if ($r -notmatch '^([A-Za-z,\- ]+)\s+(\d{1,2}:\d{2}\s*-\s*\d{1,2}:\d{2})$') { return '' }
        $ds = $Matches[1].Trim(); $time = ($Matches[2] -replace '\s', '')
        if ($time -eq '00:00-24:00') { $time = '24/7' }
        if ($time -ne '24/7' -and $time -notmatch '^\d{2}:\d{2}-\d{2}:\d{2}$') { return '' }
        foreach ($tok in ($ds -split ',')) {
            $tk = $tok.Trim()
            if ($tk -match '^([A-Za-z]{2})\s*-\s*([A-Za-z]{2})$') {
                $a = [Array]::IndexOf($order, $Matches[1]); $b = [Array]::IndexOf($order, $Matches[2])
                if ($a -lt 0 -or $b -lt 0 -or $b -lt $a) { return '' }
                for ($i = $a; $i -le $b; $i++) { $map[$order[$i]] = $time }
            } elseif ($order -contains $tk) { $map[$tk] = $time } else { return '' }
        }
    }
    if ($map.Count -eq 0) { return '' }
    $vals = @($map.Values | Select-Object -Unique)
    if ($vals -contains '24/7') { if ($map.Count -eq 7 -and $vals.Count -eq 1) { return '24/7' } else { return '' } }
    $segs = New-Object 'System.Collections.Generic.List[string]'
    $week = @('Mo','Tu','We','Th','Fr')
    $wt = @($week | ForEach-Object { if ($map.ContainsKey($_)) { $map[$_] } else { '' } })
    if (@($wt | Select-Object -Unique).Count -eq 1 -and $wt[0]) {
        $segs.Add('pn-pt: ' + $wt[0])
    } else {
        foreach ($d in $week) { if ($map.ContainsKey($d)) { $segs.Add($pl[$d] + ': ' + $map[$d]) } }
    }
    foreach ($d in @('Sa','Su')) { if ($map.ContainsKey($d)) { $segs.Add($pl[$d] + ': ' + $map[$d]) } }
    if ($segs.Count -eq 0) { return '' }
    return ($segs -join ', ')
}

function Get-OsmData {
    $query = @'
[out:json][timeout:120];
(
  nwr["amenity"="dentist"](52.00,20.80,52.45,21.35);
  nwr["healthcare"="dentist"](52.00,20.80,52.45,21.35);
);
out center tags;
'@
    $base = Split-Path -Parent $CacheFile
    $qFile = Join-Path $base 'osm-query.overpassql'
    Set-Content -LiteralPath $qFile -Value $query -Encoding UTF8
    $tmp = $CacheFile + '.tmp'
    foreach ($u in @('https://overpass-api.de/api/interpreter', 'https://overpass.kumi.systems/api/interpreter')) {
        & curl.exe -s -A $UserAgent -m 180 --data-urlencode "data@$qFile" -o $tmp $u
        if ($LASTEXITCODE -eq 0 -and (Test-Path -LiteralPath $tmp) -and ((Get-Item -LiteralPath $tmp).Length -gt 5000)) {
            Move-Item -LiteralPath $tmp -Destination $CacheFile -Force
            Remove-Item -LiteralPath $qFile -Force -ErrorAction SilentlyContinue
            return
        }
    }
    throw 'Nie udalo sie pobrac danych z Overpass API.'
}
if ($ForceRefresh -or -not (Test-Path -LiteralPath $CacheFile) -or ((Get-Item -LiteralPath $CacheFile).Length -lt 5000)) {
    Write-Host '[1/3] Pobieranie OSM/Overpass...'
    Get-OsmData
} else { Write-Host '[1/3] OSM z cache.' }
$osm = Get-Content -Raw -LiteralPath $CacheFile -Encoding UTF8 | ConvertFrom-Json
$els = @($osm.elements)
$pois = New-Object 'System.Collections.Generic.List[object]'
foreach ($e in $els) {
    $lat = 0.0; $lon = 0.0
    if ($e.lat) { $lat = [double]$e.lat; $lon = [double]$e.lon }
    elseif ($e.center -and $e.center.lat) { $lat = [double]$e.center.lat; $lon = [double]$e.center.lon }
    if ($lat -eq 0 -or $lon -eq 0 -or -not $e.tags) { continue }
    $t = $e.tags
    $name = ''
    foreach ($k in @('name','brand','operator')) { if (-not $name -and $t.$k) { $name = [string]$t.$k } }
    $nn = Normalize-Text $name
    if (-not $nn) { continue }
    $stN = Normalize-Text (([string]$t.'addr:street') -replace '^\s*(ul\.|al\.|pl\.|os\.)\s*', '')
    $hm = (([string]$t.'addr:housenumber' -replace '/.*$', '') -replace '[^0-9A-Za-z]', '').ToLowerInvariant()
    $ak = if ($stN -and $hm) { $stN + ' ' + $hm } else { '' }
    $pois.Add([pscustomobject]@{
        lat = $lat; lon = $lon; nameNorm = $nn; addrKey = $ak; opening = [string]$t.opening_hours;
        phone = [string](@($t.phone, $t.'contact:phone', $t.'contact:mobile') | Where-Object { $_ } | Select-Object -First 1);
        email = [string](@($t.email, $t.'contact:email') | Where-Object { $_ } | Select-Object -First 1);
        website = [string](@($t.website, $t.'contact:website') | Where-Object { $_ } | Select-Object -First 1)
    })
}
Write-Host ('[2/3] POI OSM z nazwa i wspolrzednymi: ' + $pois.Count)
$grid = @{}; $addrCounts = @{}; $addrIndex = @{}
foreach ($p in $pois) {
    $gk = [string][Math]::Floor($p.lat / 0.005) + ':' + [string][Math]::Floor($p.lon / 0.005)
    if (-not $grid.ContainsKey($gk)) { $grid[$gk] = New-Object 'System.Collections.Generic.List[object]' }
    $grid[$gk].Add($p)
    if ($p.addrKey) {
        $addrCounts[$p.addrKey] = 1 + [int]$addrCounts[$p.addrKey]
        if (-not $addrIndex.ContainsKey($p.addrKey)) { $addrIndex[$p.addrKey] = New-Object 'System.Collections.Generic.List[object]' }
        $addrIndex[$p.addrKey].Add($p)
    }
}

$rows = @(Import-Csv -LiteralPath $InputCsv -Encoding UTF8)
$out = New-Object 'System.Collections.Generic.List[string]'
$out.Add('post_title,post_content,miasto')
$c = @{ matched = 0; hours = 0; phone = 0; email = 0; website = 0; geo = 0 }
foreach ($row in $rows) {
    $title = [string]$row.post_title
    $content = [string]$row.post_content
    $lat = 0.0; $lon = 0.0
    if ($content -match 'Geo:\s*(-?\d+(?:[.,]\d+)?)\s*,\s*(-?\d+(?:[.,]\d+)?)') {
        $lat = [double]($Matches[1] -replace ',', '.'); $lon = [double]($Matches[2] -replace ',', '.')
    }
    $addr = ''
    if ($content -match 'Adres:\s*(.+?)<br>') { $addr = $Matches[1].Trim() }
    $rowKey = if ($addr) { Get-RowAddrKey $addr } else { '' }
    $tn = Normalize-Text $title
    $near = New-Object 'System.Collections.Generic.List[object]'
    if ($lat -ne 0 -and $lon -ne 0) {
        $ci = [int][Math]::Floor($lat / 0.005); $cj = [int][Math]::Floor($lon / 0.005)
        for ($di = -1; $di -le 1; $di++) {
            for ($dj = -1; $dj -le 1; $dj++) {
                $gk = [string]($ci + $di) + ':' + [string]($cj + $dj)
                if ($grid.ContainsKey($gk)) { foreach ($q in $grid[$gk]) { $near.Add($q) } }
            }
        }
    } elseif ($rowKey -and $addrIndex.ContainsKey($rowKey)) {
        foreach ($q in $addrIndex[$rowKey]) { $near.Add($q) }
    }
    $best = $null; $bestScore = -1.0
    foreach ($p in $near) {
        $d = 0.0
        if ($lat -ne 0 -and $lon -ne 0) {
            $d = Get-Dist $lat $lon $p.lat $p.lon
            if ($d -gt $MaxDistanceM) { continue }
        }
        $addrOk = ($rowKey -and $p.addrKey -and $rowKey -eq $p.addrKey)
        $cnt = if ($addrOk) { [int]$addrCounts[$p.addrKey] } else { 0 }
        $ns = Get-NameScore $tn $p.nameNorm
        $ok = $false
        if ($addrOk -and ($ns -ge 0.2 -or $cnt -le 1)) { $ok = $true }
        if (-not $ok -and $lat -ne 0 -and $lon -ne 0 -and $ns -ge 0.5 -and $d -le 60) { $ok = $true }
        if (-not $ok) { continue }
        $sc = ($ns * 100.0) + $(if ($addrOk) { 60.0 } else { 0.0 }) - ($d / 20.0)
        if ($sc -gt $bestScore) { $bestScore = $sc; $best = $p }
    }
    if (-not $best) {
        $out.Add((CsvEsc $title) + ',' + (CsvEsc $content) + ',' + (CsvEsc ([string]$row.miasto)))
        continue
    }
    $c.matched++
    $new = $content
    if ($lat -eq 0 -and $best.lat -and $best.lon) {
        $inv = [Globalization.CultureInfo]::InvariantCulture
        $geoLine = 'Geo: ' + $best.lat.ToString('0.######', $inv) + ',' + $best.lon.ToString('0.######', $inv)
        if ($new -match '<br>Specjalizacje:') { $new = $new -replace '<br>Specjalizacje:', ('<br>' + $geoLine + '<br>Specjalizacje:') }
        else { $new += '<br>' + $geoLine }
        $c.geo++
    }
    $hrs = Convert-OsmHours $best.opening
    if ($hrs) {
        $new = [regex]::Replace($new, 'Godziny:\s*[^<]*', ('Godziny: ' + $hrs), 1)
        $c.hours++
    }
    $tel = (($best.phone -replace '[<>]', '') -replace '\s+', ' ').Trim()
    if ($tel.Length -lt 7) { $tel = '' }
    $mail = (($best.email -replace '[<>]', '') -replace '\s+', ' ').Trim()
    if ($mail -notmatch '^[^@\s]+@[^@\s]+\.[^@\s]+$') { $mail = '' }
    $web = (($best.website -replace '[<>]', '') -replace '\s+', ' ').Trim()
    if ($web -and $web -notmatch '^https?://') { $web = 'https://' + $web }
    if ($tel -or $mail -or $web) {
        $new = [regex]::Replace($new, '<br>\s*(Telefon|Email|Strona):\s*[^<]*', '')
        $ins = ''
        if ($tel)  { $ins += '<br>Telefon: ' + $tel; $c.phone++ }
        if ($mail) { $ins += '<br>Email: ' + $mail; $c.email++ }
        if ($web)  { $ins += '<br>Strona: ' + $web; $c.website++ }
        if ($new -match '<br>Specjalizacje:') { $new = $new -replace '<br>Specjalizacje:', ($ins + '<br>Specjalizacje:') }
        else { $new += $ins }
    }
    $out.Add((CsvEsc $title) + ',' + (CsvEsc $new) + ',' + (CsvEsc ([string]$row.miasto)))
}
$enc = New-Object System.Text.UTF8Encoding($true)
[System.IO.File]::WriteAllLines($InputCsv, $out, $enc)
Write-Host ('[3/3] Dopasowane: ' + $c.matched + '/' + $rows.Count + '; godziny: ' + $c.hours + ', telefon: ' + $c.phone + ', email: ' + $c.email + ', strona: ' + $c.website + ', geo_dodane: ' + $c.geo)


