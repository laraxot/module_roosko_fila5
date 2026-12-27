<?php

declare(strict_types=1);

namespace Modules\Roosko\Actions;

use Modules\Roosko\Exceptions\SiteChangeException;
use Spatie\QueueableAction\QueueableAction;
use function Safe\preg_match;

/**
 * Numero di iscrizione RENTRI di un'unita' locale (`num_iscr_sito`) come lo si salva: senza spazi ai
 * bordi, in maiuscolo; vuoto = nessun numero (`null`).
 *
 * Controllo di forma, prudente: il numero RENTRI di un operatore e' «OP seguito da una sequenza
 * alfanumerica» (guida Aruba al portale RENTRI); quello dell'unita' locale ne deriva. Si accettano
 * quindi «OP» + lettere/cifre, con eventuali segmenti separati da trattino, fino a 64 caratteri.
 * Nessuna lunghezza esatta: le specifiche pubbliche non la fissano e un controllo piu' stretto
 * rifiuterebbe numeri veri. Usato dal form del cliente e, di nuovo, all'approvazione.
 */
class NormalizeRentriSiteNumberAction
{
    use QueueableAction;

    private const string FORM = 'OP[A-Z0-9]+(?:-[A-Z0-9]+)*';

    /** Numero gia' normalizzato (maiuscolo, senza spazi ai bordi). */
    public const string PATTERN = '/^'.self::FORM.'$/';

    /**
     * Stessa forma per il valore digitato nei form (regola `regex` di Filament, prima della
     * normalizzazione): maiuscole o minuscole, spazi ai bordi ammessi.
     */
    public const string INPUT_PATTERN = '/^\s*'.self::FORM.'\s*$/i';

    public const int MAX_LENGTH = 64;

    public function execute(?string $value): ?string
    {
        $normalized = strtoupper(trim((string) $value));
        if ($normalized === '') {
            return null;
        }

        if (! $this->isValid($normalized)) {
            throw SiteChangeException::invalidRentriNumber($normalized);
        }

        return $normalized;
    }

    public function isValid(string $normalized): bool
    {
        return \strlen($normalized) <= self::MAX_LENGTH && preg_match(self::PATTERN, $normalized) === 1;
    }
}
