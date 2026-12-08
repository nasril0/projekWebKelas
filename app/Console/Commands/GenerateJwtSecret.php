<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

class GenerateJwtSecret extends Command
{
    protected $signature = 'jwt:secret {--force : Timpa JWT_SECRET yang sudah ada}';

    protected $description = 'Membuat JWT_SECRET acak dan menyimpannya ke file .env';

    public function handle(): int
    {
        $path = base_path('.env');

        if (! file_exists($path)) {
            $this->error('File .env tidak ditemukan. Salin dulu .env.example menjadi .env.');

            return self::FAILURE;
        }

        $content = file_get_contents($path);

        if (preg_match('/^JWT_SECRET=\S+/m', $content) && ! $this->option('force')) {
            $this->warn('JWT_SECRET sudah terisi. Gunakan --force untuk menimpanya.');

            return self::SUCCESS;
        }

        $secret = Str::random(64);

        if (preg_match('/^JWT_SECRET=.*$/m', $content)) {
            $content = preg_replace('/^JWT_SECRET=.*$/m', 'JWT_SECRET='.$secret, $content);
        } else {
            $content = rtrim($content).PHP_EOL.'JWT_SECRET='.$secret.PHP_EOL;
        }

        file_put_contents($path, $content);

        $this->info('JWT_SECRET berhasil dibuat dan disimpan ke .env.');

        return self::SUCCESS;
    }
}
