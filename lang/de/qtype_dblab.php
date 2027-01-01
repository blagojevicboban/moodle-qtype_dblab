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
 * Strings for component 'qtype_dblab', language 'de'.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Lab-Tutor-Hinweise';
$string['aihints_desc'] = 'Lernenden erlauben, bei dieser Frage schrittweise Hinweise vom Lab Tutor anzufordern';
$string['aihints_help'] = 'Wenn aktiviert und das optionale Plugin Lab Tutor (local_labtutor) auf der Website aktiv ist, können Lernende schrittweise Hinweise anfordern, ohne die Lösung zu sehen.';
$string['allowinprocess'] = 'In-Process-Bewertungs-Fallback erlauben';
$string['allowinprocess_desc'] = 'Nur aktivieren, wenn proc_open auf Ihrem Host deaktiviert ist und Sie die Ausführung von SQL der Lernenden im Web-PHP-Prozess akzeptieren.';
$string['answer_decomposition'] = 'Zerlegung in 3NF, z. B. R1(A, B); R2(B, C)';
$string['answer_er_attributes'] = 'Attribute';
$string['answer_er_cardinality'] = 'Kardinalitäten';
$string['answer_er_entities'] = 'Entitäten (und schwache Entitäten)';
$string['answer_er_generalizations'] = 'Generalisierungen';
$string['answer_er_keys'] = 'Schlüssel der Entitäten';
$string['answer_er_participation'] = 'Verpflichtende Teilnahme';
$string['answer_er_relationships'] = 'Beziehungen';
$string['answer_keys'] = 'Schlüsselkandidaten, z. B. {A, B}; {C}';
$string['answer_nf'] = 'Höchste Normalform der Relation';
$string['correctansweris'] = 'Referenzlösung:';
$string['customschemasql'] = 'Eigenes Schema-SQL';
$string['dataset'] = 'Integrierter Datensatz';
$string['envheading'] = 'Serverseitige SQLite-Bewertungsumgebung';
$string['envinfo'] = 'PHP pdo_sqlite: {$a->pdostatus} | Mitgeliefertes sql.js: {$a->sqljsversion} | proc_open verfügbar: {$a->procstatus}';
$string['feedback_clauses_forbidden'] = 'Die Abfrage darf Folgendes nicht verwenden: {$a}.';
$string['feedback_clauses_missing'] = 'Die Abfrage muss Folgendes verwenden: {$a}.';
$string['feedback_column_count'] = 'Das Ergebnis hat nicht die erwartete Spaltenanzahl.';
$string['feedback_column_names'] = 'Die Spaltennamen entsprechen nicht den erwarteten Namen.';
$string['feedback_dbtests_caught'] = 'Ihre Tests erkennen {$a->caught} von {$a->total} fehlerhaften Schemata.';
$string['feedback_dbtests_check'] = 'Ein Test hat "-- rows:" ohne "-- check:" davor.';
$string['feedback_dbtests_empty'] = 'Es gibt keine Tests. Ein Test beginnt mit "-- test: name".';
$string['feedback_dbtests_invalid'] = 'Tests, die beim korrekten Schema fehlschlagen und nicht zählen: {$a}.';
$string['feedback_dbtests_rows'] = 'Die Zeilen nach "-- rows:" müssen eine JSON-Liste von Zeilen sein, z. B. [[1, "Ana"]].';
$string['feedback_forbidden'] = 'Dies ist in einer Antwort nicht erlaubt: {$a}.';
$string['feedback_grants_account'] = 'Der Kontoname konnte nicht gelesen werden:';
$string['feedback_grants_columns'] = 'Spalten dürfen nur für eine Tabelle angegeben werden:';
$string['feedback_grants_empty'] = 'Schreiben Sie mindestens eine GRANT- oder REVOKE-Anweisung.';
$string['feedback_grants_grantoption'] = 'WITH GRANT OPTION ist nicht erlaubt:';
$string['feedback_grants_object'] = 'Der Name der Tabelle oder Routine konnte nicht gelesen werden:';
$string['feedback_grants_privileges'] = 'Eines der Rechte kann hier nicht verwendet werden; nennen Sie sie beim Namen, z. B. SELECT, INSERT:';
$string['feedback_grants_syntax'] = 'Dies ist keine GRANT- oder REVOKE-Anweisung:';
$string['feedback_grants_toomany'] = 'Die Antwort enthält zu viele Anweisungen.';
$string['feedback_hidden'] = 'Das Ergebnis stimmt für die sichtbaren Daten, aber nicht für andere Daten. Prüfen Sie, ob die Abfrage nicht von den angezeigten Werten abhängt.';
$string['feedback_memory'] = 'Die Abfrage hat zu viel Speicher verbraucht.';
$string['feedback_nosql_partial'] = '{$a->passed} von {$a->total} Prüfungen liefern dasselbe Ergebnis wie die Referenz.';
$string['feedback_nosql_wrong'] = 'Das Ergebnis weicht von der Referenz ab.';
$string['feedback_partial'] = 'Bestandene Prüfungen: {$a->passed} von {$a->total}.';
$string['feedback_passed'] = 'Alle Prüfungen bestanden.';
$string['feedback_routine_constant'] = 'Die Routine liefert bei jedem Aufruf dasselbe Ergebnis. Das Ergebnis muss von den Argumenten oder Daten abhängen.';
$string['feedback_row'] = 'Zeile {$a} entspricht nicht der Erwartung. Prüfen Sie die Werte und die Reihenfolge der Zeilen.';
$string['feedback_row_count'] = 'Das Ergebnis hat nicht die erwartete Zeilenanzahl.';
$string['feedback_row_set'] = 'Einige Zeilen entsprechen nicht den erwarteten Zeilen.';
$string['feedback_setup'] = 'Die Frage ist nicht korrekt eingerichtet, informieren Sie Ihre Lehrkraft ({$a}).';
$string['feedback_sql_error'] = 'Die Datenbank hat einen Fehler gemeldet: {$a}';
$string['feedback_sql_unknown'] = 'Die Antwort konnte nicht ausgeführt werden.';
$string['feedback_timeout'] = 'Die Abfrage lief länger als {$a} s und wurde abgebrochen.';
$string['gradingconfig'] = 'Bewertungsoptionen (JSON)';
$string['gradingmode'] = 'Bewertungsmodus';
$string['gradingunavailable'] = 'Die automatische serverseitige SQLite-Bewertung ist nicht verfügbar (pdo_sqlite oder proc_open fehlt). Eine manuelle Bewertung ist erforderlich.';
$string['hiddenseedsql'] = 'Verstecktes Seed-SQL (Anti-Hardcode)';
$string['invaliderreference'] = 'Das Referenz-ER-Modell muss gültiges er-v1-JSON mit einem entities-Array sein.';
$string['invalidgradingconfig'] = 'Die Bewertungsoptionen müssen ein gültiges JSON-Objekt sein.';
$string['invalidnormalization'] = 'Geben Sie "relation" an, z. B. R(A, B, C), und "fds", z. B. A -> B; B -> C.';
$string['invalidnosqlmodel'] = 'Die NoSQL-Bewertungsoptionen müssen "model" als "document", "kv" oder "graph" angeben.';
$string['missingreferencesql'] = 'Für den gewählten Bewertungsmodus ist eine Referenzlösung erforderlich.';
$string['mode_db_tests'] = 'Datenbank-Unit-Tests der Lernenden';
$string['mode_ddl_schema'] = 'DDL-Schemastruktur';
$string['mode_dml_state'] = 'Resultierender DML-Zustand';
$string['mode_er_model'] = 'Konzeptionelles ER-Modell (Vergleich mit dem Modell der Lehrkraft)';
$string['mode_grants_state'] = 'MariaDB-Rechte von Übungskonten (GRANT und REVOKE)';
$string['mode_normalization'] = 'Normalisierung (Schlüssel, Normalform, Zerlegung)';
$string['mode_nosql_result'] = 'NoSQL-Ergebnis (Dokumente, Key-Value oder Graph; die letzte Anweisung wird verglichen)';
$string['mode_nosql_state'] = 'NoSQL-Zustand (was das Skript in der Datenbank hinterlässt, geprüft durch versteckte Befehle)';
$string['mode_ra_result'] = 'Relationale Algebra (Ergebnisvergleich)';
$string['mode_routine_result'] = 'MariaDB-Funktion oder -Prozedur (Aufrufe auf dem CodeLab-Runner)';
$string['mode_select_result'] = 'SELECT-Ergebnisvergleich';
$string['mode_sql_constraints'] = 'SQL-Konstrukt-Bedingungen';
$string['modehelp'] = 'Relationale Algebra: Die Referenz ist ein Ausdruck oder eine SQL-Abfrage. Normalisierung nutzt nur die Bewertungsoptionen, z. B. {"relation": "R(A, B, C)", "fds": "A -> B; B -> C", "ask": ["keys", "nf", "decomposition"]}. MariaDB-Routine: customschemasql ist MariaDB-SQL, die Referenz definiert die Routine und die Optionen listen die Aufrufe, z. B. {"calls": ["SELECT f(1, 2)"], "hiddenCalls": ["CALL p(3)"], "ignoreRowOrder": false}. Rechte (Grants): Antwort und Referenz sind GRANT-/REVOKE-Anweisungen für die Konten ana und marko, und die Optionen listen Prüfungen als Konto, z. B. {"checks": [{"as": "ana", "sql": "SELECT naslov FROM knjiga"}], "hiddenChecks": []}. ER-Modell: Die Referenz ist das er-v1-JSON des Modells (JSON speichern im ER-Editor von filter_dblab); die Optionen können Synonyme angeben, z. B. {"synonyms": {"ucenik": ["djak", "student"]}}. Jede Entität, jedes Attribut, jeder Schlüssel, jede Beziehung, Kardinalität, Teilnahme und Generalisierung hat gleiches Gewicht. Datenbanktests: customschemasql ist das korrekte Schema, die Referenz bleibt leer und die Optionen listen fehlerhafte Varianten als vollständige SQL-Skripte, z. B. {"broken": ["CREATE TABLE ..."]}. Lernende schreiben Tests (-- test:, -- expect error, -- check:, -- rows:). Die Punktzahl ist der Anteil fehlerhafter Varianten, die von einem Test erkannt werden, der beim korrekten Schema besteht. NoSQL: customschemasql kann leer bleiben, wenn die Optionen einen Datensatz von filter_dblab nennen; die Optionen enthalten Modell, Datensatz und im Zustandsmodus die Prüfungen, z. B. {"model": "document", "dataset": "school_doc", "calls": ["db.students.countDocuments()"], "hiddenCalls": [], "ignoreRowOrder": true}. Referenz und Antwort sind Skripte dieses Modells (MongoDB, Redis oder Cypher) und laufen auf dem CodeLab-Runner.';
$string['pdosqlitemissing'] = 'Die PHP-Erweiterung pdo_sqlite wird für die automatische serverseitige Bewertung von DBLab-Fragen empfohlen.';
$string['pleaseanswerall'] = 'Bitte beantworten Sie jeden Teil.';
$string['pleaseenterananswer'] = 'Bitte geben Sie eine SQL-Abfrage ein.';
$string['pluginname'] = 'DBLab SQL';
$string['pluginname_help'] = 'Lernende schreiben und testen SQLite-Abfragen im Browser; Moodle überprüft die Antwort auf dem Server.';
$string['pluginnameadding'] = 'DBLab-SQL-Frage hinzufügen';
$string['pluginnameediting'] = 'DBLab-SQL-Frage bearbeiten';
$string['pluginnamesummary'] = 'Automatisch bewertete SQLite-Datenbankfrage mit clientseitiger Sandbox und serverseitiger Prüfung.';
$string['privacy:metadata'] = 'Der Fragetyp DBLab speichert keine personenbezogenen Daten außerhalb standardmäßiger Moodle-Frageversuche.';
$string['referencesql'] = 'Referenz-SQL (nur Server)';
$string['sqliteversionwarn'] = 'Das PHP-SQLite auf dem Server ({$a}) ist älter als 3.39 (mitgeliefertes sql.js ist 3.54.1); RIGHT/FULL JOIN kann sich zwischen Vorschau und Serverbewertung unterscheiden.';
$string['startersql'] = 'Start-SQL';
$string['tb_calls'] = 'Testaufrufe / Prüfungen (eine pro Zeile)';
$string['tb_fds'] = 'Funktionale Abhängigkeiten';
$string['tb_floattolerance'] = 'Gleitkomma-Toleranz';
$string['tb_forbiddenkeywords'] = 'Verbotene Schlüsselwörter (kommagetrennt)';
$string['tb_hiddencalls'] = 'Versteckte Aufrufe / Prüfungen (eine pro Zeile)';
$string['tb_ignoreroworder'] = 'Zeilenreihenfolge ignorieren';
$string['tb_jsononlyhint'] = 'Konfigurieren Sie Optionen für diesen Bewertungsmodus direkt im JSON-Feld unten.';
$string['tb_noreference'] = 'Es gibt keine Lösung zum Testen. Schreiben Sie eine in das Feld Referenzlösung; in diesem Modus dient sie nur als Musterantwort.';
$string['tb_nosqldataset'] = 'NoSQL-Datensatz-ID';
$string['tb_nosqlmodel'] = 'NoSQL-Modell';
$string['tb_relation'] = 'Relationsschema';
$string['tb_requiredclauses'] = 'Erforderliche Klauseln (kommagetrennt)';
$string['tb_strictcolnames'] = 'Strenge Spaltennamen';
$string['tb_strictroworder'] = 'Strenge Zeilenreihenfolge';
$string['tb_testgrading'] = 'Bewertung testen (Referenzlösung)';
$string['tb_testing'] = 'Prüfung läuft...';
$string['tb_verificationqueries'] = 'Prüf-SELECT-Abfragen (eine pro Zeile)';
$string['testbuilder'] = 'Visueller Test-Builder';
