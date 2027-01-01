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
 * Strings for component 'qtype_dblab', language 'pt'.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Dicas do Lab Tutor';
$string['aihints_desc'] = 'Permitir que os estudantes peçam dicas progressivas ao Lab Tutor nesta questão';
$string['aihints_help'] = 'Quando ativado e o plugin opcional Lab Tutor (local_labtutor) estiver ativo no site, os estudantes podem pedir dicas progressivas sem ver a solução.';
$string['allowinprocess'] = 'Permitir fallback de avaliação no mesmo processo';
$string['allowinprocess_desc'] = 'Ative apenas se proc_open estiver desativado no servidor e você aceitar executar o SQL do estudante dentro do processo PHP da web.';
$string['answer_decomposition'] = 'Decomposição em 3FN, como R1(A, B); R2(B, C)';
$string['answer_er_attributes'] = 'Atributos';
$string['answer_er_cardinality'] = 'Cardinalidades';
$string['answer_er_entities'] = 'Entidades (e entidades fracas)';
$string['answer_er_generalizations'] = 'Generalizações';
$string['answer_er_keys'] = 'Chaves das entidades';
$string['answer_er_participation'] = 'Participação obrigatória';
$string['answer_er_relationships'] = 'Relacionamentos';
$string['answer_keys'] = 'Chaves candidatas, como {A, B}; {C}';
$string['answer_nf'] = 'Maior forma normal da relação';
$string['correctansweris'] = 'Solução de referência:';
$string['customschemasql'] = 'SQL de esquema personalizado';
$string['dataset'] = 'Conjunto de dados integrado';
$string['envheading'] = 'Ambiente de avaliação SQLite do servidor';
$string['envinfo'] = 'PHP pdo_sqlite: {$a->pdostatus} | sql.js incluído: {$a->sqljsversion} | proc_open disponível: {$a->procstatus}';
$string['feedback_clauses_forbidden'] = 'A consulta não deve usar: {$a}.';
$string['feedback_clauses_missing'] = 'A consulta deve usar: {$a}.';
$string['feedback_column_count'] = 'O resultado não tem o número esperado de colunas.';
$string['feedback_column_names'] = 'Os nomes das colunas não são os esperados.';
$string['feedback_dbtests_caught'] = 'Seus testes detectam {$a->caught} de {$a->total} esquemas incorretos.';
$string['feedback_dbtests_check'] = 'Um teste tem "-- rows:" sem "-- check:" antes.';
$string['feedback_dbtests_empty'] = 'Não há testes. Um teste começa com "-- test: nome".';
$string['feedback_dbtests_invalid'] = 'Testes que falham no esquema correto e não contam: {$a}.';
$string['feedback_dbtests_rows'] = 'As linhas após "-- rows:" devem ser uma lista JSON de linhas, como [[1, "Ana"]].';
$string['feedback_forbidden'] = 'Isto não é permitido em uma resposta: {$a}.';
$string['feedback_grants_account'] = 'Não foi possível ler o nome da conta:';
$string['feedback_grants_columns'] = 'Colunas só podem ser listadas para uma tabela:';
$string['feedback_grants_empty'] = 'Escreva pelo menos uma instrução GRANT ou REVOKE.';
$string['feedback_grants_grantoption'] = 'WITH GRANT OPTION não é permitido:';
$string['feedback_grants_object'] = 'Não foi possível ler o nome da tabela ou rotina:';
$string['feedback_grants_privileges'] = 'Um dos privilégios não pode ser usado aqui; liste-os pelo nome, como SELECT, INSERT:';
$string['feedback_grants_syntax'] = 'Isto não é uma instrução GRANT ou REVOKE:';
$string['feedback_grants_toomany'] = 'A resposta tem instruções demais.';
$string['feedback_hidden'] = 'O resultado está certo para os dados visíveis, mas não para outros dados. Verifique se a consulta não depende dos valores exibidos.';
$string['feedback_memory'] = 'A consulta usou memória demais.';
$string['feedback_nosql_partial'] = '{$a->passed} de {$a->total} verificações dão o mesmo resultado que a referência.';
$string['feedback_nosql_wrong'] = 'O resultado difere da referência.';
$string['feedback_partial'] = 'Verificações aprovadas: {$a->passed} de {$a->total}.';
$string['feedback_passed'] = 'Todas as verificações foram aprovadas.';
$string['feedback_routine_constant'] = 'A rotina retorna o mesmo resultado em toda chamada. O resultado deve depender dos argumentos ou dos dados.';
$string['feedback_row'] = 'A linha {$a} não é a esperada. Verifique os valores e a ordem das linhas.';
$string['feedback_row_count'] = 'O resultado não tem o número esperado de linhas.';
$string['feedback_row_set'] = 'Algumas linhas não são as esperadas.';
$string['feedback_setup'] = 'A questão não está configurada corretamente, avise seu professor ({$a}).';
$string['feedback_sql_error'] = 'O banco de dados relatou um erro: {$a}';
$string['feedback_sql_unknown'] = 'Não foi possível executar a resposta.';
$string['feedback_timeout'] = 'A consulta durou mais de {$a} s e foi interrompida.';
$string['gradingconfig'] = 'Opções de avaliação (JSON)';
$string['gradingmode'] = 'Modo de avaliação';
$string['gradingunavailable'] = 'A avaliação automática de SQLite no servidor não está disponível (pdo_sqlite ou proc_open ausente). É necessária avaliação manual.';
$string['hiddenseedsql'] = 'SQL de carga oculta (anti-hardcode)';
$string['invaliderreference'] = 'O modelo ER de referência deve ser um JSON er-v1 válido com um array entities.';
$string['invalidgradingconfig'] = 'As opções de avaliação devem ser um objeto JSON válido.';
$string['invalidnormalization'] = 'Informe "relation", como R(A, B, C), e "fds", como A -> B; B -> C.';
$string['invalidnosqlmodel'] = 'As opções de avaliação NoSQL devem especificar "model" como "document", "kv" ou "graph".';
$string['missingreferencesql'] = 'A solução de referência é obrigatória para o modo de avaliação selecionado.';
$string['mode_db_tests'] = 'Testes unitários de banco de dados escritos pelo estudante';
$string['mode_ddl_schema'] = 'Estrutura de esquema DDL';
$string['mode_dml_state'] = 'Estado resultante DML';
$string['mode_er_model'] = 'Modelo ER conceitual (comparado ao modelo do professor)';
$string['mode_grants_state'] = 'Permissões MariaDB de contas de prática (GRANT e REVOKE)';
$string['mode_normalization'] = 'Normalização (chaves, forma normal, decomposição)';
$string['mode_nosql_result'] = 'Resultado NoSQL (documentos, chave-valor ou grafo; a última instrução é comparada)';
$string['mode_nosql_state'] = 'Estado NoSQL (o que o script deixa no banco, verificado por comandos ocultos)';
$string['mode_ra_result'] = 'Álgebra relacional (comparação de resultados)';
$string['mode_routine_result'] = 'Função ou procedimento MariaDB (chamadas no runner CodeLab)';
$string['mode_select_result'] = 'Comparação de resultados SELECT';
$string['mode_sql_constraints'] = 'Restrições de construções SQL';
$string['modehelp'] = 'Álgebra relacional: a referência é uma expressão ou consulta SQL. Normalização usa apenas as opções de avaliação, como {"relation": "R(A, B, C)", "fds": "A -> B; B -> C", "ask": ["keys", "nf", "decomposition"]}. Rotina MariaDB: customschemasql é SQL MariaDB, a referência define a rotina e as opções listam as chamadas, como {"calls": ["SELECT f(1, 2)"], "hiddenCalls": ["CALL p(3)"], "ignoreRowOrder": false}. Permissões (Grants): resposta e referência são instruções GRANT e REVOKE para as contas ana e marko, e as opções listam verificações executadas como uma conta, como {"checks": [{"as": "ana", "sql": "SELECT naslov FROM knjiga"}], "hiddenChecks": []}. Modelo ER: a referência é o JSON er-v1 do modelo (Salvar JSON no editor ER do filter_dblab); as opções podem listar sinônimos, como {"synonyms": {"ucenik": ["djak", "student"]}}. Cada entidade, atributo, chave, relacionamento, cardinalidade, participação e generalização tem o mesmo peso. Testes de banco de dados: customschemasql é o esquema correto, a referência fica vazia e as opções listam variantes quebradas como scripts SQL completos, como {"broken": ["CREATE TABLE ..."]}. O estudante escreve testes (-- test:, -- expect error, -- check:, -- rows:). A nota é a proporção de variantes quebradas detectadas por testes que passam no esquema correto. NoSQL: customschemasql pode ficar vazio quando as opções nomeiam um dataset do filter_dblab; as opções contêm modelo, dataset e, no modo estado, as verificações, como {"model": "document", "dataset": "school_doc", "calls": ["db.students.countDocuments()"], "hiddenCalls": [], "ignoreRowOrder": true}. A referência e a resposta são scripts desse modelo (MongoDB, Redis ou Cypher) executados no runner CodeLab.';
$string['pdosqlitemissing'] = 'A extensão PHP pdo_sqlite é recomendada para avaliação automática no servidor de questões DBLab.';
$string['pleaseanswerall'] = 'Por favor, responda a todas as partes.';
$string['pleaseenterananswer'] = 'Por favor, digite uma consulta SQL.';
$string['pluginname'] = 'DBLab SQL';
$string['pluginname_help'] = 'Os estudantes escrevem e testam consultas SQLite no navegador; o Moodle verifica a resposta no servidor.';
$string['pluginnameadding'] = 'Adicionando uma questão DBLab SQL';
$string['pluginnameediting'] = 'Editando uma questão DBLab SQL';
$string['pluginnamesummary'] = 'Questão de banco de dados SQLite com avaliação automática, sandbox no navegador e verificação no servidor.';
$string['privacy:metadata'] = 'O tipo de questão DBLab não armazena dados pessoais fora das tentativas padrão de questões do Moodle.';
$string['referencesql'] = 'SQL de referência (somente servidor)';
$string['sqliteversionwarn'] = 'O SQLite do PHP no servidor ({$a}) é anterior à 3.39 (o sql.js incluído é 3.54.1); RIGHT/FULL JOIN pode se comportar de forma diferente entre a pré-visualização e a avaliação no servidor.';
$string['startersql'] = 'SQL inicial';
$string['tb_calls'] = 'Chamadas / verificações de teste (uma por linha)';
$string['tb_fds'] = 'Dependências funcionais';
$string['tb_floattolerance'] = 'Tolerância de ponto flutuante';
$string['tb_forbiddenkeywords'] = 'Palavras-chave proibidas (separadas por vírgulas)';
$string['tb_hiddencalls'] = 'Chamadas / verificações ocultas (uma por linha)';
$string['tb_ignoreroworder'] = 'Ignorar ordem das linhas';
$string['tb_jsononlyhint'] = 'Configure as opções deste modo de avaliação diretamente no campo JSON abaixo.';
$string['tb_noreference'] = 'Não há solução para testar. Escreva uma no campo Solução de referência; neste modo ela é usada apenas como resposta de exemplo.';
$string['tb_nosqldataset'] = 'ID do dataset NoSQL';
$string['tb_nosqlmodel'] = 'Modelo NoSQL';
$string['tb_relation'] = 'Esquema da relação';
$string['tb_requiredclauses'] = 'Cláusulas obrigatórias (separadas por vírgulas)';
$string['tb_strictcolnames'] = 'Nomes de colunas estritos';
$string['tb_strictroworder'] = 'Ordem das linhas estrita';
$string['tb_testgrading'] = 'Testar avaliação (solução de referência)';
$string['tb_testing'] = 'Executando verificação...';
$string['tb_verificationqueries'] = 'Consultas SELECT de verificação (uma por linha)';
$string['testbuilder'] = 'Construtor visual de testes';
