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

namespace qtype_dblab;

use qtype_dblab\local\ermodel;
use qtype_dblab\local\verifier;

/**
 * Tests of the comparison of conceptual ER models and of the grading mode er_model.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_dblab\local\ermodel
 * @covers     \qtype_dblab\local\verifier
 */
final class ermodel_test extends \advanced_testcase {
    /**
     * The model of the teacher: a student belongs to a class; a student has a grade in a subject.
     *
     * @return array
     */
    private function teacher(): array {
        return [
            'schema' => 'er-v1',
            'entities' => [
                ['id' => 'o', 'name' => 'Odeljenje', 'attributes' => [['name' => 'id', 'key' => true], ['name' => 'naziv']]],
                ['id' => 'u', 'name' => 'Učenik', 'attributes' => [
                    ['name' => 'jmbg', 'key' => true], ['name' => 'ime'], ['name' => 'telefon', 'multi' => true],
                ]],
                ['id' => 'p', 'name' => 'Predmet', 'attributes' => [['name' => 'sifra', 'key' => true]]],
            ],
            'relationships' => [
                ['id' => 'r1', 'name' => 'pripada', 'ends' => [
                    ['entity' => 'u', 'card' => 'N', 'total' => true], ['entity' => 'o', 'card' => '1'],
                ], 'attributes' => []],
                ['id' => 'r2', 'name' => 'ocena', 'ends' => [
                    ['entity' => 'u', 'card' => 'N'], ['entity' => 'p', 'card' => 'N'],
                ], 'attributes' => [['name' => 'vrednost']]],
            ],
            'generalizations' => [],
        ];
    }

    public function test_names_are_compared_without_case_or_diacritics(): void {
        $this->assertSame(ermodel::name('Učenik'), ermodel::name(' UCENIK '));
        $this->assertSame(ermodel::name('Đak_Ime'), ermodel::name('djak ime'));
        $this->assertSame('ucenik', ermodel::name('Ученик'));
    }

    public function test_the_same_model_has_every_item(): void {
        $result = ermodel::compare($this->teacher(), $this->teacher());
        $this->assertSame($result['total'], $result['matched']);
        $groups = array_keys($result['groups']);
        $this->assertSame(['entities', 'attributes', 'keys', 'relationships', 'cardinality', 'participation'], $groups);
        // 3 entities, 6 attributes, 3 keys, 2 relationships and 1 attribute of a relationship, 2 + 1 totals.
        $this->assertSame([3, 3], $result['groups']['entities']);
        $this->assertSame([6, 6], $result['groups']['attributes']);
        $this->assertSame([3, 3], $result['groups']['relationships']);
    }

    public function test_synonyms_and_missing_parts(): void {
        $student = $this->teacher();
        // The student calls the entity Djak, forgets Predmet, makes the class the N side, and gives no key to Odeljenje.
        $student['entities'][1]['name'] = 'Đak';
        array_pop($student['entities']);
        $student['relationships'][0]['ends'][0]['card'] = '1';
        $student['relationships'][0]['ends'][1]['card'] = 'N';
        $student['relationships'][1]['ends'][1]['entity'] = 'zz';
        $student['entities'][0]['attributes'][0]['key'] = false;
        $without = ermodel::compare($this->teacher(), $student);
        $this->assertSame([1, 3], $without['groups']['entities']);
        $with = ermodel::compare($this->teacher(), $student, ['ucenik' => ['djak']]);
        $this->assertSame([2, 3], $with['groups']['entities']);
        // The key of Odeljenje is missing, the keys of the other entity which exists are right: 1 of 3 (Predmet is gone).
        $this->assertSame([1, 3], $with['groups']['keys']);
        // The first relationship is found but its cardinalities are the other way round.
        $this->assertSame([0, 2], $with['groups']['cardinality']);
        $this->assertSame([1, 1], $with['groups']['participation']);
    }

    public function test_generalization_and_weak_entity(): void {
        $teacher = $this->teacher();
        $teacher['entities'][] = ['id' => 'c', 'name' => 'Cas', 'weak' => true,
            'attributes' => [['name' => 'broj', 'key' => true]]];
        $teacher['generalizations'] = [['parent' => 'u', 'children' => ['p'], 'disjoint' => true, 'total' => true]];
        $same = ermodel::compare($teacher, $teacher);
        $this->assertSame($same['total'], $same['matched']);
        $this->assertSame([2, 2], $same['groups']['generalizations']);
        $student = $teacher;
        $student['entities'][3]['weak'] = false;
        $student['generalizations'][0]['total'] = false;
        $result = ermodel::compare($teacher, $student);
        // The weak entity is not weak; the generalization is found, but its kind differs.
        $this->assertSame([3, 4], $result['groups']['entities']);
        $this->assertSame([1, 2], $result['groups']['generalizations']);
    }

    public function test_grade(): void {
        $this->resetAfterTest();
        $cfg = [
            'gradingmode' => 'er_model',
            'referencesql' => json_encode($this->teacher()),
            'gradingconfig' => '{"synonyms": {"ucenik": ["djak"]}}',
        ];
        $good = $this->teacher();
        $good['entities'][1]['name'] = 'Djak';
        $passed = verifier::grade($cfg, json_encode($good));
        $this->assertTrue($passed['passed'], $passed['message']);
        $this->assertSame(1.0, $passed['fraction']);
        $partial = $good;
        array_pop($partial['entities']);
        $result = verifier::grade($cfg, json_encode($partial));
        $this->assertFalse($result['passed']);
        $this->assertGreaterThan(0.0, $result['fraction']);
        $this->assertLessThan(1.0, $result['fraction']);
        $this->assertFalse($result['details']['parts']['er_entities']);
        $this->assertSame('invalid_model', verifier::grade($cfg, 'not json')['message']);
        $this->assertSame('reference_error', verifier::grade(['referencesql' => '{}'] + $cfg, json_encode($good))['message']);
    }
}
