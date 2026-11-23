# Hapus file lama yang sudah tidak dipakai DeSanur (hasil audit).
# Jalankan dari folder project: powershell -ExecutionPolicy Bypass -File .\hapus-file-lama.ps1
$ErrorActionPreference = "Stop"
if (-not (Test-Path ".\artisan")) { throw "Jalankan script ini dari folder project DeSanur (yang berisi file artisan)." }
$files = @(
    "app\Http\Controllers\Admin\.gitkeep",
    "app\Http\Controllers\Auth\.gitkeep",
    "app\Http\Controllers\Public\.gitkeep",
    "app\Http\Controllers\Traveler\.gitkeep",
    "app\Livewire\Admin\Category\.gitkeep",
    "app\Livewire\Admin\Dashboard\.gitkeep",
    "app\Livewire\Admin\Destination\.gitkeep",
    "app\Livewire\Admin\Review\.gitkeep",
    "app\Livewire\Public\Destination\.gitkeep",
    "app\Livewire\Public\Recommendation\.gitkeep",
    "app\Livewire\Traveler\Itinerary\.gitkeep",
    "app\Livewire\Traveler\Profile\.gitkeep",
    "app\Livewire\Traveler\Review\.gitkeep",
    "docs\ERD\.gitkeep",
    "docs\SRS\.gitkeep",
    "public\images\bersih.jpg",
    "public\images\feature.jpg",
    "public\images\hero.jpg",
    "public\images\museum.jpg",
    "public\images\pantai-sanur.jpg",
    "resources\js\bootstrap.js",
    "resources\js\components\vue\.gitkeep",
    "resources\views\beranda\.gitkeep",
    "resources\views\public\.gitkeep",
    "tests\Feature\ExampleTest.php",
    "tests\Unit\ExampleTest.php"
)
foreach ($f in $files) { if (Test-Path $f) { Remove-Item $f -Force; Write-Host "Dihapus: $f" } }
# Folder kerangka yang kini kosong
$dirs = @("app\Http\Controllers\Admin","app\Http\Controllers\Auth","app\Http\Controllers\Public","app\Http\Controllers\Traveler","app\Livewire\Admin\Category","app\Livewire\Admin\Dashboard","app\Livewire\Admin\Destination","app\Livewire\Admin\Review","app\Livewire\Admin","app\Livewire\Public\Destination","app\Livewire\Public\Recommendation","app\Livewire\Traveler\Itinerary","app\Livewire\Traveler\Profile","app\Livewire\Traveler\Review","resources\js\components\vue","resources\js\components","resources\views\beranda","resources\views\public")
foreach ($d in $dirs) { if ((Test-Path $d) -and -not (Get-ChildItem $d -Force)) { Remove-Item $d -Force; Write-Host "Folder kosong dihapus: $d" } }
# Script ini cukup dijalankan sekali, lalu menghapus dirinya sendiri.
Remove-Item -LiteralPath $PSCommandPath -Force
Write-Host "Selesai. Jalankan: npm install; npm run build; php artisan optimize:clear" -ForegroundColor Green
