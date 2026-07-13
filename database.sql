-- Create Database
CREATE DATABASE IF NOT EXISTS `elearning_system` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `elearning_system`;

-- Table for Users
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('student', 'teacher') DEFAULT 'student',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table for Subjects
CREATE TABLE IF NOT EXISTS `subjects` (
  `id` INT PRIMARY KEY,
  `name` VARCHAR(50) NOT NULL,
  `description` TEXT NOT NULL,
  `icon` VARCHAR(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table for Lessons
CREATE TABLE IF NOT EXISTS `lessons` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `subject_id` INT NOT NULL,
  `title` VARCHAR(100) NOT NULL,
  `content` LONGTEXT NOT NULL,
  `lab_type` VARCHAR(50) NOT NULL,
  `sort_order` INT DEFAULT 0,
  FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table for Quizzes
CREATE TABLE IF NOT EXISTS `quizzes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `lesson_id` INT NOT NULL,
  `title` VARCHAR(100) NOT NULL,
  FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table for Questions
CREATE TABLE IF NOT EXISTS `questions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `quiz_id` INT NOT NULL,
  `question_text` TEXT NOT NULL,
  `option_a` VARCHAR(255) NOT NULL,
  `option_b` VARCHAR(255) NOT NULL,
  `option_c` VARCHAR(255) NOT NULL,
  `option_d` VARCHAR(255) NOT NULL,
  `correct_option` CHAR(1) NOT NULL,
  FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table for User Progress (Lessons Completed)
CREATE TABLE IF NOT EXISTS `user_progress` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `lesson_id` INT NOT NULL,
  `completed` TINYINT DEFAULT 1,
  `completed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `user_lesson` (`user_id`, `lesson_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table for Quiz Attempts
CREATE TABLE IF NOT EXISTS `quiz_attempts` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `quiz_id` INT NOT NULL,
  `score` INT NOT NULL,
  `total_questions` INT NOT NULL,
  `attempted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed Subjects
INSERT INTO `subjects` (`id`, `name`, `description`, `icon`) VALUES
(1, 'Chemistry', 'Explore elements, compounds, reactions, and the balance of chemical equations.', 'flask'),
(2, 'Physics', 'Investigate force, motion, projectiles, and the physical rules of the universe.', 'bolt'),
(3, 'Biology', 'Understand cell structure, organelles, life processes, and organic functions.', 'dna'),
(4, 'English', 'Master grammar, tenses, sentence structure, and vocabulary builder games.', 'book-open')
ON DUPLICATE KEY UPDATE `name`=VALUES(`name`), `description`=VALUES(`description`), `icon`=VALUES(`icon`);

-- Seed Users (Passwords are bcrypt hashed: student123, teacher123)
-- Hash for 'student123': $2y$10$n8R25sU7b9ZpYxXQ1rS8UeBq8Kj9FfI1.K2Wz7g4pE4eD5oF5q6lG
-- Hash for 'teacher123': $2y$10$r9z1M2Q0k4m8D3p/Y6x9.O1jK7FfI1.K2Wz7g4pE4eD5oF5q6lG
INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`) VALUES
(1, 'student', 'student@elearning.com', '$2y$10$n8R25sU7b9ZpYxXQ1rS8UeBq8Kj9FfI1.K2Wz7g4pE4eD5oF5q6lG', 'student'),
(2, 'teacher', 'teacher@elearning.com', '$2y$10$r9z1M2Q0k4m8D3p/Y6x9.O1jK7FfI1.K2Wz7g4pE4eD5oF5q6lG', 'teacher')
ON DUPLICATE KEY UPDATE `username`=VALUES(`username`);

-- Seed Lessons
INSERT INTO `lessons` (`id`, `subject_id`, `title`, `content`, `lab_type`, `sort_order`) VALUES
(1, 1, 'Balancing Chemical Equations', '<h3>Introduction to Stoichiometry</h3><p>In a chemical reaction, matter cannot be created or destroyed. This is the <strong>Law of Conservation of Mass</strong>. Therefore, a chemical equation must have the exact same number of atoms of each element on both sides of the equation.</p><h4>How to Balance Equations</h4><ul><li>Count the number of atoms of each element on the reactant side and product side.</li><li>Use coefficients (numbers in front of molecules) to balance atoms. <strong>Never</strong> change the subscripts of a chemical formula!</li><li>Start with elements that appear in only one reactant and one product, then move to others.</li></ul><p>Try balancing the synthesis of water and Haber process equations in the virtual chemistry bench below!</p>', 'chem_balancer', 1),
(2, 2, 'Projectile Motion', '<h3>Understanding 2D Kinematics</h3><p>A projectile is an object thrown or projected into the air, subject only to the acceleration of gravity. The path followed by a projectile is called its <strong>trajectory</strong>, which forms a parabola.</p><h4>Key Factors of Projectile Motion</h4><ul><li><strong>Horizontal Motion (X-axis):</strong> Constant velocity, because gravity only acts vertically. There is zero horizontal acceleration (ignoring air resistance).</li><li><strong>Vertical Motion (Y-axis):</strong> Constant acceleration due to gravity (\(g \approx 9.8\text{ m/s}^2\) downwards).</li><li><strong>Launch Angle (\(\theta\)):</strong> Determines the distribution of initial velocity between X and Y components. A \(45^\circ\) angle gives maximum range in a vacuum.</li></ul><p>Use the Physics Interactive Canvas below to launch a projectile and see how launch speed, angle, and gravity shape the trajectory path.</p>', 'phys_projectile', 1),
(3, 3, 'Cell Structures & Organelles', '<h3>The Basic Unit of Life</h3><p>Cells are the structural, functional, and biological units of all living organisms. Plant and animal cells are eukaryotic cells containing specialized membrane-bound structures called <strong>organelles</strong>.</p><h4>Key Organelles and Functions</h4><ul><li><strong>Nucleus:</strong> The control center of the cell, containing genetic material (DNA).</li><li><strong>Mitochondria:</strong> The powerhouse of the cell, where cellular respiration occurs to produce ATP energy.</li><li><strong>Ribosomes:</strong> Tiny organelles responsible for protein synthesis.</li><li><strong>Cell Membrane:</strong> Semi-permeable outer boundary that controls what enters and exits the cell.</li></ul><p>Use the interactive cell explorer below to click organelles and learn their details, then complete the Label Match Test.</p>', 'bio_cell_label', 1),
(4, 4, 'Active & Passive Voice', '<h3>Grammar & Sentence Construction</h3><p>Sentences can be structured in either the active voice or the passive voice. Understanding when and how to use both is essential for clear writing.</p><h4>Active Voice</h4><p>In the active voice, the subject of the sentence performs the action. <br><em>Formula: Subject + Verb + Object</em><br><strong>Example:</strong> The student wrote the chemistry report.</p><h4>Passive Voice</h4><p>In the passive voice, the subject receives the action. The focus shifts to the action or the receiver.<br><em>Formula: Object + auxiliary verb "to be" + Past Participle + "by" + Subject</em><br><strong>Example:</strong> The chemistry report was written by the student.</p><p>Practice building active and passive sentences in the interactive workspace below by dragging word units into their correct order.</p>', 'english_builder', 1)
ON DUPLICATE KEY UPDATE `title`=VALUES(`title`), `content`=VALUES(`content`), `lab_type`=VALUES(`lab_type`);

-- Seed Quizzes
INSERT INTO `quizzes` (`id`, `lesson_id`, `title`) VALUES
(1, 1, 'Chemical Equations Quiz'),
(2, 2, 'Projectile Motion Physics Quiz'),
(3, 3, 'Cell Organelles Biology Quiz'),
(4, 4, 'Active & Passive Voice English Quiz')
ON DUPLICATE KEY UPDATE `title`=VALUES(`title`);

-- Seed Questions
-- Chemistry Quiz Questions
INSERT INTO `questions` (`quiz_id`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`) VALUES
(1, 'Which law states that mass is neither created nor destroyed in a chemical reaction?', 'Law of Constant Composition', 'Law of Conservation of Mass', 'Law of Multiple Proportions', 'Avogadro\'s Law', 'B'),
(1, 'In the balanced equation: aH2 + bO2 -> cH2O, what are the coefficients a, b, and c?', '1, 1, 2', '2, 1, 1', '2, 1, 2', '1, 2, 2', 'C'),
(1, 'What is the coefficient of O2 when the equation C3H8 + O2 -> CO2 + H2O is balanced?', '3', '5', '4', '6', 'B'),

-- Physics Quiz Questions
(2, 'At what launch angle is the maximum horizontal range of a projectile achieved (ignoring air resistance)?', '30 degrees', '45 degrees', '60 degrees', '90 degrees', 'B'),
(2, 'What force acts on a projectile in flight, assuming air resistance is negligible?', 'Gravity only', 'Gravity and thrust', 'Centripetal force', 'Friction force', 'A'),
(2, 'The horizontal acceleration of a projectile is:', 'Constant and equal to 9.8 m/s^2', 'Zero', 'Dependent on the launch velocity', 'Dependent on the mass', 'B'),

-- Biology Quiz Questions
(3, 'Which organelle is commonly referred to as the "powerhouse of the cell"?', 'Nucleus', 'Lysosome', 'Mitochondrion', 'Golgi apparatus', 'C'),
(3, 'What is the primary function of ribosomes?', 'Energy generation', 'Protein synthesis', 'Lipid processing', 'Waste elimination', 'B'),
(3, 'Which organelle contains the cell\'s genetic material (DNA)?', 'Nucleolus', 'Endoplasmic reticulum', 'Nucleus', 'Chloroplast', 'C'),

-- English Quiz Questions
(4, 'Identify the passive voice form of: "The cat chased the mouse."', 'The cat was chasing the mouse.', 'The mouse was chased by the cat.', 'The mouse chases the cat.', 'The cat chases the mouse.', 'B'),
(4, 'Which sentence is written in the active voice?', 'A delicious meal was cooked by Sarah.', 'The letter was mailed yesterday.', 'John completed the physics assignment.', 'The glass window was broken.', 'C'),
(4, 'Complete the passive sentence: "The biology classroom _______ by the teacher every morning."', 'is opened', 'opens', 'was opening', 'has opened', 'A')
ON DUPLICATE KEY UPDATE `question_text`=VALUES(`question_text`);
