---
title: Roosko — prova generale di installazione in produzione e di ripristino
type: report
module: Roosko
created: 2026-12-27
updated: 2026-12-27
qmd: "roosko prova generale produzione installazione deploy ripristino restore backup tenant seeder"
related:
  - "production-runbook.md"
  - "https://github.com/laraxot/base_roosko_fila5/issues/20"
  - "https://github.com/laraxot/module_roosko_fila5/issues/11"
---

# Prova generale di installazione in produzione e di ripristino

**È stata una prova**, non il rilascio: server di prova, dominio finto `roosko.rehearsal.test`, HTTPS con un
certificato autofirmato e un terminatore TLS locale, nessun dato reale. Scopo: eseguire il
[runbook](production-runbook.md) **alla lettera** e trovare ogni lacuna prima del server vero.

## Ambiente

| Cosa | Valore |
|---|---|
| Codice | copia pulita del commit del base (`git archive HEAD`), non la cartella di lavoro |
| PHP | 8.4.28 con tutte le estensioni del runbook |
| Database | MariaDB 10.11.14, due database e due utenti distinti (applicazione e User) |
| `.env` | da `laravel/.env.production.example`, `APP_URL=https://roosko.rehearsal.test`, `MAIL_MAILER=log` |
| HTTPS | proxy TLS locale che inoltra con `X-Forwarded-Proto: https` (come nginx davanti a PHP) |

## Esito

Due giri completi. Il primo, alla lettera, si è fermato **sei volte** su lacune del runbook o del codice:
ognuna è stata corretta alla fonte. Il secondo, su una copia nuova e database vuoti con le correzioni, è
andato dall'inizio alla fine con i soli comandi del runbook.

| Passo | Comando | Durata | Esito |
|---|---|---|---|
| Prima installazione | `./deploy.sh` | 66 s (quasi tutto `composer install`, 264 pacchetti) | ok; unico bloccante `scheduler`, atteso prima del cron |
| Ruoli, permessi, dati di riferimento | 11 × `module:seed <M> --class=... --force` | 17 s | 11 ruoli, 173 permessi, 76 codici EER, 2 template etichette, 3 codici RENTRI; **nessun dato demo** |
| Primo super-admin | `make:filament-user`, `user:super-admin` | 2 s + 1 s | login riuscito, 2FA obbligatoria al primo accesso |
| Dati dell'impianto | dai pannelli (nella prova con gli stessi modelli) | — | impianto, autorizzazione con 2 codici EER, magazzino |
| Cron | `schedule:run` | 1 s | poll RENTRI, battito dello scheduler e di Job; pulizie notturne provate a mano |
| Worker | `queue:work --once` su `default` e `rentri` | 4 s ciascuno | un job reale per coda eseguito, 0 falliti |
| Controllo | `roosko:production-check` | 1 s | «Nessun controllo bloccante» (avvisi: mail in `log`, nessuna credenziale RENTRI) |
| Pannelli | browser reale, login + 2FA | — | 200 su Roosko, Waste, Warehouse, Processing, Weighing, Labeling, Rentri, User, pagina operatore, home pubblica; nessun errore in console |
| Intestazioni | `curl -D -` | — | HSTS, CSP, X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy, COOP/CORP presenti; HSTS solo su richiesta HTTPS |
| Backup | `deploy/backup-db.sh` | 0,3 s | `roosko-<data>.zip`, due dump, file 0600 (0660 dopo il `chmod` di `deploy.sh`: utente e gruppo del server) |
| Ripristino (verificato) | `database:restore ... --dump=... --force` × 2 | 0,5 s + 0,1 s | verifica integrale superata, 110 + 31 tabelle |
| Ripristino (a mano) | `gunzip -c ... \| mysql` × 2 | 0,4 s + 0,1 s | ok |
| Confronto righe | `COUNT(*)` tabella per tabella | — | 110/110 e 31/31 tabelle, **0 differenze** (1034 + 475 righe); l'app avviata sui database ripristinati vede utente, super-admin, impianto e codici EER |
| Rilascio successivo | secondo `./deploy.sh` | 14 s | idempotente: nessuna migrazione, link già giusti, `DEPLOY_SUCCESS` |

I volumi sono quelli di un'installazione nuova: i tempi di backup e ripristino vanno rimisurati con i dati veri.

## Lacune trovate e correzioni

| # | Lacuna | Dove si è visto | Correzione (alla fonte) |
|---|---|---|---|
| 1 | `bootstrap/cache` e `storage/framework/cache` non arrivano con git (il `.gitignore` esclude ogni `cache/`): `composer install` si ferma su `package:discover` | primo `deploy.sh` | `deploy.sh` crea le cartelle scrivibili prima di tutto |
| 2 | il runbook chiedeva `php artisan key:generate` prima di `deploy.sh`, ma senza `vendor/` `artisan` non parte | passo 2 | `deploy.sh` genera `APP_KEY` solo se vuota, dopo composer; runbook e `.env.production.example` aggiornati |
| 3 | `CACHE_STORE=database` su database nuovo: già l'avvio (cache delle strutture di laravel-data) cerca la tabella `cache`, che crea la migrazione | `deploy.sh`, poi `database:restore` su database vuoto | `deploy.sh` usa `CACHE_STORE=array` fino alle migrazioni; runbook: `CACHE_STORE=array` per il ripristino su database vuoto |
| 4 | con `--no-dev` l'avvio cadeva: la scoperta dei projector di laravel-event-sourcing caricava `app/Testing/XotBaseTestCase.php`, che estende il TestCase di PHPUnit (solo dev); la classe non è usata da nessuno | `package:discover` | da cancellare dal base (vedi «Cosa resta») |
| 5 | `view:cache` (dentro `optimize`) falliva su `<x-predict::...>` e `<x-comment::styles />` del tema condiviso; `Module::isEnabled('Predict')` lanciava eccezione su ogni pagina con il layout del tema (anche la 404) | `deploy.sh`, log | tema TwentyOne: `x-dynamic-component` e `Module::find()?->isEnabled()`, test di contratto su tutte le viste (theme_twentyone_fila5#15) |
| 6 | `data:cache-structures` (dentro `optimize`) scansionava anche i moduli presenti su disco ma non installati (AI, Blog): classe inesistente | `deploy.sh` | `config/data.php`: solo le cartelle `Datas` dei moduli caricati dall'autoloader |
| 7 | `composer install` copiava `Modules/Xot/public` in `public_html/assets/xot` come cartella vera (`vendor:publish --tag=xot-assets`), e `xot:module-link` poi rifiutava il link | primo `deploy.sh` | tolto il publish dagli script di `composer.json`: il link relativo lo crea `deploy.sh` |
| 8 | **tenant sbagliato**: con un dominio vero il modulo Tenant cerca `config/<dominio rovesciato>` e, non trovandola, usa `config/localhost` (fuso Europe/Berlin, niente campanella né SPA, altra connessione per i reset password). Niente lo segnalava | dopo il primo rilascio | `deploy.sh` collega il dominio di `APP_URL` a `config/local/roosko`; `roosko:production-check` ha il controllo `tenant`, bloccante in produzione (con test) |
| 9 | **dati demo in produzione**: `module:seed Waste` (e Warehouse, Processing, Weighing, Labeling, Roosko) carica soggetti, impianto, autorizzazione e movimenti del registro finti. In più, senza `--force` in produzione il comando si annulla | passo 6 | runbook: solo i seeder di permessi e dati di riferimento, con `--class` e `--force`, e l'avvertenza |
| 10 | `user:super-admin` assegna il ruolo a un utente che deve già esistere: il runbook non diceva come crearlo | passo 6 | runbook: `make:filament-user` (interattivo), poi `user:super-admin --email=`; 2FA obbligatoria al primo accesso |
| 11 | `optimize:clear` dentro `deploy.sh` svuotava la cache applicativa, compreso il battito dello scheduler: **ogni** rilascio finiva con `scheduler` FAIL e senza `DEPLOY_SUCCESS` | secondo `deploy.sh` | `optimize:clear --except=cache` e `permission:cache-reset` |
| 12 | `database:restore` non leggeva i backup di Roosko: vuole uno zip `db-dumps/<driver>-<db>.sql.gz` di `backup:run`, che qui non c'è; `database:backup` salva un solo database | prova di ripristino | `backup-db.sh` scrive un archivio zip in quel formato con i due dump; runbook: ripristino con `database:restore` |
| 13 | MariaDB 10.11.8+ apre ogni dump con `/*M!999999\- enable the sandbox mode */`: la verifica di `database:restore` lo rifiuta come comando client (e il client di MySQL 8 non lo capisce) | `database:restore --dry-run` | `backup-db.sh` toglie quella sola riga, se è la prima |
| 14 | i dump erano leggibili da tutti (0644) e contengono hash delle password e dati legali | `ls -l` | `backup-db.sh`: `umask 077`, cartella 0700 |
| 15 | il runbook non diceva come creare i due database e gli utenti, né come fare la prova di ripristino | passi 2 e 6 | runbook: SQL di creazione e procedura passo per passo |

## Altri rilievi (non bloccanti)

- **Due middleware di intestazioni** sui pannelli: Xot (`SecurityHeadersMiddleware`, CSP applicata e
  `X-Frame-Options: DENY`) e quello dell'app (CSP in sola osservazione, `SAMEORIGIN`). Nella prova i
  pannelli funzionano senza errori in console, ma due fonti per la stessa intestazione vanno riunite (modulo Xot).
- `/login` porta a `/it/login`, che risponde 404 (anche in sviluppo): il login dei pannelli è
  `/roosko/admin/login`, quello pubblico `/it/auth/login`.
- Il primo `deploy.sh` finisce con exit 1 per il solo `scheduler`: è atteso e il runbook ora lo dice.

## Cosa resta per il server vero

- **DNS e HTTPS**: certificato vero, proxy che passi `X-Forwarded-Proto`, `TRUSTED_PROXIES` e `TRUSTED_HOSTS` corretti.
- **Cron e supervisor installati davvero** (nella prova i comandi sono stati eseguiti a mano, una volta).
- **Mail**: SMTP vero (nella prova `log`).
- **Credenziale RENTRI** reale e prima sincronizzazione dei codici.
- **Dati dell'impianto** veri, inseriti dai pannelli.
- **Copia notturna dei backup fuori dal server** e salvataggio di `laravel/.env` e `laravel/storage/app`.
- **Monitoraggio degli errori** (Sentry o simile): non configurato.
- **Prova di ripristino sui dati veri**, con i tempi reali, prima dell'apertura.
- **Rotazione dei segreti** committati in passato.
