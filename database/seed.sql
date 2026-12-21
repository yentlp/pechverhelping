-- SEED PECHVERHELPING - MySQL 8
-- Importeer één keer in een LEGE database met de tabelstructuur uit de dump.
-- Dit script verwijdert geen gegevens. Bestaande IDs of e-mailadressen veroorzaken fouten.
-- Alle accounts: wachtwoord Test1234! (uitsluitend voor lokale testdata).
-- Rollen en oplossingsnamen zijn voorbeelden: stem ze af op je PHP-code.
-- Datums zijn relatief aan de dag waarop je dit script uitvoert.
-- Start transactie. Bij een fout: voer ROLLBACK uit in dezelfde verbinding.
SET NAMES utf8mb4;
START TRANSACTION;

INSERT INTO roles (id, name) VALUES
(1, 'admin'), (2, 'mechanic'), (3, 'customer');

INSERT INTO resolution_options (id, name) VALUES
(1, 'Herstelling ter plaatse'), (2, 'Takeling');

-- bcrypt-hash van Test1234!, bruikbaar met PHP password_verify().
SET @test_hash = '$2b$12$63b6W/uOoaKFQFfmDzzg4uHzRHwg2QwTkbhX3tsmTomEnBUI9MVi2';
INSERT INTO users (id, first_name, last_name, email, password_hash, phone) VALUES
(1, 'Emma', 'Jacobs', 'admin1@example.test', @test_hash, '0470000001'),
(2, 'Liam', 'Peeters', 'admin2@example.test', @test_hash, '0470000002'),
(3, 'Noor', 'Willems', 'admin3@example.test', @test_hash, '0470000003'),
(4, 'Tom', 'Vermeulen', 'mechanic1@example.test', @test_hash, '0470000004'),
(5, 'Sara', 'Maes', 'mechanic2@example.test', @test_hash, '0470000005'),
(6, 'Bram', 'De Smet', 'mechanic3@example.test', @test_hash, '0470000006'),
(7, 'Julie', 'Janssens', 'klant1@example.test', @test_hash, '0470000007'),
(8, 'Lucas', 'Mertens', 'klant2@example.test', @test_hash, '0470000008'),
(9, 'Marie', 'Claes', 'klant3@example.test', @test_hash, '0470000009'),
(10, 'Arthur', 'Wouters', 'klant4@example.test', @test_hash, '0470000010'),
(11, 'Lotte', 'Dupont', 'klant5@example.test', @test_hash, '0470000011'),
(12, 'Milan', 'Hermans', 'klant6@example.test', @test_hash, '0470000012'),
(13, 'Louise', 'Van den Broeck', 'klant7@example.test', @test_hash, '0470000013'),
(14, 'Finn', 'Goossens', 'klant8@example.test', @test_hash, '0470000014'),
(15, 'Elise', 'Verhoeven', 'klant9@example.test', @test_hash, '0470000015'),
(16, 'Victor', 'De Vos', 'klant10@example.test', @test_hash, '0470000016');

INSERT INTO user_roles (user_id, role_id) VALUES
(1,1),(2,1),(3,1), (4,2),(5,2),(6,2),
(7,3),(8,3),(9,3),(10,3),(11,3),(12,3),(13,3),(14,3),(15,3),(16,3);

-- Klant 1 heeft twee voertuigen; klant 10 heeft er nog geen.
INSERT INTO vehicles (id, user_id, license_plate, brand, model, color) VALUES
(1,7,'1-AAA-101','Volkswagen','Golf','Blauw'),
(2,7,'1-AAA-102','Toyota','Yaris','Wit'),
(3,8,'1-AAA-103','Renault','Clio','Rood'),
(4,9,'1-AAA-104','Peugeot','208','Grijs'),
(5,10,'1-AAA-105','Opel','Corsa','Zwart'),
(6,11,'1-AAA-106','Ford','Focus','Blauw'),
(7,12,'1-AAA-107','BMW','3 Reeks','Zwart'),
(8,13,'1-AAA-108','Citroën','C3','Wit'),
(9,14,'1-AAA-109','Hyundai','i20','Groen'),
(10,15,'1-AAA-110','Volvo','V40','Grijs');

-- Lidmaatschappen: actief, verlopen, toekomstig, verlengd en met korting.
-- Voertuig 10 heeft nog geen lidmaatschap.
INSERT INTO memberships (id, vehicle_id, start_date, end_date, base_price_incl_vat, discount_percentage) VALUES
(1,1,CURDATE() - INTERVAL 30 DAY,CURDATE() + INTERVAL 335 DAY,120.00,0),
(2,2,CURDATE() - INTERVAL 60 DAY,CURDATE() + INTERVAL 305 DAY,120.00,10),
(3,3,CURDATE() - INTERVAL 90 DAY,CURDATE() + INTERVAL 275 DAY,120.00,0),
(4,4,CURDATE() - INTERVAL 45 DAY,CURDATE() + INTERVAL 320 DAY,120.00,15),
(5,5,CURDATE() - INTERVAL 20 DAY,CURDATE() + INTERVAL 345 DAY,120.00,0),
(6,6,CURDATE() - INTERVAL 400 DAY,CURDATE() - INTERVAL 35 DAY,120.00,0),
(7,6,CURDATE() - INTERVAL 34 DAY,CURDATE() + INTERVAL 331 DAY,120.00,5),
(8,7,CURDATE() - INTERVAL 400 DAY,CURDATE() - INTERVAL 35 DAY,120.00,0),
(9,8,CURDATE() + INTERVAL 10 DAY,CURDATE() + INTERVAL 375 DAY,120.00,0),
(10,9,CURDATE() - INTERVAL 10 DAY,CURDATE() + INTERVAL 355 DAY,120.00,0);

-- De drie pechverhelpers hebben elk maximaal één niet-afgesloten oproep.
-- Er is ook een niet-toegewezen oproep die nog opgenomen kan worden.
INSERT INTO breakdown_calls (id, membership_id, mechanic_id, resolution_option_id, created_at, location, problem_description, status, extra_cost_confirmed_at, resolution_notes, closed_at) VALUES
(1,1,NULL,NULL,NOW() - INTERVAL 2 HOUR,'Gent, Veldstraat 10','De wagen start niet.','open',NULL,NULL,NULL),
(2,2,4,NULL,NOW() - INTERVAL 90 MINUTE,'Brugge, Stationsplein 1','Lekke band.','accepted',NULL,NULL,NULL),
(3,3,5,NULL,NOW() - INTERVAL 75 MINUTE,'Antwerpen, Meir 20','Motor valt stil.','on_the_way',NULL,NULL,NULL),
(4,4,6,NULL,NOW() - INTERVAL 60 MINUTE,'Leuven, Bondgenotenlaan 30','Accu is leeg.','on_site',NULL,NULL,NULL),
(5,1,4,1,NOW() - INTERVAL 20 DAY,'Gent, Korenmarkt 1','De accu was leeg.','closed',NULL,'Accu ter plaatse gestart.',NOW() - INTERVAL 20 DAY + INTERVAL 1 HOUR),
(6,3,5,2,NOW() - INTERVAL 15 DAY,'Antwerpen, Frankrijklei 2','De motor startte niet.','closed',NOW() - INTERVAL 15 DAY + INTERVAL 30 MINUTE,'Voertuig naar garage getakeld.',NOW() - INTERVAL 15 DAY + INTERVAL 2 HOUR),
(7,4,6,1,NOW() - INTERVAL 10 DAY,'Leuven, Diestsestraat 4','Lekke band.','closed',NULL,'Reservewiel geplaatst.',NOW() - INTERVAL 10 DAY + INTERVAL 1 HOUR),
(8,6,4,2,NOW() - INTERVAL 100 DAY,'Mechelen, Grote Markt 1','Koppeling defect.','closed',NOW() - INTERVAL 100 DAY + INTERVAL 30 MINUTE,'Voertuig getakeld.',NOW() - INTERVAL 100 DAY + INTERVAL 2 HOUR),
(9,5,5,1,NOW() - INTERVAL 5 DAY,'Hasselt, Dorpsstraat 8','Wagen startte niet.','closed',NOW() - INTERVAL 5 DAY + INTERVAL 20 MINUTE,'Kleine herstelling uitgevoerd.',NOW() - INTERVAL 5 DAY + INTERVAL 1 HOUR);

-- Betaald en in afwachting; lidmaatschap 10 heeft nog geen betaling.
-- Bedragen voor lidmaatschappen weerspiegelen de eventuele korting.
INSERT INTO payments (id, membership_id, breakdown_call_id, amount_incl_vat, vat_percentage, status, paid_at) VALUES
(1,1,NULL,120.00,21,'paid',NOW() - INTERVAL 30 DAY),
(2,2,NULL,108.00,21,'paid',NOW() - INTERVAL 60 DAY),
(3,3,NULL,120.00,21,'paid',NOW() - INTERVAL 90 DAY),
(4,4,NULL,102.00,21,'paid',NOW() - INTERVAL 45 DAY),
(5,5,NULL,120.00,21,'paid',NOW() - INTERVAL 20 DAY),
(6,6,NULL,120.00,21,'paid',NOW() - INTERVAL 400 DAY),
(7,7,NULL,114.00,21,'paid',NOW() - INTERVAL 34 DAY),
(8,8,NULL,120.00,21,'paid',NOW() - INTERVAL 400 DAY),
(9,9,NULL,120.00,21,'pending',NULL),
(10,NULL,6,85.00,21,'paid',NOW() - INTERVAL 15 DAY + INTERVAL 3 HOUR),
(11,NULL,8,60.00,21,'paid',NOW() - INTERVAL 100 DAY + INTERVAL 3 HOUR),
(12,NULL,9,25.00,21,'pending',NULL);

-- Voorbeelden van kosten voor de organisatie; bedragen zijn inclusief btw.
INSERT INTO company_costs (id, breakdown_call_id, amount_incl_vat, vat_percentage, recorded_at) VALUES
(1,5,15.00,21,NOW() - INTERVAL 20 DAY + INTERVAL 2 HOUR),
(2,6,130.00,21,NOW() - INTERVAL 15 DAY + INTERVAL 3 HOUR),
(3,7,10.00,21,NOW() - INTERVAL 10 DAY + INTERVAL 2 HOUR),
(4,8,90.00,21,NOW() - INTERVAL 100 DAY + INTERVAL 3 HOUR),
(5,9,35.00,21,NOW() - INTERVAL 5 DAY + INTERVAL 2 HOUR);

COMMIT;
