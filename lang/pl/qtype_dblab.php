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
 * Strings for component 'qtype_dblab', language 'pl'.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Wskazówki Lab Tutor';
$string['aihints_desc'] = 'Pozwól studentom prosić Lab Tutor o stopniowe wskazówki w tym pytaniu';
$string['aihints_help'] = 'Po włączeniu i gdy opcjonalna wtyczka Lab Tutor (local_labtutor) jest aktywna w witrynie, studenci mogą prosić o stopniowe wskazówki bez oglądania rozwiązania.';
$string['allowinprocess'] = 'Zezwól na ocenianie awaryjne w tym samym procesie';
$string['allowinprocess_desc'] = 'Włącz tylko wtedy, gdy proc_open jest wyłączone na serwerze i akceptujesz uruchamianie SQL studentów w procesie PHP serwera WWW.';
$string['answer_decomposition'] = 'Dekompozycja do 3NF, np. R1(A, B); R2(B, C)';
$string['answer_er_attributes'] = 'Atrybuty';
$string['answer_er_cardinality'] = 'Liczności (kardynalności)';
$string['answer_er_entities'] = 'Encje (oraz encje słabe)';
$string['answer_er_generalizations'] = 'Generalizacje';
$string['answer_er_keys'] = 'Klucze encji';
$string['answer_er_participation'] = 'Obowiązkowe uczestnictwo';
$string['answer_er_relationships'] = 'Związki (relacje)';
$string['answer_keys'] = 'Klucze kandydujące, np. {A, B}; {C}';
$string['answer_nf'] = 'Najwyższa postać normalna relacji';
$string['correctansweris'] = 'Rozwiązanie wzorcowe:';
$string['customschemasql'] = 'Własny schemat SQL';
$string['dataset'] = 'Wbudowany zbiór danych';
$string['envheading'] = 'Serwerowe środowisko oceniania SQLite';
$string['envinfo'] = 'PHP pdo_sqlite: {$a->pdostatus} | Dołączony sql.js: {$a->sqljsversion} | proc_open dostępne: {$a->procstatus}';
$string['feedback_clauses_forbidden'] = 'Zapytanie nie może używać: {$a}.';
$string['feedback_clauses_missing'] = 'Zapytanie musi używać: {$a}.';
$string['feedback_column_count'] = 'Wynik nie ma oczekiwanej liczby kolumn.';
$string['feedback_column_names'] = 'Nazwy kolumn nie odpowiadają oczekiwanym.';
$string['feedback_dbtests_caught'] = 'Twoje testy wykrywają {$a->caught} z {$a->total} błędnych schematów.';
$string['feedback_dbtests_check'] = 'Test zawiera "-- rows:" bez wcześniejszego "-- check:".';
$string['feedback_dbtests_empty'] = 'Brak testów. Test zaczyna się od "-- test: nazwa".';
$string['feedback_dbtests_invalid'] = 'Testy, które kończą się błędem na poprawnym schemacie i nie są liczone: {$a}.';
$string['feedback_dbtests_rows'] = 'Wiersze po "-- rows:" muszą być listą JSON wierszy, np. [[1, "Ana"]].';
$string['feedback_forbidden'] = 'To jest niedozwolone w odpowiedzi: {$a}.';
$string['feedback_grants_account'] = 'Nie można odczytać nazwy konta:';
$string['feedback_grants_columns'] = 'Kolumny można podać wyłącznie dla tabeli:';
$string['feedback_grants_empty'] = 'Napisz co najmniej jedną instrukcję GRANT lub REVOKE.';
$string['feedback_grants_grantoption'] = 'WITH GRANT OPTION jest niedozwolone:';
$string['feedback_grants_object'] = 'Nie można odczytać nazwy tabeli lub procedury:';
$string['feedback_grants_privileges'] = 'Jedno z uprawnień nie może być tu użyte; wymień je z nazwy, np. SELECT, INSERT:';
$string['feedback_grants_syntax'] = 'To nie jest instrukcja GRANT ani REVOKE:';
$string['feedback_grants_toomany'] = 'Odpowiedź zawiera zbyt wiele instrukcji.';
$string['feedback_hidden'] = 'Wynik jest poprawny dla widocznych danych, ale nie dla innych danych. Sprawdź, czy zapytanie nie zależy od wyświetlanych wartości.';
$string['feedback_memory'] = 'Zapytanie zużyło zbyt dużo pamięci.';
$string['feedback_nosql_partial'] = '{$a->passed} z {$a->total} testów daje taki sam wynik jak rozwiązanie wzorcowe.';
$string['feedback_nosql_wrong'] = 'Wynik różni się od rozwiązania wzorcowego.';
$string['feedback_partial'] = 'Zaliczone testy: {$a->passed} z {$a->total}.';
$string['feedback_passed'] = 'Wszystkie testy weryfikacyjne zaliczone.';
$string['feedback_routine_constant'] = 'Procedura/funkcja zwraca ten sam wynik dla każdego wywołania. Wynik musi zależeć od argumentów lub danych.';
$string['feedback_row'] = 'Wiersz {$a} nie jest zgodny z oczekiwanym. Sprawdź wartości oraz kolejność wierszy.';
$string['feedback_row_count'] = 'Wynik nie ma oczekiwanej liczby wierszy.';
$string['feedback_row_set'] = 'Niektóre wiersze nie są zgodne z oczekiwanymi.';
$string['feedback_setup'] = 'Pytanie nie jest poprawnie skonfigurowane, powiadom nauczyciela ({$a}).';
$string['feedback_sql_error'] = 'Baza danych zgłosiła błąd: {$a}';
$string['feedback_sql_unknown'] = 'Nie udało się uruchomić odpowiedzi.';
$string['feedback_timeout'] = 'Zapytanie wykonywało się dłużej niż {$a} s i zostało zatrzymane.';
$string['gradingconfig'] = 'Opcje oceniania (JSON)';
$string['gradingmode'] = 'Tryb oceniania';
$string['gradingunavailable'] = 'Automatyczne ocenianie SQLite po stronie serwera jest niedostępne (brak pdo_sqlite lub proc_open). Wymagane jest ocenianie ręczne.';
$string['hiddenseedsql'] = 'Ukryty SQL danych początkowych (anty-hardcode)';
$string['invaliderreference'] = 'Wzorcowy model ER musi być poprawnym JSON-em er-v1 z tablicą entities.';
$string['invalidgradingconfig'] = 'Opcje oceniania muszą być poprawnym obiektem JSON.';
$string['invalidnormalization'] = 'Podaj "relation", np. R(A, B, C), oraz "fds", np. A -> B; B -> C.';
$string['invalidnosqlmodel'] = 'Opcje oceniania NoSQL muszą określać "model" jako "document", "kv" lub "graph".';
$string['missingreferencesql'] = 'Dla wybranego trybu oceniania wymagane jest rozwiązanie wzorcowe.';
$string['mode_db_tests'] = 'Testy jednostkowe bazy danych napisane przez studenta';
$string['mode_ddl_schema'] = 'Struktura schematu DDL';
$string['mode_dml_state'] = 'Wynikowy stan DML';
$string['mode_er_model'] = 'Konceptualny model ER (porównywany z modelem nauczyciela)';
$string['mode_grants_state'] = 'Uprawnienia MariaDB kont ćwiczebnych (GRANT i REVOKE)';
$string['mode_normalization'] = 'Normalizacja (klucze, postać normalna, dekompozycja)';
$string['mode_nosql_result'] = 'Wynik NoSQL (dokumenty, klucz-wartość lub graf; porównywana jest ostatnia instrukcja)';
$string['mode_nosql_state'] = 'Stan NoSQL (co skrypt pozostawia w bazie, sprawdzane ukrytymi poleceniami)';
$string['mode_ra_result'] = 'Algebra relacji (porównanie wyników)';
$string['mode_routine_result'] = 'Funkcja lub procedura MariaDB (wywołania na runnerze CodeLab)';
$string['mode_select_result'] = 'Porównanie wyników SELECT';
$string['mode_sql_constraints'] = 'Ograniczenia konstrukcji SQL';
$string['modehelp'] = 'Algebra relacji: rozwiązaniem wzorcowym jest wyrażenie lub zapytanie SQL. Normalizacja korzysta tylko z opcji oceniania, np. {"relation": "R(A, B, C)", "fds": "A -> B; B -> C", "ask": ["keys", "nf", "decomposition"]}. Procedura MariaDB: customschemasql to SQL MariaDB, rozwiązanie wzorcowe definiuje procedurę/funkcję, a opcje wymieniają wywołania, np. {"calls": ["SELECT f(1, 2)"], "hiddenCalls": ["CALL p(3)"], "ignoreRowOrder": false}. Uprawnienia (Grants): odpowiedź i wzorzec to instrukcje GRANT i REVOKE dla kont ana i marko, a opcje wymieniają sprawdzenia uruchamiane jako konto, np. {"checks": [{"as": "ana", "sql": "SELECT naslov FROM knjiga"}], "hiddenChecks": []}. Model ER: wzorcem jest JSON er-v1 modelu (Zapisz JSON w edytorze ER filter_dblab); opcje mogą zawierać synonimy, np. {"synonyms": {"ucenik": ["djak", "student"]}}. Każda encja, atrybut, klucz, związek, liczność, uczestnictwo i generalizacja ma taką samą wagę. Testy bazy danych: customschemasql to poprawny schemat, wzorzec pozostaje pusty, a opcje wymieniają uszkodzone warianty jako pełne skrypty SQL, np. {"broken": ["CREATE TABLE ..."]}. Student pisze testy (-- test:, -- expect error, -- check:, -- rows:). Ocena to udział uszkodzonych wariantów wykrytych przez testy przechodzące na poprawnym schemacie. NoSQL: customschemasql może pozostać puste, gdy opcje wskazują zbiór danych z filter_dblab; opcje zawierają model, zbiór danych i — w trybie stanu — sprawdzenia, np. {"model": "document", "dataset": "school_doc", "calls": ["db.students.countDocuments()"], "hiddenCalls": [], "ignoreRowOrder": true}. Wzorzec i odpowiedź to skrypty tego modelu (MongoDB, Redis lub Cypher) uruchamiane na runnerze CodeLab.';
$string['pdosqlitemissing'] = 'Rozszerzenie PHP pdo_sqlite jest zalecane do automatycznego oceniania pytań DBLab po stronie serwera.';
$string['pleaseanswerall'] = 'Odpowiedz na każdą część.';
$string['pleaseenterananswer'] = 'Wpisz zapytanie SQL.';
$string['pluginname'] = 'DBLab SQL';
$string['pluginname_help'] = 'Studenci piszą i testują zapytania SQLite w przeglądarce; Moodle weryfikuje odpowiedź na serwerze.';
$string['pluginnameadding'] = 'Dodawanie pytania DBLab SQL';
$string['pluginnameediting'] = 'Edycja pytania DBLab SQL';
$string['pluginnamesummary'] = 'Automatycznie oceniane pytanie z baz danych SQLite z piaskownicą w przeglądarce i weryfikacją na serwerze.';
$string['privacy:metadata'] = 'Typ pytania DBLab nie przechowuje danych osobowych poza standardowymi podejściami do pytań w Moodle.';
$string['referencesql'] = 'Wzorcowy SQL (tylko na serwerze)';
$string['sqliteversionwarn'] = 'Serwerowy PHP SQLite ({$a}) jest starszy niż 3.39 (dołączony sql.js to 3.54.1); RIGHT/FULL JOIN może działać inaczej w podglądzie niż podczas oceniania na serwerze.';
$string['startersql'] = 'Początkowy SQL';
$string['tb_calls'] = 'Wywołania / testy (po jednym w wierszu)';
$string['tb_fds'] = 'Zależności funkcyjne';
$string['tb_floattolerance'] = 'Tolerancja zmiennoprzecinkowa';
$string['tb_forbiddenkeywords'] = 'Zabronione słowa kluczowe (rozdzielone przecinkami)';
$string['tb_hiddencalls'] = 'Ukryte wywołania / testy (po jednym w wierszu)';
$string['tb_ignoreroworder'] = 'Ignoruj kolejność wierszy';
$string['tb_jsononlyhint'] = 'Skonfiguruj opcje dla tego trybu oceniania bezpośrednio w polu JSON poniżej.';
$string['tb_noreference'] = 'Brak rozwiązania do przetestowania. Wpisz je w polu Rozwiązanie wzorcowe; w tym trybie służy ono jedynie jako przykładowa odpowiedź.';
$string['tb_nosqldataset'] = 'ID zbioru danych NoSQL';
$string['tb_nosqlmodel'] = 'Model NoSQL';
$string['tb_relation'] = 'Schemat relacji';
$string['tb_requiredclauses'] = 'Wymagane klauzule (rozdzielone przecinkami)';
$string['tb_strictcolnames'] = 'Ścisłe nazwy kolumn';
$string['tb_strictroworder'] = 'Ścisła kolejność wierszy';
$string['tb_testgrading'] = 'Przetestuj ocenianie (rozwiązanie wzorcowe)';
$string['tb_testing'] = 'Uruchamianie weryfikacji...';
$string['tb_verificationqueries'] = 'Zapytania SELECT weryfikujące (po jednym w wierszu)';
$string['testbuilder'] = 'Wizualny kreator testów';
