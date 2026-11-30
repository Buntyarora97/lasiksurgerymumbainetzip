-- Apply official Sentra contact details once, without overriding later admin edits.
SET NAMES utf8mb4;
SET @apply_official_contact_v1 := (
  SELECT COUNT(*) = 0
  FROM settings
  WHERE setting_key = 'official_contact_source_v1_applied'
);
START TRANSACTION;

INSERT IGNORE INTO settings (setting_key, setting_value, setting_type, verification_note) VALUES
('clinic_name','Sentra Clinic & Hospital','text','Official provider identity'),
('phone_primary','+91 93729 47075','text','Official Sentra homepage and doctor profiles'),
('phone_secondary','022 4605 7489','text','Official Sentra homepage and doctor profiles'),
('email','sentramalad@gmail.com','email','Official homepage and doctor profiles; dedicated contact route differs'),
('address','Shah Arcade 2, 002, First Floor, B Wing, Rani Sati Road, Malad East, Mumbai, Maharashtra 400097, India','textarea','Official Sentra homepage and contact details'),
('contact_details_verified','1','boolean','Official Sentra homepage and doctor profiles'),
('verification_notes','Address, phones, map search and primary email copied from official Sentra pages. The dedicated contact route lists a different email. General hours, fees, exact device models, registration numbers and named clinical review remain unconfirmed.','textarea','Official-source review 2026-11-13');

UPDATE settings
SET setting_value = 'Shah Arcade 2, 002, First Floor, B Wing, Rani Sati Road, Malad East, Mumbai, Maharashtra 400097, India',
    verification_note = 'Official Sentra homepage and contact details'
WHERE setting_key = 'address'
  AND @apply_official_contact_v1 = 1
  AND setting_value IN ('', 'Confirm');

UPDATE settings
SET setting_value = '+91 93729 47075',
    verification_note = 'Official Sentra homepage and doctor profiles'
WHERE setting_key = 'phone_primary'
  AND @apply_official_contact_v1 = 1
  AND setting_value IN ('', 'Confirm');

UPDATE settings
SET setting_value = '022 4605 7489',
    verification_note = 'Official Sentra homepage and doctor profiles'
WHERE setting_key = 'phone_secondary'
  AND @apply_official_contact_v1 = 1
  AND setting_value IN ('', 'Confirm');

UPDATE settings
SET setting_value = 'sentramalad@gmail.com',
    verification_note = 'Official homepage and doctor profiles; dedicated contact route differs'
WHERE setting_key = 'email'
  AND @apply_official_contact_v1 = 1
  AND setting_value IN ('', 'Confirm');

UPDATE settings
SET setting_value = '1',
    verification_note = 'Official-source contact values applied 2026-11-13; general hours and other unlisted details remain unverified'
WHERE setting_key = 'contact_details_verified'
  AND @apply_official_contact_v1 = 1
  AND setting_value IN ('', '0', 'Confirm');

UPDATE settings
SET setting_value = 'Address, phones, map search and primary email copied from official Sentra pages. The dedicated contact route lists a different email. General hours, fees, exact device models, registration numbers and named clinical review remain unconfirmed.',
    verification_note = 'Official-source review 2026-11-13'
WHERE setting_key = 'verification_notes'
  AND @apply_official_contact_v1 = 1
  AND setting_value IN (
    '',
    'Confirm service/device availability, business hours, prices, credentials and named clinical review before launch.',
    'Confirm doctor spelling, service/device availability, business hours, prices, credentials and clinical review before launch.'
  );

INSERT IGNORE INTO settings (setting_key, setting_value, setting_type, verification_note)
VALUES ('official_contact_source_v1_applied','1','boolean','One-time official contact-source migration');

COMMIT;
