---
title: Manuale — area clienti
type: manual
module: Roosko
updated: 2026-11-05
---

# Area clienti

[← Indice del manuale](README.md)

L'area clienti e' per le imprese che conferiscono i loro rifiuti all'impianto. Ogni cliente vede
**solo i propri** cantieri, formulari e conferimenti, mai quelli di altre imprese.

## Accesso

Si entra da `/roosko/customer/login` con le credenziali ricevute dall'impianto. Se si lavora per
piu' imprese clienti, si passa dall'una all'altra dal menu con il nome del cliente, in cima al menu laterale.

Se non si riesce a entrare, l'account non e' ancora abilitato: va contattato l'impianto.

## Riepilogo

![Riepilogo del cliente: chili conferiti nel mese per cantiere e ultimi conferimenti.](img/20-cliente-dashboard.png)

*Riepilogo del cliente: chili conferiti nel mese per cantiere e ultimi conferimenti.*

La prima pagina mostra:

- **Conferito nel mese per cantiere**: per ogni cantiere, i kg **Accettati nel mese**.
- **Ultimi conferimenti**: gli ultimi dieci, con stato ed esito.

## I miei rifiuti

### Cantieri

![I cantieri del cliente, con i chili conferiti.](img/21-cliente-cantieri.png)

*I cantieri del cliente, con i chili conferiti.*

L'elenco dei cantieri, con nome, numero di iscrizione RENTRI dell'unita' locale, stato (attivo o
no) e **Conferiti (kg)** in totale.

- **Nuovo cantiere**: nome, numero di iscrizione RENTRI, attivo, indirizzo. Se l'impresa ha piu'
  soggetti si sceglie a quale intestarlo; altrimenti lo intesta il sistema.
- Un cantiere si puo' **modificare** (nome e indirizzo) ma non eliminare.
- **Numero RENTRI e stato** (attivo o chiuso) si scelgono alla creazione. Dopo si cambiano solo
  con una proposta che l'impianto approva: vedi sotto.

I kg di un cantiere contano i conferimenti accettati il cui FIR indica quel cantiere come luogo
di produzione e la vostra impresa come produttore.

### Conferimenti

![I conferimenti del cliente, in sola lettura.](img/22-cliente-conferimenti.png)

*I conferimenti del cliente, in sola lettura.*

Ogni carico arrivato in impianto, in sola lettura: **Codice**, **Arrivo**, **FIR**,
**Cantiere**, **EER**, **Accettati (kg)** e **Stato**. Il dettaglio mostra:

- **Conferimento**: stato, data e ora di arrivo, numero FIR, cantiere, codice EER e quantita'
  dichiarata sul FIR.
- **Pesata**: **Lordo**, **Tara**, **Netto**.
- **Esito**: kg **Accettati** e **Respinti**, con il **Motivo del respingimento**.

Stati: **Arrivato**, **Pesato**, **In verifica**, **Accettato**, **Accettato parzialmente**,
**Respinto**, **Chiuso**.

### Formulari

![I formulari in cui il produttore e' il cliente.](img/23-cliente-formulari.png)

*I formulari in cui il produttore e' il cliente.*

I FIR in cui la vostra impresa e' il produttore, in sola lettura: numero, digitale (xFIR) o no,
soggetti (produttore, cantiere, trasportatore, destinatario), rifiuto (codice EER e descrizione,
operazione, quantita' e se il peso era stimato), trasporto e accettazione.

### Proporre una modifica al numero RENTRI o allo stato

Il numero di iscrizione RENTRI dell'unita' locale e lo stato del cantiere hanno valore legale per
l'impianto: finiscono nei formulari e nel registro. Per questo non si cambiano direttamente:

1. Aprire il cantiere e premere **Proponi modifica**. Il modulo parte dai valori attuali (ripetuti
   sotto ogni campo).
2. Scrivere il nuovo numero (inizia con **OP**, poi lettere e cifre) oppure spegnere **Cantiere
   attivo**; se serve, una **nota per l'impianto**. Premere **Invia la proposta**.
3. L'impianto approva o respinge. L'esito arriva nella **campanella** in alto; se approvata, il
   cantiere mostra subito il nuovo valore.

![Il modulo «Proponi modifica», con i valori attuali sotto i campi.](img/24-cliente-proponi-modifica.png)

*Il modulo «Proponi modifica», con i valori attuali sotto i campi.*

Un numero scritto male viene segnalato subito sotto il campo. Finche' c'e' una proposta in attesa
il bottone resta spento: si aspetta l'esito oppure la si ritira.

![Il cantiere con lo storico delle proposte: esito e motivo dell'impianto.](img/25-cliente-cantiere-storico.png)

*Il cantiere con lo storico delle proposte: esito e motivo dell'impianto.*

### Modifiche proposte

L'elenco di tutte le vostre proposte, dalla piu' recente: cantiere, cosa cambia, stato
(**In attesa**, **Approvata**, **Respinta**, **Ritirata**) e motivo dell'impianto se respinta. Una
proposta ancora in attesa si **ritira** dall'elenco; solo chi l'ha fatta puo' ritirarla.

![Le modifiche proposte, con stato ed esito.](img/26-cliente-modifiche-proposte.png)

*Le modifiche proposte, con stato ed esito.*

![L'esito nella campanella, con il link al cantiere.](img/27-cliente-esito-campanella.png)

*L'esito nella campanella, con il link al cantiere.*

## Domande frequenti

- **Un conferimento non compare nel totale del cantiere.** Probabilmente il FIR non indica il
  cantiere come luogo di produzione: il conferimento si vede comunque in **Conferimenti**.
  Segnalatelo all'impianto per correggere il dato.
- **La mia proposta e' stata respinta.** Il motivo e' nella campanella, sul cantiere e in
  **Modifiche proposte**: correggete il dato e fate una nuova proposta.
- **Vedo un'impresa in meno.** Il soggetto non e' collegato al vostro cliente: va chiesto
  all'impianto.
