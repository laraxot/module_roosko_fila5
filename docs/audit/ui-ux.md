---
title: "Audit UI/UX di Roosko: front office e back office"
type: audit
module: Roosko
created: 2026-12-26
updated: 2026-12-27
issue: "https://github.com/laraxot/base_roosko_fila5/issues/35"
story: ../stories/06.ui-ux-filament-al-massimo.story.md
qmd: "audit ui ux roosko filament 5 impeccable taste-skill ui-ux-pro-max dashboard filtri tabelle mobile marchio pannelli front office back office"
---

# Audit UI/UX di Roosko

## Come è stato fatto

- **App vera in esecuzione** (database sqlite con i seeder dei moduli, nessun dato inventato).
- **Login reale** nel pannello Filament, con la verifica in due passaggi obbligatoria (TOTP), come utente con ruolo `roosko.technical_manager` e accesso ai 7 pannelli di dominio.
- **39 pagine** dei pannelli Roosko, Warehouse, Waste, Rentri, Processing, Weighing e Labeling, più il pannello principale `/admin`, la pagina d'ingresso pubblica e il login. Ogni pagina a **1440 px** (desktop) e **390 px** (telefono, touch).
- Per ogni pagina sono stati registrati: errori in console, overflow orizzontale, chiavi di traduzione rimaste in vista, controlli senza nome accessibile.
- **`impeccable detect`** (motore 0.1.56) sulle viste di Roosko e dei moduli di dominio e sul tema TwentyOne.
- **Lenti di valutazione:**
  - [impeccable](https://github.com/pbakaus/impeccable): audit tecnico in 5 dimensioni con punteggio 0-4, critique, modalità *Operate* per gli strumenti di lavoro e *Persuade* per la pagina pubblica;
  - [taste-skill](https://github.com/Leonxlnx/taste-skill): una sola idea dominante per schermata, parole semplici, niente pattern generici;
  - [ui-ux-pro-max](https://github.com/nextlevelbuilder/ui-ux-pro-max-skill): per un gestionale d'impianto consiglia *App shell* con barra laterale, tabella filtrabile e pannello di dettaglio, densità alta, poco movimento, colori di stato semantici.
- **Il brief vince:** il marchio di Roosko (verde petrolio del logo, `#0f766e`) e il linguaggio Filament restano. La palette blu generica suggerita da ui-ux-pro-max non si applica.

Le schermate citate sono in [`img/`](img/).

## Punteggio (impeccable audit, 0-4 per dimensione)

| # | Dimensione | Back office | Front office | Problema principale |
|---|---|---|---|---|
| 1 | Accessibilità | 3 | 3 | Base Filament solida; azioni distruttive in rosso pieno su ogni riga e reset dei filtri colorato come un'eliminazione |
| 2 | Prestazioni | 3 | 4 | Liste veloci (170-320 ms in locale); niente da segnalare oltre ai filtri sempre aperti che rifanno il rendering |
| 3 | Temi e token | 2 | 2 | Tre colori di marchio diversi: logo petrolio, pulsanti smeraldo chiaro (palette PA), banner cookie blu |
| 4 | Responsive | 2 | 3 | Sul telefono i filtri aperti occupano tutta la prima schermata e la lista sparisce sotto |
| 5 | Coerenza d'implementazione | 2 | 3 | Stesse azioni disegnate in tre modi; dashboard che ripete la tabella; hub dei pannelli vuoto e in inglese |
| | **Totale** | **12/20** (accettabile) | **15/20** (buono) | Nessun blocco (P0); diversi P1 da chiudere prima del rilascio |

**Verdetto sulla coerenza:** il back office funziona e usa bene Filament. Però non si presenta ancora come **un** prodotto:
- sette pannelli con lo stesso scheletro, ma vocabolari diversi per le stesse azioni;
- un hub d'ingresso vuoto;
- una dashboard che mostra numeri invece di dire cosa c'è da fare.

Il front office è sobrio e chiaro e ha bisogno solo di coerenza di marchio.

## Risultati per priorità

### P1: da chiudere prima del rilascio

**[P1] Filtri sempre aperti sopra ogni lista**
- **Dove:** tutte le liste, perché `HasXotTable::getTableFiltersLayout()` restituisce `FiltersLayout::AboveContent` (modulo Xot).
- **Effetto:** su desktop un riquadro di filtri, con «Applica filtri» e «Reimposta», viene prima dei dati anche quando la lista è vuota. Sul telefono riempie tutta la prima schermata ([img](img/ui-ux-mobile-filtri.webp)): l'operatore di piazzale deve scorrere per vedere un solo record. «Reimposta» è un pulsante rosso pieno, il colore delle azioni distruttive, per un'azione che non distrugge nulla.
- **Lenti:** impeccable *Operate* («la tabella prima di tutto, consistenza delle affordance»); ui-ux-pro-max (barra filtri e ricerca compatta sopra la tabella).
- **Correzione:** filtri richiudibili e chiusi per difetto (`AboveContentCollapsible`), con il conteggio dei filtri attivi, oppure il dropdown nativo di Filament. Reset non distruttivo.
- **Story:** 06, passo «tabelle».

**[P1] Stesse azioni di riga disegnate in tre modi**
- **Dove:**
  - Roosko *Regole di stoccaggio* e Warehouse *Aree*/*Posizioni*: pulsanti pieni «Modifica» verde ed «Elimina» rosso su ogni riga ([img](img/ui-ux-azioni-di-riga.webp));
  - Labeling: icone occhio, matita e cestino colorate;
  - Waste: «Vedi» e «Modifica».
- **Effetto:** l'elenco grida. Il rosso ripetuto su ogni riga attira l'occhio sull'azione più pericolosa, e chi passa da un pannello all'altro deve reimparare dove cliccare.
- **Lenti:** impeccable `product-ban-inconsistent-components`, `product-ban-heavy-inactive-color`.
- **Correzione:** un solo vocabolario in `HasXotTable`: azione primaria (vedi o modifica) come icona con tooltip, le altre in un `ActionGroup`. Eliminazione nel gruppo o tra le azioni di massa, con conferma.
- **Story:** 06, passo «tabelle».

**[P1] Dashboard dell'impianto: numeri invece di cose da fare**
- **Dove:** `roosko/admin` ([img](img/ui-ux-dashboard-roosko.webp)).
- **Effetto:**
  - otto riquadri identici «0,0 % / 0 kg su N kg», uno per codice EER, ripetono la tabella «Giacenza per codice EER» subito sotto;
  - nessuna gerarchia: un codice al 95% del limite autorizzato pesa quanto uno a zero;
  - nella tabella la colonna «Magazzino» (sempre lo stesso valore) prende metà della larghezza, mentre la descrizione EER va a capo su cinque righe;
  - nessun riquadro risponde a «cosa devo fare adesso?» (arrivi da accettare, lotti in quarantena, FIR in bozza, trasmissioni RENTRI fallite).
- **Lenti:** taste-skill *Dashboard* («partire dentro il compito, abbinare risposte ed evidenze»); impeccable (una cosa dominante per schermata).
- **Correzione:**
  - una fascia «Da fare» con conteggi che portano alla lista già filtrata;
  - un solo widget di capacità autorizzata, ordinato per uso, con soglia di attenzione e di blocco;
  - tabella della giacenza senza colonne ridondanti.
- **Story:** 06, passo «dashboard».

**[P1] Hub dei pannelli vuoto, in inglese, con nomi tecnici**
- **Dove:** `/admin` ([img](img/ui-ux-hub-pannelli.webp)).
- **Effetto:** «Main Dashboard» in inglese, pagina vuota, moduli elencati con il nome tecnico (Warehouse, Processing, Weighing, Labeling). L'utente non sa dove trovare i formulari o il registro.
- **Correzione:**
  - titolo tradotto;
  - una scheda per pannello accessibile, con nome e descrizione del lavoro presi dalle traduzioni del modulo (es. «Magazzino: aree, posizioni, movimenti») e i conteggi utili;
  - solo i pannelli che l'utente può aprire.
- **Story:** 06, passo «hub».

**[P1] Tre colori di marchio**
- **Dove:**
  - logo petrolio `#0f766e`;
  - pulsanti primari smeraldo chiaro dalla palette PA (`PaDesignColorsAction`, pensata per i siti della pubblica amministrazione);
  - banner cookie e pulsante «Ho capito» blu ([img](img/ui-ux-login.webp), [img](img/ui-ux-ingresso-mobile.webp)).
- **Effetto:** il prodotto non sembra uno: chi passa dal logo ai pulsanti al banner vede tre aziende diverse.
- **Correzione:** `filament_primary` di Roosko uguale al colore del logo (`config/local/roosko/metatag.php`, già previsto da `MetatagData::getFilamentColors()`); banner cookie sul colore primario del pannello.
- **Story:** 06, passo «marchio».

### P2: alla prossima passata

- **Formati numerici misti.**
  - *Mappa del magazzino* ([img](img/ui-ux-mappa-formati-numerici.webp)): formato inglese («17.6 %», «7,050 kg su 40,000 kg»);
  - dashboard di Roosko: formato italiano («0,0 %», «60.000 kg»);
  - quantità con tre decimali fissi («60.000,000») anche dove si leggono chili interi.

  Serve una sola funzione di formattazione legata alla lingua dell'utente.
- **Liste vuote senza aiuto.** «Nessun risultato» con una X ([img](img/ui-ux-lista-vuota.webp)). Filament permette titolo, descrizione e azione dello stato vuoto: es. «Nessun formulario. I FIR nascono dai conferimenti e dalle uscite» con il link al flusso.
- **Riquadro vuoto in testa alle liste.** Il selettore lista/griglia (`ui.actions.table_layout_toggle`) sta da solo in una card vuota sopra i filtri, e sul telefono è il primo elemento della pagina. Va spostato nella barra della tabella, accanto alla ricerca e alle colonne.
- **Funzioni di Filament 5 non accese nei pannelli di dominio:**
  - notifiche nel database (campanella con gli avvisi: RENTRI fallito, soglia superata);
  - avviso di modifiche non salvate;
  - navigazione SPA, oggi solo nel pannello principale;
  - scorciatoia da tastiera per la ricerca globale.

  Vanno rese impostazioni del `XotBasePanelProvider` da accendere per progetto, perché i moduli condivisi restano agnostici.
- **Barra superiore sul telefono** con solo hamburger e avatar: manca il nome del pannello o del marchio, e non si capisce dove si è.

### P3: rifinitura

- **Font Inter** segnalato come *overused-font* da impeccable (`Modules/Roosko/resources/views/public/home.blade.php:15`, `error-views/errors/layout.blade.php:10`). In modalità *Operate* una sola famiglia sans familiare va bene: lo si tiene, è anche il font di Filament.
- **Tema TwentyOne:** 84 segnalazioni di impeccable, tutte in viste ereditate da Predict che Roosko non usa: palette «AI», testo sfumato, easing a rimbalzo, testo grigio su colore (es. `article/show/content/bet_history_comments.blade.php`). Non toccano le superfici di Roosko; vanno pulite nel repo del tema, come già previsto da `Themes/TwentyOne/docs/no-predict-specific-pages.md`.
- **Banner cookie:** il sito usa solo cookie tecnici e il banner lo dice. Sul telefono copre un quarto della pagina d'ingresso. Se un banner serva davvero con soli cookie tecnici, o se basti l'informativa, è una scelta legale: **decisione di Marco**.

## Cosa funziona già (da tenere)

- **Pagina d'ingresso:** due scelte chiare («Personale dell'impianto», «Area clienti»), linguaggio semplice, nessun elemento decorativo. È ciò che taste-skill chiede a un'apertura: offerta e passo successivo chiari in tre secondi.
- **Pagina operatore:** campo di scansione unico, grande, sempre a fuoco; alternative per fotocamera e inserimento manuale. Perfetta per il palmare.
- **Etichette** tutte tradotte: nessuna chiave grezza in vista nelle 39 pagine controllate.
- **Badge di navigazione** con i conteggi e **tabelle impilate sul telefono** (`stackedOnMobile`): niente scroll orizzontale in nessuna pagina.
- **Pagina 403** chiara e cortese, con il link per tornare all'accesso.
- **Mappa del magazzino:** l'unica visualizzazione spaziale, e quella che ui-ux-pro-max indica come attesa per la logistica. Va valorizzata, non semplificata.

## Azioni consigliate, in ordine

1. **[P1] Tabelle (Xot):** filtri richiudibili, reset non distruttivo, un solo vocabolario di azioni di riga, selettore di layout nella barra, stati vuoti con aiuto.
2. **[P1] Marchio:** colore primario di Roosko uguale al logo; banner cookie sul colore del pannello.
3. **[P1] Dashboard di Roosko:** fascia «Da fare», capacità autorizzata ordinata con soglie, tabella più leggera.
4. **[P1] Hub `/admin`:** titolo tradotto, schede dei pannelli con nomi e descrizioni del lavoro.
5. **[P2] Formati numerici** legati alla lingua; funzioni di Filament 5 come impostazioni del `XotBasePanelProvider`, accese nei pannelli di Roosko.
6. **[P3]** Pulizia delle viste Predict nel tema; decisione sul banner cookie.


## Dopo le correzioni (riverifica del 27/12/2026)

Stessa procedura del primo audit: stesso utente di prova, stesse 41 pagine, 1440 px e 390 px. In aggiunta, il database di demo ora contiene attività vera, creata con le Actions del dominio.

| # | Dimensione | Back office prima → dopo | Front office prima → dopo | Cosa è cambiato |
|---|---|---|---|---|
| 1 | Accessibilità | 3 → 3 | 3 → 3 | niente rosso pieno sulle righe, reset grigio, anello di focus visibile sulle schede d'ingresso, bersaglio touch di 44 px nelle pagine d'errore; manca ancora un controllo completo con lettore di schermo |
| 2 | Prestazioni | 3 → 3 | 4 → 4 | invariato |
| 3 | Temi e token | 2 → 4 | 2 → 4 | un solo colore di marchio (petrolio del logo, contrasto AA sui pulsanti); banner cookie sullo stesso colore |
| 4 | Responsive | 2 → 3 | 3 → 3 | filtri nel dropdown, la lista è subito visibile sul telefono; logo e nome del pannello nella barra in alto |
| 5 | Coerenza | 2 → 3 | 3 → 4 | un solo vocabolario di azioni di riga; hub con le aree di lavoro in italiano; dashboard che parte da «Da fare»; il login dice in quale area si entra |
| | **Totale** | **12 → 16/20** (buono) | **15 → 17/20** (buono) | nessun P1 aperto |

Schermate:
- [dashboard](img/ui-ux-dopo-dashboard-roosko.webp);
- [hub](img/ui-ux-dopo-hub-pannelli.webp);
- [azioni di riga](img/ui-ux-dopo-azioni-di-riga.webp);
- [telefono senza filtri aperti](img/ui-ux-dopo-mobile-filtri.webp);
- [formati numerici](img/ui-ux-dopo-mappa-formati-numerici.webp);
- [ingresso con banner nel colore del marchio](img/ui-ux-dopo-ingresso-mobile.webp).

### Cosa resta, in ordine

- ~~**[P2] Ricerca globale.**~~ Fatto: accesa (`mod+k`) con titoli, attributi ricercabili e dettagli su 13 risorse dei 7 moduli di dominio; dal pannello aperto cerca anche negli altri pannelli di dominio che l'utente può aprire. Vedi [manuale, «Cercare un codice»](../manuale/README.md#cercare-un-codice) e [Xot, ricerca globale](../../../Xot/docs/wiki/filament-panel-features.md#ricerca-globale).
- **[P2] Azioni di dominio disegnate a modo loro.** Non sono più pulsanti rossi pieni, ma restano diverse tra loro:
  - «Revoca» degli identificatori: icona rossa su ogni riga;
  - Rentri «Interroga / Riprova / Firma»: link colorati;
  - «Rettifica» del registro: link arancione;
  - «Stampa etichetta»: icona.

  Spostarle nel menu «Azioni» è una scelta di dominio.
- **[P2] Liste sul telefono.** Le schede impilate sono lunghe: per le liste più usate dal piazzale conviene un layout a riga compatta (`Split`/`Stack` di Filament) con i 3 campi che servono davvero.
- **[P3]** Le schermate dei manuali vanno rifatte con il nuovo marchio e senza la barra di debug.
- **[P3]** Le decisioni aperte nella story 06 (banner cookie, pannello unico).
