<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/** Super Admin pertama (atau tambahan). Ia lalu masuk dengan akun Google emailnya. */
class BuatSuperAdmin extends Command
{
    protected $signature = 'edino:super-admin {email : Email Gmail} {nama : Nama tampil}';

    protected $description = 'Daftarkan email Google sebagai Super Admin';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Email tidak valid.');

            return self::FAILURE;
        }

        $user = User::updateOrCreate(['email' => $email], [
            'name' => (string) $this->argument('nama'),
            'peran' => User::SUPER_ADMIN,
            'tema_id' => null,
            'aktif' => true,
        ]);

        $this->info(($user->wasRecentlyCreated ? 'Super Admin dibuat: ' : 'Akun dijadikan Super Admin: ').$email);

        return self::SUCCESS;
    }
}
