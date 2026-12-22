<?php

// Instalasi lokal lintas platform. Tidak ada operasi reset atau penghapusan tabel.
if (PHP_SAPI !== 'cli') {
    exit;
}

chdir(__DIR__);

function stopSetup(string $message): never
{
    fwrite(STDERR, PHP_EOL.$message.PHP_EOL);
    exit(1);
}

function runStep(string $command): void
{
    echo PHP_EOL.'> '.$command.PHP_EOL;
    passthru($command, $code);
    if ($code !== 0) {
        stopSetup('Langkah ini gagal. Perbaiki pesan di atas, lalu jalankan ulang setup.');
    }
}

if (PHP_VERSION_ID < 80400) {
    stopSetup('Gunakan PHP CLI 8.4 atau versi kompatibel yang lebih baru.');
}
if (! in_array($argv[1] ?? '', ['', '--demo'], true) || count($argv) > 2) {
    stopSetup('Gunakan php setup.php untuk MySQL atau php setup.php --demo untuk SQLite.');
}

$demo = in_array('--demo', $argv, true);
$env = is_file('.env') ? file_get_contents('.env') : file_get_contents('.env.example');
if ($demo && ! is_file('.env')) {
    $env = str_replace('DB_CONNECTION=mysql', 'DB_CONNECTION=sqlite', $env);
    $env = preg_replace('/^DB_(HOST|PORT|DATABASE|USERNAME|PASSWORD)=.*\R?/m', '', $env);
}
if (! preg_match('/^APP_ENV=local\s*$/m', $env) || (getenv('APP_ENV') && getenv('APP_ENV') !== 'local')) {
    stopSetup('Gunakan setup ini hanya di lingkungan lokal dengan APP_ENV=local.');
}
$driver = $demo ? 'sqlite' : 'mysql';
if (! preg_match('/^DB_CONNECTION='.$driver.'\s*$/m', $env)) {
    stopSetup('Pilihan basis data berbeda dari .env yang sudah ada. Pakai mode yang sesuai atau salinan proyek baru.');
}

foreach (['pdo_'.$driver, 'curl', 'dom', 'fileinfo', 'gd', 'mbstring', 'simplexml', 'xml', 'xmlreader', 'xmlwriter', 'zip'] as $extension) {
    if (! extension_loaded($extension)) {
        stopSetup('Aktifkan ekstensi PHP '.$extension.' di php.ini. Periksa berkas aktif dengan php --ini.');
    }
}
if (! is_file('.env') && file_put_contents('.env', $env, LOCK_EX) === false) {
    stopSetup('Berkas .env tidak dapat dibuat.');
}
if ($demo && ! is_file('database/database.sqlite') && ! touch('database/database.sqlite')) {
    stopSetup('Periksa izin tulis folder database.');
}
if (! $demo) {
    echo 'Menggunakan MySQL lokal. Pastikan database khusus proyek sudah dibuat dan .env benar.'.PHP_EOL;
}

runStep('composer --version');
runStep('node --version');
runStep('npm --version');
runStep('composer install --prefer-dist --no-interaction');
runStep('php artisan config:clear');
if (preg_match('/^APP_KEY=[ \t]*\r?$/m', $env)) {
    runStep('php artisan key:generate');
}
runStep(is_file('package-lock.json') ? 'npm ci --no-audit --no-fund' : 'npm install --no-audit --no-fund');
runStep('npm run build');
runStep('php artisan migrate --no-interaction');
runStep('php artisan db:seed --no-interaction');
echo PHP_EOL.'Jalankan php artisan serve lalu buka http://127.0.0.1:8000'.PHP_EOL;
echo 'Jika lupa kata sandi, jalankan php artisan demo:password Viewer atau ganti Viewer dengan role lain.'.PHP_EOL;
