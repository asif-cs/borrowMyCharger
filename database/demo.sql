-- Demo database (SQLite). model/Database.php builds the database from this file.
-- Every person, address and phone number is made up.

CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT NOT NULL UNIQUE COLLATE NOCASE,
    realname TEXT NOT NULL,
    password TEXT NOT NULL,
    profilephoto TEXT,
    phonenumber TEXT
);

CREATE TABLE ev_chargepoints (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    owner INTEGER NOT NULL REFERENCES users(id),
    address1 TEXT NOT NULL,
    address2 TEXT NOT NULL,
    postcode TEXT NOT NULL,
    lat REAL NOT NULL,
    lng REAL NOT NULL,
    cost REAL NOT NULL
);

-- The first user is the public demo login: demo@example.com / DemoCharger1
-- The others are only charge point owners. Their password is set to "!", so nobody can log in as them.
INSERT INTO users (id, username, realname, password, profilephoto, phonenumber) VALUES
    (1, 'demo@example.com', 'Sam Taylor', '$2y$12$5B6I.FzSiFzQlh3Y1gAajejOIvfQwilr6nonsCys60Y7XNP4apnRO', 'https://robohash.org/Sam+Taylor', '07700900001'),
    (2, 'priya@example.com', 'Priya Demo', '!', 'https://robohash.org/Priya+Demo', '07700900002'),
    (3, 'jordan@example.com', 'Jordan Sample', '!', 'https://robohash.org/Jordan+Sample', '07700900003'),
    (4, 'alex@example.com', 'Alex Example', '!', 'https://robohash.org/Alex+Example', '07700900004'),
    (5, 'morgan@example.com', 'Morgan Test', '!', 'https://robohash.org/Morgan+Test', '07700900005'),
    (6, 'casey@example.com', 'Casey Demo', '!', 'https://robohash.org/Casey+Demo', '07700900006'),
    (7, 'riley@example.com', 'Riley Sample', '!', 'https://robohash.org/Riley+Sample', '07700900007'),
    (8, 'jamie@example.com', 'Jamie Example', '!', 'https://robohash.org/Jamie+Example', '07700900008'),
    (9, 'robin@example.com', 'Robin Test', '!', 'https://robohash.org/Robin+Test', '07700900009'),
    (10, 'drew@example.com', 'Drew Demo', '!', 'https://robohash.org/Drew+Demo', '07700900010'),
    (11, 'quinn@example.com', 'Quinn Sample', '!', 'https://robohash.org/Quinn+Sample', '07700900011'),
    (12, 'charlie@example.com', 'Charlie Example', '!', 'https://robohash.org/Charlie+Example', '07700900012'),
    (13, 'avery@example.com', 'Avery Test', '!', 'https://robohash.org/Avery+Test', '07700900013'),
    (14, 'frankie@example.com', 'Frankie Demo', '!', 'https://robohash.org/Frankie+Demo', '07700900014');

INSERT INTO ev_chargepoints (owner, address1, address2, postcode, lat, lng, cost) VALUES
    (1, '1 Sample Street', 'Manchester', 'M1 0AA', 53.4794, -2.2453, 0.25),
    (2, '12 Example Road', 'Salford', 'M5 0AA', 53.4830, -2.2930, 0.35),
    (3, '8 Demo Avenue', 'Stockport', 'SK1 0AA', 53.4083, -2.1494, 0.28),
    (4, '27 Test Lane', 'Liverpool', 'L1 0AA', 53.4084, -2.9916, 0.45),
    (5, '5 Sample Close', 'Leeds', 'LS1 0AA', 53.8008, -1.5491, 0.32),
    (6, '19 Example Way', 'Sheffield', 'S1 0AA', 53.3811, -1.4701, 0.55),
    (7, '3 Demo Court', 'Birmingham', 'B1 0AA', 52.4862, -1.8904, 0.42),
    (8, '44 Test Street', 'London', 'E1 0AA', 51.5155, -0.0722, 0.85),
    (9, '10 Sample Gardens', 'London', 'SW1 0AA', 51.4975, -0.1357, 0.95),
    (10, '6 Example Hill', 'Bristol', 'BS1 0AA', 51.4545, -2.5879, 0.48),
    (11, '31 Demo Drive', 'Cardiff', 'CF10 0AA', 51.4816, -3.1791, 0.38),
    (12, '22 Test Terrace', 'Edinburgh', 'EH1 0AA', 55.9533, -3.1883, 0.65),
    (13, '15 Sample Row', 'Glasgow', 'G1 0AA', 55.8642, -4.2518, 0.58),
    (14, '9 Example Place', 'Newcastle', 'NE1 0AA', 54.9783, -1.6178, 0.22);

-- New accounts get a random starting ID, so accounts made on two copies of the demo never share one.
UPDATE sqlite_sequence SET seq = 100000 + abs(random() % 900000000) WHERE name = 'users';
