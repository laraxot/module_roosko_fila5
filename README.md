# Roosko

**Orchestrazione di prodotto per impianti di trattamento e cernita rifiuti,
modulo Laraxot.**

Roosko coordina il flusso dell'impianto: conferimenti, lotti, stoccaggio
autorizzato, trattamento, uscite, registro di carico e scarico, adempimenti
RENTRI e interfaccia operatore mobile per il lavoro in piazzale.

È il modulo di dominio dell'applicazione
[base_roosko_fila5](https://github.com/laraxot/base_roosko_fila5), che
descrive il processo completo dall'arrivo del rifiuto con FIR fino
all'uscita.

## Struttura

Modulo nwidart/laravel-modules standard: `app/`, `config/`, `database/`,
`lang/`, `resources/`, `routes/`, `tests/`, con pannello Filament proprio
(`/roosko/admin` nell'applicazione ospite).

## Documentazione

- [Indice della documentazione](docs/README.md)
- [Manuale](docs/manuale/README.md)
- [Audit](docs/audit/README.md)

## Sviluppo

- Branch di lavoro: `dev`
- Stack: Laravel 13, Filament 5, PHP

## Contribuire

Apri una issue su [GitHub](https://github.com/laraxot/module_roosko_fila5/issues)
per proporre modifiche.

## Licenza

MIT, come dichiarato in `composer.json`.

## Confini
Orchestrazione impianto Roosko: conferimenti, lotti, stoccaggio, uscite. Pesate in Weighing, etichette in Labeling, lavorazioni in Processing, adempimenti RENTRI in Rentri, stock in Warehouse.

## Documentazione
Manuali per tipo di utente in [`docs/manuals/`](docs/manuals/).
