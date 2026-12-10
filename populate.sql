-- =====================================================================
-- Broadway Barbershop - populate.sql
-- Run AFTER schema.sql.
--
-- Shop details, hours, services, prices, staff and work days come from the
-- shop's public website (broadwaybarbershop19.com), checked December 2026.
--
-- ASSUMPTION: the website does not say which barber offers which service,
-- so every barber is listed for every priced service at the shop's "from"
-- price. Change this in the admin area under "Barber prices".
-- =====================================================================

USE broadway_barbershop;

-- Admin login:  username  admin   password  barber123
INSERT INTO admin_users (username, password_hash) VALUES
('admin', '$2y$10$QhmUYO/pTdlbrraLnj7XfuNUPSYCT8RTveLPIrZoq1cvNhzvWSc1W');

INSERT INTO contact_info (label, value, display_order) VALUES
('Address',        '1540 W Broadway St, Idaho Falls, ID 83402', 1),
('Location note',  'Inside the Motel West', 2),
('Phone',          '(208) 522-4040', 3),
('Email',          'broadwaybarbershop19@gmail.com', 4),
('Walk-in policy', 'Walk-ins welcome during any open hour. No appointment needed.', 5),
('About',          'A friendly, family-run walk-in barbershop on Broadway, serving Idaho Falls since 1990.', 6);

INSERT INTO business_hours (day_of_week, open_time, close_time, is_closed) VALUES
('Monday',    '09:00:00', '18:00:00', 0),
('Tuesday',   '09:00:00', '18:00:00', 0),
('Wednesday', '09:00:00', '18:00:00', 0),
('Thursday',  '09:00:00', '18:00:00', 0),
('Friday',    '09:00:00', '18:00:00', 0),
('Saturday',  '09:00:00', '13:00:00', 0),
('Sunday',    NULL,       NULL,       1);

INSERT INTO service_categories (category_id, name, description) VALUES
(1, 'Haircuts',             'Prices start at the amount shown'),
(2, 'Facial Hair & Waxing', 'Beard trims and waxing');

-- base_price NULL = the shop lists the service but no price ("Ask in shop")
INSERT INTO services (service_id, category_id, name, description, base_price) VALUES
(1, 1, 'Men''s Haircut',        'Classic men''s cut',                          21.00),
(2, 1, 'Women''s Haircut',      'Women''s cut',                                26.00),
(3, 1, 'Children''s Haircut',   'Cuts for kids',                               16.00),
(4, 1, 'Haircut & Beard Trim',  'Men''s haircut with a beard trim',            27.00),
(5, 1, 'Flat Top',              'Flat top haircut. Ask in the shop for pricing.', NULL),
(6, 1, 'Specialty Haircut',     'Specialty styles. Ask in the shop for pricing.', NULL),
(7, 2, 'Beard Trim',            'Beard shaped and tidied',                     11.00),
(8, 2, 'Waxing (Ear, Nose or Eyebrows)', 'Quick wax for ears, nose or eyebrows', 6.00);

-- Last names, years of experience and bios are only filled in where the shop publishes them.
INSERT INTO barbers (barber_id, first_name, last_name, role, bio, years_experience, is_active) VALUES
(1, 'Dawn',    'Durfee', 'Owner',  NULL, NULL, 1),
(2, 'Nicole',  NULL,     'Barber', NULL, NULL, 1),
(3, 'Melissa', NULL,     'Barber', 'Call the shop to ask about other days.', NULL, 1),
(4, 'Tess',    NULL,     'Barber', NULL, NULL, 1),
(5, 'Kayla',   NULL,     'Barber', NULL, NULL, 1);

-- Every barber offers every priced service at the shop price (see ASSUMPTION above).
INSERT INTO barber_services (barber_id, service_id, price)
SELECT b.barber_id, s.service_id, s.base_price
  FROM barbers b CROSS JOIN services s
 WHERE s.base_price IS NOT NULL;

INSERT INTO barber_schedule (barber_id, day_of_week, note) VALUES
(1, 'Monday',    NULL),
(1, 'Tuesday',   NULL),
(1, 'Thursday',  NULL),
(1, 'Friday',    NULL),
(1, 'Saturday',  'shared Saturdays'),
(2, 'Monday',    NULL),
(2, 'Wednesday', NULL),
(2, 'Thursday',  NULL),
(2, 'Friday',    NULL),
(2, 'Saturday',  'shared Saturdays'),
(3, 'Tuesday',   'every other week'),
(3, 'Wednesday', NULL),
(3, 'Saturday',  'shared Saturdays'),
(4, 'Tuesday',   'every other week'),
(5, 'Saturday',  'shared Saturdays');
