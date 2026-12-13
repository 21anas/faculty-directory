-- Sample data for demonstration and testing.
-- All universities and people below are fictional.
USE faculty_directory;

-- Default administrator: username "admin", password "Admin@123" (change after first sign-in)
INSERT INTO admin (username, password_hash, full_name) VALUES
('admin', '$2y$10$w9Vlp/ubv26Pb.diDuXvvOqlzStRmh7iaIcaJ8OPPN5ou15Z3q4L2', 'System Administrator');

INSERT INTO university (university_id, name) VALUES
(1, 'Nile Valley University'),
(2, 'Delta Institute of Technology'),
(3, 'Red Sea University');

INSERT INTO department (department_id, university_id, name) VALUES
(1, 1, 'Computer Science'),
(2, 1, 'Information Systems'),
(3, 1, 'Mathematics'),
(4, 2, 'Software Engineering'),
(5, 2, 'Artificial Intelligence'),
(6, 2, 'Electrical Engineering'),
(7, 3, 'Computer Science'),
(8, 3, 'Business Administration'),
(9, 3, 'Physics');

INSERT INTO course (course_id, university_id, course_code, name) VALUES
(1, 1, 'CS101', 'Introduction to Programming'),
(2, 1, 'CS210', 'Data Structures'),
(3, 1, 'CS330', 'Database Systems'),
(4, 1, 'IS240', 'Systems Analysis and Design'),
(5, 1, 'MA201', 'Linear Algebra'),
(6, 1, 'CS450', 'Machine Learning'),
(7, 2, 'SE201', 'Software Engineering 1'),
(8, 2, 'SE302', 'Software Testing'),
(9, 2, 'AI310', 'Deep Learning'),
(10, 2, 'AI220', 'Artificial Intelligence Fundamentals'),
(11, 2, 'EE205', 'Digital Logic Design'),
(12, 2, 'SE410', 'Software Architecture'),
(13, 3, 'CS120', 'Web Development'),
(14, 3, 'CS340', 'Computer Networks'),
(15, 3, 'BA150', 'Principles of Management'),
(16, 3, 'PH101', 'General Physics'),
(17, 3, 'CS360', 'Information Security');

INSERT INTO expertise_area (expertise_id, name) VALUES
(1, 'Machine Learning'), (2, 'Databases'), (3, 'Software Architecture'),
(4, 'Computer Vision'), (5, 'Natural Language Processing'), (6, 'Cybersecurity'),
(7, 'Embedded Systems'), (8, 'Operations Research'), (9, 'Human-Computer Interaction'),
(10, 'Quantum Physics'), (11, 'Distributed Systems'), (12, 'Software Testing');

INSERT INTO professional_interest (interest_id, name) VALUES
(1, 'Open Source'), (2, 'Healthcare AI'), (3, 'Smart Cities'), (4, 'Education Technology'),
(5, 'Entrepreneurship'), (6, 'Renewable Energy'), (7, 'Data Privacy'), (8, 'Robotics'),
(9, 'Cloud Computing'), (10, 'Accessibility');

INSERT INTO faculty (faculty_id, department_id, name, title, email, biography, published) VALUES
(1, 1, 'Dr. Laila Hassan', 'Professor', 'laila.hassan@nvu.example.edu', 'Leads the machine learning group and supervises graduate research on medical imaging.', TRUE),
(2, 1, 'Dr. Omar Farouk', 'Associate Professor', 'omar.farouk@nvu.example.edu', 'Works on query optimisation and large-scale data management.', TRUE),
(3, 1, 'Eng. Nour Adel', 'Teaching Assistant', 'nour.adel@nvu.example.edu', 'Teaches programming labs and coaches the student programming team.', TRUE),
(4, 2, 'Dr. Karim Mansour', 'Assistant Professor', 'karim.mansour@nvu.example.edu', 'Researches information systems for hospitals and public services.', TRUE),
(5, 3, 'Dr. Salma Youssef', 'Professor', 'salma.youssef@nvu.example.edu', 'Applied mathematician working on optimisation models for logistics.', TRUE),
(6, 1, 'Dr. Tamer Nabil', 'Lecturer', 'tamer.nabil@nvu.example.edu', 'Profile under review.', FALSE),
(7, 4, 'Dr. Mona Ibrahim', 'Professor', 'mona.ibrahim@dit.example.edu', 'Teaches software engineering and studies requirements quality in student projects.', TRUE),
(8, 4, 'Dr. Hany Saleh', 'Associate Professor', 'hany.saleh@dit.example.edu', 'Specialises in software testing and continuous integration.', TRUE),
(9, 5, 'Dr. Yasmin Gamal', 'Assistant Professor', 'yasmin.gamal@dit.example.edu', 'Works on Arabic natural language processing and speech.', TRUE),
(10, 5, 'Dr. Ahmed Zaki', 'Professor', 'ahmed.zaki@dit.example.edu', 'Computer vision researcher focusing on agriculture and drones.', TRUE),
(11, 6, 'Dr. Rania Fathy', 'Associate Professor', 'rania.fathy@dit.example.edu', 'Designs low-power embedded controllers for solar systems.', TRUE),
(12, 4, 'Eng. Mostafa Ali', 'Teaching Assistant', 'mostafa.ali@dit.example.edu', 'Assists in software architecture and testing courses.', TRUE),
(13, 7, 'Dr. Heba Mahmoud', 'Associate Professor', 'heba.mahmoud@rsu.example.edu', 'Network security researcher and certified ethical hacker.', TRUE),
(14, 7, 'Dr. Sherif Kamal', 'Assistant Professor', 'sherif.kamal@rsu.example.edu', 'Teaches web development and builds accessible web tools.', TRUE),
(15, 8, 'Dr. Dina Samir', 'Professor', 'dina.samir@rsu.example.edu', 'Studies technology start-ups and innovation management.', TRUE),
(16, 9, 'Dr. Waleed Hamdy', 'Professor', 'waleed.hamdy@rsu.example.edu', 'Theoretical physicist working on quantum information.', TRUE),
(17, 7, 'Eng. Farida Osama', 'Teaching Assistant', 'farida.osama@rsu.example.edu', 'Supports networking labs and the campus cloud lab.', TRUE),
(18, 5, 'Dr. Khaled Ramzy', 'Lecturer', 'khaled.ramzy@dit.example.edu', 'Profile under review.', FALSE);

INSERT INTO faculty_course (faculty_id, course_id) VALUES
(1, 6), (1, 5), (2, 3), (2, 2), (3, 1), (3, 2), (4, 4), (5, 5), (6, 1),
(7, 7), (7, 12), (8, 8), (8, 7), (9, 10), (9, 9), (10, 9), (11, 11), (12, 12), (12, 8),
(13, 17), (13, 14), (14, 13), (15, 15), (16, 16), (17, 14), (18, 10);

INSERT INTO faculty_expertise (faculty_id, expertise_id) VALUES
(1, 1), (1, 4), (2, 2), (2, 11), (3, 2), (4, 9), (4, 2), (5, 8), (6, 2),
(7, 3), (7, 12), (8, 12), (9, 5), (9, 1), (10, 4), (10, 1), (11, 7), (12, 3), (12, 12),
(13, 6), (13, 11), (14, 9), (15, 8), (16, 10), (17, 11), (18, 1);

INSERT INTO faculty_interest (faculty_id, interest_id) VALUES
(1, 2), (1, 1), (2, 9), (3, 4), (4, 2), (4, 7), (5, 3), (7, 4), (7, 1), (8, 1),
(9, 4), (10, 8), (10, 3), (11, 6), (12, 9), (13, 7), (14, 10), (14, 4), (15, 5),
(16, 6), (17, 9), (18, 2);
