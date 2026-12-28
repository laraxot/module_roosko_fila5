---
title: Roosko — runbook di produzione
type: runbook
module: Roosko
created: 2026-11-10
updated: 2026-12-27
qmd: "roosko produzione deploy rilascio backup restore cron scheduler supervisor code rentri worker controllo tenant"
related:
  - "production-rehearsal.md"
  - "../audit/final-report.md"
  - "../manuale/amministrazione.md"
---

# Roosko — runbook di produzione

Cosa serve sul server, come si rilascia, come si controlla e come si ripristina. I file citati sono nel
repository base (`base_roosko_fila5`). Ogni passo è stato eseguito alla lettera in una
[prova generale](production-rehearsal.md) su un server di prova.

## 1. Requisiti del server

| Cosa | Versione / nota |
|---|---|
| PHP | 8.4, con `intl`, `mbstring`, `bcmath`, `gd`, `zip`, `pdo_mysql`, `pcntl`, `posix`, `exif` |
| Composer | 2.x (le dipendenze si installano da `laravel/composer.lock`, senza quelle di sviluppo) |
| Database | MySQL 8 o MariaDB 10.11+, **due database**: applicazione (`DB_DATABASE`) e utenti (`DB_DATABASE_USER`) |
| Web server | document root su `public_html/`, HTTPS obbligatorio (QR delle etichette, fotocamera del telefono). Dietro un proxy inverso deve arrivare `X-Forwarded-Proto: https` da un indirizzo in `TRUSTED_PROXIES` |
| Node.js | non serve in produzione: gli asset compilati sono nel repository (solo `BUILD_ASSETS=1` li ricompila) |
| Supervisor | worker delle code |
| Cron | scheduler di Laravel e backup notturno |
| `mysqldump`, `gzip` | backup |

## 2. Prima installazione

1. **Codice**: clone del base su `dev` o del tag di rilascio.
2. **Database**: due database e, meglio, due utenti, ciascuno con i diritti solo sul proprio:

   ```sql
   CREATE DATABASE roosko CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE DATABASE roosko_user CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'roosko'@'localhost' IDENTIFIED BY '<password>';
   CREATE USER 'roosko_user'@'localhost' IDENTIFIED BY '<password>';
   GRANT ALL PRIVILEGES ON roosko.* TO 'roosko'@'localhost';
   GRANT ALL PRIVILEGES ON roosko_user.* TO 'roosko_user'@'localhost';
   ```

3. **Configurazione**:
   - `cp laravel/.env.production.example laravel/.env`;
   - compilare i valori tra `<>`. `APP_URL` decide anche la configurazione del tenant (vedi sotto);
   - `APP_KEY` resta vuota: la genera `deploy.sh` alla prima installazione, perché `php artisan` non parte
     finché `composer install` non ha creato `vendor/`. Una chiave già presente non viene mai toccata
     (cifra la password del certificato RENTRI).
4. **Rilascio**: `./deploy.sh`. Alla prima installazione finisce con **un solo bloccante**, `scheduler`:
   è normale, il cron arriva al passo 6. Gli avvisi sui dati dell'impianto spariscono al passo 8.
5. **Worker**: copiare `deploy/supervisor/roosko-workers.conf` in `/etc/supervisor/conf.d/`, adattare percorso e utente, poi `supervisorctl reread && supervisorctl update`.
6. **Cron**: `crontab -u www-data deploy/cron/roosko.cron`, adattando il percorso.
7. **Ruoli, permessi e dati di riferimento**. Solo i seeder qui sotto, con `--class` e `--force`:

   ```bash
   cd laravel
   php artisan module:seed Waste --class=WastePermissionSeeder --force
   php artisan module:seed Waste --class=EwcCodeSeeder --force
   php artisan module:seed Warehouse --class=WarehousePermissionSeeder --force
   php artisan module:seed Processing --class=ProcessingPermissionSeeder --force
   php artisan module:seed Weighing --class=WeighingPermissionSeeder --force
   php artisan module:seed Labeling --class=LabelingPermissionSeeder --force
   php artisan module:seed Labeling --class=LabelTemplateSeeder --force
   php artisan module:seed Rentri --class=RentriPermissionSeeder --force
   php artisan module:seed Rentri --class=RentriCodeSeeder --force
   php artisan module:seed Roosko --class=RooskoPermissionSeeder --force
   php artisan module:seed Roosko --class=CustomerRoleSeeder --force
   ```

   > **Mai `php artisan module:seed <Modulo>` senza `--class`.** Il seeder principale di Waste, Warehouse,
   > Processing, Weighing, Labeling e Roosko carica i **dati demo**: soggetti, impianto, autorizzazione,
   > movimenti del registro, magazzino, unità, macchine, bilance, stampanti. In produzione finirebbero nel
   > registro di carico e scarico. In produzione `module:seed` senza `--force` si ferma da solo.

   L'ordine conta: `RooskoPermissionSeeder` va dopo gli altri, perché toglie i permessi ai ruoli di pannello che
   Weighing e Labeling assegnano. Se si rieseguono quelli, rieseguire anche questo.

   **Primo super-admin**:

   ```bash
   php artisan make:filament-user                  # chiede nome, email e password (non metterla in argv)
   php artisan user:super-admin --email=<email>    # super-admin e ruolo admin di ogni pannello
   ```

   Al primo accesso (`https://<dominio>/roosko/admin`) il super-admin deve **configurare l'autenticazione
   a due fattori** con un'app (Google Authenticator, Aegis, …): per gli account privilegiati è obbligatoria.
8. **Dati dell'impianto** dai pannelli (vedi [manuale, Amministrazione](../manuale/amministrazione.md)).
   Non c'è un comando né un seeder di produzione: si inseriscono a mano.
   - impianto: soggetto e unità locale con «è un impianto» (`/waste/admin`);
   - autorizzazioni con codici EER, operazioni e limiti (`/waste/admin`);
   - magazzino, aree, posizioni (`/warehouse/admin`), regole di stoccaggio (`/roosko/admin`);
   - bilance (`/weighing/admin`), stampanti (`/labeling/admin`);
   - credenziale RENTRI (`/rentri/admin`).
9. **Verifica**: `php artisan roosko:production-check` deve dire «Nessun controllo bloccante».
10. **Prova di ripristino** (sezione 6) prima di aprire l'impianto.

### Configurazione del tenant

Il modulo Tenant legge la configurazione dell'installazione da `laravel/config/<dominio rovesciato>`
(`roosko.esempio.it` → `config/it/esempio/roosko`). Se la cartella manca ricade su `config/localhost`, che
**non** è quella di Roosko: fuso orario, campanella delle notifiche, SPA dei pannelli e connessione dei reset
password sarebbero diversi. `deploy.sh` crea da solo il link relativo dal dominio di `APP_URL` a
`config/local/roosko` (variabile `TENANT_CONFIG` per un'altra cartella); `roosko:production-check` blocca se
il tenant risulta ancora `localhost`. Se cambia il dominio basta rilanciare `deploy.sh`.

## 3. Rilascio di una nuova versione

```bash
git pull origin dev   # oppure checkout del tag
./deploy.sh
```

`deploy.sh` esegue, in ordine:
1. cartelle scrivibili che git non porta (`bootstrap/cache`, `storage/framework/*`) e link della configurazione del tenant;
2. manutenzione (alla prima installazione dopo le dipendenze, perché prima `artisan` non parte);
3. backup dei due database (sezione 6);
4. dipendenze PHP dal lock, senza quelle di sviluppo; `APP_KEY` solo se vuota;
5. symlink relativi degli asset: `public_html/assets/{modulo}` → `../../laravel/Modules/{Modulo}/public` e `public_html/themes/{Tema}` → `../../laravel/Themes/{Tema}/public` (`xot:module-link`, `xot:theme-link`). I link non si committano: li elencano `public_html/assets/.gitignore` e `public_html/themes/.gitignore`, che i comandi aggiornano da soli;
6. migrazioni. Fin qui la cache gira in memoria (`CACHE_STORE=array`): su un database nuovo la tabella `cache` non esiste ancora;
7. cache di configurazione, route, viste, eventi e Data (`optimize`, `filament:optimize`). La cache applicativa **non** si svuota (`optimize:clear --except=cache`): dentro c'è il battito dello scheduler; si azzera solo quella dei permessi;
8. `queue:restart`;
9. uscita dalla manutenzione;
10. `roosko:production-check`.

Se un passo fallisce l'app **resta in manutenzione**: si legge l'errore, si corregge e si rilancia.
`php artisan up` a mano solo se codice e database sono coerenti. Un secondo `./deploy.sh` senza novità è
idempotente (nessuna migrazione, link già giusti) e dura circa 15 secondi.

Variabili utili:
- `BUILD_ASSETS=1` per ricompilare gli asset sul server (serve Node 20+); di norma non serve, perché i bundle sono versionati;
- `ASSET_DIRS="..."` per scegliere cosa ricompilare (default: Geo, Roosko e il tema TwentyOne);
- `SKIP_BACKUP=1` per saltare il backup (sconsigliato);
- `TENANT_CONFIG=...` cartella di configurazione del tenant (default `local/roosko`).

## 4. Controlli

`php artisan roosko:production-check`:

| Controllo | Bloccante se |
|---|---|
| `app.debug` | `APP_DEBUG=true` in produzione |
| `app.key` | chiave assente |
| `app.url` | non in https |
| `tenant` | la configurazione risolta da `APP_URL` è il ripiego `localhost` (sezione 2) |
| `queue` | `QUEUE_CONNECTION=sync` |
| `queue.retry_after` | `retry_after` della coda non supera il timeout dei job RENTRI (~150 s): rischio di doppio invio |
| `scheduler` | il cron di `schedule:run` non ha girato negli ultimi 5 minuti |
| `writable.*` | `storage` o `bootstrap/cache` non scrivibili |
| `data.municipalities` | elenco dei comuni incompleto (indirizzi non compilabili) |

Sono solo avvisi:
- asset non compilati: la pagina operatore funziona senza fotocamera;
- mail in `log`;
- nessun impianto, nessuna autorizzazione valida, nessuna credenziale RENTRI.

## 5. Code e processi

| Coda | Cosa | Worker |
|---|---|---|
| `default` | stampa delle etichette, lavoro asincrono | 2 processi, `--tries=3` |
| `rentri` | FIR digitali, accettazioni, invii al registro | 1 processo, `--tries=1 --timeout=180` |

Il worker RENTRI ha **un solo tentativo**: un invio non si ripete alla cieca. Gli errori restano in
*Trasmissioni RENTRI* con il pulsante *Riprova*.

Lo scheduler, ogni minuto, verifica gli esiti delle transazioni RENTRI (`rentri:poll-pending-transactions`)
e scrive il battito letto da `roosko:production-check`; ogni notte pulisce il log delle attività e i vecchi
log di accesso. Elenco: `php artisan schedule:list`.

## 6. Backup e ripristino

- **Notturno** (cron) e **prima di ogni rilascio**: `deploy/backup-db.sh` scrive in `laravel/storage/backups`
  un archivio `roosko-<data>.zip` con i due dump (`db-dumps/<driver>-<database>.sql.gz`, formato di
  spatie/laravel-backup), leggibile solo dall'utente del server e dal suo gruppo; tiene 30 giorni.
- `php artisan database:backup` **non** è il backup di Roosko: salva un solo database, in un altro formato.
- **Copia fuori dal server**: il registro di carico e scarico e le trasmissioni RENTRI sono dati legali, quindi una copia notturna va su un altro host (rsync, storage esterno).
- **File da salvare** oltre al database:
  - `laravel/.env`;
  - `laravel/storage/app` (planimetrie e documenti delle autorizzazioni sul disco privato, certificati RENTRI).

### Ripristino

`database:restore` legge l'archivio, verifica per intero ogni dump (gzip, istruzioni confinate al
database, tabelle attese) e solo dopo scrive. In produzione chiede `--force` e il nome del database
scritto a mano.

```bash
cd laravel
php artisan down
php artisan database:restore storage/backups/roosko-<data>.zip --dry-run          # verifica, non scrive
php artisan database:restore storage/backups/roosko-<data>.zip --force             # database applicazione
php artisan database:restore storage/backups/roosko-<data>.zip --connection=user --force   # database utenti
php artisan optimize:clear && php artisan optimize && php artisan up
```

Su un database **vuoto** (server nuovo) premettere `CACHE_STORE=array` a ogni `artisan`: con la cache
nel database l'avvio cerca la tabella `cache`, che il ripristino deve ancora creare.

Ripristino a mano, se `artisan` non parte:

```bash
unzip -p storage/backups/roosko-<data>.zip db-dumps/mysql-<db>.sql.gz | gunzip | mysql -h <host> -u <utente> -p <db>
```

### Prova di ripristino

Almeno una volta prima dell'avvio e poi ogni trimestre, **su database di prova**, mai su quelli veri:

1. `deploy/backup-db.sh`;
2. due database vuoti di prova (`roosko_prova`, `roosko_user_prova`) con i diritti agli stessi utenti;
3. ripristino puntando la connessione ai database di prova solo per quel comando (variabili d'ambiente
   e cache di configurazione esclusa), scegliendo il dump per nome con `--dump`:

   ```bash
   export CACHE_STORE=array APP_CONFIG_CACHE=/tmp/roosko-prova-config.php \
          DB_DATABASE=roosko_prova DB_DATABASE_USER=roosko_user_prova
   php artisan database:restore storage/backups/roosko-<data>.zip --dump=<db> --force
   php artisan database:restore storage/backups/roosko-<data>.zip --connection=user --dump=<db_utenti> --force
   ```

4. confronto del numero di righe tabella per tabella fra database veri e di prova (`SELECT COUNT(*)` su
   ogni tabella; a server fermo devono coincidere tutte);
5. con le stesse variabili, `php artisan tinker` deve vedere utenti, impianto e codici EER;
6. annotare data, archivio, durata ed esito nella [prova generale](production-rehearsal.md) o nel registro
   delle prove; poi cancellare i database di prova.

## 7. Segreti

- **`APP_KEY`**: per ruotarla, la vecchia va in `APP_PREVIOUS_KEYS`, così la password del certificato RENTRI resta leggibile. Dopo, si risalva la credenziale RENTRI per cifrarla con la chiave nuova.
- **Segreti committati in passato**: le chiavi presenti in vecchi commit del repository (vedi [rapporto finale](../audit/final-report.md), R1) vanno considerate pubbliche e cambiate.

## 8. Problemi frequenti

| Sintomo | Causa | Rimedio |
|---|---|---|
| Login: «I dati di accesso non sono corretti» con password giusta | manca il ruolo del pannello (`roosko::admin`, `waste::admin`, …) | assegnarlo dal modulo User |
| Dopo il login si apre «Configura l'autenticazione a due fattori» | account privilegiato senza 2FA | configurarla con l'app: è voluto |
| Pagina operatore senza fotocamera | manca il symlink `public_html/assets/roosko` | `php artisan xot:module-link` (lo esegue `deploy.sh`) |
| Pagine pubbliche (login, recupero password) in errore «Vite manifest not found» | manca il symlink del tema | `php artisan xot:theme-link` (lo esegue `deploy.sh`) |
| `production-check`: `tenant` FAIL, fuso orario o notifiche sbagliati | manca `config/<dominio rovesciato>` | rilanciare `deploy.sh` (crea il link) |
| `Table '...cache' doesn't exist` su un database nuovo | cache nel database prima delle migrazioni | `deploy.sh` lo evita; a mano: `CACHE_STORE=array php artisan ...` |
| `scheduler` FAIL subito dopo la prima installazione | cron non ancora installato | passo 6, poi rilanciare il controllo dopo un minuto |
| FIR digitali fermi «in attesa» | worker `rentri` o cron fermi | `supervisorctl status`, `roosko:production-check` |
| Select dei comuni vuota | `comuni-istat.json` mancante nel modulo Geo | ripristinare il file dal repository di Geo |
