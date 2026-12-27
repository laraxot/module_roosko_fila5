<?php

declare(strict_types=1);

namespace Modules\Roosko\Actions;

use Illuminate\Support\Carbon;
use Modules\Roosko\Enums\SiteChangeRequestStatusEnum;
use Modules\Roosko\Models\SiteChangeRequest;
use Spatie\QueueableAction\QueueableAction;

/**
 * Storico delle proposte di un cantiere, dalla piu' recente, come righe pronte per le tabelle delle
 * infolist (pagina della proposta per l'impianto, pagina del cantiere per il cliente). Una query per
 * le proposte, una per gli utenti citati.
 */
class GetSiteChangeHistoryAction
{
    use QueueableAction;

    /**
     * @return list<array{id: int, requested_at: Carbon|null, changes: string, status: SiteChangeRequestStatusEnum, requester: string, request_note: string|null, decided_at: Carbon|null, decider: string, decision_reason: string|null}>
     */
    public function execute(int $siteId): array
    {
        $requests = SiteChangeRequest::query()
            ->where('operator_site_id', $siteId)
            ->with(['requester', 'decider'])
            ->orderByDesc('id')
            ->get();

        return array_values($requests->map(static fn (SiteChangeRequest $request): array => [
            'id' => $request->id,
            'requested_at' => $request->created_at,
            'changes' => $request->summary(),
            'status' => $request->status,
            'requester' => SiteChangeRequest::userName($request->requester),
            'request_note' => $request->request_note,
            'decided_at' => $request->decided_at,
            'decider' => SiteChangeRequest::userName($request->decider),
            'decision_reason' => $request->decision_reason,
        ])->all());
    }

}
