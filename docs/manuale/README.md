---
title: Roosko — manuale d'uso
type: manual
module: Roosko
created: 2026-11-05
updated: 2026-12-27
qmd: "manuale d'uso roosko operatore piazzale accettazione conferimento uscita cliente cantieri amministratore ricerca globale ctrl+k codice"
---

# Roosko — manuale d'uso

Roosko segue ogni contenitore di rifiuto dall'arrivo in impianto all'uscita. Il carico arriva con
il suo formulario (FIR), viene pesato, accettato e diviso in **unità** con etichetta QR. Le unità
vengono stoccate nelle posizioni autorizzate, lavorate e poi spedite. Il registro di carico e
scarico e gli invii RENTRI si scrivono da soli mentre si lavora: non vanno ricopiati in ufficio.

> Le schermate di questo manuale sono prese dall'applicazione vera, avviata con dati di prova
> (impianto di Ravenna, clienti Edilnova e Officine Romagna). Sono in [`img/`](img/).

## Chi usa cosa

| Chi | Dove lavora | Capitolo |
|---|---|---|
| Operatore di piazzale | palmare o telefono, pagina **Operatore (scansione)** | [Piazzale](piazzale.md) |
| Ufficio pesa e accettazione | pannello Roosko, **Conferimenti** e **Uscite** | [Accettazione e uscite](accettazione-uscite.md) |
| Responsabile tecnico | pannello Roosko (dashboard, lavorazioni), pannelli Rifiuti e RENTRI | [Responsabile tecnico](responsabile-tecnico.md) |
| Amministratore | pannelli dei moduli, utenti e permessi | [Amministrazione](amministrazione.md) |
| Cliente dell'impianto | **Area clienti** | [Area clienti](area-clienti.md) |

## Versione PDF

Ogni capitolo esiste anche in PDF, da stampare o consegnare a chi fa quel lavoro:

| PDF | Per chi |
|---|---|
| [roosko-manuale-uso.pdf](pdf/roosko-manuale-uso.pdf) | manuale completo |
| [manuale-operatore-piazzale.pdf](pdf/manuale-operatore-piazzale.pdf) | operatore di piazzale |
| [manuale-accettazione-uscite.pdf](pdf/manuale-accettazione-uscite.pdf) | ufficio pesa e accettazione |
| [manuale-responsabile-tecnico.pdf](pdf/manuale-responsabile-tecnico.pdf) | responsabile tecnico |
| [manuale-area-clienti.pdf](pdf/manuale-area-clienti.pdf) | cliente dell'impianto |
| [manuale-amministrazione.pdf](pdf/manuale-amministrazione.pdf) | amministratore |

Il Markdown e' la fonte. Dopo ogni modifica ai `.md` o alle schermate in `img/` si rigenerano i PDF
con `python3 build-pdf.py` (requisiti nell'intestazione dello script) e si committano insieme.

## Come si entra

![La pagina d'ingresso: personale dell'impianto o area clienti.](img/00-ingresso.png)

*La pagina d'ingresso (`/it`): si sceglie se entrare come personale dell'impianto o come cliente.*

| Area | Indirizzo |
|---|---|
| Pagina d'ingresso | `/it` (in inglese `/en`) |
| Pannello principale (una scheda per ogni area di lavoro) | `/admin` |
| Pannello dell'impianto | `/roosko/admin` |
| Pagina dell'operatore | `/roosko/admin/operator` |
| Area clienti | `/roosko/customer` (dopo l'accesso: `/roosko/customer/{codice-cliente}`) |
| Pannelli di gestione dei moduli | `/waste/admin`, `/warehouse/admin`, `/weighing/admin`, `/labeling/admin`, `/processing/admin`, `/rentri/admin` |

Sulla pagina di accesso, sotto «Accedi», c'e' scritto in quale area si sta entrando: «Personale
dell'impianto» o «Area clienti», gli stessi nomi della pagina d'ingresso.

Chi lavora su piu' pannelli parte dal **pannello principale** (`/admin`): una scheda per ogni area
(Impianto, Magazzino, Lavorazioni, Pesate, Etichette, Rifiuti e registri, RENTRI) con una riga su
cosa ci si fa e il pulsante «Apri». Le stesse aree sono nel menu a sinistra.

Ogni utente vede solo i pannelli per cui ha un ruolo. Se una voce di menu o un pulsante non
compare, non e' un errore dell'applicazione: manca il permesso, e va chiesto all'amministratore.

## Cercare un codice

In alto in ogni pannello c'e' il campo di ricerca. Si apre anche con **Ctrl+K** (sul Mac **⌘+K**).
Basta scrivere un pezzo di codice: il risultato compare mentre si scrive.

| Cosa si scrive | Cosa si trova |
|---|---|
| codice del conferimento (`CNF-…`) | il conferimento e i lotti nati da quel carico |
| codice dell'unita' (`SU-…`) o valore del QR | l'unita' (stato, posizione, peso) e la sua etichetta |
| numero del FIR o targa del mezzo | il formulario e le scritture di registro collegate |
| ticket di pesata (`W-…`) o targa | la pesata |
| codice dell'uscita o numero del documento | l'uscita |
| ragione sociale, codice fiscale, partita IVA | il soggetto e le sue unita' locali |
| codice della posizione (`IN-01A`) | la posizione e la sua area |
| codice dell'ordine di lavorazione, ID della transazione RENTRI | l'ordine, la trasmissione |

La ricerca guarda in tutte le aree di lavoro che l'utente puo' aprire, non solo in quella aperta:
accanto al nome del gruppo c'e' l'area in cui porta il risultato («Conferimenti · Impianto»).
Si clicca il risultato per aprirlo. Chi non ha il permesso su un'area non vede i suoi risultati.

![Ricerca di un codice di conferimento dal pannello Rifiuti: il conferimento e i suoi lotti.](img/33-ricerca-globale.png)

*Dal pannello Rifiuti si cerca `CNF-2026-000001`: compaiono il conferimento (con FIR, produttore e
stato) e i lotti nati da quel carico, ognuno con il codice della sua unita'.*

![La stessa ricerca sul telefono, per un codice di unita'.](img/33b-ricerca-globale-telefono.png)

*Sul telefono il campo resta nella barra in alto; qui il codice di un'unita' trova l'unita' e la
sua etichetta QR.*

## Il percorso di un rifiuto

1. **Arrivo**: il mezzo arriva con il FIR. In **Conferimenti** si usa «Registra arrivo» e si pesa il lordo.
2. **Tara**: a scarico avvenuto si usa «Pesa tara». Il peso netto lo calcola il sistema.
3. **Accettazione**: con «Accetta» il carico si divide in unita'. Ogni unita' riceve un QR ed
   entra nel registro. In alternativa si usa «Respingi».
4. **Stoccaggio**: l'operatore scansiona l'unita' e poi la posizione. Il sistema rifiuta le aree
   non autorizzate per quel codice EER e i superamenti dei limiti.
5. **Lavorazione**: dall'unita' scansionata si usa «Avvia trattamento». I prodotti si registrano in
   **Lavorazioni in corso** e diventano nuove unita' con nuova etichetta.
6. **Uscita**: in **Uscite** si crea l'uscita, si caricano le unita' e si usa «Spedisci». Per i
   rifiuti nascono il FIR e lo scarico di registro. Il FIR cartaceo nasce in bozza: si completano
   numero e trasportatore nel pannello Rifiuti e poi si emette.

## Regole che valgono ovunque

- **Prima si scansiona.** Sul piazzale ogni operazione parte dalla scansione di un'etichetta.
- **Lo storico non si cancella.** Registro, movimenti e genealogia delle unita' non si modificano:
  si rettificano, indicando il motivo.
- **Se il sistema dice no, spiega perche'.** Il messaggio dice quale regola e' violata, per
  esempio il limite dell'area superato, e cosa si puo' fare: scegliere un'altra posizione o
  un'altra operazione.
