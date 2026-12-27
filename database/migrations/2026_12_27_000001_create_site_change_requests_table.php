<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Modules\Roosko\Models\SiteChangeRequest;
use Modules\Xot\Database\Migrations\XotBaseMigration;

/*
 * Proposte di modifica dei dati regolatori di un cantiere (numero RENTRI, stato attivo) fatte dal
 * cliente e decise dall'impianto (story 08, base#16). Migrazione owner del modello (ADR Xot 0004/0075):
 * le evoluzioni future vanno nel blocco tableUpdate con guardie hasColumn, non in file add_/update_.
 *
 * operator_site_id (Waste) e requested_by/decided_by (User) sono cross-modulo: indice senza vincolo.
 */
return new class extends XotBaseMigration
{
    protected ?string $model_class = SiteChangeRequest::class;

    public function up(): void
    {
        $this->tableCreate(static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('operator_site_id')->index();
            $table->json('requested_values');
            $table->json('previous_values');
            $table->text('request_note')->nullable();
            $table->string('requested_by', 36)->index();
            $table->string('status', 16)->index();
            $table->string('decided_by', 36)->nullable()->index();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_reason')->nullable();
        });

        $this->tableUpdate(function (Blueprint $table): void {
            $this->updateTimestamps($table);
        });
    }
};
