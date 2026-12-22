<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function getConnection(): ?string
    {
        return config('pushimo-dashboard.database_connection') ?: null;
    }

    public function up(): void
    {
        $schema = Schema::connection($this->getConnection());

        $schema->create('pushimo_dashboard_settings', function (Blueprint $table): void {
            $table->string('name', 64)->primary();
            $table->text('value');
        });

        $schema->create('pushimo_dashboard_notifications', function (Blueprint $table): void {
            $table->id();
            $table->char('uid', 26)->unique();
            $table->string('event', 80);
            $table->string('title', 255);
            $table->string('status', 12);
            $table->string('reason', 80)->nullable();
            $table->string('priority', 8)->default('normal');
            $table->unsignedSmallInteger('devices')->nullable();
            $table->timestamp('created_at')->index();
            $table->index(['event', 'created_at']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        $schema = Schema::connection($this->getConnection());
        $schema->dropIfExists('pushimo_dashboard_notifications');
        $schema->dropIfExists('pushimo_dashboard_settings');
    }
};
