# TenLotto 5M Quant Engine - Phase 1 Blueprint

## 1. Posizionamento

Il sistema e un laboratorio quantitativo locale per il solo 10eLotto ogni 5 minuti. Non deve promettere previsione certa, ma fornire un framework auditabile per:

- ingestion dati
- feature engineering
- training e benchmark
- backtest walk-forward
- generazione ranking e shortlist
- reportistica numerica e opzionalmente narrativa

## 2. Architettura a layer

### Laravel Orchestrator

Responsabilita principali:

- API REST, autenticazione e autorizzazioni
- persistenza applicativa e audit trail
- scheduler, queue e orchestration jobs
- configurazione benchmark, feature set e provider LLM
- registry modelli e metadati di run/report

### Python Quant Service

Responsabilita principali:

- validazione dataset
- creazione feature point-in-time safe
- training supervisionato e ranking
- benchmark engine
- backtest walk-forward
- scoring, inferenza e payload numerici per report

### Vue 3 Frontend

Responsabilita principali:

- dashboard analitiche e operative
- esplorazione dati e run
- confronto benchmark vs modello
- visualizzazione audit e report
- configurazione LLM e feature toggle

## 3. Decisioni architetturali chiave

- Monorepo con tre servizi separati e contratti chiari.
- Laravel come source of truth per orchestration, audit e metadati.
- Python come execution engine quantitativo isolato.
- PostgreSQL come storage relazionale canonico.
- Redis per queue, cache, lock distribuiti e coordinamento job.
- MLflow per tracking esperimenti e artefatti modello.
- Comunicazione sincrona Laravel <-> Python via REST interno, con run persistiti lato Laravel.
- Tutte le feature devono essere point-in-time safe per evitare leakage.
- Tutte le metriche devono avere benchmark esplicito.

## 4. Convenzioni iniziali

- Tabelle principali al plurale snake_case.
- Chiavi primarie `bigint` o `uuid` dove utile per entita di run esterne.
- JSONB per payload grezzi, configurazioni e metriche dense.
- Stati modellati con enum applicative e colonne `status`.
- API versionate con prefisso `/api/v1`.
- Nomi job/eventi/comandi orientati al dominio: `IngestFiveMinuteDrawsJob`, `RunBacktestJob`.

## 5. Flussi da implementare per primi

1. ingest storico e nuove estrazioni
2. validazione draw e normalizzazione numeri
3. build feature set versionato
4. training run con benchmark
5. backtest walk-forward
6. report numerico e dashboard iniziale

## 6. Rischi principali

- leakage temporale nelle feature
- quality issues nelle fonti storiche
- benchmark deboli o non confrontabili
- deriva dei modelli senza governance
- accoppiamento eccessivo tra orchestrator e quant service

## 7. Mitigazioni

- split temporali rigidi e validation pipeline
- checksum e idempotency key per ingest
- registrazione completa di dataset snapshot e feature set version
- promotion model governata da benchmark gates
- contratti API stabili e DTO espliciti
