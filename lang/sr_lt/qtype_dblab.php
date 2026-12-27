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
 * Language strings (sr_lt) for qtype_dblab.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['allowinprocess'] = 'Dozvoli ocenjivanje u istom procesu';
$string['allowinprocess_desc'] = 'Uključi samo ako je proc_open zabranjen na serveru i prihvataš izvršavanje učeničkog SQL-a u glavnom PHP procesu.';
$string['answer_decomposition'] = 'Dekompozicija u 3NF, na primer R1(A, B); R2(B, C)';
$string['answer_er_attributes'] = 'Atributi';
$string['answer_er_cardinality'] = 'Kardinalnosti';
$string['answer_er_entities'] = 'Entiteti (i slabi entiteti)';
$string['answer_er_generalizations'] = 'Generalizacije';
$string['answer_er_keys'] = 'Ključevi entiteta';
$string['answer_er_participation'] = 'Obavezno učešće';
$string['answer_er_relationships'] = 'Veze';
$string['answer_keys'] = 'Ključevi kandidati, na primer {A, B}; {C}';
$string['answer_nf'] = 'Najviša normalna forma relacije';
$string['correctansweris'] = 'Referentno rešenje:';
$string['customschemasql'] = 'Sopstvena SQL šema';
$string['dataset'] = 'Ugrađena baza podataka';
$string['envheading'] = 'Serversko SQLite okruženje za ocenjivanje';
$string['envinfo'] = 'PHP pdo_sqlite: {$a->pdostatus} | Ugrađeni sql.js: {$a->sqljsversion} | proc_open dostupan: {$a->procstatus}';
$string['feedback_failed'] = 'Provera nije prošla: {$a}';
$string['feedback_nosql_partial'] = '{$a->passed} od {$a->total} provera daje isti rezultat kao referenca.';
$string['feedback_nosql_wrong'] = 'Rezultat se razlikuje od referentnog.';
$string['feedback_passed'] = 'Sve provere su uspešno prošle.';
$string['gradingconfig'] = 'Opcije ocenjivanja (JSON)';
$string['gradingmode'] = 'Režim ocenjivanja';
$string['gradingunavailable'] = 'Automatsko serversko SQLite ocenjivanje nije dostupno (nedostaje pdo_sqlite ili proc_open). Potrebno je ručno ocenjivanje.';
$string['hiddenseedsql'] = 'Skriveni SQL podaci (protiv hardkodovanja)';
$string['invaliderreference'] = 'Referentni ER model mora biti ispravan er-v1 JSON sa nizom entities.';
$string['invalidgradingconfig'] = 'Opcije ocenjivanja moraju biti ispravan JSON objekat.';
$string['invalidnormalization'] = 'Navedi "relation", na primer R(A, B, C), i "fds", na primer A -> B; B -> C.';
$string['invalidnosqlmodel'] = 'NoSQL opcije ocenjivanja moraju navesti "model" kao "document", "kv" ili "graph".';
$string['missingreferencesql'] = 'Referentno rešenje je obavezno za izabrani režim ocenjivanja.';
$string['mode_db_tests'] = 'Jedinični testovi baze koje piše učenik';
$string['mode_ddl_schema'] = 'DDL struktura šeme';
$string['mode_dml_state'] = 'DML rezultujuće stanje';
$string['mode_er_model'] = 'Konceptualni ER model (poredi se sa modelom nastavnika)';
$string['mode_grants_state'] = 'MariaDB prava vežbovnih naloga (GRANT i REVOKE)';
$string['mode_normalization'] = 'Normalizacija (ključevi, normalna forma, dekompozicija)';
$string['mode_nosql_result'] = 'NoSQL rezultat (dokumenti, ključ–vrednost ili graf; poredi se poslednja naredba)';
$string['mode_nosql_state'] = 'NoSQL stanje (šta skripta ostavlja u bazi, proveravaju skrivene naredbe)';
$string['mode_ra_result'] = 'Relaciona algebra (poređenje rezultata)';
$string['mode_routine_result'] = 'MariaDB funkcija ili procedura (pozivi na CodeLab runner-u)';
$string['mode_select_result'] = 'Poređenje SELECT rezultata';
$string['mode_sql_constraints'] = 'Ograničenja SQL konstrukata';
$string['modehelp'] = 'Relaciona algebra: rešenje je izraz ili SQL upit. Normalizacija koristi samo opcije ocenjivanja, na primer {"relation": "R(A, B, C)", "fds": "A -> B; B -> C", "ask": ["keys", "nf", "decomposition"]} MariaDB rutina: customschemasql je MariaDB SQL, rešenje definiše rutinu, a opcije ocenjivanja navode pozive, na primer {"calls": ["SELECT f(1, 2)"], "hiddenCalls": ["CALL p(3)"], "ignoreRowOrder": false} Prava: odgovor su naredbe GRANT i REVOKE za naloge ana i marko, a takvo je i rešenje; opcije ocenjivanja navode provere koje se izvršavaju kao nalog, na primer {"checks": [{"as": "ana", "sql": "SELECT naslov FROM knjiga"}], "hiddenChecks": []} ER model: rešenje je er-v1 JSON modela (Sačuvaj JSON u ER editoru filtera filter_dblab); opcije mogu da navedu sinonime, na primer {"synonyms": {"ucenik": ["djak", "student"]}}. Svaki entitet, atribut, ključ, veza, kardinalnost, učešće i generalizacija je stavka iste težine. Testovi baze: customschemasql je ispravna šema, referenca ostaje prazna, a opcije ocenjivanja navode pokvarene varijante kao cele SQL skripte, na primer {"broken": ["CREATE TABLE ..."]}. Učenik piše testove (-- test:, -- expect error, -- check:, -- rows:). Poeni su udeo pokvarenih varijanti koje hvata test koji prolazi na ispravnoj šemi. NoSQL: customschemasql može da ostane prazan ako opcije navode skup podataka iz filter_dblab; opcije sadrže model, skup podataka i, za režim stanja, provere, na primer {"model": "document", "dataset": "skola_doc", "calls": ["db.ucenici.countDocuments()"], "hiddenCalls": [], "ignoreRowOrder": true}. Referenca i odgovor su skripte tog modela (MongoDB, Redis ili Cypher) i izvršavaju se na CodeLab runner-u.';
$string['pdosqlitemissing'] = 'PHP ekstenzija pdo_sqlite je preporučena za automatsko serversko ocenjivanje DBLab pitanja.';
$string['pleaseanswerall'] = 'Odgovori na svaki deo.';
$string['pleaseenterananswer'] = 'Unesi SQL upit.';
$string['pluginname'] = 'DBLab SQL';
$string['pluginname_help'] = 'Učenici pišu i testiraju SQLite upite u pregledaču, a Moodle proverava rešenje na serveru.';
$string['pluginnameadding'] = 'Dodavanje DBLab SQL pitanja';
$string['pluginnameediting'] = 'Uređivanje DBLab SQL pitanja';
$string['pluginnamesummary'] = 'Automatski ocenjivano SQLite pitanje sa klijentskom laboratorijom i serverskom proverom.';
$string['privacy:metadata'] = 'Tip pitanja DBLab ne čuva lične podatke van standardnih Moodle pokušaja.';
$string['referencesql'] = 'Referentni SQL (samo na serveru)';
$string['sqliteversionwarn'] = 'Serverski PHP SQLite ({$a}) je stariji od 3.39 (ugrađeni sql.js je 3.54.1); RIGHT/FULL JOIN se mogu razlikovati između pregleda i serverske ocene.';
$string['startersql'] = 'Početni SQL';
$string['tb_calls'] = 'Test pozivi / provere (po jedan u redu)';
$string['tb_fds'] = 'Funkcionalne zavisnosti';
$string['tb_floattolerance'] = 'Tolerancija decimala';
$string['tb_forbiddenkeywords'] = 'Zabranjene ključne reči (odvojene zarezom)';
$string['tb_hiddencalls'] = 'Skriveni pozivi / provere (po jedan u redu)';
$string['tb_ignoreroworder'] = 'Ignoriši redosled redova';
$string['tb_jsononlyhint'] = 'Opcije za ovaj režim ocenjivanja podesite direktno u JSON polju ispod.';
$string['tb_noreference'] = 'Nema rešenja za proveru. Upišite ga u polje za referentno rešenje; u ovom režimu ocenjivanja služi samo kao primer odgovora.';
$string['tb_nosqldataset'] = 'ID NoSQL skupa podataka';
$string['tb_nosqlmodel'] = 'NoSQL model';
$string['tb_relation'] = 'Šema relacije';
$string['tb_requiredclauses'] = 'Obavezne klauzule (odvojene zarezom)';
$string['tb_strictcolnames'] = 'Strogi nazivi kolona';
$string['tb_strictroworder'] = 'Strogi redosled redova';
$string['tb_testgrading'] = 'Testiraj ocenjivanje (referentno rešenje)';
$string['tb_testing'] = 'Pokrećem proveru...';
$string['tb_verificationqueries'] = 'Verifikacioni SELECT upiti (po jedan u redu)';
$string['testbuilder'] = 'Vizuelni kreator testova';
