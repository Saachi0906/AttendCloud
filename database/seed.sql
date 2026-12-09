
USE attendcloud;

INSERT IGNORE INTO settings
(setting_key, setting_value)
VALUES
('application_name', 'AttendCloud'),
('institution_name', 'Demo Institute of Technology'),
('attendance_threshold', '75'),
('check_in_start', '08:00:00'),
('late_after', '09:15:00'),
('check_out_time', '16:00:00'),
('timezone', 'Asia/Kolkata');
