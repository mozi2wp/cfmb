<#
.SYNOPSIS
    Builds the WordPress.org release zip of CFMB Kit.

.DESCRIPTION
    Run it with bin\build-zip.cmd (double-click it, or run it from a terminal).

    1. Optionally runs "npm run build" (-Build).
    2. Copies the release files listed under "files" in package.json to a
       temporary folder. Your working copy is never changed.
    3. Generates a production autoloader there with
       "composer dump-autoload --no-dev --optimize". The dev autoloader in
       vendor/composer loads PHPUnit, PHPStan and other dev files that are
       not shipped, so it must never go into the zip.
    4. Checks the result: no dev files, the autoloader loads CFMB classes,
       and every PHP file passes "php -l".
    5. Writes cfmb-kit.zip with forward-slash paths, as WordPress expects.

    The zip goes to a cfmb-kit-dist folder next to the plugin folder, so
    Plugin Check never sees it inside the plugin.

.PARAMETER Build
    Run "npm run build" before packaging.

.PARAMETER OutDir
    Folder for the zip. Default: ..\cfmb-kit-dist

.EXAMPLE
    bin\build-zip.cmd
    bin\build-zip.cmd -Build
    bin\build-zip.cmd -OutDir "C:\Users\me\Desktop"
#>
param(
    [switch] $Build,
    [string] $OutDir = ''
)

$ErrorActionPreference = 'Stop'
$Slug = 'cfmb-kit'
$Root = Split-Path -Parent $PSScriptRoot

function Step( [string] $Text ) { Write-Host "`n==> $Text" -ForegroundColor Cyan }
function Fail( [string] $Text ) { Write-Host "`nBUILD FAILED: $Text" -ForegroundColor Red; exit 1 }

if ( -not ( Test-Path ( Join-Path $Root "$Slug.php" ) ) ) {
    Fail "Can't find $Slug.php in $Root. Keep this script in the plugin's bin folder."
}

if ( '' -eq $OutDir ) {
    $OutDir = Join-Path ( Split-Path -Parent $Root ) "$Slug-dist"
}

# Tools.
if ( -not ( Get-Command php -ErrorAction SilentlyContinue ) ) {
    $xamppPhp = Join-Path ( Split-Path -Qualifier $Root ) 'XAMPP\php'
    if ( Test-Path ( Join-Path $xamppPhp 'php.exe' ) ) {
        $env:Path = "$xamppPhp;$env:Path"
    } else {
        Fail 'php was not found. Add your PHP folder (for example D:\XAMPP\php) to PATH.'
    }
}
if ( -not ( Get-Command composer -ErrorAction SilentlyContinue ) ) {
    Fail 'composer was not found. Install it from https://getcomposer.org and make sure "composer" works in a terminal.'
}

# Version, for the summary.
$header  = Get-Content ( Join-Path $Root "$Slug.php" ) -Raw
$version = if ( $header -match '(?m)^\s*\*\s*Version:\s*(\S+)' ) { $Matches[1] } else { '?' }
Write-Host "CFMB Kit $version" -ForegroundColor Green

# 1. JavaScript and CSS.
if ( $Build ) {
    Step 'npm run build'
    Push-Location $Root
    try {
        & npm run build
        if ( $LASTEXITCODE -ne 0 ) { Fail 'npm run build failed.' }
    } finally { Pop-Location }
}

# 2. Copy the release files.
Step 'Copying release files'
$package = Get-Content ( Join-Path $Root 'package.json' ) -Raw | ConvertFrom-Json
$files   = @( $package.files )
if ( $files.Count -eq 0 ) { Fail 'package.json has no "files" list.' }

$work  = Join-Path ( [System.IO.Path]::GetTempPath() ) ( "$Slug-build-" + [guid]::NewGuid().ToString( 'N' ).Substring( 0, 8 ) )
$stage = Join-Path $work $Slug
New-Item -ItemType Directory -Path $stage -Force | Out-Null

try {
    foreach ( $entry in $files ) {
        $rel = ( [string] $entry ).Trim( '/' ) -replace '/', '\'
        $src = Join-Path $Root $rel
        $dst = Join-Path $stage $rel

        # vendor/composer is regenerated below; only installed.json is needed for that.
        if ( $rel -eq 'vendor\composer' ) {
            New-Item -ItemType Directory -Path $dst -Force | Out-Null
            Copy-Item ( Join-Path $src 'installed.json' ) $dst
            continue
        }
        # vendor/autoload.php is regenerated too.
        if ( $rel -eq 'vendor\autoload.php' ) { continue }

        if ( -not ( Test-Path $src ) ) { Fail "package.json lists $entry, but it does not exist." }

        New-Item -ItemType Directory -Path ( Split-Path -Parent $dst ) -Force | Out-Null
        Copy-Item $src $dst -Recurse -Force
    }

    # Never ship OS clutter.
    Get-ChildItem $stage -Recurse -Force -Include '.DS_Store', 'Thumbs.db', 'desktop.ini' | Remove-Item -Force

    # 3. Production autoloader.
    Step 'composer dump-autoload --no-dev --optimize'
    Push-Location $stage
    try {
        & composer dump-autoload --no-dev --optimize --no-scripts --no-plugins --no-interaction
        if ( $LASTEXITCODE -ne 0 ) { Fail 'composer dump-autoload failed.' }
    } finally { Pop-Location }

    # 4. Checks.
    Step 'Checking the package'
    $composerDir = Join-Path $stage 'vendor\composer'
    if ( Test-Path ( Join-Path $composerDir 'autoload_files.php' ) ) {
        Fail 'The autoloader still loads files (autoload_files.php). Dev packages leaked in.'
    }
    $leaked = Get-ChildItem ( Join-Path $stage 'vendor' ) -Directory | Where-Object { $_.Name -ne 'composer' }
    if ( $leaked ) { Fail ( 'Unexpected vendor folders: ' + ( $leaked.Name -join ', ' ) ) }
    Get-ChildItem $composerDir -Directory | Remove-Item -Recurse -Force

    # The classmap names Composer\InstalledVersions, which dump-autoload does not copy.
    # Ship it with an installed.php that lists only this plugin, and drop the dev
    # package list in installed.json, which nothing reads at runtime.
    Copy-Item ( Join-Path $Root 'vendor\composer\InstalledVersions.php' ) $composerDir
    $installed = @"
<?php return array(
    'root' => array( 'name' => 'mozi2wp/$Slug', 'pretty_version' => '$version', 'version' => '$version.0', 'reference' => null, 'type' => 'wordpress-plugin', 'install_path' => __DIR__ . '/../../', 'aliases' => array(), 'dev' => false ),
    'versions' => array(
        'mozi2wp/$Slug' => array( 'pretty_version' => '$version', 'version' => '$version.0', 'reference' => null, 'type' => 'wordpress-plugin', 'install_path' => __DIR__ . '/../../', 'aliases' => array(), 'dev_requirement' => false ),
    ),
);
"@
    [System.IO.File]::WriteAllText( ( Join-Path $composerDir 'installed.php' ), ( $installed -replace "`r`n", "`n" ) )
    Remove-Item ( Join-Path $composerDir 'installed.json' ) -Force

    $stageForPhp = $stage -replace '\\', '/'
    & php -r "define('ABSPATH', 'x'); require '$stageForPhp/vendor/autoload.php'; exit( class_exists('CFMB\\Core\\Container') && class_exists('CFMB\\Sync\\Sync_Files') ? 0 : 1 );"
    if ( $LASTEXITCODE -ne 0 ) { Fail 'The production autoloader could not load CFMB classes.' }

    $phpFiles = Get-ChildItem $stage -Recurse -Filter '*.php'
    foreach ( $file in $phpFiles ) {
        $out = & php -l $file.FullName 2>&1
        if ( $LASTEXITCODE -ne 0 ) { Fail "Syntax error: $out" }
    }
    Write-Host ( '{0} PHP files OK' -f $phpFiles.Count )

    # 5. Zip with forward slashes.
    Step 'Writing the zip'
    New-Item -ItemType Directory -Path $OutDir -Force | Out-Null
    $zip = Join-Path ( Resolve-Path $OutDir ) "$Slug.zip"
    if ( Test-Path $zip ) { Remove-Item $zip -Force }

    Add-Type -AssemblyName System.IO.Compression
    Add-Type -AssemblyName System.IO.Compression.FileSystem
    $archive = [System.IO.Compression.ZipFile]::Open( $zip, [System.IO.Compression.ZipArchiveMode]::Create )
    $count   = 0
    try {
        foreach ( $file in Get-ChildItem $stage -Recurse -File -Force ) {
            $name = "$Slug/" + ( $file.FullName.Substring( $stage.Length + 1 ) -replace '\\', '/' )
            [void] [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile( $archive, $file.FullName, $name, [System.IO.Compression.CompressionLevel]::Optimal )
            $count++
        }
    } finally { $archive.Dispose() }

    $size = '{0:N1} MB' -f ( ( Get-Item $zip ).Length / 1MB )
    Write-Host "`nDone: $zip" -ForegroundColor Green
    Write-Host "$count files, $size, version $version"
} finally {
    if ( Test-Path $work ) { Remove-Item $work -Recurse -Force -ErrorAction SilentlyContinue }
}
