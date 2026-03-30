# TenLotto 5M Quant Engine

Piattaforma locale/self-hosted per analisi quantitativa, benchmarking e sperimentazione auditabile sul solo 10eLotto ogni 5 minuti.

## Obiettivo di Fase 1

Questa fase definisce le fondamenta del progetto:

- architettura a 3 layer
- schema dati iniziale
- struttura monorepo
- convenzioni di naming
- bootstrap Docker
- file env di esempio

## Struttura del repository

- `backend-laravel/`: orchestrator applicativo e API
- `quant-service/`: servizio Python per pipeline quantitative
- `frontend-vue/`: dashboard Vue 3
- `infra/`: Docker, nginx e bootstrap infrastrutturale
- `docs/`: architettura, database, API e ADR

## Documento guida principale

Consultare `docs/architecture/phase-1-blueprint.md` come fonte di riferimento per:

- architettura
- moduli
- flussi applicativi
- roadmap
- rischi e mitigazioni

## Nota importante

Il progetto non deve essere trattato come sistema certo per prevedere la combinazione vincente. Tutte le valutazioni devono essere benchmarkate, auditabili e statisticamente verificabili.
