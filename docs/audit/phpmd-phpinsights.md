---
title: "PHPMD e PHPInsights sui 7 moduli di dominio: misura, correzioni, soglie della CI"
type: audit
module: Roosko
created: 2026-12-26
updated: 2026-12-26
issues:
  - "https://github.com/laraxot/base_roosko_fila5/issues/34"
qmd: "phpmd phpinsights misura moduli dominio baseline soglie ci ruleset laravel/tools standalone"
---

# PHPMD e PHPInsights sui moduli di dominio

Misura del 2026-12-26 su `laravel/Modules/<M>/app` di Roosko, Waste, Rentri, Warehouse, Processing,
Weighing e Labeling ([#34](https://github.com/laraxot/base_roosko_fila5/issues/34)).
La regola che ne deriva sta in [quality-gates](../../../../../docs/wiki/rules/quality-gates.md).

## Strumenti

| Strumento | Versione | Dove | Come si installa |
|---|---|---|---|
| PHPMD | 3.0.0 | `laravel/tools/phpmd.phar` (non versionato) | `tools/phpmd.sh` scarica il PHAR ufficiale della release GitHub e ne verifica lo SHA-256 fissato nel wrapper |
| PHPInsights | v2.15.1 | `laravel/tools/phpinsights/` (`composer.json` e `composer.lock` versionati, `vendor/` no) | `tools/phpinsights.sh` fa `composer install` dal lock |

- Lo SHA-256 del PHAR è lo stesso su GitHub e su `phpmd.org/static/3.0.0/phpmd.phar`. La firma `phpmd.phar.asc` è valida per la chiave `E7A745102ECC980F7338B3079093F8B32E4815AA` («PHPMD (PHP Mess Detector) <pgp@phpmd.org>»).
- PHPInsights v2.15.1 stampa ancora `v2.14.2` con `--version`: la costante del pacchetto non è stata aggiornata. La versione installata si legge con `composer show` nella sua cartella.
- Nessuno dei due ha bisogno del `vendor/` dell'app: la CI non fa `composer install` dell'app per questo job.

Comandi, da `laravel/`:

```bash
tools/phpmd.sh Modules/Waste/app                 # ruleset e baseline del progetto; exit 0 pulito, 2 rilievi, 1 errore
tools/phpinsights.sh Modules/Waste/app --summary \
  --min-quality=94.5 --min-complexity=92.2 --min-architecture=92.8 --min-style=94.8
```

## Configurazione

### PHPMD: `laravel/phpmd.ruleset.xml`

Prima c'erano tre ruleset: `phpmd.ruleset.xml` nella radice del repo, la sua copia in `laravel/` e `laravel/phpmd.xml`, con regole ripetute. Nessuno era usato da uno script. Ora ce n'è uno solo, `laravel/phpmd.ruleset.xml`. Le sei categorie restano tutte attive.

Il ruleset precedente era scritto per PHPMD 2. Con PHPMD 3:
- le soglie si chiamano `maximum`;
- vengono segnalati solo i valori **sopra** la soglia, mentre PHPMD 2 segnalava anche quelli uguali.

Le soglie sono state quindi abbassate di uno, per segnalare gli stessi valori di prima. Per `CouplingBetweenObjects` il ruleset usava la proprietà `minimum`, che PHPMD non ha mai letto per questa regola: il limite effettivo era il default 13, non il 20 scritto. Ora il 20 vale davvero.

Eccezioni, ognuna motivata nel file:
- `MissingImport` con `ignore-global`: lo stile Laraxot scrive le classi globali con lo slash iniziale (`#[\Override]`, `\RuntimeException`). Erano 180 rilievi su 423, di cui 172 su `#[\Override]`.
- `CamelCaseParameterName` e `CamelCaseVariableName` con `allow-underscore`: `$_nome` è la convenzione per un parametro imposto dal contratto del chiamante e non usato.
- `ShortVariable`: ammessi `id, i, j, x, y, to, at, kg, mm` (indici, coordinate, transizioni di stato, unità del dominio). Tolti dalle eccezioni precedenti `q, w, v, e, f, fp`.
- `LongVariable`: massimo 25 invece di 20, per i nomi dei campi dei documenti di legge (`transporterBusinessName`).
- `ExcessiveParameterList` non conta `__construct`: nei DTO spatie/laravel-data i parametri promossi sono lo schema del dato.
- `TooManyPublicMethods` è escluso: la superficie pubblica la impone il framework (abilità delle policy, relazioni dei modelli, azioni Livewire). Resta attivo `TooManyMethods` a 30.
- `*/Providers/*` resta escluso, come prima.

### PHPInsights: `laravel/phpinsights.php`

Resta il preset `laravel`. Sono stati tolti solo gli insight che contraddicono una scelta già fatta nel progetto, oppure che danno falsi positivi misurati:

| Insight tolto | Perché |
|---|---|
| `ForbiddenNormalClasses`, `ForbiddenTraits` | Architettura Laraxot: basi `XotBase*` estese dai moduli, trait `Concerns` |
| `SuperfluousExceptionNamingSniff` | Convenzione PHP/Laravel `*Exception` |
| `ForbiddenPublicPropertySniff` | Livewire/Filament e DTO `public readonly` le richiedono |
| `ForbiddenDefineFunctions` | Falso positivo: il collector (phploc) conta i metodi degli enum come funzioni globali; nei moduli non ci sono `define()` |
| `NewWithBracesFixer`, `ClassInstantiationSniff`, `BracesFixer`, `ScopeClosingBraceSniff`, `OrderedImportsFixer`, `AlphabeticallySortedUsesSniff`, `OrderedClassElementsFixer` | Lo stile lo decide Pint (`pint.json`: `new_with_braces` false, `single_line_empty_body` del preset laravel). Questi insight chiedono il contrario |
| `ReturnTypeHintSniff`, `PropertyTypeHintSniff`, `ParameterTypeHintSniff` | I tipi li verifica PHPStan a livello max, che segue i phpdoc ereditati. Questi sniff chiedono tipi nativi su proprietà ereditate da Laravel (`$fillable`), che PHP rifiuterebbe |
| `ForbiddenSecurityIssues` | Era già tolto: interroga un servizio esterno su `composer.lock` |

`DisallowMixedTypeHintSniff` resta, perché la regola del progetto è `mixed` solo come ultima spiaggia. `LineLengthSniff` (120) resta.

Le soglie `requirements` a 99 non erano mai state misurate e sono state tolte. Le soglie stanno nella CI, per modulo.

## PHPMD: conteggi

Totali per modulo:

| Modulo | Ruleset precedente | Ruleset nuovo | Dopo le correzioni |
|---|---:|---:|---:|
| Roosko | 135 | 31 | 31 |
| Waste | 79 | 26 | 16 |
| Rentri | 29 | 9 | 8 |
| Warehouse | 86 | 36 | 34 |
| Processing | 39 | 10 | 10 |
| Weighing | 27 | 11 | 10 |
| Labeling | 28 | 9 | 8 |
| **Totale** | **423** | **132** | **117** |

La colonna «Ruleset precedente» è il ruleset precedente eseguito con PHPMD 3. Le prime cinque regole per numero:

| Regola | Rilievi |
|---|---:|
| MissingImport | 180 |
| UnusedFormalParameter | 74 |
| ShortVariable | 53 |
| CamelCaseParameterName | 27 |
| CouplingBetweenObjects | 26 |

### Correzioni alla sorgente

Le correzioni sono nei repo dei moduli, su `dev`. Il riallineamento del base lo fa Marco.

| Repo | Issue | Commit | Cosa |
|---|---|---|---|
| module_waste_fila5 | #3 | `b54e2c4` | `#[\Override]` su `EnumListCast::cast()`; closure `formatStateUsing` senza `$state` inutilizzato; `$on` → `$date`; `$hp`, `$q` → nomi descrittivi |
| module_rentri_fila5 | #3 | `ca18eab` | `$c` → `$credential` in `SendRentriRequestAction::execute()` |
| module_warehouse_fila5 | #3 | `9409f1d` | Assegnazione fuori dalla condizione in `GetAreaLoadKgAction` e `GetLocationLoadKgAction` |
| module_labeling_fila5 | #3 | `d322877` | `LabelRenderException::qr()` → `qrCode()` |
| module_weighing_fila5 | #8 | `0dd3c488` | `$e` → `$exception` |

Verifica nel base, con il codice dei moduli applicato:
- PHPStan a zero su Waste, Rentri, Warehouse, Labeling, Weighing, Roosko e Processing;
- Pest verde: Waste 147, Rentri 58, Warehouse 79, Labeling 48, Weighing 50 test, e Roosko 125 test, perché Roosko usa le azioni di Waste.

### Rilievi rimasti (117, nella baseline)

| Regola | Roosko | Waste | Rentri | Warehouse | Processing | Weighing | Labeling | Totale |
|---|---:|---:|---:|---:|---:|---:|---:|---:|
| UnusedFormalParameter | 19 | 6 | 3 | 30 | 6 | 2 | 3 | 69 |
| CyclomaticComplexity | 2 | 3 | 2 | 1 | 1 | 3 | 2 | 14 |
| NPathComplexity | 2 | 3 | 2 | | | 3 | 2 | 12 |
| BooleanArgumentFlag | 2 | 2 | 1 | 3 | 2 | | 1 | 11 |
| CouplingBetweenObjects | 4 | 1 | | | | | | 5 |
| ElseExpression | | | | | | 2 | | 2 |
| CountInLoopExpression | | | | | 1 | | | 1 |
| ExcessiveClassComplexity | 1 | | | | | | | 1 |
| UnusedPrivateMethod | | 1 | | | | | | 1 |
| BooleanGetMethodName | 1 | | | | | | | 1 |

Perché non sono stati corretti adesso:

- **UnusedFormalParameter, 63 su 69 nelle policy** (`view(UserContract $user, Delivery $_delivery)`). Il modello è passato dal Gate. Il nome `$_` dice che è voluto, convenzione in uso in tutta la flotta (file di policy che la usano: User 36, Job 15, Xot 12...). PHPMD 3 non ha un'eccezione per prefisso, e la classe della regola è `final`. Togliere il parametro non cambia il comportamento: il Gate chiama `$policy->view($user, ...$arguments)`. Però cambia una convenzione dei moduli condivisi: decisione per Marco.
- **Gli altri 6 UnusedFormalParameter** sono firme imposte dal chiamante:
  - closure di validazione Laravel `(string $attribute, mixed $value, Closure $fail)`, chiamate per posizione;
  - `getXlsFields(array $data)`, contratto per `method_exists` di `ExportXlsLazyAction`.
- **Complessità e accoppiamento:**
  - `RunProductionChecksAction` (NPath 98.304);
  - `Ensure{Scale,Printer}AddressAllowedAction` (NPath 25.536);
  - `AcceptDeliveryAction` e `DispatchShipmentAction` (CBO 34);
  - `OperatorScanPage` (CBO 35, complessità di classe 59).

  Sono rifattorizzazioni vere, da fare con i loro test e una story per ciascuna, non correzioni a basso rischio.
- **BooleanArgumentFlag:**
  - campi booleani dei DTO (`$isDigital`);
  - `$force`;
  - `$lockingRead`.

  Separare i metodi cambia l'API delle azioni.
- **Falsi positivi:**
  - `UnusedPrivateMethod` su `Fir::assertPostDraftChangesAllowed()`, chiamato su `$fir` dentro una closure di `booted()`;
  - `BooleanGetMethodName` su `getTablePaginated()`, override con nome imposto dalla base;
  - `CountInLoopExpression` in `TracesLineage`, dove l'array cresce dentro il ciclo e va ricontato.
- **ElseExpression** in `OpenWeighingAction` e `CloseWeighingAction`: due rami simmetrici che assegnano campi diversi. Senza `else` il codice non diventa più chiaro.

## PHPInsights: punteggi

| Modulo | Config precedente (code / complexity / architecture / style) | Config nuova = soglie CI |
|---|---|---|
| Roosko | 87.6 / 89.0 / 76.4 / 89.1 | 93.4 / 89.0 / 92.8 / 96.1 |
| Waste | 89.6 / 92.2 / 82.3 / 89.1 | 94.5 / 92.2 / 92.8 / 94.8 |
| Rentri | 87.6 / 84.5 / 76.4 / 87.9 | 92.3 / 84.5 / 92.8 / 94.8 |
| Warehouse | 87.6 / 92.3 / 76.4 / 87.9 | 92.3 / 92.3 / 92.8 / 94.8 |
| Processing | 89.6 / 94.6 / 76.4 / 90.3 | 94.5 / 94.6 / 92.8 / 97.4 |
| Weighing | 86.5 / 87.2 / 76.4 / 89.1 | 92.3 / 87.2 / 92.8 / 94.8 |
| Labeling | 88.6 / 89.3 / 76.4 / 90.3 | 93.4 / 89.3 / 92.8 / 94.8 |

Segnalazioni rimaste, le più frequenti:
- `LineLengthSniff`: 425;
- `FunctionLengthSniff`: 119;
- `CyclomaticComplexityIsHigh`: 104;
- `UnusedParameterSniff`: 80, in gran parte le stesse policy;
- `DisallowMixedTypeHintSniff`: 72.

Le correzioni ai moduli non spostano i punteggi PHPInsights.

## Come funziona la CI

Job `phpmd-phpinsights` in `.github/workflows/tests.yml`:

1. **PHPMD** sulle 7 cartelle `app` con ruleset e `laravel/phpmd.baseline.xml` (84 voci). Ogni rilievo che non è in baseline rompe il job.
2. **La baseline può solo calare.** `--update-baseline` toglie le voci che non si presentano più. Se cambia il file, il job fallisce e chiede di committare la baseline aggiornata. Quando nel base arrivano le correzioni dei moduli di questo audit, lo stesso commit deve lanciare `tools/phpmd.sh <7 app> --update-baseline`.
3. **PHPInsights** per modulo con `--min-*` uguali ai punteggi misurati. PHPInsights tronca i punteggi a un decimale e accetta l'uguaglianza.

Limiti, scritti perché non diventino sorprese:
- Una voce di baseline vale per regola, file e metodo; per `ShortVariable` e `BooleanArgumentFlag` vale per file. Un secondo rilievo della stessa regola nello stesso metodo o file non viene segnalato.
- Il punteggio PHPInsights conta quali insight hanno segnalazioni, non quante. Una nuova riga troppo lunga in un modulo che ne ha già non abbassa il punteggio.
