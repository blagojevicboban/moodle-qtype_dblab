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
 * Strings for component 'qtype_dblab', language 'es'.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Pistas de Lab Tutor';
$string['aihints_desc'] = 'Permitir que los estudiantes pidan pistas progresivas a Lab Tutor en esta pregunta';
$string['aihints_help'] = 'Cuando está activado y la extensión opcional Lab Tutor (local_labtutor) está activa en el sitio, los estudiantes pueden pedir pistas progresivas sin ver la solución.';
$string['allowinprocess'] = 'Permitir evaluación alternativa en el mismo proceso';
$string['allowinprocess_desc'] = 'Actívelo solo si proc_open está deshabilitado en su servidor y acepta ejecutar el SQL del estudiante dentro del proceso PHP web.';
$string['answer_decomposition'] = 'Descomposición en 3FN, por ejemplo R1(A, B); R2(B, C)';
$string['answer_er_attributes'] = 'Atributos';
$string['answer_er_cardinality'] = 'Cardinalidades';
$string['answer_er_entities'] = 'Entidades (y entidades débiles)';
$string['answer_er_generalizations'] = 'Generalizaciones';
$string['answer_er_keys'] = 'Claves de las entidades';
$string['answer_er_participation'] = 'Participación obligatoria';
$string['answer_er_relationships'] = 'Relaciones';
$string['answer_keys'] = 'Claves candidatas, por ejemplo {A, B}; {C}';
$string['answer_nf'] = 'Forma normal más alta de la relación';
$string['correctansweris'] = 'Solución de referencia:';
$string['customschemasql'] = 'SQL de esquema personalizado';
$string['dataset'] = 'Conjunto de datos integrado';
$string['envheading'] = 'Entorno de calificación SQLite del servidor';
$string['envinfo'] = 'PHP pdo_sqlite: {$a->pdostatus} | sql.js incluido: {$a->sqljsversion} | proc_open disponible: {$a->procstatus}';
$string['feedback_clauses_forbidden'] = 'La consulta no debe usar: {$a}.';
$string['feedback_clauses_missing'] = 'La consulta debe usar: {$a}.';
$string['feedback_column_count'] = 'El resultado no tiene el número esperado de columnas.';
$string['feedback_column_names'] = 'Los nombres de las columnas no son los esperados.';
$string['feedback_dbtests_caught'] = 'Sus pruebas detectan {$a->caught} de {$a->total} esquemas erróneos.';
$string['feedback_dbtests_check'] = 'Una prueba tiene "-- rows:" sin "-- check:" delante.';
$string['feedback_dbtests_empty'] = 'No hay pruebas. Una prueba comienza con "-- test: nombre".';
$string['feedback_dbtests_invalid'] = 'Pruebas que fallan en el esquema correcto y no cuentan: {$a}.';
$string['feedback_dbtests_rows'] = 'Las filas tras "-- rows:" deben ser una lista JSON de filas, como [[1, "Ana"]].';
$string['feedback_forbidden'] = 'Esto no está permitido en una respuesta: {$a}.';
$string['feedback_grants_account'] = 'No se puede leer el nombre de la cuenta:';
$string['feedback_grants_columns'] = 'Solo se pueden indicar columnas para una tabla:';
$string['feedback_grants_empty'] = 'Escriba al menos una sentencia GRANT o REVOKE.';
$string['feedback_grants_grantoption'] = 'WITH GRANT OPTION no está permitido:';
$string['feedback_grants_object'] = 'No se puede leer el nombre de la tabla o rutina:';
$string['feedback_grants_privileges'] = 'Uno de los privilegios no se puede usar aquí; indíquelos por su nombre, como SELECT, INSERT:';
$string['feedback_grants_syntax'] = 'Esto no es una sentencia GRANT ni REVOKE:';
$string['feedback_grants_toomany'] = 'La respuesta tiene demasiadas sentencias.';
$string['feedback_hidden'] = 'El resultado es correcto para los datos visibles, pero no para otros datos. Compruebe que la consulta no dependa de los valores mostrados.';
$string['feedback_memory'] = 'La consulta usó demasiada memoria.';
$string['feedback_nosql_partial'] = '{$a->passed} de {$a->total} comprobaciones dan el mismo resultado que la referencia.';
$string['feedback_nosql_wrong'] = 'El resultado difiere de la referencia.';
$string['feedback_partial'] = 'Comprobaciones superadas: {$a->passed} de {$a->total}.';
$string['feedback_passed'] = 'Todas las comprobaciones superadas.';
$string['feedback_routine_constant'] = 'La rutina devuelve el mismo resultado en cada llamada. El resultado debe depender de los argumentos o los datos.';
$string['feedback_row'] = 'La fila {$a} no es la esperada. Compruebe los valores y el orden de las filas.';
$string['feedback_row_count'] = 'El resultado no tiene el número esperado de filas.';
$string['feedback_row_set'] = 'Algunas filas no son las esperadas.';
$string['feedback_setup'] = 'La pregunta no está configurada correctamente, avise a su profesor ({$a}).';
$string['feedback_sql_error'] = 'La base de datos informó de un error: {$a}';
$string['feedback_sql_unknown'] = 'No se pudo ejecutar la respuesta.';
$string['feedback_timeout'] = 'La consulta tardó más de {$a} s y se detuvo.';
$string['gradingconfig'] = 'Opciones de calificación (JSON)';
$string['gradingmode'] = 'Modo de calificación';
$string['gradingunavailable'] = 'La calificación automática de SQLite en el servidor no está disponible (falta pdo_sqlite o proc_open). Se requiere calificación manual.';
$string['hiddenseedsql'] = 'SQL de datos ocultos (anti-hardcode)';
$string['invaliderreference'] = 'El modelo ER de referencia debe ser un JSON er-v1 válido con un vector entities.';
$string['invalidgradingconfig'] = 'Las opciones de calificación deben ser un objeto JSON válido.';
$string['invalidnormalization'] = 'Indique "relation", como R(A, B, C), y "fds", como A -> B; B -> C.';
$string['invalidnosqlmodel'] = 'Las opciones de calificación NoSQL deben especificar "model" como "document", "kv" o "graph".';
$string['missingreferencesql'] = 'Se requiere una solución de referencia para el modo de calificación seleccionado.';
$string['mode_db_tests'] = 'Pruebas unitarias de base de datos escritas por el estudiante';
$string['mode_ddl_schema'] = 'Estructura de esquema DDL';
$string['mode_dml_state'] = 'Estado resultante DML';
$string['mode_er_model'] = 'Modelo ER conceptual (comparado con el modelo del profesor)';
$string['mode_grants_state'] = 'Permisos MariaDB de cuentas de práctica (GRANT y REVOKE)';
$string['mode_normalization'] = 'Normalización (claves, forma normal, descomposición)';
$string['mode_nosql_result'] = 'Resultado NoSQL (documentos, clave-valor o grafo; se compara la última sentencia)';
$string['mode_nosql_state'] = 'Estado NoSQL (lo que el script deja en la base de datos, verificado con comandos ocultos)';
$string['mode_ra_result'] = 'Álgebra relacional (comparación de resultados)';
$string['mode_routine_result'] = 'Función o procedimiento MariaDB (llamadas en el runner CodeLab)';
$string['mode_select_result'] = 'Comparación de resultados SELECT';
$string['mode_sql_constraints'] = 'Restricciones de construcciones SQL';
$string['modehelp'] = 'Álgebra relacional: la referencia es una expresión o consulta SQL. Normalización usa solo las opciones de calificación, como {"relation": "R(A, B, C)", "fds": "A -> B; B -> C", "ask": ["keys", "nf", "decomposition"]}. Rutina MariaDB: customschemasql es SQL de MariaDB, la referencia define la rutina y las opciones listan las llamadas, como {"calls": ["SELECT f(1, 2)"], "hiddenCalls": ["CALL p(3)"], "ignoreRowOrder": false}. Permisos (Grants): respuesta y referencia son sentencias GRANT y REVOKE para las cuentas ana y marko, y las opciones listan comprobaciones ejecutadas como una cuenta, como {"checks": [{"as": "ana", "sql": "SELECT naslov FROM knjiga"}], "hiddenChecks": []}. Modelo ER: la referencia es el JSON er-v1 del modelo (Guardar JSON en el editor ER de filter_dblab); las opciones pueden listar sinónimos, como {"synonyms": {"ucenik": ["djak", "student"]}}. Cada entidad, atributo, clave, relación, cardinalidad, participación y generalización tiene el mismo peso. Pruebas de base de datos: customschemasql es el esquema correcto, la referencia queda vacía y las opciones listan variantes erróneas como scripts SQL completos, como {"broken": ["CREATE TABLE ..."]}. El estudiante escribe pruebas (-- test:, -- expect error, -- check:, -- rows:). La nota es la proporción de variantes erróneas detectadas por pruebas que pasan en el esquema correcto. NoSQL: customschemasql puede quedar vacío cuando las opciones indican un dataset de filter_dblab; las opciones contienen modelo, dataset y, en modo estado, las comprobaciones, como {"model": "document", "dataset": "school_doc", "calls": ["db.students.countDocuments()"], "hiddenCalls": [], "ignoreRowOrder": true}. La referencia y la respuesta son scripts de ese modelo (MongoDB, Redis o Cypher) y se ejecutan en el runner CodeLab.';
$string['pdosqlitemissing'] = 'Se recomienda la extensión PHP pdo_sqlite para la calificación automática en servidor de preguntas DBLab.';
$string['pleaseanswerall'] = 'Por favor, responda a cada parte.';
$string['pleaseenterananswer'] = 'Por favor, introduzca una consulta SQL.';
$string['pluginname'] = 'DBLab SQL';
$string['pluginname_help'] = 'Los estudiantes escriben y prueban consultas SQLite en el navegador; Moodle verifica la respuesta en el servidor.';
$string['pluginnameadding'] = 'Añadir una pregunta DBLab SQL';
$string['pluginnameediting'] = 'Editar una pregunta DBLab SQL';
$string['pluginnamesummary'] = 'Pregunta de base de datos SQLite autocalificada con entorno local en navegador y verificación en servidor.';
$string['privacy:metadata'] = 'El tipo de pregunta DBLab no almacena datos personales fuera de los intentos de preguntas estándar de Moodle.';
$string['referencesql'] = 'SQL de referencia (solo servidor)';
$string['sqliteversionwarn'] = 'El SQLite de PHP en el servidor ({$a}) es anterior a 3.39 (sql.js incluido es 3.54.1); RIGHT/FULL JOIN puede comportarse de forma distinta entre la vista previa y la calificación del servidor.';
$string['startersql'] = 'SQL inicial';
$string['tb_calls'] = 'Llamadas / comprobaciones de prueba (una por línea)';
$string['tb_fds'] = 'Dependencias funcionales';
$string['tb_floattolerance'] = 'Tolerancia de coma flotante';
$string['tb_forbiddenkeywords'] = 'Palabras clave prohibidas (separadas por comas)';
$string['tb_hiddencalls'] = 'Llamadas / comprobaciones ocultas (una por línea)';
$string['tb_ignoreroworder'] = 'Ignorar orden de filas';
$string['tb_jsononlyhint'] = 'Configure las opciones de este modo de calificación directamente en el cuadro JSON de abajo.';
$string['tb_noreference'] = 'No hay solución para probar. Escriba una en el campo Solución de referencia; en este modo solo se usa como respuesta de ejemplo.';
$string['tb_nosqldataset'] = 'ID del dataset NoSQL';
$string['tb_nosqlmodel'] = 'Modelo NoSQL';
$string['tb_relation'] = 'Esquema de relación';
$string['tb_requiredclauses'] = 'Cláusulas obligatorias (separadas por comas)';
$string['tb_strictcolnames'] = 'Nombres de columna estrictos';
$string['tb_strictroworder'] = 'Orden de filas estricto';
$string['tb_testgrading'] = 'Probar calificación (solución de referencia)';
$string['tb_testing'] = 'Ejecutando verificación...';
$string['tb_verificationqueries'] = 'Consultas SELECT de verificación (una por línea)';
$string['testbuilder'] = 'Constructor visual de pruebas';
