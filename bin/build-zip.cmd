@echo off
rem ==========================================================================
rem  Builds the WordPress.org release zip of CFMB Kit. No PowerShell needed.
rem
rem  Usage:  double-click this file, or from a terminal:
rem            bin\build-zip.cmd                  package the current build
rem            bin\build-zip.cmd -Build           run "npm run build" first
rem            bin\build-zip.cmd -OutDir "C:\x"   write the zip somewhere else
rem
rem  Output: cfmb-kit.zip in a cfmb-kit-dist folder next to the plugin folder,
rem          so Plugin Check never sees it inside the plugin.
rem
rem  Steps:
rem    1. Copies the files listed under "files" in package.json to a temporary
rem       folder. Your working copy is never changed.
rem    2. Generates a production autoloader there with
rem       "composer dump-autoload --no-dev". The dev autoloader in
rem       vendor\composer loads PHPUnit, PHPStan and other dev files that are
rem       not shipped, so it must never go into the zip.
rem    3. Checks: no dev files, every autoloaded class file exists, CFMB
rem       classes load, every PHP file passes "php -l".
rem    4. Zips with forward-slash paths using Windows' built-in tar.exe
rem       (PHP's ZipArchive is used if tar.exe is missing).
rem
rem  Needs: PHP (falls back to X:\XAMPP\php) and Composer on PATH.
rem          npm only with -Build.
rem ==========================================================================
setlocal EnableExtensions DisableDelayedExpansion

set "SLUG=cfmb-kit"
set "BUILD="
set "OUTDIR="
set "ERR="
set "WORK="

rem ---- Options -------------------------------------------------------------
:args
if "%~1"=="" goto args_done
if /i "%~1"=="-Build"   (set "BUILD=1" & shift & goto args)
if /i "%~1"=="--build"  (set "BUILD=1" & shift & goto args)
if /i "%~1"=="-OutDir"  (set "OUTDIR=%~2" & shift & shift & goto args)
if /i "%~1"=="--outdir" (set "OUTDIR=%~2" & shift & shift & goto args)
set "ERR=Unknown option: %~1"
goto fail
:args_done

rem ---- Paths ---------------------------------------------------------------
for %%I in ("%~dp0..") do set "ROOT=%%~fI"
if not exist "%ROOT%\%SLUG%.php" (
    set "ERR=Can't find %SLUG%.php in %ROOT%. Keep this file in the plugin's bin folder."
    goto fail
)
if not defined OUTDIR for %%I in ("%ROOT%\..") do set "OUTDIR=%%~fI\%SLUG%-dist"

rem ---- Tools ---------------------------------------------------------------
where php >nul 2>&1
if errorlevel 1 if exist "%~d0\XAMPP\php\php.exe" set "PATH=%~d0\XAMPP\php;%PATH%"
where php >nul 2>&1
if errorlevel 1 (
    set "ERR=php was not found. Add your PHP folder, for example D:\XAMPP\php, to PATH."
    goto fail
)
where composer >nul 2>&1
if errorlevel 1 (
    set "ERR=composer was not found. Install it from https://getcomposer.org and check that composer works in a terminal."
    goto fail
)

set "VERSION=?"
for /f "usebackq delims=" %%V in (`php -r "if (preg_match('/\*[ \t]*Version:[ \t]*(\S+)/i', file_get_contents($argv[1]), $m)) echo $m[1];" "%ROOT%\%SLUG%.php"`) do set "VERSION=%%V"
echo CFMB Kit %VERSION%

rem ---- 1. JavaScript and CSS (optional) ------------------------------------
if not defined BUILD goto copy_files
echo.
echo ==^> npm run build
pushd "%ROOT%"
call npm run build
if errorlevel 1 (
    popd
    set "ERR=npm run build failed."
    goto fail
)
popd

rem ---- 2. Copy the release files -------------------------------------------
:copy_files
echo.
echo ==^> Copying release files
set "WORK=%TEMP%\%SLUG%-build-%RANDOM%%RANDOM%"
set "STAGE=%WORK%\%SLUG%"
mkdir "%STAGE%" >nul 2>&1
if not exist "%STAGE%\" (
    set "ERR=Could not create the temporary folder %STAGE%."
    goto fail
)

set "FILES=0"
for /f "usebackq delims=" %%F in (`php -r "$p = json_decode(file_get_contents($argv[1]), true); foreach ((array) ($p['files'] ?? array()) as $f) echo trim($f, '/'), PHP_EOL;" "%ROOT%\package.json"`) do (
    set /a FILES+=1 >nul
    call :copy_entry "%%F"
)
if "%FILES%"=="0" set "ERR=package.json has no files list."
if defined ERR goto fail

rem ---- 3. Production autoloader --------------------------------------------
echo.
echo ==^> composer dump-autoload --no-dev --optimize
pushd "%STAGE%"
call composer dump-autoload --no-dev --optimize --no-scripts --no-plugins --no-interaction
if errorlevel 1 (
    popd
    set "ERR=composer dump-autoload failed."
    goto fail
)
popd

rem ---- 4. Checks -----------------------------------------------------------
echo.
echo ==^> Checking the package
set "CDIR=%STAGE%\vendor\composer"

if exist "%CDIR%\autoload_files.php" (
    set "ERR=The autoloader still loads files from autoload_files.php. Dev packages leaked in."
    goto fail
)
for /d %%D in ("%STAGE%\vendor\*") do if /i not "%%~nxD"=="composer" set "ERR=Unexpected vendor folder: %%~nxD"
if defined ERR goto fail
for /d %%D in ("%CDIR%\*") do rd /s /q "%%~fD"

rem The classmap names Composer\InstalledVersions, which dump-autoload does not
rem copy. Ship it with an installed.php that lists only this plugin, and drop
rem installed.json, the dev package list nothing reads at runtime.
copy /y "%ROOT%\vendor\composer\InstalledVersions.php" "%CDIR%\" >nul
if errorlevel 1 (
    set "ERR=vendor\composer\InstalledVersions.php is missing. Run composer install."
    goto fail
)
php -r "$n = 'mozi2wp/' . $argv[3]; $v = $argv[2]; $b = array('pretty_version' => $v, 'version' => $v . '.0', 'reference' => null, 'type' => 'wordpress-plugin', 'install_path' => '@DIR@', 'aliases' => array()); $o = array('root' => array('name' => $n) + $b + array('dev' => false), 'versions' => array($n => $b + array('dev_requirement' => false))); $q = chr(39); file_put_contents($argv[1], '<?php return ' . str_replace($q . '@DIR@' . $q, '__DIR__ . ' . $q . '/../../' . $q, var_export($o, true)) . ';' . PHP_EOL);" "%CDIR%\installed.php" "%VERSION%" "%SLUG%"
if errorlevel 1 (
    set "ERR=Could not write vendor\composer\installed.php."
    goto fail
)
del /q "%CDIR%\installed.json" >nul 2>&1

php -r "$m = require $argv[1]; foreach ($m as $c => $f) { if (is_file($f) === false) { fwrite(STDERR, 'Missing class file: ' . $f . PHP_EOL); exit(1); } } echo count($m), ' autoloaded classes, all present', PHP_EOL;" "%CDIR%\autoload_classmap.php"
if errorlevel 1 (
    set "ERR=The autoloader names class files that are not in the package."
    goto fail
)

php -r "define('ABSPATH', 'x'); require $argv[1]; exit(class_exists('CFMB\\Core\\Container') && class_exists('CFMB\\Sync\\Sync_Files') && class_exists('Composer\\InstalledVersions') ? 0 : 1);" "%STAGE%\vendor\autoload.php"
if errorlevel 1 (
    set "ERR=The production autoloader could not load CFMB classes."
    goto fail
)

set "PHPFILES=0"
for /r "%STAGE%" %%F in (*.php) do (
    set /a PHPFILES+=1 >nul
    php -l "%%~fF" >nul 2>&1
    if errorlevel 1 set "ERR=Syntax error in %%~fF"
)
if defined ERR goto fail
echo %PHPFILES% PHP files OK

rem ---- 5. Zip --------------------------------------------------------------
echo.
echo ==^> Writing the zip
if not exist "%OUTDIR%\" mkdir "%OUTDIR%" >nul 2>&1
if not exist "%OUTDIR%\" (
    set "ERR=Could not create %OUTDIR%."
    goto fail
)
for %%I in ("%OUTDIR%") do set "OUTDIR=%%~fI"
set "ZIP=%OUTDIR%\%SLUG%.zip"
if exist "%ZIP%" del /q "%ZIP%"

set "TAR=%SystemRoot%\System32\tar.exe"
if exist "%TAR%" (
    "%TAR%" -a -c -f "%ZIP%" -C "%WORK%" "%SLUG%"
    if errorlevel 1 set "ERR=tar.exe could not write %ZIP%."
) else (
    php -r "if (class_exists('ZipArchive') === false) exit(2); $z = new ZipArchive(); if ($z->open($argv[2], ZipArchive::CREATE) !== true) exit(1); $s = $argv[1]; $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($s, FilesystemIterator::SKIP_DOTS)); foreach ($it as $f) { $z->addFile($f->getPathname(), $argv[3] . '/' . str_replace('\\', '/', substr($f->getPathname(), strlen($s) + 1))); } exit($z->close() ? 0 : 1);" "%STAGE%" "%ZIP%" "%SLUG%"
    if errorlevel 1 set "ERR=Could not write the zip. Windows 10 and 11 include tar.exe; otherwise enable the zip extension in php.ini."
)
if defined ERR goto fail
if not exist "%ZIP%" (
    set "ERR=The zip was not created."
    goto fail
)

for %%A in ("%ZIP%") do set "ZIPSIZE=%%~zA"
set /a ZIPKB=ZIPSIZE/1024
echo.
echo Done: %ZIP%
echo %ZIPKB% KB, version %VERSION%
call :cleanup
call :finish 0
exit /b 0

rem ==========================================================================
rem  Copy one "files" entry from package.json into the stage folder.
rem ==========================================================================
:copy_entry
set "REL=%~1"
set "REL=%REL:/=\%"

rem vendor\composer is regenerated; only installed.json is needed for that.
if /i "%REL%"=="vendor\composer" (
    mkdir "%STAGE%\vendor\composer" >nul 2>&1
    copy /y "%ROOT%\vendor\composer\installed.json" "%STAGE%\vendor\composer\" >nul
    if errorlevel 1 set "ERR=vendor\composer\installed.json is missing. Run composer install."
    exit /b 0
)
rem vendor\autoload.php is regenerated too.
if /i "%REL%"=="vendor\autoload.php" exit /b 0

if exist "%ROOT%\%REL%\" (
    robocopy "%ROOT%\%REL%" "%STAGE%\%REL%" /E /R:1 /W:1 /XF .DS_Store Thumbs.db desktop.ini /NFL /NDL /NJH /NJS /NP >nul
    if errorlevel 8 set "ERR=Could not copy %REL%."
    exit /b 0
)
if exist "%ROOT%\%REL%" (
    for %%D in ("%STAGE%\%REL%") do if not exist "%%~dpD" mkdir "%%~dpD" >nul 2>&1
    copy /y "%ROOT%\%REL%" "%STAGE%\%REL%" >nul
    if errorlevel 1 set "ERR=Could not copy %REL%."
    exit /b 0
)
set "ERR=package.json lists %~1, but it does not exist."
exit /b 0

rem ==========================================================================
:fail
echo.
echo BUILD FAILED: %ERR%
call :cleanup
call :finish 1
exit /b 1

:cleanup
if defined WORK if exist "%WORK%\" rd /s /q "%WORK%" >nul 2>&1
exit /b 0

:finish
if not defined CFMB_NO_PAUSE pause
exit /b %~1
