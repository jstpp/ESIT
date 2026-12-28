SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+01:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- --------------------------------------------------------

--
-- Table structure for table `ALG_TEST_LIST`
--

CREATE TABLE `ALG_TEST_LIST` (
  `TEST_ID` int(11) NOT NULL,
  `test_author_id` char(36) NOT NULL,
  `problem_id` int(11) NOT NULL,
  `max_time` double NOT NULL,
  `max_memory` int(11) NOT NULL,
  `weight` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ARTICLES`
--

CREATE TABLE `ARTICLES` (
  `id` int(11) NOT NULL,
  `contentset_pos` int(11) NOT NULL DEFAULT 0,
  `title` text NOT NULL,
  `author` text NOT NULL,
  `time` datetime NOT NULL DEFAULT current_timestamp(),
  `content` text NOT NULL,
  `image_path` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `LOGS`
--

CREATE TABLE `LOGS` (
  `id` int(11) NOT NULL,
  `category` text NOT NULL,
  `ip` text NOT NULL,
  `time` datetime NOT NULL DEFAULT current_timestamp(),
  `content` text NOT NULL,
  `details` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `NOTIFICATIONS`
--

CREATE TABLE `NOTIFICATIONS` (
  `NOTIFICATION_ID` int(11) NOT NULL,
  `user_id` char(36) NOT NULL,
  `time` datetime NOT NULL DEFAULT current_timestamp(),
  `content` text NOT NULL,
  `type` text NOT NULL DEFAULT ('info'),
  `is_delivered` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `PORTAL_RESOURCES`
--

CREATE TABLE `PORTAL_RESOURCES` (
  `RESOURCE_ID` int(11) NOT NULL,
  `resource_type` text NOT NULL DEFAULT ('documents'),
  `resource_name` text NOT NULL,
  `resource_path` text NOT NULL,
  `resource_comment` text NOT NULL DEFAULT ('#'),
  `is_actual` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `MISC`
--

CREATE TABLE `MISC` (
  `MISC_ID` int(11) NOT NULL,
  `misc_name` text NOT NULL,
  `misc_value` text NOT NULL DEFAULT ('-')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `PLUGINS`
--

CREATE TABLE `PLUGINS` (
  `VALUE_ID` int(11) NOT NULL,
  `plugin_name` text NOT NULL,
  `value_category` text NOT NULL DEFAULT ('misc'),
  `value` text NOT NULL DEFAULT ('-')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `CONTENT`
--

CREATE TABLE `CONTENT` (
  `CONTENT_ID` int(11) NOT NULL,
  `title` text NOT NULL,
  `author_id` char(36) NOT NULL,
  `type` int(11) NOT NULL,
  `maxattempts` int(11) NOT NULL,
  `maxpoints` int(11) NOT NULL,
  `problemset` int(11) NOT NULL,
  `publish_time` datetime NOT NULL DEFAULT current_timestamp(),
  `result_publish_time` datetime NOT NULL DEFAULT current_timestamp(),
  `isarchived` int(11) NOT NULL,
  `comment` text NOT NULL DEFAULT ('-'),
  `stars` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Table structure for table `CONTENT_CTF`
--

CREATE TABLE `CONTENT_CTF` (
  `CONTENT_ID` int(11) NOT NULL,
  `mode` int(11) NOT NULL DEFAULT 1,
  `exposed_port` int(11) NOT NULL DEFAULT -1,
  `exposure_time` int(11) NOT NULL DEFAULT 10 -- Exposure time in minutes
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `CTF_SESSIONS`
--

CREATE TABLE `CTF_SESSIONS` (
  `SESSION_ID` int(11) NOT NULL,
  `content_id` int(11) NOT NULL,
  `user_id` char(36) NOT NULL,
  `request_time` datetime NOT NULL DEFAULT current_timestamp(),
  `start_time` datetime NOT NULL DEFAULT current_timestamp(),
  `end_time` datetime NOT NULL DEFAULT current_timestamp(),
  `access_url` text NOT NULL DEFAULT ('-')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `CHANNELS`
--

CREATE TABLE `CHANNELS` (
  `CHANNEL_ID` int(11) NOT NULL,
  `title` text NOT NULL,
  `author_id` char(36) NOT NULL,
  `description` text NOT NULL DEFAULT ('Channel'),
  `img_path` text NOT NULL DEFAULT ('../img/placeholder.jpeg'),
  `publish_time` datetime NOT NULL DEFAULT current_timestamp(),
  `layout` text NOT NULL DEFAULT ('{}'),
  `isarchived` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `PROBLEMSETS`
--

CREATE TABLE `PROBLEMSETS` (
  `SET_ID` int(11) NOT NULL,
  `title` text NOT NULL,
  `author_id` char(36) NOT NULL,
  `channel_id` int(11) NOT NULL,
  `depends_on` text NOT NULL DEFAULT ('{"type":"none", "id":"none"}'),
  `publish_time` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `RESULTS`
--

CREATE TABLE `RESULTS` (
  `RESULT_ID` int(11) NOT NULL,
  `submission_id` int(11) NOT NULL,
  `test_id` int(11) NOT NULL,
  `content` longtext NOT NULL,
  `time` text NOT NULL DEFAULT ('0'),
  `memory` text DEFAULT NULL,
  `comment` longtext NOT NULL,
  `returncode` int(11) NOT NULL DEFAULT -1,
  `anws_correct` int(11) NOT NULL DEFAULT 0,
  `anws_wrong` int(11) NOT NULL DEFAULT 0,
  `anws_resource` int(11) NOT NULL DEFAULT 0,
  `anws_syserror` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `SUBMISSIONS`
--

CREATE TABLE `SUBMISSIONS` (
  `SUBMISSION_ID` int(11) NOT NULL,
  `problem_id` int(11) NOT NULL,
  `problemset_id` int(11) NOT NULL,
  `user_id` char(36) NOT NULL,
  `submission_time` datetime NOT NULL DEFAULT current_timestamp(),
  `verification_time` datetime NOT NULL,
  `score` int(11) NOT NULL,
  `score_percentage` int(11) NOT NULL,
  `submission_lang` text NOT NULL DEFAULT ('n/a'),
  `mode` int(11) NOT NULL DEFAULT 1,
  `is_in_dlq` int(11) NOT NULL DEFAULT 0,
  `content` longtext NOT NULL DEFAULT ('-'),
  `comment` longtext NOT NULL DEFAULT ('-')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `TERMS`
--

CREATE TABLE `TERMS` (
  `TERM_ID` int(11) NOT NULL,
  `term_name` text NOT NULL,
  `term_begin` datetime NOT NULL DEFAULT current_timestamp(),
  `term_end` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `TEST_QUESTIONS`
--

CREATE TABLE `TEST_QUESTIONS` (
  `QUESTION_ID` int(11) NOT NULL,
  `problem_id` int(11) NOT NULL,
  `question` text NOT NULL DEFAULT ('-'),
  `answers` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `USERS`
--

CREATE TABLE `USERS` (
  `USER_ID` char(36) NOT NULL,
  `username` varchar(255) NOT NULL,
  `password` text NOT NULL,
  `mail` varchar(320) NOT NULL,
  `joined` datetime NOT NULL DEFAULT current_timestamp(),
  `lastlogin` datetime NOT NULL DEFAULT current_timestamp(),
  `name` varchar(255) NOT NULL,
  `surname` varchar(320) NOT NULL,
  `2fa_secret` varchar(255) NOT NULL DEFAULT ('-'),
  `settings` text NOT NULL DEFAULT ('{"code_editor_theme":"dracula.css","dark_mode":"1"}')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `USERS_PERMISSIONS`
--

CREATE TABLE `USERS_PERMISSIONS` (
  `PERMISSION_ID` int(11) NOT NULL,
  `user_id` char(36) NOT NULL,
  `permission` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ORGANIZATIONS`
--

CREATE TABLE `ORGANIZATIONS` (
  `ORG_ID` int(11) NOT NULL,
  `organization_name` varchar(255) NOT NULL,
  `organization_description` text NOT NULL,
  `organization_socialmedia` text NOT NULL DEFAULT ('{}'),
  `organization_verified` boolean NOT NULL DEFAULT 0,
  `organization_mail` varchar(320) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ORGANIZATIONS_MEMBERS`
--

CREATE TABLE `ORGANIZATIONS_MEMBERS` (
  `MEMBERSHIP_ID` int(11) NOT NULL,
  `org_id` int(11) NOT NULL,
  `user_id` char(36) NOT NULL,
  `role` varchar(255) NOT NULL DEFAULT ('member')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ORGANIZATIONS_PERMISSIONS`
--

CREATE TABLE `ORGANIZATIONS_PERMISSIONS` (
  `PERMISSION_ID` int(11) NOT NULL,
  `org_id` char(36) NOT NULL,
  `permission` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ORGANIZATIONS_INVITATIONS`
--

CREATE TABLE `ORGANIZATIONS_INVITATIONS` (
  `INVITATION_ID` int(11) NOT NULL,
  `org_id` int(11) NOT NULL,
  `url` text NOT NULL,
  `key` text NOT NULL,
  `expires_after_n_secs` int(11) NOT NULL DEFAULT 3600,
  `expires_after_n_usages` int(11) NOT NULL DEFAULT 1,
  `usages` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ROLES`
--

CREATE TABLE `ROLES` (
  `ROLE_ID` int(11) NOT NULL,
  `role_name` text NOT NULL,
  `description` text NOT NULL,
  `icon` text NOT NULL,
  `color` text NOT NULL,
  `priority` int(11) NOT NULL DEFAULT 100
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `AFFILIATION`
--

CREATE TABLE `AFFILIATION` (
  `AFFILIATION_ID` int(11) NOT NULL,
  `user_id` char(36) NOT NULL,
  `role_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `PERMISSIONS`
--

CREATE TABLE `PERMISSIONS` (
  `PERMISSION_ID` int(11) NOT NULL,
  `role_id` int(11) NOT NULL,
  `permission` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `FOLLOWS`
--

CREATE TABLE `FOLLOWS` (
  `FOLLOW_ID` int(11) NOT NULL,
  `channel_id` int(11) NOT NULL,
  `user_id` char(36) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `STARS`
--

CREATE TABLE `STARS` (
  `STAR_ID` int(11) NOT NULL,
  `content_id` int(11) NOT NULL,
  `user_id` char(36) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `REEVALUATION_REQUESTS`
--

CREATE TABLE `REEVALUATION_REQUESTS` (
  `REQUEST_ID` int(11) NOT NULL,
  `user_id` char(36) NOT NULL,
  `submission_id` int(11) NOT NULL,
  `comment` text NOT NULL DEFAULT ('Comment not defined.')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `PASSWORD_RECOVERY`
--

CREATE TABLE `PASSWORD_RECOVERY` (
  `REQUEST_ID` int(11) NOT NULL,
  `token` varchar(255) NOT NULL, 
  `mail` varchar(255) NOT NULL, 
  `request_time` datetime NOT NULL DEFAULT current_timestamp(),
  `expiration_time` datetime NOT NULL DEFAULT (CURRENT_TIMESTAMP + INTERVAL 12 HOUR)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `NETWORK_LOG`
--

CREATE TABLE `NETWORK_LOG` (
  `LOG_ID` int(11) NOT NULL,
  `device_name` varchar(255) NOT NULL, 
  `device_type` varchar(255) NOT NULL, 
  `ip_address` varchar(255) NOT NULL, 
  `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
  `cpu_total` decimal(10, 2) NOT NULL,
  `cpu_free` decimal(10, 2) NOT NULL,
  `mem_total` int(11) NOT NULL,
  `mem_free` int(11) NOT NULL,
  `heartbeat` decimal(6, 2) NOT NULL,
  `misc` text NOT NULL DEFAULT ('{}')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Indexes for table dumps
--

--
-- Indexes for table `ALG_TEST_LIST`
--
ALTER TABLE `ALG_TEST_LIST`
  ADD PRIMARY KEY (`TEST_ID`),
  ADD KEY `tests_problem_id` (`problem_id`),
  ADD KEY `tests_author_id` (`test_author_id`);

--
-- Indexes for table `ARTICLES`
--
ALTER TABLE `ARTICLES`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `NOTIFICATIONS`
--
ALTER TABLE `NOTIFICATIONS`
  ADD PRIMARY KEY (`NOTIFICATION_ID`),
  ADD KEY `notifications_user_id` (`user_id`);

--
-- Indexes for table `PORTAL_RESOURCES`
--
ALTER TABLE `PORTAL_RESOURCES`
  ADD PRIMARY KEY (`RESOURCE_ID`);

--
-- Indexes for table `LOGS`
--
ALTER TABLE `LOGS`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `MISC`
--
ALTER TABLE `MISC`
  ADD PRIMARY KEY (`MISC_ID`);

--
-- Indexes for table `PLUGINS`
--
ALTER TABLE `PLUGINS`
  ADD PRIMARY KEY (`VALUE_ID`);

--
-- Indexes for table `CONTENT`
--
ALTER TABLE `CONTENT`
  ADD PRIMARY KEY (`CONTENT_ID`),
  ADD KEY `problemset_id` (`problemset`),
  ADD KEY `author_id` (`author_id`);

--
-- Indexes for table `CONTENT_CTF`
--
ALTER TABLE `CONTENT_CTF`
  ADD PRIMARY KEY (`CONTENT_ID`);

--
-- Indexes for table `CTF_SESSIONS`
--
ALTER TABLE `CTF_SESSIONS`
  ADD PRIMARY KEY (`SESSION_ID`),
  ADD KEY `ctf_cid` (`content_id`);

--
-- Indexes for table `CHANNELS`
--
ALTER TABLE `CHANNELS`
  ADD PRIMARY KEY (`CHANNEL_ID`),
  ADD KEY `author_2_id` (`author_id`);

--
-- Indexes for table `PROBLEMSETS`
--
ALTER TABLE `PROBLEMSETS`
  ADD PRIMARY KEY (`SET_ID`),
  ADD KEY `author_3_id` (`author_id`),
  ADD KEY `channel_of_problemset` (`channel_id`);

--
-- Indexes for table `RESULTS`
--
ALTER TABLE `RESULTS`
  ADD PRIMARY KEY (`RESULT_ID`),
  ADD KEY `result_submission_id` (`submission_id`);

--
-- Indexes for table `SUBMISSIONS`
--
ALTER TABLE `SUBMISSIONS`
  ADD PRIMARY KEY (`SUBMISSION_ID`),
  ADD KEY `submission_problem_id` (`problem_id`),
  ADD KEY `submission_user_id` (`user_id`),
  ADD KEY `submission_problemset_id` (`problemset_id`);

--
-- Indexes for table `TERMS`
--
ALTER TABLE `TERMS`
  ADD PRIMARY KEY (`TERM_ID`);

--
-- Indexes for table `TEST_QUESTIONS`
--
ALTER TABLE `TEST_QUESTIONS`
  ADD PRIMARY KEY (`QUESTION_ID`),
  ADD KEY `question_problem_id` (`problem_id`);

--
-- Indexes for table `USERS`
--
ALTER TABLE `USERS`
  ADD PRIMARY KEY (`USER_ID`);

--
-- Indexes for table `USERS_PERMISSIONS`
--
ALTER TABLE `USERS_PERMISSIONS`
  ADD PRIMARY KEY (`PERMISSION_ID`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `ORGANIZATIONS_PERMISSIONS`
--
ALTER TABLE `ORGANIZATIONS_PERMISSIONS`
  ADD PRIMARY KEY (`PERMISSION_ID`),
  ADD KEY `org_id` (`org_id`);

--
-- Indexes for table `ORGANIZATIONS`
--
ALTER TABLE `ORGANIZATIONS`
  ADD PRIMARY KEY (`ORG_ID`);

--
-- Indexes for table `ORGANIZATIONS_MEMBERS`
--
ALTER TABLE `ORGANIZATIONS_MEMBERS`
  ADD PRIMARY KEY (`MEMBERSHIP_ID`),
  ADD KEY `org_id` (`org_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `ORGANIZATIONS_INVITATIONS`
--
ALTER TABLE `ORGANIZATIONS_INVITATIONS`
  ADD PRIMARY KEY (`INVITATION_ID`),
  ADD KEY `org_id` (`org_id`);

--
-- Indexes for table `ROLES`
--
ALTER TABLE `ROLES`
  ADD PRIMARY KEY (`ROLE_ID`);

--
-- Indexes for table `AFFILIATION`
--
ALTER TABLE `AFFILIATION`
  ADD PRIMARY KEY (`AFFILIATION_ID`),
  ADD KEY `aff_user_id` (`user_id`),
  ADD KEY `aff_role_id` (`role_id`);

--
-- Indexes for table `PERMISSIONS`
--
ALTER TABLE `PERMISSIONS`
  ADD PRIMARY KEY (`PERMISSION_ID`),
  ADD KEY `permission_role_id` (`role_id`);

--
-- Indexes for table `FOLLOWS`
--
ALTER TABLE `FOLLOWS`
  ADD PRIMARY KEY (`FOLLOW_ID`),
  ADD KEY `fol_user_id` (`user_id`),
  ADD KEY `fol_channel_id` (`channel_id`);

--
-- Indexes for table `STARS`
--
ALTER TABLE `STARS`
  ADD PRIMARY KEY (`STAR_ID`),
  ADD KEY `sta_user_id` (`user_id`),
  ADD KEY `sta_content_id` (`content_id`);

--
-- Indexes for table `REEVALUATION_REQUESTS`
--
ALTER TABLE `REEVALUATION_REQUESTS`
  ADD PRIMARY KEY (`REQUEST_ID`),
  ADD KEY `rer_user_id` (`user_id`),
  ADD KEY `rer_submission_id` (`submission_id`);

--
-- Indexes for table `PASSWORD_RECOVERY`
--
ALTER TABLE `PASSWORD_RECOVERY`
  ADD PRIMARY KEY (`REQUEST_ID`);

--
-- Indexes for table `NETWORK_LOG`
--
ALTER TABLE `NETWORK_LOG`
  ADD PRIMARY KEY (`LOG_ID`);

--
-- AUTO_INCREMENT & UUIDs for dumped tables
--

--
-- AUTO_INCREMENT for table `ALG_TEST_LIST`
--
ALTER TABLE `ALG_TEST_LIST`
  MODIFY `TEST_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ARTICLES`
--
ALTER TABLE `ARTICLES`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `NOTIFICATIONS`
--
ALTER TABLE `NOTIFICATIONS`
  MODIFY `NOTIFICATION_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `PORTAL_RESOURCES`
--
ALTER TABLE `PORTAL_RESOURCES`
  MODIFY `RESOURCE_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `LOGS`
--
ALTER TABLE `LOGS`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `MISC`
--
ALTER TABLE `MISC`
  MODIFY `MISC_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `PLUGINS`
--
ALTER TABLE `PLUGINS`
  MODIFY `VALUE_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `CONTENT`
--
ALTER TABLE `CONTENT`
  MODIFY `CONTENT_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `CHANNELS`
--
ALTER TABLE `CHANNELS`
  MODIFY `CHANNEL_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `PROBLEMSETS`
--
ALTER TABLE `PROBLEMSETS`
  MODIFY `SET_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `RESULTS`
--
ALTER TABLE `RESULTS`
  MODIFY `RESULT_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `SUBMISSIONS`
--
ALTER TABLE `SUBMISSIONS`
  MODIFY `SUBMISSION_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `TERMS`
--
ALTER TABLE `TERMS`
  MODIFY `TERM_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `CTF_SESSIONS`
--
ALTER TABLE `CTF_SESSIONS`
  MODIFY `SESSION_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `TEST_QUESTIONS`
--
ALTER TABLE `TEST_QUESTIONS`
  MODIFY `QUESTION_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- UUID for table `USERS`
--
ALTER TABLE `USERS`
  MODIFY `USER_ID` char(36) NOT NULL DEFAULT (UUID());

--
-- AUTO_INCREMENT for table `USERS_PERMISSIONS`
--
ALTER TABLE `USERS_PERMISSIONS`
  MODIFY `PERMISSION_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ORGANIZATIONS_PERMISSIONS`
--
ALTER TABLE `ORGANIZATIONS_PERMISSIONS`
  MODIFY `PERMISSION_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ORGANIZATIONS`
--
ALTER TABLE `ORGANIZATIONS`
  MODIFY `ORG_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ORGANIZATIONS_MEMBERS`
--
ALTER TABLE `ORGANIZATIONS_MEMBERS`
  MODIFY `MEMBERSHIP_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ORGANIZATIONS_INVITATIONS`
--
ALTER TABLE `ORGANIZATIONS_INVITATIONS`
  MODIFY `INVITATION_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ROLES`
--
ALTER TABLE `ROLES`
  MODIFY `ROLE_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `PERMISSIONS`
--
ALTER TABLE `PERMISSIONS`
  MODIFY `PERMISSION_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `AFFILIATION`
--
ALTER TABLE `AFFILIATION`
  MODIFY `AFFILIATION_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `FOLLOWS`
--
ALTER TABLE `FOLLOWS`
  MODIFY `FOLLOW_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `STARS`
--
ALTER TABLE `STARS`
  MODIFY `STAR_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `REEVALUATION_REQUESTS`
--
ALTER TABLE `REEVALUATION_REQUESTS`
  MODIFY `REQUEST_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `PASSWORD_RECOVERY`
--
ALTER TABLE `PASSWORD_RECOVERY`
  MODIFY `REQUEST_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `NETWORK_LOG`
--
ALTER TABLE `NETWORK_LOG`
  MODIFY `LOG_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `USERS`
--
ALTER TABLE `USERS`
  ADD CONSTRAINT `unique_username` UNIQUE (`username`),
  ADD CONSTRAINT `unique_mail` UNIQUE (`mail`);
COMMIT;

--
-- Constraints for table `ALG_TEST_LIST`
--
ALTER TABLE `ALG_TEST_LIST`
  ADD CONSTRAINT `tests_author_id` FOREIGN KEY (`test_author_id`) REFERENCES `USERS` (`USER_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `tests_problem_id` FOREIGN KEY (`problem_id`) REFERENCES `CONTENT` (`CONTENT_ID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `NOTIFICATIONS`
--
ALTER TABLE `NOTIFICATIONS`
  ADD CONSTRAINT `notifications_user_id` FOREIGN KEY (`user_id`) REFERENCES `USERS` (`USER_ID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `CONTENT`
--
ALTER TABLE `CONTENT`
  ADD CONSTRAINT `author_id` FOREIGN KEY (`author_id`) REFERENCES `USERS` (`USER_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `problemset_id` FOREIGN KEY (`problemset`) REFERENCES `PROBLEMSETS` (`SET_ID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `CONTENT_CTF`
--
ALTER TABLE `CONTENT_CTF`
  ADD CONSTRAINT `ctf_info` FOREIGN KEY (`CONTENT_ID`) REFERENCES `CONTENT` (`CONTENT_ID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `USERS_PERMISSIONS`
--
ALTER TABLE `USERS_PERMISSIONS`
  ADD CONSTRAINT `user_id` FOREIGN KEY (`user_id`) REFERENCES `USERS` (`USER_ID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `ORGANIZATIONS_PERMISSIONS`
--
ALTER TABLE `ORGANIZATIONS_PERMISSIONS`
  ADD CONSTRAINT `org_id` FOREIGN KEY (`org_id`) REFERENCES `ORGANIZATIONS` (`ORG_ID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `CTF_SESSIONS`
--
ALTER TABLE `CTF_SESSIONS`
  ADD CONSTRAINT `ctf_bind` FOREIGN KEY (`content_id`) REFERENCES `CONTENT` (`CONTENT_ID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `CHANNELS`
--
ALTER TABLE `CHANNELS`
  ADD CONSTRAINT `author_2_id` FOREIGN KEY (`author_id`) REFERENCES `USERS` (`USER_ID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `PROBLEMSETS`
--
ALTER TABLE `PROBLEMSETS`
  ADD CONSTRAINT `author_3_id` FOREIGN KEY (`author_id`) REFERENCES `USERS` (`USER_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `channel_of_problemset` FOREIGN KEY (`channel_id`) REFERENCES `CHANNELS` (`CHANNEL_ID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `RESULTS`
--
ALTER TABLE `RESULTS`
  ADD CONSTRAINT `result_submission_id` FOREIGN KEY (`submission_id`) REFERENCES `SUBMISSIONS` (`SUBMISSION_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `unique_tests` UNIQUE (`submission_id`, `test_id`);

--
-- Constraints for table `ORGANIZATIONS_MEMBERS`
--
ALTER TABLE `ORGANIZATIONS_MEMBERS`
  ADD CONSTRAINT `org_mem_org_id` FOREIGN KEY (`org_id`) REFERENCES `ORGANIZATIONS` (`ORG_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `org_mem_user_id` FOREIGN KEY (`user_id`) REFERENCES `USERS` (`USER_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `one_membership_per_user` UNIQUE (`user_id`);

--
-- Constraints for table `ORGANIZATIONS_INVITATIONS`
--
ALTER TABLE `ORGANIZATIONS_INVITATIONS`
  ADD CONSTRAINT `org_inv_org_id` FOREIGN KEY (`org_id`) REFERENCES `ORGANIZATIONS` (`ORG_ID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `SUBMISSIONS`
--
ALTER TABLE `SUBMISSIONS`
  ADD CONSTRAINT `submission_problem_id` FOREIGN KEY (`problem_id`) REFERENCES `CONTENT` (`CONTENT_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `submission_problemset_id` FOREIGN KEY (`problemset_id`) REFERENCES `PROBLEMSETS` (`SET_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `submission_user_id` FOREIGN KEY (`user_id`) REFERENCES `USERS` (`USER_ID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `TEST_QUESTIONS`
--
ALTER TABLE `TEST_QUESTIONS`
  ADD CONSTRAINT `question_problem_id` FOREIGN KEY (`problem_id`) REFERENCES `CONTENT` (`CONTENT_ID`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

--
-- Constraints for table `AFFILIATION`
--
ALTER TABLE `AFFILIATION`
  ADD CONSTRAINT `affiliation_role` FOREIGN KEY (`role_id`) REFERENCES `ROLES` (`ROLE_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `affiliation_user` FOREIGN KEY (`user_id`) REFERENCES `USERS` (`USER_ID`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

--
-- Constraints for table `FOLLOWS`
--
ALTER TABLE `FOLLOWS`
  ADD CONSTRAINT `follow_channel` FOREIGN KEY (`channel_id`) REFERENCES `CHANNELS` (`CHANNEL_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `follow_user` FOREIGN KEY (`user_id`) REFERENCES `USERS` (`USER_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `unique_follow` UNIQUE (`user_id`, `channel_id`);
COMMIT;

--
-- Constraints for table `STARS`
--
ALTER TABLE `STARS`
  ADD CONSTRAINT `star_content` FOREIGN KEY (`content_id`) REFERENCES `CONTENT` (`CONTENT_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `star_user` FOREIGN KEY (`user_id`) REFERENCES `USERS` (`USER_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `unique_stars` UNIQUE (`user_id`, `content_id`);
COMMIT;

--
-- Constraints for table `PERMISSIONS`
--
ALTER TABLE `PERMISSIONS`
  ADD CONSTRAINT `permission_role` FOREIGN KEY (`role_id`) REFERENCES `ROLES` (`ROLE_ID`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

--
-- Constraints for table `REEVALUATION_REQUESTS`
--
ALTER TABLE `REEVALUATION_REQUESTS`
  ADD CONSTRAINT `c_rer_user_id` FOREIGN KEY (`user_id`) REFERENCES `USERS` (`USER_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `c_rer_submission_id` FOREIGN KEY (`submission_id`) REFERENCES `SUBMISSIONS` (`SUBMISSION_ID`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
