-- CyberFit seed data
-- Auto-generated - run against an empty CyberFit database to populate test data
PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS ClassWaitlist (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    member_id INTEGER NOT NULL,
    class_session_id INTEGER NOT NULL,
    joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (member_id, class_session_id),
    FOREIGN KEY (member_id) REFERENCES Member(user_id) ON DELETE CASCADE,
    FOREIGN KEY (class_session_id) REFERENCES ClassSession(id) ON DELETE CASCADE
);

INSERT OR IGNORE INTO PlanTier (id, name, classes_per_week_limit, priority_level) VALUES
(1, 'Essencial', 2, 1),
(2, 'Performance', 99, 2),
(3, 'Elite', 99, 3);

INSERT OR IGNORE INTO User (id, username, email, password_hash, first_name, last_name) VALUES
(1, 'admin', 'admin@cyberfit.pt', '$2y$12$cinGUUULlya00.3P91O.M.Ttvd6MP6JP5XgiXqmjm2LD5w05OaH3.', 'Admin', 'CyberFit'),
(2, 'member', 'member@cyberfit.pt', '$2y$12$n6tS8Td/4ynT7M.8dXFufu0PLAN8gwKzcI94MndaitWYn8sShoPeO', 'Joao', 'Silva'),
(3, 'trainer', 'trainer@cyberfit.pt', '$2y$12$n6tS8Td/4ynT7M.8dXFufu0PLAN8gwKzcI94MndaitWYn8sShoPeO', 'Ana', 'Santos'),
(4, 'carlos.m', 'carlos@email.pt', '$2y$12$n6tS8Td/4ynT7M.8dXFufu0PLAN8gwKzcI94MndaitWYn8sShoPeO', 'Carlos', 'Machado'),
(5, 'mariana.l', 'mariana@email.pt', '$2y$12$n6tS8Td/4ynT7M.8dXFufu0PLAN8gwKzcI94MndaitWYn8sShoPeO', 'Mariana', 'Lopes');

INSERT OR IGNORE INTO Admin (user_id) VALUES (1);
INSERT OR IGNORE INTO Member (user_id, plan_tier_id) VALUES (2, 1), (4, 2), (5, 3);
INSERT OR IGNORE INTO Trainer (user_id, bio) VALUES
(3, 'Especialista em treino de forca e hipertrofia com mais de 10 anos de experiencia. Certificado internacional pela NSCA.'),
(4, 'Treinador funcional certificado, focado em mobilidade e reabilitacao. Trabalha com todos os niveis.'),
(5, 'Personal trainer especializado em ginastica e conditioning. Metodologia baseada em evidencias.');

INSERT OR IGNORE INTO Specialization (id, name) VALUES
(1, 'Treino de Forca'), (2, 'Hipertrofia'), (3, 'Treino Funcional'),
(4, 'Mobilidade'), (5, 'Reabilitacao'), (6, 'Ginastica'),
(7, 'Condicionamento Cardiovascular'), (8, 'Nutricao Desportiva');

INSERT OR IGNORE INTO TrainerSpecialization (trainer_id, specialization_id) VALUES
(3, 1), (3, 2), (3, 7),
(4, 3), (4, 4), (4, 5),
(5, 3), (5, 6), (5, 7);

INSERT OR IGNORE INTO Certification (trainer_id, name, issuing_organization, issue_date) VALUES
(3, 'CSCS – Certified Strength and Conditioning Specialist', 'NSCA', '2019-03-15'),
(3, 'Treinador Grau II', 'IPDJ', '2018-06-01'),
(4, 'Certified Functional Training Coach', 'FMS', '2020-09-10'),
(4, 'Mobility Specialist', 'FRCms', '2021-04-20'),
(5, 'CrossFit Level 2 Trainer', 'CrossFit', '2020-01-12'),
(5, 'Gymnastics Coach', 'USA Gymnastics', '2022-05-30');

INSERT OR IGNORE INTO ClassCatalog (id, title, description, type) VALUES
(1, 'Body Pump', 'Aula de resistencia com barra e halteres ao ritmo da musica.' , 'Forca'),
(2, 'Spinning', 'Treino cardiovascular intenso em bicicleta estatica.'           , 'Cardio'),
(3, 'Yoga Flow', 'Sequencia dinamica de posturas que melhora flexibilidade.'      , 'Bem-Estar'),
(4, 'HIIT', 'Treino intervalado de alta intensidade para queima calorica maxima.'  , 'Cardio'),
(5, 'Pilates', 'Metodo de condicionamento que fortalece o core.'                  , 'Bem-Estar'),
(6, 'CrossFit', 'Treino funcional de alta intensidade com movimentos variados.'    , 'Forca');

INSERT OR IGNORE INTO ClassSession (class_catalog_id, trainer_id, start_datetime, end_datetime, max_capacity) VALUES
(1, 3, datetime('now', '+1 day',  '07:00'), datetime('now', '+1 day',  '08:00'), 20),
(2, 5, datetime('now', '+1 day',  '09:00'), datetime('now', '+1 day',  '10:00'), 15),
(3, 4, datetime('now', '+1 day',  '11:00'), datetime('now', '+1 day',  '12:00'), 25),
(4, 3, datetime('now', '+2 days', '08:00'), datetime('now', '+2 days', '09:00'), 18),
(5, 4, datetime('now', '+2 days', '10:00'), datetime('now', '+2 days', '11:00'), 20),
(6, 5, datetime('now', '+3 days', '07:00'), datetime('now', '+3 days', '08:30'), 16),
(1, 3, datetime('now', '+3 days', '17:00'), datetime('now', '+3 days', '18:00'), 20),
(2, 5, datetime('now', '+4 days', '18:00'), datetime('now', '+4 days', '19:00'), 15),
(4, 3, datetime('now', '+5 days', '07:00'), datetime('now', '+5 days', '08:00'), 18);

INSERT OR IGNORE INTO Equipment (id, name, description, current_status) VALUES
(1,  'Tapete de Yoga',           'Tapete antiderrapante para yoga e alongamentos.'                 , 'available'),
(2,  'Bicicleta Spinning',       'Bicicleta de spinning com ajuste de resistencia magnetico.'      , 'available'),
(3,  'Rack de Powerlifting',     'Rack de agachamento com suportes de seguranca ajustaveis.'      , 'available'),
(4,  'Barra Olimpica',           'Barra de 20kg com rotacao nos colares.'                          , 'available'),
(5,  'Halteres Ajustaveis',      'Par de halteres com peso ajustavel de 2kg a 24kg.'              , 'available'),
(6,  'Banco de Supino',          'Banco plano/inclinado/declinado para supino.'                   , 'maintenance'),
(7,  'Kettlebell 16kg',          'Kettlebell de ferro fundido com base plana.'                     , 'available'),
(8,  'Maquina de Remo',          'Maquina de remo com resistencia a ar e monitor LCD.'            , 'in_use'),
(9,  'Corda de Skipping',        'Corda de velocidade com cabos de aco revestidos.'               , 'available'),
(10, 'Bola Suica 65cm',          'Bola de pilates de 65cm para core e equilibrio.'                , 'available'),
(11, 'Elastico de Resistencia',   'Pack de 5 elasticos com diferentes niveis de tensao.'           , 'available'),
(12, 'Saco de Boxe',             'Saco de boxe de 40kg com suporte de teto.'                       , 'out_of_order');
