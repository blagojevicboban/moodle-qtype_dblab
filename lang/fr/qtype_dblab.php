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
 * Strings for component 'qtype_dblab', language 'fr'.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Indices Lab Tutor';
$string['aihints_desc'] = 'Autoriser les étudiants à demander des indices progressifs à Lab Tutor sur cette question';
$string['aihints_help'] = 'Lorsque cette option est activée et que le plugin facultatif Lab Tutor (local_labtutor) est actif sur le site, les étudiants peuvent demander des indices progressifs sans voir la solution.';
$string['allowinprocess'] = 'Autoriser le repli d\'évaluation dans le même processus';
$string['allowinprocess_desc'] = 'Activez uniquement si proc_open est désactivé sur votre hébergeur et que vous acceptez d\'exécuter le SQL des étudiants dans le processus PHP web.';
$string['answer_decomposition'] = 'Décomposition en 3FN, par ex. R1(A, B); R2(B, C)';
$string['answer_er_attributes'] = 'Attributs';
$string['answer_er_cardinality'] = 'Cardinalités';
$string['answer_er_entities'] = 'Entités (et entités faibles)';
$string['answer_er_generalizations'] = 'Généralisations';
$string['answer_er_keys'] = 'Clés des entités';
$string['answer_er_participation'] = 'Participation obligatoire';
$string['answer_er_relationships'] = 'Associations';
$string['answer_keys'] = 'Clés candidates, par ex. {A, B}; {C}';
$string['answer_nf'] = 'Forme normale la plus élevée de la relation';
$string['correctansweris'] = 'Solution de référence :';
$string['customschemasql'] = 'SQL de schéma personnalisé';
$string['dataset'] = 'Jeu de données intégré';
$string['envheading'] = 'Environnement d\'évaluation SQLite serveur';
$string['envinfo'] = 'PHP pdo_sqlite : {$a->pdostatus} | sql.js intégré : {$a->sqljsversion} | proc_open disponible : {$a->procstatus}';
$string['feedback_clauses_forbidden'] = 'La requête ne doit pas utiliser : {$a}.';
$string['feedback_clauses_missing'] = 'La requête doit utiliser : {$a}.';
$string['feedback_column_count'] = 'Le résultat ne comporte pas le nombre de colonnes attendu.';
$string['feedback_column_names'] = 'Les noms des colonnes ne correspondent pas à ceux attendus.';
$string['feedback_dbtests_caught'] = 'Vos tests détectent {$a->caught} sur {$a->total} schémas erronés.';
$string['feedback_dbtests_check'] = 'Un test contient "-- rows:" sans "-- check:" devant.';
$string['feedback_dbtests_empty'] = 'Il n\'y a aucun test. Un test commence par "-- test: nom".';
$string['feedback_dbtests_invalid'] = 'Tests qui échouent sur le schéma correct et ne comptent pas : {$a}.';
$string['feedback_dbtests_rows'] = 'Les lignes après "-- rows:" doivent être une liste JSON de lignes, par ex. [[1, "Ana"]].';
$string['feedback_forbidden'] = 'Ceci n\'est pas autorisé dans une réponse : {$a}.';
$string['feedback_grants_account'] = 'Impossible de lire le nom du compte :';
$string['feedback_grants_columns'] = 'Des colonnes ne peuvent être listées que pour une table :';
$string['feedback_grants_empty'] = 'Écrivez au moins une instruction GRANT ou REVOKE.';
$string['feedback_grants_grantoption'] = 'WITH GRANT OPTION n\'est pas autorisé :';
$string['feedback_grants_object'] = 'Impossible de lire le nom de la table ou de la routine :';
$string['feedback_grants_privileges'] = 'Un des privilèges ne peut pas être utilisé ici ; listez-les par nom, par ex. SELECT, INSERT :';
$string['feedback_grants_syntax'] = 'Ceci n\'est pas une instruction GRANT ou REVOKE :';
$string['feedback_grants_toomany'] = 'La réponse contient trop d\'instructions.';
$string['feedback_hidden'] = 'Le résultat est juste pour les données visibles, mais pas pour d\'autres données. Vérifiez que la requête ne dépend pas des valeurs affichées.';
$string['feedback_memory'] = 'La requête a utilisé trop de mémoire.';
$string['feedback_nosql_partial'] = '{$a->passed} sur {$a->total} vérifications donnent le même résultat que la référence.';
$string['feedback_nosql_wrong'] = 'Le résultat diffère de la référence.';
$string['feedback_partial'] = 'Vérifications réussies : {$a->passed} sur {$a->total}.';
$string['feedback_passed'] = 'Toutes les vérifications ont réussi.';
$string['feedback_routine_constant'] = 'La routine renvoie le même résultat à chaque appel. Le résultat doit dépendre des arguments ou des données.';
$string['feedback_row'] = 'La ligne {$a} ne correspond pas à celle attendue. Vérifiez les valeurs et l\'ordre des lignes.';
$string['feedback_row_count'] = 'Le résultat ne comporte pas le nombre de lignes attendu.';
$string['feedback_row_set'] = 'Certaines lignes ne correspondent pas à celles attendues.';
$string['feedback_setup'] = 'La question n\'est pas configurée correctement, prévenez votre enseignant ({$a}).';
$string['feedback_sql_error'] = 'La base de données a signalé une erreur : {$a}';
$string['feedback_sql_unknown'] = 'La réponse n\'a pas pu être exécutée.';
$string['feedback_timeout'] = 'La requête a duré plus de {$a} s et a été arrêtée.';
$string['gradingconfig'] = 'Options d\'évaluation (JSON)';
$string['gradingmode'] = 'Mode d\'évaluation';
$string['gradingunavailable'] = 'L\'évaluation automatique SQLite côté serveur est indisponible (pdo_sqlite ou proc_open manquant). Une évaluation manuelle est requise.';
$string['hiddenseedsql'] = 'SQL d\'amorçage caché (anti-codage en dur)';
$string['invaliderreference'] = 'Le modèle ER de référence doit être un JSON er-v1 valide contenant un tableau entities.';
$string['invalidgradingconfig'] = 'Les options d\'évaluation doivent être un objet JSON valide.';
$string['invalidnormalization'] = 'Indiquez "relation", par ex. R(A, B, C), et "fds", par ex. A -> B; B -> C.';
$string['invalidnosqlmodel'] = 'Les options d\'évaluation NoSQL doivent spécifier "model" comme "document", "kv" ou "graph".';
$string['missingreferencesql'] = 'Une solution de référence est requise pour le mode d\'évaluation sélectionné.';
$string['mode_db_tests'] = 'Tests unitaires de base de données écrits par l\'étudiant';
$string['mode_ddl_schema'] = 'Structure de schéma DDL';
$string['mode_dml_state'] = 'État résultant DML';
$string['mode_er_model'] = 'Modèle ER conceptuel (comparé au modèle de l\'enseignant)';
$string['mode_grants_state'] = 'Privilèges MariaDB des comptes d\'exercice (GRANT et REVOKE)';
$string['mode_normalization'] = 'Normalisation (clés, forme normale, décomposition)';
$string['mode_nosql_result'] = 'Résultat NoSQL (documents, clé-valeur ou graphe ; la dernière instruction est comparée)';
$string['mode_nosql_state'] = 'État NoSQL (ce que le script laisse en base, vérifié par des commandes cachées)';
$string['mode_ra_result'] = 'Algèbre relationnelle (comparaison de résultats)';
$string['mode_routine_result'] = 'Fonction ou procédure MariaDB (appels sur le runner CodeLab)';
$string['mode_select_result'] = 'Comparaison de résultats SELECT';
$string['mode_sql_constraints'] = 'Contraintes de constructions SQL';
$string['modehelp'] = 'Algèbre relationnelle : la référence est une expression ou une requête SQL. Normalisation utilise uniquement les options d\'évaluation, ex. {"relation": "R(A, B, C)", "fds": "A -> B; B -> C", "ask": ["keys", "nf", "decomposition"]}. Routine MariaDB : customschemasql est du SQL MariaDB, la référence définit la routine et les options listent les appels, ex. {"calls": ["SELECT f(1, 2)"], "hiddenCalls": ["CALL p(3)"], "ignoreRowOrder": false}. Privilèges (Grants) : réponse et référence sont des instructions GRANT/REVOKE pour les comptes ana et marko, et les options listent les vérifications exécutées sous un compte, ex. {"checks": [{"as": "ana", "sql": "SELECT naslov FROM knjiga"}], "hiddenChecks": []}. Modèle ER : la référence est le JSON er-v1 du modèle (Enregistrer JSON dans l\'éditeur ER de filter_dblab) ; les options peuvent indiquer des synonymes, ex. {"synonyms": {"ucenik": ["djak", "student"]}}. Chaque entité, attribut, clé, association, cardinalité, participation et généralisation a le même poids. Tests de base de données : customschemasql est le schéma correct, la référence reste vide et les options listent les variantes erronées en scripts SQL complets, ex. {"broken": ["CREATE TABLE ..."]}. L\'étudiant écrit des tests (-- test:, -- expect error, -- check:, -- rows:). La note est la part de variantes erronées détectées par un test qui réussit sur le schéma correct. NoSQL : customschemasql peut rester vide si les options nomment un jeu de données de filter_dblab ; les options contiennent le modèle, le jeu de données et, en mode état, les vérifications, ex. {"model": "document", "dataset": "school_doc", "calls": ["db.students.countDocuments()"], "hiddenCalls": [], "ignoreRowOrder": true}. La référence et la réponse sont des scripts de ce modèle (MongoDB, Redis ou Cypher) exécutés sur le runner CodeLab.';
$string['pdosqlitemissing'] = 'L\'extension PHP pdo_sqlite est recommandée pour l\'évaluation automatique côté serveur des questions DBLab.';
$string['pleaseanswerall'] = 'Veuillez répondre à chaque partie.';
$string['pleaseenterananswer'] = 'Veuillez saisir une requête SQL.';
$string['pluginname'] = 'DBLab SQL';
$string['pluginname_help'] = 'Les étudiants écrivent et testent des requêtes SQLite dans le navigateur ; Moodle vérifie la réponse sur le serveur.';
$string['pluginnameadding'] = 'Ajout d\'une question DBLab SQL';
$string['pluginnameediting'] = 'Modification d\'une question DBLab SQL';
$string['pluginnamesummary'] = 'Question de base de données SQLite auto-notée avec bac à sable côté client et vérification côté serveur.';
$string['privacy:metadata'] = 'Le type de question DBLab ne stocke aucune donnée personnelle en dehors des tentatives de questions standard de Moodle.';
$string['referencesql'] = 'SQL de référence (serveur uniquement)';
$string['sqliteversionwarn'] = 'Le SQLite PHP du serveur ({$a}) est antérieur à 3.39 (sql.js intégré est en 3.54.1) ; RIGHT/FULL JOIN peut se comporter différemment entre l\'aperçu et la notation serveur.';
$string['startersql'] = 'SQL de départ';
$string['tb_calls'] = 'Appels / vérifications de test (un par ligne)';
$string['tb_fds'] = 'Dépendances fonctionnelles';
$string['tb_floattolerance'] = 'Tolérance virgule flottante';
$string['tb_forbiddenkeywords'] = 'Mots-clés interdits (séparés par des virgules)';
$string['tb_hiddencalls'] = 'Appels / vérifications cachés (un par ligne)';
$string['tb_ignoreroworder'] = 'Ignorer l\'ordre des lignes';
$string['tb_jsononlyhint'] = 'Configurez les options de ce mode d\'évaluation directement dans la zone JSON ci-dessous.';
$string['tb_noreference'] = 'Il n\'y a aucune solution à tester. Écrivez-en une dans le champ Solution de référence ; elle sert uniquement d\'exemple de réponse dans ce mode.';
$string['tb_nosqldataset'] = 'ID du jeu de données NoSQL';
$string['tb_nosqlmodel'] = 'Modèle NoSQL';
$string['tb_relation'] = 'Schéma de relation';
$string['tb_requiredclauses'] = 'Clauses requises (séparées par des virgules)';
$string['tb_strictcolnames'] = 'Noms de colonnes stricts';
$string['tb_strictroworder'] = 'Ordre des lignes strict';
$string['tb_testgrading'] = 'Tester l\'évaluation (solution de référence)';
$string['tb_testing'] = 'Vérification en cours...';
$string['tb_verificationqueries'] = 'Requêtes SELECT de vérification (une par ligne)';
$string['testbuilder'] = 'Constructeur visuel de tests';
