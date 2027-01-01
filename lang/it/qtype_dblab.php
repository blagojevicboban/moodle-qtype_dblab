<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Strings for component 'qtype_dblab', language 'it'.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Suggerimenti Lab Tutor';
$string['aihints_desc'] = 'Consenti agli studenti di chiedere suggerimenti progressivi a Lab Tutor per questa domanda';
$string['aihints_help'] = 'Quando è attivo e il plugin facoltativo Lab Tutor (local_labtutor) è abilitato sul sito, gli studenti possono chiedere suggerimenti progressivi senza vedere la soluzione.';
$string['allowinprocess'] = 'Consenti fallback di valutazione nello stesso processo';
$string['allowinprocess_desc'] = 'Attiva solo se proc_open è disabilitato sul tuo host e accetti di eseguire l\'SQL degli studenti nel processo PHP web.';
$string['answer_decomposition'] = 'Decomposizione in 3FN, ad es. R1(A, B); R2(B, C)';
$string['answer_er_attributes'] = 'Attributi';
$string['answer_er_cardinality'] = 'Cardinalità';
$string['answer_er_entities'] = 'Entità (ed entità deboli)';
$string['answer_er_generalizations'] = 'Generalizzazioni';
$string['answer_er_keys'] = 'Chiavi delle entità';
$string['answer_er_participation'] = 'Partecipazione obbligatoria';
$string['answer_er_relationships'] = 'Associazioni';
$string['answer_keys'] = 'Chiavi candidate, ad es. {A, B}; {C}';
$string['answer_nf'] = 'Forma normale più alta della relazione';
$string['correctansweris'] = 'Soluzione di riferimento:';
$string['customschemasql'] = 'SQL schema personalizzato';
$string['dataset'] = 'Dataset integrato';
$string['envheading'] = 'Ambiente server di valutazione SQLite';
$string['envinfo'] = 'PHP pdo_sqlite: {$a->pdostatus} | sql.js incluso: {$a->sqljsversion} | proc_open disponibile: {$a->procstatus}';
$string['feedback_clauses_forbidden'] = 'La query non deve usare: {$a}.';
$string['feedback_clauses_missing'] = 'La query deve usare: {$a}.';
$string['feedback_column_count'] = 'Il risultato non ha il numero atteso di colonne.';
$string['feedback_column_names'] = 'I nomi delle colonne non sono quelli attesi.';
$string['feedback_dbtests_caught'] = 'I tuoi test individuano {$a->caught} su {$a->total} schemi errati.';
$string['feedback_dbtests_check'] = 'Un test ha "-- rows:" senza "-- check:" davanti.';
$string['feedback_dbtests_empty'] = 'Non ci sono test. Un test inizia con "-- test: nome".';
$string['feedback_dbtests_invalid'] = 'Test che falliscono sullo schema corretto e non contano: {$a}.';
$string['feedback_dbtests_rows'] = 'Le righe dopo "-- rows:" devono essere una lista JSON di righe, ad es. [[1, "Ana"]].';
$string['feedback_forbidden'] = 'Questo non è consentito in una risposta: {$a}.';
$string['feedback_grants_account'] = 'Impossibile leggere il nome dell\'account:';
$string['feedback_grants_columns'] = 'Le colonne possono essere elencate solo per una tabella:';
$string['feedback_grants_empty'] = 'Scrivi almeno un\'istruzione GRANT o REVOKE.';
$string['feedback_grants_grantoption'] = 'WITH GRANT OPTION non è consentito:';
$string['feedback_grants_object'] = 'Impossibile leggere il nome della tabella o della routine:';
$string['feedback_grants_privileges'] = 'Uno dei privilegi non può essere usato qui; elencali per nome, come SELECT, INSERT:';
$string['feedback_grants_syntax'] = 'Questa non è un\'istruzione GRANT o REVOKE:';
$string['feedback_grants_toomany'] = 'La risposta contiene troppe istruzioni.';
$string['feedback_hidden'] = 'Il risultato è corretto per i dati visibili, ma non per altri dati. Verifica che la query non dipenda dai valori mostrati.';
$string['feedback_memory'] = 'La query ha utilizzato troppa memoria.';
$string['feedback_nosql_partial'] = '{$a->passed} su {$a->total} controlli danno lo stesso risultato del riferimento.';
$string['feedback_nosql_wrong'] = 'Il risultato differisce dal riferimento.';
$string['feedback_partial'] = 'Controlli superati: {$a->passed} su {$a->total}.';
$string['feedback_passed'] = 'Tutti i controlli di verifica sono stati superati.';
$string['feedback_routine_constant'] = 'La routine restituisce lo stesso risultato a ogni chiamata. Il risultato deve dipendere dagli argomenti o dai dati.';
$string['feedback_row'] = 'La riga {$a} non è quella attesa. Controlla i valori e l\'ordine delle righe.';
$string['feedback_row_count'] = 'Il risultato non ha il numero atteso di righe.';
$string['feedback_row_set'] = 'Alcune righe non sono quelle attese.';
$string['feedback_setup'] = 'La domanda non è configurata correttamente, avvisa il docente ({$a}).';
$string['feedback_sql_error'] = 'Il database ha segnalato un errore: {$a}';
$string['feedback_sql_unknown'] = 'Impossibile eseguire la risposta.';
$string['feedback_timeout'] = 'La query è rimasta in esecuzione per più di {$a} s ed è stata interrotta.';
$string['gradingconfig'] = 'Opzioni di valutazione (JSON)';
$string['gradingmode'] = 'Modalità di valutazione';
$string['gradingunavailable'] = 'La valutazione automatica SQLite lato server non è disponibile (pdo_sqlite o proc_open mancante). È richiesta la valutazione manuale.';
$string['hiddenseedsql'] = 'SQL seed nascosto (anti-hardcode)';
$string['invaliderreference'] = 'Il modello ER di riferimento deve essere un JSON er-v1 valido con un array entities.';
$string['invalidgradingconfig'] = 'Le opzioni di valutazione devono essere un oggetto JSON valido.';
$string['invalidnormalization'] = 'Indica "relation", come R(A, B, C), e "fds", come A -> B; B -> C.';
$string['invalidnosqlmodel'] = 'Le opzioni di valutazione NoSQL devono specificare "model" come "document", "kv" o "graph".';
$string['missingreferencesql'] = 'La soluzione di riferimento è obbligatoria per la modalità di valutazione selezionata.';
$string['mode_db_tests'] = 'Test unitari di database scritti dallo studente';
$string['mode_ddl_schema'] = 'Struttura dello schema DDL';
$string['mode_dml_state'] = 'Stato risultante DML';
$string['mode_er_model'] = 'Modello ER concettuale (confrontato con il modello del docente)';
$string['mode_grants_state'] = 'Permessi MariaDB degli account di esercitazione (GRANT e REVOKE)';
$string['mode_normalization'] = 'Normalizzazione (chiavi, forma normale, decomposizione)';
$string['mode_nosql_result'] = 'Risultato NoSQL (documenti, chiave-valore o grafo; si confronta l\'ultima istruzione)';
$string['mode_nosql_state'] = 'Stato NoSQL (ciò che lo script lascia nel database, verificato con comandi nascosti)';
$string['mode_ra_result'] = 'Algebra relazionale (confronto dei risultati)';
$string['mode_routine_result'] = 'Funzione o procedura MariaDB (chiamate sul runner CodeLab)';
$string['mode_select_result'] = 'Confronto risultati SELECT';
$string['mode_sql_constraints'] = 'Vincoli sui costrutti SQL';
$string['modehelp'] = 'Algebra relazionale: il riferimento è un\'espressione o una query SQL. Normalizzazione usa solo le opzioni di valutazione, es. {"relation": "R(A, B, C)", "fds": "A -> B; B -> C", "ask": ["keys", "nf", "decomposition"]}. Routine MariaDB: customschemasql è SQL MariaDB, il riferimento definisce la routine e le opzioni elencano le chiamate, es. {"calls": ["SELECT f(1, 2)"], "hiddenCalls": ["CALL p(3)"], "ignoreRowOrder": false}. Permessi (Grants): risposta e riferimento sono istruzioni GRANT e REVOKE per gli account ana e marko, e le opzioni elencano controlli eseguiti come un account, es. {"checks": [{"as": "ana", "sql": "SELECT naslov FROM knjiga"}], "hiddenChecks": []}. Modello ER: il riferimento è il JSON er-v1 del modello (Salva JSON nell\'editor ER di filter_dblab); le opzioni possono indicare sinonimi, es. {"synonyms": {"ucenik": ["djak", "student"]}}. Ogni entità, attributo, chiave, associazione, cardinalità, partecipazione e generalizzazione ha lo stesso peso. Test database: customschemasql è lo schema corretto, il riferimento resta vuoto e le opzioni elencano le varianti errate come script SQL completi, es. {"broken": ["CREATE TABLE ..."]}. Lo studente scrive test (-- test:, -- expect error, -- check:, -- rows:). Il voto è la quota di varianti errate rilevate da un test che passa sullo schema corretto. NoSQL: customschemasql può restare vuoto quando le opzioni indicano un dataset di filter_dblab; le opzioni contengono modello, dataset e, in modalità stato, i controlli, es. {"model": "document", "dataset": "school_doc", "calls": ["db.students.countDocuments()"], "hiddenCalls": [], "ignoreRowOrder": true}. Riferimento e risposta sono script di quel modello (MongoDB, Redis o Cypher) eseguiti sul runner CodeLab.';
$string['pdosqlitemissing'] = 'L\'estensione PHP pdo_sqlite è consigliata per la valutazione automatica lato server delle domande DBLab.';
$string['pleaseanswerall'] = 'Rispondi a ogni parte.';
$string['pleaseenterananswer'] = 'Inserisci una query SQL.';
$string['pluginname'] = 'DBLab SQL';
$string['pluginname_help'] = 'Gli studenti scrivono e testano query SQLite nel browser; Moodle verifica la risposta sul server.';
$string['pluginnameadding'] = 'Aggiunta di una domanda DBLab SQL';
$string['pluginnameediting'] = 'Modifica di una domanda DBLab SQL';
$string['pluginnamesummary'] = 'Domanda di database SQLite con valutazione automatica, sandbox lato client e verifica lato server.';
$string['privacy:metadata'] = 'Il tipo di domanda DBLab non memorizza dati personali al di fuori dei normali tentativi di domanda di Moodle.';
$string['referencesql'] = 'SQL di riferimento (solo server)';
$string['sqliteversionwarn'] = 'L\'SQLite di PHP sul server ({$a}) è precedente alla 3.39 (sql.js incluso è 3.54.1); RIGHT/FULL JOIN può comportarsi diversamente tra anteprima e valutazione sul server.';
$string['startersql'] = 'SQL iniziale';
$string['tb_calls'] = 'Chiamate / controlli di test (uno per riga)';
$string['tb_fds'] = 'Dipendenze funzionali';
$string['tb_floattolerance'] = 'Tolleranza virgola mobile';
$string['tb_forbiddenkeywords'] = 'Parole chiave vietate (separate da virgole)';
$string['tb_hiddencalls'] = 'Chiamate / controlli nascosti (uno per riga)';
$string['tb_ignoreroworder'] = 'Ignora l\'ordine delle righe';
$string['tb_jsononlyhint'] = 'Configura le opzioni per questa modalità di valutazione direttamente nel riquadro JSON qui sotto.';
$string['tb_noreference'] = 'Non c\'è alcuna soluzione da testare. Scrivine una nel campo Soluzione di riferimento; in questa modalità serve solo come risposta di esempio.';
$string['tb_nosqldataset'] = 'ID dataset NoSQL';
$string['tb_nosqlmodel'] = 'Modello NoSQL';
$string['tb_relation'] = 'Schema di relazione';
$string['tb_requiredclauses'] = 'Clausole obbligatorie (separate da virgole)';
$string['tb_strictcolnames'] = 'Nomi colonne rigorosi';
$string['tb_strictroworder'] = 'Ordine righe rigoroso';
$string['tb_testgrading'] = 'Testa valutazione (soluzione di riferimento)';
$string['tb_testing'] = 'Verifica in corso...';
$string['tb_verificationqueries'] = 'Query SELECT di verifica (una per riga)';
$string['testbuilder'] = 'Costruttore visuale di test';
