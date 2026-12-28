---
title: "Audit completi di front office e back office: sicurezza, permessi, accessibilità, dipendenze"
type: audit
module: Roosko
created: 2026-12-28
updated: 2026-12-28
qmd: "audit sicurezza owasp top 10 2025 permessi ruoli isolamento clienti accessibilità axe wcag dipendenze composer npm gitleaks segreti front office back office"
related:
  - ./README.md
  - ./ui-ux.md
  - ../stories/09.audit-completi-front-office-back-office.story.md
---

# Audit completi di front office e back office

Issue: [base#37](https://github.com/laraxot/base_roosko_fila5/issues/37). L'audit dell'interfaccia è a parte, in [ui-ux.md](ui-ux.md).

## Risultato

- **Corretti otto problemi che un utente o un visitatore incontrava**: pagine pubbliche in errore 500, fotocamera dello scanner bloccata, profilo del cliente in errore, permessi delle bilance troppo larghi, contatori del menu che si corrompevano, dati di un altro progetto pubblicati, versione inglese in italiano, celle senza testo per i lettori di schermo.
- **Tengono**: isolamento fra clienti, matrice dei ruoli, secondo fattore obbligatorio, registrazione chiusa, contrasto dei colori.
- **Servono decisioni**: informativa privacy, rotazione delle chiavi esposte, registro delle modifiche.

## Quali audit, e perché

| Audit | Riferimento | Come |
| --- | --- | --- |
| Sicurezza applicativa | [OWASP Top 10 2025](https://top10.owasp.org/2025/), [OWASP Laravel Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Laravel_Cheat_Sheet.html), [Filament 5, security](https://filamentphp.com/docs/5.x/advanced/security) | lettura del codice, header, URL pubblici, upload, assegnazione di massa |
| Permessi | OWASP A01 | 433 indirizzi dei pannelli aperti con 5 utenti (super-admin, responsabile tecnico, accettazione, operatore, cliente) |
| Isolamento fra clienti | OWASP A01 | il cliente A chiede area e record del cliente B |
| Accessibilità | WCAG 2.1/2.2 A e AA, [linee guida AgID](https://www.iubenda.com/it/blog/linee-guida-agid-accessibilita/) | axe-core su 85 pagine, a 1440 e 390 px |
| Dipendenze e segreti | OWASP A03, A02 | `composer audit`, `npm audit`, gitleaks sul codice corrente |
| RENTRI | [scadenze e conservazione](https://www.teamsystem.com/magazine/gestione-impresa-e-partita-iva/rentri-fir-digitale-scadenze-2027/) | confronto con il backlog |

Ambiente: copia locale con dati di prova, SQLite, PHP 8.4. **Non provati:** produzione, MariaDB, dispositivi fisici, lettore di schermo con una persona.

## Corretti

| # | Priorità | Problema | Causa | Correzione |
| --- | --- | --- | --- | --- |
| F1 | P1 | circa 25 indirizzi pubblici rispondevano 500 senza login (`/it/articles`, `/it/blog`, `/de`, qualsiasi `/it/x/y`) | tema e moduli montavano pagine che usano moduli non installati | `xra.disable_frontend_dynamic_route`, che nessuno leggeva, ora toglie le pagine pubbliche; Roosko la accende: 404 |
| F2 | P1 | `public_html` pubblicava 500 segnalazioni di un altro progetto, con `manifest.json`, `sw.js`, `offline.html` e un `robots.txt` che invitava a indicizzare | residui di FixCity | file tolti, `robots.txt` chiuso, icona di Roosko |
| F3 | P2 | `/en` era in italiano | la rotta non impostava la lingua | lingua presa dall'indirizzo |
| B1 | P1 | lo scanner QR non poteva usare la fotocamera | l'header dei pannelli vietava la camera a prescindere da `config/security.php` | l'header rispetta la configurazione del progetto; lo stesso per HSTS |
| B2 | P1 | il profilo dell'area clienti rispondeva 500: niente cambio password né gestione del secondo fattore | pagina fuori dal cliente corrente ma con il menu del cliente | layout semplice nei pannelli con tenancy |
| B3 | P1 | l'accettazione poteva creare, modificare ed eliminare le bilance | il ruolo `weighing::admin` portava tutti i permessi del modulo | i ruoli di pannello aprono la porta e basta; bilance, stampanti e modelli di etichetta al responsabile tecnico |
| B4 | P1 | contatori del menu vuoti, oltre 1.700 errori nel registro durante una sola scansione | conteggi scritti in un file JSON senza lock | cache di Laravel (correzione già presente nel modulo Xot, portata nel base) |
| A1 | P2 | 172 celle cliccabili senza testo; mappa del magazzino con elementi interattivi dentro un'immagine | celle vuote nelle righe-link | trattino nelle celle vuote; mappa come gruppo |
| S1 | P2 | `nesbot/carbon` con due avvisi; TCPDF seguiva i redirect (SSRF) | versioni | carbon 3.17.0; redirect spenti per TCPDF (da Xot) |
| S2 | P2 | la prima installazione riscriveva `composer.lock` e installava versioni non provate | il merge-plugin lancia un aggiornamento interno | `deploy.sh` rimette il lock e reinstalla; provato su cartella vuota: 264 pacchetti su 264 uguali al lock |
| S3 | P1 | chiave Supermemory e altri due valori ancora in chiaro nella documentazione di Notify, Geo e Xot | copie vecchie nel base (i moduli erano già puliti) | oscurati; **restano nella storia git: vanno ruotati** ([#13](https://github.com/laraxot/base_roosko_fila5/issues/13)) |

## Dopo le correzioni

- Indirizzi pubblici provati: nessun 500.
- Pannelli: un solo 500 su 433 indirizzi, il monitor dei job (sotto).
- Contatori: zero errori nel registro.
- axe: `link-name`, `button-name` e `nested-interactive` a zero. Restano 56 `label-content-name-mismatch` e 12 `target-size` nei componenti di Filament, e 26 `empty-table-header` (buona pratica).

## Aperti

| # | Priorità | Cosa | Chi |
| --- | --- | --- | --- |
| O1 | P1 | informativa privacy (art. 13 GDPR): manca la pagina, servono i dati del titolare | decisione |
| O2 | P1 | ruotare le chiavi finite nella storia git ([#13](https://github.com/laraxot/base_roosko_fila5/issues/13)) | decisione |
| O3 | P1 | registro delle modifiche (chi, cosa, prima e dopo) su soggetti, autorizzazioni, regole d'area, pesate: oggi solo chi ha creato e aggiornato | sviluppo |
| O4 | P1 | conservazione a norma del registro almeno annuale: esportazione e PDF non bastano | decisione sul fornitore |
| O5 | P2 | `job/admin/job-monitor` in errore 500: manca il disco `cache`. Aggiungerlo non basta, perché aprire la pagina avvierebbe un worker | sviluppo, modulo Job |
| O6 | P2 | MySQL con `strict => false` in `config/local/roosko/database.php`: valori troppo lunghi troncati in silenzio. Da accendere con una prova su MariaDB | sviluppo |
| O7 | P2 | la CSP dei pannelli ammette unpkg e jsDelivr | sviluppo, modulo Xot |
| O8 | P2 | `/oauth/authorize` e `/oauth/device` rispondono 500: rotte Passport non usate | sviluppo, modulo User |
| O9 | P3 | upload senza dimensione massima (CSV EER, documenti, mappa); `$guarded = []` su 4 modelli di Warehouse | sviluppo |
| O10 | P3 | le pagine di Cms scrivono errori per blocchi di Blog e Rating non installati | sviluppo, modulo Cms |

I test della suite di Xot e Cms non girano nella CI del base e in questo ambiente ne fallivano 407 già prima: confrontati per nome, le correzioni non ne aggiungono.
