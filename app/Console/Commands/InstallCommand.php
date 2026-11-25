<?php

namespace App\Console\Commands;

use App\Models\Page;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\URL;

class InstallCommand extends Command
{
    protected $signature = 'geckox:install
        {--email= : Admin e-mail}
        {--name=Admin : Admin name}
        {--password= : Admin password (asked if left out)}
        {--no-content : Do not add the starter pages, services and products}
        {--setup-link : Print a one-time link for creating the admin account in the browser}';

    protected $description = 'Set up the database, starter content and the first admin account';

    public function handle(): int
    {
        if (! config('app.key')) {
            Artisan::call('key:generate', ['--force' => true]);
            $this->info('App key generated.');
        }

        $this->call('migrate', ['--force' => true]);

        if (! $this->option('no-content') && ! Page::query()->exists()) {
            $this->call('db:seed', ['--force' => true]);
        }

        $email = $this->option('email') ?: ($this->input->isInteractive() && ! $this->option('setup-link') ? $this->ask('Admin e-mail') : null);
        if (! $email && ! User::where('role', 'admin')->exists()) {
            $this->info('Create the first admin account in your browser (link works for 2 hours, once):');
            $this->line(URL::temporarySignedRoute('setup', now()->addHours(2)));
        }
        if ($email) {
            $password = $this->option('password') ?: $this->secret('Admin password (at least 10 characters)');
            if (mb_strlen((string) $password) < 10) {
                $this->error('The password must be at least 10 characters.');

                return self::FAILURE;
            }
            User::updateOrCreate(['email' => $email], ['name' => $this->option('name'), 'password' => bcrypt($password), 'role' => 'admin']);
            $this->info("Admin account ready: $email");
        }

        $this->call('optimize:clear');
        $this->info('Done. Open '.admin_url().' to sign in.');

        return self::SUCCESS;
    }
}
