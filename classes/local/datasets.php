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
    /** @var array<string, string> English dataset id => the Serbian one it is generated from. */
    private const ENGLISH = [
        'school' => 'skola', 'library' => 'biblioteka', 'store' => 'prodavnica', 'company' => 'kompanija',
        'movies' => 'filmovi', 'hospital' => 'bolnica',
    ];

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
        // Generated by devtools/gen-dblab-en.mjs: begin.
        'school' => 'CREATE TABLE classes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    major TEXT NOT NULL,
    year_level INTEGER NOT NULL CHECK (year_level BETWEEN 1 AND 4)
);

CREATE TABLE students (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    first_name TEXT NOT NULL,
    last_name TEXT NOT NULL,
    birth_year INTEGER NOT NULL,
    avg_grade REAL NOT NULL CHECK (avg_grade BETWEEN 1.0 AND 5.0),
    class_id INTEGER NOT NULL,
    FOREIGN KEY (class_id) REFERENCES classes(id)
);

CREATE TABLE subjects (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    hours INTEGER NOT NULL CHECK (hours > 0)
);

CREATE TABLE grades (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    student_id INTEGER NOT NULL,
    subject_id INTEGER NOT NULL,
    grade INTEGER NOT NULL CHECK (grade BETWEEN 1 AND 5),
    grade_date TEXT NOT NULL,
    FOREIGN KEY (student_id) REFERENCES students(id),
    FOREIGN KEY (subject_id) REFERENCES subjects(id)
);

INSERT INTO classes (id, name, major, year_level) VALUES
    (1, \'III-1\', \'Information Technology\', 3),
    (2, \'III-2\', \'Computer Engineering\', 3),
    (3, \'IV-1\', \'Information Technology\', 4);

INSERT INTO students (id, first_name, last_name, birth_year, avg_grade, class_id) VALUES
    (1, \'Anna\', \'Johnson\', 2009, 4.92, 1),
    (2, \'Mark\', \'Peterson\', 2009, 4.45, 1),
    (3, \'Helen\', \'Clark\', 2009, 4.78, 1),
    (4, \'Luke\', \'Thompson\', 2009, 3.85, 2),
    (5, \'Emily\', \'Miller\', 2009, 4.60, 2),
    (6, \'Nicholas\', \'Richardson\', 2008, 4.95, 3),
    (7, \'Sophie\', \'Wilson\', 2008, 4.20, 3),
    (8, \'Steven\', \'Anderson\', 2008, 3.55, 3);

INSERT INTO subjects (id, name, hours) VALUES
    (1, \'Databases\', 74),
    (2, \'Programming\', 111),
    (3, \'Computer Networks\', 74),
    (4, \'Web Programming\', 74);

INSERT INTO grades (student_id, subject_id, grade, grade_date) VALUES
    (1, 1, 5, \'2026-10-12\'), (1, 2, 5, \'2026-10-18\'), (1, 4, 5, \'2026-11-02\'),
    (2, 1, 4, \'2026-10-12\'), (2, 2, 5, \'2026-10-18\'), (2, 3, 4, \'2026-11-05\'),
    (3, 1, 5, \'2026-10-12\'), (3, 4, 5, \'2026-11-02\'),
    (4, 1, 3, \'2026-10-15\'), (4, 3, 4, \'2026-11-05\'),
    (5, 1, 5, \'2026-10-15\'), (5, 2, 4, \'2026-10-20\'),
    (6, 1, 5, \'2026-10-10\'), (6, 2, 5, \'2026-10-22\'), (6, 4, 5, \'2026-11-08\'),
    (7, 1, 4, \'2026-10-10\'), (7, 3, 4, \'2026-11-06\'),
    (8, 2, 3, \'2026-10-22\'), (8, 3, 4, \'2026-11-06\');',
        'library' => 'CREATE TABLE authors (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    country TEXT NOT NULL
);

CREATE TABLE books (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL,
    author_id INTEGER NOT NULL,
    year INTEGER NOT NULL,
    genre TEXT NOT NULL,
    available INTEGER NOT NULL DEFAULT 1 CHECK (available >= 0),
    FOREIGN KEY (author_id) REFERENCES authors(id)
);

CREATE TABLE members (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    joined_on TEXT NOT NULL
);

CREATE TABLE loans (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    book_id INTEGER NOT NULL,
    member_id INTEGER NOT NULL,
    loaned_on TEXT NOT NULL,
    returned_on TEXT,
    FOREIGN KEY (book_id) REFERENCES books(id),
    FOREIGN KEY (member_id) REFERENCES members(id)
);

INSERT INTO authors (id, name, country) VALUES
    (1, \'Ivo Andric\', \'Serbia\'),
    (2, \'Mesa Selimovic\', \'Bosnia and Herzegovina\'),
    (3, \'George Orwell\', \'United Kingdom\'),
    (4, \'Robert C. Martin\', \'United States\');

INSERT INTO books (id, title, author_id, year, genre, available) VALUES
    (1, \'The Bridge on the Drina\', 1, 1945, \'Novel\', 3),
    (2, \'The Damned Yard\', 1, 1954, \'Novel\', 2),
    (3, \'Death and the Dervish\', 2, 1966, \'Novel\', 2),
    (4, \'1984\', 3, 1949, \'Dystopia\', 4),
    (5, \'Clean Code\', 4, 2008, \'Computing\', 5);

INSERT INTO members (id, name, email, joined_on) VALUES
    (1, \'Peter Morgan\', \'peter@school.example\', \'2025-09-01\'),
    (2, \'Mia Parker\', \'mia@school.example\', \'2025-09-10\'),
    (3, \'Eric Taylor\', \'eric@school.example\', \'2026-01-15\');

INSERT INTO loans (book_id, member_id, loaned_on, returned_on) VALUES
    (1, 1, \'2026-10-01\', \'2026-10-14\'),
    (4, 1, \'2026-11-10\', NULL),
    (5, 2, \'2026-11-12\', NULL),
    (3, 2, \'2026-10-05\', \'2026-10-20\'),
    (5, 3, \'2026-11-18\', NULL);',
        'store' => 'CREATE TABLE customers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    city TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE
);

CREATE TABLE products (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    category TEXT NOT NULL,
    price REAL NOT NULL CHECK (price > 0),
    stock INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0)
);

CREATE TABLE orders (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    customer_id INTEGER NOT NULL,
    order_date TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT \'new\',
    FOREIGN KEY (customer_id) REFERENCES customers(id)
);

CREATE TABLE order_items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL,
    product_id INTEGER NOT NULL,
    quantity INTEGER NOT NULL CHECK (quantity > 0),
    unit_price REAL NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
);

INSERT INTO customers (id, name, city, email) VALUES
    (1, \'John Smith\', \'Pirot\', \'john@mail.example\'),
    (2, \'Jane Lewis\', \'Nis\', \'jane@mail.example\'),
    (3, \'Daniel Martin\', \'Belgrade\', \'daniel@mail.example\'),
    (4, \'Tamara Reed\', \'Pirot\', \'tamara@mail.example\');

INSERT INTO products (id, name, category, price, stock) VALUES
    (1, \'Laptop 15\', \'Computers\', 78000, 8),
    (2, \'Mechanical keyboard\', \'Peripherals\', 6500, 25),
    (3, \'Wireless mouse\', \'Peripherals\', 3200, 40),
    (4, \'Monitor 27 IPS\', \'Monitors\', 29500, 12),
    (5, \'USB-C Hub\', \'Accessories\', 4100, 30);

INSERT INTO orders (id, customer_id, order_date, status) VALUES
    (1, 1, \'2026-10-05\', \'delivered\'),
    (2, 2, \'2026-10-11\', \'delivered\'),
    (3, 1, \'2026-11-03\', \'processing\'),
    (4, 3, \'2026-11-15\', \'new\');

INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES
    (1, 1, 1, 78000), (1, 3, 2, 3200),
    (2, 4, 1, 29500), (2, 2, 1, 6500),
    (3, 5, 3, 4100),
    (4, 2, 2, 6500), (4, 3, 1, 3200);',
        'company' => 'CREATE TABLE departments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    location TEXT NOT NULL
);

CREATE TABLE employees (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    position TEXT NOT NULL,
    salary REAL NOT NULL CHECK (salary > 0),
    department_id INTEGER NOT NULL,
    manager_id INTEGER,
    FOREIGN KEY (department_id) REFERENCES departments(id),
    FOREIGN KEY (manager_id) REFERENCES employees(id)
);

CREATE TABLE projects (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    budget REAL NOT NULL,
    department_id INTEGER NOT NULL,
    FOREIGN KEY (department_id) REFERENCES departments(id)
);

INSERT INTO departments (id, name, location) VALUES
    (1, \'Development\', \'Belgrade\'),
    (2, \'Networks and Infrastructure\', \'Nis\'),
    (3, \'Support\', \'Pirot\');

INSERT INTO employees (id, name, position, salary, department_id, manager_id) VALUES
    (1, \'Michael Stone\', \'Head of Development\', 240000, 1, NULL),
    (2, \'Helen Cross\', \'Senior Developer\', 185000, 1, 1),
    (3, \'Philip Price\', \'Junior Developer\', 115000, 1, 2),
    (4, \'Diana Walsh\', \'Infrastructure Manager\', 195000, 2, NULL),
    (5, \'Neil Cooper\', \'Network Engineer\', 145000, 2, 4),
    (6, \'Sarah Young\', \'Technical Support\', 98000, 3, 4);

INSERT INTO projects (id, name, budget, department_id) VALUES
    (1, \'ERP Cloud\', 1200000, 1),
    (2, \'Moodle Lab\', 450000, 1),
    (3, \'Fibre Network\', 800000, 2);',
        'movies' => 'CREATE TABLE directors (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    country TEXT NOT NULL
);

CREATE TABLE movies (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL,
    year INTEGER NOT NULL,
    genre TEXT NOT NULL,
    rating REAL NOT NULL CHECK (rating BETWEEN 1.0 AND 10.0),
    length_min INTEGER NOT NULL,
    director_id INTEGER NOT NULL,
    FOREIGN KEY (director_id) REFERENCES directors(id)
);

INSERT INTO directors (id, name, country) VALUES
    (1, \'Christopher Nolan\', \'United Kingdom\'),
    (2, \'Denis Villeneuve\', \'Canada\'),
    (3, \'Slobodan Sijan\', \'Serbia\'),
    (4, \'Hayao Miyazaki\', \'Japan\');

INSERT INTO movies (title, year, genre, rating, length_min, director_id) VALUES
    (\'Inception\', 2010, \'Sci-Fi\', 8.8, 148, 1),
    (\'Interstellar\', 2014, \'Sci-Fi\', 8.7, 169, 1),
    (\'Dune\', 2021, \'Sci-Fi\', 8.0, 155, 2),
    (\'Arrival\', 2016, \'Sci-Fi\', 7.9, 116, 2),
    (\'Who\'\'s Singin\'\' Over There?\', 1980, \'Comedy\', 8.7, 86, 3),
    (\'The Marathon Family\', 1982, \'Comedy\', 8.8, 92, 3),
    (\'Spirited Away\', 2001, \'Animation\', 8.6, 125, 4);',
        'hospital' => 'CREATE TABLE doctors (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    specialty TEXT NOT NULL
);

CREATE TABLE patients (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    birth_year INTEGER NOT NULL,
    city TEXT NOT NULL
);

CREATE TABLE visits (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    patient_id INTEGER NOT NULL,
    doctor_id INTEGER NOT NULL,
    visit_date TEXT NOT NULL,
    diagnosis TEXT NOT NULL,
    price REAL NOT NULL DEFAULT 0,
    FOREIGN KEY (patient_id) REFERENCES patients(id),
    FOREIGN KEY (doctor_id) REFERENCES doctors(id)
);

INSERT INTO doctors (id, name, specialty) VALUES
    (1, \'Dr Mary Parker\', \'Cardiology\'),
    (2, \'Dr Alexander Jones\', \'Paediatrics\'),
    (3, \'Dr Jane Carter\', \'General Medicine\');

INSERT INTO patients (id, name, birth_year, city) VALUES
    (1, \'Brian Young\', 1975, \'Pirot\'),
    (2, \'Lana Peterson\', 2015, \'Pirot\'),
    (3, \'Simon Mills\', 1968, \'Nis\'),
    (4, \'Tina Duke\', 1998, \'Belgrade\');

INSERT INTO visits (patient_id, doctor_id, visit_date, diagnosis, price) VALUES
    (1, 1, \'2026-10-08\', \'Blood pressure check\', 3500),
    (2, 2, \'2026-10-14\', \'General checkup\', 2500),
    (3, 1, \'2026-11-01\', \'ECG check\', 4000),
    (4, 3, \'2026-11-09\', \'Preventive examination\', 2000),
    (1, 3, \'2026-11-18\', \'Laboratory results\', 1800);',
        // Generated by devtools/gen-dblab-en.mjs: end.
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
     * Language of the sample data of the site, the setting of filter_dblab.
     *
     * @return string "en" or "sr"
     */
    public static function site_lang(): string {
        return get_config('filter_dblab', 'datalang') === 'sr' ? 'sr' : 'en';
    }

    /**
     * The dataset of a new question.
     *
     * @return string
     */
    public static function default_id(): string {
        return self::site_lang() === 'sr' ? 'skola' : 'school';
    }

    /**
     * Names of the datasets for a select, those in the language of the site first.
     *
     * @return array<string, string> id => name
     */
    public static function menu(): array {
        $first = [];
        $other = [];
        foreach (self::list_ids() as $id) {
            $lang = isset(self::ENGLISH[$id]) ? 'en' : 'sr';
            $name = get_string('dataset_' . (self::ENGLISH[$id] ?? $id), 'filter_dblab');
            if ($lang === self::site_lang()) {
                $first[$id] = $name;
            } else {
                $other[$id] = $name . ' (' . get_string('datalang_' . $lang, 'filter_dblab') . ')';
            }
        }
        return $first + $other;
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
