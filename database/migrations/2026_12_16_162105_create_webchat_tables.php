<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->createTables();
        $this->seedDefaults();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (array_reverse($this->tables()) as $table) {
            Schema::dropIfExists($table);
        }
    }

    /**
     * @return array<int, string>
     */
    private function tables(): array
    {
        return [
            'WebChatsite_info',
            'WebChatinterface',
            'WebChatlang',
            'WebChatchat_settings',
            'WebChatadmin_chat_settings',
            'WebChatavatars',
            'WebChatemoticon',
            'WebChatemoticon_data',
            'WebChatdepartments',
            'WebChatcapthca',
            'WebChatmail',
            'WebChatmail_templates',
            'WebChatrainbowphp',
            'WebChatnotifications',
            'WebChatcanned_msg',
            'WebChatbanned_ip',
            'WebChatchat',
            'WebChatchat_history',
            'WebChatchat_uploads',
            'WebChatusers',
            'WebChatguest_chat',
            'WebChatinvite_chat',
            'WebChatrainbow_analytics',
            'WebChatadmin',
            'WebChatadmin_roles',
            'WebChatadmin_history',
            'WebChatthemes_data',
            'WebChatpages',
            'WebChatwidget',
            'WebChataddons',
        ];
    }

    private function createTables(): void
    {
        if (! Schema::hasTable('WebChatsite_info')) {
            Schema::create('WebChatsite_info', function (Blueprint $table) {
                $table->increments('id');
                $table->string('site_name')->nullable();
                $table->string('email')->nullable();
                $table->text('doForce')->nullable();
                $table->text('copyright')->nullable();
                $table->longText('other_settings')->nullable();
                $table->string('app_name')->nullable();
                $table->text('html_app')->nullable();
            });
        }

        if (! Schema::hasTable('WebChatinterface')) {
            Schema::create('WebChatinterface', function (Blueprint $table) {
                $table->increments('id');
                $table->string('theme', 100)->default('default');
                $table->string('lang', 10)->default('en');
                $table->longText('available_languages')->nullable();
            });
        }

        if (! Schema::hasTable('WebChatlang')) {
            Schema::create('WebChatlang', function (Blueprint $table) {
                $table->increments('id');
                $table->string('code', 32)->unique();
                $table->text('default_text')->nullable();
                $table->longText('lang_en')->nullable();
            });
        }

        if (! Schema::hasTable('WebChatchat_settings')) {
            Schema::create('WebChatchat_settings', function (Blueprint $table) {
                $table->increments('id');
                $table->string('chat_title')->nullable();
                $table->string('default_avatar')->nullable();
                $table->string('file_share', 10)->default('0');
                $table->unsignedBigInteger('upload_size')->default(5000000);
                $table->string('upload_approve', 10)->default('1');
                $table->string('tone', 10)->default('1');
                $table->unsignedInteger('default_tone')->default(1);
                $table->unsignedInteger('refresh')->default(2000);
                $table->unsignedInteger('side')->default(1);
                $table->unsignedInteger('width')->default(350);
                $table->unsignedInteger('height')->default(450);
                $table->unsignedInteger('mobile_detect')->default(300);
                $table->unsignedInteger('stats')->default(1);
                $table->text('msg')->nullable();
                $table->unsignedInteger('analytics')->default(300000);
                $table->text('blacklist')->nullable();
                $table->string('dmsg', 10)->default('0');
                $table->string('dname')->nullable();
                $table->text('dcontent')->nullable();
                $table->string('dlogo')->nullable();
                $table->unsignedInteger('emoticons')->default(1);
            });
        }

        if (! Schema::hasTable('WebChatadmin_chat_settings')) {
            Schema::create('WebChatadmin_chat_settings', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('beep_sound')->default(1);
                $table->string('default_avatar')->nullable();
                $table->string('file_share', 10)->default('0');
                $table->unsignedBigInteger('upload_size')->default(5000000);
                $table->string('upload_approve', 10)->default('1');
                $table->string('tone', 10)->default('1');
                $table->unsignedInteger('default_tone')->default(1);
                $table->unsignedInteger('refresh')->default(2000);
                $table->unsignedInteger('analytics')->default(300000);
                $table->string('canned', 10)->default('0');
                $table->unsignedInteger('canned_type')->default(1);
                $table->unsignedInteger('emoticons')->default(1);
            });
        }

        if (! Schema::hasTable('WebChatavatars')) {
            Schema::create('WebChatavatars', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name')->nullable();
                $table->string('path')->nullable();
                $table->string('status', 10)->default('1');
                $table->string('added_by')->nullable();
                $table->string('date')->nullable();
            });
        }

        if (! Schema::hasTable('WebChatemoticon')) {
            Schema::create('WebChatemoticon', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name')->nullable();
                $table->string('type', 20)->default('text');
                $table->longText('data')->nullable();
                $table->string('status', 10)->default('1');
                $table->string('added_by')->nullable();
                $table->string('date')->nullable();
            });
        }

        if (! Schema::hasTable('WebChatemoticon_data')) {
            Schema::create('WebChatemoticon_data', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('emoticon')->default(1);
                $table->string('name')->nullable();
                $table->string('code')->nullable();
                $table->longText('data')->nullable();
                $table->string('display', 10)->default('0');
                $table->string('status', 10)->default('1');
            });
        }

        if (! Schema::hasTable('WebChatdepartments')) {
            Schema::create('WebChatdepartments', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name')->nullable();
                $table->text('data')->nullable();
                $table->text('des')->nullable();
                $table->string('status', 10)->default('1');
                $table->string('date')->nullable();
            });
        }

        if (! Schema::hasTable('WebChatcapthca')) {
            Schema::create('WebChatcapthca', function (Blueprint $table) {
                $table->increments('id');
                $table->text('cap_options')->nullable();
                $table->longText('cap_data')->nullable();
                $table->string('cap_type', 50)->default('default');
            });
        }

        if (! Schema::hasTable('WebChatmail')) {
            Schema::create('WebChatmail', function (Blueprint $table) {
                $table->increments('id');
                $table->string('protocol', 10)->default('1');
                $table->string('smtp_host')->nullable();
                $table->string('smtp_port', 10)->nullable();
                $table->string('smtp_username')->nullable();
                $table->string('smtp_password')->nullable();
                $table->string('smtp_socket', 20)->nullable();
                $table->string('smtp_auth', 10)->default('0');
            });
        }

        if (! Schema::hasTable('WebChatmail_templates')) {
            Schema::create('WebChatmail_templates', function (Blueprint $table) {
                $table->increments('id');
                $table->string('code')->nullable();
                $table->string('name')->nullable();
                $table->string('subject')->nullable();
                $table->longText('data')->nullable();
                $table->longText('body')->nullable();
                $table->string('status', 10)->default('1');
                $table->string('date')->nullable();
            });
        }

        if (! Schema::hasTable('WebChatrainbowphp')) {
            Schema::create('WebChatrainbowphp', function (Blueprint $table) {
                $table->increments('id');
                $table->string('task')->unique();
                $table->longText('data')->nullable();
            });
        }

        if (! Schema::hasTable('WebChatnotifications')) {
            Schema::create('WebChatnotifications', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name')->nullable();
                $table->string('path')->nullable();
                $table->string('added_by')->nullable();
                $table->string('date')->nullable();
                $table->string('status', 10)->default('1');
            });
        }

        if (! Schema::hasTable('WebChatcanned_msg')) {
            Schema::create('WebChatcanned_msg', function (Blueprint $table) {
                $table->increments('id');
                $table->string('code')->nullable();
                $table->text('data')->nullable();
                $table->string('status', 10)->default('1');
                $table->string('added_by')->nullable();
                $table->string('date')->nullable();
            });
        }

        if (! Schema::hasTable('WebChatbanned_ip')) {
            Schema::create('WebChatbanned_ip', function (Blueprint $table) {
                $table->increments('id');
                $table->string('ip', 64)->nullable();
                $table->text('reason')->nullable();
                $table->string('added_at')->nullable();
            });
        }

        if (! Schema::hasTable('WebChatchat')) {
            Schema::create('WebChatchat', function (Blueprint $table) {
                $table->increments('id');
                $table->string('user_id', 20)->default('0');
                $table->string('staff_id', 20)->default('-1');
                $table->text('operators')->nullable();
                $table->unsignedInteger('admin')->default(0);
                $table->unsignedInteger('status')->default(1);
                $table->unsignedInteger('dept')->default(0);
                $table->string('date', 100)->nullable();
                $table->dateTime('nowtime')->nullable();
                $table->unsignedInteger('rate')->default(0);
                $table->unsignedInteger('analytics')->nullable()->default(0);
                $table->string('ip', 64)->nullable();
                $table->index(['status', 'analytics']);
            });
        }

        if (! Schema::hasTable('WebChatchat_history')) {
            Schema::create('WebChatchat_history', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('chat_id')->default(0);
                $table->string('date', 100)->nullable();
                $table->string('ip', 64)->nullable();
                $table->longText('msg')->nullable();
                $table->string('sub_msg_id', 20)->default('-1');
                $table->string('user_id', 20)->default('-1');
                $table->string('staff_id', 20)->default('-1');
                $table->unsignedInteger('notify')->default(0);
                $table->text('data')->nullable();
                $table->index('chat_id');
            });
        }

        if (! Schema::hasTable('WebChatchat_uploads')) {
            Schema::create('WebChatchat_uploads', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('chat_id')->default(0);
                $table->string('user_id', 20)->default('-1');
                $table->string('staff_id', 20)->default('-1');
                $table->string('o_name')->nullable();
                $table->string('name')->nullable();
                $table->unsignedBigInteger('size')->default(0);
                $table->string('type')->nullable();
                $table->string('uploaded', 10)->default('0');
                $table->string('approved', 10)->default('0');
                $table->unsignedInteger('data_id')->default(0);
                $table->string('sub_msg_id', 20)->default('-1');
                $table->string('date', 100)->nullable();
                $table->string('ip', 64)->nullable();
            });
        }

        if (! Schema::hasTable('WebChatusers')) {
            Schema::create('WebChatusers', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name')->nullable();
                $table->string('email')->nullable();
                $table->string('username')->nullable();
                $table->string('pass')->nullable();
                $table->string('image')->nullable();
                $table->string('status', 10)->default('1');
                $table->string('created_ip', 64)->nullable();
                $table->string('created_at', 100)->nullable();
                $table->string('last_active', 100)->nullable();
                $table->index('email');
            });
        }

        if (! Schema::hasTable('WebChatguest_chat')) {
            Schema::create('WebChatguest_chat', function (Blueprint $table) {
                $table->increments('id');
                $table->string('date', 100)->nullable();
                $table->string('user_id', 20)->default('0');
                $table->unsignedInteger('chat_id')->default(0);
                $table->unsignedInteger('analytics')->default(0);
            });
        }

        if (! Schema::hasTable('WebChatinvite_chat')) {
            Schema::create('WebChatinvite_chat', function (Blueprint $table) {
                $table->increments('id');
                $table->dateTime('date')->nullable();
                $table->unsignedInteger('staff_id')->default(0);
                $table->unsignedInteger('chat_id')->default(0);
                $table->string('type', 20)->nullable();
                $table->unsignedInteger('admin')->default(0);
            });
        }

        if (! Schema::hasTable('WebChatrainbow_analytics')) {
            Schema::create('WebChatrainbow_analytics', function (Blueprint $table) {
                $table->increments('id');
                $table->string('date', 20)->nullable();
                $table->string('created', 100)->nullable();
                $table->string('ip', 64)->nullable();
                $table->string('user_id', 20)->default('0');
                $table->string('ses_id', 128)->nullable();
                $table->unsignedInteger('pageviews')->default(0);
                $table->longText('pages')->nullable();
                $table->text('ref')->nullable();
                $table->dateTime('last_visit')->nullable();
                $table->unsignedBigInteger('last_visit_raw')->default(0);
                $table->text('ua')->nullable();
                $table->string('screen', 50)->nullable();
                $table->text('keywords')->nullable();
                $table->longText('user_path')->nullable();
                $table->unsignedInteger('is_bot')->default(0);
                $table->unsignedInteger('chatID')->default(0);
            });
        }

        if (! Schema::hasTable('WebChatadmin')) {
            Schema::create('WebChatadmin', function (Blueprint $table) {
                $table->increments('id');
                $table->string('user')->unique();
                $table->string('pass')->nullable();
                $table->string('name')->nullable();
                $table->string('logo')->nullable();
                $table->unsignedInteger('role')->default(1);
                $table->dateTime('last_visit')->nullable();
                $table->text('last_visit_page')->nullable();
                $table->string('active_session', 128)->nullable();
                $table->unsignedInteger('active_session_id')->default(0);
            });
        }

        if (! Schema::hasTable('WebChatadmin_roles')) {
            Schema::create('WebChatadmin_roles', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name')->nullable();
                $table->text('data')->nullable();
                $table->string('added_date')->nullable();
            });
        }

        if (! Schema::hasTable('WebChatadmin_history')) {
            Schema::create('WebChatadmin_history', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('admin_id')->default(0);
                $table->string('logged_time', 50)->nullable();
                $table->string('ip', 64)->nullable();
                $table->text('browser')->nullable();
                $table->string('role')->nullable();
                $table->longText('chat_data')->nullable();
            });
        }

        if (! Schema::hasTable('WebChatthemes_data')) {
            Schema::create('WebChatthemes_data', function (Blueprint $table) {
                $table->increments('id');
                $table->longText('default_theme')->nullable();
            });
        }

        if (! Schema::hasTable('WebChatpages')) {
            Schema::create('WebChatpages', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name')->nullable();
                $table->string('link')->nullable();
                $table->longText('content')->nullable();
                $table->string('status', 10)->default('1');
            });
        }

        if (! Schema::hasTable('WebChatwidget')) {
            Schema::create('WebChatwidget', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name')->nullable();
                $table->string('type')->nullable();
                $table->longText('data')->nullable();
                $table->integer('sort_order')->default(0);
                $table->string('status', 10)->default('1');
            });
        }

        if (! Schema::hasTable('WebChataddons')) {
            Schema::create('WebChataddons', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name')->nullable();
                $table->longText('data')->nullable();
                $table->string('status', 10)->default('1');
            });
        }
    }

    private function seedDefaults(): void
    {
        if (DB::table('WebChatinterface')->count() === 0) {
            DB::table('WebChatinterface')->insert([
                'id' => 1,
                'theme' => 'default',
                'lang' => 'en',
                'available_languages' => serialize([
                    [1, 1, 'en', 'English', 'JMOR', 1, 'ltr'],
                ]),
            ]);
        }

        if (DB::table('WebChatlang')->count() === 0) {
            $labels = require database_path('data/webchat_lang_en.php');
            $rows = [];

            foreach ($labels as $code => $label) {
                $rows[] = [
                    'code' => $code,
                    'default_text' => $label,
                    'lang_en' => $label,
                ];
            }

            foreach (array_chunk($rows, 200) as $chunk) {
                DB::table('WebChatlang')->insert($chunk);
            }
        }

        if (DB::table('WebChatsite_info')->count() === 0) {
            DB::table('WebChatsite_info')->insert([
                'id' => 1,
                'site_name' => 'JMOR',
                'email' => 'Info@jmor.com',
                'doForce' => json_encode(['0', '0']),
                'copyright' => '© '.date('Y').' JMOR Connection. All rights reserved.',
                'other_settings' => json_encode([
                    'other' => [
                        'maintenance' => '0',
                        'maintenance_mes' => '',
                        'dbbackup' => [
                            'enable' => '0',
                            'cron' => '0',
                            'cronopt' => 'daily',
                            'gzip' => '0',
                            'cronlog' => 0,
                        ],
                    ],
                ]),
                'app_name' => 'JMOR Live Chat',
                'html_app' => '<span class="livechat icon-bubbles3"></span> JMOR <b>Live Chat</b>',
            ]);
        }

        if (DB::table('WebChatchat_settings')->count() === 0) {
            DB::table('WebChatchat_settings')->insert([
                'id' => 1,
                'chat_title' => 'Chat With Us',
                'default_avatar' => 'resources/avatars/default/0.png',
                'file_share' => '0',
                'upload_size' => 5000000,
                'upload_approve' => '1',
                'tone' => '1',
                'default_tone' => 1,
                'refresh' => 2000,
                'side' => 1,
                'width' => 350,
                'height' => 450,
                'mobile_detect' => 300,
                'stats' => 1,
                'msg' => '',
                'analytics' => 300000,
                'blacklist' => '',
                'dmsg' => '0',
                'dname' => '',
                'dcontent' => '',
                'dlogo' => '',
                'emoticons' => 1,
            ]);
        }

        if (DB::table('WebChatadmin_chat_settings')->count() === 0) {
            DB::table('WebChatadmin_chat_settings')->insert([
                'id' => 1,
                'beep_sound' => 1,
                'default_avatar' => 'resources/avatars/default/0.png',
                'file_share' => '0',
                'upload_size' => 5000000,
                'upload_approve' => '1',
                'tone' => '1',
                'default_tone' => 1,
                'refresh' => 2000,
                'analytics' => 300000,
                'canned' => '0',
                'canned_type' => 1,
                'emoticons' => 1,
            ]);
        }

        if (DB::table('WebChatavatars')->count() === 0) {
            $rows = [];
            for ($i = 0; $i <= 10; $i++) {
                $rows[] = [
                    'id' => $i + 1,
                    'name' => 'Avatar '.$i,
                    'path' => 'resources/avatars/default/'.$i.'.png',
                    'status' => '1',
                    'added_by' => 'admin',
                    'date' => now()->toDateTimeString(),
                ];
            }
            DB::table('WebChatavatars')->insert($rows);
        }

        if (DB::table('WebChatnotifications')->count() === 0) {
            DB::table('WebChatnotifications')->insert([
                'id' => 1,
                'name' => 'Default',
                'path' => 'uploads/received.mp3',
                'added_by' => 'admin',
                'date' => now()->toDateTimeString(),
                'status' => '1',
            ]);
        }

        if (DB::table('WebChatemoticon')->count() === 0) {
            DB::table('WebChatemoticon')->insert([
                'id' => 1,
                'name' => 'Default',
                'type' => 'text',
                'data' => '',
                'status' => '1',
                'added_by' => 'admin',
                'date' => now()->toDateTimeString(),
            ]);
        }

        if (DB::table('WebChatdepartments')->count() === 0) {
            DB::table('WebChatdepartments')->insert([
                'id' => 1,
                'name' => 'General Support',
                'data' => json_encode(['all']),
                'des' => '',
                'status' => '1',
                'date' => now()->toDateTimeString(),
            ]);
        }

        if (DB::table('WebChatcapthca')->count() === 0) {
            DB::table('WebChatcapthca')->insert([
                'id' => 1,
                'cap_options' => json_encode([
                    'contact_page' => false,
                    'admin_login_page' => false,
                ]),
                'cap_data' => json_encode(['default' => []]),
                'cap_type' => 'default',
            ]);
        }

        if (DB::table('WebChatmail')->count() === 0) {
            DB::table('WebChatmail')->insert([
                'id' => 1,
                'protocol' => '1',
                'smtp_host' => '',
                'smtp_port' => '',
                'smtp_username' => '',
                'smtp_password' => '',
                'smtp_socket' => '',
                'smtp_auth' => '0',
            ]);
        }

        if (DB::table('WebChatrainbowphp')->count() === 0) {
            DB::table('WebChatrainbowphp')->insert([
                'task' => 'adblock',
                'data' => json_encode([
                    'enable' => false,
                    'options' => 'link',
                    'link' => '',
                    'close' => ['title' => '', 'msg' => ''],
                    'force' => ['title' => '', 'msg' => ''],
                ]),
            ]);
        }

        if (DB::table('WebChatadmin_roles')->count() === 0) {
            DB::table('WebChatadmin_roles')->insert([
                'id' => 1,
                'name' => 'Administrator',
                'data' => json_encode(['all']),
                'added_date' => now()->toDateTimeString(),
            ]);
        }

        if (DB::table('WebChatthemes_data')->count() === 0) {
            $theme = [
                'chat' => [
                    'background' => '#ffffff',
                    'size' => 14,
                    'label' => '#ffffff',
                    'border' => '#dddddd',
                    'usize' => 12,
                    'gradient' => 0,
                    'hcolor1' => '#0088cc',
                    'hcolor2' => '#005580',
                    'hsize' => 18,
                ],
                'pBtn' => [
                    'gradient' => 0,
                    'hcolor1' => '#5cb85c',
                    'hcolor2' => '#449d44',
                    'border' => '#398439',
                    'color' => '#ffffff',
                ],
                'pBtnh' => [
                    'gradient' => 0,
                    'hcolor1' => '#449d44',
                    'hcolor2' => '#398439',
                    'border' => '#255625',
                    'color' => '#ffffff',
                ],
                'bBtn' => ['back' => '52,152,219', 'border' => '41,128,185', 'color' => '#ffffff'],
                'gBtn' => ['back' => '92,184,92', 'border' => '76,174,76', 'color' => '#ffffff'],
                'rBtn' => ['back' => '217,83,79', 'border' => '212,63,58', 'color' => '#ffffff'],
                'oBtn' => ['back' => '240,173,78', 'border' => '238,162,54', 'color' => '#ffffff'],
                'grayBtn' => ['back' => '238,238,238', 'border' => '204,204,204', 'color' => '#333333'],
                'custom' => ['css' => ''],
            ];
            $theme['reset'] = $theme;

            DB::table('WebChatthemes_data')->insert([
                'id' => 1,
                'default_theme' => json_encode($theme),
            ]);
        }

        $this->seedOptionalAdmin();
    }

    private function seedOptionalAdmin(): void
    {
        $email = config('services.webchat.admin.email');
        $password = config('services.webchat.admin.password');
        $purchaseCode = config('services.webchat.admin.purchase_code');

        if (! $email || ! $password || ! $purchaseCode || DB::table('WebChatadmin')->count() > 0) {
            return;
        }

        $hash = md5(crypt(md5($password), md5($purchaseCode)));

        DB::table('WebChatadmin')->insert([
            'id' => 1,
            'user' => $email,
            'pass' => $hash,
            'name' => 'Administrator',
            'logo' => 'uploads/admin.jpg',
            'role' => 1,
            'last_visit' => null,
            'last_visit_page' => '',
            'active_session' => '',
            'active_session_id' => 0,
        ]);
    }
};
