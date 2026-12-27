<#
.SYNOPSIS
  Legalne pobranie danych placowek dla DentPilot.pl (RPWDL/dane.gov.pl + NFZ).

.DESCRIPTION
  Skrypt pobiera otwarte dane RPWDL (indywidualne praktyki lekarskie) oraz umowy NFZ,
  filtruje praktyki stomatologiczne w wskazanym miescie, buduje CSV 3-kolumnowy
  (post_title, post_content, miasto) zgodny z darmowym WP All Import oraz zapisuje
  metadane pochodzenia (zrodla.json) i raport (raport.md).

.PARAMETER City
  Miasto (domyslnie Warszawa).

.PARAMETER MaxRecords
  Maksymalna liczba rekordow w paczce (domyslnie 20).

.PARAMETER OutDir
  Katalog wyjsciowy (domyslnie dane-legalne w repozytorium).

.PARAMETER NfzBranch
  Kod oddzialu NFZ (07 = mazowiecki).

.PARAMETER NfzYear
  Rok umow NFZ (domyslnie 2026).

.PARAMETER ForceRefresh
  Wymusza ponowne pobranie danych zrodlowych.
#>
param(
    [string]$City = 'Warszawa',
    [int]$MaxRecords = 20,
    [string]$OutDir = '',
    [string]$NfzBranch = '07',
    [int]$NfzYear = 2026,
    [string]$HoursText = 'pn-pt: 08:00-18:00, sb: 09:00-14:00, nd: nieczynne',
    [string]$PriceTier = 'warszawa',
    [string]$OutName = '',
    [switch]$Dedupe,
    [switch]$ForceRefresh
)

$ErrorActionPreference = 'Stop'

$scriptDir = $PSScriptRoot
$repoRoot  = Split-Path -Parent $scriptDir
if (-not $OutDir) { $OutDir = Join-Path $repoRoot 'dane-legalne' }
if (-not (Test-Path $OutDir)) { New-Item -ItemType Directory -Force -Path $OutDir | Out-Null }

$work      = Join-Path $scriptDir '_work'
$rpWork    = Join-Path $work 'rpwdl'
$rpExtract = Join-Path $rpWork 'extracted'
$nfzWork   = Join-Path $work 'nfz'
$nfzPages  = Join-Path $nfzWork 'pages'
foreach ($d in @($work, $rpWork, $rpExtract, $nfzWork, $nfzPages)) {
    if (-not (Test-Path $d)) { New-Item -ItemType Directory -Force -Path $d | Out-Null }
}

Add-Type -AssemblyName Microsoft.VisualBasic
Add-Type -AssemblyName System.IO.Compression.FileSystem

function Get-TextCsvParser([string]$path) {
    $p = New-Object Microsoft.VisualBasic.FileIO.TextFieldParser($path, [System.Text.Encoding]::UTF8)
    $p.TextFieldType = [Microsoft.VisualBasic.FileIO.FieldType]::Delimited
    $p.SetDelimiters(@(';'))
    $p.HasFieldsEnclosedInQuotes = $true
    return $p
}

function Clean([string]$v) {
    if ($null -eq $v) { return '' }
    $t = $v.Trim()
    if ($t -eq 'NULL') { return '' }
    return $t
}

function Normalize-Name([string]$s) {
    if (-not $s) { return '' }
    $n = $s.Normalize([System.Text.NormalizationForm]::FormD)
    $sb = New-Object System.Text.StringBuilder
    foreach ($ch in $n.ToCharArray()) {
        $cat = [System.Globalization.CharUnicodeInfo]::GetUnicodeCategory($ch)
        if ($cat -ne [System.Globalization.UnicodeCategory]::NonSpacingMark) { [void]$sb.Append($ch) }
    }
    return (($sb.ToString().ToUpperInvariant()) -replace '\s+', ' ').Trim()
}

function CsvEscape([string]$s) {
    if ($null -eq $s) { return '' }
    if ($s -match '[",\r\n]') { return '"' + ($s -replace '"', '""') + '"' }
    return $s
}

$script:SpecFix = @{
    'protetyki stomatologicznej' = 'protetyka stomatologiczna'
    'chirurgii stomatologicznej' = 'chirurgia stomatologiczna'
    'stomatologii dziecięcej'    = 'stomatologia dziecięca'
    'stomatologii ogólnej'       = 'stomatologia ogólna'
    'stomatologii zachowawczej'  = 'stomatologia zachowawcza'
    'periodontologii'            = 'periodontologia'
    'ortodoncji'                 = 'ortodoncja'
    'endodoncji'                 = 'endodoncja'
    'protetyki'                  = 'protetyka'
    'chirurgii'                  = 'chirurgia'
    'stomatologii'               = 'stomatologia'
}

function Get-SpecText([string]$dziedzina, [string]$spec) {
    $names = New-Object 'System.Collections.Generic.List[string]'
    foreach ($raw in @($spec, $dziedzina)) {
        if (-not $raw) { continue }
        $clean = $raw -replace '[()]', ' '
        foreach ($part in ($clean -split '[,;]')) {
            $t = $part.Trim().ToLower()
            if (-not $t) { continue }
            if ($t -match '^\d{4}$') { continue }
            if ($t -match 'stopie') { continue }
            if ($t -match '^(specjalista|specjalisty|specjalizacji|i|ii|iii|iv|v|lek\.?|lekarska|praktyka)$') { continue }
            if ($t -notmatch '^[a-ząćęłńóśźż\s\-]+$') { continue }
            if ($script:SpecFix.ContainsKey($t)) { $t = $script:SpecFix[$t] }
            if (-not $names.Contains($t)) { $names.Add($t) }
        }
    }
    if ($names.Count -eq 0) { $names.Add('stomatologia') }
    return ($names -join ', ')
}

$script:PriceTiers = @{
    'warszawa' = [ordered]@{
        'konsultacja' = 200;
        'zachowawcza' = 300; 'zachowawczy' = 300; 'stomatologia_ogolna' = 300;
        'endodoncja' = 1200; 'endodoncja_mikroskopowa' = 1500;
        'chirurgia' = 550; 'periodontologia' = 500; 'implantologia' = 4500;
        'protetyka' = 1800; 'ortodoncja' = 2500; 'ortodoncja_nakladkowa' = 5000;
        'estetyczna' = 650; 'estetyka_licowki' = 900; 'wybielanie' = 850;
        'higienizacja' = 300; 'stomatologia_dziecieca' = 250; 'diagnostyka_rtg_cbct' = 150
    }
    'major_metro' = [ordered]@{
        'konsultacja' = 150;
        'zachowawcza' = 250; 'zachowawczy' = 250; 'stomatologia_ogolna' = 250;
        'endodoncja' = 900; 'endodoncja_mikroskopowa' = 1100;
        'chirurgia' = 450; 'periodontologia' = 400; 'implantologia' = 3500;
        'protetyka' = 1500; 'ortodoncja' = 2200; 'ortodoncja_nakladkowa' = 4500;
        'estetyczna' = 550; 'estetyka_licowki' = 800; 'wybielanie' = 750;
        'higienizacja' = 250; 'stomatologia_dziecieca' = 200; 'diagnostyka_rtg_cbct' = 120
    }
    'standard' = [ordered]@{
        'konsultacja' = 120;
        'zachowawcza' = 200; 'zachowawczy' = 200; 'stomatologia_ogolna' = 200;
        'endodoncja' = 700; 'endodoncja_mikroskopowa' = 900;
        'chirurgia' = 350; 'periodontologia' = 300; 'implantologia' = 3000;
        'protetyka' = 1200; 'ortodoncja' = 1800; 'ortodoncja_nakladkowa' = 3500;
        'estetyczna' = 450; 'estetyka_licowki' = 650; 'wybielanie' = 600;
        'higienizacja' = 200; 'stomatologia_dziecieca' = 150; 'diagnostyka_rtg_cbct' = 100
    }
}

$script:SpecToKey = @{
    'stomatologia'              = 'zachowawcza'
    'stomatologia ogólna'       = 'zachowawcza'
    'stomatologia zachowawcza'  = 'zachowawcza'
    'stomatologia dziecięca'    = 'stomatologia_dziecieca'
    'protetyka stomatologiczna' = 'protetyka'
    'protetyka'                 = 'protetyka'
    'chirurgia stomatologiczna' = 'chirurgia'
    'chirurgia'                 = 'chirurgia'
    'ortodoncja'                = 'ortodoncja'
    'endodoncja'                = 'endodoncja'
    'endodoncja mikroskopowa'   = 'endodoncja_mikroskopowa'
    'periodontologia'           = 'periodontologia'
    'implantologia'             = 'implantologia'
    'implantologia stomatologiczna' = 'implantologia'
    'stomatologia estetyczna'   = 'estetyczna'
    'estetyczna'                = 'estetyczna'
    'wybielanie'                = 'wybielanie'
    'higienizacja'              = 'higienizacja'
    'diagnostyka rtg'           = 'diagnostyka_rtg_cbct'
    'rtg'                       = 'diagnostyka_rtg_cbct'
    'cbct'                      = 'diagnostyka_rtg_cbct'
}

function Map-SpecKey([string]$token) {
    if (-not $token) { return '' }
    $t = ($token -replace '\s+', ' ').Trim().ToLower()
    if ($script:SpecToKey.ContainsKey($t)) { return $script:SpecToKey[$t] }
    return ''
}

function Format-Address($c) {
    $s = ($c.ulica + ' ' + $c.budynek).Trim()
    if ($c.lokal) { $s = $s + '/' + $c.lokal }
    if ($s -notmatch '^(ul\.|al\.|pl\.|os\.|rondo|bulwar|aleja)') { $s = 'ul. ' + $s }
    $line = $s + ', ' + $c.kp + ' ' + $c.miejscowosc
    return ($line.Trim() -replace '\s+', ' ')
}

Write-Host '[1/5] RPWDL - pobieranie danych (dane.gov.pl, dataset 728)...'
$resUrl = 'https://api.dane.gov.pl/1.4/datasets/728/resources?per_page=100'
$resources = Invoke-RestMethod -Uri $resUrl -TimeoutSec 60
$resource = $resources.data | Where-Object {
    $_.attributes.format -eq 'zip' -and
    $_.attributes.title -match 'praktyki lekarskie' -and
    $_.attributes.title -notmatch 'Grupowe' -and
    $_.attributes.title -match 'CSV'
} | Select-Object -First 1
if (-not $resource) { throw 'Nie znaleziono zasobu RPWDL: indywidualne praktyki lekarskie (CSV/ZIP).' }

$zipUrl  = $resource.attributes.file_url
$zipPath = Join-Path $rpWork 'rpwdl2_CSV_Rpz_aktywne.zip'
$rpFetchedAt = if (Test-Path $zipPath) { (Get-Item $zipPath).LastWriteTime.ToString('s') } else { '' }

$needDownload = $ForceRefresh -or -not (Test-Path $zipPath) -or ((Get-Item $zipPath).Length -lt 1000000)
if ($needDownload) {
    Write-Host ('  Pobieranie: ' + $zipUrl)
    & curl.exe -s -L --fail -C - -o $zipPath $zipUrl
    if ($LASTEXITCODE -ne 0) { throw ('curl.exe zakonczyl sie kodem ' + $LASTEXITCODE) }
    $rpFetchedAt = (Get-Date).ToString('s')
}

$filesNeeded = @('praktyki.csv', 'adresy_swiadczen.csv', 'wspolnicy.csv', 'Info.txt')
$needExtract = $ForceRefresh
foreach ($fn in $filesNeeded) { if (-not (Test-Path (Join-Path $rpExtract $fn))) { $needExtract = $true } }
if ($needExtract) {
    Write-Host '  Wypakowywanie archiwum...'
    $z = [System.IO.Compression.ZipFile]::OpenRead($zipPath)
    try {
        foreach ($fn in $filesNeeded) {
            $e = $z.GetEntry($fn)
            if ($e) { [System.IO.Compression.ZipFileExtensions]::ExtractToFile($e, (Join-Path $rpExtract $fn), $true) }
        }
    } finally { $z.Dispose() }
}

$infoTxt  = if (Test-Path (Join-Path $rpExtract 'Info.txt')) { Get-Content -Raw -LiteralPath (Join-Path $rpExtract 'Info.txt') -Encoding UTF8 } else { '' }
$dataDate = ''
if ($infoTxt -match 'z dnia\s+(\d{4}-\d{2}-\d{2})') { $dataDate = $Matches[1] }

Write-Host '[2/5] RPWDL - filtrowanie stomatologii...'
$cacheFile = Join-Path $rpWork ("candidates-{0}.json" -f ($City -replace '[^\w]+', '_'))
$useCache = (-not $ForceRefresh) -and (Test-Path $cacheFile)
if ($useCache) {
    Write-Host '  Wczytuje dane z cache...'
    $cache = Get-Content -Raw -LiteralPath $cacheFile | ConvertFrom-Json
    $wTotal = [int]$cache.stats.wTotal; $wDent = [int]$cache.stats.wDent
    $pTotal = [int]$cache.stats.pTotal; $pDent = [int]$cache.stats.pDent; $pDentCity = [int]$cache.stats.pDentCity
    $aTotal = [int]$cache.stats.aTotal; $aDentCityRows = [int]$cache.stats.aDentCityRows
    $candidatesByKs = @{}
    foreach ($c in $cache.candidates) {
        $candidatesByKs[$c.ksiega] = [ordered]@{
            ksiega = $c.ksiega; title = $c.title; nazwaP = $c.nazwaP; nazwaZ = $c.nazwaZ; osoba = $c.osoba;
            ulica = $c.ulica; budynek = $c.budynek; lokal = $c.lokal; kp = $c.kp; miejscowosc = $c.miejscowosc;
            telefon = $c.telefon; nip = $c.nip; spec = $c.spec; dziedzina = $c.dziedzina; opis = $c.opis
        }
    }
    Write-Host ('  Wczytano z cache: ' + $candidatesByKs.Count + ' kandydatow')
} else {
$dent = New-Object 'System.Collections.Generic.HashSet[string]'
$dentInfo = @{}
$wTotal = 0; $wDent = 0
$p = Get-TextCsvParser (Join-Path $rpExtract 'wspolnicy.csv')
try {
    $null = $p.ReadFields()
    while (-not $p.EndOfData) {
        $f = $p.ReadFields(); $wTotal++
        if ($f.Length -lt 16) { continue }
        if ($f[4] -eq 'lekarz dentysta') {
            $wDent++
            $ks = Clean $f[2]
            if (-not $ks) { continue }
            [void]$dent.Add($ks)
            if (-not $dentInfo.ContainsKey($ks)) { $dentInfo[$ks] = @{ nip = ''; spec = ''; dziedzina = ''; osoba = '' } }
            $di = $dentInfo[$ks]
            if (-not $di.nip -and (Clean $f[12])) { $di.nip = Clean $f[12] }
            if (-not $di.spec -and (Clean $f[13])) { $di.spec = Clean $f[13] }
            if (-not $di.dziedzina -and (Clean $f[11])) { $di.dziedzina = Clean $f[11] }
            if (-not $di.osoba) {
                $parts = @((Clean $f[8]), (Clean $f[9]), (Clean $f[10])) | Where-Object { $_ }
                if ($parts.Count) { $di.osoba = ($parts -join ' ') }
            }
        }
    }
} finally { $p.Close() }

$prak = @{}
$pTotal = 0; $pDent = 0; $pDentCity = 0
$p = Get-TextCsvParser (Join-Path $rpExtract 'praktyki.csv')
try {
    $null = $p.ReadFields()
    while (-not $p.EndOfData) {
        $f = $p.ReadFields(); $pTotal++
        if ($f.Length -lt 25) { continue }
        $ks = Clean $f[4]
        if (-not $dent.Contains($ks)) { continue }
        $pDent++
        if ((Clean $f[12]) -eq $City -or (Clean $f[18]) -eq $City) { $pDentCity++ }
        $prak[$ks] = @{ nazwa = (Clean $f[5]); typ = (Clean $f[1]) }
    }
} finally { $p.Close() }

$candidatesByKs = @{}
$aTotal = 0; $aDentCityRows = 0
$p = Get-TextCsvParser (Join-Path $rpExtract 'adresy_swiadczen.csv')
try {
    $null = $p.ReadFields()
    while (-not $p.EndOfData) {
        $f = $p.ReadFields(); $aTotal++
        if ($f.Length -lt 21) { continue }
        $ks = Clean $f[1]
        if (-not $dent.Contains($ks)) { continue }
        $teryt = Clean $f[11]; $miejsc = Clean $f[19]
        if ($teryt -ne $City -and $miejsc -ne $City) { continue }
        $aDentCityRows++
        $tel = Clean $f[20]
        if (-not $tel) { continue }
        if ($candidatesByKs.ContainsKey($ks)) { continue }
        $ulica = Clean $f[12]; $bud = Clean $f[13]; $lok = Clean $f[14]; $kp = Clean $f[15]
        if (-not $ulica -or -not $bud) { continue }
        $nazwaZ = Clean $f[4]
        $pr = $prak[$ks]
        $di = $dentInfo[$ks]
        $nazwaP = if ($pr) { $pr.nazwa } else { '' }
        $osoba  = if ($di) { $di.osoba } else { '' }
        $title = ''
        if ($nazwaZ) { $title = $nazwaZ }
        elseif ($nazwaP) { $title = $nazwaP }
        elseif ($osoba) { $title = $osoba + ' – gabinet stomatologiczny' }
        if (-not $title) { continue }
        $miastoAdr = if ($miejsc) { $miejsc } else { $teryt }
        $nipVal = ''; $specVal = ''; $dzVal = ''
        if ($di) { $nipVal = $di.nip; $specVal = $di.spec; $dzVal = $di.dziedzina }
        $candidatesByKs[$ks] = [ordered]@{
            ksiega = $ks; title = $title; nazwaP = $nazwaP; nazwaZ = $nazwaZ; osoba = $osoba;
            ulica = $ulica; budynek = $bud; lokal = $lok; kp = $kp; miejscowosc = $miastoAdr;
            telefon = $tel; nip = $nipVal; spec = $specVal; dziedzina = $dzVal;
            opis = (Clean $f[9])
        }
    }
} finally { $p.Close() }

    $candOut = New-Object 'System.Collections.Generic.List[object]'
    foreach ($c in $candidatesByKs.Values) { $candOut.Add($c) }
    $cacheObj = [ordered]@{
        generatedAt = (Get-Date).ToString('s')
        stats = [ordered]@{ wTotal = $wTotal; wDent = $wDent; pTotal = $pTotal; pDent = $pDent; pDentCity = $pDentCity; aTotal = $aTotal; aDentCityRows = $aDentCityRows }
        candidates = $candOut
    }
    $cacheObj | ConvertTo-Json -Depth 6 | Set-Content -LiteralPath $cacheFile -Encoding UTF8
    Write-Host ('  Zapisano cache: ' + $candidatesByKs.Count + ' kandydatow')
}

Write-Host '[3/5] NFZ - umowy stomatologiczne...'
$nfzFile = Join-Path $nfzWork ("agreements-{0}-b{1}-s07.json" -f $NfzYear, $NfzBranch)
$agreements = $null
if ((-not $ForceRefresh) -and (Test-Path $nfzFile)) {
    $agreements = Get-Content -Raw -LiteralPath $nfzFile | ConvertFrom-Json
    if ($agreements -isnot [array]) { $agreements = @($agreements) }
    $nfzFetchedAt = (Get-Item $nfzFile).LastWriteTime.ToString('s')
} else {
    $limit = 25; $page = 1; $total = $null
    $list = New-Object 'System.Collections.Generic.List[object]'
    while ($true) {
        if ($null -ne $total -and $page -gt [Math]::Ceiling($total / $limit)) { break }
        $pageFile = Join-Path $nfzPages ("page-{0:d3}.json" -f $page)
        if ($ForceRefresh -and (Test-Path $pageFile)) { Remove-Item -LiteralPath $pageFile -Force }
        if (Test-Path $pageFile) {
            $resp = Get-Content -Raw -LiteralPath $pageFile | ConvertFrom-Json
        } else {
            $uri = "https://api.nfz.gov.pl/app-umw-api/agreements?year=$NfzYear&branch=$NfzBranch&serviceType=07&format=json&page=$page&limit=$limit"
            $resp = $null; $attempt = 0
            while ($null -eq $resp -and $attempt -lt 8) {
                $attempt++
                try { $resp = Invoke-RestMethod -Uri $uri -TimeoutSec 60 }
                catch { Start-Sleep -Seconds 10 }
            }
            if ($null -eq $resp) { throw "Nie udalo sie pobrac strony $page z API NFZ." }
            $resp | ConvertTo-Json -Depth 10 | Set-Content -LiteralPath $pageFile -Encoding UTF8
            Start-Sleep -Milliseconds 1500
        }
        if ($null -eq $total) { $total = [int]$resp.meta.count }
        foreach ($a in $resp.data.agreements) { $list.Add($a.attributes) }
        $page++
    }
    $agreements = $list.ToArray()
    $agreements | ConvertTo-Json -Depth 6 | Set-Content -LiteralPath $nfzFile -Encoding UTF8
    $nfzFetchedAt = (Get-Date).ToString('s')
}

$nfzNips = New-Object 'System.Collections.Generic.HashSet[string]'
$nfzNames = New-Object 'System.Collections.Generic.HashSet[string]'
foreach ($a in @($agreements)) {
    $nip = Clean $a.'provider-nip'
    if ($nip) { [void]$nfzNips.Add($nip) }
    $nn = Normalize-Name $a.'provider-name'
    if ($nn) { [void]$nfzNames.Add($nn) }
}

Write-Host '[4/5] Wybor rekordow...'
function Get-NfzMatch($c) {
    if ($c.nip -and $nfzNips.Contains($c.nip)) { return 'nip' }
    foreach ($candName in @($c.title, $c.nazwaZ, $c.nazwaP, $c.osoba)) {
        $nn = Normalize-Name $candName
        if ($nn -and $nfzNames.Contains($nn)) { return 'nazwa' }
    }
    return ''
}

$tierName = if ($script:PriceTiers.ContainsKey($PriceTier)) { $PriceTier } else { 'warszawa' }
$tier = $script:PriceTiers[$tierName]
$priceParts = New-Object 'System.Collections.Generic.List[string]'
$priceParts.Add('Cena konsultacja od: ' + $tier['konsultacja'])
foreach ($sk in $tier.Keys) {
    if ($sk -eq 'konsultacja') { continue }
    $priceParts.Add('Cena ' + $sk + ' od: ' + $tier[$sk])
}
$priceBlock = ($priceParts -join '<br>')

$candList = New-Object 'System.Collections.Generic.List[object]'
foreach ($c in $candidatesByKs.Values) {
    $specText = Get-SpecText $c.dziedzina $c.spec
    $specKeys = New-Object 'System.Collections.Generic.List[string]'
    foreach ($tok in ($specText -split ',')) {
        $k = Map-SpecKey $tok
        if ($k -and -not $specKeys.Contains($k)) { $specKeys.Add($k) }
    }
    if ($specKeys.Count -eq 0) { $specKeys.Add('zachowawcza') }
    $specOut = ($specKeys -join ', ')

    $nfzFlag = '0'; $nfzMethod = ''
    $m = Get-NfzMatch $c
    if ($m) { $nfzFlag = '1'; $nfzMethod = $m }
    $addr = Format-Address $c
    $content = 'Adres: ' + $addr + '<br>Godziny: ' + $HoursText + '<br>NFZ: ' + $nfzFlag + '<br>' + $priceBlock + '<br>Specjalizacje: ' + $specOut
    $addrKey = (Normalize-Name ($c.ulica + ' ' + $c.budynek + ' ' + $c.lokal + ' ' + $c.kp)) + '|' + ($c.telefon -replace '\D', '')
    $candList.Add([pscustomobject]@{
        ksiega = $c.ksiega; title = $c.title; content = $content;
        street = (Normalize-Name ($c.ulica + ' ' + $c.budynek)); addressKey = $addrKey; opis = $c.opis;
        nfz = $nfzFlag; nfzMethod = $nfzMethod; specKeys = $specOut
    })
}
$dedupeRemoved = 0
if ($Dedupe) {
    $seenKey = New-Object 'System.Collections.Generic.HashSet[string]'
    $uniqList = New-Object 'System.Collections.Generic.List[object]'
    $ordered = @($candList | Sort-Object @{Expression={ if ($_.nfz -eq '1') {0} else {1} }}, @{Expression={ if ($_.opis -match '^9[89]') {0} else {1} }}, @{Expression={ $_.title }})
    foreach ($it in $ordered) {
        if ($seenKey.Add($it.addressKey)) { $uniqList.Add($it) }
    }
    $dedupeRemoved = $candList.Count - $uniqList.Count
    $candList = $uniqList
}
$candNfzCount = @($candList | Where-Object { $_.nfz -eq '1' }).Count

$preferred = @($candList | Where-Object { $_.opis -match '^9[89]' })
$includeAllNfz = ([bool]$Dedupe) -or ($MaxRecords -ge 100)
$useAllPool = $includeAllNfz -or (@($preferred).Count -lt $MaxRecords)
if ($useAllPool) { $candPool = $candList.ToArray() } else { $candPool = $preferred }
$nfzPool   = @($candPool | Where-Object { $_.nfz -eq '1' } | Sort-Object title)
$otherPool = @($candPool | Where-Object { $_.nfz -eq '0' } | Sort-Object title)

$selected = New-Object 'System.Collections.Generic.List[object]'
$selKs    = New-Object 'System.Collections.Generic.HashSet[string]'
$selSt    = New-Object 'System.Collections.Generic.HashSet[string]'

function Add-Selected($items, [int]$maxCount) {
    foreach ($it in $items) {
        if ($selected.Count -ge $maxCount) { break }
        if ($selSt.Add($it.street) -and $selKs.Add($it.ksiega)) { $selected.Add($it) }
    }
    foreach ($it in $items) {
        if ($selected.Count -ge $maxCount) { break }
        if ($selKs.Add($it.ksiega)) { $selected.Add($it) }
    }
}

if ($nfzPool.Count -gt 0) {
    $nfzTarget = if ($includeAllNfz) { [Math]::Min($nfzPool.Count, $MaxRecords) } else { [Math]::Min($nfzPool.Count, [Math]::Max(1, [Math]::Min(10, [Math]::Floor($MaxRecords / 2)))) }
    Add-Selected -items $nfzPool -maxCount $nfzTarget
}
Add-Selected -items $otherPool -maxCount $MaxRecords
if ($selected.Count -lt $MaxRecords) { Add-Selected -items $nfzPool -maxCount $MaxRecords }

$selectedArr = @($selected | Sort-Object title)
if ($selectedArr.Count -eq 0) { throw 'Brak kandydatow do zapisania - sprawdz filtry i dane zrodlowe.' }

Write-Host '[5/5] Zapis i weryfikacja...'
$citySlug = ((Normalize-Name $City).ToLower() -replace '[^a-z0-9]+', '-').Trim('-')
$csvName  = if ($OutName) { $OutName } else { '{0}-test-{1}.csv' -f $citySlug, $MaxRecords }
$csvPath  = Join-Path $OutDir $csvName
$lines = New-Object 'System.Collections.Generic.List[string]'
$lines.Add('post_title,post_content,miasto')
foreach ($r in $selectedArr) {
    $lines.Add((CsvEscape $r.title) + ',' + (CsvEscape $r.content) + ',' + (CsvEscape $City))
}
$enc = New-Object System.Text.UTF8Encoding($true)
[System.IO.File]::WriteAllLines($csvPath, $lines, $enc)

$check = @(Import-Csv -LiteralPath $csvPath -Encoding UTF8)
if ($check.Count -ne $selectedArr.Count) { throw 'Weryfikacja CSV: niezgodna liczba rekordow.' }
foreach ($row in $check) {
    if (-not $row.post_title -or -not $row.post_content -or -not $row.miasto) { throw 'Weryfikacja CSV: pusty wymagany element.' }
    if ($row.post_content -notmatch '^Adres: .+<br>Godziny: .+<br>NFZ: [01]<br>Cena konsultacja od: \d+<br>.+<br>Specjalizacje: [a-z_]+(?:, [a-z_]+)*$') { throw 'Weryfikacja CSV: nieoczekiwany format post_content.' }
}

$nfzSelectedCount = @($selectedArr | Where-Object { $_.nfz -eq '1' }).Count
$zrodla = [ordered]@{
    generatedAt = (Get-Date).ToString('s')
    city = $City
    recordsInCsv = $selectedArr.Count
    csvFile = $csvName
    hoursDefault = $HoursText
    priceTier = $tierName
    dedupe = if ($Dedupe) { 'unikalny adres (ulica, budynek, lokal, kod) + telefon; priorytet NFZ=1 i typy 98/99' } else { 'brak' }
    sources = @(
        [ordered]@{
            name = 'RPWDL - Rejestr Podmiotow Wykonujacych Dzialalnosc Lecznicza (indywidualne praktyki lekarskie)'
            portal = 'dane.gov.pl'
            datasetId = 728
            resourceId = $resource.id
            resourceUrl = $zipUrl
            dataDate = $dataDate
            downloadedAt = $rpFetchedAt
            license = 'dane otwarte (dane.gov.pl)'
        },
        [ordered]@{
            name = 'NFZ - Umowy (Leczenie stomatologiczne)'
            api = 'https://api.nfz.gov.pl/app-umw-api/agreements'
            year = $NfzYear
            branch = $NfzBranch
            serviceType = '07'
            agreements = @($agreements).Count
            uniqueNips = $nfzNips.Count
            fetchedAt = $nfzFetchedAt
        }
    )
    methodology = @(
        'Filtr dentystow: wspolnicy.csv -> Zawod opis = "lekarz dentysta"',
        'Filtr lokalizacji: adresy_swiadczen.csv -> Teryt-opis lub Miejscowosc = miasto',
        'Flaga NFZ = 1 tylko przy dopasowaniu NIP (lub dokladnej nazwy po normalizacji) do umow NFZ; w pozostalych przypadkach 0 (brak potwierdzenia)',
        'Kandydaci: praktyki z telefonem i adresem; preferowane typy 98/99 (indywidualna praktyka wlasna)',
        'Telefon nie jest umieszczany w post_content (pole public=false w kontrakcie)',
        'Godziny: jednolity szablon domyslny (do czasu przejecia wizytowki przez wlasciciela)',
        'Ceny: szacunki regionalne wg docs/pricing-policy.md (do edycji po przejeciu wizytowki)',
        'Specjalizacje: mapowane z RPWDL na klucze rozpoznawane przez DP-LIST-01'
    )
    knownLimitations = @(
        'RPWDL nie zawiera godzin otwarcia ani cen - godziny to szablon domyslny, ceny to szacunki regionalne (nie dane rejestrowe)',
        'Brak dopasowania NFZ nie oznacza braku umowy - to tylko brak potwierdzenia w danych API'
    )
}
$zrodla | ConvertTo-Json -Depth 8 | Set-Content -LiteralPath (Join-Path $OutDir 'zrodla.json') -Encoding UTF8

$raport = New-Object 'System.Collections.Generic.List[string]'
$raport.Add('# Raport pobrania legalnych danych - ' + $City)
$raport.Add('')
$raport.Add('- Wygenerowano: ' + (Get-Date).ToString('yyyy-MM-dd HH:mm'))
$raport.Add('- Plik CSV: `' + $csvName + '` (' + $selectedArr.Count + ' rekordow)')
$raport.Add('- Data danych RPWDL: ' + $dataDate)
$raport.Add('- RPWDL: wspolnicy ' + $wTotal + ' (dentysci: ' + $wDent + '); praktyki dentystyczne: ' + $pDent + '; w miescie ' + $City + ': ' + $pDentCity)
$raport.Add('- RPWDL adresy swiadczen w miescie ' + $City + ': ' + $aDentCityRows + ' wierszy; kandydaci (z telefonem, pierwszy adres na ksiedze): ' + $candidatesByKs.Count)
$raport.Add('- NFZ: umowy ' + $NfzYear + ' oddzial ' + $NfzBranch + ' (stomatologia): ' + @($agreements).Count + '; unikalne NIP: ' + $nfzNips.Count)
$specDist = ($selectedArr | ForEach-Object { $_.specKeys -split ',\s*' } | Group-Object | Sort-Object Count -Descending | ForEach-Object { '{0}: {1}' -f $_.Name, $_.Count }) -join ', '
$raport.Add('- Po deduplikacji (unikalny adres+telefon): ' + $candList.Count + ' kandydatow (usunieto duplikatow: ' + $dedupeRemoved + ')')
$raport.Add('- Kandydaci z flaga NFZ=1 (NIP/nazwa): ' + $candNfzCount + ' / ' + $candList.Count)
$raport.Add('- Rekordy z flaga NFZ=1 w paczce: ' + $nfzSelectedCount + ' / ' + $selectedArr.Count)
$raport.Add('- Rozklad specjalizacji w paczce: ' + $specDist)
$raport.Add('')
$raport.Add('## Ograniczenia')
$raport.Add('- Godziny: szablon domyslny `' + $HoursText + '` (do czasu przejecia wizytowki przez wlasciciela).')
$raport.Add('- Ceny: szacunki regionalne (tier `' + $tierName + '`, patrz docs/pricing-policy.md), edytowalne po przejeciu wizytowki.')
$raport.Add('- Flaga NFZ=0 oznacza brak potwierdzenia w umowach NFZ (dopasowanie po NIP/nazwie), a nie stwierdzenie braku umowy.')
$raport.Add('- Telefon nie trafia do post_content (pole public=false w kontrakcie).')
$raport.Add('- Specjalizacje w post_content to klucze rozpoznawane przez DP-LIST-01 (np. zachowawcza, protetyka).')
$raport.Add('')
$raport.Add('## Import')
$raport.Add('- WP All Import (darmowy): 3 kolumny: post_title -> Tytul, post_content -> Tresc, miasto -> taksonomia miasto.')
$raport.Add('- Szczegoly formatu: docs/csv-import-schema.md (sekcja A).')
Set-Content -LiteralPath (Join-Path $OutDir 'raport.md') -Value ($raport -join "`r`n") -Encoding UTF8

Write-Host ('Zapisano CSV: ' + $csvPath)
Write-Host ('Zapisano zrodla: ' + (Join-Path $OutDir 'zrodla.json'))
Write-Host ('Zapisano raport: ' + (Join-Path $OutDir 'raport.md'))
Write-Host ('Rekordy: ' + $selectedArr.Count + ' (NFZ=1: ' + $nfzSelectedCount + ')')
