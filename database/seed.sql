-- Testgegevens voor roadside_assistance (schema-export 05-12-2026)
-- Gebruik alleen op een NIEUWE, LEGE lokale testdatabase, nadat schema.sql is uitgevoerd.
-- Een tweede keer uitvoeren geeft fouten door unieke waarden; dit script wist niets.
-- Wachtwoord voor alle fictieve accounts: Test1234! (uitsluitend voor lokaal testen).
-- De bcrypt-hash werkt met PHP password_verify().

INSERT INTO roles (name) VALUES ('customer'), ('admin'), ('mechanic');

INSERT INTO users (name, email, password_hash, phone) VALUES
('Test Admin', 'admin@example.test', '$2b$12$KPcCvwldWeWWE7OWXZ97b.rf.DK.a57avYc8y11cRucWvxHzoANEe', '0470000001'),
('Test Pechverhelper', 'mechanic@example.test', '$2b$12$KPcCvwldWeWWE7OWXZ97b.rf.DK.a57avYc8y11cRucWvxHzoANEe', '0470000002'),
('Emma Janssens', 'emma@example.test', '$2b$12$KPcCvwldWeWWE7OWXZ97b.rf.DK.a57avYc8y11cRucWvxHzoANEe', '0470000003'),
('Noah Peeters', 'noah@example.test', '$2b$12$KPcCvwldWeWWE7OWXZ97b.rf.DK.a57avYc8y11cRucWvxHzoANEe', '0470000004');

-- Koppel de juiste rol op basis van e-mailadres en rolnaam, niet op basis van vaste ID's.
INSERT INTO user_roles (user_id, role_id)
SELECT u.id, r.id FROM users u JOIN roles r ON r.name = 'admin' WHERE u.email = 'admin@example.test';
INSERT INTO user_roles (user_id, role_id)
SELECT u.id, r.id FROM users u JOIN roles r ON r.name = 'mechanic' WHERE u.email = 'mechanic@example.test';
INSERT INTO user_roles (user_id, role_id)
SELECT u.id, r.id FROM users u JOIN roles r ON r.name = 'customer' WHERE u.email IN ('emma@example.test', 'noah@example.test');

INSERT INTO vehicles (user_id, license_plate, brand, model, color)
SELECT id, '1-TEST-101', 'Toyota', 'Yaris', 'Blauw' FROM users WHERE email = 'emma@example.test';
INSERT INTO vehicles (user_id, license_plate, brand, model, color)
SELECT id, '1-TEST-102', 'Volkswagen', 'Golf', 'Grijs' FROM users WHERE email = 'noah@example.test';

-- Datums en bedragen zijn voorbeelden, geen vastgelegde bedrijfsregels.
INSERT INTO memberships (vehicle_id, start_date, end_date, base_price_incl_vat, discount_percentage)
SELECT id, DATE_SUB(CURDATE(), INTERVAL 1 MONTH), DATE_ADD(CURDATE(), INTERVAL 11 MONTH), 120.00, 0 FROM vehicles WHERE license_plate = '1-TEST-101';
INSERT INTO memberships (vehicle_id, start_date, end_date, base_price_incl_vat, discount_percentage)
SELECT id, DATE_SUB(CURDATE(), INTERVAL 13 MONTH), DATE_SUB(CURDATE(), INTERVAL 1 MONTH), 120.00, 0 FROM vehicles WHERE license_plate = '1-TEST-102';

-- Voorbeeldoplossingen; stem de definitieve namen af met je team.
INSERT INTO resolution_options (name) VALUES ('Hersteld ter plaatse'), ('Weggesleept');

-- Emma heeft een open oproep en een eerder afgesloten oproep.
INSERT INTO breakdown_calls (membership_id, location, problem_description, status)
SELECT m.id, 'Gent, fictieve Teststraat 10', 'De auto start niet.', 'open'
FROM memberships m JOIN vehicles v ON v.id = m.vehicle_id WHERE v.license_plate = '1-TEST-101';

INSERT INTO breakdown_calls (membership_id, mechanic_id, resolution_option_id, created_at, location, problem_description, status, resolution_notes, closed_at)
SELECT m.id, u.id, r.id, DATE_SUB(NOW(), INTERVAL 7 DAY), 'Brugge, fictieve Testlaan 20', 'Lekke band.', 'closed', 'Band vervangen.', DATE_SUB(NOW(), INTERVAL 7 DAY) + INTERVAL 1 HOUR
FROM memberships m JOIN vehicles v ON v.id = m.vehicle_id
JOIN users u ON u.email = 'mechanic@example.test'
JOIN resolution_options r ON r.name = 'Hersteld ter plaatse'
WHERE v.license_plate = '1-TEST-101';

-- Een betaalde en een nog te betalen lidmaatschapsbetaling.
INSERT INTO payments (membership_id, amount_incl_vat, vat_percentage, status, paid_at)
SELECT m.id, 120.00, 21.00, 'paid', DATE_SUB(NOW(), INTERVAL 1 MONTH)
FROM memberships m JOIN vehicles v ON v.id = m.vehicle_id WHERE v.license_plate = '1-TEST-101';
INSERT INTO payments (membership_id, amount_incl_vat, vat_percentage, status, paid_at)
SELECT m.id, 120.00, 21.00, 'pending', NULL
FROM memberships m JOIN vehicles v ON v.id = m.vehicle_id WHERE v.license_plate = '1-TEST-102';

-- Voorbeeld van een bedrijfsuitgave voor de afgesloten oproep.
INSERT INTO company_costs (breakdown_call_id, amount_incl_vat, vat_percentage)
SELECT id, 45.00, 21.00 FROM breakdown_calls
WHERE location = 'Brugge, fictieve Testlaan 20' AND problem_description = 'Lekke band.';
