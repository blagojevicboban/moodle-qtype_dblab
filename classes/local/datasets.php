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
 * Built-in SQLite datasets mirrored from filter_dblab for server-side verification.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_dblab\local;

/**
 * Provides seed SQL for the 6 built-in DBLab SQLite datasets.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class datasets {
    /** @var array<string, string> Built-in dataset SQL scripts. */
    private const SQL = [
        'skola' => 'CREATE TABLE odeljenja (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    naziv TEXT NOT NULL UNIQUE,
    smer TEXT NOT NULL,
    razred INTEGER NOT NULL CHECK (razred BETWEEN 1 AND 4)
);

CREATE TABLE ucenici (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ime TEXT NOT NULL,
    prezime TEXT NOT NULL,
    godiste INTEGER NOT NULL,
    prosek REAL NOT NULL CHECK (prosek BETWEEN 1.0 AND 5.0),
    odeljenje_id INTEGER NOT NULL,
    FOREIGN KEY (odeljenje_id) REFERENCES odeljenja(id)
);

CREATE TABLE predmeti (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    naziv TEXT NOT NULL UNIQUE,
    fond_casova INTEGER NOT NULL CHECK (fond_casova > 0)
);

CREATE TABLE ocene (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ucenik_id INTEGER NOT NULL,
    predmet_id INTEGER NOT NULL,
    ocena INTEGER NOT NULL CHECK (ocena BETWEEN 1 AND 5),
    datum TEXT NOT NULL,
    FOREIGN KEY (ucenik_id) REFERENCES ucenici(id),
    FOREIGN KEY (predmet_id) REFERENCES predmeti(id)
);

INSERT INTO odeljenja (id, naziv, smer, razred) VALUES
    (1, \'III-1\', \'Informacione tehnologije\', 3),
    (2, \'III-2\', \'Elektrotehnicar racunara\', 3),
    (3, \'IV-1\', \'Informacione tehnologije\', 4);

INSERT INTO ucenici (id, ime, prezime, godiste, prosek, odeljenje_id) VALUES
    (1, \'Ana\', \'Jovanovic\', 2009, 4.92, 1),
    (2, \'Marko\', \'Petrovic\', 2009, 4.45, 1),
    (3, \'Jelena\', \'Nikolic\', 2009, 4.78, 1),
    (4, \'Luka\', \'Stojanovic\', 2009, 3.85, 2),
    (5, \'Milica\', \'Ilic\', 2009, 4.60, 2),
    (6, \'Nikola\', \'Djordjevic\', 2008, 4.95, 3),
    (7, \'Sofija\', \'Pavlovic\', 2008, 4.20, 3),
    (8, \'Stefan\', \'Kovacevic\', 2008, 3.55, 3);

INSERT INTO predmeti (id, naziv, fond_casova) VALUES
    (1, \'Baze podataka\', 74),
    (2, \'Programiranje\', 111),
    (3, \'Racunarske mreze\', 74),
    (4, \'Web programiranje\', 74);

INSERT INTO ocene (ucenik_id, predmet_id, ocena, datum) VALUES
    (1, 1, 5, \'2026-10-12\'), (1, 2, 5, \'2026-10-18\'), (1, 4, 5, \'2026-11-02\'),
    (2, 1, 4, \'2026-10-12\'), (2, 2, 5, \'2026-10-18\'), (2, 3, 4, \'2026-11-05\'),
    (3, 1, 5, \'2026-10-12\'), (3, 4, 5, \'2026-11-02\'),
    (4, 1, 3, \'2026-10-15\'), (4, 3, 4, \'2026-11-05\'),
    (5, 1, 5, \'2026-10-15\'), (5, 2, 4, \'2026-10-20\'),
    (6, 1, 5, \'2026-10-10\'), (6, 2, 5, \'2026-10-22\'), (6, 4, 5, \'2026-11-08\'),
    (7, 1, 4, \'2026-10-10\'), (7, 3, 4, \'2026-11-06\'),
    (8, 2, 3, \'2026-10-22\'), (8, 3, 4, \'2026-11-06\');',
        'biblioteka' => 'CREATE TABLE autori (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ime TEXT NOT NULL,
    drzava TEXT NOT NULL
);

CREATE TABLE knjige (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    naslov TEXT NOT NULL,
    autor_id INTEGER NOT NULL,
    godina INTEGER NOT NULL,
    zanr TEXT NOT NULL,
    dostupno INTEGER NOT NULL DEFAULT 1 CHECK (dostupno >= 0),
    FOREIGN KEY (autor_id) REFERENCES autori(id)
);

CREATE TABLE clanovi (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ime TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    datum_upisa TEXT NOT NULL
);

CREATE TABLE pozajmice (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    knjiga_id INTEGER NOT NULL,
    clan_id INTEGER NOT NULL,
    datum_pozajmice TEXT NOT NULL,
    datum_vracanja TEXT,
    FOREIGN KEY (knjiga_id) REFERENCES knjige(id),
    FOREIGN KEY (clan_id) REFERENCES clanovi(id)
);

INSERT INTO autori (id, ime, drzava) VALUES
    (1, \'Ivo Andric\', \'Srbija\'),
    (2, \'Mesa Selimovic\', \'BiH\'),
    (3, \'George Orwell\', \'Velika Britanija\'),
    (4, \'Robert C. Martin\', \'SAD\');

INSERT INTO knjige (id, naslov, autor_id, godina, zanr, dostupno) VALUES
    (1, \'Na Drini cuprija\', 1, 1945, \'Roman\', 3),
    (2, \'Prokleta avlija\', 1, 1954, \'Roman\', 2),
    (3, \'Dervis i smrt\', 2, 1966, \'Roman\', 2),
    (4, \'1984\', 3, 1949, \'Distopija\', 4),
    (5, \'Clean Code\', 4, 2008, \'Informatika\', 5);

INSERT INTO clanovi (id, ime, email, datum_upisa) VALUES
    (1, \'Petar Maric\', \'petar@skola.rs\', \'2025-09-01\'),
    (2, \'Mina Savic\', \'mina@skola.rs\', \'2025-09-10\'),
    (3, \'Uros Todorovic\', \'uros@skola.rs\', \'2026-01-15\');

INSERT INTO pozajmice (knjiga_id, clan_id, datum_pozajmice, datum_vracanja) VALUES
    (1, 1, \'2026-10-01\', \'2026-10-14\'),
    (4, 1, \'2026-11-10\', NULL),
    (5, 2, \'2026-11-12\', NULL),
    (3, 2, \'2026-10-05\', \'2026-10-20\'),
    (5, 3, \'2026-11-18\', NULL);',
        'prodavnica' => 'CREATE TABLE kupci (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ime TEXT NOT NULL,
    grad TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE
);

CREATE TABLE proizvodi (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    naziv TEXT NOT NULL,
    kategorija TEXT NOT NULL,
    cena REAL NOT NULL CHECK (cena > 0),
    zaliha INTEGER NOT NULL DEFAULT 0 CHECK (zaliha >= 0)
);

CREATE TABLE porudzbine (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    kupac_id INTEGER NOT NULL,
    datum TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT \'nova\',
    FOREIGN KEY (kupac_id) REFERENCES kupci(id)
);

CREATE TABLE stavke (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    porudzbina_id INTEGER NOT NULL,
    proizvod_id INTEGER NOT NULL,
    kolicina INTEGER NOT NULL CHECK (kolicina > 0),
    cena_po_komadu REAL NOT NULL,
    FOREIGN KEY (porudzbina_id) REFERENCES porudzbine(id),
    FOREIGN KEY (proizvod_id) REFERENCES proizvodi(id)
);

INSERT INTO kupci (id, ime, grad, email) VALUES
    (1, \'Jovan Simic\', \'Pirot\', \'jovan@mail.rs\'),
    (2, \'Ivana Lazic\', \'Nis\', \'ivana@mail.rs\'),
    (3, \'Dejan Matic\', \'Beograd\', \'dejan@mail.rs\'),
    (4, \'Tamara Ristic\', \'Pirot\', \'tamara@mail.rs\');

INSERT INTO proizvodi (id, naziv, kategorija, cena, zaliha) VALUES
    (1, \'Laptop 15\', \'Racunari\', 78000, 8),
    (2, \'Mehanicka tastatura\', \'Periferije\', 6500, 25),
    (3, \'Bezicni mis\', \'Periferije\', 3200, 40),
    (4, \'Monitor 27 IPS\', \'Monitori\', 29500, 12),
    (5, \'USB-C Hub\', \'Dodaci\', 4100, 30);

INSERT INTO porudzbine (id, kupac_id, datum, status) VALUES
    (1, 1, \'2026-10-05\', \'isporucena\'),
    (2, 2, \'2026-10-11\', \'isporucena\'),
    (3, 1, \'2026-11-03\', \'u_obradi\'),
    (4, 3, \'2026-11-15\', \'nova\');

INSERT INTO stavke (porudzbina_id, proizvod_id, kolicina, cena_po_komadu) VALUES
    (1, 1, 1, 78000), (1, 3, 2, 3200),
    (2, 4, 1, 29500), (2, 2, 1, 6500),
    (3, 5, 3, 4100),
    (4, 2, 2, 6500), (4, 3, 1, 3200);',
        'kompanija' => 'CREATE TABLE sektori (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    naziv TEXT NOT NULL UNIQUE,
    lokacija TEXT NOT NULL
);

CREATE TABLE zaposleni (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ime TEXT NOT NULL,
    pozicija TEXT NOT NULL,
    plata REAL NOT NULL CHECK (plata > 0),
    sektor_id INTEGER NOT NULL,
    menadzer_id INTEGER,
    FOREIGN KEY (sektor_id) REFERENCES sektori(id),
    FOREIGN KEY (menadzer_id) REFERENCES zaposleni(id)
);

CREATE TABLE projekti (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    naziv TEXT NOT NULL,
    budzet REAL NOT NULL,
    sektor_id INTEGER NOT NULL,
    FOREIGN KEY (sektor_id) REFERENCES sektori(id)
);

INSERT INTO sektori (id, naziv, lokacija) VALUES
    (1, \'Razvoj\', \'Beograd\'),
    (2, \'Mreze i infrastruktura\', \'Nis\'),
    (3, \'Podrska\', \'Pirot\');

INSERT INTO zaposleni (id, ime, pozicija, plata, sektor_id, menadzer_id) VALUES
    (1, \'Milan Stankovic\', \'Direktor razvoja\', 240000, 1, NULL),
    (2, \'Jelena Krstic\', \'Senior programer\', 185000, 1, 1),
    (3, \'Filip Popovic\', \'Junior programer\', 115000, 1, 2),
    (4, \'Dragana Vasic\', \'Sef infrastrukture\', 195000, 2, NULL),
    (5, \'Nemanja Ciric\', \'Mrezni inzenjer\', 145000, 2, 4),
    (6, \'Sara Mladenovic\', \'Tehnicka podrska\', 98000, 3, 4);

INSERT INTO projekti (id, naziv, budzet, sektor_id) VALUES
    (1, \'ERP Cloud\', 1200000, 1),
    (2, \'Moodle Lab\', 450000, 1),
    (3, \'Opticka mreza\', 800000, 2);',
        'filmovi' => 'CREATE TABLE reditelji (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ime TEXT NOT NULL,
    drzava TEXT NOT NULL
);

CREATE TABLE filmovi (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    naslov TEXT NOT NULL,
    godina INTEGER NOT NULL,
    zanr TEXT NOT NULL,
    ocena REAL NOT NULL CHECK (ocena BETWEEN 1.0 AND 10.0),
    trajanje_min INTEGER NOT NULL,
    reditelj_id INTEGER NOT NULL,
    FOREIGN KEY (reditelj_id) REFERENCES reditelji(id)
);

INSERT INTO reditelji (id, ime, drzava) VALUES
    (1, \'Christopher Nolan\', \'Velika Britanija\'),
    (2, \'Denis Villeneuve\', \'Kanada\'),
    (3, \'Slobodan Sijan\', \'Srbija\'),
    (4, \'Hayao Miyazaki\', \'Japan\');

INSERT INTO filmovi (naslov, godina, zanr, ocena, trajanje_min, reditelj_id) VALUES
    (\'Inception\', 2010, \'Sci-Fi\', 8.8, 148, 1),
    (\'Interstellar\', 2014, \'Sci-Fi\', 8.7, 169, 1),
    (\'Dune\', 2021, \'Sci-Fi\', 8.0, 155, 2),
    (\'Arrival\', 2016, \'Sci-Fi\', 7.9, 116, 2),
    (\'Ko to tamo peva\', 1980, \'Komedija\', 8.7, 86, 3),
    (\'Maratonci trce pocasni krug\', 1982, \'Komedija\', 8.8, 92, 3),
    (\'Spirited Away\', 2001, \'Animirani\', 8.6, 125, 4);',
        'bolnica' => 'CREATE TABLE lekari (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ime TEXT NOT NULL,
    specijalnost TEXT NOT NULL
);

CREATE TABLE pacijenti (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ime TEXT NOT NULL,
    godiste INTEGER NOT NULL,
    grad TEXT NOT NULL
);

CREATE TABLE pregledi (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    pacijent_id INTEGER NOT NULL,
    lekar_id INTEGER NOT NULL,
    datum TEXT NOT NULL,
    dijagnoza TEXT NOT NULL,
    cena REAL NOT NULL DEFAULT 0,
    FOREIGN KEY (pacijent_id) REFERENCES pacijenti(id),
    FOREIGN KEY (lekar_id) REFERENCES lekari(id)
);

INSERT INTO lekari (id, ime, specijalnost) VALUES
    (1, \'Dr Marija Savic\', \'Kardiologija\'),
    (2, \'Dr Aleksandar Jovic\', \'Pedijatrija\'),
    (3, \'Dr Ivana Kostic\', \'Opsta medicina\');

INSERT INTO pacijenti (id, ime, godiste, grad) VALUES
    (1, \'Branko Zivkovic\', 1975, \'Pirot\'),
    (2, \'Lana Petrovic\', 2015, \'Pirot\'),
    (3, \'Zoran Milic\', 1968, \'Nis\'),
    (4, \'Tijana Djukic\', 1998, \'Beograd\');

INSERT INTO pregledi (pacijent_id, lekar_id, datum, dijagnoza, cena) VALUES
    (1, 1, \'2026-10-08\', \'Kontrola krvnog pritiska\', 3500),
    (2, 2, \'2026-10-14\', \'Sistematski pregled\', 2500),
    (3, 1, \'2026-11-01\', \'EKG kontrola\', 4000),
    (4, 3, \'2026-11-09\', \'Preventivni pregled\', 2000),
    (1, 3, \'2026-11-18\', \'Laboratorijski nalaz\', 1800);',
    ];

    /**
     * Return SQL seed script for a dataset identifier (falls back to skola).
     *
     * @param string $id
     * @return string
     */
    public static function get_sql(string $id): string {
        return self::SQL[$id] ?? self::SQL['skola'];
    }

    /**
     * Return list of available dataset identifiers.
     *
     * @return string[]
     */
    public static function list_ids(): array {
        return array_keys(self::SQL);
    }
}
