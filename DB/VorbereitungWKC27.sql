-- Turnierplan Winter 2027: 6 Teams, eine Gruppe, kein Team spielt zweimal hintereinander.
-- Nur einmal ausführen, jeder Lauf legt ein weiteres Turnier an.
-- Die ausgegebene Turnier_ID danach als CURRENT_TURNIER in die .env eintragen.
SET NAMES utf8mb4;
START TRANSACTION;
INSERT INTO tunier (Saison, Jahr) VALUES ('Winter', 2027);
SET @t = LAST_INSERT_ID();
INSERT INTO spiel (Phase, MA, MB, Feld, Tunier, Status, Uhrzeit) VALUES
('A', 6, 37, 1, @t, 0, '2027-01-02 11:00:00'),
('A', 10, 5, 1, @t, 0, '2027-01-02 11:12:00'),
('A', 14, 4, 1, @t, 0, '2027-01-02 11:24:00'),
('A', 6, 10, 1, @t, 0, '2027-01-02 11:36:00'),
('A', 37, 5, 1, @t, 0, '2027-01-02 11:48:00'),
('A', 14, 6, 1, @t, 0, '2027-01-02 12:00:00'),
('A', 4, 10, 1, @t, 0, '2027-01-02 12:12:00'),
('A', 37, 14, 1, @t, 0, '2027-01-02 12:24:00'),
('A', 5, 6, 1, @t, 0, '2027-01-02 12:36:00'),
('A', 4, 37, 1, @t, 0, '2027-01-02 12:48:00'),
('A', 10, 14, 1, @t, 0, '2027-01-02 13:00:00'),
('A', 6, 4, 1, @t, 0, '2027-01-02 13:12:00'),
('A', 5, 14, 1, @t, 0, '2027-01-02 13:24:00'),
('A', 37, 10, 1, @t, 0, '2027-01-02 13:36:00'),
('A', 5, 4, 1, @t, 0, '2027-01-02 13:48:00'),
('HF', NULL, NULL, 1, @t, 0, '2027-01-02 14:28:00'),
('HF', NULL, NULL, 1, @t, 0, '2027-01-02 14:40:00'),
('U3', NULL, NULL, 1, @t, 0, '2027-01-02 14:52:00'),
('TF', NULL, NULL, 1, @t, 0, '2027-01-02 15:04:00');
COMMIT;
SELECT @t AS Turnier_ID;
