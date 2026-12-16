<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('WebChatmail') || config('mail.default') !== 'smtp') {
            return;
        }

        $smtp = config('mail.mailers.smtp');

        if (! is_array($smtp) || empty($smtp['host'])) {
            return;
        }

        $row = DB::table('WebChatmail')->where('id', 1)->first();

        if ($row !== null && ! $this->usesDefaultSettings($row)) {
            return;
        }

        $port = (string) ($smtp['port'] ?? 587);
        $scheme = strtolower((string) ($smtp['scheme'] ?? ''));
        $username = (string) ($smtp['username'] ?? '');
        $password = (string) ($smtp['password'] ?? '');

        $settings = [
            'protocol' => '2',
            'smtp_host' => (string) $smtp['host'],
            'smtp_port' => $port,
            'smtp_username' => $username,
            'smtp_password' => $password,
            'smtp_socket' => $scheme === 'smtps' || (int) $port === 465 ? 'ssl' : 'tls',
            'smtp_auth' => $username !== '' || $password !== '' ? '1' : '0',
        ];

        if ($row === null) {
            DB::table('WebChatmail')->insert(['id' => 1] + $settings);

            return;
        }

        DB::table('WebChatmail')->where('id', 1)->update($settings);
    }

    public function down(): void
    {
        if (! Schema::hasTable('WebChatmail')) {
            return;
        }

        DB::table('WebChatmail')->where('id', 1)->update([
            'protocol' => '1',
            'smtp_host' => '',
            'smtp_port' => '',
            'smtp_username' => '',
            'smtp_password' => '',
            'smtp_socket' => '',
            'smtp_auth' => '0',
        ]);
    }

    private function usesDefaultSettings(object $row): bool
    {
        return (string) $row->protocol === '1'
            && (string) $row->smtp_host === ''
            && (string) $row->smtp_port === ''
            && (string) $row->smtp_username === ''
            && (string) $row->smtp_password === '';
    }
};
