<#
.SYNOPSIS
  Czysci tytuly placowek: usuwa cudzyslowy i nadaje unikalne nazwy duplikatom (dopisuje ulice).
.DESCRIPTION
  Czyta CSV 3-kolumnowy (post_title, post_content, miasto), usuwa znaki cudzyslowu
  z post_title, a dla duplikatow (np. oddzialy sieci) dopisuje ulice z pola Adres.
  Zapisuje CSV w miejscu (UTF-8 z BOM).
.PARAMETER InputCsv
  Plik wejsciowy (domyslnie dane-legalne/warszawa-500.csv).
.PARAMETER OutputCsv
  Plik wyjsciowy (domyslnie nadpisuje wejsciowy).
#>
param(
    [string]$InputCsv = '',
    [string]$OutputCsv = ''
)
$ErrorActionPreference = 'Stop'
$repoRoot = Split-Path -Parent $PSScriptRoot
if (-not $InputCsv)  { $InputCsv  = Join-Path $repoRoot 'dane-legalne\warszawa-500.csv' }
if (-not $OutputCsv) { $OutputCsv = $InputCsv }
if (-not (Test-Path -LiteralPath $InputCsv)) { throw ("Brak CSV: " + $InputCsv) }

function Clean-Title([string]$t) {
    if (-not $t) { return '' }
    $x = $t -replace '[\u201E\u201C\u201D\u201F\u2018\u2019\u201A\u201B"]', ''
    $x = ($x -replace '\s+', ' ').Trim()
    if (-not $x) { $x = 'Gabinet stomatologiczny' }
    return $x
}
function Get-Street([string]$content) {
    if ($content -match 'Adres:\s*([^,<]+)') {
        $s = $Matches[1] -replace '[\u201E\u201C\u201D\u201F\u2018\u2019\u201A\u201B"]', ''
        return (($s -replace '\s+', ' ').Trim())
    }
    return ''
}
function Esc([string]$s) {
    if ($null -eq $s) { return '' }
    if ($s -match '["\r\n,]') { return '"' + ($s -replace '"', '""') + '"' }
    return $s
}

$rows = @(Import-Csv -LiteralPath $InputCsv -Encoding UTF8)
if ($rows.Count -eq 0) { throw 'CSV nie zawiera rekordow.' }
foreach ($row in $rows) { $row.post_title = Clean-Title ([string]$row.post_title) }

$groups = @{}
foreach ($row in $rows) {
    $k = $row.post_title.ToLowerInvariant()
    if (-not $groups.ContainsKey($k)) { $groups[$k] = New-Object 'System.Collections.Generic.List[object]' }
    $groups[$k].Add($row)
}
$suffixed = 0
foreach ($g in $groups.Values) {
    if ($g.Count -le 1) { continue }
    $used = @{}
    foreach ($row in $g) {
        $base = [string]$row.post_title
        $street = Get-Street ([string]$row.post_content)
        $cand = if ($street) { $base + ' – ' + $street } else { $base }
        $n = 1
        while ($used.ContainsKey($cand.ToLowerInvariant())) {
            $n++
            $cand = $base + ' – ' + $street + ' (' + $n + ')'
        }
        $used[$cand.ToLowerInvariant()] = 1
        $row.post_title = $cand
        $suffixed++
    }
}
$final = @{}
foreach ($row in $rows) {
    $k = $row.post_title.ToLowerInvariant()
    if ($final.ContainsKey($k)) { $final[$k]++; $row.post_title = $row.post_title + ' (' + $final[$k] + ')' } else { $final[$k] = 1 }
}
$lines = New-Object 'System.Collections.Generic.List[string]'
$lines.Add('post_title,post_content,miasto')
foreach ($row in $rows) {
    $lines.Add((Esc ([string]$row.post_title)) + ',' + (Esc ([string]$row.post_content)) + ',' + (Esc ([string]$row.miasto)))
}
$enc = New-Object System.Text.UTF8Encoding($true)
[System.IO.File]::WriteAllLines($OutputCsv, $lines, $enc)
$uniq = @($rows | ForEach-Object { $_.post_title.ToLowerInvariant() } | Select-Object -Unique).Count
Write-Host ("Titles fixed: rows={0}, dupRowsSuffixed={1}, uniqueTitles={2}, out={3}" -f $rows.Count, $suffixed, $uniq, $OutputCsv)
