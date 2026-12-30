# Pobiera pliki asystenta kadru (E3-G: MediaPipe Tasks Vision + Face Landmarker) do models\faceguide\1\.
# Następnie wgraj zawartość tego folderu na hosting do: wp-content/uploads/dp-models/faceguide/1/
# (razem z plikiem .htaccess — poprawne MIME dla .mjs/.wasm). Folder models\ jest w .gitignore.
$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$out  = Join-Path $root 'models\faceguide\1'
$tmp  = Join-Path $env:TEMP 'dp-faceguide-dl'
$ver  = '0.10.21'
New-Item -ItemType Directory -Force -Path (Join-Path $out 'wasm'), $tmp | Out-Null
$tgz = Join-Path $tmp 'tasks.tgz'
Write-Host "Pobieram @mediapipe/tasks-vision $ver ..."
Invoke-WebRequest -Uri "https://registry.npmjs.org/@mediapipe/tasks-vision/-/tasks-vision-$ver.tgz" -OutFile $tgz -UseBasicParsing
tar -xzf $tgz -C $tmp
Copy-Item (Join-Path $tmp 'package\vision_bundle.mjs') (Join-Path $out 'vision_bundle.mjs') -Force
Copy-Item (Join-Path $tmp 'package\wasm\vision_wasm_internal.js') (Join-Path $out 'wasm\vision_wasm_internal.js') -Force
Copy-Item (Join-Path $tmp 'package\wasm\vision_wasm_internal.wasm') (Join-Path $out 'wasm\vision_wasm_internal.wasm') -Force
Write-Host 'Pobieram model face_landmarker.task ...'
Invoke-WebRequest -Uri 'https://storage.googleapis.com/mediapipe-models/face_landmarker/face_landmarker/float16/1/face_landmarker.task' -OutFile (Join-Path $out 'face_landmarker.task') -UseBasicParsing
Remove-Item -Recurse -Force $tmp -ErrorAction SilentlyContinue
Write-Host 'Gotowe. Pliki do wgrania na hosting:'
Get-ChildItem $out -Recurse -File | Select-Object FullName, Length
